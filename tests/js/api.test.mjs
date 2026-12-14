import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import vm from 'node:vm';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const API_JS_PATH = path.resolve(__dirname, '../../rowad-alomaraa/assets/js/api.js');
const API_JS_SRC = fs.readFileSync(API_JS_PATH, 'utf8');

function loadRowadAPI(track = 'national') {
  const createdElements = [];
  const capturedBlobs = [];
  const tabButtonState = new Map();

  function makeBadgeEl() {
    return { className: '', textContent: '', removed: false, remove() { this.removed = true; } };
  }

  function makeTabBtn(tabId) {
    let badge = null;
    return {
      querySelector(sel) {
        if (sel === '.rao-tab-badge' && badge && !badge.removed) return badge;
        return null;
      },
      appendChild(el) {
        badge = el;
      },
      getBadge() {
        return badge && !badge.removed ? badge : null;
      },
      tabId
    };
  }

  const documentStub = {
    body: {
      appendChild(el) { createdElements.push(el); }
    },
    addEventListener() {},
    createElement(tag) {
      if (tag === 'span') return makeBadgeEl();
      return {
        tagName: tag.toUpperCase(),
        href: '',
        download: '',
        clicked: false,
        removed: false,
        click() { this.clicked = true; },
        remove() { this.removed = true; }
      };
    },
    getElementById() { return null; },
    querySelector(sel) {
      const m = /^\.rao-nav-tab\[data-tab-target="([^"]+)"\]$/.exec(sel);
      if (m) {
        if (!tabButtonState.has(m[1])) tabButtonState.set(m[1], makeTabBtn(m[1]));
        return tabButtonState.get(m[1]);
      }
      return null;
    },
    querySelectorAll() { return []; }
  };

  const windowObj = {
    ROWAD_CONFIG: {
      restUrl: '/wp-json/rowad/v1',
      nonce: 'test-nonce',
      track,
      lang: track === 'international' ? 'en' : 'ar',
      dir: track === 'international' ? 'ltr' : 'rtl',
      userId: 1,
      userName: 'Test User',
      role: 'school_admin'
    },
    confirm: () => true,
    addEventListener() {},
    dispatchEvent() {}
  };

  class MockBlob {
    constructor(parts, opts) {
      this.parts = parts;
      this.type = opts?.type || '';
      capturedBlobs.push(this);
    }
  }

  const context = {
    window: windowObj,
    document: documentStub,
    Blob: MockBlob,
    URL: {
      createObjectURL: () => 'blob:mock-url',
      revokeObjectURL: () => {}
    },
    setTimeout: () => 0,
    clearTimeout: () => {},
    CustomEvent: class CustomEvent { constructor(n, o) { this.name = n; this.detail = o?.detail; } },
    Event: class Event { constructor(n) { this.name = n; } }
  };
  windowObj.window = windowObj;

  vm.runInNewContext(API_JS_SRC, context);
  return {
    RowadAPI: windowObj.RowadAPI,
    capturedBlobs,
    createdElements,
    tabButtonState
  };
}

test('esc() escapes HTML & XSS entities and handles null/undefined', () => {
  const { RowadAPI } = loadRowadAPI('national');
  assert.equal(RowadAPI.esc(null), '');
  assert.equal(RowadAPI.esc(undefined), '');
  assert.equal(RowadAPI.esc(123), '123');
  assert.equal(
    RowadAPI.esc(`<script>alert("x" & 'y')</script>`),
    '&lt;script&gt;alert(&quot;x&quot; &amp; &#039;y&#039;)&lt;/script&gt;'
  );
});

