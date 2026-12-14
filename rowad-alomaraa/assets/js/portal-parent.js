/**
 * Parent Portal Controller: Multi-Child Switcher, Grades, Attendance, Schedules & Live Bus Map.
 */
(function (window) {
  'use strict';
  const { request, esc, toast, renderTimetableGrid, attBadge, boardingBadge, isEn, DAY_NAMES, SUBJECT_PALETTE, setTabBadge, renderPaginatedList } = window.RowadAPI;

  let children = [];
  let selectedChildId = null;

  function invStatusBadge(status) {
    const map = {
      paid: ['rao-badge-success', isEn ? 'Paid' : 'مسددة بالكامل'],
      partial: ['rao-badge-warning', isEn ? 'Partial' : 'مدفوعة جزئياً'],
      unpaid: ['rao-badge-danger', isEn ? 'Unpaid' : 'غير مدفوعة'],
      overdue: ['rao-badge-danger', isEn ? 'Overdue' : 'متأخرة السداد'],
      void: ['rao-badge', isEn ? 'Void' : 'ملغاة']
    };
    const [cls, lbl] = map[status] || ['rao-badge', status || '—'];
    return `<span class="rao-badge ${cls}">${esc(lbl)}</span>`;
  }

  function payMethodLabel(m) {
    const map = {
      mada: isEn ? 'Mada / POS' : 'مدى / نقطة بيع',
      bank_transfer: isEn ? 'Bank Transfer' : 'تحويل بنكي',
      sadad: isEn ? 'SADAD' : 'سداد',
      cash: isEn ? 'Cash' : 'نقداً',
      cheque: isEn ? 'Cheque' : 'شيك',
      adjustment: isEn ? 'Adjustment' : 'تسوية مالية'
    };
    return map[m] || m;
  }

  function busPlanText(plan, busId) {
    const effective = plan || (busId ? 'round_trip' : 'none');
    const map = {
      none: isEn ? 'No Bus' : 'بدون نقل مدرسي',
      one_way_morning: isEn ? 'One-Way (Morning)' : 'حافلة: ذهاب فقط',
      one_way_afternoon: isEn ? 'One-Way (Afternoon)' : 'حافلة: عودة فقط',
      round_trip: isEn ? 'Round-Trip Bus' : 'حافلة: ذهاب وعودة'
    };
    return map[effective] || map.none;
  }

  async function loadChildData(studentId) {
    selectedChildId = studentId;
    try {
      const [timetable, exams, grades, attendance, busLive, feesData] = await Promise.all([
        request(`/timetable?student_id=${studentId}`),
        request(`/exams/schedule?student_id=${studentId}`),
        request(`/grades/student/${studentId}`),
        request(`/attendance/student/${studentId}`),
        request(`/buses/student/${studentId}/live`),
        request(`/fees/student/${studentId}`).catch(() => ({ summary: { total_billed: 0, total_paid: 0, balance_due: 0, fee_status: 'unbilled' }, invoices: [], payments: [] }))
      ]);

      const busText = busLive.assigned && busLive.bus ? `${busLive.bus.bus_number} (${busLive.boarding?.event_status || 'waiting'})` : isEn ? 'Not Assigned' : 'غير مسجل';
      const childObj = children.find((c) => String(c.student_user_id) === String(studentId)) || {};
      const feeSum = feesData.summary || { total_billed: 0, total_paid: 0, balance_due: 0, fee_status: 'unbilled' };
      const sar = isEn ? 'SAR' : 'ر.س';
      const fmtMoney = (v) => `${Number(v || 0).toLocaleString(isEn ? 'en-US' : 'ar-SA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${sar}`;
      const balDue = Number(feeSum.balance_due || 0);

      const childCardEl = document.getElementById('parent-child-card');
      if (childCardEl) {
        const trkLbl = childObj.track === 'international' ? (isEn ? 'International Track' : 'المسار الدولي') : (isEn ? 'National Track' : 'المسار الأهلي');
        childCardEl.innerHTML = `
          <div class="rao-parent-child-card">
            <div>
              <strong style="font-size:1.05rem;color:var(--ink-primary);">${esc(childObj.display_name || '—')}</strong>
              <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.25rem;font-size:0.82rem;color:var(--ink-secondary);">
                <span class="rao-badge rao-badge-brand">${esc(trkLbl)}</span>
                <span>${esc(childObj.class_name || '—')}</span>
                ${childObj.grade_level ? `<span>· ${esc(childObj.grade_level)}</span>` : ''}
                ${childObj.student_code ? `<span>· <code>${esc(childObj.student_code)}</code></span>` : ''}
                ${childObj.academic_year ? `<span class="tabular-nums">· ${esc(childObj.academic_year)}</span>` : ''}
              </div>
            </div>
            <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
              <span class="rao-badge rao-badge-info">${esc(busPlanText(childObj.bus_plan, childObj.bus_id))}</span>
              ${balDue > 0 ? `<button type="button" class="rao-btn rao-btn-secondary rao-btn-sm" data-jump-tab="fees">${isEn ? 'Fee Balance:' : 'متبقي رسوم:'} ${esc(fmtMoney(balDue))}</button>` : ''}
            </div>
          </div>
        `;
      }

      document.getElementById('parent-kpis').innerHTML = `
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Academic Average' : 'المعدل العام'}</span><strong class="rao-kpi-value">${esc(grades.overall_percent)}%</strong><span class="rao-kpi-sub">${esc(grades.overall_letter)}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Attendance Rate' : 'نسبة الحضور'}</span><strong class="rao-kpi-value">${esc(attendance.summary.rate)}%</strong><span class="rao-kpi-sub">${esc(attendance.summary.absent)} ${isEn ? 'absences' : 'أيام غياب'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Remaining Fees' : 'المتبقي من الرسوم'}</span><strong class="rao-kpi-value" style="color:${balDue > 0 ? 'var(--status-danger)' : 'var(--status-success)'};">${esc(fmtMoney(balDue))}</strong><span class="rao-kpi-sub">${balDue > 0 ? (isEn ? 'Due balance' : 'مستحق السداد') : (isEn ? 'Settled' : 'مسدد بالكامل')}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Bus Boarding Status' : 'حالة الحافلة'}</span><div style="margin-top:6px;">${busLive.assigned ? boardingBadge(busLive.boarding?.event_status || 'waiting') : `<span class="rao-badge">${esc(busText)}</span>`}</div><span class="rao-kpi-sub">${esc(busLive.bus?.bus_number || '')}</span></div>
      `;

      setTabBadge('fees', balDue > 0 ? '!' : 0, 'danger');

      // Today's colored classes for the selected child.
      const rawDow = new Date().getDay();
      const targetDow = rawDow >= 0 && rawDow <= 4 ? rawDow : 0;
      const pDayTitle = document.getElementById('parent-today-title');
      if (pDayTitle) {
        pDayTitle.textContent = rawDow >= 0 && rawDow <= 4
          ? `${isEn ? "Today's Classes" : 'حصص الابن اليوم'} (${DAY_NAMES[targetDow] || ''})`
          : `${isEn ? 'Upcoming Classes' : 'حصص يوم'} (${DAY_NAMES[0] || ''})`;
      }
      const todaySlots = (timetable || []).filter((s) => Number(s.day_of_week) === targetDow);
      const todayWrap = document.getElementById('parent-today-classes');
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

      document.querySelectorAll('[data-jump-tab]').forEach((btn) => {
        if (!btn.dataset.jumpBound) {
          btn.dataset.jumpBound = '1';
          btn.addEventListener('click', () => {
            document.querySelector(`.rao-nav-tab[data-tab-target="${btn.dataset.jumpTab}"]`)?.click();
          });
        }
      });

      document.getElementById('parent-overview-exams').innerHTML = exams.length
        ? exams
            .slice(0, 4)
            .map((e) => `<div style="display:flex;justify-content:space-between;padding:0.55rem 0;border-bottom:1px solid var(--border);"><span><strong>${esc(e.title)}</strong><br><small>${esc(e.subject_name)}</small></span><span class="rao-badge">${esc(e.exam_date)}</span></div>`)
            .join('')
        : `<div class="rao-empty">${isEn ? 'No upcoming exams.' : 'لا توجد امتحانات مجدولة.'}</div>`;

      document.getElementById('parent-overview-att').innerHTML = attendance.records.length
        ? attendance.records
            .slice(0, 5)
            .map((a) => `<div style="display:flex;justify-content:space-between;padding:0.55rem 0;border-bottom:1px solid var(--border);"><span>${esc(a.attendance_date)}</span>${attBadge(a.status)}</div>`)
            .join('')
        : `<div class="rao-empty">${isEn ? 'No attendance records.' : 'لا توجد سجلات حضور.'}</div>`;

      renderPaginatedList(document.getElementById('parent-grades-wrap'), grades.records || [], {
        perPage: 10,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No grades recorded yet.' : 'لا توجد درجات مرصودة.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Assessment' : 'التقييم'}</th><th>${isEn ? 'Score' : 'الدرجة'}</th><th>${isEn ? 'Grade' : 'التقدير'}</th></tr></thead><tbody>${pageItems
          .map((g) => `<tr><td><strong>${esc(g.subject_name)}</strong></td><td>${esc(g.assessment_title)}</td><td><strong>${esc(g.score)}</strong> / ${esc(g.max_score)}</td><td><span class="rao-badge rao-badge-brand">${esc(g.grade_letter)}</span></td></tr>`)
          .join('')}</tbody></table></div>`
      });

      renderPaginatedList(document.getElementById('parent-attendance-wrap'), attendance.records || [], {
        perPage: 10,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No attendance records.' : 'لا توجد سجلات.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Date' : 'التاريخ'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Notes' : 'ملاحظات'}</th></tr></thead><tbody>${pageItems
          .map((a) => `<tr><td>${esc(a.attendance_date)}</td><td>${attBadge(a.status)}</td><td>${esc(a.notes || '—')}</td></tr>`)
          .join('')}</tbody></table></div>`
      });

      document.getElementById('parent-timetable-wrap').innerHTML = renderTimetableGrid(timetable);
      renderPaginatedList(document.getElementById('parent-exams-wrap'), exams || [], {
        perPage: 8,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No exams scheduled.' : 'لا توجد امتحانات.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Exam' : 'الامتحان'}</th><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Date' : 'الموعد'}</th><th>${isEn ? 'Score / Status' : 'النتيجة / الحالة'}</th></tr></thead><tbody>${pageItems
          .map((e) => `<tr><td><strong>${esc(e.title)}</strong></td><td>${esc(e.subject_name)}</td><td>${esc(e.exam_date)}</td><td>${e.attempt_status === 'graded' ? `${esc(e.total_score)} / ${esc(e.total_marks)}` : esc(e.attempt_status || (isEn ? 'Scheduled' : 'مجدول'))}</td></tr>`)
          .join('')}</tbody></table></div>`
      });

      if (window.RowadBusMap) {
        window.RowadBusMap.startTracking(studentId);
      }

      const feesWrap = document.getElementById('parent-fees-wrap');
      if (feesWrap) {
        const invs = feesData.invoices || [];
        const pays = feesData.payments || [];
        feesWrap.innerHTML = '<div id="parent-fees-invoices-box"></div><div id="parent-fees-payments-box"></div>';

        renderPaginatedList(document.getElementById('parent-fees-invoices-box'), invs, {
          perPage: 8,
          emptyHtml: `<div class="rao-empty">${isEn ? 'No invoices issued for this student yet.' : 'لا توجد فواتير رسوم صادرة لهذا الطالب بعد.'}</div>`,
          renderItems: (pageItems) => `<h4 style="margin-top:0;">${isEn ? 'Issued Invoices' : 'الفواتير الصادرة'}</h4>
            <div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Invoice #' : 'رقم الفاتورة'}</th><th>${isEn ? 'Description' : 'البيان'}</th><th>${isEn ? 'Net Amount' : 'الصافي'}</th><th>${isEn ? 'Paid' : 'المدفوع'}</th><th>${isEn ? 'Remaining' : 'المتبقي'}</th><th>${isEn ? 'Due Date' : 'الاستحقاق'}</th><th>${isEn ? 'Status' : 'الحالة'}</th></tr></thead><tbody>${pageItems
              .map((inv) => {
                const rem = Math.max(0, Number(inv.net_amount) - Number(inv.paid_amount));
                return `<tr>
                  <td><code>${esc(inv.invoice_no)}</code></td>
                  <td><strong>${esc(inv.title)}</strong></td>
                  <td class="tabular-nums">${esc(fmtMoney(inv.net_amount))}</td>
                  <td class="tabular-nums" style="color:var(--status-success);">${esc(fmtMoney(inv.paid_amount))}</td>
                  <td class="tabular-nums"><strong>${esc(fmtMoney(rem))}</strong></td>
                  <td class="tabular-nums">${esc(inv.due_date)}</td>
                  <td>${invStatusBadge(inv.status)}</td>
                </tr>`;
              }).join('')}</tbody></table></div>`
        });

        if (pays.length) {
          renderPaginatedList(document.getElementById('parent-fees-payments-box'), pays, {
            perPage: 8,
            renderItems: (pageItems) => `<h4 style="margin:1.5rem 0 0.75rem;">${isEn ? 'Payment Receipts' : 'سجل المدفوعات وسندات القبض'}</h4>
              <div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Receipt #' : 'رقم السند'}</th><th>${isEn ? 'Invoice' : 'الفاتورة'}</th><th>${isEn ? 'Amount' : 'المبلغ'}</th><th>${isEn ? 'Method' : 'طريقة الدفع'}</th><th>${isEn ? 'Date' : 'التاريخ'}</th></tr></thead><tbody>${pageItems
                .map((p) => `<tr><td><code>${esc(p.receipt_no)}</code></td><td>${esc(p.invoice_title || p.invoice_no)}</td><td class="tabular-nums"><strong>${esc(fmtMoney(p.amount))}</strong></td><td>${esc(payMethodLabel(p.payment_method))}</td><td class="tabular-nums">${esc(p.paid_at)}</td></tr>`)
                .join('')}</tbody></table></div>`
          });
        }
      }
    } catch (err) {
      toast(err.message, true);
    }
  }

  function renderChildSwitcher() {
    const bar = document.getElementById('parent-child-bar');
    const pills = document.getElementById('parent-child-pills');
    if (!bar || !pills) return;

    try {
      children = JSON.parse(bar.getAttribute('data-children') || '[]');
    } catch {
      children = [];
    }

    if (!children.length) {
      pills.innerHTML = `<span class="rao-badge rao-badge-warning">${isEn ? 'No children linked to your account yet.' : 'لا يوجد أبناء مرتبطون بهذا الحساب بعد — يرجى مراجعة الإدارة.'}</span>`;
      return;
    }

    selectedChildId = children[0].student_user_id;
    pills.innerHTML = children
      .map(
        (c, i) => `<button type="button" class="rao-child-pill ${i === 0 ? 'is-active' : ''}" data-student="${c.student_user_id}">
          ${esc(c.display_name)} · <small>${esc(c.class_name || c.track)}</small>
        </button>`
      )
      .join('');

    pills.querySelectorAll('.rao-child-pill').forEach((btn) => {
      btn.addEventListener('click', () => {
        pills.querySelectorAll('.rao-child-pill').forEach((b) => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        loadChildData(btn.dataset.student);
      });
    });

    loadChildData(selectedChildId);
  }

  document.addEventListener('DOMContentLoaded', renderChildSwitcher);
})(window);
