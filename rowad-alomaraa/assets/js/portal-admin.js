/**
 * School Admin Portal Controller (Lazy-Loaded & Hierarchical Drill-Down).
 */
(function (window) {
  'use strict';
  const { request, esc, toast, confirmAction, openModal, closeModal, renderTimetableGrid, openTeacherScheduleModal, DAY_NAMES, PERIOD_TIMES, isEn, SUBJECT_PALETTE, roleLabel, renderPagination, paginateSlice } = window.RowadAPI;

  let gradesCatalog = [];
  let specialtiesCatalog = [];
  let classesCache = [];
  let subjectsCache = [];
  let teachersCache = [];
  let driversCache = [];
  let busesCache = [];
  let newsCache = [];
  let currentTimetableSlots = [];
  let adminChart = null;

  let catalogPromise = null;
  let specialtiesPromise = null;
  let classesPromise = null;
  let subjectsModalPromise = null;
  let teachersPromise = null;
  let driversPromise = null;
  let busesPromise = null;

  let acadSearchTimer = null;
  let studentSearchTimer = null;
  let staffSearchTimer = null;
  let parentSearchTimer = null;
  let linkSearchTimer = null;

  const loadedTabs = {
    overview: false,
    academics: false,
    users: false,
    timetable: false,
    buses: false,
    news: false
  };

  const acadState = {
    track: '',
    stage: '',
    grade: '',
    q: '',
    subtab: 'classes',
    loadedSig: { classes: '', subjects: '', assigns: '' },
    pages: { classes: 1, subjects: 1, assigns: 1 }
  };

  const usersSubState = {
    active: 'students',
    loaded: { students: false, staff: false, parents: false, links: false }
  };

  const studentsState = {
    selectedClass: null,
    classPage: 1,
    page: 1,
    perPage: 15,
    total: 0,
    totalPages: 1,
    items: [],
    q: '',
    track: '',
    stage: ''
  };

  const staffState = { page: 1, perPage: 12, total: 0, totalPages: 1, items: [] };
  const parentsState = { page: 1, perPage: 12, total: 0, totalPages: 1, items: [] };
  const linksState = { page: 1, perPage: 12, total: 0, totalPages: 1 };

  let busesPage = 1;
  let newsPage = 1;
  let ttViewMode = 'class';

  function bindSubtabGroup(attr, panelPrefix, defaultKey, onActivate = null) {
    const btns = document.querySelectorAll(`.rao-subtab[${attr}]`);
    const activate = (key, triggerCb = false) => {
      btns.forEach((b) => {
        const isActive = b.getAttribute(attr) === key;
        b.classList.toggle('is-active', isActive);
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
        const panel = document.getElementById(panelPrefix + b.getAttribute(attr));
        if (panel) panel.hidden = !isActive;
      });
      if (triggerCb && typeof onActivate === 'function') {
        onActivate(key);
      }
    };
    btns.forEach((btn) => {
      btn.addEventListener('click', () => activate(btn.getAttribute(attr), true));
    });
    activate(defaultKey, false);
  }

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = String(value);
  }

  function gradeLabel(gc) {
    return isEn ? gc.name_en : gc.name_ar;
  }

  function populateCatalogFilterOptions() {
    const gradeSel = document.getElementById('admin-acad-grade');
    if (!gradeSel) return;
    const filteredGrades = gradesCatalog.filter(
      (g) => (!acadState.track || g.track === acadState.track) && (!acadState.stage || g.stage_key === acadState.stage)
    );
    const cur = acadState.grade;
    gradeSel.innerHTML = `<option value="">${isEn ? 'All Grades' : 'كل الصفوف الدراسية'}</option>` +
      filteredGrades.map((g) => `<option value="${esc(g.grade_code)}">${esc(gradeLabel(g))} (${esc(g.class_count)} / ${esc(g.subject_count)})</option>`).join('');
    if (filteredGrades.some((g) => g.grade_code === cur)) {
      gradeSel.value = cur;
    } else {
      acadState.grade = '';
      gradeSel.value = '';
    }
  }

  async function ensureCatalog(force = false) {
    if (!force && gradesCatalog.length) return gradesCatalog;
    if (!force && catalogPromise) return catalogPromise;
    catalogPromise = request('/grades-catalog')
      .then((rows) => {
        gradesCatalog = Array.isArray(rows) ? rows : [];
        populateCatalogFilterOptions();
        return gradesCatalog;
      })
      .finally(() => {
        catalogPromise = null;
      });
    return catalogPromise;
  }

  async function ensureClassesDirectory(force = false) {
    if (!force && classesCache.length) return classesCache;
    if (!force && classesPromise) return classesPromise;
    classesPromise = request('/classes')
      .then((rows) => {
        classesCache = Array.isArray(rows) ? rows : [];
        populateTimetableClassSelect();
        return classesCache;
      })
      .finally(() => {
        classesPromise = null;
      });
    return classesPromise;
  }

  async function ensureAllSubjectsForModal(force = false) {
    if (!force && subjectsCache.length) return subjectsCache;
    if (!force && subjectsModalPromise) return subjectsModalPromise;
    subjectsModalPromise = request('/subjects')
      .then((rows) => {
        subjectsCache = Array.isArray(rows) ? rows : [];
        return subjectsCache;
      })
      .finally(() => {
        subjectsModalPromise = null;
      });
    return subjectsModalPromise;
  }

  async function ensureTeachers(force = false) {
    if (!force && teachersCache.length) return teachersCache;
    if (!force && teachersPromise) return teachersPromise;
    teachersPromise = request('/users?role=school_teacher&limit=100')
      .then((rows) => {
        teachersCache = Array.isArray(rows) ? rows : [];
        const tSel = document.getElementById('admin-tt-teacher-filter');
        if (tSel && teachersCache.length) {
          const prev = tSel.value;
          tSel.innerHTML = teachersCache.map((t) => `<option value="${t.id}">${esc(t.display_name)}</option>`).join('');
          if (prev && teachersCache.some((t) => String(t.id) === String(prev))) {
            tSel.value = prev;
          }
        }
        return teachersCache;
      })
      .finally(() => {
        teachersPromise = null;
      });
    return teachersPromise;
  }

  async function ensureSpecialties(force = false) {
    if (!force && specialtiesCatalog.length) return specialtiesCatalog;
    if (!force && specialtiesPromise) return specialtiesPromise;
    specialtiesPromise = request('/specialties')
      .then((rows) => {
        specialtiesCatalog = Array.isArray(rows) ? rows : [];
        return specialtiesCatalog;
      })
      .finally(() => {
        specialtiesPromise = null;
      });
    return specialtiesPromise;
  }

  async function ensureDrivers(force = false) {
    if (!force && driversCache.length) return driversCache;
    if (!force && driversPromise) return driversPromise;
    driversPromise = request('/users?role=school_bus_driver&limit=100')
      .then((rows) => {
        driversCache = Array.isArray(rows) ? rows : [];
        return driversCache;
      })
      .finally(() => {
        driversPromise = null;
      });
    return driversPromise;
  }

  async function ensureBuses(force = false) {
    if (!force && busesCache.length) return busesCache;
    if (!force && busesPromise) return busesPromise;
    busesPromise = request('/buses')
      .then((rows) => {
        busesCache = Array.isArray(rows) ? rows : [];
        return busesCache;
      })
      .finally(() => {
        busesPromise = null;
      });
    return busesPromise;
  }

  async function loadOverview() {
    loadedTabs.overview = true;
    const kpiWrap = document.getElementById('admin-kpis');
    if (!kpiWrap) return;
    try {
      const stats = await request('/admin/overview');
      kpiWrap.innerHTML = `
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Enrolled Students' : 'إجمالي الطلاب'}</span><strong class="rao-kpi-value">${esc(stats.students)}</strong><span class="rao-kpi-sub">${isEn ? 'Active profiles' : 'ملف طالب مسجل'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Faculty Teachers' : 'المعلمون'}</span><strong class="rao-kpi-value">${esc(stats.teachers)}</strong><span class="rao-kpi-sub">${esc(stats.classes)} ${isEn ? 'Classes' : 'فصول دراسية'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? "Today's Attendance" : 'نسبة الحضور اليوم'}</span><strong class="rao-kpi-value">${esc(stats.att_rate)}%</strong><span class="rao-kpi-sub">${esc(stats.exams)} ${isEn ? 'Exams' : 'امتحانات'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Active Buses' : 'الحافلات النشطة الآن'}</span><strong class="rao-kpi-value">${esc(stats.active_buses)} / ${esc(stats.total_buses)}</strong><span class="rao-kpi-sub">${isEn ? 'Live GPS fleet' : 'بث مباشر على الخريطة'}</span></div>
      `;

      // Seed sub-tab counts directly from cached overview without firing extra queries.
      if (stats.students !== undefined) setText('users-cnt-students', stats.students);
      if (stats.staff !== undefined) setText('users-cnt-staff', stats.staff);
      if (stats.parents !== undefined) setText('users-cnt-parents', stats.parents);
      if (stats.links !== undefined) setText('users-cnt-links', stats.links);
      if (stats.classes !== undefined) setText('acad-cnt-classes', stats.classes);

      const canvas = document.getElementById('admin-track-chart');
      if (canvas && window.Chart) {
        const labels = [];
        const counts = [];
        (stats.track_split || []).forEach((item) => {
          labels.push(item.track === 'international' ? 'International (EN)' : 'الأهلية (عربي)');
          counts.push(Number(item.cnt || 0));
        });
        if (adminChart) adminChart.destroy();
        adminChart = new window.Chart(canvas, {
          type: 'doughnut',
          data: {
            labels: labels.length ? labels : [isEn ? 'No data' : 'لا توجد بيانات'],
            datasets: [{ data: counts.length ? counts : [1], backgroundColor: ['#0C7177', '#74256D', '#B3B97D'] }]
          },
          options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
      }
    } catch (err) {
      loadedTabs.overview = false;
      toast(err.message, true);
    }
  }

  function buildAcadQuery(page, perPage = 10) {
    const qs = new URLSearchParams({
      page: String(Math.max(1, page)),
      per_page: String(perPage)
    });
    if (acadState.track) qs.set('track', acadState.track);
    if (acadState.stage) qs.set('stage_key', acadState.stage);
    if (acadState.grade) qs.set('grade_code', acadState.grade);
    if ((acadState.q || '').trim()) qs.set('q', acadState.q.trim());
    return qs;
  }

  function currentAcadFilterSig() {
    return `${acadState.track}|${acadState.stage}|${acadState.grade}|${(acadState.q || '').trim()}`;
  }

  async function loadAcadClasses(page = 1) {
    const wrap = document.getElementById('admin-classes-table');
    const pgEl = document.getElementById('admin-classes-pagination');
    if (!wrap) return;
    acadState.pages.classes = Math.max(1, page);
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading classes...' : 'جاري تحميل الفصول...')}</div>`;
    try {
      await ensureCatalog();
      const res = await request('/classes?' + buildAcadQuery(acadState.pages.classes, 10).toString());
      const items = (res && res.items) || [];
      const total = Number((res && res.total) || 0);
      const totalPages = Number((res && res.total_pages) || 1);
      acadState.pages.classes = Number((res && res.page) || 1);
      acadState.loadedSig.classes = currentAcadFilterSig();
      setText('acad-cnt-classes', total);

      wrap.innerHTML = items.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Class & Grade' : 'الفصل والصف'}</th><th>${isEn ? 'Coverage' : 'تغطية المواد'}</th><th>${isEn ? 'Students' : 'الطلاب'}</th><th></th></tr></thead><tbody>${items
            .map((c) => {
              const gLabel = isEn ? (c.grade_name_en || c.grade_level || '—') : (c.grade_name_ar || c.grade_level || '—');
              const covOk = Number(c.grade_subjects_count || 0) > 0 && Number(c.assigned_subjects_count || 0) >= Number(c.grade_subjects_count || 0);
              return `<tr>
                <td><strong>${esc(c.name)}</strong><br><small style="color:var(--ink-muted);">${esc(gLabel)} · ${esc(c.track === 'international' ? 'EN' : 'أهلي')}</small></td>
                <td><span class="rao-badge ${covOk ? 'rao-badge-success' : 'rao-badge-warning'}">${esc(c.assigned_subjects_count || 0)} / ${esc(c.grade_subjects_count || 0)}</span></td>
                <td class="tabular-nums">${esc(c.student_count)}</td>
                <td><button type="button" class="rao-btn rao-btn-ghost rao-btn-sm del-class" aria-label="${esc(isEn ? 'Delete class' : 'حذف الفصل')}" data-id="${c.id}">×</button></td>
              </tr>`;
            }).join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'No classes in this filter.' : 'لا توجد فصول مطابقة للاختيار.'}</div>`;

      renderPagination(pgEl, { page: acadState.pages.classes, totalPages, total, perPage: 10, onPageChange: (p) => loadAcadClasses(p) });
      wrap.querySelectorAll('.del-class').forEach((btn) =>
        btn.addEventListener('click', async () => {
          if (!confirmAction(isEn ? 'Delete this class?' : 'هل أنت متأكد من حذف هذا الفصل؟')) return;
          try {
            await request(`/classes/${btn.dataset.id}`, 'DELETE');
            toast(isEn ? 'Class removed' : 'تم حذف الفصل');
            classesCache = [];
            gradesCatalog = [];
            acadState.loadedSig.assigns = '';
            await loadAcadClasses(acadState.pages.classes);
            if (loadedTabs.overview) loadOverview();
          } catch (err) {
            toast(err.message, true);
          }
        })
      );
    } catch (err) {
      wrap.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  async function loadAcadSubjects(page = 1) {
    const wrap = document.getElementById('admin-subjects-table');
    const pgEl = document.getElementById('admin-subjects-pagination');
    if (!wrap) return;
    acadState.pages.subjects = Math.max(1, page);
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading subjects...' : 'جاري تحميل المواد...')}</div>`;
    try {
      await ensureCatalog();
      const res = await request('/subjects?' + buildAcadQuery(acadState.pages.subjects, 10).toString());
      const items = (res && res.items) || [];
      const total = Number((res && res.total) || 0);
      const totalPages = Number((res && res.total_pages) || 1);
      acadState.pages.subjects = Number((res && res.page) || 1);
      acadState.loadedSig.subjects = currentAcadFilterSig();
      setText('acad-cnt-subjects', total);

      wrap.innerHTML = items.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Grade' : 'الصف'}</th><th>${isEn ? 'Periods/wk' : 'الحصص'}</th><th></th></tr></thead><tbody>${items
            .map((s) => {
              const gLabel = isEn ? (s.grade_name_en || s.grade_level || 'General') : (s.grade_name_ar || s.grade_level || 'عام');
              return `<tr>
                <td><span style="display:inline-flex;align-items:center;gap:0.45rem;"><span class="rao-tt-dot" style="--slot-accent:${esc(s.color_hex || '#0C7177')};"></span><strong>${esc(s.name)}</strong></span><br><small><code>${esc(s.code)}</code></small></td>
                <td><small>${esc(gLabel)}</small></td>
                <td class="tabular-nums"><span class="rao-badge">${esc(s.weekly_periods || 3)} ${isEn ? '/wk' : 'حصص'}</span></td>
                <td><button type="button" class="rao-btn rao-btn-ghost rao-btn-sm del-subject" aria-label="${esc(isEn ? 'Delete subject' : 'حذف المادة')}" data-id="${s.id}">×</button></td>
              </tr>`;
            }).join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'No subjects in this filter.' : 'لا توجد مواد مضافة لهذا الصف بعد.'}</div>`;

      renderPagination(pgEl, { page: acadState.pages.subjects, totalPages, total, perPage: 10, onPageChange: (p) => loadAcadSubjects(p) });
      wrap.querySelectorAll('.del-subject').forEach((btn) =>
        btn.addEventListener('click', async () => {
          if (!confirmAction(isEn ? 'Delete this subject?' : 'هل أنت متأكد من حذف هذه المادة؟')) return;
          try {
            await request(`/subjects/${btn.dataset.id}`, 'DELETE');
            toast(isEn ? 'Subject removed' : 'تم حذف المادة');
            subjectsCache = [];
            gradesCatalog = [];
            acadState.loadedSig.classes = '';
            acadState.loadedSig.assigns = '';
            await loadAcadSubjects(acadState.pages.subjects);
          } catch (err) {
            toast(err.message, true);
          }
        })
      );
    } catch (err) {
      wrap.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  async function loadAcadAssigns(page = 1) {
    const wrap = document.getElementById('admin-assign-table');
    const pgEl = document.getElementById('admin-assign-pagination');
    if (!wrap) return;
    acadState.pages.assigns = Math.max(1, page);
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading assignments...' : 'جاري تحميل الإسنادات...')}</div>`;
    try {
      const res = await request('/class-subjects?' + buildAcadQuery(acadState.pages.assigns, 10).toString());
      const items = (res && res.items) || [];
      const total = Number((res && res.total) || 0);
      const totalPages = Number((res && res.total_pages) || 1);
      acadState.pages.assigns = Number((res && res.page) || 1);
      acadState.loadedSig.assigns = currentAcadFilterSig();
      setText('acad-cnt-assigns', total);

      wrap.innerHTML = items.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Class' : 'الفصل'}</th><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Teacher' : 'المعلم'}</th></tr></thead><tbody>${items
            .map((a) => `<tr><td>${esc(a.class_name)}</td><td><span style="display:inline-flex;align-items:center;gap:0.4rem;"><span class="rao-tt-dot" style="--slot-accent:${esc(a.color_hex || '#0C7177')};"></span>${esc(a.subject_name)}</span></td><td>${esc(a.teacher_name)}</td></tr>`)
            .join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'No teacher assignments for this filter.' : 'لا توجد مواد مسندة لمعلمين في هذا النطاق.'}</div>`;

      renderPagination(pgEl, { page: acadState.pages.assigns, totalPages, total, perPage: 10, onPageChange: (p) => loadAcadAssigns(p) });
    } catch (err) {
      wrap.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  function loadActiveAcadSubtab(page = null) {
    const key = acadState.subtab || 'classes';
    const p = page !== null ? page : (acadState.pages[key] || 1);
    if (key === 'subjects') return loadAcadSubjects(p);
    if (key === 'assigns') return loadAcadAssigns(p);
    return loadAcadClasses(p);
  }

  function renderUserCredentialsTable(containerEl, list, emptyMsg, opts = {}) {
    if (!containerEl) return;
    const includeDetails = Boolean(opts.includeDetails);
    containerEl.innerHTML = list.length
      ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Name' : 'الاسم'}</th><th>${isEn ? 'Username' : 'المستخدم'}</th><th>${includeDetails ? (isEn ? 'Code & Class' : 'الكود والفصل') : (isEn ? 'Role & Specialty' : 'الدور والتخصص')}</th><th>${isEn ? 'Email' : 'البريد'}</th><th>${isEn ? 'Actions' : 'إدارة الحساب'}</th></tr></thead><tbody>${list
          .map((u) => {
            const specLabels = isEn ? (u.specialty_labels_en || []) : (u.specialty_labels_ar || []);
            const specPills = u.role === 'school_teacher' && specLabels.length
              ? `<div style="display:flex;gap:0.3rem;flex-wrap:wrap;margin-top:0.3rem;">${specLabels.map((lbl) => `<span class="rao-badge rao-badge-gold">${esc(lbl)}</span>`).join('')}</div>`
              : '';
            const col3 = includeDetails
              ? (u.profile ? `<code>${esc(u.profile.student_code || '—')}</code>${u.profile.class_name ? '<br><small style="color:var(--ink-muted);">' + esc(u.profile.class_name) + '</small>' : ''}` : '—')
              : `<span class="rao-badge rao-badge-brand">${esc(roleLabel(u.role))}</span>${specPills}`;
            return `<tr>
              <td><strong>${esc(u.display_name)}</strong></td>
              <td><code>${esc(u.username)}</code></td>
              <td>${col3}</td>
              <td><small style="color:var(--ink-muted);">${esc(u.email || '—')}</small></td>
              <td><div class="rao-td-actions">
                ${u.role === 'school_teacher' ? `<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-edit-specialty" data-id="${u.id}">${isEn ? 'Specialty' : 'التخصص'}</button>` : ''}
                <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm btn-edit-creds" data-id="${u.id}">${isEn ? 'Username / Password' : 'تعديل البيانات وكلمة المرور'}</button>
              </div></td>
            </tr>`;
          })
          .join('')}</tbody></table></div>`
      : `<div class="rao-empty">${esc(emptyMsg)}</div>`;

    containerEl.querySelectorAll('.btn-edit-creds').forEach((btn) =>
      btn.addEventListener('click', () => {
        const u = list.find((x) => Number(x.id) === Number(btn.dataset.id));
        if (u) openUserCredentialsModal(u);
      })
    );
    containerEl.querySelectorAll('.btn-edit-specialty').forEach((btn) =>
      btn.addEventListener('click', () => {
        const u = list.find((x) => Number(x.id) === Number(btn.dataset.id));
        if (u) openTeacherSpecialtyModal(u);
      })
    );
  }

  async function openTeacherSpecialtyModal(teacher) {
    await ensureSpecialties();
    const curSpecs = new Set(Array.isArray(teacher.specialties) ? teacher.specialties : []);
    const curTrk = teacher.teacher_track || 'both';
    openModal(
      isEn ? `Teaching Specialty — ${teacher.display_name}` : `التخصص العلمي للمعلم — ${teacher.display_name}`,
      `<form id="form-teacher-spec" style="display:grid;gap:0.9rem;">
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Approved Teaching Subjects / Specializations' : 'التخصصات المعتمدة للتدريس (تحدد المواد المتاحة لإسنادها لهذا المعلم)'}</label>
          <div class="rao-spec-grid">
            ${specialtiesCatalog
              .map((sp) => `<label class="rao-spec-chip">
                <input type="checkbox" name="specialties[]" value="${esc(sp.key)}" ${curSpecs.has(sp.key) ? 'checked' : ''}>
                <span>${esc(isEn ? sp.label_en : sp.label_ar)}</span>
              </label>`)
              .join('')}
          </div>
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Eligible School Track' : 'المسار المسموح بالتدريس فيه'}</label>
          <select name="teacher_track" class="rao-select">
            <option value="both" ${curTrk === 'both' ? 'selected' : ''}>${isEn ? 'Both National & International' : 'كلا المسارين (الأهلي والدولي)'}</option>
            <option value="national" ${curTrk === 'national' ? 'selected' : ''}>${isEn ? 'National Track Only (AR)' : 'المسار الأهلي فقط'}</option>
            <option value="international" ${curTrk === 'international' ? 'selected' : ''}>${isEn ? 'International Track Only (EN)' : 'المسار الدولي فقط'}</option>
          </select>
        </div>
        <button id="btn-save-teacher-spec" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Specialization' : 'حفظ التخصص'}</button>
      </form>`
    );

    document.getElementById('form-teacher-spec')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      const specs = fd.getAll('specialties[]');
      if (!specs.length) {
        toast(isEn ? 'Select at least one teaching specialty.' : 'يرجى اختيار تخصص واحد على الأقل للمعلم.', true);
        return;
      }
      const btn = document.getElementById('btn-save-teacher-spec');
      if (btn) btn.disabled = true;
      try {
        await request(`/users/${teacher.id}/specialty`, 'POST', {
          specialties: specs,
          teacher_track: String(fd.get('teacher_track') || 'both')
        });
        closeModal();
        toast(isEn ? 'Teacher specialty updated' : 'تم تحديث التخصص العلمي للمعلم بنجاح');
        teachersCache = [];
        await refreshActiveUsersSubtab();
      } catch (err) {
        toast(err.message, true);
      } finally {
        if (btn) btn.disabled = false;
      }
    });
  }

  async function renderStudentsClassDirectory() {
    const viewEl = document.getElementById('admin-students-view');
    const pgEl = document.getElementById('admin-students-pagination');
    if (!viewEl) return;
    viewEl.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading classes directory...' : 'جاري تحميل دليل الفصول...')}</div>`;
    try {
      await ensureClassesDirectory();
      const filtered = classesCache.filter((c) => {
        if (studentsState.track && c.track !== studentsState.track) return false;
        const stg = c.stage_key || '';
        if (studentsState.stage && stg !== studentsState.stage) return false;
        return true;
      });
      const pg = paginateSlice(filtered, studentsState.classPage, 9);
      studentsState.classPage = pg.page;

      if (!pg.items.length) {
        viewEl.innerHTML = `<div class="rao-empty">${esc(isEn ? 'No classes match these filters.' : 'لا توجد فصول مطابقة للتصفية المحددة.')}</div>`;
        if (pgEl) pgEl.innerHTML = '';
        return;
      }

      const hintTxt = isEn
        ? 'Select a class card below to view its students, or use the search box above to jump directly to any student.'
        : 'اختر بطاقة أي فصل لعرض طلابه مباشرة، أو استخدم خانة البحث أعلاه للوصول السريع لأي طالب.';

      const stageMap = {
        kg: isEn ? 'Kindergarten' : 'رياض الأطفال',
        primary: isEn ? 'Primary' : 'الابتدائية',
        intermediate: isEn ? 'Intermediate' : 'المتوسطة',
        secondary: isEn ? 'Secondary' : 'الثانوية'
      };

      viewEl.innerHTML = `
        <div class="rao-tt-hint" style="margin-bottom:1rem;">${esc(hintTxt)}</div>
        <div class="rao-class-picker-grid">
          ${pg.items
            .map((c) => {
              const gLabel = isEn ? (c.grade_name_en || c.grade_level || '') : (c.grade_name_ar || c.grade_level || '');
              const trkLbl = c.track === 'international' ? (isEn ? 'International' : 'المسار الدولي') : (isEn ? 'National' : 'المسار الأهلي');
              const stgLbl = stageMap[c.stage_key] || trkLbl;
              const cnt = Number(c.student_count || 0);
              return `<button type="button" class="rao-class-pick-card" data-class-id="${esc(c.id)}">
                <div class="rao-class-pick-top">
                  <span class="rao-badge">${esc(trkLbl)}</span>
                  <span class="rao-badge rao-badge-brand tabular-nums">${esc(cnt)} ${esc(isEn ? 'students' : 'طالب')}</span>
                </div>
                <div class="rao-class-pick-body">
                  <strong class="rao-class-pick-title">${esc(c.name)}</strong>
                  <div class="rao-class-pick-meta">${esc(gLabel)}</div>
                </div>
                <div class="rao-class-pick-foot">
                  <span>${esc(stgLbl)}</span>
                  <span class="rao-class-pick-action">${esc(isEn ? 'View Roster →' : 'عرض الطلاب ←')}</span>
                </div>
              </button>`;
            })
            .join('')}
        </div>
      `;

      renderPagination(pgEl, {
        page: pg.page,
        totalPages: pg.totalPages,
        total: pg.total,
        perPage: 9,
        onPageChange: (p) => {
          studentsState.classPage = p;
          renderStudentsClassDirectory();
        }
      });

      viewEl.querySelectorAll('.rao-class-pick-card[data-class-id]').forEach((card) => {
        card.addEventListener('click', () => {
          const cid = Number(card.getAttribute('data-class-id'));
          const found = classesCache.find((x) => Number(x.id) === cid);
          if (!found) return;
          studentsState.selectedClass = found;
          studentsState.page = 1;
          loadStudentsList(1);
        });
      });
    } catch (err) {
      viewEl.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  async function loadStudentsList(page = 1) {
    const viewEl = document.getElementById('admin-students-view');
    const pgEl = document.getElementById('admin-students-pagination');
    if (!viewEl) return;

    const q = (studentsState.q || '').trim();
    if (!studentsState.selectedClass && !q) {
      return renderStudentsClassDirectory();
    }

    studentsState.page = Math.max(1, page);
    viewEl.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading students...' : 'جاري تحميل الطلاب...')}</div>`;
    try {
      const qs = new URLSearchParams({
        role: 'school_student',
        page: String(studentsState.page),
        per_page: String(studentsState.perPage)
      });
      if (q) {
        qs.set('q', q);
        if (studentsState.track) qs.set('track', studentsState.track);
      } else if (studentsState.selectedClass) {
        qs.set('class_id', String(studentsState.selectedClass.id));
      }

      const res = await request('/users?' + qs.toString());
      studentsState.items = (res && res.items) || [];
      studentsState.total = Number((res && res.total) || 0);
      studentsState.page = Number((res && res.page) || 1);
      studentsState.totalPages = Number((res && res.total_pages) || 1);
      usersSubState.loaded.students = true;

      const backLbl = isEn ? '← Back to Classes' : '← العودة لقائمة الفصول';
      const barHtml = q
        ? `<div class="rao-drill-bar">
            <div>
              <strong>${esc(isEn ? 'Search results across all students' : 'نتائج البحث المباشر في جميع الطلاب')}</strong>
              <span class="rao-badge rao-badge-brand tabular-nums" style="margin-inline-start:0.5rem;">${esc(studentsState.total)}</span>
            </div>
            <button type="button" id="btn-clear-stu-search" class="rao-btn rao-btn-ghost rao-btn-sm">${esc(isEn ? 'Clear Search' : 'مسح البحث والعودة للفصول')}</button>
          </div>`
        : `<div class="rao-drill-bar">
            <div style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
              <button type="button" id="btn-back-to-classes" class="rao-btn rao-btn-ghost rao-btn-sm">${esc(backLbl)}</button>
              <strong>${esc(studentsState.selectedClass.name)}</strong>
              <span class="rao-badge rao-badge-brand tabular-nums">${esc(studentsState.total)} ${esc(isEn ? 'students' : 'طالب')}</span>
            </div>
          </div>`;

      viewEl.innerHTML = barHtml + '<div id="admin-students-table-inner"></div>';
      const innerTableEl = document.getElementById('admin-students-table-inner');
      renderUserCredentialsTable(
        innerTableEl,
        studentsState.items,
        isEn ? 'No students found in this view.' : 'لا يوجد طلاب مطابقون في هذا العرض.',
        { includeDetails: true }
      );

      document.getElementById('btn-back-to-classes')?.addEventListener('click', () => {
        studentsState.selectedClass = null;
        renderStudentsClassDirectory();
      });
      document.getElementById('btn-clear-stu-search')?.addEventListener('click', () => {
        const searchEl = document.getElementById('admin-student-search');
        if (searchEl) searchEl.value = '';
        studentsState.q = '';
        studentsState.selectedClass = null;
        renderStudentsClassDirectory();
      });

      renderPagination(pgEl, { page: studentsState.page, totalPages: studentsState.totalPages, total: studentsState.total, perPage: studentsState.perPage, onPageChange: (p) => loadStudentsList(p) });
    } catch (err) {
      viewEl.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  async function loadStaff(page = 1) {
    const wrap = document.getElementById('admin-staff-table');
    const pgEl = document.getElementById('admin-staff-pagination');
    if (!wrap) return;
    staffState.page = Math.max(1, page);
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading staff...' : 'جاري تحميل الهيئة...')}</div>`;
    try {
      const q = (document.getElementById('admin-staff-search')?.value || '').trim();
      const role = document.getElementById('admin-staff-role-filter')?.value || '';
      const qs = new URLSearchParams({
        page: String(staffState.page),
        per_page: String(staffState.perPage)
      });
      if (role) qs.set('role', role);
      else qs.set('role_group', 'staff');
      if (q) qs.set('q', q);

      const res = await request('/users?' + qs.toString());
      staffState.items = (res && res.items) || [];
      staffState.total = Number((res && res.total) || 0);
      staffState.page = Number((res && res.page) || 1);
      staffState.totalPages = Number((res && res.total_pages) || 1);
      usersSubState.loaded.staff = true;
      if (!q && !role) setText('users-cnt-staff', staffState.total);

      renderUserCredentialsTable(
        wrap,
        staffState.items,
        isEn ? 'No matching staff accounts.' : 'لا توجد حسابات مطابقة.',
        { includeDetails: false }
      );
      renderPagination(pgEl, { page: staffState.page, totalPages: staffState.totalPages, total: staffState.total, perPage: staffState.perPage, onPageChange: (p) => loadStaff(p) });
    } catch (err) {
      wrap.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  async function loadParents(page = 1) {
    const wrap = document.getElementById('admin-parents-table');
    const pgEl = document.getElementById('admin-parents-pagination');
    if (!wrap) return;
    parentsState.page = Math.max(1, page);
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading parents...' : 'جاري تحميل أولياء الأمور...')}</div>`;
    try {
      const q = (document.getElementById('admin-parent-search')?.value || '').trim();
      const qs = new URLSearchParams({
        role: 'school_parent',
        page: String(parentsState.page),
        per_page: String(parentsState.perPage)
      });
      if (q) qs.set('q', q);

      const res = await request('/users?' + qs.toString());
      parentsState.items = (res && res.items) || [];
      parentsState.total = Number((res && res.total) || 0);
      parentsState.page = Number((res && res.page) || 1);
      parentsState.totalPages = Number((res && res.total_pages) || 1);
      usersSubState.loaded.parents = true;
      if (!q) setText('users-cnt-parents', parentsState.total);

      renderUserCredentialsTable(
        wrap,
        parentsState.items,
        isEn ? 'No matching parent accounts.' : 'لا توجد حسابات أولياء أمور مطابقة.',
        { includeDetails: false }
      );
      renderPagination(pgEl, { page: parentsState.page, totalPages: parentsState.totalPages, total: parentsState.total, perPage: parentsState.perPage, onPageChange: (p) => loadParents(p) });
    } catch (err) {
      wrap.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  async function loadParentLinks(page = 1) {
    const wrap = document.getElementById('admin-links-table');
    const pgEl = document.getElementById('admin-links-pagination');
    if (!wrap) return;
    linksState.page = Math.max(1, page);
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading parent links...' : 'جاري تحميل روابط أولياء الأمور...')}</div>`;
    try {
      const q = (document.getElementById('admin-link-search')?.value || '').trim();
      const track = document.getElementById('admin-link-track')?.value || '';
      const qs = new URLSearchParams({
        page: String(linksState.page),
        per_page: String(linksState.perPage)
      });
      if (q) qs.set('q', q);
      if (track) qs.set('track', track);

      const res = await request('/parent-links?' + qs.toString());
      const links = (res && res.items) || [];
      linksState.total = Number((res && res.total) || links.length);
      linksState.page = Number((res && res.page) || 1);
      linksState.totalPages = Number((res && res.total_pages) || 1);
      usersSubState.loaded.links = true;
      if (!q && !track) setText('users-cnt-links', linksState.total);

      wrap.innerHTML = links.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Parent' : 'ولي الأمر'}</th><th>${isEn ? 'Student' : 'الطالب'}</th><th>${isEn ? 'Code' : 'الكود'}</th><th></th></tr></thead><tbody>${links
            .map((l) => `<tr><td>${esc(l.parent_name)}</td><td>${esc(l.student_name)}</td><td><code>${esc(l.student_code || '')}</code></td><td><button type="button" class="rao-btn rao-btn-ghost rao-btn-sm del-link" aria-label="${esc(isEn ? 'Remove link' : 'إلغاء الربط')}" data-id="${l.id}">×</button></td></tr>`)
            .join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'No parent links found.' : 'لا توجد روابط مطابقة للبحث.'}</div>`;

      wrap.querySelectorAll('.del-link').forEach((btn) =>
        btn.addEventListener('click', async () => {
          if (!confirmAction(isEn ? 'Unlink this parent from student?' : 'هل أنت متأكد من إلغاء ربط ولي الأمر بالطالب؟')) return;
          try {
            await request(`/parent-links/${btn.dataset.id}`, 'DELETE');
            toast(isEn ? 'Link removed' : 'تم إلغاء الربط');
            loadParentLinks(linksState.page);
          } catch (err) {
            toast(err.message, true);
          }
        })
      );

      renderPagination(pgEl, { page: linksState.page, totalPages: linksState.totalPages, total: linksState.total, perPage: linksState.perPage, onPageChange: (p) => loadParentLinks(p) });
    } catch (err) {
      wrap.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  function refreshActiveUsersSubtab() {
    const key = usersSubState.active || 'students';
    if (key === 'students') {
      if (studentsState.selectedClass || studentsState.q) return loadStudentsList(studentsState.page);
      return renderStudentsClassDirectory();
    }
    if (key === 'staff') return loadStaff(staffState.page);
    if (key === 'parents') return loadParents(parentsState.page);
    if (key === 'links') return loadParentLinks(linksState.page);
    return Promise.resolve();
  }

  function openUserCredentialsModal(user) {
    openModal(
      isEn ? `Login Credentials — ${user.display_name}` : `بيانات الدخول — ${user.display_name}`,
      `<form id="form-user-creds" style="display:grid;gap:0.9rem;">
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Username (used for Sign In)' : 'اسم المستخدم (يُستخدم لتسجيل الدخول)'}</label>
          <input name="username" class="rao-input" required minlength="3" maxlength="60" value="${esc(user.username || '')}" dir="ltr">
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Recovery Email' : 'البريد الإلكتروني (للاستعادة عند النسيان)'}</label>
          <input name="email" type="email" class="rao-input" value="${esc(user.email || '')}" dir="ltr">
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Set New Password (optional, min 8 chars)' : 'تعيين كلمة مرور جديدة (اختياري — 8 أحرف فأكثر)'}</label>
          <input id="adm-cred-newpass" name="new_password" type="password" class="rao-input" minlength="8" autocomplete="new-password" placeholder="${esc(isEn ? 'Leave blank to keep unchanged' : 'اتركه فارغاً للإبقاء على كلمة المرور الحالية')}">
        </div>
        <label style="display:inline-flex;align-items:center;gap:0.45rem;font-size:0.86rem;cursor:pointer;">
          <input id="adm-cred-gen" type="checkbox" name="generate_password" value="1">
          ${isEn ? 'Generate a random temporary password automatically instead' : 'توليد كلمة مرور مؤقتة عشوائية تلقائياً (تُعرض لك بعد الحفظ)'}
        </label>
        <div id="adm-cred-result"></div>
        <button id="btn-save-user-creds" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Credentials' : 'حفظ التعديلات'}</button>
      </form>`
    );

    const genCb = document.getElementById('adm-cred-gen');
    const passIn = document.getElementById('adm-cred-newpass');
    genCb?.addEventListener('change', () => {
      if (passIn) {
        passIn.disabled = genCb.checked;
        if (genCb.checked) passIn.value = '';
      }
    });

    document.getElementById('form-user-creds')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('btn-save-user-creds');
      const orig = btn ? btn.textContent : '';
      if (btn) {
        btn.disabled = true;
        btn.textContent = isEn ? 'Saving...' : 'جاري الحفظ...';
      }
      try {
        const fd = Object.fromEntries(new FormData(e.target).entries());
        const res = await request(`/users/${user.id}/credentials`, 'POST', fd);
        toast(isEn ? 'Credentials updated' : 'تم تحديث بيانات الدخول بنجاح');
        refreshActiveUsersSubtab();
        if (res && res.generated_password) {
          const out = document.getElementById('adm-cred-result');
          if (out) {
            out.innerHTML = `<div class="rao-badge rao-badge-success" style="width:100%;padding:0.75rem 1rem;white-space:normal;line-height:1.6;">
              ${esc(isEn ? 'Temporary Password (copy and share securely): ' : 'كلمة المرور المؤقتة الجديدة (انسخها وسلّمها للمستخدم): ')}
              <code style="font-size:1rem;font-weight:800;margin-inline-start:0.35rem;">${esc(res.generated_password)}</code>
            </div>`;
          }
          if (btn) btn.style.display = 'none';
        } else {
          closeModal();
        }
      } catch (err) {
        toast(err.message, true);
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.textContent = orig;
        }
      }
    });
  }

  function populateTimetableClassSelect() {
    const ttSel = document.getElementById('admin-tt-class-filter');
    if (!ttSel) return;
    const trackFilter = document.getElementById('admin-tt-track-filter')?.value || '';
    const filtered = classesCache.filter((c) => !trackFilter || c.track === trackFilter);
    const prev = ttSel.value;
    ttSel.innerHTML = filtered.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
    if (prev && filtered.some((c) => String(c.id) === String(prev))) {
      ttSel.value = prev;
    }
  }

  function setTimetableViewMode(mode, preselectTeacherId = 0) {
    ttViewMode = (mode === 'teacher') ? 'teacher' : 'class';
    const isTeacher = ttViewMode === 'teacher';

    document.querySelectorAll('.rao-subtab[data-tt-mode]').forEach((b) => {
      const active = b.getAttribute('data-tt-mode') === ttViewMode;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    const trackSel = document.getElementById('admin-tt-track-filter');
    const classSel = document.getElementById('admin-tt-class-filter');
    const teacherSel = document.getElementById('admin-tt-teacher-filter');
    const addBtn = document.getElementById('btn-open-slot-modal');
    if (trackSel) trackSel.hidden = isTeacher;
    if (classSel) classSel.hidden = isTeacher;
    if (teacherSel) {
      teacherSel.hidden = !isTeacher;
      if (preselectTeacherId > 0) {
        teacherSel.value = String(preselectTeacherId);
      }
    }
    if (addBtn) addBtn.hidden = isTeacher;
    loadTimetable();
  }

  function handleSlotMoveError(err, slotId) {
    toast(err.message, true);
    const conflict = err && err.status === 409 && err.data && err.data.conflict;
    if (!conflict) return;
    openTeacherScheduleModal(conflict.teacher_id, conflict.teacher_name, {
      conflict,
      onChanged: loadTimetable,
      onSwitchToTeacherView: (tid) => setTimetableViewMode('teacher', tid),
      onPickFreeSlot: async (freeDay, freePeriod) => {
        try {
          const res = await request(`/timetable/${slotId}/move`, 'POST', {
            day_of_week: freeDay,
            period_number: freePeriod
          });
          toast(
            res && res.swapped
              ? (isEn ? 'Periods swapped successfully' : 'تم تبديل مكان الحصتين بنجاح')
              : (isEn ? 'Period moved successfully' : 'تم نقل الحصة إلى الموعد المتاح بنجاح')
          );
          loadTimetable();
        } catch (retryErr) {
          toast(retryErr.message, true);
        }
      }
    });
  }

  async function loadTimetable() {
    const wrap = document.getElementById('admin-timetable-wrap');
    if (!wrap) return;
    loadedTabs.timetable = true;
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading timetable...' : 'جاري تحميل الجدول...')}</div>`;
    try {
      await ensureClassesDirectory();
      if (ttViewMode === 'teacher') {
        await ensureTeachers();
        const tSel = document.getElementById('admin-tt-teacher-filter');
        const tid = (tSel && tSel.value) || (teachersCache[0] && teachersCache[0].id) || '';
        if (tSel && tid && !tSel.value) tSel.value = String(tid);
        if (!tid) {
          wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No teachers found.' : 'لا يوجد معلمون مسجلون.'}</div>`;
          return;
        }
        const slots = await request(`/timetable?teacher_id=${encodeURIComponent(tid)}`);
        currentTimetableSlots = Array.isArray(slots) ? slots : [];
        const tObj = teachersCache.find((t) => String(t.id) === String(tid));
        const badgeTxt = isEn
          ? `${tObj ? tObj.display_name + ' — ' : ''}${currentTimetableSlots.length} weekly periods`
          : `${tObj ? tObj.display_name + ' — ' : ''}إجمالي الحصص الأسبوعية: ${currentTimetableSlots.length}`;
        wrap.innerHTML = `<div style="margin-bottom:0.75rem;"><span class="rao-badge rao-badge-brand">${esc(badgeTxt)}</span></div>` +
          renderTimetableGrid(
            currentTimetableSlots,
            true,
            async (slotId) => {
              await request(`/timetable/${slotId}`, 'DELETE');
              toast(isEn ? 'Period deleted' : 'تم حذف الحصة');
              loadTimetable();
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
                    : (isEn ? 'Period moved successfully' : 'تم نقل الحصة إلى الموعد الجديد بنجاح')
                );
                loadTimetable();
              } catch (err) {
                handleSlotMoveError(err, slotId);
              }
            }
          );
        return;
      }

      const ttSel = document.getElementById('admin-tt-class-filter');
      const cid = (ttSel && ttSel.value) || '';
      if (!cid) {
        wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No classes found for selected track.' : 'لا توجد فصول مطابقة للمسار المختار.'}</div>`;
        return;
      }
      const slots = await request(`/timetable?class_id=${encodeURIComponent(cid)}`);
      currentTimetableSlots = Array.isArray(slots) ? slots : [];
      wrap.innerHTML = renderTimetableGrid(
        currentTimetableSlots,
        true,
        async (slotId) => {
          await request(`/timetable/${slotId}`, 'DELETE');
          toast(isEn ? 'Period deleted' : 'تم حذف الحصة');
          loadTimetable();
        },
        (day, period) => openAddSlotModal({ classId: Number(cid), day, period }),
        async (slotId, targetDay, targetPeriod) => {
          try {
            const res = await request(`/timetable/${slotId}/move`, 'POST', {
              day_of_week: targetDay,
              period_number: targetPeriod
            });
            toast(
              res && res.swapped
                ? (isEn ? 'Periods swapped successfully' : 'تم تبديل مكان الحصتين بنجاح')
                : (isEn ? 'Period moved successfully' : 'تم نقل الحصة إلى الموعد الجديد بنجاح')
            );
            loadTimetable();
          } catch (err) {
            handleSlotMoveError(err, slotId);
          }
        },
        (teacherId, teacherName) => {
          openTeacherScheduleModal(teacherId, teacherName, {
            onChanged: loadTimetable,
            onSwitchToTeacherView: (tid) => setTimetableViewMode('teacher', tid)
          });
        }
      );
    } catch (err) {
      wrap.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      toast(err.message, true);
    }
  }

  function inferClassRoom(classId) {
    const existing = currentTimetableSlots.find((s) => Number(s.class_id) === Number(classId) && s.room_name);
    if (existing && existing.room_name) return existing.room_name;
    const cls = classesCache.find((c) => Number(c.id) === Number(classId));
    if (cls && cls.track === 'international') return `Room ${200 + Number(classId)}`;
    return `قاعة ${100 + Number(classId)}`;
  }

  async function openAddSlotModal(prefill = {}) {
    await ensureClassesDirectory();
    const ttSel = document.getElementById('admin-tt-class-filter');
    const initClassId = Number(prefill.classId || (ttSel && ttSel.value) || (classesCache[0] && classesCache[0].id) || 0);
    const initDay = Number.isInteger(prefill.day) ? prefill.day : 0;
    const initPeriod = Number(prefill.period || 1);
    const [initStart, initEnd] = (PERIOD_TIMES && PERIOD_TIMES[initPeriod]) || ['07:30', '08:15'];

    const classSubsCache = new Map();
    async function loadAssignedSubjectsForClass(cid) {
      if (classSubsCache.has(cid)) return classSubsCache.get(cid);
      const assigned = await request(`/class-subjects?class_id=${encodeURIComponent(cid)}`);
      const mapped = (Array.isArray(assigned) ? assigned : []).map((a) => ({
        id: Number(a.subject_id),
        name: a.subject_name,
        teacher_id: Number(a.teacher_id),
        teacher_name: a.teacher_name
      }));
      classSubsCache.set(cid, mapped);
      return mapped;
    }

    const initSubs = initClassId ? await loadAssignedSubjectsForClass(initClassId) : [];

    openModal(
      isEn ? 'Add Timetable Period' : 'إضافة حصة إلى الجدول',
      `<form id="form-slot" style="display:grid;gap:0.85rem;">
        <div class="rao-form-grid">
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Class' : 'الفصل'}</label>
            <select id="adm-slot-class" name="class_id" class="rao-select">${classesCache.map((c) => `<option value="${c.id}" ${Number(c.id) === initClassId ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</select>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Assigned Subject' : 'المادة المسندة للفصل'}</label>
            <select id="adm-slot-sub" name="subject_id" class="rao-select" required>${
              initSubs.length
                ? initSubs.map((s) => `<option value="${s.id}" data-teacher-id="${s.teacher_id}" data-teacher-name="${esc(s.teacher_name)}">${esc(s.name)}</option>`).join('')
                : `<option value="">${esc(isEn ? 'No subjects assigned yet' : 'لا توجد مواد مسندة لهذا الفصل بعد')}</option>`
            }</select>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Day' : 'اليوم'}</label>
            <select id="adm-slot-day" name="day_of_week" class="rao-select">${DAY_NAMES.map((d, i) => `<option value="${i}" ${i === initDay ? 'selected' : ''}>${esc(d)}</option>`).join('')}</select>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Period #' : 'رقم الحصة'}</label>
            <input id="adm-slot-period" name="period_number" type="number" min="1" max="8" value="${esc(initPeriod)}" class="rao-input" required>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Room' : 'القاعة'}</label>
            <input id="adm-slot-room" name="room_name" class="rao-input" value="${esc(inferClassRoom(initClassId))}">
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Start Time' : 'من الساعة'}</label>
            <input id="adm-slot-start" name="start_time" type="time" value="${esc(initStart)}" class="rao-input" required>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'End Time' : 'إلى الساعة'}</label>
            <input id="adm-slot-end" name="end_time" type="time" value="${esc(initEnd)}" class="rao-input" required>
          </div>
        </div>
        <div id="adm-slot-teacher-info"></div>
        <div id="adm-slot-avail"></div>
        <button id="btn-save-adm-slot" class="rao-btn rao-btn-primary" type="submit" ${initSubs.length ? '' : 'disabled'}>${isEn ? 'Save Period' : 'حفظ الحصة'}</button>
      </form>`
    );

    const classEl = document.getElementById('adm-slot-class');
    const subEl = document.getElementById('adm-slot-sub');
    const dayEl = document.getElementById('adm-slot-day');
    const roomEl = document.getElementById('adm-slot-room');
    const periodEl = document.getElementById('adm-slot-period');
    const startEl = document.getElementById('adm-slot-start');
    const endEl = document.getElementById('adm-slot-end');
    const teacherInfoBox = document.getElementById('adm-slot-teacher-info');
    const availBox = document.getElementById('adm-slot-avail');
    const saveBtn = document.getElementById('btn-save-adm-slot');
    const teacherScheduleCache = new Map();

    function selectedTeacher() {
      if (!subEl || subEl.selectedIndex < 0) return { id: 0, name: '' };
      const opt = subEl.options[subEl.selectedIndex];
      return {
        id: Number(opt?.getAttribute('data-teacher-id') || 0),
        name: opt?.getAttribute('data-teacher-name') || ''
      };
    }

    async function checkTeacherAvail() {
      const { id: tid, name: tName } = selectedTeacher();
      const hasSub = Boolean(subEl && subEl.value && tid > 0);
      if (saveBtn) saveBtn.disabled = !hasSub;

      if (teacherInfoBox) {
        teacherInfoBox.innerHTML = hasSub
          ? `<div class="rao-assigned-teacher-chip">
              <span>${esc(isEn ? 'Assigned Subject Teacher:' : 'المعلم المعيّن لهذه المادة تلقائياً:')}</span>
              <strong>${esc(tName)}</strong>
            </div>`
          : `<div class="rao-conflict-banner" style="margin-bottom:0;">
              ${esc(isEn ? 'This class has no assigned subjects yet. Assign a subject to a specialized teacher in Academics first.' : 'لا توجد مواد مسندة لمعلمين في هذا الفصل بعد. يرجى إسناد المادة لمعلم مختص أولاً من تبويب الشؤون الأكاديمية.')}
            </div>`;
      }

      if (!availBox || !dayEl || !periodEl) return;
      const cid = Number((classEl && classEl.value) || 0);
      const d = Number(dayEl.value || 0);
      const p = Number(periodEl.value || 1);
      if (!tid) {
        availBox.innerHTML = '';
        return;
      }
      try {
        if (!teacherScheduleCache.has(tid)) {
          const rows = await request(`/timetable?teacher_id=${encodeURIComponent(tid)}`);
          teacherScheduleCache.set(tid, Array.isArray(rows) ? rows : []);
        }
        const tSlots = teacherScheduleCache.get(tid);
        const busy = tSlots.find((s) => Number(s.day_of_week) === d && Number(s.period_number) === p && Number(s.class_id) !== cid);
        if (busy) {
          availBox.innerHTML = `<div class="rao-avail-pill is-busy">
            <span>⚠ ${esc(isEn ? `Teacher busy in ${busy.class_name} (${busy.subject_name})` : `المعلم مشغول في «${busy.class_name}» (${busy.subject_name})`)}</span>
            <button type="button" id="adm-btn-view-t-sched" class="rao-btn rao-btn-ghost rao-btn-sm">${esc(isEn ? 'View Schedule' : 'عرض جدول المعلم')}</button>
          </div>`;
        } else {
          availBox.innerHTML = `<div class="rao-avail-pill is-free">
            <span>✓ ${esc(isEn ? `Teacher available (${tSlots.length} total periods/wk)` : `المعلم متاح في هذا التوقيت (إجمالي حصصه: ${tSlots.length})`)}</span>
            <button type="button" id="adm-btn-view-t-sched" class="rao-btn rao-btn-ghost rao-btn-sm">${esc(isEn ? 'View Schedule' : 'عرض الجدول')}</button>
          </div>`;
        }
        document.getElementById('adm-btn-view-t-sched')?.addEventListener('click', () => {
          openTeacherScheduleModal(tid, tName, {
            onChanged: loadTimetable,
            onSwitchToTeacherView: (id) => setTimetableViewMode('teacher', id)
          });
        });
      } catch (_) {
        availBox.innerHTML = '';
      }
    }

    subEl?.addEventListener('change', checkTeacherAvail);

    classEl?.addEventListener('change', async () => {
      const cid = Number(classEl.value);
      const list = await loadAssignedSubjectsForClass(cid);
      if (subEl) {
        subEl.innerHTML = list.length
          ? list.map((s) => `<option value="${s.id}" data-teacher-id="${s.teacher_id}" data-teacher-name="${esc(s.teacher_name)}">${esc(s.name)}</option>`).join('')
          : `<option value="">${esc(isEn ? 'No subjects assigned yet' : 'لا توجد مواد مسندة لهذا الفصل بعد')}</option>`;
      }
      if (roomEl) roomEl.value = inferClassRoom(cid);
      checkTeacherAvail();
    });

    dayEl?.addEventListener('change', checkTeacherAvail);
    periodEl?.addEventListener('change', () => {
      const p = Number(periodEl.value);
      const times = PERIOD_TIMES && PERIOD_TIMES[p];
      if (times && startEl && endEl) {
        startEl.value = times[0];
        endEl.value = times[1];
      }
      checkTeacherAvail();
    });

    checkTeacherAvail();

    document.getElementById('form-slot').addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = Object.fromEntries(new FormData(e.target).entries());
      if (fd.start_time && fd.start_time.length === 5) fd.start_time += ':00';
      if (fd.end_time && fd.end_time.length === 5) fd.end_time += ':00';
      try {
        await request('/timetable', 'POST', fd);
        closeModal();
        toast(isEn ? 'Period saved' : 'تم حفظ الحصة');
        loadTimetable();
      } catch (err) {
        toast(err.message, true);
        const conflict = err && err.status === 409 && err.data && err.data.conflict;
        if (conflict) {
          openTeacherScheduleModal(conflict.teacher_id, conflict.teacher_name, {
            conflict,
            onChanged: loadTimetable,
            onSwitchToTeacherView: (tid) => setTimetableViewMode('teacher', tid),
            onPickFreeSlot: async (freeDay, freePeriod) => {
              const times = (PERIOD_TIMES && PERIOD_TIMES[freePeriod]) || ['07:30', '08:15'];
              try {
                await request('/timetable', 'POST', {
                  ...fd,
                  day_of_week: freeDay,
                  period_number: freePeriod,
                  start_time: times[0] + ':00',
                  end_time: times[1] + ':00'
                });
                toast(isEn ? 'Period saved in free slot' : 'تم حفظ الحصة في الموعد المتاح بنجاح');
                loadTimetable();
              } catch (retryErr) {
                toast(retryErr.message, true);
              }
            }
          });
        }
      }
    });
  }

  function renderBusesTable() {
    const pg = paginateSlice(busesCache, busesPage, 10);
    busesPage = pg.page;
    document.getElementById('admin-buses-table').innerHTML = pg.items.length
      ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Bus #' : 'رقم الحافلة'}</th><th>${isEn ? 'Route' : 'المسار'}</th><th>${isEn ? 'Driver' : 'السائق'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Students' : 'الطلاب'}</th></tr></thead><tbody>${pg.items
          .map((b) => `<tr><td><strong>${esc(b.bus_number)}</strong><br><small>${esc(b.plate_number)}</small></td><td>${esc(b.route_name)}</td><td>${esc(b.driver_name)}<br><small>${esc(b.driver_phone)}</small></td><td><span class="rao-badge ${b.status === 'idle' ? '' : 'rao-badge-success'}">${esc(b.status)}</span></td><td>${esc(b.assigned_students)}</td></tr>`)
          .join('')}</tbody></table></div>`
      : `<div class="rao-empty">${isEn ? 'No buses configured.' : 'لا توجد حافلات مسجلة.'}</div>`;
    renderPagination(document.getElementById('admin-buses-pagination'), {
      page: pg.page,
      totalPages: pg.totalPages,
      total: pg.total,
      perPage: 10,
      onPageChange: (p) => {
        busesPage = p;
        renderBusesTable();
      }
    });
  }

  async function loadBuses() {
    loadedTabs.buses = true;
    const wrap = document.getElementById('admin-buses-table');
    if (wrap && !busesCache.length) {
      wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading fleet...' : 'جاري تحميل الحافلات...')}</div>`;
    }
    try {
      await ensureBuses(true);
      renderBusesTable();
    } catch (err) {
      loadedTabs.buses = false;
      toast(err.message, true);
    }
  }

  function renderNewsTable() {
    const wrap = document.getElementById('admin-news-table');
    if (!wrap) return;
    const q = (document.getElementById('admin-news-search')?.value || '').trim().toLowerCase();
    const trackFilter = document.getElementById('admin-news-track')?.value || '';
    const statusFilter = document.getElementById('admin-news-status')?.value || '';

    const filtered = newsCache.filter((item) => {
      if (trackFilter && item.track !== trackFilter) return false;
      if (statusFilter && item.status !== statusFilter) return false;
      if (q) {
        const hay = `${item.title || ''} ${item.category || ''} ${item.excerpt || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    const pg = paginateSlice(filtered, newsPage, 10);
    newsPage = pg.page;

    wrap.innerHTML = pg.items.length
      ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Article' : 'الخبر / المقال'}</th><th>${isEn ? 'Track & Category' : 'المسار والتصنيف'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Date & Author' : 'التاريخ والكاتب'}</th><th>${isEn ? 'Actions' : 'إجراءات'}</th></tr></thead><tbody>${pg.items
          .map((item) => {
            const thumb = item.image_url
              ? `<img src="${esc(item.image_url)}" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid var(--border);flex-shrink:0;">`
              : `<div style="width:48px;height:48px;border-radius:6px;border:1px solid var(--border);background:var(--ground);display:flex;align-items:center;justify-content:center;color:var(--ink-muted);font-size:0.7rem;flex-shrink:0;">${isEn ? 'IMG' : 'صورة'}</div>`;
            const trackLabel = item.track === 'international' ? (isEn ? 'International' : 'الدولي (EN)') : (isEn ? 'National' : 'الأهلي (عربي)');
            const statusCls = item.status === 'publish' ? 'rao-badge-success' : 'rao-badge-warning';
            const statusLabel = item.status === 'publish' ? (isEn ? 'Published' : 'منشور') : (isEn ? 'Draft' : 'مسودة');
            return `<tr>
              <td>
                <div style="display:flex;gap:0.7rem;align-items:center;">
                  ${thumb}
                  <div>
                    <strong>${esc(item.title)}</strong>
                    <div style="font-size:0.78rem;color:var(--ink-muted);max-width:340px;">${esc(item.excerpt || '')}</div>
                  </div>
                </div>
              </td>
              <td><span class="rao-badge">${esc(trackLabel)}</span><br><small style="color:var(--ink-muted);">${esc(item.category || '')}</small></td>
              <td><span class="rao-badge ${statusCls}">${esc(statusLabel)}</span></td>
              <td class="tabular-nums"><small>${esc(item.date)}<br>${esc(item.author_name || '')}</small></td>
              <td>
                <div class="rao-td-actions">
                  <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm edit-news" data-id="${item.id}">${isEn ? 'Edit' : 'تعديل'}</button>
                  ${item.status === 'publish' ? `<a class="rao-btn rao-btn-ghost rao-btn-sm" href="${esc(item.public_url)}" target="_blank" rel="noopener noreferrer">${isEn ? 'View' : 'معاينة'}</a>` : ''}
                  <button type="button" class="rao-btn rao-btn-ghost rao-btn-sm del-news" aria-label="${esc(isEn ? 'Delete article' : 'حذف المقال')}" data-id="${item.id}">×</button>
                </div>
              </td>
            </tr>`;
          })
          .join('')}</tbody></table></div>`
      : `<div class="rao-empty">${isEn ? 'No articles published yet. Click "+ Publish Article" to create one.' : 'لا توجد أخبار أو مقالات مضافة بعد. اضغط "+ إضافة خبر / مقال جديد" للنشر مباشرة.'}</div>`;

    renderPagination(document.getElementById('admin-news-pagination'), {
      page: pg.page,
      totalPages: pg.totalPages,
      total: pg.total,
      perPage: 10,
      onPageChange: (p) => {
        newsPage = p;
        renderNewsTable();
      }
    });

    wrap.querySelectorAll('.edit-news').forEach((btn) =>
      btn.addEventListener('click', () => {
        const found = newsCache.find((n) => Number(n.id) === Number(btn.dataset.id));
        if (found) openNewsModal(found);
      })
    );

    wrap.querySelectorAll('.del-news').forEach((btn) =>
      btn.addEventListener('click', async () => {
        if (!confirmAction(isEn ? 'Move this article to trash?' : 'هل أنت متأكد من نقل هذا المقال إلى سلة المحذوفات؟')) return;
        try {
          await request(`/admin/news/${btn.dataset.id}`, 'DELETE');
          toast(isEn ? 'Article moved to trash' : 'تم حذف المقال ونقله إلى السلة');
          loadNews();
        } catch (err) {
          toast(err.message, true);
        }
      })
    );
  }

  async function loadNews() {
    loadedTabs.news = true;
    const wrap = document.getElementById('admin-news-table');
    if (!wrap) return;
    wrap.innerHTML = `<div class="rao-loading">${esc(isEn ? 'Loading articles...' : 'جاري تحميل الأخبار...')}</div>`;
    try {
      const res = await request('/admin/news');
      newsCache = (res && res.items) || [];
      renderNewsTable();
    } catch (err) {
      loadedTabs.news = false;
      toast(err.message, true);
    }
  }

  function openNewsModal(item = null) {
    const isEdit = Boolean(item);
    const curTrack = (item && item.track) || (window.RowadAPI.cfg && window.RowadAPI.cfg.track) || 'national';
    const curStatus = (item && item.status) || 'publish';
    const defaultCat = (item && item.category) || (curTrack === 'international' ? 'School News' : 'أخبار الأقسام');

    openModal(
      isEdit ? (isEn ? 'Edit News / Article' : 'تعديل الخبر / المقال') : (isEn ? 'Publish News / Article' : 'إضافة خبر أو مقال جديد'),
      `<form id="form-news-article" style="display:grid;gap:0.85rem;">
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Headline / Title' : 'عنوان الخبر أو المقال'}</label>
          <input name="title" class="rao-input" required maxlength="200" value="${esc((item && item.title) || '')}" placeholder="${esc(isEn ? 'e.g., Science Fair Winners Announced' : 'مثال: تكريم الفائزين في مسابقة الروبوت والابتكار')}">
        </div>
        <div class="rao-form-grid">
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'School Track' : 'المسار (أين يظهر؟)'}</label>
            <select name="track" class="rao-select">
              <option value="national" ${curTrack === 'national' ? 'selected' : ''}>${isEn ? 'National Schools (AR)' : 'المدارس الأهلية (عربي)'}</option>
              <option value="international" ${curTrack === 'international' ? 'selected' : ''}>${isEn ? 'International Schools (EN)' : 'المدارس الدولية (EN)'}</option>
            </select>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Category' : 'التصنيف'}</label>
            <input name="category" class="rao-input" maxlength="80" value="${esc(defaultCat)}">
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Status' : 'حالة النشر'}</label>
            <select name="status" class="rao-select">
              <option value="publish" ${curStatus === 'publish' ? 'selected' : ''}>${isEn ? 'Published (Live)' : 'نشر مباشر بالموقع'}</option>
              <option value="draft" ${curStatus === 'draft' ? 'selected' : ''}>${isEn ? 'Draft (Hidden)' : 'مسودة (غير منشور)'}</option>
            </select>
          </div>
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Short Excerpt (Optional)' : 'ملخص قصير (اختياري — يُولَّد تلقائياً إن تُرك فارغاً)'}</label>
          <input name="excerpt" class="rao-input" maxlength="300" value="${esc((item && item.excerpt) || '')}">
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Article Content' : 'نص الخبر أو المقال'}</label>
          <textarea name="content" class="rao-input" rows="6" required maxlength="15000" style="resize:vertical;">${esc((item && item.content) || '')}</textarea>
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Featured Image (JPG, PNG, WebP — max 3MB)' : 'الصورة البارزة (JPG أو PNG أو WebP بحد أقصى 3 ميجابايت)'}</label>
          <input id="news-img-input" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="rao-input">
          <div id="news-img-preview" style="margin-top:0.5rem;">
            ${item && item.image_url ? `<img src="${esc(item.image_url)}" alt="" style="max-height:130px;border-radius:8px;border:1px solid var(--border);">` : ''}
          </div>
          ${item && item.thumbnail_id ? `<label style="display:inline-flex;align-items:center;gap:0.4rem;margin-top:0.45rem;font-size:0.85rem;"><input type="checkbox" name="remove_image" value="1"> ${isEn ? 'Remove current image' : 'إزالة الصورة الحالية'}</label>` : ''}
        </div>
        <button id="btn-submit-news" class="rao-btn rao-btn-primary" type="submit">${isEdit ? (isEn ? 'Save Changes' : 'حفظ التعديلات') : (isEn ? 'Publish Article' : 'نشر الخبر الآن')}</button>
      </form>`
    );

    const fileInput = document.getElementById('news-img-input');
    const previewWrap = document.getElementById('news-img-preview');
    fileInput?.addEventListener('change', () => {
      const file = fileInput.files && fileInput.files[0];
      if (!file || !previewWrap) return;
      if (file.size > 3 * 1024 * 1024) {
        toast(isEn ? 'Image size must not exceed 3MB' : 'حجم الصورة يجب ألا يتجاوز 3 ميجابايت', true);
        fileInput.value = '';
        return;
      }
      const objUrl = URL.createObjectURL(file);
      previewWrap.innerHTML = `<img src="${objUrl}" alt="" style="max-height:130px;border-radius:8px;border:1px solid var(--border);">`;
    });

    document.getElementById('form-news-article').addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = document.getElementById('btn-submit-news');
      const origText = submitBtn ? submitBtn.textContent : '';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = isEn ? 'Saving...' : 'جاري الحفظ...';
      }
      try {
        const fd = new FormData(e.target);
        const f = fileInput && fileInput.files && fileInput.files[0];
        if (!f) fd.delete('image');
        const endpoint = isEdit ? `/admin/news/${item.id}` : '/admin/news';
        await request(endpoint, 'POST', fd);
        closeModal();
        toast(isEdit ? (isEn ? 'Article updated' : 'تم تحديث المقال بنجاح') : (isEn ? 'Article saved' : 'تم حفظ الخبر بنجاح'));
        loadNews();
      } catch (err) {
        toast(err.message, true);
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = origText;
        }
      }
    });
  }

  async function openCreateUserModal() {
    await Promise.all([ensureClassesDirectory(), ensureBuses(), ensureSpecialties()]);
    const defaultRole = usersSubState.active === 'parents'
      ? 'school_parent'
      : (usersSubState.active === 'staff' ? 'school_teacher' : 'school_student');
    openModal(
      isEn ? 'Create School Account' : 'إنشاء حساب جديد',
      `<form id="form-new-user" style="display:grid;gap:0.85rem;">
        <div class="rao-form-grid">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Full Name' : 'الاسم الكامل'}</label><input name="display_name" class="rao-input" required></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Username' : 'اسم المستخدم'}</label><input name="username" class="rao-input" required></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Email' : 'البريد الإلكتروني'}</label><input name="email" type="email" class="rao-input" required></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Password' : 'كلمة المرور'}</label><input name="password" type="password" class="rao-input" required value="Rowad@2026"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Role' : 'الدور'}</label><select id="adm-new-user-role" name="role" class="rao-select">
            <option value="school_student" ${defaultRole === 'school_student' ? 'selected' : ''}>طالب (Student)</option>
            <option value="school_parent" ${defaultRole === 'school_parent' ? 'selected' : ''}>ولي أمر (Parent)</option>
            <option value="school_teacher" ${defaultRole === 'school_teacher' ? 'selected' : ''}>معلم (Teacher)</option>
            <option value="school_scheduler">مشرف الجداول (Scheduler)</option>
            <option value="school_student_affairs">شؤون الطلاب (Student Affairs)</option>
            <option value="school_bus_driver">سائق/مشرف باص (Bus)</option>
            <option value="school_admin">إدارة (Admin)</option>
          </select></div>
          <div class="rao-field" id="adm-stu-track-wrap"><label class="rao-label">${isEn ? 'Track' : 'المسار'}</label><select name="track" class="rao-select"><option value="national">الأهلية</option><option value="international">International</option></select></div>
          <div class="rao-field" id="adm-stu-class-wrap"><label class="rao-label">${isEn ? 'Class (for students)' : 'الفصل (للطلاب)'}</label><select name="class_id" class="rao-select"><option value="0">—</option>${classesCache.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
          <div class="rao-field" id="adm-stu-bus-wrap"><label class="rao-label">${isEn ? 'Bus (for students)' : 'الحافلة (للطلاب)'}</label><select name="bus_id" class="rao-select"><option value="">—</option>${busesCache.map((b) => `<option value="${b.id}">${esc(b.bus_number)}</option>`).join('')}</select></div>
        </div>
        <div id="adm-teacher-spec-wrap" hidden style="display:grid;gap:0.75rem;padding:0.9rem;border:1px solid var(--border);border-radius:var(--radius-sm);background-color:var(--ground);">
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Teacher Specialization (required — filters subject assignment)' : 'التخصص العلمي للمعلم (إلزامي — يحدد المواد التي يدرسها)'}</label>
            <div class="rao-spec-grid">
              ${specialtiesCatalog
                .map((sp) => `<label class="rao-spec-chip">
                  <input type="checkbox" name="specialties[]" value="${esc(sp.key)}">
                  <span>${esc(isEn ? sp.label_en : sp.label_ar)}</span>
                </label>`)
                .join('')}
            </div>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Teaching Track Scope' : 'نطاق المسار التدريسي للمعلم'}</label>
            <select name="teacher_track" class="rao-select">
              <option value="both">${isEn ? 'Both National & International' : 'كلا المسارين (الأهلي والدولي)'}</option>
              <option value="national">${isEn ? 'National Track Only (AR)' : 'المسار الأهلي فقط'}</option>
              <option value="international">${isEn ? 'International Track Only (EN)' : 'المسار الدولي فقط'}</option>
            </select>
          </div>
        </div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Create Account' : 'إنشاء الحساب'}</button>
      </form>`
    );

    const roleSel = document.getElementById('adm-new-user-role');
    const stuTrack = document.getElementById('adm-stu-track-wrap');
    const stuClass = document.getElementById('adm-stu-class-wrap');
    const stuBus = document.getElementById('adm-stu-bus-wrap');
    const tchSpec = document.getElementById('adm-teacher-spec-wrap');

    function syncRoleFields() {
      const r = roleSel ? roleSel.value : 'school_student';
      const isStu = r === 'school_student';
      const isTch = r === 'school_teacher';
      if (stuTrack) stuTrack.hidden = !isStu;
      if (stuClass) stuClass.hidden = !isStu;
      if (stuBus) stuBus.hidden = !isStu;
      if (tchSpec) {
        tchSpec.hidden = !isTch;
        tchSpec.style.display = isTch ? 'grid' : 'none';
      }
    }
    roleSel?.addEventListener('change', syncRoleFields);
    syncRoleFields();

    document.getElementById('form-new-user').addEventListener('submit', async (e) => {
      e.preventDefault();
      const rawFd = new FormData(e.target);
      const payload = Object.fromEntries(rawFd.entries());
      if (payload.role === 'school_teacher') {
        const specs = rawFd.getAll('specialties[]');
        if (!specs.length) {
          toast(isEn ? 'Please select at least one specialization for the teacher.' : 'يرجى تحديد التخصص العلمي للمعلم أولاً.', true);
          return;
        }
        payload.specialties = specs;
      }
      delete payload['specialties[]'];
      try {
        await request('/users', 'POST', payload);
        closeModal();
        toast(isEn ? 'Account created' : 'تم إنشاء الحساب');
        teachersCache = [];
        driversCache = [];
        classesCache = [];
        await refreshActiveUsersSubtab();
        loadOverview();
      } catch (err) {
        toast(err.message, true);
      }
    });
  }

  function bindModals() {
    document.getElementById('btn-open-class-modal')?.addEventListener('click', async () => {
      await ensureCatalog();
      const initTrack = acadState.track || 'national';
      const gradeOptsForTrack = (trk) => gradesCatalog
        .filter((g) => g.track === trk)
        .map((g) => `<option value="${esc(g.grade_code)}" ${acadState.grade === g.grade_code ? 'selected' : ''}>${esc(gradeLabel(g))}</option>`)
        .join('');
      openModal(
        isEn ? 'Add Class / Section' : 'إضافة فصل / شعبة دراسية',
        `<form id="form-new-class" style="display:grid;gap:0.9rem;">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Track' : 'المسار'}</label><select id="cls-track-sel" name="track" class="rao-select"><option value="national" ${initTrack === 'national' ? 'selected' : ''}>الأهلية (National)</option><option value="international" ${initTrack === 'international' ? 'selected' : ''}>International</option></select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Grade' : 'الصف الدراسي (يحدد المواد والرسوم تلقائياً)'}</label><select id="cls-grade-sel" name="grade_code" class="rao-select" required>${gradeOptsForTrack(initTrack)}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Class / Section Name' : 'اسم الفصل / الشعبة'}</label><input name="name" class="rao-input" required placeholder="الصف الخامس الابتدائي — ب"></div>
          <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Class' : 'حفظ الفصل'}</button>
        </form>`
      );
      document.getElementById('cls-track-sel')?.addEventListener('change', (ev) => {
        const gSel = document.getElementById('cls-grade-sel');
        if (gSel) gSel.innerHTML = gradeOptsForTrack(ev.target.value);
      });
      document.getElementById('form-new-class').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = Object.fromEntries(new FormData(e.target).entries());
        await request('/classes', 'POST', fd);
        closeModal();
        toast(isEn ? 'Class created' : 'تمت إضافة الفصل');
        classesCache = [];
        gradesCatalog = [];
        acadState.loadedSig.classes = '';
        await loadAcadClasses(acadState.pages.classes);
        loadOverview();
      });
    });

    document.getElementById('btn-open-subject-modal')?.addEventListener('click', async () => {
      await Promise.all([ensureCatalog(), ensureAllSubjectsForModal()]);
      const usedSet = new Set(subjectsCache.map((s) => String(s.color_hex || '').toUpperCase()));
      const defaultColor = (SUBJECT_PALETTE || []).find((c) => !usedSet.has(c.toUpperCase())) || '#0C7177';
      const initTrack = acadState.track || 'national';
      const gradeOptsForTrack = (trk) => gradesCatalog
        .filter((g) => g.track === trk)
        .map((g) => `<option value="${esc(g.grade_code)}" ${acadState.grade === g.grade_code ? 'selected' : ''}>${esc(gradeLabel(g))}</option>`)
        .join('');
      openModal(
        isEn ? 'Add Grade Subject' : 'إضافة مادة دراسية لصف محدد',
        `<form id="form-new-sub" style="display:grid;gap:0.9rem;">
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Track' : 'المسار'}</label><select id="sub-track-sel" name="track" class="rao-select"><option value="national" ${initTrack === 'national' ? 'selected' : ''}>الأهلية</option><option value="international" ${initTrack === 'international' ? 'selected' : ''}>International</option></select></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Grade' : 'الصف الدراسي'}</label><select id="sub-grade-sel" name="grade_code" class="rao-select" required>${gradeOptsForTrack(initTrack)}</select></div>
          </div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Subject Name' : 'اسم المادة'}</label><input name="name" class="rao-input" required></div>
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Code' : 'الرمز'}</label><input name="code" class="rao-input" required placeholder="MATH-6"></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Weekly Periods' : 'الحصص الأسبوعية'}</label><input name="weekly_periods" type="number" min="1" max="12" value="4" class="rao-input" required></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Timetable Color' : 'لون المادة في الجدول'}</label><input name="color_hex" type="color" class="rao-input" value="${esc(defaultColor)}" style="height:44px;padding:4px;"></div>
          </div>
          <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Subject' : 'حفظ المادة'}</button>
        </form>`
      );
      document.getElementById('sub-track-sel')?.addEventListener('change', (ev) => {
        const gSel = document.getElementById('sub-grade-sel');
        if (gSel) gSel.innerHTML = gradeOptsForTrack(ev.target.value);
      });
      document.getElementById('form-new-sub').addEventListener('submit', async (e) => {
        e.preventDefault();
        await request('/subjects', 'POST', Object.fromEntries(new FormData(e.target).entries()));
        closeModal();
        toast(isEn ? 'Subject created' : 'تمت إضافة المادة');
        subjectsCache = [];
        gradesCatalog = [];
        acadState.loadedSig.subjects = '';
        acadState.loadedSig.classes = '';
        await loadAcadSubjects(acadState.pages.subjects);
      });
    });

    document.getElementById('btn-open-assign-modal')?.addEventListener('click', async () => {
      await Promise.all([ensureClassesDirectory(), ensureAllSubjectsForModal(), ensureTeachers(true)]);
      const subsForClass = (cid) => {
        const cls = classesCache.find((c) => Number(c.id) === Number(cid));
        if (!cls) return subjectsCache;
        return subjectsCache.filter((s) => s.track === cls.track && (!s.grade_code || !cls.grade_code || s.grade_code === cls.grade_code));
      };
      const initCid = classesCache[0]?.id || 0;
      const initSubList = subsForClass(initCid);

      openModal(
        isEn ? 'Assign Subject to Specialist Teacher' : 'إسناد مادة لمعلم مختص',
        `<form id="form-assign" style="display:grid;gap:0.9rem;">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Class' : 'الفصل'}</label><select id="adm-assign-class" name="class_id" class="rao-select">${classesCache.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Subject (Filtered by Grade)' : 'المادة (مواد هذا الصف فقط)'}</label><select id="adm-assign-sub" name="subject_id" class="rao-select">${initSubList.map((s) => `<option value="${s.id}">${esc(s.name)} (${esc(s.code)})</option>`).join('')}</select></div>
          <div id="adm-assign-spec-hint"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Qualified Specialist Teachers' : 'المعلمون المختصون بهذه المادة'}</label><select id="adm-assign-teacher" name="teacher_id" class="rao-select" required></select></div>
          <button id="btn-save-adm-assign" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Assign' : 'حفظ الإسناد'}</button>
        </form>`
      );

      const classSel = document.getElementById('adm-assign-class');
      const subSel = document.getElementById('adm-assign-sub');
      const teacherSel = document.getElementById('adm-assign-teacher');
      const hintBox = document.getElementById('adm-assign-spec-hint');
      const saveAssignBtn = document.getElementById('btn-save-adm-assign');

      function refreshSpecialistTeachers() {
        if (!classSel || !subSel || !teacherSel) return;
        const cid = Number(classSel.value || 0);
        const sid = Number(subSel.value || 0);
        const cls = classesCache.find((c) => Number(c.id) === cid);
        const sub = subjectsCache.find((s) => Number(s.id) === sid);
        const specKey = (sub && sub.specialty_key) || 'general';
        const specLabel = sub ? (isEn ? (sub.specialty_label_en || specKey) : (sub.specialty_label_ar || specKey)) : '';

        const qualified = teachersCache.filter((t) => {
          const specs = Array.isArray(t.specialties) ? t.specialties : [];
          const specMatch = specKey === 'general' || !specs.length || specs.includes(specKey);
          const tTrk = t.teacher_track || 'both';
          const trackMatch = !cls || tTrk === 'both' || tTrk === cls.track;
          return specMatch && trackMatch;
        });

        if (hintBox) {
          hintBox.innerHTML = specLabel
            ? `<div class="rao-assigned-teacher-chip">
                <span>${esc(isEn ? 'Required Specialization:' : 'التخصص المطلوب:')}</span>
                <span class="rao-badge rao-badge-brand">${esc(specLabel)}</span>
                <small style="color:var(--ink-muted);margin-inline-start:auto;">${esc(isEn ? `${qualified.length} specialist(s) available` : `${qualified.length} معلم مختص متاح`)}</small>
              </div>`
            : '';
        }

        if (qualified.length) {
          teacherSel.innerHTML = qualified
            .map((t) => `<option value="${t.id}">${esc(t.display_name)} (${esc(t.weekly_periods || 0)} ${esc(isEn ? 'periods/wk' : 'حصة/أسبوع')})</option>`)
            .join('');
          if (saveAssignBtn) saveAssignBtn.disabled = false;
        } else {
          teacherSel.innerHTML = `<option value="">${esc(isEn ? 'No qualified specialist teacher found for this subject/track' : 'لا يوجد معلم بهذا التخصص — حدّث تخصص المعلم من تبويب الهيئة')}</option>`;
          if (saveAssignBtn) saveAssignBtn.disabled = true;
        }
      }

      classSel?.addEventListener('change', (ev) => {
        if (subSel) {
          const list = subsForClass(ev.target.value);
          subSel.innerHTML = list.length
            ? list.map((s) => `<option value="${s.id}">${esc(s.name)} (${esc(s.code)})</option>`).join('')
            : `<option value="">${isEn ? 'No subjects for this grade' : 'لا توجد مواد مضافة لهذا الصف'}</option>`;
        }
        refreshSpecialistTeachers();
      });
      subSel?.addEventListener('change', refreshSpecialistTeachers);
      refreshSpecialistTeachers();

      document.getElementById('form-assign').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
          await request('/class-subjects', 'POST', Object.fromEntries(new FormData(e.target).entries()));
          closeModal();
          toast(isEn ? 'Assigned successfully' : 'تم الإسناد بنجاح');
          acadState.loadedSig.assigns = '';
          acadState.loadedSig.classes = '';
          await loadAcadAssigns(acadState.pages.assigns);
        } catch (err) {
          toast(err.message, true);
        }
      });
    });

    document.querySelectorAll('.btn-open-user-modal-trigger').forEach((btn) => {
      btn.addEventListener('click', openCreateUserModal);
    });

    document.getElementById('btn-open-link-modal')?.addEventListener('click', () => {
      openModal(
        isEn ? 'Link Parent to Student' : 'ربط ولي أمر بطالب',
        `<form id="form-link-child" style="display:grid;gap:0.9rem;">
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Parent (Search by name, username, or email)' : 'ولي الأمر (ابحث بالاسم أو اسم المستخدم أو البريد)'}</label>
            <div id="link-parent-picker"></div>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Student (Search by name, student code, or ID)' : 'الطالب (ابحث بالاسم أو الكود الأكاديمي أو الهوية)'}</label>
            <div id="link-student-picker"></div>
          </div>
          <button id="btn-save-link-child" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Link' : 'حفظ الربط'}</button>
        </form>`
      );

      const parentPicker = window.RowadAPI.mountUserPicker(document.getElementById('link-parent-picker'), {
        name: 'parent_user_id',
        role: 'school_parent',
        placeholder: isEn ? 'Type parent name, username, or email...' : 'اكتب اسم ولي الأمر أو اسم المستخدم أو البريد...'
      });
      const studentPicker = window.RowadAPI.mountUserPicker(document.getElementById('link-student-picker'), {
        name: 'student_user_id',
        role: 'school_student',
        placeholder: isEn ? 'Type student name or academic code...' : 'اكتب اسم الطالب أو الكود الأكاديمي...'
      });

      document.getElementById('form-link-child').addEventListener('submit', async (e) => {
        e.preventDefault();
        const pid = parentPicker ? parentPicker.getValue() : '';
        const sid = studentPicker ? studentPicker.getValue() : '';
        if (!pid || !sid) {
          toast(isEn ? 'Please search and select both a parent and a student.' : 'يرجى البحث واختيار ولي الأمر والطالب قبل الحفظ.', true);
          return;
        }
        const btn = document.getElementById('btn-save-link-child');
        if (btn) btn.disabled = true;
        try {
          await request('/parent-links', 'POST', { parent_user_id: pid, student_user_id: sid });
          closeModal();
          toast(isEn ? 'Linked successfully' : 'تم ربط الطالب بولي الأمر');
          loadParentLinks(1);
          loadOverview();
        } catch (err) {
          toast(err.message, true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    });

    document.getElementById('btn-open-slot-modal')?.addEventListener('click', () => {
      const ttSel = document.getElementById('admin-tt-class-filter');
      openAddSlotModal({ classId: Number((ttSel && ttSel.value) || 0) });
    });

    document.getElementById('btn-open-bus-modal')?.addEventListener('click', async () => {
      await ensureDrivers();
      const drivers = driversCache;
      openModal(
        isEn ? 'Add School Bus' : 'إضافة حافلة مدرسية',
        `<form id="form-new-bus" style="display:grid;gap:0.85rem;">
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Bus Number' : 'رقم الحافلة'}</label><input name="bus_number" class="rao-input" required placeholder="BUS-105"></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Plate Number' : 'رقم اللوحة'}</label><input name="plate_number" class="rao-input" required></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Route Name' : 'اسم خط السير'}</label><input name="route_name" class="rao-input" required></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Driver Account' : 'حساب السائق'}</label><select name="driver_user_id" class="rao-select"><option value="">—</option>${drivers.map((d) => `<option value="${d.id}">${esc(d.display_name)}</option>`).join('')}</select></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Driver Phone' : 'جوال السائق'}</label><input name="driver_phone" class="rao-input" placeholder="0555..."></div>
          </div>
          <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Bus' : 'حفظ الحافلة'}</button>
        </form>`
      );
      document.getElementById('form-new-bus').addEventListener('submit', async (e) => {
        e.preventDefault();
        await request('/buses', 'POST', Object.fromEntries(new FormData(e.target).entries()));
        closeModal();
        toast(isEn ? 'Bus added' : 'تمت إضافة الحافلة');
        loadBuses();
        loadOverview();
      });
    });

    document.getElementById('btn-open-news-modal')?.addEventListener('click', () => openNewsModal(null));
  }

  function activatePortalTab(tabId) {
    if (tabId === 'overview') {
      if (!loadedTabs.overview) loadOverview();
      return;
    }
    if (tabId === 'academics') {
      loadedTabs.academics = true;
      const sig = currentAcadFilterSig();
      const subKey = acadState.subtab || 'classes';
      if (acadState.loadedSig[subKey] !== sig) {
        loadActiveAcadSubtab(1);
      }
      return;
    }
    if (tabId === 'users') {
      loadedTabs.users = true;
      const subKey = usersSubState.active || 'students';
      if (subKey === 'students' && !usersSubState.loaded.students) {
        refreshActiveUsersSubtab();
        usersSubState.loaded.students = true;
      } else if (subKey !== 'students' && !usersSubState.loaded[subKey]) {
        refreshActiveUsersSubtab();
      }
      return;
    }
    if (tabId === 'timetable') {
      if (!loadedTabs.timetable) loadTimetable();
      return;
    }
    if (tabId === 'buses') {
      if (!loadedTabs.buses) loadBuses();
      return;
    }
    if (tabId === 'news') {
      if (!loadedTabs.news) loadNews();
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindSubtabGroup('data-acad-subtab', 'acad-panel-', 'classes', (key) => {
      acadState.subtab = key;
      if (acadState.loadedSig[key] !== currentAcadFilterSig()) {
        loadActiveAcadSubtab(1);
      }
    });

    bindSubtabGroup('data-users-subtab', 'users-panel-', 'students', (key) => {
      usersSubState.active = key;
      if (!usersSubState.loaded[key]) {
        refreshActiveUsersSubtab();
        if (key === 'students') usersSubState.loaded.students = true;
      }
    });

    bindModals();

    // Only load lightweight Overview on initial page load — all heavy sections load lazily on tab activation.
    loadOverview();
    window.addEventListener('rowad:tabChanged', (e) => {
      const tab = e && e.detail && e.detail.tab;
      if (tab) activatePortalTab(tab);
    });

    const resetNewsAndRender = () => {
      newsPage = 1;
      renderNewsTable();
    };
    document.getElementById('admin-news-search')?.addEventListener('input', resetNewsAndRender);
    document.getElementById('admin-news-track')?.addEventListener('change', resetNewsAndRender);
    document.getElementById('admin-news-status')?.addEventListener('change', resetNewsAndRender);

    const onAcadFilterChange = () => {
      acadState.pages.classes = 1;
      acadState.pages.subjects = 1;
      acadState.pages.assigns = 1;
      loadActiveAcadSubtab(1);
    };
    document.getElementById('admin-acad-search')?.addEventListener('input', (e) => {
      acadState.q = e.target.value;
      clearTimeout(acadSearchTimer);
      acadSearchTimer = setTimeout(onAcadFilterChange, 240);
    });
    document.getElementById('admin-acad-track')?.addEventListener('change', (e) => {
      acadState.track = e.target.value;
      populateCatalogFilterOptions();
      onAcadFilterChange();
    });
    document.getElementById('admin-acad-stage')?.addEventListener('change', (e) => {
      acadState.stage = e.target.value;
      populateCatalogFilterOptions();
      onAcadFilterChange();
    });
    document.getElementById('admin-acad-grade')?.addEventListener('change', (e) => {
      acadState.grade = e.target.value;
      onAcadFilterChange();
    });

    // Users -> Students by Class filters
    document.getElementById('admin-student-search')?.addEventListener('input', (e) => {
      studentsState.q = (e.target.value || '').trim();
      clearTimeout(studentSearchTimer);
      studentSearchTimer = setTimeout(() => {
        studentsState.page = 1;
        if (!studentsState.q && !studentsState.selectedClass) {
          renderStudentsClassDirectory();
        } else {
          loadStudentsList(1);
        }
      }, 250);
    });
    document.getElementById('admin-student-track')?.addEventListener('change', (e) => {
      studentsState.track = e.target.value;
      studentsState.classPage = 1;
      if (studentsState.q) {
        loadStudentsList(1);
      } else {
        studentsState.selectedClass = null;
        renderStudentsClassDirectory();
      }
    });
    document.getElementById('admin-student-stage')?.addEventListener('change', (e) => {
      studentsState.stage = e.target.value;
      studentsState.classPage = 1;
      studentsState.selectedClass = null;
      renderStudentsClassDirectory();
    });

    // Users -> Staff filters
    document.getElementById('admin-staff-search')?.addEventListener('input', () => {
      clearTimeout(staffSearchTimer);
      staffSearchTimer = setTimeout(() => loadStaff(1), 250);
    });
    document.getElementById('admin-staff-role-filter')?.addEventListener('change', () => loadStaff(1));

    // Users -> Parents filters
    document.getElementById('admin-parent-search')?.addEventListener('input', () => {
      clearTimeout(parentSearchTimer);
      parentSearchTimer = setTimeout(() => loadParents(1), 250);
    });

    // Users -> Parent Links filters
    document.getElementById('admin-link-search')?.addEventListener('input', () => {
      clearTimeout(linkSearchTimer);
      linkSearchTimer = setTimeout(() => loadParentLinks(1), 250);
    });
    document.getElementById('admin-link-track')?.addEventListener('change', () => loadParentLinks(1));

    // Timetable filters
    document.getElementById('admin-tt-track-filter')?.addEventListener('change', () => {
      populateTimetableClassSelect();
      loadTimetable();
    });
    document.getElementById('admin-tt-class-filter')?.addEventListener('change', loadTimetable);
    document.getElementById('admin-tt-teacher-filter')?.addEventListener('change', loadTimetable);
    document.querySelectorAll('.rao-subtab[data-tt-mode]').forEach((btn) => {
      btn.addEventListener('click', () => setTimetableViewMode(btn.getAttribute('data-tt-mode')));
    });
  });
})(window);
