/**
 * Rowad Al-Omaraa REST API Client, UI Helpers & Portal Shell Navigation.
 */
(function (window) {
  'use strict';

  const cfg = window.ROWAD_CONFIG || {
    restUrl: '/wp-json/rowad/v1',
    nonce: '',
    track: 'national',
    dir: 'rtl',
    userId: 0,
    userName: '',
    role: ''
  };

  const isEn = (cfg.lang || (cfg.track === 'international' ? 'en' : 'ar')) === 'en';

  const DAY_NAMES = isEn
    ? ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']
    : ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس'];

  const PERIOD_TIMES = {
    1: ['07:30', '08:15'],
    2: ['08:20', '09:05'],
    3: ['09:30', '10:15'],
    4: ['10:20', '11:05'],
    5: ['11:10', '11:55'],
    6: ['12:20', '13:05'],
    7: ['13:10', '13:55'],
    8: ['14:00', '14:45']
  };

  let ttGridSeq = 0;

  function esc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function toast(message, isError = false) {
    const stack = document.getElementById('rao-toast-stack');
    if (!stack) return;
    const el = document.createElement('div');
    el.className = 'rao-toast' + (isError ? ' is-error' : '');
    el.innerHTML = `<span>${esc(message)}</span>`;
    stack.appendChild(el);
    setTimeout(() => el.remove(), 4200);
  }

  async function request(path, method = 'GET', body = null, extraOpts = {}) {
    const headers = { 'X-WP-Nonce': cfg.nonce };
    const opts = { method, headers, credentials: 'same-origin' };
    if (extraOpts && extraOpts.signal) {
      opts.signal = extraOpts.signal;
    }
    if (body !== null && method !== 'GET') {
      if (typeof FormData !== 'undefined' && body instanceof FormData) {
        opts.body = body;
      } else {
        headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify(body);
      }
    }

    const res = await fetch(cfg.restUrl + path, opts);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const err = new Error(data.message || (isEn ? 'Request failed' : 'تعذر إتمام الطلب'));
      err.status = res.status;
      err.code = data.code || '';
      err.data = data.data || {};
      throw err;
    }
    return data;
  }

  function openModal(title, html) {
    const backdrop = document.getElementById('rao-modal-backdrop');
    const titleEl = document.getElementById('rao-modal-title');
    const bodyEl = document.getElementById('rao-modal-body');
    if (!backdrop || !titleEl || !bodyEl) return;
    titleEl.textContent = title;
    bodyEl.innerHTML = html;
    backdrop.classList.add('is-open');
    backdrop.setAttribute('aria-hidden', 'false');
    document.body?.classList?.add('rao-modal-open');
    enhanceMobileTables(bodyEl);
  }

  function closeModal() {
    const backdrop = document.getElementById('rao-modal-backdrop');
    if (!backdrop) return;
    backdrop.classList.remove('is-open');
    backdrop.setAttribute('aria-hidden', 'true');
    document.body?.classList?.remove('rao-modal-open');
  }

  const SUBJECT_PALETTE = [
    '#0C7177', '#2563EB', '#D97706', '#7C3AED',
    '#059669', '#DC2626', '#DB2777', '#0891B2',
    '#EA580C', '#4F46E5', '#65A30D', '#9333EA'
  ];

  function hexToRgba(hex, alpha) {
    const clean = String(hex || '').replace('#', '');
    if (!/^[0-9A-Fa-f]{6}$/.test(clean)) return `rgba(12, 113, 119, ${alpha})`;
    const r = parseInt(clean.slice(0, 2), 16);
    const g = parseInt(clean.slice(2, 4), 16);
    const b = parseInt(clean.slice(4, 6), 16);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
  }

  function buildSubjectColors(slots) {
    const colorMap = new Map();
    const usedHexes = new Set();
    let paletteIdx = 0;

    slots.forEach((s) => {
      const key = String(s.subject_id || s.subject_name || '');
      if (!key || colorMap.has(key)) return;

      let chosen = /^#[0-9A-Fa-f]{6}$/.test(String(s.color_hex || '')) ? String(s.color_hex).toUpperCase() : '';
      if (!chosen || usedHexes.has(chosen)) {
        const nextUnused = SUBJECT_PALETTE.find((hex) => !usedHexes.has(hex.toUpperCase()));
        chosen = (nextUnused || SUBJECT_PALETTE[paletteIdx % SUBJECT_PALETTE.length]).toUpperCase();
      }
      paletteIdx++;
      usedHexes.add(chosen);

      colorMap.set(key, {
        name: s.subject_name || '',
        hex: chosen,
        bg: hexToRgba(chosen, 0.13),
        border: hexToRgba(chosen, 0.34),
        chipBg: hexToRgba(chosen, 0.12)
      });
    });

    return colorMap;
  }

  function renderTimetableGrid(slots, allowDelete = false, onDelete = null, onEmptyClick = null, onSlotMove = null, onTeacherClick = null, highlightCell = null) {
    if ((!slots || !slots.length) && !onEmptyClick) {
      return `<div class="rao-empty">${isEn ? 'No scheduled periods found.' : 'لا توجد حصص مسجلة في الجدول بعد.'}</div>`;
    }

    const safeSlots = slots || [];
    const canDrag = typeof onSlotMove === 'function';
    const hasTeacherClick = typeof onTeacherClick === 'function';
    const gridId = 'rao-tt-wrap-' + (++ttGridSeq);
    const colorMap = buildSubjectColors(safeSlots);
    const maxPeriod = Math.max(6, ...safeSlots.map((s) => Number(s.period_number || 1)));
    const matrix = {};
    const dayCounts = [0, 0, 0, 0, 0];
    safeSlots.forEach((s) => {
      const dIdx = Number(s.day_of_week);
      if (dIdx >= 0 && dIdx <= 4) dayCounts[dIdx]++;
      matrix[`${s.day_of_week}_${s.period_number}`] = s;
    });

    const todayIdx = new Date().getDay();
    let defaultDay = todayIdx >= 0 && todayIdx <= 4 ? todayIdx : 0;
    if (highlightCell && highlightCell.day !== undefined && highlightCell.day !== null) {
      const hDay = Number(highlightCell.day);
      if (hDay >= 0 && hDay <= 4) defaultDay = hDay;
    }

    let html = `<div id="${gridId}" class="rao-tt-container" data-mobile-day="${defaultDay}">`;
    if (canDrag) {
      const hintTxt = onEmptyClick
        ? (isEn
          ? 'Tip: Click + in any empty slot to add a period with auto-filled details, or drag any period card to move or swap it with another day/slot.'
          : 'تلميح: اضغط علامة + في أي خانة فارغة لإضافة حصة ببيانات تلقائية، أو اسحب بطاقة أي حصة وأفلتها في خانة أخرى لنقلها أو تبديلها.')
        : (isEn
          ? 'Tip: Drag any period card to move or swap it to an available slot.'
          : 'تلميح: يمكنك سحب بطاقة أي حصة وإفلاتها في خانة أخرى لنقلها أو تبديلها.');
      html += `<div class="rao-tt-hint">${esc(hintTxt)}</div>`;
    }
    if (safeSlots.length) {
      html += '<div class="rao-tt-legend">';
      colorMap.forEach((c) => {
        html += `<span class="rao-tt-legend-item" style="--slot-accent:${esc(c.hex)};--slot-bg:${esc(c.chipBg)};--slot-border:${esc(c.border)};"><span class="rao-tt-dot"></span><span>${esc(c.name)}</span></span>`;
      });
      html += '</div>';
    }

    html += `<div class="rao-tt-mobile-days" role="tablist" aria-label="${esc(isEn ? 'Select day' : 'اختر اليوم')}">`;
    DAY_NAMES.forEach((dName, idx) => {
      const active = idx === defaultDay;
      html += `<button type="button" role="tab" class="rao-tt-day-pill${active ? ' is-active' : ''}" data-mobile-day-btn="${idx}" aria-selected="${active ? 'true' : 'false'}"><span>${esc(dName)}</span><span class="rao-tt-day-count">${dayCounts[idx]}</span></button>`;
    });
    html += '</div>';

    html += '<div class="rao-table-wrap rao-table-wrap-timetable"><table class="rao-timetable-grid"><thead><tr>';
    html += `<th>${isEn ? 'Period' : 'الحصة'}</th>`;
    DAY_NAMES.forEach((d) => {
      html += `<th>${esc(d)}</th>`;
    });
    html += '</tr></thead><tbody>';

    for (let p = 1; p <= maxPeriod; p++) {
      html += `<tr><th style="width:76px;">${isEn ? 'P' + p : 'الحصة ' + p}</th>`;
      for (let d = 0; d < 5; d++) {
        const slot = matrix[`${d}_${p}`];
        const isConflict = highlightCell && Number(highlightCell.day) === d && Number(highlightCell.period) === p;
        const tdClasses = [];
        if (canDrag) tdClasses.push('rao-tt-dropzone');
        if (isConflict) tdClasses.push('rao-tt-cell-conflict');
        const tdClassAttr = tdClasses.length ? ` class="${tdClasses.join(' ')}"` : '';
        const tdDataAttr = (canDrag ? ` data-day="${d}" data-period="${p}"` : '') + ` data-day-col="${d}"`;
        const tdAttrs = tdClassAttr + tdDataAttr;

        if (slot) {
          const c = colorMap.get(String(slot.subject_id || slot.subject_name || '')) || {
            hex: '#0C7177',
            bg: 'rgba(12, 113, 119, 0.13)',
            border: 'rgba(12, 113, 119, 0.34)'
          };
          const dragAttrs = canDrag
            ? ` draggable="true" data-slot-id="${esc(slot.id)}" data-day="${d}" data-period="${p}"`
            : '';
          const teacherMarkup = hasTeacherClick && slot.teacher_id
            ? `<button type="button" class="rao-slot-teacher-btn" data-teacher-id="${esc(slot.teacher_id)}" data-teacher-name="${esc(slot.teacher_name || '')}" title="${esc(isEn ? "View teacher's full timetable" : 'عرض جدول المعلم بالكامل')}">${esc(slot.teacher_name)}</button>`
            : `${esc(slot.teacher_name)}`;

          html += `<td${tdAttrs}>
            <div class="rao-slot-card${canDrag ? ' is-draggable' : ''}"${dragAttrs} style="--slot-accent:${esc(c.hex)};--slot-bg:${esc(c.bg)};--slot-border:${esc(c.border)};">
              <span class="rao-slot-subject">${esc(slot.subject_name)}</span>
              <span class="rao-slot-meta">${esc(slot.class_name)} · ${esc((slot.start_time || '').slice(0, 5))}–${esc((slot.end_time || '').slice(0, 5))}</span>
              <span class="rao-slot-meta">${teacherMarkup}${slot.room_name ? ' · ' + esc(slot.room_name) : ''}</span>
              ${allowDelete ? `<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm rao-del-slot" data-slot-id="${esc(slot.id)}" style="margin-top:4px;min-height:26px;padding:2px 8px;">${isEn ? 'Remove' : 'حذف'}</button>` : ''}
            </div>
          </td>`;
        } else if (onEmptyClick) {
          const addLabel = isEn
            ? `Add period on ${DAY_NAMES[d] || ''} P${p}`
            : `إضافة حصة في ${DAY_NAMES[d] || ''} — الحصة ${p}`;
          html += `<td${tdAttrs} style="text-align:center;"><button type="button" class="rao-empty-slot-btn" data-day="${d}" data-period="${p}" title="${esc(addLabel)}" aria-label="${esc(addLabel)}">+</button></td>`;
        } else if (canDrag) {
          html += `<td${tdAttrs} style="color:var(--ink-muted);text-align:center;vertical-align:middle;"><span style="font-size:0.75rem;opacity:0.7;">${isEn ? 'Free' : 'متاح'}</span></td>`;
        } else {
          html += `<td${tdAttrs} style="color:var(--ink-muted);text-align:center;">—</td>`;
        }
      }
      html += '</tr>';
    }
    html += '</tbody></table></div></div>';

    setTimeout(() => {
      const root = document.getElementById(gridId);
      if (!root) return;
      const dayBtns = root.querySelectorAll('.rao-tt-day-pill[data-mobile-day-btn]');
      dayBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
          const dayVal = String(btn.getAttribute('data-mobile-day-btn') || '0');
          root.setAttribute('data-mobile-day', dayVal);
          dayBtns.forEach((b) => {
            const isSel = b === btn;
            b.classList.toggle('is-active', isSel);
            b.setAttribute('aria-selected', isSel ? 'true' : 'false');
          });
        });
      });
      if (allowDelete && onDelete) {
        root.querySelectorAll('.rao-del-slot').forEach((btn) => {
          btn.addEventListener('click', () => onDelete(btn.getAttribute('data-slot-id')));
        });
      }
      if (hasTeacherClick) {
        root.querySelectorAll('.rao-slot-teacher-btn').forEach((btn) => {
          btn.addEventListener('click', (e) => {
            e.stopPropagation();
            onTeacherClick(Number(btn.dataset.teacherId), btn.dataset.teacherName || '');
          });
        });
      }
      if (onEmptyClick) {
        root.querySelectorAll('.rao-empty-slot-btn').forEach((btn) => {
          btn.addEventListener('click', () => onEmptyClick(Number(btn.dataset.day), Number(btn.dataset.period)));
        });
      }
      if (canDrag) {
        let activeDrag = null;
        root.querySelectorAll('.rao-slot-card.is-draggable').forEach((card) => {
          card.addEventListener('dragstart', (e) => {
            if (e.target && e.target.closest && e.target.closest('button')) {
              e.preventDefault();
              return;
            }
            activeDrag = {
              slotId: Number(card.dataset.slotId),
              day: Number(card.dataset.day),
              period: Number(card.dataset.period)
            };
            card.classList.add('is-dragging');
            if (e.dataTransfer) {
              e.dataTransfer.effectAllowed = 'move';
              e.dataTransfer.setData('text/plain', JSON.stringify(activeDrag));
            }
          });
          card.addEventListener('dragend', () => {
            card.classList.remove('is-dragging');
            root.querySelectorAll('.rao-tt-dropzone.is-drop-target').forEach((td) => td.classList.remove('is-drop-target'));
            activeDrag = null;
          });
        });

        root.querySelectorAll('.rao-tt-dropzone').forEach((td) => {
          td.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            td.classList.add('is-drop-target');
          });
          td.addEventListener('dragleave', () => {
            td.classList.remove('is-drop-target');
          });
          td.addEventListener('drop', (e) => {
            e.preventDefault();
            td.classList.remove('is-drop-target');
            let payload = activeDrag;
            if (!payload && e.dataTransfer) {
              try {
                payload = JSON.parse(e.dataTransfer.getData('text/plain') || 'null');
              } catch (_) {
                payload = null;
              }
            }
            if (!payload || !payload.slotId) return;
            const targetDay = Number(td.dataset.day);
            const targetPeriod = Number(td.dataset.period);
            if (payload.day === targetDay && payload.period === targetPeriod) return;
            onSlotMove(payload.slotId, targetDay, targetPeriod);
          });
        });
      }
    }, 0);

    return html;
  }

  async function openTeacherScheduleModal(teacherId, teacherName = '', opts = {}) {
    if (!teacherId) return;
    const labelName = teacherName || (opts.conflict && opts.conflict.teacher_name) || (isEn ? 'Teacher' : 'المعلم');
    const title = isEn ? `Teacher Timetable — ${labelName}` : `الجدول الأسبوعي للمعلم — ${labelName}`;
    openModal(title, `<div class="rao-loading">${esc(isEn ? 'Loading teacher timetable...' : 'جاري تحميل جدول المعلم...')}</div>`);

    async function renderBody() {
      try {
        const slots = await request(`/timetable?teacher_id=${encodeURIComponent(teacherId)}`);
        const conflict = opts.conflict || null;
        const highlight = conflict ? { day: conflict.day_of_week, period: conflict.period_number } : null;

        let bannerHtml = '';
        if (conflict) {
          const dayLbl = DAY_NAMES[Number(conflict.day_of_week)] || '';
          const conflictLine = isEn
            ? `Conflict: ${conflict.teacher_name || labelName} teaches "${conflict.subject_name || ''}" in "${conflict.class_name || ''}" (${dayLbl} — P${conflict.period_number}).`
            : `تعارض في التوقيت: ${conflict.teacher_name || labelName} يدرّس «${conflict.subject_name || ''}» في فصل «${conflict.class_name || ''}» (${dayLbl} — الحصة ${conflict.period_number}).`;
          const freeList = Array.isArray(conflict.free_slots) ? conflict.free_slots : [];
          const chipsHtml = freeList.length
            ? `<div style="margin-top:0.6rem;">
                <div style="font-size:0.8rem;font-weight:700;margin-bottom:0.4rem;">${esc(isEn ? 'Available conflict-free slots (click to apply):' : 'أوقات متاحة خالية من التعارض (اضغط للاختيار الفوري):')}</div>
                <div class="rao-free-chips">
                  ${freeList.map((fs) => `<button type="button" class="rao-free-chip" data-day="${esc(fs.day_of_week)}" data-period="${esc(fs.period_number)}">${esc(DAY_NAMES[Number(fs.day_of_week)] || '')} · ${esc(isEn ? 'P' + fs.period_number : 'الحصة ' + fs.period_number)}</button>`).join('')}
                </div>
              </div>`
            : '';
          bannerHtml = `<div class="rao-conflict-banner"><strong>${esc(conflictLine)}</strong>${chipsHtml}</div>`;
        }

        const totalBadge = isEn
          ? `${slots.length} scheduled periods`
          : `إجمالي الحصص المسجلة: ${slots.length}`;
        const switchBtn = typeof opts.onSwitchToTeacherView === 'function'
          ? `<button type="button" id="rao-modal-switch-teacher" class="rao-btn rao-btn-secondary rao-btn-sm">${esc(isEn ? 'Open in Full Teacher View' : 'فتح في عرض جدول المعلم')}</button>`
          : '';

        const gridHtml = renderTimetableGrid(
          slots,
          true,
          async (slotId) => {
            try {
              await request(`/timetable/${slotId}`, 'DELETE');
              toast(isEn ? 'Period deleted' : 'تم حذف الحصة');
              if (typeof opts.onChanged === 'function') opts.onChanged();
              await renderBody();
            } catch (err) {
              toast(err.message, true);
            }
          },
          null,
          async (slotId, targetDay, targetPeriod) => {
            try {
              const res = await request(`/timetable/${slotId}/move`, 'POST', {
                day_of_week: targetDay,
                period_number: targetPeriod
              });
              toast(
                res && res.swapped
                  ? (isEn ? 'Periods swapped successfully' : 'تم تبديل مكان الحصتين بنجاح')
                  : (isEn ? 'Period moved successfully' : 'تم نقل الحصة بنجاح')
              );
              if (typeof opts.onChanged === 'function') opts.onChanged();
              await renderBody();
            } catch (err) {
              toast(err.message, true);
            }
          },
          null,
          highlight
        );

        const bodyEl = document.getElementById('rao-modal-body');
        if (!bodyEl) return;
        bodyEl.innerHTML = `
          ${bannerHtml}
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-bottom:0.85rem;">
            <span class="rao-badge rao-badge-brand">${esc(totalBadge)}</span>
            ${switchBtn}
          </div>
          ${gridHtml}
        `;

        if (typeof opts.onPickFreeSlot === 'function') {
          bodyEl.querySelectorAll('.rao-free-chip').forEach((btn) => {
            btn.addEventListener('click', () => {
              const d = Number(btn.dataset.day);
              const p = Number(btn.dataset.period);
              closeModal();
              opts.onPickFreeSlot(d, p);
            });
          });
        }
        if (typeof opts.onSwitchToTeacherView === 'function') {
          document.getElementById('rao-modal-switch-teacher')?.addEventListener('click', () => {
            closeModal();
            opts.onSwitchToTeacherView(Number(teacherId));
          });
        }
      } catch (err) {
        closeModal();
        toast(err.message, true);
      }
    }

    await renderBody();
  }

  function attBadge(status) {
    const map = {
      present: ['rao-badge-success', isEn ? 'Present' : 'حاضر'],
      absent: ['rao-badge-danger', isEn ? 'Absent' : 'غائب'],
      late: ['rao-badge-warning', isEn ? 'Late' : 'متأخر'],
      excused: ['rao-badge-info', isEn ? 'Excused' : 'بعذر']
    };
    const [cls, label] = map[status] || ['rao-badge', status];
    return `<span class="rao-badge ${cls}">${esc(label)}</span>`;
  }

  function boardingBadge(status) {
    const map = {
      waiting: ['rao-badge-warning', isEn ? 'Waiting' : 'في الانتظار'],
      boarded: ['rao-badge-info', isEn ? 'On Bus' : 'ركب الحافلة'],
      dropped_off: ['rao-badge-success', isEn ? 'Arrived Safely' : 'وصل بأمان'],
      absent: ['rao-badge-danger', isEn ? 'Absent' : 'غائب اليوم']
    };
    const [cls, label] = map[status] || ['rao-badge', status];
    return `<span class="rao-badge ${cls}">${esc(label)}</span>`;
  }

  function enhanceMobileTables(scope = document) {
    if (!scope || typeof scope.querySelectorAll !== 'function') return;
    const tables = scope.querySelectorAll('table.rao-table:not(.rao-table-keep-grid)');
    tables.forEach((table) => {
      const headerEls = table.querySelectorAll('thead tr th');
      const headers = Array.from(headerEls).map((th) => (th.textContent || '').trim());
      if (!headers.length) return;

      table.classList.add('rao-mobile-cards');
      const wrap = typeof table.closest === 'function' ? table.closest('.rao-table-wrap') : null;
      if (wrap) wrap.classList.add('rao-table-wrap-cards');

      table.querySelectorAll('tbody tr').forEach((tr) => {
        const tds = Array.from(tr.children || []).filter((el) => el.tagName === 'TD');
        tds.forEach((td, idx) => {
          if (td.hasAttribute('colspan')) {
            td.setAttribute('data-cell-wide', '1');
            return;
          }
          const headerText = headers[idx] || '';
          td.setAttribute('data-label', headerText);
          const hdrLower = headerText.toLowerCase();
          const hasActionGroup = Boolean(td.querySelector('.rao-td-actions'));
          const isTrailingAction =
            idx === tds.length - 1 &&
            (hdrLower === '' || hdrLower.includes('action') || hdrLower.includes('إجراء') || hdrLower.includes('اجراء')) &&
            Boolean(td.querySelector('button, a.rao-btn'));
          if (hasActionGroup || isTrailingAction) {
            td.setAttribute('data-cell-role', 'actions');
          } else if (td.querySelector('.rao-att-group, textarea, .rao-picker')) {
            td.setAttribute('data-cell-wide', '1');
          }
        });
      });
    });
  }

  function initShell() {
    const allTabBtns = document.querySelectorAll('.rao-nav-tab[data-tab-target], .rao-mobile-nav-btn[data-tab-target]');
    allTabBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-tab-target');
        allTabBtns.forEach((b) => {
          const active = b.getAttribute('data-tab-target') === target;
          b.classList.toggle('is-active', active);
          if (active) {
            b.setAttribute('aria-current', 'page');
          } else {
            b.removeAttribute('aria-current');
          }
        });
        document.querySelectorAll('.rao-tab-pane').forEach((p) => {
          p.classList.toggle('is-active', p.id === 'tab-' + target);
        });
        document.getElementById('rao-sidebar')?.classList.remove('is-open');
        document.getElementById('rao-sidebar-overlay')?.classList.remove('is-open');
        if (window.innerWidth <= 980 && typeof window.scrollTo === 'function') {
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        window.dispatchEvent(new CustomEvent('rowad:tabChanged', { detail: { tab: target } }));
      });
    });

    const toggle = document.getElementById('rao-sidebar-toggle');
    const moreBtn = document.getElementById('rao-mobile-more-btn');
    const sidebar = document.getElementById('rao-sidebar');
    const overlay = document.getElementById('rao-sidebar-overlay');
    if (sidebar && overlay) {
      if (toggle) {
        toggle.addEventListener('click', () => {
          sidebar.classList.toggle('is-open');
          overlay.classList.toggle('is-open');
        });
      }
      if (moreBtn) {
        moreBtn.addEventListener('click', () => {
          sidebar.classList.add('is-open');
          overlay.classList.add('is-open');
        });
      }
      overlay.addEventListener('click', () => {
        sidebar.classList.remove('is-open');
        overlay.classList.remove('is-open');
      });
    }

    document.getElementById('rao-modal-close')?.addEventListener('click', closeModal);
    document.getElementById('rao-modal-backdrop')?.addEventListener('click', (e) => {
      if (e.target.id === 'rao-modal-backdrop') closeModal();
    });
    document.getElementById('rao-account-settings-btn')?.addEventListener('click', openAccountModal);

    enhanceMobileTables(document);
    if (typeof MutationObserver === 'function') {
      const workspace = document.querySelector('.rao-workspace');
      const modalBody = document.getElementById('rao-modal-body');
      [workspace, modalBody].filter(Boolean).forEach((targetNode) => {
        let timer = null;
        const obs = new MutationObserver(() => {
          clearTimeout(timer);
          timer = setTimeout(() => enhanceMobileTables(targetNode), 24);
        });
        obs.observe(targetNode, { childList: true, subtree: true });
      });
    }
  }

  async function openAccountModal() {
    openModal(
      isEn ? 'Account & Recovery Email' : 'إعدادات الحساب وبريد الاستعادة',
      `<div class="rao-loading">${esc(isEn ? 'Loading account details...' : 'جاري تحميل بيانات الحساب...')}</div>`
    );
    try {
      const me = await request('/account/me');
      openModal(
        isEn ? 'Account & Recovery Email' : 'إعدادات الحساب وبريد الاستعادة',
        `<form id="form-self-account" style="display:grid;gap:0.9rem;">
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Username' : 'اسم المستخدم'}</label>
            <input class="rao-input" value="${esc(me.username || '')}" readonly style="background:var(--ground);color:var(--ink-muted);">
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Recovery Email (used if you forget your password)' : 'البريد الإلكتروني للاستعادة (يُرسل إليه رابط تغيير كلمة المرور عند نسيانها)'}</label>
            <input name="email" type="email" class="rao-input" required value="${esc(me.email || '')}" placeholder="name@example.com">
          </div>
          <hr style="border:0;border-top:1px solid var(--border);margin:0.25rem 0;">
          <p style="font-size:0.82rem;color:var(--ink-muted);margin:0;">${isEn ? 'Optional: Change your current password (leave empty to keep existing password).' : 'اختياري: تغيير كلمة المرور الحالية (اتركه فارغاً للإبقاء على كلمة المرور الحالية).'}</p>
          <div class="rao-form-grid">
            <div class="rao-field">
              <label class="rao-label">${isEn ? 'Current Password' : 'كلمة المرور الحالية'}</label>
              <input name="current_password" type="password" class="rao-input" autocomplete="current-password">
            </div>
            <div class="rao-field">
              <label class="rao-label">${isEn ? 'New Password (min 8 chars)' : 'كلمة المرور الجديدة (8 أحرف فأكثر)'}</label>
              <input name="new_password" type="password" class="rao-input" minlength="8" autocomplete="new-password">
            </div>
          </div>
          <button id="btn-save-self-account" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Settings' : 'حفظ إعدادات الحساب'}</button>
        </form>`
      );

      document.getElementById('form-self-account')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btn-save-self-account');
        const orig = btn ? btn.textContent : '';
        if (btn) {
          btn.disabled = true;
          btn.textContent = isEn ? 'Saving...' : 'جاري الحفظ...';
        }
        try {
          const payload = Object.fromEntries(new FormData(e.target).entries());
          await request('/account/me', 'POST', payload);
          closeModal();
          toast(isEn ? 'Account settings updated' : 'تم حفظ البريد الإلكتروني وإعدادات الحساب بنجاح');
        } catch (err) {
          toast(err.message, true);
        } finally {
          if (btn) {
            btn.disabled = false;
            btn.textContent = orig;
          }
        }
      });
    } catch (err) {
      closeModal();
      toast(err.message, true);
    }
  }

  function renderStudentInfoCard(info, meta = {}) {
    if (!info) return '';
    const trackLabel = info.track === 'international'
      ? (isEn ? 'International Track' : 'المسار الدولي')
      : (isEn ? 'National Track' : 'المسار الأهلي');
    const sectionLabel = info.section_gender === 'girls'
      ? (isEn ? 'Girls' : 'بنات')
      : info.section_gender === 'boys'
      ? (isEn ? 'Boys' : 'بنين')
      : '';
    const trackAndSection = sectionLabel ? `${trackLabel} (${sectionLabel})` : trackLabel;

    const items = [
      { label: isEn ? 'Student Name' : 'اسم الطالب', value: info.student_name || '—' },
      { label: isEn ? 'Student ID' : 'الرقم الأكاديمي', value: info.student_code || '—', mono: true },
      { label: isEn ? 'Grade Level' : 'المرحلة / السنة الدراسية', value: info.grade_level || '—' },
      { label: isEn ? 'Class / Section' : 'الصف والفصل الدراسي', value: info.class_name || '—' },
      { label: isEn ? 'Academic Year' : 'العام الدراسي', value: info.academic_year || '—', mono: true },
      { label: isEn ? 'Track & Section' : 'المسار والقسم', value: trackAndSection },
      { label: isEn ? 'Email' : 'البريد الإلكتروني', value: info.student_email || '—' }
    ];

    if (info.parent_name) {
      items.push({ label: isEn ? 'Parent / Guardian' : 'ولي الأمر', value: info.parent_name });
    }
    if (meta.subjectName) {
      items.push({ label: isEn ? 'Subject' : 'المادة', value: meta.subjectName });
    }
    if (meta.examTitle) {
      items.push({ label: isEn ? 'Exam' : 'الامتحان', value: meta.examTitle });
    }
    if (meta.submittedAt) {
      items.push({ label: isEn ? 'Submitted At' : 'وقت التسليم', value: meta.submittedAt, mono: true });
    }

    return `
      <div class="rao-student-info-card">
        <div class="rao-student-info-head">
          <strong>${esc(isEn ? 'Student & Submission Details' : 'بيانات الطالب وتفاصيل التسليم')}</strong>
          ${info.student_code ? `<span class="rao-badge rao-badge-brand">${esc(info.student_code)}</span>` : ''}
        </div>
        <div class="rao-student-info-grid">
          ${items
            .map(
              (it) => `<div class="rao-student-info-item">
                <span class="rao-student-info-label">${esc(it.label)}</span>
                <strong class="rao-student-info-value${it.mono ? ' tabular-nums' : ''}">${esc(it.value)}</strong>
              </div>`
            )
            .join('')}
        </div>
      </div>
    `;
  }

  function confirmAction(message) {
    return window.confirm(message || (isEn ? 'Are you sure you want to proceed?' : 'هل أنت متأكد من تنفيذ هذا الإجراء؟'));
  }

  function exportCsv(filename, headers, rows) {
    const csvCell = (val) => {
      let s = val === null || val === undefined ? '' : String(val);
      s = s.replace(/\r?\n/g, ' ');
      if (/^[=+\-@\t\r]/.test(s)) {
        s = "'" + s;
      }
      return '"' + s.replace(/"/g, '""') + '"';
    };
    const lines = [
      headers.map(csvCell).join(','),
      ...rows.map((row) => row.map(csvCell).join(','))
    ];
    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }

  function setTabBadge(tabId, count, tone = 'brand') {
    let targets = Array.from(
      document.querySelectorAll(`.rao-nav-tab[data-tab-target="${tabId}"], .rao-mobile-nav-btn[data-tab-target="${tabId}"]`)
    );
    if (!targets.length) {
      const single = document.querySelector(`.rao-nav-tab[data-tab-target="${tabId}"]`);
      if (single) targets = [single];
    }
    if (!targets.length) return;
    const show = count !== null && count !== undefined && count !== '' && Number(count) !== 0 && count !== '0';
    targets.forEach((btn) => {
      let badge = btn.querySelector('.rao-tab-badge');
      if (!show) {
        if (badge) badge.remove();
        return;
      }
      if (!badge) {
        badge = document.createElement('span');
        btn.appendChild(badge);
      }
      badge.className = `rao-tab-badge is-${tone}`;
      badge.textContent = String(count);
    });
  }

  function roleLabel(role) {
    const map = {
      school_admin: isEn ? 'School Admin' : 'مدير المدرسة',
      school_scheduler: isEn ? 'Schedule Supervisor' : 'مشرف الجداول',
      school_student_affairs: isEn ? 'Student Affairs' : 'شؤون الطلاب',
      school_teacher: isEn ? 'Teacher' : 'معلم',
      school_student: isEn ? 'Student' : 'طالب',
      school_parent: isEn ? 'Parent' : 'ولي أمر',
      school_bus_driver: isEn ? 'Bus Supervisor' : 'مشرف حافلة'
    };
    return map[role] || role;
  }

  function mountUserPicker(container, opts = {}) {
    if (!container) return null;
    const {
      name = 'user_id',
      role = '',
      placeholder = isEn ? 'Type name, username, code, or email...' : 'ابحث بالاسم أو اسم المستخدم أو الكود أو البريد...',
      initial = null,
      emptyValue = '',
      onChange = null
    } = opts;

    container.innerHTML = `
      <div class="rao-picker">
        <input type="hidden" name="${esc(name)}" value="${initial && initial.id ? esc(initial.id) : esc(emptyValue)}">
        <div class="rao-picker-chip-wrap" style="${initial && initial.id ? '' : 'display:none;'}"></div>
        <input type="search" class="rao-input rao-picker-input" autocomplete="off" placeholder="${esc(placeholder)}">
        <div class="rao-picker-results"></div>
      </div>
    `;

    const root = container.querySelector('.rao-picker');
    const hidden = container.querySelector(`input[name="${name}"]`);
    const chipWrap = container.querySelector('.rao-picker-chip-wrap');
    const searchInput = container.querySelector('.rao-picker-input');
    const resultsBox = container.querySelector('.rao-picker-results');

    let timer = null;
    let ac = null;

    function formatMeta(u) {
      const bits = [];
      if (u.username) bits.push(u.username);
      if (u.profile && u.profile.student_code) bits.push(u.profile.student_code);
      if (u.profile && u.profile.class_name) bits.push(u.profile.class_name);
      else if (u.email) bits.push(u.email);
      return bits.join(' · ');
    }

    function renderChip(u) {
      if (!u || !u.id) {
        chipWrap.style.display = 'none';
        chipWrap.innerHTML = '';
        searchInput.style.display = '';
        return;
      }
      const metaText = formatMeta(u);
      chipWrap.style.display = 'block';
      searchInput.style.display = 'none';
      chipWrap.innerHTML = `
        <div class="rao-picker-chip">
          <div>
            <strong>${esc(u.display_name || '')}</strong>
            ${metaText ? `<div style="font-size:0.76rem;color:var(--ink-muted);">${esc(metaText)}</div>` : ''}
          </div>
          <button type="button" class="rao-picker-chip-clear" aria-label="${esc(isEn ? 'Clear selection' : 'إزالة الاختيار')}">×</button>
        </div>
      `;
      chipWrap.querySelector('.rao-picker-chip-clear')?.addEventListener('click', () => {
        clear();
        searchInput.focus();
      });
    }

    function setSelected(u) {
      if (!u || !u.id) {
        clear();
        return;
      }
      hidden.value = String(u.id);
      renderChip(u);
      resultsBox.classList.remove('is-open');
      hidden.dispatchEvent(new Event('change', { bubbles: true }));
      if (typeof onChange === 'function') onChange(u);
    }

    function clear() {
      hidden.value = String(emptyValue);
      searchInput.value = '';
      renderChip(null);
      resultsBox.classList.remove('is-open');
      hidden.dispatchEvent(new Event('change', { bubbles: true }));
      if (typeof onChange === 'function') onChange(null);
    }

    async function runQuery(q) {
      if (ac) ac.abort();
      ac = new AbortController();
      resultsBox.classList.add('is-open');
      resultsBox.innerHTML = `<div class="rao-picker-empty">${esc(isEn ? 'Searching...' : 'جاري البحث...')}</div>`;
      try {
        const qs = new URLSearchParams({ limit: '15' });
        if (role) qs.set('role', role);
        if (q) qs.set('q', q);
        const list = await request('/users?' + qs.toString(), 'GET', null, { signal: ac.signal });
        if (!Array.isArray(list) || !list.length) {
          resultsBox.innerHTML = `<div class="rao-picker-empty">${esc(isEn ? 'No matching accounts found.' : 'لا توجد نتائج مطابقة.')}</div>`;
          return;
        }
        resultsBox.innerHTML = list
          .map(
            (u) => `<button type="button" class="rao-picker-item" data-uid="${u.id}">
              <strong>${esc(u.display_name)}</strong>
              <small>${esc(formatMeta(u))}</small>
            </button>`
          )
          .join('');
        resultsBox.querySelectorAll('.rao-picker-item').forEach((btn, idx) => {
          btn.addEventListener('click', () => setSelected(list[idx]));
        });
      } catch (err) {
        if (err && err.name === 'AbortError') return;
        resultsBox.innerHTML = `<div class="rao-picker-empty">${esc(err.message || 'Error')}</div>`;
      }
    }

    searchInput.addEventListener('input', () => {
      const q = searchInput.value.trim();
      clearTimeout(timer);
      timer = setTimeout(() => runQuery(q), 280);
    });

    searchInput.addEventListener('focus', () => {
      runQuery(searchInput.value.trim());
    });

    document.addEventListener('click', (e) => {
      if (!root.contains(e.target)) {
        resultsBox.classList.remove('is-open');
      }
    });

    if (initial && initial.id) {
      renderChip(initial);
    }

    return {
      setSelected,
      clear,
      getValue: () => hidden.value
    };
  }

  function paginateSlice(list, page = 1, perPage = 10) {
    const arr = Array.isArray(list) ? list : [];
    const safePerPage = Math.max(1, Number(perPage) || 10);
    const total = arr.length;
    const totalPages = Math.max(1, Math.ceil(total / safePerPage));
    const safePage = Math.max(1, Math.min(Number(page) || 1, totalPages));
    const start = (safePage - 1) * safePerPage;
    return {
      items: arr.slice(start, start + safePerPage),
      page: safePage,
      perPage: safePerPage,
      total,
      totalPages,
      startIdx: total ? start + 1 : 0,
      endIdx: Math.min(total, start + safePerPage)
    };
  }

  function buildPageRange(current, total) {
    const tot = Math.max(1, Number(total) || 1);
    const cur = Math.max(1, Math.min(Number(current) || 1, tot));
    if (tot <= 7) {
      const all = [];
      for (let i = 1; i <= tot; i++) all.push(i);
      return all;
    }
    const pages = [1];
    const left = Math.max(2, cur - 1);
    const right = Math.min(tot - 1, cur + 1);
    if (left > 2) pages.push('...');
    for (let i = left; i <= right; i++) pages.push(i);
    if (right < tot - 1) pages.push('...');
    pages.push(tot);
    return pages;
  }

  function renderPagination(containerEl, pageOrOpts, totalPagesArg, totalArg, onPageChangeArg) {
    if (!containerEl) return;
    let opts;
    if (pageOrOpts && typeof pageOrOpts === 'object') {
      opts = pageOrOpts;
    } else {
      opts = {
        page: pageOrOpts,
        totalPages: totalPagesArg,
        total: totalArg,
        onPageChange: onPageChangeArg
      };
    }

    const total = Number(opts.total || 0);
    const totalPages = Math.max(1, Number(opts.totalPages || 1));
    const page = Math.max(1, Math.min(Number(opts.page || 1), totalPages));
    const perPage = Number(opts.perPage || 0);
    const onPageChange = typeof opts.onPageChange === 'function' ? opts.onPageChange : null;

    if (!total || totalPages <= 1) {
      if (opts.showSinglePageTotal && total > 0) {
        containerEl.innerHTML = `<div class="rao-pagination"><span class="rao-pg-info">${esc(isEn ? `Total: ${total}` : `إجمالي السجلات: ${total}`)}</span></div>`;
      } else {
        containerEl.innerHTML = '';
      }
      return;
    }

    let infoTxt;
    if (perPage > 0) {
      const from = (page - 1) * perPage + 1;
      const to = Math.min(total, page * perPage);
      infoTxt = isEn ? `Showing ${from}–${to} of ${total}` : `عرض ${from}–${to} من ${total}`;
    } else {
      infoTxt = isEn ? `Page ${page} of ${totalPages} (${total} total)` : `صفحة ${page} من ${totalPages} (الإجمالي: ${total})`;
    }

    const prevLbl = isEn ? '‹ Prev' : '‹ السابق';
    const nextLbl = isEn ? 'Next ›' : 'التالي ›';
    const tokens = buildPageRange(page, totalPages);

    const numsHtml = tokens
      .map((tok) => {
        if (tok === '...') {
          return '<span class="rao-pg-ellipsis" aria-hidden="true">…</span>';
        }
        const active = tok === page;
        return `<button type="button" class="rao-pg-btn${active ? ' is-active' : ''}" data-pg="${tok}"${active ? ' aria-current="page"' : ''}>${tok}</button>`;
      })
      .join('');

    containerEl.innerHTML = `
      <nav class="rao-pagination" aria-label="${esc(isEn ? 'Table Pagination' : 'ترقيم صفحات الجدول')}">
        <span class="rao-pg-info">${esc(infoTxt)}</span>
        <div class="rao-pg-controls">
          <button type="button" class="rao-pg-btn rao-pg-nav pg-prev" data-pg="${page - 1}" ${page <= 1 ? 'disabled' : ''}>${esc(prevLbl)}</button>
          ${numsHtml}
          <button type="button" class="rao-pg-btn rao-pg-nav pg-next" data-pg="${page + 1}" ${page >= totalPages ? 'disabled' : ''}>${esc(nextLbl)}</button>
        </div>
      </nav>
    `;

    if (onPageChange && typeof containerEl.querySelectorAll === 'function') {
      containerEl.querySelectorAll('.rao-pg-btn[data-pg]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          const targetPage = Number(btn.getAttribute('data-pg'));
          if (targetPage >= 1 && targetPage <= totalPages && targetPage !== page) {
            onPageChange(targetPage);
          }
        });
      });
    }
  }

  function renderPaginatedList(containerEl, list, opts = {}) {
    if (!containerEl) return { goTo() {}, getPage: () => 1 };
    const arr = Array.isArray(list) ? list : [];
    const perPage = Math.max(1, Number(opts.perPage) || 10);
    let curPage = Math.max(1, Number(opts.page) || 1);
    const renderItems = typeof opts.renderItems === 'function' ? opts.renderItems : () => '';
    const emptyHtml = opts.emptyHtml || `<div class="rao-empty">${esc(isEn ? 'No records found.' : 'لا توجد سجلات.')}</div>`;

    function draw(targetPage, isUserPageTurn = false) {
      const slice = paginateSlice(arr, targetPage, perPage);
      curPage = slice.page;
      if (!slice.total) {
        containerEl.innerHTML = emptyHtml;
        if (typeof opts.onAfterRender === 'function') opts.onAfterRender(containerEl, slice);
        return;
      }
      containerEl.innerHTML = `${renderItems(slice.items, slice)}<div class="rao-pg-slot"></div>`;
      const slot = containerEl.querySelector('.rao-pg-slot');
      if (slot) {
        renderPagination(slot, {
          page: slice.page,
          totalPages: slice.totalPages,
          total: slice.total,
          perPage: slice.perPage,
          onPageChange: (nextP) => {
            draw(nextP, true);
            if (opts.scrollToTop && typeof containerEl.scrollIntoView === 'function') {
              containerEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
          }
        });
      }
      enhanceMobileTables(containerEl);
      if (typeof opts.onAfterRender === 'function') opts.onAfterRender(containerEl, slice);
      if (isUserPageTurn && typeof opts.onPageChange === 'function') opts.onPageChange(curPage);
    }

    draw(curPage, false);
    return {
      goTo: (p) => draw(p, false),
      getPage: () => curPage
    };
  }

  document.addEventListener('DOMContentLoaded', initShell);

  window.RowadAPI = {
    cfg,
    isEn,
    DAY_NAMES,
    PERIOD_TIMES,
    SUBJECT_PALETTE,
    esc,
    toast,
    confirmAction,
    exportCsv,
    request,
    openModal,
    closeModal,
    renderTimetableGrid,
    openTeacherScheduleModal,
    attBadge,
    boardingBadge,
    renderStudentInfoCard,
    enhanceMobileTables,
    paginateSlice,
    buildPageRange,
    renderPagination,
    renderPaginatedList,
    setTabBadge,
    roleLabel,
    mountUserPicker
  };
})(window);