test('exportCsv() prepends UTF-8 BOM, doubles quotes, flattens newlines & neutralizes formula injection', () => {
  const { RowadAPI, capturedBlobs, createdElements } = loadRowadAPI('national');
  RowadAPI.exportCsv(
    'students.csv',
    ['Name', 'Formula1', 'Formula2', 'Formula3', 'Formula4', 'Note'],
    [
      ['Ali "Omar"', '=CMD|"/C calc"', '+1+2', '-SUM(A1)', '@evil', "Line1\nLine2"]
    ]
  );

  assert.equal(capturedBlobs.length, 1);
  const csv = capturedBlobs[0].parts.join('');
  assert.ok(csv.startsWith('\uFEFF'), 'CSV should begin with UTF-8 BOM');

  const lines = csv.slice(1).split('\r\n');
  assert.equal(lines[0], '"Name","Formula1","Formula2","Formula3","Formula4","Note"');
  assert.equal(
    lines[1],
    '"Ali ""Omar""","\'=CMD|""/C calc""","\'+1+2","\'-SUM(A1)","\'@evil","Line1 Line2"'
  );
  assert.equal(createdElements[0].download, 'students.csv');
  assert.equal(createdElements[0].clicked, true);
  assert.equal(createdElements[0].removed, true);
});

test('renderTimetableGrid() renders empty state and escapes slot content while assigning distinct colors', () => {
  const { RowadAPI } = loadRowadAPI('international');
  const emptyHtml = RowadAPI.renderTimetableGrid([]);
  assert.ok(emptyHtml.includes('No scheduled periods found.'));

  const html = RowadAPI.renderTimetableGrid([
    {
      id: 1,
      subject_id: 10,
      subject_name: 'Math <script>',
      class_name: 'Grade 3',
      teacher_name: 'Mr. "A"',
      room_name: 'R1',
      day_of_week: 0,
      period_number: 1,
      start_time: '07:30:00',
      end_time: '08:15:00',
      color_hex: '#2563EB'
    }
  ]);
  assert.ok(!html.includes('<script>'), 'Must escape script tags inside subject name');
  assert.ok(html.includes('Math &lt;script&gt;'));
  assert.ok(html.includes('Mr. &quot;A&quot; · R1'));
  assert.ok(html.includes('#2563EB'));
});

test('attBadge(), boardingBadge(), roleLabel() & renderStudentInfoCard() localize AR/EN and escape values', () => {
  const ar = loadRowadAPI('national').RowadAPI;
  const en = loadRowadAPI('international').RowadAPI;

  assert.ok(ar.attBadge('present').includes('حاضر'));
  assert.ok(en.attBadge('absent').includes('Absent'));
  assert.ok(ar.boardingBadge('boarded').includes('ركب الحافلة'));
  assert.ok(en.boardingBadge('dropped_off').includes('Arrived Safely'));
  assert.equal(ar.roleLabel('school_student_affairs'), 'شؤون الطلاب');
  assert.equal(en.roleLabel('school_student_affairs'), 'Student Affairs');

  const card = en.renderStudentInfoCard({
    student_name: 'Layan <b>Test</b>',
    student_code: 'RAO-INT-204',
    grade_level: 'Grade 3',
    class_name: 'Grade 3 A',
    academic_year: '2026-2027',
    track: 'international',
    section_gender: 'girls',
    student_email: 'layan@example.com',
    parent_name: 'Mohammed'
  });
  assert.ok(!card.includes('<b>Test</b>'));
  assert.ok(card.includes('Layan &lt;b&gt;Test&lt;/b&gt;'));
  assert.ok(card.includes('International Track (Girls)'));
});

test('setTabBadge() creates, updates, and clears sidebar tab badges', () => {
  const { RowadAPI, tabButtonState } = loadRowadAPI('national');
  RowadAPI.setTabBadge('exams', 3, 'danger');
  const btn = tabButtonState.get('exams');
  assert.ok(btn.getBadge() !== null);
  assert.equal(btn.getBadge().textContent, '3');
  assert.equal(btn.getBadge().className, 'rao-tab-badge is-danger');

  RowadAPI.setTabBadge('exams', 0, 'danger');
  assert.equal(btn.getBadge(), null);
});

