/**
 * Schedule Supervisor Portal Controller:
 * Assigns subjects to teachers and builds conflict-free weekly student timetables.
 */
(function (window) {
  'use strict';
  const { request, esc, toast, openModal, closeModal, renderTimetableGrid, openTeacherScheduleModal, DAY_NAMES, PERIOD_TIMES, isEn, renderPagination, paginateSlice } = window.RowadAPI;

  let classesCache = [];
  let subjectsCache = [];
  let teachersCache = [];
  let assignmentsCache = [];
  let allSlotsCache = [];
  let currentTimetableSlots = [];
  let covPage = 1;
  let workPage = 1;
  let assignPage = 1;
  let ttViewMode = 'class';

  async function initScheduler() {
    try {
      const [cls, subs, teachers, assigns, allSlots] = await Promise.all([
        request('/classes'),
        request('/subjects'),
        request('/users?role=school_teacher'),
        request('/class-subjects'),
        request('/timetable')
      ]);

      classesCache = cls;
      subjectsCache = subs;
      teachersCache = teachers;
      assignmentsCache = assigns;
      allSlotsCache = allSlots || [];

      document.getElementById('scheduler-kpis').innerHTML = `
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Active Classes' : 'الفصول الدراسية'}</span><strong class="rao-kpi-value">${esc(cls.length)}</strong></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Teachers' : 'المعلمون'}</span><strong class="rao-kpi-value">${esc(teachers.length)}</strong></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Subject Assignments' : 'المواد المسندة'}</span><strong class="rao-kpi-value">${esc(assigns.length)}</strong></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Scheduled Periods' : 'إجمالي الحصص المجدولة'}</span><strong class="rao-kpi-value">${esc(allSlots.length)}</strong></div>
      `;

      const assignClassFilter = document.getElementById('sched-filter-assign-class');
      if (assignClassFilter) {
        const prev = assignClassFilter.value;
        assignClassFilter.innerHTML = `<option value="">${isEn ? 'All Classes' : 'كل الفصول الدراسية'}</option>` +
          cls.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
        if (prev && cls.some((c) => String(c.id) === String(prev))) {
          assignClassFilter.value = prev;
        }
      }

      renderOverviewInsights(allSlotsCache);
      renderAssignments();

      const filterSel = document.getElementById('scheduler-class-filter');
      if (filterSel) {
        const current = filterSel.value;
        filterSel.innerHTML = cls
          .map((c) => `<option value="${c.id}">${esc(c.name)} (${esc((isEn ? c.grade_name_en : c.grade_name_ar) || c.grade_level || '')})</option>`)
          .join('');
        if (current && cls.some((c) => String(c.id) === String(current))) {
          filterSel.value = current;
        }
      }

      const teacherSel = document.getElementById('scheduler-teacher-filter');
      if (teacherSel) {
        const curT = teacherSel.value;
        teacherSel.innerHTML = teachers.map((t) => `<option value="${t.id}">${esc(t.display_name)}</option>`).join('');
        if (curT && teachers.some((t) => String(t.id) === String(curT))) {
          teacherSel.value = curT;
        }
      }

      loadTimetable();
    } catch (err) {
      toast(err.message, true);
    }
  }

  function renderOverviewInsights(allSlots) {
    const missingWrap = document.getElementById('scheduler-missing-wrap');
    if (missingWrap) {
      const covQ = (document.getElementById('sched-cov-search')?.value || '').trim().toLowerCase();
      const filteredCls = classesCache.filter((c) => {
        if (!covQ) return true;
        const gText = (isEn ? c.grade_name_en : c.grade_name_ar) || c.grade_level || '';
        return `${c.name || ''} ${gText}`.toLowerCase().includes(covQ);
      });
      const pgCov = paginateSlice(filteredCls, covPage, 8);
      covPage = pgCov.page;
      missingWrap.innerHTML = pgCov.items.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Class' : 'الفصل'}</th><th>${isEn ? 'Grade' : 'الصف'}</th><th>${isEn ? 'Assigned / Grade Subjects' : 'المسندة / مواد الصف'}</th></tr></thead><tbody>${pgCov.items
            .map((c) => {
              const assigned = Number(c.assigned_subjects_count || 0);
              const total = Number(c.grade_subjects_count || 0);
              const ok = total > 0 && assigned >= total;
              return `<tr>
                <td><strong>${esc(c.name)}</strong></td>
                <td><small>${esc((isEn ? c.grade_name_en : c.grade_name_ar) || c.grade_level || '—')}</small></td>
                <td><span class="rao-badge ${ok ? 'rao-badge-success' : 'rao-badge-warning'}">${esc(assigned)} / ${esc(total)}</span></td>
              </tr>`;
            })
            .join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'No classes found.' : 'لا توجد فصول دراسية مطابقة.'}</div>`;
      renderPagination(document.getElementById('scheduler-missing-pagination'), {
        page: pgCov.page,
        totalPages: pgCov.totalPages,
        total: pgCov.total,
        perPage: 8,
        onPageChange: (p) => {
          covPage = p;
          renderOverviewInsights(allSlotsCache);
        }
      });
    }

    const workWrap = document.getElementById('scheduler-workload-wrap');
    if (workWrap) {
      const slotCounts = new Map();
      (allSlots || []).forEach((s) => {
        const tid = Number(s.teacher_id);
        slotCounts.set(tid, (slotCounts.get(tid) || 0) + 1);
      });
      const workQ = (document.getElementById('sched-work-search')?.value || '').trim().toLowerCase();
      const filteredTeachers = teachersCache.filter((t) => !workQ || (t.display_name || '').toLowerCase().includes(workQ));
      const pgWork = paginateSlice(filteredTeachers, workPage, 8);
      workPage = pgWork.page;
      workWrap.innerHTML = pgWork.items.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Teacher' : 'المعلم'}</th><th>${isEn ? 'Subjects' : 'المواد المسندة'}</th><th>${isEn ? 'Weekly Periods' : 'نصاب الحصص'}</th></tr></thead><tbody>${pgWork.items
            .map((t) => {
              const subCnt = assignmentsCache.filter((a) => Number(a.teacher_id) === Number(t.id)).length;
              const periods = slotCounts.get(Number(t.id)) || 0;
              return `<tr>
                <td><strong>${esc(t.display_name)}</strong></td>
                <td class="tabular-nums">${esc(subCnt)}</td>
                <td class="tabular-nums"><span class="rao-badge ${periods > 0 ? 'rao-badge-brand' : ''}">${esc(periods)} ${isEn ? 'periods' : 'حصة'}</span></td>
              </tr>`;
            })
            .join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'No teachers found.' : 'لا يوجد معلمون مطابقون.'}</div>`;
      renderPagination(document.getElementById('scheduler-workload-pagination'), {
        page: pgWork.page,
        totalPages: pgWork.totalPages,
        total: pgWork.total,
        perPage: 8,
        onPageChange: (p) => {
          workPage = p;
          renderOverviewInsights(allSlotsCache);
        }
      });
    }
  }

  function renderAssignments() {
    const wrap = document.getElementById('scheduler-assignments-wrap');
    if (!wrap) return;
    const q = (document.getElementById('sched-assign-search')?.value || '').trim().toLowerCase();
    const classId = document.getElementById('sched-filter-assign-class')?.value || '';

    const filtered = assignmentsCache.filter((a) => {
      if (classId && String(a.class_id) !== String(classId)) return false;
      if (q) {
        const hay = `${a.class_name || ''} ${a.subject_name || ''} ${a.subject_code || ''} ${a.teacher_name || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });

    const pg = paginateSlice(filtered, assignPage, 10);
    assignPage = pg.page;

    if (!pg.items.length) {
      wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No matching subject assignments found.' : 'لا توجد إسنادات مطابقة للبحث.'}</div>`;
      renderPagination(document.getElementById('scheduler-assignments-pagination'), 1, 1, 0, () => {});
      return;
    }

    wrap.innerHTML = `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Class' : 'الفصل'}</th><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Assigned Teacher' : 'المعلم المسؤول'}</th><th></th></tr></thead><tbody>${pg.items
      .map(
        (a) => `<tr>
          <td><strong>${esc(a.class_name)}</strong><br><small>${esc(a.track)}</small></td>
          <td>${esc(a.subject_name)} <code>${esc(a.subject_code)}</code></td>
          <td><span class="rao-badge rao-badge-brand">${esc(a.teacher_name)}</span></td>
          <td><button type="button" class="rao-btn rao-btn-ghost rao-btn-sm del-assign" aria-label="${esc(isEn ? 'Remove assignment' : 'إلغاء الإسناد')}" data-id="${a.id}">×</button></td>
        </tr>`
      )
      .join('')}</tbody></table></div>`;

    wrap.querySelectorAll('.del-assign').forEach((btn) => {
      btn.addEventListener('click', async () => {
        await request(`/class-subjects/${btn.dataset.id}`, 'DELETE');
        toast(isEn ? 'Assignment removed' : 'تم إلغاء إسناد المادة');
        initScheduler();
      });
    });

    renderPagination(document.getElementById('scheduler-assignments-pagination'), {
      page: pg.page,
      totalPages: pg.totalPages,
      total: pg.total,
      perPage: 10,
      onPageChange: (p) => {
        assignPage = p;
        renderAssignments();
      }
    });
  }

  function setTimetableViewMode(mode, preselectTeacherId = 0) {
    ttViewMode = (mode === 'teacher') ? 'teacher' : 'class';
    const isTeacher = ttViewMode === 'teacher';

    document.querySelectorAll('.rao-subtab[data-sched-tt-mode]').forEach((b) => {
      const active = b.getAttribute('data-sched-tt-mode') === ttViewMode;
      b.classList.toggle('is-active', active);
      b.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    const classSel = document.getElementById('scheduler-class-filter');
    const teacherSel = document.getElementById('scheduler-teacher-filter');
    const addBtn = document.getElementById('btn-sched-add-slot');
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
      onChanged: initScheduler,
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
          initScheduler();
        } catch (retryErr) {
          toast(retryErr.message, true);
        }
      }
    });
  }

  async function loadTimetable() {
    if (ttViewMode === 'teacher') {
      const teacherSel = document.getElementById('scheduler-teacher-filter');
      const tid = (teacherSel && teacherSel.value) || (teachersCache[0] && teachersCache[0].id) || '';
      if (teacherSel && tid && !teacherSel.value) teacherSel.value = String(tid);
      if (!tid) {
        document.getElementById('scheduler-timetable-wrap').innerHTML = `<div class="rao-empty">${isEn ? 'No teachers found.' : 'لا يوجد معلمون مسجلون.'}</div>`;
        return;
      }
      const slots = await request(`/timetable?teacher_id=${encodeURIComponent(tid)}`);
      currentTimetableSlots = Array.isArray(slots) ? slots : [];
      const tObj = teachersCache.find((t) => String(t.id) === String(tid));
      const badgeTxt = isEn
        ? `${tObj ? tObj.display_name + ' — ' : ''}${currentTimetableSlots.length} weekly periods`
        : `${tObj ? tObj.display_name + ' — ' : ''}إجمالي الحصص الأسبوعية: ${currentTimetableSlots.length}`;
      document.getElementById('scheduler-timetable-wrap').innerHTML =
        `<div style="margin-bottom:0.75rem;"><span class="rao-badge rao-badge-brand">${esc(badgeTxt)}</span></div>` +
        renderTimetableGrid(
          currentTimetableSlots,
          true,
          async (id) => {
            await request(`/timetable/${id}`, 'DELETE');
            toast(isEn ? 'Period deleted' : 'تم حذف الحصة');
            initScheduler();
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
              initScheduler();
            } catch (err) {
              handleSlotMoveError(err, slotId);
            }
          }
        );
      return;
    }

    const filterEl = document.getElementById('scheduler-class-filter');
    const classId = (filterEl && filterEl.value) || (classesCache[0] && classesCache[0].id) || '';
    if (filterEl && classId && !filterEl.value) filterEl.value = classId;
    const qs = classId ? `?class_id=${encodeURIComponent(classId)}` : '';
    const slots = await request('/timetable' + qs);
    currentTimetableSlots = Array.isArray(slots) ? slots : [];
    document.getElementById('scheduler-timetable-wrap').innerHTML = renderTimetableGrid(
      currentTimetableSlots,
      true,
      async (id) => {
        await request(`/timetable/${id}`, 'DELETE');
        toast(isEn ? 'Period deleted' : 'تم حذف الحصة');
        initScheduler();
      },
      (day, period) => openAddSlotModal({ classId: Number(classId), day, period }),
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
          initScheduler();
        } catch (err) {
          handleSlotMoveError(err, slotId);
        }
      },
      (teacherId, teacherName) => {
        openTeacherScheduleModal(teacherId, teacherName, {
          onChanged: initScheduler,
          onSwitchToTeacherView: (tid) => setTimetableViewMode('teacher', tid)
        });
      }
    );
  }

  function openAssignModal() {
    const subsForClass = (cid) => {
      const cls = classesCache.find((c) => Number(c.id) === Number(cid));
      if (!cls) return subjectsCache;
      const assignedIds = new Set(assignmentsCache.filter((a) => Number(a.class_id) === Number(cid)).map((a) => Number(a.subject_id)));
      return subjectsCache
        .filter((s) => s.track === cls.track && (!s.grade_code || !cls.grade_code || s.grade_code === cls.grade_code))
        .map((s) => ({ ...s, alreadyAssigned: assignedIds.has(Number(s.id)) }));
    };
    const initCid = classesCache[0]?.id || 0;
    const renderSubOpts = (cid) => {
      const list = subsForClass(cid);
      if (!list.length) return `<option value="">${isEn ? 'No subjects added for this grade' : 'لا توجد مواد مضافة لهذا الصف'}</option>`;
      return list
        .map((s) => `<option value="${s.id}">${esc(s.name)} (${esc(s.code)}) ${s.alreadyAssigned ? (isEn ? '✓ Assigned' : '✓ مسندة') : (isEn ? '[Unassigned]' : '[غير مسندة]')}</option>`)
        .join('');
    };

    openModal(
      isEn ? 'Assign Subject to Specialist Teacher' : 'إسناد مادة إلى معلم مختص',
      `<form id="form-sched-assign" style="display:grid;gap:0.9rem;">
        <div class="rao-field"><label class="rao-label">${isEn ? 'Class' : 'الفصل'}</label><select id="sched-assign-class" name="class_id" class="rao-select">${classesCache.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
        <div class="rao-field"><label class="rao-label">${isEn ? 'Subject (Grade Curriculum Only)' : 'المادة (مواد هذا الصف فقط)'}</label><select id="sched-assign-sub" name="subject_id" class="rao-select" required>${renderSubOpts(initCid)}</select></div>
        <div id="sched-assign-spec-hint"></div>
        <div class="rao-field"><label class="rao-label">${isEn ? 'Qualified Specialist Teachers' : 'المعلمون المختصون بهذه المادة'}</label><select id="sched-assign-teacher" name="teacher_id" class="rao-select" required></select></div>
        <button id="btn-save-sched-assign" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Assignment' : 'حفظ الإسناد'}</button>
      </form>`
    );

    const classSel = document.getElementById('sched-assign-class');
    const subSel = document.getElementById('sched-assign-sub');
    const teacherSel = document.getElementById('sched-assign-teacher');
    const hintBox = document.getElementById('sched-assign-spec-hint');
    const saveAssignBtn = document.getElementById('btn-save-sched-assign');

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
        teacherSel.innerHTML = `<option value="">${esc(isEn ? 'No qualified specialist teacher found' : 'لا يوجد معلم بهذا التخصص — حدّث التخصصات من لوحة الإدارة')}</option>`;
        if (saveAssignBtn) saveAssignBtn.disabled = true;
      }
    }

    classSel?.addEventListener('change', (ev) => {
      if (subSel) subSel.innerHTML = renderSubOpts(ev.target.value);
      refreshSpecialistTeachers();
    });
    subSel?.addEventListener('change', refreshSpecialistTeachers);
    refreshSpecialistTeachers();

    document.getElementById('form-sched-assign').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await request('/class-subjects', 'POST', Object.fromEntries(new FormData(e.target).entries()));
        closeModal();
        toast(isEn ? 'Subject assigned to teacher' : 'تم إسناد المادة للمعلم بنجاح');
        initScheduler();
      } catch (err) {
        toast(err.message, true);
      }
    });
  }

  function openAddSlotModal(prefill = {}) {
    if (!assignmentsCache.length) {
      toast(isEn ? 'Assign at least one subject to a teacher first.' : 'قم بإسناد مادة لمعلم أولاً قبل إضافة حصة للجدول.', true);
      return;
    }

    const filteredAssigns = prefill.classId
      ? assignmentsCache.filter((a) => Number(a.class_id) === Number(prefill.classId))
      : assignmentsCache;
    const listToShow = filteredAssigns.length ? filteredAssigns : assignmentsCache;
    const initDay = Number.isInteger(prefill.day) ? prefill.day : 0;
    const initPeriod = Number(prefill.period || 1);
    const [initStart, initEnd] = (PERIOD_TIMES && PERIOD_TIMES[initPeriod]) || ['07:30', '08:15'];
    const targetClassId = Number(prefill.classId || (listToShow[0] && listToShow[0].class_id) || 0);
    const existingRoomSlot = currentTimetableSlots.find((s) => Number(s.class_id) === targetClassId && s.room_name)
      || allSlotsCache.find((s) => Number(s.class_id) === targetClassId && s.room_name);
    const targetCls = classesCache.find((c) => Number(c.id) === targetClassId);
    const initRoom = (existingRoomSlot && existingRoomSlot.room_name)
      || (targetCls && targetCls.track === 'international' ? `Room ${200 + targetClassId}` : `قاعة ${100 + targetClassId}`);

    openModal(
      isEn ? 'Schedule Timetable Period' : 'إضافة حصة إلى جدول الفصل',
      `<form id="form-sched-slot" style="display:grid;gap:0.9rem;">
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Class & Assigned Subject' : 'الفصل والمادة المسندة'}</label>
          <select id="sched-assign-pair" class="rao-select" required>
            ${listToShow
              .map(
                (a) => `<option value="${a.class_id}|${a.subject_id}|${a.teacher_id}" data-teacher-name="${esc(a.teacher_name)}">
                  ${esc(a.class_name)} — ${esc(a.subject_name)}
                </option>`
              )
              .join('')}
          </select>
        </div>
        <div id="sched-slot-teacher-info"></div>
        <div class="rao-form-grid">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Day' : 'اليوم'}</label><select id="sched-slot-day" name="day_of_week" class="rao-select">${DAY_NAMES.map((d, i) => `<option value="${i}" ${i === initDay ? 'selected' : ''}>${esc(d)}</option>`).join('')}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Period #' : 'رقم الحصة'}</label><input id="sched-slot-period" name="period_number" type="number" min="1" max="8" value="${esc(initPeriod)}" class="rao-input" required></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Start Time' : 'من الساعة'}</label><input id="sched-slot-start" name="start_time" type="time" value="${esc(initStart)}" class="rao-input" required></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'End Time' : 'إلى الساعة'}</label><input id="sched-slot-end" name="end_time" type="time" value="${esc(initEnd)}" class="rao-input" required></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Room' : 'القاعة'}</label><input name="room_name" class="rao-input" value="${esc(initRoom)}"></div>
        </div>
        <div id="sched-slot-avail"></div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Period' : 'حفظ الحصة بالجدول'}</button>
      </form>`
    );

    const pairInput = document.getElementById('sched-assign-pair');
    const dayInput = document.getElementById('sched-slot-day');
    const periodInput = document.getElementById('sched-slot-period');
    const startInput = document.getElementById('sched-slot-start');
    const endInput = document.getElementById('sched-slot-end');
    const teacherInfoBox = document.getElementById('sched-slot-teacher-info');
    const availBox = document.getElementById('sched-slot-avail');

    function checkSchedTeacherAvail() {
      if (!availBox || !pairInput || !dayInput || !periodInput) return;
      const [cid, , tid] = (pairInput.value || '').split('|').map(Number);
      const selOpt = pairInput.options[pairInput.selectedIndex];
      const tName = (selOpt && selOpt.getAttribute('data-teacher-name')) || '';
      if (teacherInfoBox) {
        teacherInfoBox.innerHTML = tName
          ? `<div class="rao-assigned-teacher-chip">
              <span>${esc(isEn ? 'Assigned Subject Teacher:' : 'المعلم المعيّن لهذه المادة تلقائياً:')}</span>
              <strong>${esc(tName)}</strong>
            </div>`
          : '';
      }
      const d = Number(dayInput.value || 0);
      const p = Number(periodInput.value || 1);
      if (!tid) {
        availBox.innerHTML = '';
        return;
      }
      const tSlots = allSlotsCache.filter((s) => Number(s.teacher_id) === tid);
      const busy = tSlots.find((s) => Number(s.day_of_week) === d && Number(s.period_number) === p && Number(s.class_id) !== cid);
      if (busy) {
        availBox.innerHTML = `<div class="rao-avail-pill is-busy">
          <span>⚠ ${esc(isEn ? `Busy in ${busy.class_name} (${busy.subject_name})` : `المعلم مشغول في «${busy.class_name}» (${busy.subject_name})`)}</span>
          <button type="button" id="sched-btn-view-t-sched" class="rao-btn rao-btn-ghost rao-btn-sm">${esc(isEn ? 'View Schedule' : 'عرض جدول المعلم')}</button>
        </div>`;
      } else {
        availBox.innerHTML = `<div class="rao-avail-pill is-free">
          <span>✓ ${esc(isEn ? `Teacher available (${tSlots.length} total periods/wk)` : `المعلم متاح في هذا التوقيت (إجمالي حصصه: ${tSlots.length})`)}</span>
          <button type="button" id="sched-btn-view-t-sched" class="rao-btn rao-btn-ghost rao-btn-sm">${esc(isEn ? 'View Schedule' : 'عرض الجدول')}</button>
        </div>`;
      }
      document.getElementById('sched-btn-view-t-sched')?.addEventListener('click', () => {
        openTeacherScheduleModal(tid, tName, {
          onChanged: initScheduler,
          onSwitchToTeacherView: (id) => setTimetableViewMode('teacher', id)
        });
      });
    }

    pairInput?.addEventListener('change', checkSchedTeacherAvail);
    dayInput?.addEventListener('change', checkSchedTeacherAvail);
    periodInput?.addEventListener('change', () => {
      const times = PERIOD_TIMES && PERIOD_TIMES[Number(periodInput.value)];
      if (times && startInput && endInput) {
        startInput.value = times[0];
        endInput.value = times[1];
      }
      checkSchedTeacherAvail();
    });
    checkSchedTeacherAvail();

    document.getElementById('form-sched-slot').addEventListener('submit', async (e) => {
      e.preventDefault();
      const [class_id, subject_id] = document.getElementById('sched-assign-pair').value.split('|').map(Number);
      const fd = Object.fromEntries(new FormData(e.target).entries());
      try {
        await request('/timetable', 'POST', {
          class_id,
          subject_id,
          day_of_week: Number(fd.day_of_week),
          period_number: Number(fd.period_number),
          start_time: fd.start_time + ':00',
          end_time: fd.end_time + ':00',
          room_name: fd.room_name
        });
        closeModal();
        toast(isEn ? 'Period scheduled' : 'تمت إضافة الحصة إلى الجدول');
        initScheduler();
      } catch (err) {
        toast(err.message, true);
        const conflict = err && err.status === 409 && err.data && err.data.conflict;
        if (conflict) {
          openTeacherScheduleModal(conflict.teacher_id, conflict.teacher_name, {
            conflict,
            onChanged: initScheduler,
            onSwitchToTeacherView: (tid) => setTimetableViewMode('teacher', tid),
            onPickFreeSlot: async (freeDay, freePeriod) => {
              const times = (PERIOD_TIMES && PERIOD_TIMES[freePeriod]) || ['07:30', '08:15'];
              try {
                await request('/timetable', 'POST', {
                  class_id,
                  subject_id,
                  day_of_week: freeDay,
                  period_number: freePeriod,
                  start_time: times[0] + ':00',
                  end_time: times[1] + ':00',
                  room_name: fd.room_name
                });
                toast(isEn ? 'Period saved in free slot' : 'تمت إضافة الحصة في الموعد المتاح بنجاح');
                initScheduler();
              } catch (retryErr) {
                toast(retryErr.message, true);
              }
            }
          });
        }
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initScheduler();
    document.getElementById('sched-cov-search')?.addEventListener('input', () => {
      covPage = 1;
      renderOverviewInsights(allSlotsCache);
    });
    document.getElementById('sched-work-search')?.addEventListener('input', () => {
      workPage = 1;
      renderOverviewInsights(allSlotsCache);
    });
    document.getElementById('sched-assign-search')?.addEventListener('input', () => {
      assignPage = 1;
      renderAssignments();
    });
    document.getElementById('sched-filter-assign-class')?.addEventListener('change', () => {
      assignPage = 1;
      renderAssignments();
    });
    document.getElementById('scheduler-class-filter')?.addEventListener('change', loadTimetable);
    document.getElementById('scheduler-teacher-filter')?.addEventListener('change', loadTimetable);
    document.querySelectorAll('.rao-subtab[data-sched-tt-mode]').forEach((btn) => {
      btn.addEventListener('click', () => setTimetableViewMode(btn.getAttribute('data-sched-tt-mode')));
    });
    document.getElementById('btn-sched-assign')?.addEventListener('click', openAssignModal);
    document.getElementById('btn-sched-add-slot')?.addEventListener('click', openAddSlotModal);
    document.getElementById('btn-jump-assignments')?.addEventListener('click', () => {
      document.querySelector('.rao-nav-tab[data-tab-target="assignments"]')?.click();
    });
    document.getElementById('btn-jump-timetable')?.addEventListener('click', () => {
      document.querySelector('.rao-nav-tab[data-tab-target="timetable"]')?.click();
    });
  });
})(window);
