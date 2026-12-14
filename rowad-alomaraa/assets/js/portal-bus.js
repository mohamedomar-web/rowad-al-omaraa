/**
 * Mobile-First Bus Supervisor / Driver Portal Controller.
 * Supports Real Browser GPS Broadcast + Ishbiliyah Route Simulator + Boarding Checklist.
 */
(function (window) {
  'use strict';
  const { request, esc, toast, boardingBadge, isEn, renderPaginatedList } = window.RowadAPI;

  let busData = null;
  let passengers = [];
  let tripType = 'morning';
  let passengerPage = 1;
  let passengerQuery = '';
  let gpsWatchId = null;
  let simInterval = null;
  let simIdx = 0;
  let driverMap = null;
  let driverMarker = null;

  function updateMapMarker(lat, lng) {
    if (!window.L) return;
    const el = document.getElementById('driver-bus-map');
    if (!el) return;
    if (!driverMap) {
      driverMap = window.L.map(el).setView([lat, lng], 14);
      window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(driverMap);
      const pts = (busData?.waypoints || []).map((w) => [Number(w.lat), Number(w.lng)]);
      if (pts.length > 1) {
        window.L.polyline(pts, { color: '#0C7177', weight: 4 }).addTo(driverMap);
      }
    }
    if (!driverMarker) {
      driverMarker = window.L.marker([lat, lng]).addTo(driverMap);
    } else {
      driverMarker.setLatLng([lat, lng]);
    }
    driverMap.panTo([lat, lng]);
  }

  function tripStatusLabel(st) {
    const map = {
      idle: isEn ? 'Idle / Parked' : 'متوقفة حالياً',
      active_morning: isEn ? 'Morning Trip Active' : 'رحلة الصباح نشطة',
      active_afternoon: isEn ? 'Afternoon Return Active' : 'رحلة العودة نشطة'
    };
    return map[st] || st;
  }

  function busPlanBadgeText(plan) {
    const map = {
      one_way_morning: isEn ? 'Morning Only' : 'ذهاب فقط',
      one_way_afternoon: isEn ? 'Afternoon Only' : 'عودة فقط',
      round_trip: isEn ? 'Round-Trip' : 'ذهاب وعودة'
    };
    return map[plan] || '';
  }

  function syncTripControls(status) {
    const isIdle = !status || status === 'idle';
    const bMorn = document.getElementById('btn-start-morning');
    const bAft = document.getElementById('btn-start-afternoon');
    const bGps = document.getElementById('btn-toggle-gps');
    const bEnd = document.getElementById('btn-end-trip');
    if (bMorn) bMorn.style.display = isIdle ? '' : 'none';
    if (bAft) bAft.style.display = isIdle ? '' : 'none';
    if (bGps) bGps.style.display = isIdle ? 'none' : '';
    if (bEnd) bEnd.style.display = isIdle ? 'none' : '';
  }

  async function loadMyBus() {
    try {
      const data = await request('/buses/my-bus');
      busData = data.bus;
      passengers = data.passengers || [];
      tripType = data.trip_type || 'morning';

      const hdr = document.getElementById('bus-driver-header');
      if (!busData) {
        hdr.innerHTML = `<div class="rao-empty">${isEn ? 'No bus assigned to this driver account.' : 'لا توجد حافلة مسندة لهذا الحساب.'}</div>`;
        return;
      }

      hdr.innerHTML = `
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Bus Number' : 'رقم الحافلة'}</span><strong class="rao-kpi-value">${esc(busData.bus_number)}</strong><span class="rao-kpi-sub">${esc(busData.plate_number)}</span></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Assigned Route' : 'خط السير'}</span><strong class="rao-kpi-value" style="font-size:1.1rem;">${esc(busData.route_name)}</strong></div>
        <div class="rao-kpi"><span class="rao-kpi-label">${isEn ? 'Trip Status' : 'حالة الرحلة'}</span><strong class="rao-kpi-value" style="font-size:1.15rem;color:${busData.status === 'idle' ? 'var(--ink-secondary)' : 'var(--status-success)'};">${esc(tripStatusLabel(busData.status))}</strong></div>
      `;

      syncTripControls(busData.status);
      renderPassengers();
      updateMapMarker(Number(busData.current_lat || 24.7905), Number(busData.current_lng || 46.7845));
    } catch (err) {
      toast(err.message, true);
    }
  }

  function renderPassengers() {
    const wrap = document.getElementById('bus-passengers-list');
    const counterEl = document.getElementById('bus-boarded-counter');
    if (counterEl) {
      const done = passengers.filter((p) => p.event_status === 'boarded' || p.event_status === 'dropped_off').length;
      counterEl.textContent = passengers.length
        ? (isEn ? `Boarded / Safe: ${done} / ${passengers.length}` : `الركاب: ${done} من ${passengers.length}`)
        : '';
    }
    if (!wrap) return;
    if (!passengers.length) {
      wrap.innerHTML = `<div class="rao-empty">${isEn ? 'No students scheduled for this trip.' : 'لا يوجد طلاب مجدولون لهذه الرحلة.'}</div>`;
      return;
    }

    let searchEl = document.getElementById('bus-passenger-search');
    let listBox = document.getElementById('bus-passengers-items');
    if (!searchEl || !listBox) {
      wrap.innerHTML = `
        <div class="rao-filter-bar" style="margin-bottom:0.85rem;">
          <input id="bus-passenger-search" type="search" class="rao-input" value="${esc(passengerQuery)}" placeholder="${esc(isEn ? 'Search student name, class, or stop...' : 'ابحث باسم الطالب أو الفصل أو المحطة...')}">
        </div>
        <div id="bus-passengers-items"></div>
      `;
      searchEl = document.getElementById('bus-passenger-search');
      listBox = document.getElementById('bus-passengers-items');
      searchEl?.addEventListener('input', (e) => {
        passengerQuery = (e.target.value || '').trim().toLowerCase();
        passengerPage = 1;
        drawPassengerPage();
      });
    }

    function drawPassengerPage() {
      const filtered = passengers.filter((p) => {
        if (!passengerQuery) return true;
        return `${p.student_name || ''} ${p.class_name || ''} ${p.bus_stop_name || ''}`.toLowerCase().includes(passengerQuery);
      });

      const pgCtrl = renderPaginatedList(listBox, filtered, {
        perPage: 10,
        page: passengerPage,
        emptyHtml: `<div class="rao-empty">${esc(isEn ? 'No matching students.' : 'لا يوجد طلاب مطابقون للبحث.')}</div>`,
        onPageChange: (nextP) => {
          passengerPage = nextP;
        },
        renderItems: (pageItems) => `<div style="display:grid;gap:0.75rem;">${pageItems
          .map((p) => {
            const planTxt = busPlanBadgeText(p.bus_plan);
            return `<div class="rao-panel" style="padding:0.9rem 1rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
              <div>
                <strong>${esc(p.student_name)}</strong> ${boardingBadge(p.event_status)} ${planTxt ? `<span class="rao-badge">${esc(planTxt)}</span>` : ''}
                <div style="font-size:0.8rem;color:var(--ink-muted);margin-top:0.2rem;">${esc(p.class_name || '')} · ${esc(p.bus_stop_name || '')}</div>
              </div>
              <div style="display:flex;gap:0.45rem;flex-wrap:wrap;">
                <button type="button" class="rao-btn rao-btn-primary rao-btn-sm btn-board" data-sid="${p.student_user_id}" data-status="boarded">${isEn ? 'Boarded' : 'ركب الباص'}</button>
                <button type="button" class="rao-btn rao-btn-gold rao-btn-sm btn-board" data-sid="${p.student_user_id}" data-status="dropped_off">${isEn ? 'Dropped Off' : 'نزل بأمان'}</button>
                <button type="button" class="rao-btn rao-btn-ghost rao-btn-sm btn-board" data-sid="${p.student_user_id}" data-status="absent">${isEn ? 'Absent' : 'غائب'}</button>
              </div>
            </div>`;
          })
          .join('')}</div>`,
        onAfterRender: (el) => {
          el.querySelectorAll('.btn-board').forEach((btn) => {
            btn.addEventListener('click', async () => {
              if (!busData) return;
              await request(`/buses/${busData.id}/boarding`, 'POST', {
                student_user_id: Number(btn.dataset.sid),
                trip_type: tripType,
                event_status: btn.dataset.status
              });
              toast(isEn ? 'Boarding updated' : 'تم تحديث حالة الطالب');
              loadMyBus();
            });
          });
        }
      });
      passengerPage = pgCtrl.getPage();
    }

    drawPassengerPage();
  }

  async function setTrip(status) {
    if (!busData) return;
    await request(`/buses/${busData.id}/trip`, 'POST', { status });
    toast(isEn ? 'Trip status updated' : 'تم تحديث حالة الرحلة');
    loadMyBus();
  }

  function toggleRealGPS() {
    if (!busData || !navigator.geolocation) {
      toast(isEn ? 'GPS unavailable in this browser' : 'خاصية GPS غير متاحة في المتصفح', true);
      return;
    }
    const badge = document.getElementById('bus-gps-state');
    if (gpsWatchId !== null) {
      navigator.geolocation.clearWatch(gpsWatchId);
      gpsWatchId = null;
      if (badge) badge.textContent = isEn ? 'GPS Paused' : 'تم إيقاف GPS';
      return;
    }

    if (simInterval) toggleSimulator();
    if (badge) badge.textContent = isEn ? 'Live GPS Broadcasting' : 'يبث GPS حي الآن';
    let lastGpsSentAt = 0;
    gpsWatchId = navigator.geolocation.watchPosition(
      async (pos) => {
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        const speed = pos.coords.speed ? Math.round(pos.coords.speed * 3.6) : 32;
        updateMapMarker(lat, lng);
        const now = Date.now();
        if (now - lastGpsSentAt < 6000) return;
        lastGpsSentAt = now;
        try {
          await request(`/buses/${busData.id}/location`, 'POST', { lat, lng, speed, heading: 0 });
        } catch (err) {
          toast(err.message, true);
        }
      },
      () => toast(isEn ? 'Location permission denied' : 'يرجى السماح بالوصول للموقع الجغرافي', true),
      { enableHighAccuracy: true, maximumAge: 3000 }
    );
  }

  function toggleSimulator() {
    if (!busData) return;
    const badge = document.getElementById('bus-gps-state');
    if (simInterval) {
      clearInterval(simInterval);
      simInterval = null;
      if (badge) badge.textContent = isEn ? 'Simulator Stopped' : 'توقفت المحاكاة';
      return;
    }

    const pts = busData.waypoints && busData.waypoints.length
      ? busData.waypoints
      : [
          { lat: 24.7905, lng: 46.7845 },
          { lat: 24.7942, lng: 46.7798 },
          { lat: 24.7988, lng: 46.7745 },
          { lat: 24.8035, lng: 46.7690 },
          { lat: 24.8078, lng: 46.7762 }
        ];

    if (badge) badge.textContent = isEn ? 'Simulating Route (5s)' : 'محاكاة المسار جارية';
    toast(isEn ? 'Route simulation started — check Parent Portal map!' : 'بدأت محاكاة المسار — افتح بوابة ولي الأمر لمشاهدة الحركة!');

    simInterval = setInterval(async () => {
      if (document.hidden) return;
      const p = pts[simIdx % pts.length];
      simIdx++;
      try {
        await request(`/buses/${busData.id}/location`, 'POST', {
          lat: Number(p.lat),
          lng: Number(p.lng),
          speed: 42,
          heading: 60
        });
        updateMapMarker(Number(p.lat), Number(p.lng));
      } catch (err) {
        toast(err.message, true);
      }
    }, 5000);
  }

  window.addEventListener('rowad:tabChanged', (e) => {
    if (e.detail?.tab === 'map' && driverMap) {
      setTimeout(() => driverMap.invalidateSize(), 150);
    }
  });

  document.addEventListener('DOMContentLoaded', () => {
    loadMyBus();
    document.getElementById('btn-start-morning')?.addEventListener('click', () => setTrip('active_morning'));
    document.getElementById('btn-start-afternoon')?.addEventListener('click', () => setTrip('active_afternoon'));
    document.getElementById('btn-end-trip')?.addEventListener('click', () => setTrip('idle'));
    document.getElementById('btn-toggle-gps')?.addEventListener('click', toggleRealGPS);
    document.getElementById('btn-toggle-sim')?.addEventListener('click', toggleSimulator);
  });
})(window);