test('renderTimetableGrid() supports + add buttons, drag-and-drop attributes & exports PERIOD_TIMES', () => {
  const { RowadAPI } = loadRowadAPI('national');
  assert.deepEqual([...RowadAPI.PERIOD_TIMES[1]], ['07:30', '08:15']);
  assert.deepEqual([...RowadAPI.PERIOD_TIMES[8]], ['14:00', '14:45']);

  const html = RowadAPI.renderTimetableGrid(
    [
      {
        id: 42,
        subject_id: 5,
        subject_name: 'الرياضيات',
        class_name: 'الخامس أ',
        teacher_id: 3,
        teacher_name: 'أ. خالد',
        room_name: 'قاعة 102',
        day_of_week: 0,
        period_number: 1,
        start_time: '07:30:00',
        end_time: '08:15:00',
        color_hex: '#0C7177'
      }
    ],
    true,
    () => {},
    () => {},
    () => {},
    () => {},
    { day: 0, period: 1 }
  );

  assert.equal(typeof RowadAPI.openTeacherScheduleModal, 'function');
  assert.ok(html.includes('rao-tt-hint'), 'Should render drag-and-drop hint bar');
  assert.ok(html.includes('draggable="true" data-slot-id="42"'), 'Slot card should be draggable');
  assert.ok(html.includes('class="rao-slot-teacher-btn" data-teacher-id="3"'), 'Teacher name should be clickable button');
  assert.ok(html.includes('rao-tt-cell-conflict'), 'Conflict cell should be highlighted');
  assert.ok(html.includes('class="rao-tt-dropzone" data-day="1" data-period="1"'), 'Empty cells should be dropzones');
  assert.ok(html.includes('class="rao-empty-slot-btn" data-day="1" data-period="1"'), 'Empty cells should render + button');
});

test('renderTimetableGrid() renders mobile day-switcher pills with counts & honors conflict day', () => {
  const { RowadAPI } = loadRowadAPI('international');
  const html = RowadAPI.renderTimetableGrid(
    [
      {
        id: 11,
        subject_id: 2,
        subject_name: 'Physics',
        class_name: '10A',
        teacher_id: 7,
        teacher_name: 'Dr. Omar',
        day_of_week: 2,
        period_number: 3,
        start_time: '09:30:00',
        end_time: '10:15:00'
      },
      {
        id: 12,
        subject_id: 2,
        subject_name: 'Physics',
        class_name: '10B',
        teacher_id: 7,
        teacher_name: 'Dr. Omar',
        day_of_week: 2,
        period_number: 4,
        start_time: '10:20:00',
        end_time: '11:05:00'
      }
    ],
    false,
    null,
    null,
    null,
    null,
    { day: 2, period: 3 }
  );

  assert.ok(html.includes('class="rao-tt-container" data-mobile-day="2"'), 'Should focus conflict day on mobile');
  assert.ok(html.includes('class="rao-tt-mobile-days"'), 'Should render mobile day switcher strip');
  assert.ok(html.includes('class="rao-tt-day-pill is-active" data-mobile-day-btn="2" aria-selected="true"'));
  assert.ok(html.includes('<span>Tuesday</span><span class="rao-tt-day-count">2</span>'));
  assert.ok(html.includes('data-day-col="2"'));
  assert.ok(html.includes('class="rao-table-wrap rao-table-wrap-timetable"'));
});

