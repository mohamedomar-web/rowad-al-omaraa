/**
 * Student Portal Controller: Dashboard KPIs, Timetable, Exams, Grades & Attendance.
 */
(function (window) {
  'use strict';
  const { cfg, request, esc, toast, renderTimetableGrid, attBadge, isEn, DAY_NAMES, SUBJECT_PALETTE, setTabBadge, renderPaginatedList } = window.RowadAPI;

  let gradesChart = null;

  async function loadStudentData() {
    const sid = cfg.userId;
    try {
      const [timetable, exams, grades, attendance, subjectsList] = await Promise.all([
        request('/timetable'),
        request('/exams/schedule'),
        request(`/grades/student/${sid}`),
        request(`/attendance/student/${sid}`),
        request('/student/subjects').catch(() => [])
      ]);

      const openExamsCount = exams.filter((e) => e.can_take).length;
      setTabBadge('exams', openExamsCount, 'brand');
      const openExam = exams.find((e) => e.can_take);
      const nextExam = exams.find((e) => !e.attempt_status || e.attempt_status === 'in_progress');

      // Today's colored classes (fallback to Sunday if weekend Fri=5/Sat=6).
      const rawDow = new Date().getDay();
      const targetDow = rawDow >= 0 && rawDow <= 4 ? rawDow : 0;
      const dayTitleEl = document.getElementById('student-today-title');
      if (dayTitleEl) {
        dayTitleEl.textContent = rawDow >= 0 && rawDow <= 4
          ? `${isEn ? "Today's Classes" : 'حصص اليوم'} (${DAY_NAMES[targetDow] || ''})`
          : `${isEn ? 'Upcoming Classes' : 'حصص يوم'} (${DAY_NAMES[0] || ''})`;
      }
      const todaySlots = timetable.filter((s) => Number(s.day_of_week) === targetDow);

      // Hero Spotlight: prioritize actionable Open Exam, else Next Scheduled Class, else Timetable summary.
      const spotlightEl = document.getElementById('student-hero-spotlight');
      if (spotlightEl) {
        if (openExam) {
          spotlightEl.innerHTML = `
            <span class="rao-badge rao-badge-gold" style="margin-bottom:0.45rem;">${isEn ? 'Exam Open Now' : 'امتحان متاح الآن'}</span>
            <strong style="display:block;font-size:1.05rem;color:var(--ink-primary);margin-bottom:0.2rem;">${esc(openExam.title)}</strong>
            <small style="display:block;color:var(--ink-secondary);margin-bottom:0.75rem;">${esc(openExam.subject_name)} · ${esc(openExam.duration_minutes)} ${isEn ? 'min' : 'دقيقة'}</small>
            <button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-take-exam" data-exam="${openExam.id}" style="width:100%;">${isEn ? 'Start Exam Now' : 'ابدأ الامتحان الآن'}</button>
          `;
        } else if (todaySlots.length) {
          const nextSlot = todaySlots[0];
          const slotColor = /^#[0-9A-Fa-f]{6}$/.test(String(nextSlot.color_hex || ''))
            ? nextSlot.color_hex
            : (SUBJECT_PALETTE && SUBJECT_PALETTE[0]) || '#0C7177';
          spotlightEl.innerHTML = `
            <span style="display:block;font-size:0.78rem;color:var(--ink-muted);margin-bottom:0.2rem;">${isEn ? 'Next Scheduled Class' : 'الحصة القادمة'}</span>
            <strong style="display:flex;align-items:center;gap:0.45rem;font-size:1.05rem;color:var(--ink-primary);margin-bottom:0.2rem;">
              <span style="width:10px;height:10px;border-radius:50%;background:${esc(slotColor)};flex-shrink:0;"></span>
              ${esc(nextSlot.subject_name)}
            </strong>
            <small style="display:block;color:var(--ink-secondary);margin-bottom:0.75rem;" class="tabular-nums">${isEn ? 'Period' : 'الحصة'} ${esc(nextSlot.period_number)} · ${esc((nextSlot.start_time || '').slice(0, 5))}${nextSlot.room_name ? ' · ' + esc(nextSlot.room_name) : ''}</small>
            <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm" data-jump-tab="timetable" style="width:100%;">${isEn ? 'View Class Timetable' : 'عرض جدول الحصص'}</button>
          `;
        } else {
          spotlightEl.innerHTML = `
            <span style="display:block;font-size:0.78rem;color:var(--ink-muted);margin-bottom:0.2rem;">${isEn ? 'Class Schedule' : 'جدول الحصص'}</span>
            <strong style="display:block;font-size:1rem;color:var(--ink-primary);margin-bottom:0.2rem;">${isEn ? 'No open exams right now' : 'لا توجد امتحانات مفتوحة حالياً'}</strong>
            <small style="display:block;color:var(--ink-secondary);margin-bottom:0.75rem;">${esc(timetable.length)} ${isEn ? 'weekly classes scheduled' : 'حصة أسبوعية مجدولة'}</small>
            <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm" data-jump-tab="timetable" style="width:100%;">${isEn ? 'View Class Timetable' : 'عرض جدول الحصص'}</button>
          `;
        }
      }

      document.getElementById('student-kpis').innerHTML = `
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Overall Average' : 'المعدل العام'}</span><strong class="rao-kpi-value">${esc(grades.overall_percent)}%</strong><span class="rao-kpi-sub">${isEn ? 'Grade:' : 'التقدير:'} ${esc(grades.overall_letter)}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Attendance Rate' : 'نسبة الحضور'}</span><strong class="rao-kpi-value">${esc(attendance.summary.rate)}%</strong><span class="rao-kpi-sub">${esc(attendance.summary.absent)} ${isEn ? 'absent days' : 'أيام غياب'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Next Exam' : 'الامتحان القادم'}</span><strong class="rao-kpi-value" style="font-size:1.15rem;">${esc(nextExam ? nextExam.exam_date : (isEn ? 'None' : 'لا يوجد'))}</strong><span class="rao-kpi-sub">${esc(nextExam ? nextExam.title : '')}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Weekly Periods' : 'حصص الأسبوع'}</span><strong class="rao-kpi-value">${esc(timetable.length)}</strong><span class="rao-kpi-sub">${isEn ? 'Scheduled classes' : 'حصة مجدولة'}</span></div>
      `;
      const todayWrap = document.getElementById('student-today-classes');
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
                    <div style="font-size:0.78rem;color:var(--ink-muted);">${esc(s.teacher_name)}${s.room_name ? ' · ' + esc(s.room_name) : ''}</div>
                  </div>
                  <div style="text-align:end;" class="tabular-nums">
                    <span class="rao-badge">${isEn ? 'Period' : 'الحصة'} ${esc(s.period_number)}</span>
                    <div style="font-size:0.76rem;color:var(--ink-muted);margin-top:0.2rem;">${esc((s.start_time || '').slice(0, 5))}–${esc((s.end_time || '').slice(0, 5))}</div>
                  </div>
                </div>`;
              })
              .join('')}</div>`
          : `<div class="rao-empty">${isEn ? 'No classes scheduled for this day.' : 'لا توجد حصص مجدولة لهذا اليوم.'}</div>`;
      }

      // Upcoming exams summary on dashboard.
      document.getElementById('student-upcoming-exams').innerHTML = exams.length
        ? `<div style="display:grid;gap:0.75rem;">${exams
            .slice(0, 4)
            .map(
              (ex) => `<div class="rao-panel" style="padding:0.85rem 1rem;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                <div><strong>${esc(ex.title)}</strong><br><small style="color:var(--ink-muted);">${esc(ex.subject_name)} · ${esc(ex.exam_date)} (${esc(ex.duration_minutes)} ${isEn ? 'min' : 'دقيقة'})</small></div>
                ${
                  ex.can_take
                    ? `<button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-take-exam" data-exam="${ex.id}">${isEn ? 'Start Exam' : 'بدء الامتحان'}</button>`
                    : `<span class="rao-badge">${esc(ex.attempt_status || (isEn ? 'Scheduled' : 'مجدول'))}</span>`
                }
              </div>`
            )
            .join('')}</div>`
        : `<div class="rao-empty">${isEn ? 'No upcoming exams.' : 'لا توجد امتحانات مجدولة حالياً.'}</div>`;

      // Chart.
      const canvas = document.getElementById('student-grades-chart');
      if (canvas && window.Chart) {
        const subs = grades.by_subject || [];
        if (gradesChart) gradesChart.destroy();
        gradesChart = new window.Chart(canvas, {
          type: 'bar',
          data: {
            labels: subs.length ? subs.map((s) => s.subject_name) : [isEn ? 'No grades' : 'لا توجد درجات'],
            datasets: [
              {
                label: isEn ? 'Percentage %' : 'النسبة %',
                data: subs.length ? subs.map((s) => (s.max_score > 0 ? Math.round((s.score / s.max_score) * 100) : 0)) : [0],
                backgroundColor: subs.length
                  ? subs.map((_, idx) => (SUBJECT_PALETTE && SUBJECT_PALETTE[idx % SUBJECT_PALETTE.length]) || (isEn ? '#74256D' : '#0C7177'))
                  : [isEn ? '#74256D' : '#0C7177']
              }
            ]
          },
          options: { responsive: true, scales: { y: { beginAtZero: true, max: 100 } } }
        });
      }

      // Timetable tab.
      document.getElementById('student-timetable-wrap').innerHTML = renderTimetableGrid(timetable);

      // My Subjects tab.
      const subWrap = document.getElementById('student-subjects-grid');
      if (subWrap) {
        subWrap.innerHTML = subjectsList.length
          ? `<div class="rao-subject-cards-grid">${subjectsList
              .map((s, idx) => {
                const color = /^#[0-9A-Fa-f]{6}$/.test(String(s.color_hex || ''))
                  ? s.color_hex
                  : (SUBJECT_PALETTE && SUBJECT_PALETTE[idx % SUBJECT_PALETTE.length]) || '#0C7177';
                return `<div class="rao-subject-card" style="--slot-accent:${esc(color)};">
                  <div class="rao-subject-card-head">
                    <h3 class="rao-subject-card-title">${esc(s.name)}</h3>
                    <code>${esc(s.code)}</code>
                  </div>
                  <div style="font-size:0.84rem;color:var(--ink-secondary);">${isEn ? 'Teacher:' : 'المعلم:'} <strong>${esc(s.teacher_name || (isEn ? 'Pending' : 'لم يُسند بعد'))}</strong></div>
                  <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.2rem;">
                    <span class="rao-badge">${esc(s.weekly_periods || 3)} ${isEn ? 'periods/wk' : 'حصص/أسبوع'}</span>
                    ${s.avg_percent !== null && s.avg_percent !== undefined ? `<span class="rao-badge rao-badge-success">${isEn ? 'Avg:' : 'المتوسط:'} ${esc(s.avg_percent)}%</span>` : ''}
                    ${Number(s.exam_count) > 0 ? `<span class="rao-badge rao-badge-brand">${esc(s.exam_count)} ${isEn ? 'exam(s)' : 'امتحانات'}</span>` : ''}
                  </div>
                </div>`;
              })
              .join('')}</div>`
          : `<div class="rao-empty">${isEn ? 'No subjects configured for your grade yet.' : 'لا توجد مواد مضافة لصفك الدراسي بعد.'}</div>`;
      }

      // Full Exams table (paginated).
      renderPaginatedList(document.getElementById('student-exams-wrap'), exams, {
        perPage: 8,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No exams scheduled.' : 'لا توجد امتحانات مجدولة.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Exam' : 'الامتحان'}</th><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Date & Window' : 'التاريخ والوقت'}</th><th>${isEn ? 'Duration' : 'المدة'}</th><th>${isEn ? 'Status / Score' : 'الحالة / النتيجة'}</th><th></th></tr></thead><tbody>${pageItems
          .map(
            (ex) => `<tr>
              <td><strong>${esc(ex.title)}</strong></td>
              <td>${esc(ex.subject_name)}</td>
              <td>${esc(ex.exam_date)}</td>
              <td>${esc(ex.duration_minutes)} ${isEn ? 'min' : 'دقيقة'}</td>
              <td>${
                ex.attempt_status === 'graded'
                  ? `<span class="rao-badge rao-badge-success">${esc(ex.total_score)} / ${esc(ex.total_marks)}</span>`
                  : ex.attempt_status === 'submitted'
                  ? `<span class="rao-badge rao-badge-warning">${isEn ? 'Awaiting Essay Review' : 'بانتظار تصحيح المقالي'}</span>`
                  : `<span class="rao-badge">${isEn ? 'Scheduled' : 'مجدول'}</span>`
              }</td>
              <td>${ex.can_take ? `<button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-take-exam" data-exam="${ex.id}">${isEn ? 'Take Exam' : 'دخول الامتحان'}</button>` : ''}</td>
            </tr>`
          )
          .join('')}</tbody></table></div>`,
        onAfterRender: (el) => {
          el.querySelectorAll('.btn-take-exam').forEach((btn) => {
            btn.addEventListener('click', () => {
              document.querySelector('.rao-nav-tab[data-tab-target="exams"]')?.click();
              window.RowadExamRunner.launchExam(btn.dataset.exam, loadStudentData);
            });
          });
        }
      });

      document.querySelectorAll('[data-jump-tab]').forEach((btn) => {
        if (!btn.dataset.jumpBound) {
          btn.dataset.jumpBound = '1';
          btn.addEventListener('click', () => {
            document.querySelector(`.rao-nav-tab[data-tab-target="${btn.dataset.jumpTab}"]`)?.click();
          });
        }
      });

      // Grades tab (paginated).
      const grRecs = grades.records || [];
      renderPaginatedList(document.getElementById('student-grades-wrap'), grRecs, {
        perPage: 10,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No grades recorded yet.' : 'لا توجد درجات مرصودة بعد.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Assessment' : 'التقييم'}</th><th>${isEn ? 'Score' : 'الدرجة'}</th><th>${isEn ? 'Grade' : 'التقدير'}</th></tr></thead><tbody>${pageItems
          .map(
            (g) => `<tr><td><strong>${esc(g.subject_name)}</strong></td><td>${esc(g.assessment_title)}</td><td><strong>${esc(g.score)}</strong> / ${esc(g.max_score)}</td><td><span class="rao-badge rao-badge-brand">${esc(g.grade_letter)}</span></td></tr>`
          )
          .join('')}</tbody></table></div>`
      });

      // Attendance tab (paginated).
      const attRecs = attendance.records || [];
      renderPaginatedList(document.getElementById('student-attendance-wrap'), attRecs, {
        perPage: 10,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No attendance records yet.' : 'لا توجد سجلات حضور بعد.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Date' : 'التاريخ'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Notes' : 'ملاحظات'}</th></tr></thead><tbody>${pageItems
          .map((a) => `<tr><td>${esc(a.attendance_date)}</td><td>${attBadge(a.status)}</td><td>${esc(a.notes || '—')}</td></tr>`)
          .join('')}</tbody></table></div>`
      });
    } catch (err) {
      toast(err.message, true);
    }
  }

  document.addEventListener('DOMContentLoaded', loadStudentData);
})(window);
