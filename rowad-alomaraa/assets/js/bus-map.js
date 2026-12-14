/**
 * Leaflet Live Bus Map & Telemetry Poller for Parent Portal.
 */
(function (window) {
  'use strict';
  const { request, esc, boardingBadge, isEn } = window.RowadAPI;

  let map = null;
  let busMarker = null;
  let routeLayer = null;
  let stopMarkers = [];
  let pollTimer = null;
  let activeStudentId = null;
  let currentBusStatus = 'idle';
  let isAssigned = false;

  function updateBadgeText(text) {
    const badge = document.getElementById('parent-bus-live-badge');
    if (badge) badge.textContent = text;
  }

  function shouldPoll() {
    const busPane = document.getElementById('tab-bus');
    return Boolean(activeStudentId && !document.hidden && isAssigned && busPane && busPane.classList.contains('is-active'));
  }

  function clearPoll() {
    if (pollTimer) {
      clearTimeout(pollTimer);
      pollTimer = null;
    }
  }

  function scheduleNextPoll() {
    clearPoll();
    if (!shouldPoll()) {
      updateBadgeText(isEn ? 'Paused (open tab to track)' : 'متوقف مؤقتاً (افتح تبويب التتبع)');
      return;
    }
    const isMoving = currentBusStatus === 'active_morning' || currentBusStatus === 'active_afternoon';
    const interval = isMoving ? 5000 : 30000;
    updateBadgeText(
      isMoving
        ? (isEn ? 'Live (every 5s)' : 'بث مباشر كل ٥ ثوانٍ')
        : (isEn ? 'Bus Idle (checking every 30s)' : 'الحافلة متوقفة — فحص كل ٣٠ ثانية')
    );
    pollTimer = setTimeout(refreshBus, interval);
  }

  function ensureMap(containerId, centerLat, centerLng) {
    if (!window.L) return null;
    const el = document.getElementById(containerId);
    if (!el) return null;

    if (!map) {
      map = window.L.map(el).setView([centerLat, centerLng], 14);
      window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
      }).addTo(map);
    } else {
      map.invalidateSize();
    }
    return map;
  }

  async function refreshBus() {
    if (!activeStudentId) return;
    const hud = document.getElementById('parent-bus-hud');
    if (!hud) return;

    try {
      const data = await request(`/buses/student/${activeStudentId}/live`);
      if (!data.assigned || !data.bus) {
        isAssigned = false;
        currentBusStatus = 'idle';
        clearPoll();
        updateBadgeText(isEn ? 'Not Assigned' : 'غير مسجل');
        hud.innerHTML = `<div class="rao-empty">${isEn ? 'No school bus assigned to this student.' : 'لم يتم تسجيل هذا الطالب في خدمة النقل المدرسي.'}</div>`;
        return;
      }

      isAssigned = true;
      const bus = data.bus;
      currentBusStatus = bus.status || 'idle';
      const lat = Number(bus.current_lat || 24.7905);
      const lng = Number(bus.current_lng || 46.7845);
      const boarding = data.boarding || { event_status: 'waiting' };

      const tripLabel =
        bus.status === 'active_morning'
          ? isEn ? 'Active Morning Route' : 'رحلة صباحية نشطة'
          : bus.status === 'active_afternoon'
          ? isEn ? 'Active Afternoon Route' : 'رحلة العودة نشطة'
          : isEn ? 'Parked / Idle' : 'الحافلة متوقفة';

      hud.innerHTML = `
        <div class="rao-panel" style="padding:1rem;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
            <strong>${esc(bus.bus_number)} (${esc(bus.plate_number)})</strong>
            ${boardingBadge(boarding.event_status)}
          </div>
          <div style="display:grid;gap:0.45rem;font-size:0.85rem;color:var(--ink-secondary);" class="tabular-nums">
            <div><strong>${isEn ? 'Route:' : 'خط السير:'}</strong> ${esc(bus.route_name)}</div>
            <div><strong>${isEn ? 'Trip Status:' : 'حالة الرحلة:'}</strong> ${esc(tripLabel)}</div>
            <div><strong>${isEn ? 'Speed:' : 'السرعة الحالية:'}</strong> ${esc(bus.current_speed)} km/h</div>
            <div><strong>${isEn ? 'Driver:' : 'المشرف/السائق:'}</strong> ${esc(bus.driver_name)} (${esc(bus.driver_phone)})</div>
            <div><strong>${isEn ? 'Stop:' : 'محطة الطالب:'}</strong> ${esc(data.student_stop?.name || '—')}</div>
            <div><strong>${isEn ? 'Last GPS Ping:' : 'آخر تحديث:'}</strong> ${esc(bus.last_updated_at || '—')}</div>
          </div>
        </div>
      `;

      const m = ensureMap('parent-bus-map', lat, lng);
      if (!m) return;

      if (routeLayer) m.removeLayer(routeLayer);
      stopMarkers.forEach((mk) => m.removeLayer(mk));
      stopMarkers = [];

      const pts = (bus.waypoints || []).map((w) => [Number(w.lat), Number(w.lng)]);
      if (pts.length > 1) {
        routeLayer = window.L.polyline(pts, { color: isEn ? '#74256D' : '#0C7177', weight: 4, opacity: 0.75 }).addTo(m);
      }

      if (data.student_stop && data.student_stop.lat) {
        const stopMk = window.L.circleMarker([data.student_stop.lat, data.student_stop.lng], {
          radius: 8,
          color: '#B3B97D',
          fillColor: '#B3B97D',
          fillOpacity: 0.9
        })
          .bindPopup(esc(data.student_stop.name || 'Student Stop'))
          .addTo(m);
        stopMarkers.push(stopMk);
      }

      const busIcon = window.L.divIcon({
        className: 'rao-bus-pin',
        html: `<div style="background:${isEn ? '#74256D' : '#0C7177'};color:#fff;padding:4px 8px;border-radius:4px;border:2px solid #B3B97D;font-weight:700;font-size:12px;white-space:nowrap;">${esc(bus.bus_number)}</div>`,
        iconSize: [72, 28],
        iconAnchor: [36, 14]
      });

      if (!busMarker) {
        busMarker = window.L.marker([lat, lng], { icon: busIcon }).addTo(m);
        m.setView([lat, lng], 14);
      } else {
        busMarker.setLatLng([lat, lng]).setIcon(busIcon);
        m.panTo([lat, lng], { animate: true });
      }
      scheduleNextPoll();
    } catch (err) {
      hud.innerHTML = `<div class="rao-empty">${esc(err.message)}</div>`;
      scheduleNextPoll();
    }
  }

  function startTracking(studentId) {
    activeStudentId = studentId;
    isAssigned = true;
    clearPoll();
    refreshBus();
  }

  window.addEventListener('rowad:tabChanged', (e) => {
    if (e.detail?.tab === 'bus') {
      if (map) setTimeout(() => map.invalidateSize(), 150);
      if (activeStudentId) refreshBus();
    } else {
      clearPoll();
      updateBadgeText(isEn ? 'Paused (open tab to track)' : 'متوقف مؤقتاً (افتح تبويب التتبع)');
    }
  });

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      clearPoll();
    } else if (shouldPoll()) {
      refreshBus();
    }
  });

  window.RowadBusMap = { startTracking, refreshBus };
})(window);
