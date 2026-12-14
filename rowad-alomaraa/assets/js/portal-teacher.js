/**
 * Teacher Portal Controller: Read-Only Timetable, Batch Attendance, Assigned-Subject Exam Builder & Grading.
 */
(function (window) {
  'use strict';
  const { request, esc, toast, confirmAction, openModal, closeModal, renderTimetableGrid, isEn, renderStudentInfoCard, DAY_NAMES, SUBJECT_PALETTE, setTabBadge, renderPaginatedList } = window.RowadAPI;

  let assignments = [];
  let classesList = [];
  let subjectsList = [];
  let examsList = [];
  let rosterState = [];

  async function initTeacher() {
    try {
      const [assigns, cls, subs, exams] = await Promise.all([
        request('/class-subjects'),
        request('/classes'),
        request('/subjects'),
        request('/exams')
      ]);
      assignments = assigns;
      classesList = cls;
      subjectsList = subs;
      examsList = exams;

      const pendingTotal = exams.reduce((sum, e) => sum + Number(e.pending_grading || 0), 0);
      setTabBadge('grading', pendingTotal, 'warning');
      document.getElementById('teacher-kpis').innerHTML = `
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Assigned Subjects' : 'المواد المسندة'}</span><strong class="rao-kpi-value">${esc(assigns.length)}</strong></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Published Exams' : 'الامتحانات المنشورة'}</span><strong class="rao-kpi-value">${esc(exams.length)}</strong></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Pending Essay Grading' : 'محاولات تنتظر التصحيح'}</span><strong class="rao-kpi-value" style="color:${pendingTotal > 0 ? '#D97706' : 'var(--ink-primary)'};">${esc(pendingTotal)}</strong></div>
      `;

      const urgentEl = document.getElementById('teacher-urgent-tasks');
      if (urgentEl) {
        const pendingExams = exams.filter((e) => Number(e.pending_grading || 0) > 0);
        urgentEl.innerHTML = `
          <div style="display:grid;gap:0.65rem;">
            ${pendingExams.length
              ? pendingExams.slice(0, 3).map((e) => `
                  <div class="rao-panel" style="padding:0.75rem 0.9rem;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
                    <div><strong>${esc(e.title)}</strong><br><small style="color:var(--ink-muted);">${esc(e.pending_grading)} ${isEn ? 'submission(s) awaiting grading' : 'محاولة تنتظر التصحيح'}</small></div>
                    <button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-t-jump-grade" data-eid="${e.id}">${isEn ? 'Grade Now' : 'تصحيح الآن'}</button>
                  </div>
                `).join('')
              : `<div style="padding:0.75rem 0.9rem;background:var(--ground);border:1px solid var(--border);border-radius:var(--radius-sm);font-size:var(--text-sm);color:var(--ink-secondary);">${isEn ? 'All exam submissions are graded.' : 'جميع محاولات الامتحانات مصححة.'}</div>`
            }
            ${cls.length
              ? `<div class="rao-panel" style="padding:0.75rem 0.9rem;display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
                  <div><strong>${isEn ? "Daily Attendance Roster" : 'تحضير طلاب فصولك اليوم'}</strong><br><small style="color:var(--ink-muted);">${esc(cls.length)} ${isEn ? 'assigned class(es)' : 'فصول مسندة'}</small></div>
                  <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm btn-t-jump-att">${isEn ? 'Take Attendance' : 'التحضير الآن'}</button>
                </div>`
              : ''
            }
          </div>
        `;
        urgentEl.querySelectorAll('.btn-t-jump-grade').forEach((b) => {
          b.addEventListener('click', () => {
            document.querySelector('.rao-nav-tab[data-tab-target="grading"]')?.click();
            const sel = document.getElementById('grading-exam-select');
            if (sel) {
              sel.value = b.dataset.eid;
              loadAttempts(b.dataset.eid);
            }
          });
        });
        urgentEl.querySelector('.btn-t-jump-att')?.addEventListener('click', () => {
          document.querySelector('.rao-nav-tab[data-tab-target="attendance"]')?.click();
        });
      }

      renderPaginatedList(document.getElementById('teacher-classes-list'), assigns, {
        perPage: 8,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No classes assigned yet.' : 'لا توجد فصول مسندة بعد.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Class' : 'الفصل'}</th><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Students / Periods' : 'الطلاب / الحصص'}</th><th>${isEn ? 'Quick Actions' : 'إجراءات سريعة'}</th></tr></thead><tbody>${pageItems
          .map((a) => `<tr>
            <td><strong>${esc(a.class_name)}</strong><br><small>${esc(a.track === 'international' ? 'EN' : 'أهلي')}</small></td>
            <td><span style="display:inline-flex;align-items:center;gap:0.45rem;"><span class="rao-tt-dot" style="--slot-accent:${esc(a.color_hex || '#0C7177')};"></span><strong>${esc(a.subject_name)}</strong></span></td>
            <td class="tabular-nums">${esc(a.student_count || 0)} ${isEn ? 'students' : 'طالب'} · <span class="rao-badge">${esc(a.weekly_periods || 3)} ${isEn ? '/wk' : 'حصص'}</span></td>
            <td><div class="rao-td-actions">
              <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm btn-qa-att" data-cid="${a.class_id}">${isEn ? 'Attendance' : 'تحضير'}</button>
              <button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-qa-exam">${isEn ? 'New Exam' : 'امتحان'}</button>
            </div></td>
          </tr>`)
          .join('')}</tbody></table></div>`,
        onAfterRender: (el) => {
          el.querySelectorAll('.btn-qa-att').forEach((b) => {
            b.addEventListener('click', () => {
              document.querySelector('.rao-nav-tab[data-tab-target="attendance"]')?.click();
              const sel = document.getElementById('att-class-select');
              if (sel) {
                sel.value = b.dataset.cid;
                loadRoster();
              }
            });
          });
          el.querySelectorAll('.btn-qa-exam').forEach((b) => {
            b.addEventListener('click', () => {
              document.querySelector('.rao-nav-tab[data-tab-target="exams"]')?.click();
              document.getElementById('btn-teacher-new-exam')?.click();
            });
          });
        }
      });

      // Populate Attendance & Grading dropdowns.
      const attSel = document.getElementById('att-class-select');
      if (attSel) {
        attSel.innerHTML = cls.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
        loadRoster();
      }

      const grSel = document.getElementById('grading-exam-select');
      if (grSel) {
        grSel.innerHTML = exams.map((e) => `<option value="${e.id}">${esc(e.title)} (${esc(e.pending_grading || 0)})</option>`).join('');
        if (exams.length) loadAttempts(exams[0].id);
      }

      renderExamsTable();
      loadTimetable();
    } catch (err) {
      toast(err.message, true);
    }
  }

  function assignedSubjectsForClass(classId) {
    const cid = Number(classId);
    const seen = new Set();
    return assignments
      .filter((a) => Number(a.class_id) === cid)
      .filter((a) => {
        if (seen.has(Number(a.subject_id))) return false;
        seen.add(Number(a.subject_id));
        return true;
      });
  }

  async function loadTimetable() {
    const slots = await request('/timetable');
    document.getElementById('teacher-timetable-wrap').innerHTML = renderTimetableGrid(slots, false);

    const rawDow = new Date().getDay();
    const targetDow = rawDow >= 0 && rawDow <= 4 ? rawDow : 0;
    const titleEl = document.getElementById('teacher-today-title');
    if (titleEl) {
      titleEl.textContent = rawDow >= 0 && rawDow <= 4
        ? `${isEn ? "Today's Teaching Classes" : 'حصصي اليوم'} (${DAY_NAMES[targetDow] || ''})`
        : `${isEn ? 'Upcoming Classes' : 'حصص يوم'} (${DAY_NAMES[0] || ''})`;
    }
    const todaySlots = (slots || []).filter((s) => Number(s.day_of_week) === targetDow);
    const todayWrap = document.getElementById('teacher-today-classes');
    if (todayWrap) {
      todayWrap.innerHTML = todaySlots.length
        ? `<div class="rao-today-list">${todaySlots
            .map((s, idx) => {
              const color = /^#[0-9A-Fa-f]{6}$/.test(String(s.color_hex || ''))
                ? s.color_hex
                : (SUBJECT_PALETTE && SUBJECT_PALETTE[idx % SUBJECT_PALETTE.length]) || '#0C7177';
              return `<div class="rao-today-item" style="--slot-accent:${esc(color)};">
                <div>
                  <strong style="color:${esc(color)};">${esc(s.subject_name)}</strong>
                  <div style="font-size:0.78rem;color:var(--ink-muted);">${esc(s.class_name)}${s.room_name ? ' · ' + esc(s.room_name) : ''}</div>
                </div>
                <div style="text-align:end;" class="tabular-nums">
                  <span class="rao-badge">${isEn ? 'Period' : 'الحصة'} ${esc(s.period_number)}</span>
                  <div style="font-size:0.76rem;color:var(--ink-muted);margin-top:0.2rem;">${esc((s.start_time || '').slice(0, 5))}–${esc((s.end_time || '').slice(0, 5))}</div>
                </div>
              </div>`;
            })
            .join('')}</div>`
        : `<div class="rao-empty">${isEn ? 'No classes scheduled today.' : 'لا توجد حصص مجدولة لك اليوم.'}</div>`;
    }
  }

  async function loadRoster() {
    const classId = document.getElementById('att-class-select')?.value;
    const date = document.getElementById('att-date-input')?.value;
    if (!classId) return;
    try {
      const data = await request(`/attendance/roster?class_id=${classId}&date=${encodeURIComponent(date)}`);
      rosterState = data.students || [];
      const wrap = document.getElementById('teacher-attendance-wrap');
      if (!rosterState.length) {
        wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No students enrolled in this class.' : 'لا يوجد طلاب في هذا الفصل.'}</div>`;
        return;
      }

      renderPaginatedList(wrap, rosterState, {
        perPage: 12,
        renderItems: (pageItems, slice) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Student' : 'الطالب'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Notes' : 'ملاحظات'}</th></tr></thead><tbody>${pageItems
          .map((st, localIdx) => {
            const realIdx = slice.startIdx - 1 + localIdx;
            return `<tr>
              <td><strong>${esc(st.display_name)}</strong><br><small>${esc(st.student_code)}</small></td>
              <td>
                <div class="rao-att-group" data-idx="${realIdx}">
                  ${['present', 'absent', 'late', 'excused']
                    .map(
                      (s) => `<button type="button" class="rao-att-btn ${st.status === s ? 'is-selected' : ''}" data-status="${s}">${
                        isEn ? s : { present: 'حاضر', absent: 'غائب', late: 'متأخر', excused: 'بعذر' }[s]
                      }</button>`
                    )
                    .join('')}
                </div>
              </td>
              <td><input class="rao-input att-note" data-idx="${realIdx}" value="${esc(st.notes)}" placeholder="${isEn ? 'Optional note' : 'ملاحظة اختيارية'}"></td>
            </tr>`;
          })
          .join('')}</tbody></table></div>`,
        onAfterRender: (el) => {
          el.querySelectorAll('.rao-att-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
              const group = btn.closest('.rao-att-group');
              const idx = Number(group.dataset.idx);
              rosterState[idx].status = btn.dataset.status;
              group.querySelectorAll('.rao-att-btn').forEach((b) => b.classList.remove('is-selected'));
              btn.classList.add('is-selected');
            });
          });
          el.querySelectorAll('.att-note').forEach((inp) => {
            inp.addEventListener('input', () => {
              rosterState[Number(inp.dataset.idx)].notes = inp.value;
            });
          });
        }
      });
    } catch (err) {
      toast(err.message, true);
    }
  }

  function renderExamsTable() {
    const wrap = document.getElementById('teacher-exams-list');
    renderPaginatedList(wrap, examsList, {
      perPage: 8,
      emptyHtml: `<div class="rao-empty">${isEn ? 'No exams created yet.' : 'لا توجد امتحانات منشورة حتى الآن.'}</div>`,
      renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Exam' : 'الامتحان'}</th><th>${isEn ? 'Class & Subject' : 'الفصل والمادة'}</th><th>${isEn ? 'Window & Duration' : 'الموعد والمدة'}</th><th>${isEn ? 'Questions / Marks' : 'الأسئلة / الدرجة'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Actions' : 'إدارة'}</th></tr></thead><tbody>${pageItems
        .map((ex) => {
          const isPub = ex.status === 'published';
          const stCls = isPub ? 'rao-badge-success' : 'rao-badge-warning';
          const stLabel = isPub ? (isEn ? 'Published' : 'منشور للطلاب') : (isEn ? 'Draft' : 'مسودة');
          const tWin = `${(ex.start_time || '00:00').slice(0, 5)} – ${(ex.end_time || '23:59').slice(0, 5)}`;
          return `<tr>
            <td><strong>${esc(ex.title)}</strong></td>
            <td>${esc(ex.class_name)} · ${esc(ex.subject_name)}</td>
            <td class="tabular-nums">${esc(ex.exam_date)}<br><small style="color:var(--ink-muted);">${esc(tWin)} · ${esc(ex.duration_minutes)} ${isEn ? 'min' : 'دقيقة'}</small></td>
            <td class="tabular-nums">${esc(ex.question_count)} ${isEn ? 'Q' : 'أسئلة'} · <strong>${esc(ex.total_marks)}</strong></td>
            <td><span class="rao-badge ${stCls}">${esc(stLabel)}</span></td>
            <td><div class="rao-td-actions">
              <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm btn-manage-q" data-id="${ex.id}">${isEn ? 'Questions' : 'الأسئلة'}</button>
              <button type="button" class="rao-btn ${isPub ? 'rao-btn-ghost' : 'rao-btn-primary'} rao-btn-sm btn-toggle-exam-status" data-id="${ex.id}" data-next="${isPub ? 'draft' : 'published'}">${isPub ? (isEn ? 'Unpublish' : 'إلغاء النشر') : (isEn ? 'Publish' : 'نشر')}</button>
              <button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-del-exam" data-id="${ex.id}">×</button>
            </div></td>
          </tr>`;
        })
        .join('')}</tbody></table></div>`,
      onAfterRender: (el) => {
        el.querySelectorAll('.btn-manage-q').forEach((b) => b.addEventListener('click', () => openQuestionManager(b.dataset.id)));
        el.querySelectorAll('.btn-toggle-exam-status').forEach((b) =>
          b.addEventListener('click', async () => {
            const nextStatus = b.dataset.next;
            b.disabled = true;
            try {
              await request(`/exams/${b.dataset.id}/status`, 'POST', { status: nextStatus });
              toast(nextStatus === 'published' ? (isEn ? 'Exam published to students' : 'تم نشر الامتحان للطلاب بنجاح') : (isEn ? 'Exam moved to draft' : 'تم تحويل الامتحان إلى مسودة'));
              await initTeacher();
            } catch (err) {
              toast(err.message, true);
              b.disabled = false;
            }
          })
        );
        el.querySelectorAll('.btn-del-exam').forEach((b) =>
          b.addEventListener('click', async () => {
            if (!confirmAction(isEn ? 'Delete this exam and all its attempts?' : 'هل أنت متأكد من حذف هذا الامتحان وجميع محاولاته؟')) return;
            try {
              await request(`/exams/${b.dataset.id}`, 'DELETE');
              toast(isEn ? 'Exam deleted' : 'تم حذف الامتحان');
              const panel = document.getElementById('teacher-questions-panel');
              if (panel && String(panel.dataset.examId || '') === String(b.dataset.id)) {
                panel.style.display = 'none';
              }
              initTeacher();
            } catch (err) {
              toast(err.message, true);
            }
          })
        );
      }
    });
  }

  async function openQuestionManager(examId) {
    const exam = examsList.find((e) => String(e.id) === String(examId));
    const qs = await request(`/exams/${examId}/questions`);
    const panel = document.getElementById('teacher-questions-panel');
    const isPub = exam?.status === 'published';
    const isLocked = Number(exam?.attempt_count || 0) > 0;
    panel.dataset.examId = String(examId);
    panel.style.display = 'block';

    panel.innerHTML = `
      <div class="rao-panel-header">
        <div style="display:flex;align-items:center;gap:0.65rem;flex-wrap:wrap;">
          <h2 class="rao-panel-title">${isEn ? 'Questions:' : 'أسئلة الامتحان:'} ${esc(exam?.title || '')}</h2>
          <span class="rao-badge ${isPub ? 'rao-badge-success' : 'rao-badge-warning'}">${esc(isPub ? (isEn ? 'Published' : 'منشور') : (isEn ? 'Draft' : 'مسودة'))}</span>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
          ${!isLocked ? `<button type="button" id="btn-add-q-modal" class="rao-btn rao-btn-secondary rao-btn-sm">${isEn ? '+ Add Question' : '+ إضافة سؤال'}</button>` : ''}
          <button type="button" id="btn-qm-toggle-status" class="rao-btn ${isPub ? 'rao-btn-ghost' : 'rao-btn-primary'} rao-btn-sm">${isPub ? (isEn ? 'Unpublish' : 'إرجاع لمسودة') : (isEn ? 'Publish Exam to Students' : 'نشر الامتحان للطلاب')}</button>
        </div>
      </div>
      <div class="rao-panel-body">
        ${isLocked ? `<div class="rao-badge rao-badge-warning" style="width:100%;padding:0.7rem 1rem;margin-bottom:0.85rem;white-space:normal;">${esc(isEn ? 'Students have already started attempting this exam; editing or deleting questions is locked.' : 'بدأ الطلاب في حل هذا الامتحان؛ تم قفل تعديل أو حذف الأسئلة حفاظاً على دقة الدرجات.')}</div>` : ''}
        ${
          qs.length
            ? qs
                .map(
                  (q, i) => `<div class="rao-panel" style="padding:0.9rem 1rem;margin-bottom:0.75rem;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                      <strong>${i + 1}. [${esc(q.question_type)}] ${esc(q.question_text)}</strong>
                      <div style="display:flex;align-items:center;gap:0.45rem;flex-shrink:0;">
                        <span class="rao-badge rao-badge-gold">${esc(q.marks)} ${isEn ? 'pts' : 'درجة'}</span>
                        ${!isLocked ? `<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-del-q" data-qid="${q.id}" title="${esc(isEn ? 'Delete Question' : 'حذف السؤال')}">×</button>` : ''}
                      </div>
                    </div>
                    ${q.options && q.options.length ? `<div style="margin-top:0.4rem;font-size:0.82rem;color:var(--ink-secondary);">${q.options.map((o) => esc(o)).join(' · ')}</div>` : ''}
                    ${q.correct_answer ? `<div style="margin-top:0.4rem;font-size:0.8rem;color:var(--status-success);">${isEn ? 'Model / Correct Answer:' : 'الإجابة الصحيحة / النموذجية:'} ${esc(q.correct_answer)}</div>` : ''}
                  </div>`
                )
                .join('')
            : `<div class="rao-empty">${isEn ? 'No questions yet. Add at least 1 question before publishing.' : 'لا توجد أسئلة مضافة بعد. أضف سؤالاً واحداً على الأقل ثم اضغط «نشر الامتحان للطلاب».'}</div>`
        }
      </div>
    `;

    document.getElementById('btn-qm-toggle-status')?.addEventListener('click', async (ev) => {
      const btn = ev.currentTarget;
      const nextStatus = isPub ? 'draft' : 'published';
      btn.disabled = true;
      try {
        await request(`/exams/${examId}/status`, 'POST', { status: nextStatus });
        toast(nextStatus === 'published' ? (isEn ? 'Exam published to students' : 'تم نشر الامتحان للطلاب بنجاح') : (isEn ? 'Exam moved to draft' : 'تم تحويل الامتحان إلى مسودة'));
        await initTeacher();
        openQuestionManager(examId);
      } catch (err) {
        toast(err.message, true);
        btn.disabled = false;
      }
    });

    panel.querySelectorAll('.btn-del-q').forEach((btn) =>
      btn.addEventListener('click', async () => {
        if (!confirmAction(isEn ? 'Delete this question?' : 'هل أنت متأكد من حذف هذا السؤال؟')) return;
        try {
          await request(`/questions/${btn.dataset.qid}`, 'DELETE');
          toast(isEn ? 'Question deleted' : 'تم حذف السؤال');
          await initTeacher();
          openQuestionManager(examId);
        } catch (err) {
          toast(err.message, true);
        }
      })
    );

    document.getElementById('btn-add-q-modal')?.addEventListener('click', () => {
      const tfChoices = isEn ? ['True', 'False'] : ['صح', 'خطأ'];
      openModal(
        isEn ? 'Add Exam Question' : 'إضافة سؤال جديد',
        `<form id="form-new-q" style="display:grid;gap:0.85rem;">
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Type' : 'نوع السؤال'}</label>
              <select id="q-type-sel" name="question_type" class="rao-select">
                <option value="mcq">${isEn ? 'Multiple Choice (Auto-Graded)' : 'اختيار من متعدد (تصحيح تلقائي)'}</option>
                <option value="true_false">${isEn ? 'True / False (Auto-Graded)' : 'صح / خطأ (تصحيح تلقائي)'}</option>
                <option value="essay">${isEn ? 'Essay / Open Answer (Manual Grading)' : 'مقالي / شرح (تصحيح المعلم)'}</option>
              </select>
            </div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Marks' : 'الدرجة'}</label><input id="q-marks-inp" name="marks" type="number" step="0.5" min="0.5" value="2" class="rao-input" required></div>
          </div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Question Text' : 'نص السؤال'}</label><textarea id="q-text-inp" name="question_text" class="rao-textarea" required></textarea></div>
          <div id="q-mcq-opts-wrap" class="rao-field">
            <label class="rao-label">${isEn ? 'Options (one per line — at least 2)' : 'الخيارات (اكتب كل خيار في سطر مستقل — خياران على الأقل)'}</label>
            <textarea id="q-options-inp" class="rao-textarea" placeholder="${esc(isEn ? 'Option 1\nOption 2\nOption 3' : 'الخيار الأول\nالخيار الثاني\nالخيار الثالث')}"></textarea>
          </div>
          <div id="q-mcq-correct-wrap" class="rao-field">
            <label class="rao-label">${isEn ? 'Select Correct Option' : 'اختر الإجابة الصحيحة من الخيارات أعلاه'}</label>
            <select id="q-correct-mcq" class="rao-select"></select>
          </div>
          <div id="q-tf-correct-wrap" class="rao-field" style="display:none;">
            <label class="rao-label">${isEn ? 'Correct Answer' : 'الإجابة الصحيحة'}</label>
            <select id="q-correct-tf" class="rao-select">${tfChoices.map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join('')}</select>
          </div>
          <div id="q-essay-correct-wrap" class="rao-field" style="display:none;">
            <label class="rao-label">${isEn ? 'Model Answer Guideline (Optional)' : 'الإجابة النموذجية الاسترشادية (اختياري للمعلم)'}</label>
            <textarea id="q-correct-essay" class="rao-textarea" style="min-height:64px;"></textarea>
          </div>
          <button id="btn-save-q" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Question' : 'حفظ السؤال'}</button>
        </form>`
      );

      const typeSel = document.getElementById('q-type-sel');
      const optsInp = document.getElementById('q-options-inp');
      const mcqSel = document.getElementById('q-correct-mcq');
      const mcqOptsWrap = document.getElementById('q-mcq-opts-wrap');
      const mcqCorrWrap = document.getElementById('q-mcq-correct-wrap');
      const tfWrap = document.getElementById('q-tf-correct-wrap');
      const essayWrap = document.getElementById('q-essay-correct-wrap');

      const syncMcqSelect = () => {
        if (!optsInp || !mcqSel) return;
        const lines = optsInp.value.split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
        const prev = mcqSel.value;
        mcqSel.innerHTML = lines.length
          ? lines.map((l) => `<option value="${esc(l)}">${esc(l)}</option>`).join('')
          : `<option value="">${esc(isEn ? 'Type options above first...' : 'اكتب الخيارات أعلاه أولاً...')}</option>`;
        if (prev && lines.includes(prev)) mcqSel.value = prev;
      };

      const syncTypeFields = () => {
        const t = typeSel ? typeSel.value : 'mcq';
        if (mcqOptsWrap) mcqOptsWrap.style.display = t === 'mcq' ? '' : 'none';
        if (mcqCorrWrap) mcqCorrWrap.style.display = t === 'mcq' ? '' : 'none';
        if (tfWrap) tfWrap.style.display = t === 'true_false' ? '' : 'none';
        if (essayWrap) essayWrap.style.display = t === 'essay' ? '' : 'none';
        if (t === 'mcq') syncMcqSelect();
      };

      optsInp?.addEventListener('input', syncMcqSelect);
      typeSel?.addEventListener('change', syncTypeFields);
      syncTypeFields();

      document.getElementById('form-new-q').addEventListener('submit', async (e) => {
        e.preventDefault();
        const t = typeSel ? typeSel.value : 'mcq';
        const qText = (document.getElementById('q-text-inp')?.value || '').trim();
        const marks = document.getElementById('q-marks-inp')?.value || 2;
        let options = [];
        let correctAnswer = '';

        if (t === 'mcq') {
          options = (optsInp?.value || '').split(/\r?\n/).map((s) => s.trim()).filter(Boolean);
          correctAnswer = mcqSel ? mcqSel.value : '';
          if (options.length < 2) {
            toast(isEn ? 'Enter at least 2 options.' : 'يرجى كتابة خيارين على الأقل.', true);
            return;
          }
          if (!correctAnswer || !options.includes(correctAnswer)) {
            toast(isEn ? 'Select the correct option.' : 'يرجى اختيار الإجابة الصحيحة.', true);
            return;
          }
        } else if (t === 'true_false') {
          options = tfChoices;
          correctAnswer = document.getElementById('q-correct-tf')?.value || tfChoices[0];
        } else {
          correctAnswer = (document.getElementById('q-correct-essay')?.value || '').trim();
        }

        const btn = document.getElementById('btn-save-q');
        if (btn) btn.disabled = true;
        try {
          await request(`/exams/${examId}/questions`, 'POST', {
            question_type: t,
            question_text: qText,
            options,
            correct_answer: correctAnswer,
            marks
          });
          closeModal();
          toast(isEn ? 'Question added' : 'تمت إضافة السؤال');
          await initTeacher();
          openQuestionManager(examId);
        } catch (err) {
          toast(err.message, true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    });
  }

  async function loadAttempts(examId) {
    const wrap = document.getElementById('teacher-grading-wrap');
    if (!examId || !wrap) return;
    try {
      const attempts = await request(`/exams/${examId}/attempts`);
      if (!attempts.length) {
        wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No student submissions yet.' : 'لم يقم أي طالب بتسليم هذا الامتحان بعد.'}</div>`;
        return;
      }

      renderPaginatedList(wrap, attempts, {
        perPage: 10,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Student' : 'الطالب'}</th><th>${isEn ? 'Class & Grade' : 'الصف والمرحلة'}</th><th>${isEn ? 'Submitted At' : 'وقت التسليم'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Auto Score' : 'الدرجة التلقائية'}</th><th>${isEn ? 'Total Score' : 'المجموع النهائي'}</th><th></th></tr></thead><tbody>${pageItems
          .map(
            (a) => `<tr>
              <td><strong>${esc(a.student_name)}</strong><br><small>${esc(a.student_code || '')}${a.student_email ? ' · ' + esc(a.student_email) : ''}</small></td>
              <td><strong>${esc(a.class_name || '—')}</strong><br><small>${esc(a.grade_level || '—')}${a.academic_year ? ' · ' + esc(a.academic_year) : ''}</small></td>
              <td class="tabular-nums"><small>${esc(a.submitted_at || '—')}</small></td>
              <td><span class="rao-badge ${a.status === 'graded' ? 'rao-badge-success' : 'rao-badge-warning'}">${esc(a.status)}</span></td>
              <td>${esc(a.auto_score)}</td>
              <td><strong>${esc(a.total_score)}</strong></td>
              <td><button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-open-grade" data-attempt="${a.id}">${isEn ? 'Review & Grade' : 'مراجعة وتصحيح'}</button></td>
            </tr>`
          )
          .join('')}</tbody></table></div>`,
        onAfterRender: (el) => {
          el.querySelectorAll('.btn-open-grade').forEach((btn) => btn.addEventListener('click', () => openAttemptGrader(btn.dataset.attempt, examId)));
        }
      });
    } catch (err) {
      toast(err.message, true);
    }
  }

  async function openAttemptGrader(attemptId, examId) {
    const data = await request(`/attempts/${attemptId}`);
    const att = data.attempt;
    const items = data.items || [];

    openModal(
      `${isEn ? 'Grade:' : 'تصحيح:'} ${att.student_name}`,
      `<form id="form-grade-attempt" style="display:grid;gap:1rem;">
        ${renderStudentInfoCard(data.student_info, {
          examTitle: att.exam_title,
          subjectName: att.subject_name,
          submittedAt: att.submitted_at
        })}
        ${items
          .map(
            (it, idx) => `<div class="rao-panel" style="padding:0.9rem;">
              <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:0.4rem;">
                <strong>${idx + 1}. ${esc(it.question_text)}</strong>
                <span class="rao-badge">${esc(it.marks)} ${isEn ? 'max' : 'درجة'}</span>
              </div>
              <p style="font-size:0.85rem;background:var(--ground);padding:0.5rem 0.7rem;border-radius:4px;margin-bottom:0.5rem;">
                <strong>${isEn ? 'Student Answer:' : 'إجابة الطالب:'}</strong> ${esc(it.answer_text || '—')}
              </p>
              <div class="rao-form-grid">
                <div class="rao-field">
                  <label class="rao-label">${isEn ? 'Awarded Marks' : 'الدرجة المستحقة'}</label>
                  <input type="number" step="0.5" min="0" max="${esc(it.marks)}" class="rao-input grade-score" data-qid="${it.question_id}" value="${esc(it.awarded_marks !== null ? it.awarded_marks : 0)}">
                </div>
                <div class="rao-field">
                  <label class="rao-label">${isEn ? 'Note' : 'ملاحظة المعلم'}</label>
                  <input type="text" class="rao-input grade-note" data-qid="${it.question_id}" value="${esc(it.teacher_note || '')}">
                </div>
              </div>
            </div>`
          )
          .join('')}
        <div class="rao-field"><label class="rao-label">${isEn ? 'Overall Feedback' : 'تعليق عام للطالب'}</label><textarea id="grade-overall-feedback" class="rao-textarea">${esc(att.teacher_feedback || '')}</textarea></div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Finalize & Publish Grade' : 'اعتماد الدرجة النهائية'}</button>
      </form>`
    );

    document.getElementById('form-grade-attempt').addEventListener('submit', async (e) => {
      e.preventDefault();
      const grades = [];
      document.querySelectorAll('.grade-score').forEach((inp) => {
        const qid = Number(inp.dataset.qid);
        const noteEl = document.querySelector(`.grade-note[data-qid="${qid}"]`);
        grades.push({
          question_id: qid,
          awarded_marks: Number(inp.value || 0),
          teacher_note: noteEl ? noteEl.value : ''
        });
      });
      await request(`/attempts/${attemptId}/grade`, 'POST', {
        grades,
        teacher_feedback: document.getElementById('grade-overall-feedback').value
      });
      closeModal();
      toast(isEn ? 'Grade published to transcript' : 'تم اعتماد الدرجة وترحيلها لكشف الطالب');
      loadAttempts(examId);
      initTeacher();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initTeacher();
    document.getElementById('att-class-select')?.addEventListener('change', loadRoster);
    document.getElementById('att-date-input')?.addEventListener('change', loadRoster);
    document.getElementById('grading-exam-select')?.addEventListener('change', (e) => loadAttempts(e.target.value));

    document.getElementById('btn-save-attendance')?.addEventListener('click', async () => {
      const classId = Number(document.getElementById('att-class-select').value);
      const date = document.getElementById('att-date-input').value;
      await request('/attendance/batch', 'POST', { class_id: classId, date, records: rosterState });
      toast(isEn ? 'Attendance saved' : 'تم حفظ سجل الحضور بنجاح');
    });

    document.getElementById('btn-teacher-new-exam')?.addEventListener('click', () => {
      if (!assignments.length) {
        toast(isEn ? 'No subjects assigned to you yet.' : 'لا توجد مواد مسندة لك بعد.', true);
        return;
      }
      const defaultClassId = classesList[0]?.id || assignments[0].class_id;
      const initialSubs = assignedSubjectsForClass(defaultClassId);
      openModal(
        isEn ? 'Create Online Exam' : 'إنشاء امتحان إلكتروني جديد',
        `<form id="form-t-exam" style="display:grid;gap:0.85rem;">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Exam Title' : 'عنوان الامتحان'}</label><input name="title" class="rao-input" required placeholder="اختبار الشهر الأول — الرياضيات"></div>
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Class' : 'الفصل'}</label><select id="t-exam-class" name="class_id" class="rao-select">${classesList.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Subject' : 'المادة'}</label><select id="t-exam-subject" name="subject_id" class="rao-select">${initialSubs.map((s) => `<option value="${s.subject_id}">${esc(s.subject_name)}</option>`).join('')}</select></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Date' : 'التاريخ'}</label><input name="exam_date" type="date" class="rao-input" value="${new Date().toISOString().slice(0, 10)}" required></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Duration (min)' : 'المدة (بالدقائق)'}</label><input name="duration_minutes" type="number" min="5" value="25" class="rao-input" required></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Start Time' : 'وقت الفتح'}</label><input name="start_time" type="time" class="rao-input" value="08:00" required></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'End Time' : 'وقت الإغلاق'}</label><input name="end_time" type="time" class="rao-input" value="23:59" required></div>
          </div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Instructions' : 'التعليمات'}</label><textarea name="instructions" class="rao-textarea"></textarea></div>
          <small style="color:var(--ink-muted);">${esc(isEn ? 'Exam is saved as Draft so you can add all questions safely before publishing it to students.' : 'سيُنشأ الامتحان كمسودة أولاً حتى تضيف جميع الأسئلة بأمان، ثم تنشره للطلاب.')}</small>
          <button id="btn-save-t-exam" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Create Draft & Add Questions' : 'إنشاء المسودة وإضافة الأسئلة'}</button>
        </form>`
      );
      document.getElementById('t-exam-class')?.addEventListener('change', (ev) => {
        const subs = assignedSubjectsForClass(ev.target.value);
        const subEl = document.getElementById('t-exam-subject');
        if (subEl) subEl.innerHTML = subs.map((s) => `<option value="${s.subject_id}">${esc(s.subject_name)}</option>`).join('');
      });
      document.getElementById('form-t-exam').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btn-save-t-exam');
        if (btn) btn.disabled = true;
        try {
          const res = await request('/exams', 'POST', Object.fromEntries(new FormData(e.target).entries()));
          closeModal();
          toast(isEn ? 'Draft created! Add questions, then publish.' : 'تم إنشاء مسودة الامتحان، أضف الأسئلة ثم اضغط نشر.');
          await initTeacher();
          openQuestionManager(res.id);
        } catch (err) {
          toast(err.message, true);
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    });

    document.getElementById('btn-teacher-manual-grade')?.addEventListener('click', async () => {
      if (!assignments.length) {
        toast(isEn ? 'No subjects assigned to you yet.' : 'لا توجد مواد مسندة لك بعد.', true);
        return;
      }
      const defaultClassId = classesList[0]?.id || assignments[0].class_id;
      const students = await request('/attendance/roster?class_id=' + defaultClassId).catch(() => ({ students: [] }));
      const initialSubs = assignedSubjectsForClass(defaultClassId);
      openModal(
        isEn ? 'Add Classwork / Oral Grade' : 'رصد درجة أعمال سنة أو مشاركة',
        `<form id="form-manual-grade" style="display:grid;gap:0.85rem;">
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Class' : 'الفصل'}</label><select id="t-grade-class" class="rao-select">${classesList.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Subject' : 'المادة'}</label><select id="t-grade-subject" name="subject_id" class="rao-select">${initialSubs.map((s) => `<option value="${s.subject_id}">${esc(s.subject_name)}</option>`).join('')}</select></div>
          </div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Student' : 'الطالب'}</label><select id="t-grade-student" name="student_user_id" class="rao-select">${(students.students || []).map((s) => `<option value="${s.student_user_id}">${esc(s.display_name)}</option>`).join('')}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Assessment Title' : 'اسم التقييم'}</label><input name="assessment_title" class="rao-input" required placeholder="مشاركة الفصل والواجبات"></div>
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Score' : 'الدرجة'}</label><input name="score" type="number" step="0.5" value="18" class="rao-input" required></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Max Score' : 'الدرجة العظمى'}</label><input name="max_score" type="number" step="0.5" value="20" class="rao-input" required></div>
          </div>
          <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Grade' : 'حفظ الدرجة'}</button>
        </form>`
      );
      document.getElementById('t-grade-class')?.addEventListener('change', async (ev) => {
        const cid = ev.target.value;
        const subs = assignedSubjectsForClass(cid);
        const subEl = document.getElementById('t-grade-subject');
        if (subEl) subEl.innerHTML = subs.map((s) => `<option value="${s.subject_id}">${esc(s.subject_name)}</option>`).join('');
        const roster = await request('/attendance/roster?class_id=' + cid).catch(() => ({ students: [] }));
        const stuEl = document.getElementById('t-grade-student');
        if (stuEl) stuEl.innerHTML = (roster.students || []).map((s) => `<option value="${s.student_user_id}">${esc(s.display_name)}</option>`).join('');
      });
      document.getElementById('form-manual-grade').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
          await request('/grades', 'POST', Object.fromEntries(new FormData(e.target).entries()));
          closeModal();
          toast(isEn ? 'Grade recorded' : 'تم رصد الدرجة بنجاح');
        } catch (err) {
          toast(err.message, true);
        }
      });
    });
  });
})(window);
