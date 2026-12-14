/**
 * Student Affairs & Tuition Finance Portal Controller.
 * High-performance debounced directory, lazy 360° dossier, billing, payments & admissions.
 */
(function (window) {
  'use strict';
  const { request, esc, toast, confirmAction, exportCsv, openModal, closeModal, attBadge, isEn, setTabBadge, buildPageRange, renderPaginatedList } = window.RowadAPI;

  const SEARCH_DEBOUNCE_MS = 700;
  const MIN_SEARCH_LEN = 2;
  const SEARCH_CACHE_TTL_MS = 20000;

  let lookups = { classes: [], buses: [], parents: [], tariffs: [], parent_children_counts: {} };
  let dirState = { page: 1, q: '', track: '', class_id: 0, enrollment_status: '', fee_status: '' };
  let invState = { page: 1, q: '', status: '', category: '', class_id: 0 };
  let admState = { page: 1 };
  let activeDossier = null;
  let activeSubtab = 'profile';
  let lastDirItems = [];
  let lastInvItems = [];
  let dirAbort = null;
  let invAbort = null;
  const searchCache = new Map();
  const loadedTabs = { overview: false, directory: false, fees: false, tariffs: false, admissions: false };

  function setHint(hintId, text) {
    const el = document.getElementById(hintId);
    if (el) el.textContent = text || '';
  }

  function setSubmitting(form, busy) {
    const btn = form?.querySelector('[type="submit"]');
    if (!btn) return false;
    if (busy) {
      if (btn.disabled) return true;
      btn.disabled = true;
      btn.dataset.origText = btn.textContent;
      btn.textContent = isEn ? 'Processing...' : 'جاري التنفيذ...';
    } else {
      btn.disabled = false;
      if (btn.dataset.origText) btn.textContent = btn.dataset.origText;
    }
    return false;
  }

  function invalidateClientCaches(reloadActive = true) {
    searchCache.clear();
    if (!reloadActive) return;
    loadOverview();
    if (loadedTabs.directory) loadDirectory();
    if (loadedTabs.fees) loadInvoices();
    if (loadedTabs.admissions) loadAdmissions();
  }

  function money(val) {
    const n = Number(val || 0);
    return `${n.toLocaleString(isEn ? 'en-US' : 'ar-SA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${isEn ? 'SAR' : 'ر.س'}`;
  }

  function feeBadge(status) {
    const map = {
      paid: ['rao-badge-success', isEn ? 'Paid' : 'مسددة بالكامل'],
      partial: ['rao-badge-warning', isEn ? 'Partial' : 'مدفوعة جزئياً'],
      unpaid: ['rao-badge-danger', isEn ? 'Unpaid' : 'غير مدفوعة'],
      overdue: ['rao-badge-danger', isEn ? 'Overdue' : 'متأخرة السداد'],
      unbilled: ['rao-badge', isEn ? 'Unbilled' : 'بدون فواتير'],
      void: ['rao-badge', isEn ? 'Void' : 'ملغاة']
    };
    const [cls, label] = map[status] || ['rao-badge', status || '—'];
    return `<span class="rao-badge ${cls}">${esc(label)}</span>`;
  }

  function enrollBadge(status) {
    const map = {
      active: ['rao-badge-success', isEn ? 'Active' : 'منتظم'],
      suspended: ['rao-badge-warning', isEn ? 'Suspended' : 'موقوف'],
      transferred: ['rao-badge-info', isEn ? 'Transferred' : 'منقول'],
      withdrawn: ['rao-badge-danger', isEn ? 'Withdrawn' : 'منسحب'],
      graduated: ['rao-badge-brand', isEn ? 'Graduated' : 'متخرج']
    };
    const [cls, label] = map[status] || ['rao-badge', status || 'active'];
    return `<span class="rao-badge ${cls}">${esc(label)}</span>`;
  }

  function categoryLabel(cat) {
    const map = {
      tuition: isEn ? 'Tuition Fees' : 'رسوم دراسية',
      bus: isEn ? 'School Bus' : 'نقل مدرسي',
      books: isEn ? 'Books & Curricula' : 'كتب دراسية',
      uniform: isEn ? 'Uniform' : 'زي مدرسي',
      activity: isEn ? 'Activities' : 'أنشطة ورحلات',
      other: isEn ? 'Other' : 'أخرى'
    };
    return map[cat] || cat;
  }

  function methodLabel(m) {
    const map = {
      mada: isEn ? 'Mada / POS' : 'مدى / نقطة بيع',
      cash: isEn ? 'Cash' : 'نقداً',
      bank_transfer: isEn ? 'Bank Transfer' : 'تحويل بنكي',
      sadad: isEn ? 'SADAD' : 'سداد',
      cheque: isEn ? 'Cheque' : 'شيك',
      adjustment: isEn ? 'Financial Adjustment' : 'تسوية مالية'
    };
    return map[m] || m;
  }

  function busPlanLabel(plan) {
    const map = {
      none: isEn ? 'No School Bus' : 'بدون نقل مدرسي',
      one_way_morning: isEn ? 'One-Way (Morning)' : 'ذهاب فقط (صباحاً)',
      one_way_afternoon: isEn ? 'One-Way (Afternoon)' : 'عودة فقط (مساءً)',
      round_trip: isEn ? 'Round-Trip (Both Ways)' : 'ذهاب وعودة (كامل)'
    };
    return map[plan] || map.none;
  }

  function inferStageKey(cls) {
    const raw = String((cls && cls.stage_key) || '').toLowerCase();
    if (['kg', 'primary', 'intermediate', 'secondary'].includes(raw)) return raw;
    const text = `${(cls && cls.grade_level) || ''} ${(cls && cls.name) || ''}`.toLowerCase();
    if (/روضة|تمهيدي|kg|kinder/u.test(text)) return 'kg';
    if (/متوسط|intermediate|middle|grade\s*[789]/u.test(text)) return 'intermediate';
    if (/ثانوي|secondary|high|grade\s*1[012]/u.test(text)) return 'secondary';
    return 'primary';
  }

  function computeAutoFeePreview({ track, classId, busPlan, parentId, origParentId = 0, includeBooks = false, includeUniform = false }) {
    const cls = (lookups.classes || []).find((c) => Number(c.id) === Number(classId));
    const effectiveTrack = (cls && cls.track) || track || 'national';
    const stageKey = inferStageKey(cls);
    const tariff = (lookups.tariffs || []).find((t) => t.track === effectiveTrack && t.stage_key === stageKey);
    if (!tariff) return null;

    const tuitionGross = Number(tariff.tuition_fee || 0);
    const pid = Number(parentId || 0);
    const parentCount = Number((lookups.parent_children_counts && lookups.parent_children_counts[String(pid)]) || 0);
    const hasSibling = pid > 0 && (origParentId > 0 && pid === Number(origParentId) ? parentCount >= 2 : parentCount >= 1);
    const siblingPct = hasSibling ? Number(tariff.sibling_discount_pct || 0) : 0;
    const siblingDiscount = Math.round(tuitionGross * (siblingPct / 100) * 100) / 100;
    const tuitionNet = Math.max(0, tuitionGross - siblingDiscount);

    let busFee = 0;
    if (busPlan === 'one_way_morning' || busPlan === 'one_way_afternoon') {
      busFee = Number(tariff.bus_one_way_fee || 0);
    } else if (busPlan === 'round_trip') {
      busFee = Number(tariff.bus_round_trip_fee || 0);
    }

    const booksFee = includeBooks ? Number(tariff.books_fee || 0) : 0;
    const uniformFee = includeUniform ? Number(tariff.uniform_fee || 0) : 0;
    const total = Math.round((tuitionNet + busFee + booksFee + uniformFee) * 100) / 100;

    return {
      tariff,
      stageLabel: effectiveTrack === 'international' ? tariff.stage_label_en : tariff.stage_label_ar,
      tuitionGross,
      siblingPct,
      siblingDiscount,
      tuitionNet,
      busPlan,
      busFee,
      booksFee,
      uniformFee,
      total
    };
  }

  function renderFeePreviewHtml(preview, enabled = true) {
    if (!enabled) {
      return `<div class="rao-fee-preview-box"><div class="rao-fee-preview-row"><span>${isEn ? 'Automatic billing is disabled for this save. You can issue invoices manually later.' : 'تم إيقاف الإصدار التلقائي للفواتير؛ يمكنك إصدار الفواتير يدوياً لاحقاً.'}</span></div></div>`;
    }
    if (!preview) {
      return `<div class="rao-fee-preview-box"><div class="rao-fee-preview-row"><span>${isEn ? 'Select a class to calculate stage fees automatically.' : 'اختر الفصل الدراسي لحساب الرسوم تلقائياً حسب المرحلة.'}</span></div></div>`;
    }
    return `
      <div class="rao-fee-preview-box">
        <div class="rao-fee-preview-title">${isEn ? 'Automatic Fee Breakdown' : 'الحسبة التلقائية للرسوم المستحقة'} — ${esc(preview.stageLabel)}</div>
        <div class="rao-fee-preview-row"><span>${isEn ? 'Stage Tuition' : 'الرسوم الدراسية للمرحلة'}</span><strong class="tabular-nums">${esc(money(preview.tuitionGross))}</strong></div>
        ${preview.siblingDiscount > 0 ? `<div class="rao-fee-preview-row" style="color:var(--status-success);"><span>${isEn ? `Sibling Discount (${preview.siblingPct}%)` : `خصم الأخوة التلقائي (${preview.siblingPct}%)`}</span><strong class="tabular-nums">- ${esc(money(preview.siblingDiscount))}</strong></div>` : ''}
        <div class="rao-fee-preview-row"><span>${isEn ? 'School Bus' : 'الحافلة المدرسية'} (${esc(busPlanLabel(preview.busPlan))})</span><strong class="tabular-nums">${preview.busFee > 0 ? esc(money(preview.busFee)) : '0.00'}</strong></div>
        ${preview.booksFee > 0 ? `<div class="rao-fee-preview-row"><span>${isEn ? 'Books & Curricula' : 'الكتب الدراسية'}</span><strong class="tabular-nums">${esc(money(preview.booksFee))}</strong></div>` : ''}
        ${preview.uniformFee > 0 ? `<div class="rao-fee-preview-row"><span>${isEn ? 'School Uniform' : 'الزي المدرسي'}</span><strong class="tabular-nums">${esc(money(preview.uniformFee))}</strong></div>` : ''}
        <div class="rao-fee-preview-total"><span>${isEn ? 'Total Auto-Billed Amount' : 'إجمالي الفواتير التلقائية'}</span><span class="tabular-nums" style="color:var(--brand);">${esc(money(preview.total))}</span></div>
      </div>
    `;
  }

  function switchTab(tabId) {
    document.querySelector(`.rao-nav-tab[data-tab-target="${tabId}"]`)?.click();
  }

  async function loadLookups() {
    try {
      lookups = await request('/student-affairs/lookups');
      const clsOptions = `<option value="0">${isEn ? 'All Classes' : 'كل الفصول'}</option>` +
        lookups.classes.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
      const dirCls = document.getElementById('sa-filter-class');
      const invCls = document.getElementById('sa-inv-class');
      if (dirCls) dirCls.innerHTML = clsOptions;
      if (invCls) invCls.innerHTML = clsOptions;
    } catch (err) {
      toast(err.message, true);
    }
  }

  async function loadOverview() {
    const kpiWrap = document.getElementById('sa-kpis');
    if (!kpiWrap) return;
    try {
      const ov = await request('/student-affairs/overview');
      setTabBadge('admissions', ov.pending_admissions, 'warning');
      kpiWrap.innerHTML = `
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Total Students' : 'إجمالي الطلاب'}</span><strong class="rao-kpi-value">${esc(ov.total_students)}</strong><span class="rao-kpi-sub">${esc(ov.active_students)} ${isEn ? 'Active enrolled' : 'طالب منتظم'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Total Billed Fees' : 'إجمالي الرسوم المقررة'}</span><strong class="rao-kpi-value">${esc(money(ov.total_billed))}</strong><span class="rao-kpi-sub">${esc(ov.paid_students_count)} ${isEn ? 'Fully settled' : 'طالب مسدد بالكامل'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Total Collected' : 'إجمالي المحصّل'}</span><strong class="rao-kpi-value" style="color:var(--status-success);">${esc(money(ov.total_paid))}</strong><span class="rao-kpi-sub">${isEn ? 'Verified ledger receipts' : 'إيصالات معتمدة'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Remaining Balance' : 'المتبقي للتحصيل'}</span><strong class="rao-kpi-value" style="color:var(--status-danger);">${esc(money(ov.total_balance_due))}</strong><span class="rao-kpi-sub">${esc(ov.unpaid_students_count)} ${isEn ? 'Students with dues' : 'طالب عليه متبقي'}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Pending Admissions' : 'طلبات قبول معلقة'}</span><strong class="rao-kpi-value">${esc(ov.pending_admissions)}</strong><span class="rao-kpi-sub">${isEn ? 'Awaiting review' : 'بانتظار المراجعة'}</span></div>
      `;

      const debtorsWrap = document.getElementById('sa-debtors-wrap');
      debtorsWrap.innerHTML = ov.top_debtors.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Student' : 'الطالب'}</th><th>${isEn ? 'Remaining' : 'المتبقي'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th></th></tr></thead><tbody>${ov.top_debtors
            .map((d) => `<tr>
              <td><strong>${esc(d.student_name)}</strong><br><small>${esc(d.student_code)} · ${esc(d.class_name || '')}</small></td>
              <td class="tabular-nums"><strong style="color:var(--status-danger);">${esc(money(d.balance_due))}</strong></td>
              <td>${feeBadge(d.fee_status)}</td>
              <td><button type="button" class="rao-btn rao-btn-secondary rao-btn-sm btn-open-dossier" data-id="${d.user_id}">${isEn ? 'Manage' : 'إدارة الملف'}</button></td>
            </tr>`).join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'All student balances are settled.' : 'جميع حسابات الطلاب مسددة بالكامل.'}</div>`;

      const payWrap = document.getElementById('sa-recent-payments-wrap');
      payWrap.innerHTML = ov.recent_payments.length
        ? `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Receipt' : 'السند'}</th><th>${isEn ? 'Student' : 'الطالب'}</th><th>${isEn ? 'Amount' : 'المبلغ'}</th><th></th></tr></thead><tbody>${ov.recent_payments
            .map((p) => `<tr>
              <td><code>${esc(p.receipt_no)}</code><br><small>${esc((p.paid_at || '').slice(0, 16))}</small></td>
              <td><strong>${esc(p.student_name)}</strong><br><small>${esc(p.invoice_title || '')}</small></td>
              <td class="tabular-nums"><strong>${esc(money(p.amount))}</strong><br><small>${esc(methodLabel(p.payment_method))}</small></td>
              <td><button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-print-receipt" data-receipt='${esc(JSON.stringify(p))}'>${isEn ? 'Print' : 'طباعة'}</button></td>
            </tr>`).join('')}</tbody></table></div>`
        : `<div class="rao-empty">${isEn ? 'No payments recorded yet.' : 'لا توجد دفعات مسجلة بعد.'}</div>`;

      bindSharedActionButtons();
    } catch (err) {
      toast(err.message, true);
    }
  }

  function renderPagination(currentPage, totalPages, totalItems, perPage = 20) {
    const total = Number(totalItems || 0);
    const pagesTotal = Math.max(1, Number(totalPages || 1));
    const page = Math.max(1, Math.min(Number(currentPage || 1), pagesTotal));
    if (!total || pagesTotal <= 1) {
      if (!total) return '';
      return `<div class="rao-pagination"><span class="rao-pg-info">${esc(isEn ? `Total: ${total}` : `إجمالي السجلات: ${total}`)}</span></div>`;
    }
    const from = (page - 1) * perPage + 1;
    const to = Math.min(total, page * perPage);
    const infoTxt = isEn ? `Showing ${from}–${to} of ${total}` : `عرض ${from}–${to} من ${total}`;
    const prevLbl = isEn ? '‹ Prev' : '‹ السابق';
    const nextLbl = isEn ? 'Next ›' : 'التالي ›';
    const nums = buildPageRange(page, pagesTotal)
      .map((tok) => {
        if (tok === '...') return '<span class="rao-pg-ellipsis" aria-hidden="true">…</span>';
        const active = tok === page;
        return `<button type="button" class="rao-pg-btn${active ? ' is-active' : ''}" data-pg="${tok}"${active ? ' aria-current="page"' : ''}>${tok}</button>`;
      })
      .join('');
    return `
      <nav class="rao-pagination" aria-label="${esc(isEn ? 'Table Pagination' : 'ترقيم صفحات الجدول')}">
        <span class="rao-pg-info">${esc(infoTxt)}</span>
        <div class="rao-pg-controls">
          <button type="button" class="rao-pg-btn rao-pg-nav rao-pg-prev" data-pg="${page - 1}" ${page <= 1 ? 'disabled' : ''}>${esc(prevLbl)}</button>
          ${nums}
          <button type="button" class="rao-pg-btn rao-pg-nav rao-pg-next" data-pg="${page + 1}" ${page >= pagesTotal ? 'disabled' : ''}>${esc(nextLbl)}</button>
        </div>
      </nav>
    `;
  }

  async function loadDirectory() {
    const wrap = document.getElementById('sa-students-table-wrap');
    if (!wrap) return;
    loadedTabs.directory = true;
    if (dirAbort) dirAbort.abort();
    dirAbort = new AbortController();
    const signal = dirAbort.signal;

    try {
      const qs = new URLSearchParams({
        page: dirState.page,
        per_page: 20,
        q: dirState.q,
        track: dirState.track,
        class_id: dirState.class_id,
        enrollment_status: dirState.enrollment_status,
        fee_status: dirState.fee_status
      });
      const cacheKey = 'dir:' + qs.toString();
      const cached = searchCache.get(cacheKey);
      let res;
      if (cached && Date.now() - cached.ts < SEARCH_CACHE_TTL_MS) {
        res = cached.data;
      } else {
        setHint('sa-search-hint', isEn ? 'Searching...' : 'جاري البحث...');
        res = await request(`/student-affairs/students?${qs.toString()}`, 'GET', null, { signal });
        searchCache.set(cacheKey, { ts: Date.now(), data: res });
      }
      setHint('sa-search-hint', '');
      const items = res.items || [];
      lastDirItems = items;

      if (!items.length) {
        wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No matching students found.' : 'لم يتم العثور على طلاب مطابقين للبحث.'}</div>`;
        return;
      }

      wrap.innerHTML = `
        <div class="rao-table-wrap"><table class="rao-table"><thead><tr>
          <th>${isEn ? 'Student' : 'الطالب'}</th>
          <th>${isEn ? 'Class & Grade' : 'الصف والمرحلة'}</th>
          <th>${isEn ? 'Enrollment' : 'القيد'}</th>
          <th>${isEn ? 'Billed' : 'المقرر'}</th>
          <th>${isEn ? 'Paid' : 'المدفوع'}</th>
          <th>${isEn ? 'Remaining' : 'المتبقي'}</th>
          <th>${isEn ? 'Fee Status' : 'حالة الرسوم'}</th>
          <th></th>
        </tr></thead><tbody>${items.map((s) => `
          <tr>
            <td>
              <strong>${esc(s.display_name)}</strong><br>
              <small class="tabular-nums">${esc(s.student_code)}${s.national_id ? ' · ' + esc(s.national_id) : ''}</small><br>
              <small style="color:var(--ink-muted);">${esc(s.parent_name || s.phone || s.user_email || '')}</small>
            </td>
            <td><strong>${esc(s.class_name || '—')}</strong><br><small>${esc(s.grade_level || '')} · ${esc(s.track === 'international' ? 'International' : 'أهلي')}</small>${s.bus_plan && s.bus_plan !== 'none' ? `<br><span class="rao-badge rao-badge-info" style="margin-top:0.2rem;">${esc(busPlanLabel(s.bus_plan))}</span>` : ''}</td>
            <td>${enrollBadge(s.enrollment_status)}</td>
            <td class="tabular-nums">${esc(money(s.total_billed))}</td>
            <td class="tabular-nums" style="color:var(--status-success);">${esc(money(s.total_paid))}</td>
            <td class="tabular-nums"><strong style="color:${Number(s.balance_due) > 0 ? 'var(--status-danger)' : 'var(--ink-primary)'};">${esc(money(s.balance_due))}</strong></td>
            <td>${feeBadge(s.fee_status)}</td>
            <td><button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-open-dossier" data-id="${s.user_id}">${isEn ? 'Full Dossier' : 'الملف الشامل'}</button></td>
          </tr>
        `).join('')}</tbody></table></div>
        ${renderPagination(res.page, res.total_pages, res.total, 20)}
      `;

      wrap.querySelectorAll('.rao-pg-btn[data-pg]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          const nextP = Number(btn.getAttribute('data-pg'));
          if (nextP >= 1 && nextP <= res.total_pages && nextP !== dirState.page) {
            dirState.page = nextP;
            loadDirectory();
          }
        });
      });
      bindSharedActionButtons();
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      setHint('sa-search-hint', '');
      toast(err.message, true);
    }
  }

  async function openDossier(studentId, initialSubtab = null) {
    try {
      switchTab('directory');
      const listWrap = document.getElementById('sa-directory-list-wrap');
      const dosWrap = document.getElementById('sa-dossier-view');
      if (!dosWrap) return;

      activeDossier = await request(`/student-affairs/students/${studentId}`);
      if (initialSubtab) activeSubtab = initialSubtab;

      if (listWrap) listWrap.style.display = 'none';
      dosWrap.style.display = 'block';
      renderDossier();
    } catch (err) {
      toast(err.message, true);
    }
  }

  function closeDossier() {
    const listWrap = document.getElementById('sa-directory-list-wrap');
    const dosWrap = document.getElementById('sa-dossier-view');
    if (dosWrap) dosWrap.style.display = 'none';
    if (listWrap) listWrap.style.display = 'block';
    activeDossier = null;
    if (!loadedTabs.directory) loadDirectory();
  }

  function renderDossier() {
    const dosWrap = document.getElementById('sa-dossier-view');
    if (!dosWrap || !activeDossier) return;
    const { profile, parent, invoices, payments, grades_summary, grades, attendance_summary, attendance, exam_attempts, notes } = activeDossier;

    const subtabs = [
      { id: 'profile', label: isEn ? 'Personal & Academic' : 'البيانات الشخصية والأكاديمية' },
      { id: 'finance', label: isEn ? 'Fees & Payments' : 'الرسوم والمدفوعات' },
      { id: 'academics', label: isEn ? 'Grades & Exams' : 'الدرجات والامتحانات' },
      { id: 'attendance', label: isEn ? 'Attendance' : 'الحضور والغياب' },
      { id: 'notes', label: isEn ? 'Behavior & Medical Notes' : 'السجل السلوكي والصحي' }
    ];

    let bodyHtml = '';
    if (activeSubtab === 'profile') {
      const infoItems = [
        [isEn ? 'Full Name' : 'الاسم الكامل', profile.display_name],
        [isEn ? 'Login Username' : 'اسم المستخدم للدخول', profile.user_login || '—'],
        [isEn ? 'Student Code' : 'الرقم الأكاديمي', profile.student_code],
        [isEn ? 'National ID / Iqama' : 'رقم الهوية / الإقامة', profile.national_id || '—'],
        [isEn ? 'Date of Birth' : 'تاريخ الميلاد', profile.date_of_birth || '—'],
        [isEn ? 'Gender' : 'الجنس', profile.gender === 'female' ? (isEn ? 'Female' : 'أنثى') : (isEn ? 'Male' : 'ذكر')],
        [isEn ? 'Nationality' : 'الجنسية', profile.nationality || '—'],
        [isEn ? 'Phone' : 'جوال التواصل', profile.phone || '—'],
        [isEn ? 'Emergency Phone' : 'جوال الطوارئ', profile.emergency_phone || '—'],
        [isEn ? 'Email' : 'البريد الإلكتروني', profile.user_email || '—'],
        [isEn ? 'Home Address' : 'العنوان الوطني', profile.address || '—'],
        [isEn ? 'Track & Class' : 'المسار والصف الدراسي', `${profile.track === 'international' ? 'International' : 'أهلي'} — ${profile.class_name || '—'}`],
        [isEn ? 'Grade Level / Year' : 'المرحلة والعام الدراسي', `${profile.grade_level || '—'} (${profile.academic_year || '—'})`],
        [isEn ? 'Blood Type / Medical' : 'فصيلة الدم / ملاحظات صحية', `${profile.blood_type || '—'} · ${profile.medical_notes || (isEn ? 'None' : 'لا يوجد')}`],
        [isEn ? 'Bus Route & Plan' : 'خطة الحافلة ونقطة التوقف', `${busPlanLabel(profile.bus_plan || (profile.bus_id ? 'round_trip' : 'none'))}${profile.bus_number ? ` · ${profile.bus_number} (${profile.bus_stop_name || '—'})` : ''}`],
        [isEn ? 'Parent / Guardian' : 'ولي الأمر', parent ? `${parent.parent_name} (${parent.parent_email})` : (isEn ? 'Not Linked' : 'غير مرتبط')]
      ];
      bodyHtml = `<div class="rao-student-info-grid">${infoItems
        .map(([lbl, val]) => `<div class="rao-student-info-item"><span class="rao-student-info-label">${esc(lbl)}</span><strong class="rao-student-info-value">${esc(val)}</strong></div>`)
        .join('')}</div>`;
    } else if (activeSubtab === 'finance') {
      bodyHtml = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;flex-wrap:wrap;gap:0.5rem;">
          <h3 style="margin:0;">${isEn ? 'Student Invoices' : 'الفواتير والمستحقات المالية'}</h3>
          <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="btn-dos-auto-bill" class="rao-btn rao-btn-secondary rao-btn-sm">${isEn ? '⚡ Auto-Calculate & Sync Fees' : '⚡ احتساب وإصدار الرسوم التلقائية'}</button>
            <button type="button" id="btn-dos-add-inv" class="rao-btn rao-btn-primary rao-btn-sm">${isEn ? '+ Issue Invoice' : '+ إصدار فاتورة لهذا الطالب'}</button>
          </div>
        </div>
        <div id="dos-invoices-box"></div>
        <h3 style="margin:1.5rem 0 0.75rem;">${isEn ? 'Payment Receipts Ledger' : 'سجل المدفوعات وسندات القبض'}</h3>
        <div id="dos-payments-box"></div>
      `;
    } else if (activeSubtab === 'academics') {
      bodyHtml = `
        <div class="rao-money-strip" style="margin-bottom:1rem;">
          <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Overall Average' : 'المعدل التراكمي'}</span><strong class="rao-student-info-value">${esc(grades_summary.overall_percent)}%</strong></div>
          <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Grade Records' : 'التقييمات المرصودة'}</span><strong class="rao-student-info-value">${esc(grades_summary.count)}</strong></div>
          <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Exams Taken' : 'الامتحانات الإلكترونية'}</span><strong class="rao-student-info-value">${esc(exam_attempts.length)}</strong></div>
        </div>
        <h4>${isEn ? 'Transcript Grades' : 'كشف الدرجات'}</h4>
        <div id="dos-grades-box"></div>
        <h4 style="margin-top:1.25rem;">${isEn ? 'Online Exam Attempts' : 'سجل محاولات الامتحانات'}</h4>
        <div id="dos-attempts-box"></div>
      `;
    } else if (activeSubtab === 'attendance') {
      bodyHtml = `
        <div class="rao-money-strip" style="margin-bottom:1rem;">
          <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Attendance Rate' : 'نسبة الحضور'}</span><strong class="rao-student-info-value">${esc(attendance_summary.rate)}%</strong></div>
          <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Present' : 'حاضر'}</span><strong class="rao-student-info-value" style="color:var(--status-success);">${esc(attendance_summary.present)}</strong></div>
          <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Absent' : 'غائب'}</span><strong class="rao-student-info-value" style="color:var(--status-danger);">${esc(attendance_summary.absent)}</strong></div>
          <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Late / Excused' : 'متأخر / بعذر'}</span><strong class="rao-student-info-value">${esc(Number(attendance_summary.late) + Number(attendance_summary.excused))}</strong></div>
        </div>
        <div id="dos-attendance-box"></div>
      `;
    } else if (activeSubtab === 'notes') {
      bodyHtml = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.85rem;">
          <h3 style="margin:0;">${isEn ? 'Behavioral, Commendation & Medical Log' : 'السجل السلوكي والصحي والإداري'}</h3>
          <button type="button" id="btn-dos-add-note" class="rao-btn rao-btn-primary rao-btn-sm">${isEn ? '+ Add Note' : '+ إضافة ملاحظة / تكريم'}</button>
        </div>
        <div id="dos-notes-box"></div>
      `;
    }

    dosWrap.innerHTML = `
      <div class="rao-breadcrumb">
        <button type="button" id="btn-sa-crumb-dir">${isEn ? 'Student Directory' : 'دليل الطلاب'}</button>
        <span>/</span>
        <span>${esc(profile.display_name)}</span>
      </div>
      <div class="rao-panel">
        <div class="rao-panel-header">
          <div style="display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
            <button type="button" id="btn-sa-back-directory" class="rao-btn rao-btn-ghost rao-btn-sm">← ${isEn ? 'Back to Directory' : 'العودة للدليل'}</button>
            <div>
              <h2 class="rao-panel-title">${esc(profile.display_name)} <small class="tabular-nums">(${esc(profile.student_code)})</small></h2>
              <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.25rem;">
                ${enrollBadge(profile.enrollment_status)}
                ${feeBadge(profile.fee_status)}
                <span class="rao-badge">${esc(profile.class_name || '—')}</span>
              </div>
            </div>
          </div>
          <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="btn-dos-edit-profile" class="rao-btn rao-btn-secondary rao-btn-sm">${isEn ? 'Edit Student' : 'تعديل البيانات'}</button>
            <button type="button" id="btn-dos-credentials" class="rao-btn rao-btn-secondary rao-btn-sm">${isEn ? 'Login & Password' : 'حساب الدخول وكلمة المرور'}</button>
            <button type="button" id="btn-dos-print-cert" class="rao-btn rao-btn-ghost rao-btn-sm">${isEn ? 'Enrollment Cert' : 'إفادة قيد'}</button>
            <button type="button" id="btn-dos-print-statement" class="rao-btn rao-btn-ghost rao-btn-sm">${isEn ? 'Fee Statement' : 'كشف رسوم'}</button>
          </div>
        </div>

        <div class="rao-panel-body">
          <div class="rao-money-strip" style="margin-bottom:1.15rem;">
            <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Total Billed' : 'إجمالي الرسوم المقررة'}</span><strong class="rao-student-info-value tabular-nums">${esc(money(profile.total_billed))}</strong></div>
            <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Total Paid' : 'إجمالي المدفوع'}</span><strong class="rao-student-info-value tabular-nums" style="color:var(--status-success);">${esc(money(profile.total_paid))}</strong></div>
            <div class="rao-student-info-item"><span class="rao-student-info-label">${isEn ? 'Remaining Due' : 'المبلغ المتبقي'}</span><strong class="rao-student-info-value tabular-nums" style="color:${Number(profile.balance_due) > 0 ? 'var(--status-danger)' : 'var(--status-success)'};">${esc(money(profile.balance_due))}</strong></div>
          </div>

          <div class="rao-subtabs">
            ${subtabs.map((t) => `<button type="button" class="rao-subtab ${t.id === activeSubtab ? 'is-active' : ''}" data-subtab="${t.id}">${esc(t.label)}</button>`).join('')}
          </div>

          <div style="margin-top:1.1rem;">${bodyHtml}</div>
        </div>
      </div>
    `;

    document.getElementById('btn-sa-back-directory')?.addEventListener('click', closeDossier);
    document.getElementById('btn-sa-crumb-dir')?.addEventListener('click', closeDossier);
    dosWrap.querySelectorAll('.rao-subtab').forEach((btn) => {
      btn.addEventListener('click', () => {
        activeSubtab = btn.dataset.subtab;
        renderDossier();
      });
    });

    document.getElementById('btn-dos-edit-profile')?.addEventListener('click', () => openEditStudentModal(profile, parent));
    document.getElementById('btn-dos-credentials')?.addEventListener('click', () => openStudentCredentialsModal(profile));
    document.getElementById('btn-dos-auto-bill')?.addEventListener('click', async () => {
      try {
        const res = await request(`/student-affairs/students/${profile.user_id}/auto-bill`, 'POST', { update_unpaid: true });
        toast(
          isEn
            ? `Synced: ${res.created_count} created, ${res.updated_count} updated`
            : `تمت المزامنة: ${res.created_count} فاتورة جديدة، ${res.updated_count} محدثة`
        );
        if (res.notices && res.notices.length) toast(res.notices[0], true);
        invalidateClientCaches(true);
        openDossier(profile.user_id, 'finance');
      } catch (err) {
        toast(err.message, true);
      }
    });
    document.getElementById('btn-dos-add-inv')?.addEventListener('click', () => openInvoiceModal({ studentId: profile.user_id, scope: 'student' }));
    document.getElementById('btn-dos-add-note')?.addEventListener('click', () => openNoteModal(profile.user_id));
    document.getElementById('btn-dos-print-cert')?.addEventListener('click', () => printEnrollmentCertificate(profile));
    document.getElementById('btn-dos-print-statement')?.addEventListener('click', () => printFeeStatement(activeDossier));

    if (activeSubtab === 'finance') {
      renderPaginatedList(document.getElementById('dos-invoices-box'), invoices, {
        perPage: 8,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No invoices issued yet.' : 'لا توجد فواتير صادرة لهذا الطالب بعد.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Invoice #' : 'رقم الفاتورة'}</th><th>${isEn ? 'Item' : 'البيان'}</th><th>${isEn ? 'Net' : 'الصافي'}</th><th>${isEn ? 'Paid' : 'المدفوع'}</th><th>${isEn ? 'Remaining' : 'المتبقي'}</th><th>${isEn ? 'Due' : 'الاستحقاق'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th></th></tr></thead><tbody>${pageItems
          .map((inv) => {
            const rem = Math.max(0, Number(inv.net_amount) - Number(inv.paid_amount));
            return `<tr>
              <td><code>${esc(inv.invoice_no)}</code></td>
              <td><strong>${esc(inv.title)}</strong><br><small>${esc(categoryLabel(inv.category))} · ${esc(inv.term_name)}</small></td>
              <td class="tabular-nums">${esc(money(inv.net_amount))}${Number(inv.discount_amount) > 0 ? `<br><small>${isEn ? 'Disc:' : 'خصم:'} ${esc(money(inv.discount_amount))}</small>` : ''}</td>
              <td class="tabular-nums" style="color:var(--status-success);">${esc(money(inv.paid_amount))}</td>
              <td class="tabular-nums"><strong style="color:${rem > 0 ? 'var(--status-danger)' : 'var(--ink-primary)'};">${esc(money(rem))}</strong></td>
              <td class="tabular-nums">${esc(inv.due_date)}</td>
              <td>${feeBadge(inv.status)}</td>
              <td><div class="rao-td-actions">
                ${inv.status !== 'void' && rem > 0 ? `<button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-pay-inv" data-inv-id="${inv.id}" data-rem="${rem}" data-title="${esc(inv.title)}">${isEn ? 'Record Payment' : 'تسجيل دفعة'}</button>` : ''}
                ${inv.status !== 'void' && Number(inv.paid_amount) === 0 ? `<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-void-inv" data-inv-id="${inv.id}">${isEn ? 'Void' : 'إلغاء'}</button>` : ''}
              </div></td>
            </tr>`;
          }).join('')}</tbody></table></div>`,
        onAfterRender: (el) => {
          el.querySelectorAll('.btn-pay-inv').forEach((btn) => {
            btn.addEventListener('click', () => openPaymentModal(btn.dataset.invId, btn.dataset.rem, btn.dataset.title, profile.user_id));
          });
          el.querySelectorAll('.btn-void-inv').forEach((btn) => {
            btn.addEventListener('click', async () => {
              if (!confirmAction(isEn ? 'Void this unpaid invoice?' : 'هل أنت متأكد من إلغاء هذه الفاتورة؟')) return;
              try {
                await request(`/student-affairs/invoices/${btn.dataset.invId}/void`, 'POST');
                toast(isEn ? 'Invoice voided' : 'تم إلغاء الفاتورة');
                invalidateClientCaches(true);
                openDossier(profile.user_id, 'finance');
              } catch (err) {
                toast(err.message, true);
              }
            });
          });
        }
      });

      renderPaginatedList(document.getElementById('dos-payments-box'), payments, {
        perPage: 8,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No payment receipts recorded.' : 'لا توجد سندات قبض مسجلة.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Receipt #' : 'رقم السند'}</th><th>${isEn ? 'Invoice' : 'الفاتورة'}</th><th>${isEn ? 'Method' : 'الطريقة'}</th><th>${isEn ? 'Amount' : 'المبلغ'}</th><th>${isEn ? 'Date' : 'التاريخ'}</th><th></th></tr></thead><tbody>${pageItems
          .map((p) => {
            const receiptData = Object.assign({}, p, { student_name: profile.display_name, student_code: profile.student_code });
            return `<tr>
              <td><code>${esc(p.receipt_no)}</code></td>
              <td>${esc(p.invoice_title || p.invoice_no || '—')}</td>
              <td>${esc(methodLabel(p.payment_method))}${p.reference_no ? `<br><small>${esc(p.reference_no)}</small>` : ''}</td>
              <td class="tabular-nums"><strong>${esc(money(p.amount))}</strong></td>
              <td class="tabular-nums"><small>${esc(p.paid_at)}</small></td>
              <td><button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-print-receipt" data-receipt='${esc(JSON.stringify(receiptData))}'>${isEn ? 'Print Receipt' : 'طباعة سند'}</button></td>
            </tr>`;
          }).join('')}</tbody></table></div>`,
        onAfterRender: () => bindSharedActionButtons()
      });
    } else if (activeSubtab === 'academics') {
      renderPaginatedList(document.getElementById('dos-grades-box'), grades, {
        perPage: 10,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No grades recorded.' : 'لا توجد درجات مرصودة.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Assessment' : 'التقييم'}</th><th>${isEn ? 'Score' : 'الدرجة'}</th><th>${isEn ? 'Letter' : 'التقدير'}</th></tr></thead><tbody>${pageItems
          .map((g) => `<tr><td><strong>${esc(g.subject_name)}</strong></td><td>${esc(g.assessment_title)}</td><td class="tabular-nums">${esc(g.score)} / ${esc(g.max_score)}</td><td><span class="rao-badge rao-badge-brand">${esc(g.grade_letter)}</span></td></tr>`).join('')}</tbody></table></div>`
      });

      renderPaginatedList(document.getElementById('dos-attempts-box'), exam_attempts, {
        perPage: 10,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No exam attempts.' : 'لم يقدم الطالب امتحانات إلكترونية بعد.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Exam' : 'الامتحان'}</th><th>${isEn ? 'Subject' : 'المادة'}</th><th>${isEn ? 'Score' : 'الدرجة'}</th><th>${isEn ? 'Status' : 'الحالة'}</th></tr></thead><tbody>${pageItems
          .map((ea) => `<tr><td><strong>${esc(ea.exam_title)}</strong></td><td>${esc(ea.subject_name || '')}</td><td class="tabular-nums">${esc(ea.total_score)} / ${esc(ea.total_marks)}</td><td><span class="rao-badge">${esc(ea.status)}</span></td></tr>`).join('')}</tbody></table></div>`
      });
    } else if (activeSubtab === 'attendance') {
      renderPaginatedList(document.getElementById('dos-attendance-box'), attendance, {
        perPage: 10,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No attendance records.' : 'لا توجد سجلات حضور مسجلة.'}</div>`,
        renderItems: (pageItems) => `<div class="rao-table-wrap"><table class="rao-table"><thead><tr><th>${isEn ? 'Date' : 'التاريخ'}</th><th>${isEn ? 'Status' : 'الحالة'}</th><th>${isEn ? 'Notes' : 'ملاحظات'}</th></tr></thead><tbody>${pageItems
          .map((a) => `<tr><td class="tabular-nums">${esc(a.attendance_date)}</td><td>${attBadge(a.status)}</td><td>${esc(a.notes || '—')}</td></tr>`).join('')}</tbody></table></div>`
      });
    } else if (activeSubtab === 'notes') {
      const typeNames = {
        commendation: isEn ? 'Commendation' : 'شهادة شكر / تكريم',
        behavior: isEn ? 'Behavior' : 'ملاحظة سلوكية',
        medical: isEn ? 'Medical' : 'تقرير صحي',
        warning: isEn ? 'Warning' : 'تنبيه / إنذار',
        administrative: isEn ? 'Administrative' : 'إدارية'
      };
      renderPaginatedList(document.getElementById('dos-notes-box'), notes, {
        perPage: 8,
        emptyHtml: `<div class="rao-empty">${isEn ? 'No behavioral or administrative notes.' : 'لا توجد ملاحظات مسجلة في ملف الطالب.'}</div>`,
        renderItems: (pageItems) => `<div style="display:grid;gap:0.75rem;">${pageItems.map((n) => `
          <div class="rao-note-card">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.35rem;">
              <div><span class="rao-badge rao-badge-brand">${esc(typeNames[n.note_type] || n.note_type)}</span> <strong style="margin-inline-start:0.4rem;">${esc(n.title)}</strong></div>
              <div style="display:flex;align-items:center;gap:0.5rem;">
                <small class="tabular-nums" style="color:var(--ink-muted);">${esc((n.created_at || '').slice(0, 10))}</small>
                <button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-del-note" data-id="${n.id}">×</button>
              </div>
            </div>
            <p style="margin:0;color:var(--ink-secondary);font-size:var(--text-sm);">${esc(n.body)}</p>
          </div>
        `).join('')}</div>`,
        onAfterRender: (el) => {
          el.querySelectorAll('.btn-del-note').forEach((btn) => {
            btn.addEventListener('click', async () => {
              if (!confirmAction(isEn ? 'Delete this student note?' : 'هل أنت متأكد من حذف هذه الملاحظة؟')) return;
              try {
                await request(`/student-affairs/notes/${btn.dataset.id}`, 'DELETE');
                toast(isEn ? 'Note removed' : 'تم حذف الملاحظة');
                openDossier(profile.user_id, 'notes');
              } catch (err) {
                toast(err.message, true);
              }
            });
          });
        }
      });
    }
    bindSharedActionButtons();
  }

  async function loadInvoices() {
    const wrap = document.getElementById('sa-invoices-table-wrap');
    if (!wrap) return;
    loadedTabs.fees = true;
    if (invAbort) invAbort.abort();
    invAbort = new AbortController();
    const signal = invAbort.signal;

    try {
      const qs = new URLSearchParams({
        page: invState.page,
        per_page: 20,
        q: invState.q,
        status: invState.status,
        category: invState.category,
        class_id: invState.class_id
      });
      const cacheKey = 'inv:' + qs.toString();
      const cached = searchCache.get(cacheKey);
      let res;
      if (cached && Date.now() - cached.ts < SEARCH_CACHE_TTL_MS) {
        res = cached.data;
      } else {
        setHint('sa-inv-search-hint', isEn ? 'Searching...' : 'جاري البحث...');
        res = await request(`/student-affairs/invoices?${qs.toString()}`, 'GET', null, { signal });
        searchCache.set(cacheKey, { ts: Date.now(), data: res });
      }
      setHint('sa-inv-search-hint', '');
      const items = res.items || [];
      lastInvItems = items;

      if (!items.length) {
        wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No invoices match the selected filters.' : 'لا توجد فواتير مطابقة للبحث.'}</div>`;
        return;
      }

      wrap.innerHTML = `
        <div class="rao-table-wrap"><table class="rao-table"><thead><tr>
          <th>${isEn ? 'Invoice #' : 'رقم الفاتورة'}</th>
          <th>${isEn ? 'Student' : 'الطالب'}</th>
          <th>${isEn ? 'Title & Category' : 'البيان والبند'}</th>
          <th>${isEn ? 'Net' : 'الصافي'}</th>
          <th>${isEn ? 'Paid' : 'المدفوع'}</th>
          <th>${isEn ? 'Remaining' : 'المتبقي'}</th>
          <th>${isEn ? 'Status' : 'الحالة'}</th>
          <th></th>
        </tr></thead><tbody>${items.map((inv) => {
          const rem = Math.max(0, Number(inv.net_amount) - Number(inv.paid_amount));
          return `<tr>
            <td><code>${esc(inv.invoice_no)}</code><br><small class="tabular-nums">${esc(inv.due_date)}</small></td>
            <td><strong>${esc(inv.student_name)}</strong><br><small>${esc(inv.student_code)} · ${esc(inv.class_name || '')}</small></td>
            <td><strong>${esc(inv.title)}</strong><br><small>${esc(categoryLabel(inv.category))}</small></td>
            <td class="tabular-nums">${esc(money(inv.net_amount))}</td>
            <td class="tabular-nums" style="color:var(--status-success);">${esc(money(inv.paid_amount))}</td>
            <td class="tabular-nums"><strong style="color:${rem > 0 ? 'var(--status-danger)' : 'var(--ink-primary)'};">${esc(money(rem))}</strong></td>
            <td>${feeBadge(inv.status)}</td>
            <td><div class="rao-td-actions">
              ${inv.status !== 'void' && rem > 0 ? `<button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-inv-pay" data-inv-id="${inv.id}" data-rem="${rem}" data-title="${esc(inv.title)}" data-sid="${inv.student_user_id}">${isEn ? 'Pay' : 'سداد'}</button>` : ''}
              <button type="button" class="rao-btn rao-btn-secondary rao-btn-sm btn-open-dossier" data-id="${inv.student_user_id}">${isEn ? 'Student' : 'الملف'}</button>
              ${inv.status !== 'void' && Number(inv.paid_amount) === 0 ? `<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-inv-void" data-inv-id="${inv.id}">${isEn ? 'Void' : 'إلغاء'}</button>` : ''}
            </div></td>
          </tr>`;
        }).join('')}</tbody></table></div>
        ${renderPagination(res.page, res.total_pages, res.total, 20)}
      `;

      wrap.querySelectorAll('.rao-pg-btn[data-pg]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          const nextP = Number(btn.getAttribute('data-pg'));
          if (nextP >= 1 && nextP <= res.total_pages && nextP !== invState.page) {
            invState.page = nextP;
            loadInvoices();
          }
        });
      });
      wrap.querySelectorAll('.btn-inv-pay').forEach((btn) => {
        btn.addEventListener('click', () => openPaymentModal(btn.dataset.invId, btn.dataset.rem, btn.dataset.title, btn.dataset.sid));
      });
      wrap.querySelectorAll('.btn-inv-void').forEach((btn) => {
        btn.addEventListener('click', async () => {
          if (!confirmAction(isEn ? 'Void this unpaid invoice?' : 'هل أنت متأكد من إلغاء هذه الفاتورة؟')) return;
          try {
            await request(`/student-affairs/invoices/${btn.dataset.invId}/void`, 'POST');
            toast(isEn ? 'Invoice voided' : 'تم إلغاء الفاتورة');
            invalidateClientCaches(true);
          } catch (err) {
            toast(err.message, true);
          }
        });
      });
      bindSharedActionButtons();
    } catch (err) {
      if (err && err.name === 'AbortError') return;
      setHint('sa-inv-search-hint', '');
      toast(err.message, true);
    }
  }

  async function loadAdmissions() {
    const wrap = document.getElementById('sa-admissions-wrap');
    if (!wrap) return;
    loadedTabs.admissions = true;
    try {
      const res = await request(`/student-affairs/admissions?page=${admState.page}&per_page=20`);
      const items = res.items || [];
      if (!items.length) {
        wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No admission applications received yet.' : 'لا توجد طلبات قبول واردة حتى الآن.'}</div>`;
        return;
      }

      const statusLabels = {
        new: ['rao-badge-info', isEn ? 'New' : 'جديد'],
        reviewed: ['rao-badge-warning', isEn ? 'Under Review' : 'قيد المراجعة'],
        accepted: ['rao-badge-success', isEn ? 'Accepted & Enrolled' : 'مقبول ومسجل'],
        rejected: ['rao-badge-danger', isEn ? 'Rejected' : 'مرفوض']
      };

      wrap.innerHTML = `
        <div class="rao-table-wrap"><table class="rao-table"><thead><tr>
          <th>${isEn ? 'Ref #' : 'المرجع'}</th>
          <th>${isEn ? 'Applicant' : 'المتقدم'}</th>
          <th>${isEn ? 'Track & Details' : 'المسار والتفاصيل'}</th>
          <th>${isEn ? 'Status' : 'الحالة'}</th>
          <th></th>
        </tr></thead><tbody>${items.map((a) => {
          let payload = {};
          try { payload = JSON.parse(a.payload_json || '{}'); } catch {}
          const [cls, lbl] = statusLabels[a.status] || ['rao-badge', a.status];
          return `<tr>
            <td><code>${esc(a.ref_code)}</code><br><small class="tabular-nums">${esc((a.created_at || '').slice(0, 10))}</small></td>
            <td><strong>${esc(a.applicant_name)}</strong><br><small>${esc(a.phone)}${a.email ? ' · ' + esc(a.email) : ''}</small></td>
            <td><span class="rao-badge">${esc(a.track === 'international' ? 'International' : 'أهلي')}</span><br><small>${esc(payload.grade || payload.student_name || '')}</small></td>
            <td><span class="rao-badge ${cls}">${esc(lbl)}</span></td>
            <td><div class="rao-td-actions">
              ${a.status !== 'accepted' ? `<button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-adm-enroll" data-adm='${esc(JSON.stringify(a))}'>${isEn ? 'Accept & Enroll' : 'قبول وتسجيل كطالب'}</button>` : ''}
              ${a.status === 'new' ? `<button type="button" class="rao-btn rao-btn-secondary rao-btn-sm btn-adm-status" data-id="${a.id}" data-status="reviewed">${isEn ? 'Review' : 'قيد المراجعة'}</button>` : ''}
              ${a.status !== 'accepted' && a.status !== 'rejected' ? `<button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-adm-status" data-id="${a.id}" data-status="rejected">${isEn ? 'Reject' : 'رفض'}</button>` : ''}
            </div></td>
          </tr>`;
        }).join('')}</tbody></table></div>
        ${renderPagination(res.page, res.total_pages, res.total, 20)}
      `;

      wrap.querySelectorAll('.rao-pg-btn[data-pg]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          const nextP = Number(btn.getAttribute('data-pg'));
          if (nextP >= 1 && nextP <= res.total_pages && nextP !== admState.page) {
            admState.page = nextP;
            loadAdmissions();
          }
        });
      });

      wrap.querySelectorAll('.btn-adm-enroll').forEach((btn) => {
        btn.addEventListener('click', () => {
          const adm = JSON.parse(btn.dataset.adm);
          let payload = {};
          try { payload = JSON.parse(adm.payload_json || '{}'); } catch {}
          openEnrollStudentModal({
            admission_id: adm.id,
            display_name: payload.student_name || adm.applicant_name,
            phone: adm.phone,
            email: adm.email,
            track: adm.track
          });
        });
      });

      wrap.querySelectorAll('.btn-adm-status').forEach((btn) => {
        btn.addEventListener('click', async () => {
          await request(`/student-affairs/admissions/${btn.dataset.id}/status`, 'POST', { status: btn.dataset.status });
          toast(isEn ? 'Status updated' : 'تم تحديث حالة الطلب');
          invalidateClientCaches(true);
        });
      });
    } catch (err) {
      toast(err.message, true);
    }
  }

  function bindBusPlanAndPreview({ formId, previewId, origParentId = 0, toggleName }) {
    const form = document.getElementById(formId);
    const previewEl = document.getElementById(previewId);
    if (!form || !previewEl) return;

    const busPlanEl = form.elements.bus_plan;
    const busIdEl = form.elements.bus_id;
    const classEl = form.elements.class_id;
    const trackEl = form.elements.track;

    function syncBusInput() {
      if (!busPlanEl || !busIdEl) return;
      const isNone = busPlanEl.value === 'none';
      busIdEl.disabled = isNone;
      if (isNone) busIdEl.value = '';
    }

    function updatePreview() {
      syncBusInput();
      const enabled = toggleName && form.elements[toggleName] ? form.elements[toggleName].checked : true;
      const preview = computeAutoFeePreview({
        track: trackEl ? trackEl.value : 'national',
        classId: classEl ? classEl.value : 0,
        busPlan: busPlanEl ? busPlanEl.value : 'none',
        parentId: form.elements.parent_user_id ? form.elements.parent_user_id.value : 0,
        origParentId,
        includeBooks: form.elements.include_books ? form.elements.include_books.checked : false,
        includeUniform: form.elements.include_uniform ? form.elements.include_uniform.checked : false
      });
      previewEl.innerHTML = renderFeePreviewHtml(preview, enabled);
    }

    if (classEl && trackEl) {
      classEl.addEventListener('change', () => {
        const cls = (lookups.classes || []).find((c) => Number(c.id) === Number(classEl.value));
        if (cls && cls.track) trackEl.value = cls.track;
        updatePreview();
      });
    }

    if (busIdEl && busPlanEl) {
      busIdEl.addEventListener('change', () => {
        if (busIdEl.value && busPlanEl.value === 'none') {
          busPlanEl.value = 'round_trip';
        }
        updatePreview();
      });
    }

    ['track', 'bus_plan', 'parent_user_id', 'include_books', 'include_uniform', toggleName]
      .filter(Boolean)
      .forEach((name) => {
        form.elements[name]?.addEventListener('change', updatePreview);
      });

    updatePreview();
  }

  function openEnrollStudentModal(prefill = {}) {
    openModal(
      isEn ? 'Enroll New Student' : 'تسجيل طالب جديد في المدرسة',
      `<form id="form-sa-enroll" style="display:grid;gap:0.85rem;">
        ${prefill.admission_id ? `<input type="hidden" name="admission_id" value="${esc(prefill.admission_id)}">` : ''}
        <div class="rao-form-grid">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Student Full Name' : 'اسم الطالب الكامل'}</label><input name="display_name" class="rao-input" required value="${esc(prefill.display_name || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Username' : 'اسم المستخدم للدخول'}</label><input name="username" class="rao-input" required placeholder="student_2026"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Email' : 'البريد الإلكتروني'}</label><input name="email" type="email" class="rao-input" required value="${esc(prefill.email || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Password' : 'كلمة المرور'}</label><input name="password" class="rao-input" value="Rowad@2026"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Track' : 'المسار'}</label><select name="track" class="rao-select"><option value="national" ${prefill.track !== 'international' ? 'selected' : ''}>الأهلي (عربي)</option><option value="international" ${prefill.track === 'international' ? 'selected' : ''}>International (EN)</option></select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Class / Section' : 'الصف والفصل الدراسي'}</label><select name="class_id" class="rao-select">${lookups.classes.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Student Code (Auto if blank)' : 'الرقم الأكاديمي (تلقائي إذا تُرك فارغاً)'}</label><input name="student_code" class="rao-input" placeholder="RAO-1447-205"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'National ID / Iqama' : 'رقم الهوية / الإقامة'}</label><input name="national_id" class="rao-input"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Date of Birth' : 'تاريخ الميلاد'}</label><input name="date_of_birth" type="date" class="rao-input"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Gender' : 'الجنس'}</label><select name="gender" class="rao-select"><option value="male">${isEn ? 'Male' : 'ذكر'}</option><option value="female">${isEn ? 'Female' : 'أنثى'}</option></select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Nationality' : 'الجنسية'}</label><input name="nationality" class="rao-input" value="سعودي"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Contact Phone' : 'جوال التواصل'}</label><input name="phone" class="rao-input" value="${esc(prefill.phone || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Emergency Phone' : 'جوال الطوارئ'}</label><input name="emergency_phone" class="rao-input"></div>
          <div class="rao-field"><label class="rao-label" style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;"><span>${isEn ? 'Parent Account' : 'ربط بولي أمر'}</span><button type="button" id="btn-toggle-quick-parent" class="rao-btn rao-btn-ghost rao-btn-sm" style="min-height:24px;padding:1px 8px;">${isEn ? '+ New Parent' : '+ ولي أمر جديد'}</button></label><div id="enroll-parent-picker-wrap"></div></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'School Bus Subscription' : 'اشتراك الحافلة المدرسية'}</label><select name="bus_plan" class="rao-select">
            <option value="none">${isEn ? 'No School Bus' : 'بدون نقل مدرسي'}</option>
            <option value="one_way_morning">${isEn ? 'One-Way Morning' : 'ذهاب فقط (صباحاً)'}</option>
            <option value="one_way_afternoon">${isEn ? 'One-Way Afternoon' : 'عودة فقط (مساءً)'}</option>
            <option value="round_trip">${isEn ? 'Round-Trip (Both Ways)' : 'ذهاب وعودة (كامل)'}</option>
          </select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Assigned Bus' : 'رقم الحافلة (خط السير)'}</label><select name="bus_id" class="rao-select"><option value="">${isEn ? 'Select bus...' : 'اختر الحافلة...'}</option>${lookups.buses.map((b) => `<option value="${b.id}">${esc(b.bus_number)} — ${esc(b.route_name)}</option>`).join('')}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Address' : 'العنوان'}</label><input name="address" class="rao-input"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Blood Type' : 'فصيلة الدم'}</label><input name="blood_type" class="rao-input" placeholder="O+"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Medical Notes' : 'ملاحظات صحية'}</label><input name="medical_notes" class="rao-input"></div>
        </div>
        <div id="sa-quick-parent-box" class="rao-inline-subcard" style="display:none;">
          <strong style="font-size:var(--text-sm);">${isEn ? 'Quick-Create Parent Account' : 'إنشاء حساب ولي أمر جديد وربطه فوراً'}</strong>
          <div class="rao-form-grid">
            <div class="rao-field"><label class="rao-label">${isEn ? 'Parent Name' : 'اسم ولي الأمر'}</label><input id="qp-name" class="rao-input"></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Username' : 'اسم المستخدم'}</label><input id="qp-user" class="rao-input" placeholder="parent_2026"></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Email' : 'البريد الإلكتروني'}</label><input id="qp-email" type="email" class="rao-input"></div>
            <div class="rao-field"><label class="rao-label">${isEn ? 'Password' : 'كلمة المرور'}</label><input id="qp-pass" class="rao-input" value="Rowad@2026"></div>
          </div>
          <div style="display:flex;gap:0.5rem;">
            <button type="button" id="btn-qp-save" class="rao-btn rao-btn-secondary rao-btn-sm">${isEn ? 'Create & Select Parent' : 'حفظ وربط ولي الأمر'}</button>
            <button type="button" id="btn-qp-cancel" class="rao-btn rao-btn-ghost rao-btn-sm">${isEn ? 'Cancel' : 'إلغاء'}</button>
          </div>
        </div>
        <div class="rao-check-row">
          <label class="rao-check-label"><input type="checkbox" name="auto_generate_fees" value="1" checked> <strong>${isEn ? 'Auto-issue tuition & bus invoices' : 'إصدار فواتير المرحلة والحافلة تلقائياً عند الحفظ'}</strong></label>
          <label class="rao-check-label"><input type="checkbox" name="include_books" value="1"> <span>${isEn ? 'Include Books' : '+ رسوم الكتب'}</span></label>
          <label class="rao-check-label"><input type="checkbox" name="include_uniform" value="1"> <span>${isEn ? 'Include Uniform' : '+ الزي المدرسي'}</span></label>
        </div>
        <div id="sa-enroll-fee-preview"></div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Enroll Student' : 'حفظ وتسجيل الطالب'}</button>
      </form>`
    );

    const enrollParentPicker = window.RowadAPI.mountUserPicker(document.getElementById('enroll-parent-picker-wrap'), {
      name: 'parent_user_id',
      role: 'school_parent',
      emptyValue: '0',
      placeholder: isEn ? 'Search parent by name, username, or email...' : 'ابحث عن ولي الأمر بالاسم أو اسم المستخدم أو البريد...'
    });

    bindBusPlanAndPreview({ formId: 'form-sa-enroll', previewId: 'sa-enroll-fee-preview', toggleName: 'auto_generate_fees' });

    const qpBox = document.getElementById('sa-quick-parent-box');
    document.getElementById('btn-toggle-quick-parent')?.addEventListener('click', () => {
      if (qpBox) qpBox.style.display = qpBox.style.display === 'none' ? 'grid' : 'none';
    });
    document.getElementById('btn-qp-cancel')?.addEventListener('click', () => {
      if (qpBox) qpBox.style.display = 'none';
    });
    document.getElementById('btn-qp-save')?.addEventListener('click', async () => {
      const btn = document.getElementById('btn-qp-save');
      const display_name = (document.getElementById('qp-name')?.value || '').trim();
      const username = (document.getElementById('qp-user')?.value || '').trim();
      const email = (document.getElementById('qp-email')?.value || '').trim();
      const password = (document.getElementById('qp-pass')?.value || '').trim();
      if (!display_name || !username || !email) {
        toast(isEn ? 'Please enter parent name, username, and email.' : 'يرجى إدخال اسم ولي الأمر واسم المستخدم والبريد الإلكتروني.', true);
        return;
      }
      if (btn) btn.disabled = true;
      try {
        const created = await request('/student-affairs/parents', 'POST', { display_name, username, email, password });
        lookups.parents.push(created);
        if (enrollParentPicker) {
          enrollParentPicker.setSelected({
            id: created.id,
            display_name: created.display_name,
            username: created.username || username,
            email: created.email || email
          });
        }
        if (qpBox) qpBox.style.display = 'none';
        toast(isEn ? 'Parent account created & selected' : 'تم إنشاء حساب ولي الأمر واختياره بنجاح');
      } catch (err) {
        toast(err.message, true);
      } finally {
        if (btn) btn.disabled = false;
      }
    });

    document.getElementById('form-sa-enroll').addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.target;
      if (setSubmitting(form, true)) return;
      try {
        const payload = Object.fromEntries(new FormData(form).entries());
        payload.auto_generate_fees = form.elements.auto_generate_fees.checked ? '1' : '0';
        payload.include_books = form.elements.include_books.checked ? '1' : '0';
        payload.include_uniform = form.elements.include_uniform.checked ? '1' : '0';
        if (payload.bus_plan === 'none') payload.bus_id = '';

        const res = await request('/student-affairs/students', 'POST', payload);
        closeModal();
        const createdInv = res.auto_billing?.created_count || 0;
        toast(
          createdInv > 0
            ? (isEn ? `Student enrolled & ${createdInv} invoice(s) generated` : `تم تسجيل الطالب وإصدار ${createdInv} فاتورة تلقائية بنجاح`)
            : (isEn ? 'Student enrolled successfully' : 'تم تسجيل الطالب في المدرسة بنجاح')
        );
        await loadLookups();
        invalidateClientCaches(true);
        openDossier(res.id, createdInv > 0 ? 'finance' : 'profile');
      } catch (err) {
        toast(err.message, true);
      } finally {
        setSubmitting(form, false);
      }
    });
  }

  function openStudentCredentialsModal(profile) {
    openModal(
      `${isEn ? 'Student Login Credentials —' : 'حساب الدخول وكلمة المرور —'} ${profile.display_name}`,
      `<form id="form-sa-creds" style="display:grid;gap:0.9rem;">
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Username (for login)' : 'اسم المستخدم للدخول'}</label>
          <input name="username" class="rao-input" required minlength="3" maxlength="60" value="${esc(profile.user_login || '')}" dir="ltr">
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Recovery Email' : 'البريد الإلكتروني للاستعادة'}</label>
          <input name="email" type="email" class="rao-input" value="${esc(profile.user_email || '')}" dir="ltr">
        </div>
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'New Password (optional, min 8 chars)' : 'كلمة مرور جديدة (اختياري — 8 أحرف فأكثر)'}</label>
          <input id="sa-cred-newpass" name="new_password" type="password" class="rao-input" minlength="8" autocomplete="new-password" placeholder="${esc(isEn ? 'Leave empty to keep current password' : 'اتركه فارغاً للإبقاء على كلمة المرور الحالية')}">
        </div>
        <label style="display:inline-flex;align-items:center;gap:0.45rem;font-size:0.86rem;cursor:pointer;">
          <input id="sa-cred-gen" type="checkbox" name="generate_password" value="1">
          ${isEn ? 'Generate random temporary password instead' : 'توليد كلمة مرور مؤقتة عشوائية وإظهارها لتسليمها للطالب/ولي الأمر'}
        </label>
        <div id="sa-cred-result"></div>
        <button id="btn-save-sa-creds" class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Update Credentials' : 'حفظ بيانات الدخول'}</button>
      </form>`
    );

    const genCb = document.getElementById('sa-cred-gen');
    const passIn = document.getElementById('sa-cred-newpass');
    genCb?.addEventListener('change', () => {
      if (passIn) {
        passIn.disabled = genCb.checked;
        if (genCb.checked) passIn.value = '';
      }
    });

    document.getElementById('form-sa-creds')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = document.getElementById('btn-save-sa-creds');
      const orig = btn ? btn.textContent : '';
      if (btn) {
        btn.disabled = true;
        btn.textContent = isEn ? 'Saving...' : 'جاري الحفظ...';
      }
      try {
        const fd = Object.fromEntries(new FormData(e.target).entries());
        const res = await request(`/users/${profile.user_id}/credentials`, 'POST', fd);
        toast(isEn ? 'Student credentials updated' : 'تم تحديث بيانات دخول الطالب بنجاح');
        invalidateClientCaches(true);
        if (res && res.generated_password) {
          const out = document.getElementById('sa-cred-result');
          if (out) {
            out.innerHTML = `<div class="rao-badge rao-badge-success" style="width:100%;padding:0.75rem 1rem;white-space:normal;line-height:1.6;">
              ${esc(isEn ? 'New Temporary Password: ' : 'كلمة المرور المؤقتة الجديدة: ')}
              <code style="font-size:1rem;font-weight:800;margin-inline-start:0.35rem;">${esc(res.generated_password)}</code>
            </div>`;
          }
          if (btn) btn.style.display = 'none';
          const prof = await request(`/student-affairs/students/${profile.user_id}`);
          activeDossier = prof;
          renderDossier();
        } else {
          closeModal();
          openDossier(profile.user_id);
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

  function openEditStudentModal(profile, parent) {
    const curPlan = profile.bus_plan || (profile.bus_id ? 'round_trip' : 'none');
    const origParentId = parent ? Number(parent.parent_user_id) : 0;

    openModal(
      `${isEn ? 'Edit Student:' : 'تعديل ملف الطالب:'} ${profile.display_name}`,
      `<form id="form-sa-edit-student" style="display:grid;gap:0.85rem;">
        <div class="rao-form-grid">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Full Name' : 'الاسم الكامل'}</label><input name="display_name" class="rao-input" required value="${esc(profile.display_name)}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Email' : 'البريد الإلكتروني'}</label><input name="email" type="email" class="rao-input" required value="${esc(profile.user_email || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Student Code' : 'الرقم الأكاديمي'}</label><input name="student_code" class="rao-input" required value="${esc(profile.student_code)}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Enrollment Status' : 'حالة القيد'}</label><select name="enrollment_status" class="rao-select">
            <option value="active" ${profile.enrollment_status === 'active' ? 'selected' : ''}>منتظم / نشط</option>
            <option value="suspended" ${profile.enrollment_status === 'suspended' ? 'selected' : ''}>موقوف مؤقتاً</option>
            <option value="transferred" ${profile.enrollment_status === 'transferred' ? 'selected' : ''}>منقول</option>
            <option value="withdrawn" ${profile.enrollment_status === 'withdrawn' ? 'selected' : ''}>منسحب</option>
            <option value="graduated" ${profile.enrollment_status === 'graduated' ? 'selected' : ''}>متخرج</option>
          </select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Track' : 'المسار'}</label><select name="track" class="rao-select"><option value="national" ${profile.track !== 'international' ? 'selected' : ''}>الأهلي</option><option value="international" ${profile.track === 'international' ? 'selected' : ''}>International</option></select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Class Transfer' : 'الصف الدراسي'}</label><select name="class_id" class="rao-select">${lookups.classes.map((c) => `<option value="${c.id}" ${Number(profile.class_id) === Number(c.id) ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'National ID' : 'رقم الهوية / الإقامة'}</label><input name="national_id" class="rao-input" value="${esc(profile.national_id || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'DOB' : 'تاريخ الميلاد'}</label><input name="date_of_birth" type="date" class="rao-input" value="${esc(profile.date_of_birth || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Nationality' : 'الجنسية'}</label><input name="nationality" class="rao-input" value="${esc(profile.nationality || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Phone' : 'الجوال'}</label><input name="phone" class="rao-input" value="${esc(profile.phone || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Emergency Phone' : 'جوال الطوارئ'}</label><input name="emergency_phone" class="rao-input" value="${esc(profile.emergency_phone || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Parent' : 'ولي الأمر'}</label><div id="edit-parent-picker-wrap"></div></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'School Bus Plan' : 'خطة الحافلة المدرسية'}</label><select name="bus_plan" class="rao-select">
            <option value="none" ${curPlan === 'none' ? 'selected' : ''}>${isEn ? 'No School Bus' : 'بدون نقل مدرسي'}</option>
            <option value="one_way_morning" ${curPlan === 'one_way_morning' ? 'selected' : ''}>${isEn ? 'One-Way Morning' : 'ذهاب فقط (صباحاً)'}</option>
            <option value="one_way_afternoon" ${curPlan === 'one_way_afternoon' ? 'selected' : ''}>${isEn ? 'One-Way Afternoon' : 'عودة فقط (مساءً)'}</option>
            <option value="round_trip" ${curPlan === 'round_trip' ? 'selected' : ''}>${isEn ? 'Round-Trip (Both Ways)' : 'ذهاب وعودة (كامل)'}</option>
          </select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Bus' : 'رقم الحافلة'}</label><select name="bus_id" class="rao-select"><option value="">${isEn ? 'None' : 'بدون'}</option>${lookups.buses.map((b) => `<option value="${b.id}" ${Number(profile.bus_id) === Number(b.id) ? 'selected' : ''}>${esc(b.bus_number)}</option>`).join('')}</select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Bus Stop' : 'نقطة التوقف'}</label><input name="bus_stop_name" class="rao-input" value="${esc(profile.bus_stop_name || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Address' : 'العنوان'}</label><input name="address" class="rao-input" value="${esc(profile.address || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Blood Type' : 'فصيلة الدم'}</label><input name="blood_type" class="rao-input" value="${esc(profile.blood_type || '')}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Medical Notes' : 'ملاحظات صحية'}</label><input name="medical_notes" class="rao-input" value="${esc(profile.medical_notes || '')}"></div>
        </div>
        <div class="rao-check-row">
          <label class="rao-check-label"><input type="checkbox" name="sync_auto_fees" value="1" checked> <strong>${isEn ? 'Sync unpaid invoices to new stage / bus plan' : 'مزامنة الفواتير غير المدفوعة مع المرحلة وخطة الباص الجديدة'}</strong></label>
          <label class="rao-check-label"><input type="checkbox" name="include_books" value="1"> <span>${isEn ? 'Include Books' : '+ الكتب'}</span></label>
          <label class="rao-check-label"><input type="checkbox" name="include_uniform" value="1"> <span>${isEn ? 'Include Uniform' : '+ الزي'}</span></label>
        </div>
        <div id="sa-edit-fee-preview"></div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Changes' : 'حفظ التعديلات'}</button>
      </form>`
    );

    window.RowadAPI.mountUserPicker(document.getElementById('edit-parent-picker-wrap'), {
      name: 'parent_user_id',
      role: 'school_parent',
      emptyValue: '0',
      initial: origParentId > 0 && parent
        ? { id: origParentId, display_name: parent.parent_name || '', email: parent.parent_email || '' }
        : null,
      placeholder: isEn ? 'Search parent by name, username, or email...' : 'ابحث عن ولي الأمر بالاسم أو اسم المستخدم أو البريد...'
    });

    bindBusPlanAndPreview({ formId: 'form-sa-edit-student', previewId: 'sa-edit-fee-preview', origParentId, toggleName: 'sync_auto_fees' });

    document.getElementById('form-sa-edit-student').addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.target;
      if (setSubmitting(form, true)) return;
      try {
        const payload = Object.fromEntries(new FormData(form).entries());
        payload.sync_auto_fees = form.elements.sync_auto_fees.checked ? '1' : '0';
        payload.include_books = form.elements.include_books.checked ? '1' : '0';
        payload.include_uniform = form.elements.include_uniform.checked ? '1' : '0';
        if (payload.bus_plan === 'none') payload.bus_id = '';

        const res = await request(`/student-affairs/students/${profile.user_id}`, 'PUT', payload);
        closeModal();
        toast(isEn ? 'Student updated' : 'تم تحديث بيانات الطالب بنجاح');
        if (res.auto_billing && res.auto_billing.notices && res.auto_billing.notices.length) {
          toast(res.auto_billing.notices[0], true);
        }
        await loadLookups();
        invalidateClientCaches(true);
        openDossier(profile.user_id, activeSubtab || 'profile');
      } catch (err) {
        toast(err.message, true);
      } finally {
        setSubmitting(form, false);
      }
    });
  }

  async function openInvoiceModal(opts = { scope: 'student', studentId: 0 }) {
    let studentOptions = '';
    if (opts.scope === 'student' && !opts.studentId) {
      const stuRes = await request('/student-affairs/students?per_page=50');
      studentOptions = (stuRes.items || []).map((s) => `<option value="${s.user_id}">${esc(s.display_name)} (${esc(s.student_code)})</option>`).join('');
    }

    openModal(
      opts.scope === 'class'
        ? (isEn ? 'Batch Issue Invoices to Class' : 'إصدار رسوم جماعية لجميع طلاب فصل')
        : (isEn ? 'Issue Student Fee Invoice' : 'إصدار فاتورة رسوم طالب'),
      `<form id="form-sa-invoice" style="display:grid;gap:0.85rem;">
        <input type="hidden" name="scope" value="${esc(opts.scope)}">
        ${opts.studentId ? `<input type="hidden" name="student_user_id" value="${esc(opts.studentId)}">` : ''}
        ${
          opts.scope === 'class'
            ? `<div class="rao-field"><label class="rao-label">${isEn ? 'Target Class' : 'الفصل المستهدف'}</label><select name="class_id" class="rao-select" required>${lookups.classes.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select></div>`
            : !opts.studentId
            ? `<div class="rao-field"><label class="rao-label">${isEn ? 'Student' : 'الطالب'}</label><select name="student_user_id" class="rao-select" required>${studentOptions}</select></div>`
            : ''
        }
        <div class="rao-field"><label class="rao-label">${isEn ? 'Invoice Title' : 'بيان الفاتورة'}</label><input name="title" class="rao-input" required placeholder="الرسوم الدراسية — الفصل الدراسي الثاني"></div>
        <div class="rao-form-grid">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Category' : 'البند'}</label><select name="category" class="rao-select">
            <option value="tuition">${isEn ? 'Tuition' : 'رسوم دراسية'}</option>
            <option value="bus">${isEn ? 'School Bus' : 'نقل مدرسي'}</option>
            <option value="books">${isEn ? 'Books' : 'كتب دراسية'}</option>
            <option value="uniform">${isEn ? 'Uniform' : 'زي مدرسي'}</option>
            <option value="activity">${isEn ? 'Activity' : 'أنشطة ورحلات'}</option>
            <option value="other">${isEn ? 'Other' : 'أخرى'}</option>
          </select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Term' : 'الفصل الدراسي'}</label><input name="term_name" class="rao-input" value="الفصل الدراسي الأول"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Gross Amount (SAR)' : 'المبلغ الأساسي (ر.س)'}</label><input name="gross_amount" type="number" step="0.01" min="1" class="rao-input" required value="5000"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Discount / Scholarship (SAR)' : 'الخصم / المنحة (ر.س)'}</label><input name="discount_amount" type="number" step="0.01" min="0" class="rao-input" value="0"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Due Date' : 'تاريخ الاستحقاق'}</label><input name="due_date" type="date" class="rao-input" value="${new Date().toISOString().slice(0, 10)}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Notes' : 'ملاحظات'}</label><input name="notes" class="rao-input"></div>
        </div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Issue Invoice(s)' : 'اعتماد وإصدار الفاتورة'}</button>
      </form>`
    );

    document.getElementById('form-sa-invoice').addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.target;
      if (setSubmitting(form, true)) return;
      try {
        const res = await request('/student-affairs/invoices', 'POST', Object.fromEntries(new FormData(form).entries()));
        closeModal();
        toast(isEn ? `Issued ${res.created_count} invoice(s)` : `تم إصدار ${res.created_count} فاتورة بنجاح`);
        invalidateClientCaches(true);
        if (activeDossier && opts.studentId) openDossier(opts.studentId, 'finance');
      } catch (err) {
        toast(err.message, true);
      } finally {
        setSubmitting(form, false);
      }
    });
  }

  function openPaymentModal(invoiceId, remainingAmount, invoiceTitle, studentId) {
    openModal(
      isEn ? 'Record Fee Payment' : 'تسجيل دفعة وسند قبض مالي',
      `<form id="form-sa-payment" style="display:grid;gap:0.85rem;">
        <input type="hidden" name="invoice_id" value="${esc(invoiceId)}">
        <p style="margin:0;padding:0.65rem;background:var(--ground);border-radius:4px;font-size:var(--text-sm);">
          <strong>${esc(invoiceTitle || '')}</strong> — ${isEn ? 'Remaining:' : 'المتبقي المستحق:'} <strong style="color:var(--status-danger);">${esc(money(remainingAmount))}</strong>
        </p>
        <div class="rao-form-grid">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Paid Amount (SAR)' : 'المبلغ المدفوع (ر.س)'}</label><input name="amount" type="number" step="0.01" class="rao-input" required value="${esc(remainingAmount)}"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Method' : 'طريقة الدفع'}</label><select name="payment_method" class="rao-select">
            <option value="mada">${isEn ? 'Mada / POS' : 'مدى / نقطة بيع'}</option>
            <option value="bank_transfer">${isEn ? 'Bank Transfer' : 'تحويل بنكي'}</option>
            <option value="sadad">${isEn ? 'SADAD' : 'سداد'}</option>
            <option value="cash">${isEn ? 'Cash' : 'نقداً'}</option>
            <option value="cheque">${isEn ? 'Cheque' : 'شيك'}</option>
            <option value="adjustment">${isEn ? 'Financial Adjustment' : 'تسوية مالية'}</option>
          </select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Bank Ref / Auth #' : 'رقم المرجع البنكي'}</label><input name="reference_no" class="rao-input" placeholder="TXN-984512"></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Notes' : 'ملاحظات'}</label><input name="notes" class="rao-input"></div>
        </div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Confirm & Issue Receipt' : 'تأكيد السداد وإصدار السند'}</button>
      </form>`
    );

    document.getElementById('form-sa-payment').addEventListener('submit', async (e) => {
      e.preventDefault();
      const form = e.target;
      if (setSubmitting(form, true)) return;
      try {
        const res = await request('/student-affairs/payments', 'POST', Object.fromEntries(new FormData(form).entries()));
        closeModal();
        toast(isEn ? `Payment recorded: ${res.receipt_no}` : `تم تسجيل السداد بنجاح (${res.receipt_no})`);
        invalidateClientCaches(true);
        if (activeDossier && Number(activeDossier.profile.user_id) === Number(studentId)) {
          openDossier(studentId, 'finance');
        }
      } catch (err) {
        toast(err.message, true);
      } finally {
        setSubmitting(form, false);
      }
    });
  }

  function openNoteModal(studentId) {
    openModal(
      isEn ? 'Add Student Log Note' : 'إضافة ملاحظة في ملف الطالب',
      `<form id="form-sa-note" style="display:grid;gap:0.85rem;">
        <div class="rao-form-grid">
          <div class="rao-field"><label class="rao-label">${isEn ? 'Category' : 'نوع الملاحظة'}</label><select name="note_type" class="rao-select">
            <option value="commendation">${isEn ? 'Commendation' : 'شكر وتكريم'}</option>
            <option value="administrative">${isEn ? 'Administrative' : 'إدارية'}</option>
            <option value="behavior">${isEn ? 'Behavior' : 'سلوكية'}</option>
            <option value="medical">${isEn ? 'Medical' : 'صحية'}</option>
            <option value="warning">${isEn ? 'Warning' : 'تنبيه / إنذار'}</option>
          </select></div>
          <div class="rao-field"><label class="rao-label">${isEn ? 'Title' : 'العنوان'}</label><input name="title" class="rao-input" required></div>
        </div>
        <div class="rao-field"><label class="rao-label">${isEn ? 'Details' : 'التفاصيل'}</label><textarea name="body" class="rao-textarea" required></textarea></div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Save Note' : 'حفظ الملاحظة'}</button>
      </form>`
    );

    document.getElementById('form-sa-note').addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        await request(`/student-affairs/students/${studentId}/notes`, 'POST', Object.fromEntries(new FormData(e.target).entries()));
        closeModal();
        toast(isEn ? 'Note saved' : 'تمت إضافة الملاحظة');
        openDossier(studentId, 'notes');
      } catch (err) {
        toast(err.message, true);
      }
    });
  }

  function openPrintWindow(title, bodyHtml) {
    const w = window.open('', '_blank', 'width=860,height=720');
    if (!w) return;
    try { w.opener = null; } catch {}
    w.document.write(`<!doctype html><html dir="${isEn ? 'ltr' : 'rtl'}" lang="${isEn ? 'en' : 'ar'}"><head><meta charset="utf-8"><title>${esc(title)}</title>
      <style>
        body { font-family: Tahoma, Arial, sans-serif; padding: 32px; color: #1f2937; }
        .hdr { border-bottom: 3px solid #0C7177; padding-bottom: 14px; margin-bottom: 22px; display:flex; justify-content:space-between; align-items:center; }
        h1 { margin: 0; font-size: 20px; color: #0C7177; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        th, td { border: 1px solid #d1d5db; padding: 8px 10px; text-align: start; }
        th { background: #f3f4f6; }
        .box { background: #f9fafb; border: 1px solid #e5e7eb; padding: 14px; border-radius: 6px; margin-top: 16px; line-height: 1.8; }
        .sig { margin-top: 42px; display: flex; justify-content: space-between; font-size: 13px; }
      </style></head><body>
      <div class="hdr">
        <div><h1>مدارس رواد الأمراء الأهلية والعالمية</h1><small>قسم شؤون الطلاب والشؤون المالية</small></div>
        <div><strong>${esc(title)}</strong><br><small>${new Date().toISOString().slice(0, 10)}</small></div>
      </div>
      ${bodyHtml}
      <div class="sig"><div>ختم المدرسة المعتمد</div><div>توقيع مسؤول شؤون الطلاب</div></div>
      <script>window.onload = function(){ window.print(); };</script></body></html>`);
    w.document.close();
  }

  function printReceipt(p) {
    openPrintWindow(
      isEn ? `Payment Receipt ${p.receipt_no}` : `سند قبض مالي ${p.receipt_no}`,
      `<div class="box">
        <div><strong>رقم السند:</strong> ${esc(p.receipt_no)}</div>
        <div><strong>اسم الطالب:</strong> ${esc(p.student_name)} (${esc(p.student_code || '—')})</div>
        <div><strong>البيان / الفاتورة:</strong> ${esc(p.invoice_title || '—')}</div>
        <div><strong>المبلغ المدفوع:</strong> ${esc(money(p.amount))}</div>
        <div><strong>طريقة السداد:</strong> ${esc(methodLabel(p.payment_method))} ${p.reference_no ? `— مرجع: ${esc(p.reference_no)}` : ''}</div>
        <div><strong>تاريخ ووقت السداد:</strong> ${esc(p.paid_at)}</div>
      </div>`
    );
  }

  function printEnrollmentCertificate(profile) {
    openPrintWindow(
      isEn ? 'Enrollment Certificate' : 'إفادة قيد وانتظام طالب',
      `<div class="box">
        <p>تشهد إدارة مدارس رواد الأمراء بأن الطالب / الطالبة <strong>${esc(profile.display_name)}</strong>
        (الرقم الأكاديمي: <strong>${esc(profile.student_code)}</strong>، رقم الهوية: <strong>${esc(profile.national_id || '—')}</strong>)
        مقيد ومنتظم بالدراسة لدينا خلال العام الدراسي <strong>${esc(profile.academic_year || '1447-1448')}</strong>
        في <strong>${esc(profile.class_name || '—')}</strong> (${esc(profile.track === 'international' ? 'المسار الدولي' : 'المسار الأهلي')}).</p>
        <p>وقد أُعطيت له هذه الإفادة بناءً على طلبه لتقديمها للجهات المختصة دون أدنى مسؤولية مالية على المدرسة.</p>
      </div>`
    );
  }

  function printFeeStatement(dos) {
    const p = dos.profile;
    openPrintWindow(
      isEn ? 'Student Fee Statement' : 'كشف حساب الرسوم الدراسية',
      `<div class="box">
        <div><strong>الطالب:</strong> ${esc(p.display_name)} (${esc(p.student_code)}) — <strong>الصف:</strong> ${esc(p.class_name || '—')}</div>
        <div><strong>إجمالي الرسوم المقررة:</strong> ${esc(money(p.total_billed))} | <strong>إجمالي المدفوع:</strong> ${esc(money(p.total_paid))} | <strong>المتبقي:</strong> ${esc(money(p.balance_due))}</div>
      </div>
      <table><thead><tr><th>رقم الفاتورة</th><th>البيان</th><th>الصافي</th><th>المدفوع</th><th>المتبقي</th><th>الاستحقاق</th></tr></thead><tbody>
        ${(dos.invoices || []).filter((i) => i.status !== 'void').map((i) => `<tr><td>${esc(i.invoice_no)}</td><td>${esc(i.title)}</td><td>${esc(money(i.net_amount))}</td><td>${esc(money(i.paid_amount))}</td><td>${esc(money(Math.max(0, Number(i.net_amount) - Number(i.paid_amount))))}</td><td>${esc(i.due_date)}</td></tr>`).join('')}
      </tbody></table>`
    );
  }

  function bindSharedActionButtons() {
    document.querySelectorAll('.btn-open-dossier').forEach((btn) => {
      if (!btn.dataset.bound) {
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => openDossier(btn.dataset.id));
      }
    });
    document.querySelectorAll('.btn-print-receipt').forEach((btn) => {
      if (!btn.dataset.bound) {
        btn.dataset.bound = '1';
        btn.addEventListener('click', () => printReceipt(JSON.parse(btn.dataset.receipt)));
      }
    });
  }

  function bindDebouncedSearch(inputId, btnId, hintId, state, loader) {
    let timer = null;
    const input = document.getElementById(inputId);
    const btn = document.getElementById(btnId);
    if (!input) return;

    function runNow() {
      clearTimeout(timer);
      const raw = input.value.trim();
      if (raw.length > 0 && raw.length < MIN_SEARCH_LEN) {
        setHint(
          hintId,
          isEn ? 'Type at least 2 characters to search...' : 'اكتب حرفين على الأقل لتنفيذ البحث...'
        );
        return;
      }
      if (raw === state.q) {
        setHint(hintId, '');
        return;
      }
      state.q = raw;
      state.page = 1;
      loader();
    }

    input.addEventListener('input', () => {
      clearTimeout(timer);
      const raw = input.value.trim();
      if (raw.length > 0 && raw.length < MIN_SEARCH_LEN) {
        setHint(
          hintId,
          isEn ? 'Type at least 2 characters to search...' : 'اكتب حرفين على الأقل لتنفيذ البحث...'
        );
        return;
      }
      if (raw === state.q) {
        setHint(hintId, '');
        return;
      }
      setHint(
        hintId,
        isEn ? 'Waiting for you to finish typing...' : 'سيتم تنفيذ البحث تلقائياً بعد التوقف عن الكتابة...'
      );
      timer = setTimeout(runNow, SEARCH_DEBOUNCE_MS);
    });

    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        runNow();
      }
    });

    btn?.addEventListener('click', runNow);
  }

  async function loadTariffs() {
    const wrap = document.getElementById('sa-tariffs-wrap');
    if (!wrap) return;
    loadedTabs.tariffs = true;
    try {
      const tariffs = await request('/student-affairs/tariffs');
      lookups.tariffs = tariffs || [];

      const renderTrackGroup = (trackKey, heading) => {
        const rows = tariffs.filter((t) => t.track === trackKey);
        if (!rows.length) return '';
        return `
          <h3 style="margin:0.5rem 0 0.75rem;">${esc(heading)}</h3>
          <div class="rao-table-wrap" style="margin-bottom:1.5rem;">
            <table class="rao-table">
              <thead>
                <tr>
                  <th>${isEn ? 'Stage' : 'المرحلة'}</th>
                  <th>${isEn ? 'Tuition (SAR)' : 'الرسوم الدراسية'}</th>
                  <th>${isEn ? 'Bus 1-Way' : 'الباص (اتجاه واحد)'}</th>
                  <th>${isEn ? 'Bus Round-Trip' : 'الباص (ذهاب وعودة)'}</th>
                  <th>${isEn ? 'Books' : 'الكتب'}</th>
                  <th>${isEn ? 'Uniform' : 'الزي'}</th>
                  <th>${isEn ? 'Sibling Disc %' : 'خصم الأخوة %'}</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                ${rows.map((t) => `<tr data-tariff-row="${t.id}">
                  <td><strong>${esc(isEn ? t.stage_label_en : t.stage_label_ar)}</strong><br><small style="color:var(--ink-muted);">${esc(t.academic_year)}</small></td>
                  <td><input type="number" step="0.01" min="0" class="rao-tariff-input tabular-nums" data-field="tuition_fee" value="${esc(t.tuition_fee)}"></td>
                  <td><input type="number" step="0.01" min="0" class="rao-tariff-input tabular-nums" data-field="bus_one_way_fee" value="${esc(t.bus_one_way_fee)}"></td>
                  <td><input type="number" step="0.01" min="0" class="rao-tariff-input tabular-nums" data-field="bus_round_trip_fee" value="${esc(t.bus_round_trip_fee)}"></td>
                  <td><input type="number" step="0.01" min="0" class="rao-tariff-input tabular-nums" data-field="books_fee" value="${esc(t.books_fee)}"></td>
                  <td><input type="number" step="0.01" min="0" class="rao-tariff-input tabular-nums" data-field="uniform_fee" value="${esc(t.uniform_fee)}"></td>
                  <td><input type="number" step="0.1" min="0" max="100" class="rao-tariff-input tabular-nums" data-field="sibling_discount_pct" value="${esc(t.sibling_discount_pct)}"></td>
                  <td><button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-save-tariff" data-id="${t.id}">${isEn ? 'Save' : 'حفظ'}</button></td>
                </tr>`).join('')}
              </tbody>
            </table>
          </div>
        `;
      };

      wrap.innerHTML =
        renderTrackGroup('national', isEn ? 'National Track (Arabic)' : 'المسار الأهلي (العربي)') +
        renderTrackGroup('international', isEn ? 'International Track (EN)' : 'المسار الدولي (International)');

      wrap.querySelectorAll('.btn-save-tariff').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const id = btn.dataset.id;
          const tr = wrap.querySelector(`tr[data-tariff-row="${id}"]`);
          if (!tr) return;
          const payload = {};
          tr.querySelectorAll('.rao-tariff-input').forEach((inp) => {
            payload[inp.dataset.field] = inp.value;
          });
          try {
            const updated = await request(`/student-affairs/tariffs/${id}`, 'PUT', payload);
            lookups.tariffs = lookups.tariffs.map((item) => (Number(item.id) === Number(id) ? updated : item));
            toast(isEn ? 'Tariff saved' : 'تم حفظ تعديل لائحة الرسوم بنجاح');
          } catch (err) {
            toast(err.message, true);
          }
        });
      });
    } catch (err) {
      toast(err.message, true);
    }
  }

  function openAutoBillClassModal() {
    openModal(
      isEn ? 'Auto-Bill Class by Stage & Bus Plans' : 'احتساب وإصدار الرسوم التلقائية لفصل كامل',
      `<form id="form-sa-auto-bill-class" style="display:grid;gap:0.85rem;">
        <div class="rao-field">
          <label class="rao-label">${isEn ? 'Target Class' : 'الفصل الدراسي المستهدف'}</label>
          <select name="class_id" class="rao-select" required>${lookups.classes.map((c) => `<option value="${c.id}">${esc(c.name)}</option>`).join('')}</select>
        </div>
        <div id="sa-batch-tariff-preview"></div>
        <div class="rao-check-row">
          <label class="rao-check-label"><input type="checkbox" name="include_books" value="1"> <span>${isEn ? 'Include Books Fee' : '+ إضافة رسوم الكتب'}</span></label>
          <label class="rao-check-label"><input type="checkbox" name="include_uniform" value="1"> <span>${isEn ? 'Include Uniform Fee' : '+ إضافة رسوم الزي'}</span></label>
          <label class="rao-check-label"><input type="checkbox" name="update_unpaid" value="1" checked> <span>${isEn ? 'Update existing unpaid invoices' : 'تحديث الفواتير غير المدفوعة'}</span></label>
        </div>
        <button class="rao-btn rao-btn-primary" type="submit">${isEn ? 'Run Auto-Billing for Class' : 'تنفيذ الفوترة التلقائية للفصل'}</button>
      </form>`
    );

    const form = document.getElementById('form-sa-auto-bill-class');
    const prevEl = document.getElementById('sa-batch-tariff-preview');
    function updateClassPreview() {
      const cls = (lookups.classes || []).find((c) => Number(c.id) === Number(form.elements.class_id.value));
      const stage = inferStageKey(cls);
      const t = (lookups.tariffs || []).find((x) => x.track === (cls?.track || 'national') && x.stage_key === stage);
      if (!t || !prevEl) return;
      prevEl.innerHTML = `<div class="rao-fee-preview-box">
        <div class="rao-fee-preview-title">${esc(cls.track === 'international' ? t.stage_label_en : t.stage_label_ar)}</div>
        <div class="rao-fee-preview-row"><span>${isEn ? 'Tuition' : 'الرسوم الدراسية'}</span><strong class="tabular-nums">${esc(money(t.tuition_fee))}</strong></div>
        <div class="rao-fee-preview-row"><span>${isEn ? 'Bus (1-Way / Round-Trip)' : 'الحافلة (اتجاه واحد / ذهاب وعودة)'}</span><strong class="tabular-nums">${esc(money(t.bus_one_way_fee))} / ${esc(money(t.bus_round_trip_fee))}</strong></div>
        <div class="rao-fee-preview-row"><span>${isEn ? 'Auto Sibling Discount' : 'خصم الأخوة التلقائي'}</span><strong>${esc(t.sibling_discount_pct)}%</strong></div>
      </div>`;
    }
    form.elements.class_id?.addEventListener('change', updateClassPreview);
    updateClassPreview();

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (setSubmitting(form, true)) return;
      try {
        const res = await request(`/student-affairs/classes/${form.elements.class_id.value}/auto-bill`, 'POST', {
          include_books: form.elements.include_books.checked,
          include_uniform: form.elements.include_uniform.checked,
          update_unpaid: form.elements.update_unpaid.checked
        });
        closeModal();
        toast(
          isEn
            ? `Processed ${res.students_processed} student(s): ${res.created_count} created, ${res.updated_count} updated`
            : `تمت معالجة ${res.students_processed} طالب: ${res.created_count} فاتورة جديدة، ${res.updated_count} محدثة`
        );
        if (res.notices && res.notices.length) toast(res.notices[0], true);
        invalidateClientCaches(true);
      } catch (err) {
        toast(err.message, true);
      } finally {
        setSubmitting(form, false);
      }
    });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    await loadLookups();
    loadedTabs.overview = true;
    loadOverview();

    window.addEventListener('rowad:tabChanged', (e) => {
      const tab = e.detail?.tab;
      if (tab === 'directory' && !loadedTabs.directory) loadDirectory();
      if (tab === 'fees' && !loadedTabs.fees) loadInvoices();
      if (tab === 'tariffs' && !loadedTabs.tariffs) loadTariffs();
      if (tab === 'admissions' && !loadedTabs.admissions) loadAdmissions();
    });

    document.getElementById('btn-sa-new-student')?.addEventListener('click', () => openEnrollStudentModal());
    document.getElementById('btn-sa-add-student-dir')?.addEventListener('click', () => openEnrollStudentModal());
    document.getElementById('btn-sa-new-invoice')?.addEventListener('click', () => openInvoiceModal({ scope: 'student', studentId: 0 }));
    document.getElementById('btn-sa-single-invoice')?.addEventListener('click', () => openInvoiceModal({ scope: 'student', studentId: 0 }));
    document.getElementById('btn-sa-batch-invoice')?.addEventListener('click', () => openInvoiceModal({ scope: 'class', studentId: 0 }));
    document.getElementById('btn-sa-auto-bill-class')?.addEventListener('click', openAutoBillClassModal);
    document.getElementById('btn-sa-tariffs-batch-bill')?.addEventListener('click', openAutoBillClassModal);
    document.getElementById('btn-sa-export-students')?.addEventListener('click', () => {
      if (!lastDirItems.length) {
        toast(isEn ? 'No student rows loaded to export.' : 'لا توجد بيانات طلاب معروضة للتصدير.', true);
        return;
      }
      exportCsv(
        `rowad-students-${new Date().toISOString().slice(0, 10)}.csv`,
        isEn
          ? ['Student Code', 'Full Name', 'National ID', 'Track', 'Class', 'Parent', 'Enrollment', 'Billed', 'Paid', 'Remaining', 'Fee Status']
          : ['الرقم الأكاديمي', 'الاسم الكامل', 'رقم الهوية', 'المسار', 'الصف', 'ولي الأمر', 'القيد', 'المقرر', 'المدفوع', 'المتبقي', 'حالة الرسوم'],
        lastDirItems.map((s) => [
          s.student_code, s.display_name, s.national_id || '', s.track, s.class_name || '', s.parent_name || '',
          s.enrollment_status, s.total_billed, s.total_paid, s.balance_due, s.fee_status
        ])
      );
    });
    document.getElementById('btn-sa-export-invoices')?.addEventListener('click', () => {
      if (!lastInvItems.length) {
        toast(isEn ? 'No invoice rows loaded to export.' : 'لا توجد فواتير معروضة للتصدير.', true);
        return;
      }
      exportCsv(
        `rowad-invoices-${new Date().toISOString().slice(0, 10)}.csv`,
        isEn
          ? ['Invoice No', 'Student Code', 'Student Name', 'Class', 'Title', 'Category', 'Net Amount', 'Paid', 'Remaining', 'Due Date', 'Status']
          : ['رقم الفاتورة', 'الرقم الأكاديمي', 'اسم الطالب', 'الصف', 'البيان', 'البند', 'الصافي', 'المدفوع', 'المتبقي', 'تاريخ الاستحقاق', 'الحالة'],
        lastInvItems.map((i) => [
          i.invoice_no, i.student_code, i.student_name, i.class_name || '', i.title, i.category,
          i.net_amount, i.paid_amount, Math.max(0, Number(i.net_amount) - Number(i.paid_amount)), i.due_date, i.status
        ])
      );
    });
    document.getElementById('btn-sa-jump-search')?.addEventListener('click', () => {
      switchTab('directory');
      closeDossier();
      document.getElementById('sa-search-input')?.focus();
    });

    function openLifecycleModal() {
      const classes = lookups.classes || [];
      if (!classes.length) {
        toast(isEn ? 'No classes available.' : 'لا توجد فصول دراسية متاحة.', 'error');
        return;
      }
      const classOptions = classes
        .map((c) => `<option value="${c.id}">${esc(c.name)} (${esc(c.grade_level || '')})</option>`)
        .join('');

      openModal(
        isEn ? 'Class Promotion & Graduation' : 'ترحيل وتخريج طلاب فصل',
        `<div class="rao-form-grid">
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Action' : 'الإجراء'}</label>
            <select id="lc-action" class="rao-select">
              <option value="promote">${isEn ? 'Promote to Next Class' : 'ترحيل إلى فصل أعلى'}</option>
              <option value="graduate">${isEn ? 'Graduate Class (Alumni)' : 'تخريج طلاب الفصل'}</option>
            </select>
          </div>
          <div class="rao-field">
            <label class="rao-label">${isEn ? 'Source Class' : 'الفصل المصدر'}</label>
            <select id="lc-source-class" class="rao-select">${classOptions}</select>
          </div>
          <div class="rao-field" id="lc-target-wrap">
            <label class="rao-label">${isEn ? 'Target Class' : 'الفصل الهدف'}</label>
            <select id="lc-target-class" class="rao-select">${classOptions}</select>
          </div>
          <div class="rao-field" id="lc-fees-wrap" style="display:flex;align-items:flex-end;">
            <label style="display:flex;align-items:center;gap:0.45rem;font-size:var(--text-xs);cursor:pointer;">
              <input type="checkbox" id="lc-sync-fees">
              <span>${isEn ? 'Generate auto tuition fees for promoted students' : 'إصدار رسوم العام الجديد تلقائياً للطلاب المرحّلين'}</span>
            </label>
          </div>
          <div class="rao-field-full" id="lc-preview-box" style="margin-top:0.25rem;"></div>
          <div class="rao-field-full" style="display:flex;justify-content:flex-end;gap:0.5rem;">
            <button type="button" id="lc-execute-btn" class="rao-btn rao-btn-primary">${isEn ? 'Execute Action' : 'تنفيذ الإجراء'}</button>
          </div>
        </div>`
      );

      const actionEl = document.getElementById('lc-action');
      const srcEl = document.getElementById('lc-source-class');
      const targetWrap = document.getElementById('lc-target-wrap');
      const feesWrap = document.getElementById('lc-fees-wrap');
      const previewBox = document.getElementById('lc-preview-box');
      const execBtn = document.getElementById('lc-execute-btn');

      if (classes.length > 1) {
        document.getElementById('lc-target-class').value = String(classes[1].id);
      }

      function toggleTarget() {
        const isPromote = actionEl.value === 'promote';
        targetWrap.style.display = isPromote ? '' : 'none';
        feesWrap.style.display = isPromote ? 'flex' : 'none';
      }

      async function loadPreview() {
        const cid = Number(srcEl.value || 0);
        if (!cid) return;
        previewBox.innerHTML = `<div style="font-size:var(--text-xs);color:var(--ink-muted);">${esc(isEn ? 'Loading active students...' : 'جارٍ تحميل الطلاب النشطين...')}</div>`;
        try {
          const data = await get(`/student-affairs/classes/${cid}/lifecycle-preview`);
          const list = data.students || [];
          if (!list.length) {
            previewBox.innerHTML = `<div class="rao-badge rao-badge-warning">${esc(isEn ? 'No active students in this class.' : 'لا يوجد طلاب نشطون في هذا الفصل.')}</div>`;
            execBtn.disabled = true;
            return;
          }
          execBtn.disabled = false;
          const warnHtml = data.students_with_balance > 0
            ? `<div style="margin-bottom:0.5rem;padding:0.55rem 0.75rem;border-radius:var(--radius-sm);background:var(--status-warning-soft, #FFF7E6);border:1px solid var(--status-warning, #D97706);font-size:var(--text-xs);">
                <strong>${esc(isEn ? 'Balance Notice:' : 'تنبيه مالي:')}</strong>
                ${esc(isEn ? `${data.students_with_balance} student(s) have unpaid balances totaling ${money(data.total_balance_due)}.` : `يوجد ${data.students_with_balance} طالب/طلاب عليهم رصيد مستحق بإجمالي ${money(data.total_balance_due)} (لن يتم حذف أي سجل مالي).`)}
              </div>`
            : '';
          const rowsHtml = list.map((s) => `
            <label style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.35rem 0.5rem;border-bottom:1px solid var(--border);font-size:var(--text-xs);cursor:pointer;">
              <span style="display:flex;align-items:center;gap:0.45rem;">
                <input type="checkbox" class="lc-stu-cb" value="${s.user_id}" checked>
                <span><strong>${esc(s.display_name)}</strong> (${esc(s.student_code)})</span>
              </span>
              <span>${Number(s.balance_due) > 0 ? `<span class="rao-badge rao-badge-warning">${esc(money(s.balance_due))}</span>` : `<span class="rao-badge rao-badge-success">${esc(isEn ? 'Clear' : 'خالص')}</span>`}</span>
            </label>`).join('');
          previewBox.innerHTML = `${warnHtml}<div style="max-height:220px;overflow-y:auto;border:1px solid var(--border);border-radius:var(--radius-sm);background:var(--surface);">${rowsHtml}</div>`;
        } catch (err) {
          previewBox.innerHTML = `<div class="rao-badge rao-badge-danger">${esc(err.message)}</div>`;
        }
      }

      actionEl.addEventListener('change', toggleTarget);
      srcEl.addEventListener('change', loadPreview);
      toggleTarget();
      loadPreview();

      execBtn.addEventListener('click', async () => {
        const cid = Number(srcEl.value || 0);
        const action = actionEl.value;
        const targetCid = Number(document.getElementById('lc-target-class').value || 0);
        const selectedIds = Array.from(previewBox.querySelectorAll('.lc-stu-cb:checked')).map((cb) => Number(cb.value));
        if (!selectedIds.length) {
          toast(isEn ? 'Select at least one student.' : 'اختر طالباً واحداً على الأقل.', 'error');
          return;
        }
        setSubmitting(execBtn, true, isEn ? 'Processing...' : 'جارٍ التنفيذ...');
        try {
          const res = await post(`/student-affairs/classes/${cid}/lifecycle`, {
            action,
            target_class_id: action === 'promote' ? targetCid : 0,
            sync_auto_fees: action === 'promote' && document.getElementById('lc-sync-fees').checked,
            student_ids: selectedIds
          });
          toast(
            isEn
              ? `Processed ${res.processed_count} student(s) successfully.`
              : `تم تنفيذ الإجراء لعدد ${res.processed_count} طالب/طلاب بنجاح.`,
            'success'
          );
          closeModal();
          await Promise.all([loadOverview(), loadDirectory()]);
        } catch (err) {
          toast(err.message, 'error');
        } finally {
          setSubmitting(execBtn, false);
        }
      });
    }

    document.getElementById('btn-sa-lifecycle')?.addEventListener('click', openLifecycleModal);
    document.getElementById('btn-sa-lifecycle-dir')?.addEventListener('click', openLifecycleModal);

    bindDebouncedSearch('sa-search-input', 'btn-sa-search-now', 'sa-search-hint', dirState, loadDirectory);
    [
      ['sa-filter-track', 'track'],
      ['sa-filter-class', 'class_id'],
      ['sa-filter-status', 'enrollment_status'],
      ['sa-filter-fee', 'fee_status']
    ].forEach(([elId, key]) => {
      document.getElementById(elId)?.addEventListener('change', (e) => {
        dirState[key] = e.target.value;
        dirState.page = 1;
        loadDirectory();
      });
    });

    bindDebouncedSearch('sa-inv-search', 'btn-sa-inv-search-now', 'sa-inv-search-hint', invState, loadInvoices);
    [
      ['sa-inv-status', 'status'],
      ['sa-inv-category', 'category'],
      ['sa-inv-class', 'class_id']
    ].forEach(([elId, key]) => {
      document.getElementById(elId)?.addEventListener('change', (e) => {
        invState[key] = e.target.value;
        invState.page = 1;
        loadInvoices();
      });
    });
  });
})(window);
