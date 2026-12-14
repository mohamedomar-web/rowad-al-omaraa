/**
 * Public Website Interactive Controls: Hero Slider & Responsive Mobile Header Menu.
 */
(function (window) {
  'use strict';

  function initHeroSliders() {
    document.querySelectorAll('[data-hero-slider]').forEach((slider) => {
      const slides = Array.from(slider.querySelectorAll('.rao-hero-slide'));
      const dots = Array.from(slider.querySelectorAll('.rao-slider-dot'));
      const prevBtn = slider.querySelector('[data-slider-prev]');
      const nextBtn = slider.querySelector('[data-slider-next]');
      if (slides.length <= 1) return;

      let current = Math.max(0, slides.findIndex((s) => s.classList.contains('is-active')));
      let timer = null;

      function goTo(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => {
          const active = i === current;
          slide.classList.toggle('is-active', active);
          slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        });
        dots.forEach((dot, i) => {
          dot.classList.toggle('is-active', i === current);
          dot.setAttribute('aria-current', i === current ? 'true' : 'false');
        });
      }

      function startAuto() {
        stopAuto();
        timer = setInterval(() => goTo(current + 1), 6000);
      }

      function stopAuto() {
        if (timer) {
          clearInterval(timer);
          timer = null;
        }
      }

      prevBtn?.addEventListener('click', () => {
        goTo(current - 1);
        startAuto();
      });

      nextBtn?.addEventListener('click', () => {
        goTo(current + 1);
        startAuto();
      });

      dots.forEach((dot, idx) => {
        dot.addEventListener('click', () => {
          goTo(idx);
          startAuto();
        });
      });

      slider.addEventListener('mouseenter', stopAuto);
      slider.addEventListener('mouseleave', startAuto);
      slider.addEventListener('focusin', stopAuto);
      slider.addEventListener('focusout', startAuto);

      // Touch swipe support.
      let touchStartX = 0;
      slider.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].clientX;
      }, { passive: true });
      slider.addEventListener('touchend', (e) => {
        const diff = e.changedTouches[0].clientX - touchStartX;
        if (Math.abs(diff) > 45) {
          const isRtl = document.documentElement.dir === 'rtl';
          const forward = isRtl ? diff > 0 : diff < 0;
          goTo(current + (forward ? 1 : -1));
          startAuto();
        }
      }, { passive: true });

      goTo(current);
      startAuto();
    });
  }

  function initMobileNav() {
    const btn = document.getElementById('rao-public-menu-toggle');
    const drawer = document.getElementById('rao-public-mobile-nav');
    if (!btn || !drawer) return;

    btn.addEventListener('click', () => {
      const open = drawer.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    drawer.querySelectorAll('a').forEach((a) => {
      a.addEventListener('click', () => {
        drawer.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
      });
    });
  }

  function initNavDropdowns() {
    const dropdowns = Array.from(document.querySelectorAll('[data-nav-dropdown]'));
    if (!dropdowns.length) return;

    function closeAll(except) {
      dropdowns.forEach((dd) => {
        if (dd === except) return;
        dd.classList.remove('is-open', 'is-closed');
        const trigger = dd.querySelector('.rao-nav-trigger');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
      });
    }

    dropdowns.forEach((dd) => {
      const trigger = dd.querySelector('.rao-nav-trigger');
      if (!trigger) return;

      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (dd.classList.contains('is-open')) {
          dd.classList.remove('is-open');
          dd.classList.add('is-closed');
          trigger.setAttribute('aria-expanded', 'false');
          trigger.blur();
        } else {
          closeAll(dd);
          dd.classList.remove('is-closed');
          dd.classList.add('is-open');
          trigger.setAttribute('aria-expanded', 'true');
        }
      });

      dd.addEventListener('mouseleave', () => {
        dd.classList.remove('is-closed');
      });
    });

    document.addEventListener('click', (e) => {
      if (!e.target.closest('[data-nav-dropdown]')) {
        closeAll(null);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape') return;
      const activeDropdown = dropdowns.find(
        (dd) => dd.classList.contains('is-open') || dd.contains(document.activeElement)
      );
      closeAll(null);
      const trigger = activeDropdown?.querySelector('.rao-nav-trigger');
      if (trigger) {
        trigger.focus();
      } else if (document.activeElement && document.activeElement.closest('[data-nav-dropdown]')) {
        document.activeElement.blur();
      }
    });
  }

  function escHtml(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function initPublicForms() {
    document.querySelectorAll('[data-rowad-form]').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const cfg = window.ROWAD_PUBLIC || { restUrl: '/wp-json/rowad/v1', nonce: '', track: 'national' };
        const btn = form.querySelector('button[type="submit"]');
        const out = form.parentElement.querySelector('[data-form-result]');
        const formType = form.getAttribute('data-rowad-form') || 'contact';
        const isEn = cfg.track === 'international';

        const fd = new FormData(form);
        const fields = {};
        for (const [k, v] of fd.entries()) {
          if (fields[k]) {
            fields[k] = Array.isArray(fields[k]) ? [...fields[k], v] : [fields[k], v];
          } else {
            fields[k] = v;
          }
        }

        const payload = {
          form_type: formType,
          track: cfg.track || 'national',
          applicant_name: String(fd.get('applicant_name') || fd.get('name_ar') || fd.get('name') || ''),
          phone: String(fd.get('phone') || ''),
          email: String(fd.get('email') || ''),
          fields
        };

        if (btn) btn.disabled = true;
        try {
          const res = await fetch(cfg.restUrl + '/public/submission', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-WP-Nonce': cfg.nonce || ''
            },
            body: JSON.stringify(payload)
          });
          const data = await res.json();
          if (!res.ok) throw new Error(data.message || 'Submission failed');

          if (out) {
            out.style.display = 'block';
            out.innerHTML = `
              <div class="rao-reg-receipt">
                <h3 style="color:var(--status-success);margin-bottom:0.5rem;">
                  ${isEn ? 'Submitted Successfully — Registration Reference' : 'تم إرسال البيانات بنجاح — رقم التسجيل المرجعي'}
                </h3>
                <p style="font-size:1.25rem;font-weight:800;margin-bottom:0.6rem;" class="tabular-nums">${escHtml(data.ref_code)}</p>
                <p style="font-size:0.9rem;margin-bottom:0.9rem;">
                  ${
                    isEn
                      ? 'Please print this confirmation and bring the required documents with your registration number to the Admissions Department.'
                      : 'يرجى طباعة هذا النموذج والاحتفاظ برقم التسجيل عند التوجه لقسم القبول والتسجيل مع المستندات المطلوبة.'
                  }
                </p>
                <button type="button" class="rao-btn rao-btn-primary rao-btn-sm rao-no-print" onclick="window.print()">
                  ${isEn ? 'Print Form' : 'طباعة النموذج'}
                </button>
              </div>
            `;
          }
          form.reset();
        } catch (err) {
          if (out) {
            out.style.display = 'block';
            out.innerHTML = `<div class="rao-badge rao-badge-danger" style="padding:0.75rem 1rem;">${escHtml(err.message)}</div>`;
          }
        } finally {
          if (btn) btn.disabled = false;
        }
      });
    });
  }

  function initDecorParallax() {
    if (window.innerWidth < 1024) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const items = Array.from(document.querySelectorAll('[data-parallax-speed]'));
    if (!items.length) return;

    let rafPending = false;
    let lastX = 0.5;
    let lastY = 0.5;

    function updatePositions() {
      rafPending = false;
      const dx = lastX - 0.5;
      const dy = lastY - 0.5;
      items.forEach((el) => {
        const speed = Number(el.getAttribute('data-parallax-speed') || 15);
        el.style.setProperty('--rao-px', `${(dx * speed).toFixed(1)}px`);
        el.style.setProperty('--rao-py', `${(dy * speed).toFixed(1)}px`);
      });
    }

    window.addEventListener(
      'mousemove',
      (e) => {
        lastX = e.clientX / (window.innerWidth || 1);
        lastY = e.clientY / (window.innerHeight || 1);
        if (!rafPending) {
          rafPending = true;
          window.requestAnimationFrame(updatePositions);
        }
      },
      { passive: true }
    );
  }

  function initScrollReveals() {
    if (!('IntersectionObserver' in window)) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const gridSelectors = [
      'main .rao-feature-grid > .rao-feature-box',
      'main .rao-kpi-grid > .rao-kpi',
      'main .rao-folio-grid > .rao-folio-cell',
      'main .rao-gallery-mosaic > .rao-gallery-tile',
      'main .rao-news-grid > .rao-news-card',
      'main .rao-portal-list > .rao-portal-row'
    ];
    const singleSelectors = [
      'main .rao-section-head',
      'main .rao-illus-split > *',
      'main .rao-panel',
      'main .rao-spotlight-split > *',
      'main .rao-inquiry-strip .rao-container',
      'main [data-reveal]'
    ];

    const targets = new Map();
    const viewThreshold = (window.innerHeight || 800) * 0.92;

    const consider = (el, delayMs) => {
      if (!el || targets.has(el)) return;
      if (el.classList.contains('rao-pillar-card')) return;
      if (el.closest('.rao-hero-slider, .rao-page-banner')) return;
      const rect = el.getBoundingClientRect();
      if (rect.top < viewThreshold) return;
      targets.set(el, delayMs);
    };

    gridSelectors.forEach((sel) => {
      const parentMap = new Map();
      document.querySelectorAll(sel).forEach((el) => {
        const parent = el.parentElement;
        const idx = parentMap.get(parent) || 0;
        parentMap.set(parent, idx + 1);
        const explicit = el.getAttribute('data-reveal-delay');
        const delayMs = explicit !== null ? Number(explicit) || 0 : Math.min(idx, 5) * 70;
        consider(el, delayMs);
      });
    });

    document.querySelectorAll(singleSelectors.join(', ')).forEach((el) => {
      const explicit = el.getAttribute('data-reveal-delay');
      consider(el, explicit !== null ? Number(explicit) || 0 : 0);
    });

    if (!targets.size) return;

    targets.forEach((delayMs, el) => {
      if (delayMs > 0) {
        el.style.setProperty('--rao-reveal-delay', `${delayMs}ms`);
      }
      el.classList.add('rao-reveal');
    });

    const cleanupReveal = (el) => {
      el.classList.remove('rao-reveal', 'is-revealed');
      el.style.removeProperty('--rao-reveal-delay');
    };

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          observer.unobserve(el);
          const delayMs = targets.get(el) || 0;
          el.classList.add('is-revealed');
          let cleaned = false;
          const onEnd = (ev) => {
            if (ev.target === el && (ev.propertyName === 'transform' || ev.propertyName === 'opacity')) {
              finish();
            }
          };
          const finish = () => {
            if (cleaned) return;
            cleaned = true;
            el.removeEventListener('transitionend', onEnd);
            cleanupReveal(el);
          };
          el.addEventListener('transitionend', onEnd);
          setTimeout(finish, delayMs + 650);
        });
      },
      { root: null, rootMargin: '0px 0px -6% 0px', threshold: 0.06 }
    );

    targets.forEach((_delayMs, el) => observer.observe(el));
  }

  function initPillarCards() {
    const grids = Array.from(document.querySelectorAll('[data-pillar-stagger]'));
    if (!grids.length) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    grids.forEach((grid) => {
      grid.classList.add('is-anim-ready');
      let revealed = false;

      const revealGrid = () => {
        if (revealed) return;
        revealed = true;
        window.requestAnimationFrame(() => {
          window.requestAnimationFrame(() => {
            grid.classList.add('is-visible');
            setTimeout(() => grid.classList.add('is-settled'), 850);
          });
        });
      };

      if ('IntersectionObserver' in window) {
        const obs = new IntersectionObserver(
          (entries) => {
            entries.forEach((entry) => {
              if (entry.isIntersecting) {
                obs.unobserve(entry.target);
                revealGrid();
              }
            });
          },
          { threshold: 0.12, rootMargin: '0px 0px -4% 0px' }
        );
        obs.observe(grid);
      } else {
        revealGrid();
      }

      if (!canHover) {
        const cards = Array.from(grid.querySelectorAll('.rao-pillar-card'));
        cards.forEach((card) => {
          card.addEventListener('click', () => {
            const wasActive = card.classList.contains('is-active');
            cards.forEach((c) => c.classList.remove('is-active'));
            if (!wasActive) card.classList.add('is-active');
          });
        });
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initHeroSliders();
    initMobileNav();
    initNavDropdowns();
    initPublicForms();
    initDecorParallax();
    initScrollReveals();
    initPillarCards();
  });
})(window);
