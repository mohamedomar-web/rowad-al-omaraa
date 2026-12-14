/**
 * Interactive Online Exam Runner (Countdown Timer, Question Map & Submission).
 */
(function (window) {
  'use strict';
  const { request, esc, toast, isEn, renderStudentInfoCard } = window.RowadAPI;

  let timerHandle = null;
  let autosaveHandle = null;

  function formatClock(sec) {
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
  }

  async function launchExam(examId, onCompleted) {
    const schedulePanel = document.getElementById('student-exam-schedule-panel');
    const runnerWrap = document.getElementById('student-exam-runner-wrap');
    if (!runnerWrap) return;

    try {
      const payload = await request(`/exams/${examId}/start`, 'POST');
      const questions = payload.questions || [];
      if (!questions.length) {
        toast(isEn ? 'This exam has no questions yet.' : 'لا توجد أسئلة مضافة في هذا الامتحان بعد.', true);
        return;
      }

      const answers = {};
      (payload.saved_answers || []).forEach((a) => {
        if (a.answer_text !== null && a.answer_text !== undefined && String(a.answer_text).trim() !== '') {
          answers[a.question_id] = a.answer_text;
        }
      });

      const draftKey = `rowad_exam_draft_${examId}_${payload.attempt_id}`;
      try {
        const localRaw = window.localStorage.getItem(draftKey);
        if (localRaw) {
          const localObj = JSON.parse(localRaw);
          Object.keys(localObj || {}).forEach((qid) => {
            if (String(localObj[qid] ?? '').trim() !== '') {
              answers[qid] = localObj[qid];
            }
          });
        }
      } catch {}

      let draftDirty = false;
      function saveLocalDraft() {
        draftDirty = true;
        try {
          window.localStorage.setItem(draftKey, JSON.stringify(answers));
        } catch {}
      }

      async function flushServerDraft() {
        if (!draftDirty) return;
        try {
          const res = await request(`/exams/${examId}/draft`, 'POST', { answers });
          draftDirty = false;
          const badge = document.getElementById('runner-autosave-status');
          if (badge) {
            badge.textContent = isEn ? `Auto-saved ${res.saved_at}` : `حفظ تلقائي ${res.saved_at}`;
          }
        } catch {}
      }

      let currentIdx = 0;
      let remaining = Number(payload.remaining_seconds || 600);
      const visitedIndices = new Set([0]);

      if (schedulePanel) schedulePanel.style.display = 'none';
      runnerWrap.style.display = 'block';

      function isQuestionAnswered(q) {
        return String(answers[q.id] ?? '').trim().length > 0;
      }

      function getUnansweredIndices() {
        const missing = [];
        questions.forEach((item, idx) => {
          if (!isQuestionAnswered(item)) missing.push(idx);
        });
        return missing;
      }

      function syncCompletionUI() {
        const missing = getUnansweredIndices();
        const allAnswered = missing.length === 0;
        const answeredCount = questions.length - missing.length;

        const summaryEl = document.getElementById('runner-progress-summary');
        if (summaryEl) {
          summaryEl.textContent = isEn
            ? `Answered ${answeredCount} / ${questions.length}`
            : `تمت الإجابة على ${answeredCount} من ${questions.length}`;
        }

        const submitBtn = document.getElementById('btn-submit-exam');
        if (submitBtn) {
          submitBtn.style.display = allAnswered ? '' : 'none';
        }

        const gotoBtn = document.getElementById('btn-goto-unanswered');
        if (gotoBtn) {
          if (!allAnswered && currentIdx === questions.length - 1) {
            gotoBtn.style.display = '';
            gotoBtn.textContent = isEn
              ? `Go to Unanswered Q${missing[0] + 1}`
              : `الانتقال للسؤال غير المجاب (${missing[0] + 1})`;
          } else {
            gotoBtn.style.display = 'none';
          }
        }

        const alertEl = document.getElementById('runner-missing-alert');
        if (alertEl) {
          if (allAnswered) {
            alertEl.style.display = 'none';
            alertEl.innerHTML = '';
          } else {
            alertEl.style.display = 'flex';
            const prefix = isEn
              ? 'Notice: Please answer all questions before submitting. Unanswered:'
              : 'تنبيه: لا يمكن تسليم الامتحان قبل الإجابة على جميع الأسئلة. الأسئلة غير المجابة:';
            alertEl.innerHTML = `<span>${esc(prefix)}</span>${missing
              .map((idx) => `<button type="button" class="rao-missing-jump-btn" data-qidx="${idx}">${idx + 1}</button>`)
              .join('')}`;
            alertEl.querySelectorAll('.rao-missing-jump-btn').forEach((btn) => {
              btn.addEventListener('click', () => {
                currentIdx = Number(btn.dataset.qidx);
                visitedIndices.add(currentIdx);
                renderRunner();
              });
            });
          }
        }

        runnerWrap.querySelectorAll('.rao-q-pill').forEach((pill) => {
          const idx = Number(pill.dataset.qidx);
          const item = questions[idx];
          const answered = isQuestionAnswered(item);
          pill.classList.toggle('is-current', idx === currentIdx);
          pill.classList.toggle('is-answered', answered);
          pill.classList.toggle('is-unanswered', !answered && visitedIndices.has(idx) && idx !== currentIdx);
        });
      }

      function renderRunner() {
        const q = questions[currentIdx];
        visitedIndices.add(currentIdx);
        let inputHtml = '';
        if (q.question_type === 'mcq' || q.question_type === 'true_false') {
          inputHtml = (q.options || [])
            .map(
              (opt) => `<label class="rao-option-label">
                <input type="radio" name="q_${q.id}" value="${esc(opt)}" ${answers[q.id] === opt ? 'checked' : ''}>
                <span>${esc(opt)}</span>
              </label>`
            )
            .join('');
        } else {
          inputHtml = `<textarea id="runner-essay-input" class="rao-textarea" placeholder="${isEn ? 'Write your detailed answer here...' : 'اكتب إجابتك هنا...'}">${esc(answers[q.id] || '')}</textarea>`;
        }

        runnerWrap.innerHTML = `
          <div class="rao-panel" style="margin-bottom:1rem;">
            <div class="rao-panel-header">
              <div>
                <h2 class="rao-panel-title">${esc(payload.exam.title)}</h2>
                <small style="color:var(--ink-muted);">${esc(payload.exam.instructions || '')}</small>
                ${
                  payload.student_info
                    ? `<div class="rao-exam-student-strip">
                        <span><strong>${esc(payload.student_info.student_name)}</strong></span>
                        ${payload.student_info.student_code ? `<span>${esc(payload.student_info.student_code)}</span>` : ''}
                        ${payload.student_info.grade_level ? `<span>${esc(payload.student_info.grade_level)}</span>` : ''}
                        ${payload.student_info.class_name ? `<span>${esc(payload.student_info.class_name)}</span>` : ''}
                        ${payload.student_info.academic_year ? `<span>${esc(payload.student_info.academic_year)}</span>` : ''}
                      </div>`
                    : ''
                }
              </div>
              <button type="button" id="btn-exit-runner" class="rao-btn rao-btn-ghost rao-btn-sm">${isEn ? 'Back to List' : 'العودة للقائمة'}</button>
            </div>
          </div>

          <div class="rao-exam-runner">
            <div class="rao-question-card">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                <span class="rao-badge rao-badge-brand">${isEn ? 'Question' : 'السؤال'} ${currentIdx + 1} / ${questions.length}</span>
                <span class="rao-badge rao-badge-gold">${esc(q.marks)} ${isEn ? 'marks' : 'درجة'}</span>
              </div>
              <h3 style="font-size:1.2rem;margin-bottom:1rem;">${esc(q.question_text)}</h3>
              <div>${inputHtml}</div>

              <div id="runner-missing-alert" class="rao-unanswered-alert" role="alert" style="display:none;"></div>

              <div style="display:flex;justify-content:space-between;margin-top:1.5rem;gap:0.75rem;flex-wrap:wrap;">
                <button type="button" id="btn-prev-q" class="rao-btn rao-btn-ghost" ${currentIdx === 0 ? 'disabled' : ''}>${isEn ? 'Previous' : 'السابق'}</button>
                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;">
                  ${currentIdx < questions.length - 1 ? `<button type="button" id="btn-next-q" class="rao-btn rao-btn-secondary">${isEn ? 'Next Question' : 'السؤال التالي'}</button>` : ''}
                  <button type="button" id="btn-goto-unanswered" class="rao-btn rao-btn-secondary" style="display:none;"></button>
                  <button type="button" id="btn-submit-exam" class="rao-btn rao-btn-primary" style="display:none;">${isEn ? 'Submit Exam' : 'تسليم الامتحان نهائياً'}</button>
                </div>
              </div>
            </div>

            <aside class="rao-exam-timer-box">
              <span style="font-size:0.8rem;color:var(--ink-muted);">${isEn ? 'Time Remaining' : 'الوقت المتبقي'}</span>
              <strong id="runner-clock" class="rao-exam-clock ${remaining < 120 ? 'is-urgent' : ''}">${formatClock(remaining)}</strong>
              <div id="runner-progress-summary" class="rao-exam-progress"></div>
              <div id="runner-autosave-status" style="font-size:0.74rem;color:var(--status-success);margin-top:0.25rem;min-height:1em;"></div>
              <div class="rao-q-map">
                ${questions
                  .map(
                    (item, idx) => `<button type="button" class="rao-q-pill" data-qidx="${idx}">${idx + 1}</button>`
                  )
                  .join('')}
              </div>
            </aside>
          </div>
        `;

        runnerWrap.querySelectorAll(`input[name="q_${q.id}"]`).forEach((radio) => {
          radio.addEventListener('change', () => {
            answers[q.id] = radio.value;
            saveLocalDraft();
            syncCompletionUI();
          });
        });

        document.getElementById('runner-essay-input')?.addEventListener('input', (e) => {
          answers[q.id] = e.target.value;
          saveLocalDraft();
          syncCompletionUI();
        });

        document.getElementById('btn-prev-q')?.addEventListener('click', () => {
          if (currentIdx > 0) {
            currentIdx--;
            visitedIndices.add(currentIdx);
            renderRunner();
          }
        });
        document.getElementById('btn-next-q')?.addEventListener('click', () => {
          if (!isQuestionAnswered(q)) {
            toast(
              isEn ? `Question ${currentIdx + 1} is still unanswered.` : `تنبيه: لم تُجب على السؤال رقم ${currentIdx + 1} بعد.`,
              true
            );
          }
          if (currentIdx < questions.length - 1) {
            currentIdx++;
            visitedIndices.add(currentIdx);
            renderRunner();
          }
        });
        document.getElementById('btn-goto-unanswered')?.addEventListener('click', () => {
          const missing = getUnansweredIndices();
          if (missing.length) {
            const listStr = missing.map((i) => i + 1).join(isEn ? ', ' : '، ');
            toast(
              isEn ? `Unanswered questions remain: ${listStr}` : `تنبيه: تبقى أسئلة غير مجابة (رقم ${listStr})`,
              true
            );
            currentIdx = missing[0];
            visitedIndices.add(currentIdx);
            renderRunner();
          }
        });
        runnerWrap.querySelectorAll('.rao-q-pill').forEach((pill) => {
          pill.addEventListener('click', () => {
            currentIdx = Number(pill.dataset.qidx);
            visitedIndices.add(currentIdx);
            renderRunner();
          });
        });
        document.getElementById('btn-exit-runner')?.addEventListener('click', () => {
          flushServerDraft();
          clearInterval(timerHandle);
          clearInterval(autosaveHandle);
          runnerWrap.style.display = 'none';
          if (schedulePanel) schedulePanel.style.display = 'block';
        });
        document.getElementById('btn-submit-exam')?.addEventListener('click', () => submitNow(false));

        syncCompletionUI();
      }

      async function submitNow(forceByTimer = false) {
        if (!forceByTimer) {
          const missing = getUnansweredIndices();
          if (missing.length > 0) {
            const listStr = missing.map((i) => i + 1).join(isEn ? ', ' : '، ');
            toast(
              isEn
                ? `Please answer all questions first. Missing: ${listStr}`
                : `لا يمكن التسليم قبل الإجابة على جميع الأسئلة. الأسئلة غير المجابة: ${listStr}`,
              true
            );
            currentIdx = missing[0];
            visitedIndices.add(currentIdx);
            renderRunner();
            return;
          }
        } else {
          clearInterval(timerHandle);
        }

        const submitBtn = document.getElementById('btn-submit-exam');
        if (submitBtn) submitBtn.disabled = true;

        try {
          const result = await request(`/exams/${examId}/submit`, 'POST', { answers });
          clearInterval(timerHandle);
          clearInterval(autosaveHandle);
          try { window.localStorage.removeItem(draftKey); } catch {}
          runnerWrap.innerHTML = `
            <div class="rao-panel">
              <div class="rao-panel-body" style="text-align:center;padding:2.5rem;">
                <h2 style="color:var(--brand);margin-bottom:0.75rem;">${isEn ? 'Exam Submitted Successfully' : 'تم تسليم الامتحان بنجاح'}</h2>
                <p style="margin-inline:auto;margin-bottom:1.25rem;color:var(--ink-secondary);">
                  ${
                    result.needs_review
                      ? isEn
                        ? `Objective auto-score: ${result.auto_score} / ${result.total_marks}. Essay answers await teacher grading.`
                        : `الدرجة التلقائية للأسئلة الموضوعية: ${result.auto_score} من ${result.total_marks}. الأسئلة المقالية بانتظار تصحيح المعلم.`
                      : isEn
                      ? `Final Score: ${result.total_score} / ${result.total_marks}`
                      : `النتيجة النهائية: ${result.total_score} من ${result.total_marks}`
                  }
                </p>
                ${renderStudentInfoCard(result.student_info || payload.student_info, {
                  examTitle: result.exam_title || payload.exam.title,
                  subjectName: result.subject_name || payload.exam.subject_name,
                  submittedAt: result.submitted_at
                })}
                <button type="button" id="btn-finish-runner" class="rao-btn rao-btn-primary">${isEn ? 'Return to Exam Schedule' : 'العودة لجدول الامتحانات'}</button>
              </div>
            </div>
          `;
          document.getElementById('btn-finish-runner').addEventListener('click', () => {
            runnerWrap.style.display = 'none';
            if (schedulePanel) schedulePanel.style.display = 'block';
            if (onCompleted) onCompleted();
          });
        } catch (err) {
          if (submitBtn) submitBtn.disabled = false;
          toast(err.message, true);
        }
      }

      clearInterval(timerHandle);
      clearInterval(autosaveHandle);
      timerHandle = setInterval(() => {
        remaining--;
        const clk = document.getElementById('runner-clock');
        if (clk) {
          clk.textContent = formatClock(Math.max(0, remaining));
          if (remaining < 120) clk.classList.add('is-urgent');
        }
        if (remaining <= 0) {
          submitNow(true);
        }
      }, 1000);
      autosaveHandle = setInterval(flushServerDraft, 20000);

      renderRunner();
    } catch (err) {
      toast(err.message, true);
    }
  }

  window.RowadExamRunner = { launchExam };
})(window);