test('enhanceMobileTables() stamps data-label, action role & wide cells and ignores keep-grid tables', () => {
  const { RowadAPI } = loadRowadAPI('national');

  function makeClassList() {
    const set = new Set();
    return {
      add(...cls) { cls.forEach((c) => set.add(c)); },
      has(c) { return set.has(c); }
    };
  }

  function makeCell(opts = {}) {
    const attrs = new Map(Object.entries(opts.attrs || {}));
    return {
      tagName: 'TD',
      _hasAction: Boolean(opts.hasAction),
      _hasButton: Boolean(opts.hasButton),
      _hasWideWidget: Boolean(opts.hasWideWidget),
      hasAttribute(k) { return attrs.has(k); },
      setAttribute(k, v) { attrs.set(k, String(v)); },
      getAttribute(k) { return attrs.get(k); },
      querySelector(sel) {
        if (sel === '.rao-td-actions') return this._hasAction ? {} : null;
        if (sel === 'button, a.rao-btn') return (this._hasAction || this._hasButton) ? {} : null;
        if (sel === '.rao-att-group, textarea, .rao-picker') return this._hasWideWidget ? {} : null;
        return null;
      }
    };
  }

  const wrap = { classList: makeClassList() };
  const row1Cells = [
    makeCell(),
    makeCell({ hasWideWidget: true }),
    makeCell({ hasButton: true })
  ];
  const row2Cells = [
    makeCell({ attrs: { colspan: '3' } })
  ];
  const table = {
    classList: makeClassList(),
    closest(sel) { return sel === '.rao-table-wrap' ? wrap : null; },
    querySelectorAll(sel) {
      if (sel === 'thead tr th') {
        return [{ textContent: ' الطالب ' }, { textContent: 'الحضور' }, { textContent: 'إجراءات' }];
      }
      if (sel === 'tbody tr') {
        return [{ children: row1Cells }, { children: row2Cells }];
      }
      return [];
    }
  };
  const scope = {
    querySelectorAll(sel) {
      assert.equal(sel, 'table.rao-table:not(.rao-table-keep-grid)');
      return [table];
    }
  };

  RowadAPI.enhanceMobileTables(scope);

  assert.ok(table.classList.has('rao-mobile-cards'));
  assert.ok(wrap.classList.has('rao-table-wrap-cards'));
  assert.equal(row1Cells[0].getAttribute('data-label'), 'الطالب');
  assert.equal(row1Cells[1].getAttribute('data-label'), 'الحضور');
  assert.equal(row1Cells[1].getAttribute('data-cell-wide'), '1');
  assert.equal(row1Cells[2].getAttribute('data-label'), 'إجراءات');
  assert.equal(row1Cells[2].getAttribute('data-cell-role'), 'actions');
  assert.equal(row2Cells[0].getAttribute('data-cell-wide'), '1');
  assert.equal(row2Cells[0].getAttribute('data-label'), undefined);
});

test('setTabBadge() syncs badges across both sidebar tabs and mobile bottom nav buttons', () => {
  const { RowadAPI } = loadRowadAPI('national');
  const makeBtn = () => {
    let badge = null;
    return {
      querySelector(sel) { return sel === '.rao-tab-badge' && badge && !badge.removed ? badge : null; },
      appendChild(el) { badge = el; },
      getBadge() { return badge && !badge.removed ? badge : null; }
    };
  };
  const sideBtn = makeBtn();
  const mobileBtn = makeBtn();

  // Re-test setTabBadge using a custom VM with querySelectorAll returning both buttons.
  const badgesCreated = [];
  const docStub = {
    body: { appendChild() {} },
    addEventListener() {},
    createElement() {
      const el = { className: '', textContent: '', removed: false, remove() { this.removed = true; } };
      badgesCreated.push(el);
      return el;
    },
    getElementById() { return null; },
    querySelector() { return null; },
    querySelectorAll(sel) {
      if (sel.includes('.rao-nav-tab[data-tab-target="exams"]') && sel.includes('.rao-mobile-nav-btn[data-tab-target="exams"]')) {
        return [sideBtn, mobileBtn];
      }
      return [];
    }
  };
  const winObj = {
    ROWAD_CONFIG: { restUrl: '/wp-json/rowad/v1', nonce: 'n', track: 'national', lang: 'ar', dir: 'rtl' },
    confirm: () => true,
    addEventListener() {},
    dispatchEvent() {}
  };
  winObj.window = winObj;
  vm.runInNewContext(API_JS_SRC, {
    window: winObj,
    document: docStub,
    Blob: class {},
    URL: { createObjectURL: () => '', revokeObjectURL: () => {} },
    setTimeout: () => 0,
    clearTimeout: () => {},
    CustomEvent: class {},
    Event: class {}
  });

  winObj.RowadAPI.setTabBadge('exams', 5, 'warning');
  assert.equal(sideBtn.getBadge().textContent, '5');
  assert.equal(mobileBtn.getBadge().textContent, '5');
  assert.equal(mobileBtn.getBadge().className, 'rao-tab-badge is-warning');

  winObj.RowadAPI.setTabBadge('exams', 0);
  assert.equal(sideBtn.getBadge(), null);
  assert.equal(mobileBtn.getBadge(), null);
});

test('paginateSlice() & buildPageRange() clamp pages, slice accurately & generate ellipsis range', () => {
  const { RowadAPI } = loadRowadAPI('national');
  const data = Array.from({ length: 25 }, (_, i) => i + 1);

  const p1 = RowadAPI.paginateSlice(data, 1, 10);
  assert.equal(p1.items.length, 10);
  assert.equal(p1.startIdx, 1);
  assert.equal(p1.endIdx, 10);
  assert.equal(p1.totalPages, 3);

  const clamped = RowadAPI.paginateSlice(data, 99, 10);
  assert.equal(clamped.page, 3);
  assert.deepEqual([...clamped.items], [21, 22, 23, 24, 25]);
  assert.equal(clamped.startIdx, 21);
  assert.equal(clamped.endIdx, 25);

  const empty = RowadAPI.paginateSlice([], 1, 10);
  assert.equal(empty.total, 0);
  assert.equal(empty.startIdx, 0);
  assert.equal(empty.endIdx, 0);

  assert.deepEqual([...RowadAPI.buildPageRange(1, 5)], [1, 2, 3, 4, 5]);
  assert.deepEqual([...RowadAPI.buildPageRange(5, 20)], [1, '...', 4, 5, 6, '...', 20]);
  assert.deepEqual([...RowadAPI.buildPageRange(1, 20)], [1, 2, '...', 20]);
  assert.deepEqual([...RowadAPI.buildPageRange(20, 20)], [1, '...', 19, 20]);
});

test('renderPagination() outputs numbered pills with active state and triggers onPageChange', () => {
  const { RowadAPI } = loadRowadAPI('international');
  let selectedPage = 0;
  let capturedHtml = '';
  const listeners = [];

  const container = {
    set innerHTML(v) { capturedHtml = v; },
    get innerHTML() { return capturedHtml; },
    querySelectorAll(sel) {
      if (sel === '.rao-pg-btn[data-pg]') {
        const btn = {
          disabled: false,
          getAttribute(a) { return a === 'data-pg' ? '6' : null; },
          addEventListener(ev, fn) { if (ev === 'click') listeners.push(fn); }
        };
        return [btn];
      }
      return [];
    }
  };

  RowadAPI.renderPagination(container, {
    page: 5,
    totalPages: 20,
    total: 200,
    perPage: 10,
    onPageChange: (p) => { selectedPage = p; }
  });

  assert.ok(capturedHtml.includes('Showing 41–50 of 200'));
  assert.ok(capturedHtml.includes('class="rao-pg-btn is-active" data-pg="5" aria-current="page"'));
  assert.ok(capturedHtml.includes('rao-pg-ellipsis'));
  assert.equal(listeners.length, 1);
  listeners[0]();
  assert.equal(selectedPage, 6);
});

test('renderPaginatedList() renders sliced items, attaches pagination slot & calls onAfterRender', () => {
  const { RowadAPI } = loadRowadAPI('national');
  const slot = {
    html: '',
    set innerHTML(v) { this.html = v; },
    get innerHTML() { return this.html; },
    querySelectorAll() { return []; }
  };
  let rootHtml = '';
  let afterRenderCalls = 0;
  let lastSliceCount = 0;

  const root = {
    set innerHTML(v) { rootHtml = v; },
    get innerHTML() { return rootHtml; },
    querySelector(sel) { return sel === '.rao-pg-slot' ? slot : null; },
    querySelectorAll() { return []; }
  };

  const ctrl = RowadAPI.renderPaginatedList(root, ['A', 'B', 'C', 'D', 'E'], {
    perPage: 2,
    page: 2,
    renderItems: (items) => `<ul>${items.map((x) => `<li>${x}</li>`).join('')}</ul>`,
    onAfterRender: (_el, slice) => {
      afterRenderCalls++;
      lastSliceCount = slice.items.length;
    }
  });

  assert.ok(rootHtml.includes('<li>C</li><li>D</li>'));
  assert.ok(slot.html.includes('عرض 3–4 من 5'));
  assert.equal(afterRenderCalls, 1);
  assert.equal(lastSliceCount, 2);
  assert.equal(ctrl.getPage(), 2);

  ctrl.goTo(3);
  assert.ok(rootHtml.includes('<li>E</li>'));
  assert.equal(ctrl.getPage(), 3);
});
