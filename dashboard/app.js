/* ═══════════════════════════════════════════════════════════════════════════════
   BEBARIDE ADMIN DASHBOARD — app.js
   ═══════════════════════════════════════════════════════════════════════════════ */

const API = '/api/admin';
const MAPBOX_TOKEN = 'YOUR_MAPBOX_TOKEN_HERE';
const NAIROBI = { lng: 36.8219, lat: -1.2864 };

let currentPage = 'overview';
let mapInstance = null;
let mapMarkers = [];
let revenueChart = null;
let paymentChart = null;
let revenueDetailChart = null;
let paymentDetailChart = null;
let bookingOffset = 0;
const BOOKING_LIMIT = 25;

// ─── Navigation ─────────────────────────────────────────────────────────────
function navigate(page) {
  currentPage = page;
  document.querySelectorAll('.page-section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
  
  const section = document.getElementById('page-' + page);
  const navItem = document.querySelector(`[data-page="${page}"]`);
  if (section) section.classList.add('active');
  if (navItem) navItem.classList.add('active');

  const titles = { overview: 'Overview', map: 'Live Map', drivers: 'Drivers', bookings: 'Bookings', revenue: 'Revenue' };
  document.getElementById('pageTitle').textContent = titles[page] || page;

  // Load data for the page
  if (page === 'overview') loadOverview();
  else if (page === 'map') initMap();
  else if (page === 'drivers') loadDrivers();
  else if (page === 'bookings') { bookingOffset = 0; loadBookings(); }
  else if (page === 'revenue') loadRevenue();

  // Close mobile sidebar
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('active');
}

function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  sidebar.classList.toggle('open');
  overlay.classList.toggle('active');
}

// ─── Helpers ────────────────────────────────────────────────────────────────
async function apiFetch(endpoint, options = {}) {
  const res = await fetch(API + endpoint, options);
  return res.json();
}

function formatKES(amount) {
  return 'KES ' + Math.round(amount || 0).toLocaleString();
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  return d.toLocaleDateString('en-KE', { day: 'numeric', month: 'short' }) + ' ' +
         d.toLocaleTimeString('en-KE', { hour: '2-digit', minute: '2-digit' });
}

function shortLocation(loc) {
  if (!loc) return '—';
  return loc.split(',').slice(0, 2).join(',').substring(0, 35);
}

function statusBadge(status) {
  const map = {
    pending: 'yellow', accepted: 'blue', driver_arriving: 'blue',
    driver_arrived: 'purple', ride_started: 'blue', completed: 'green', cancelled: 'red',
    online: 'green', on_trip: 'yellow', offline: 'gray',
    paid: 'green', unpaid: 'red',
  };
  const label = (status || '').replace(/_/g, ' ');
  return `<span class="badge badge-${map[status] || 'gray'}">${label}</span>`;
}

function starsHTML(rating) {
  const r = parseFloat(rating) || 0;
  const full = Math.floor(r);
  let html = '';
  for (let i = 0; i < 5; i++) html += i < full ? '★' : '☆';
  return `<span class="stars">${html}</span> <span style="color:var(--text-muted);font-size:0.78rem;">${r.toFixed(1)}</span>`;
}

// ─── OVERVIEW ───────────────────────────────────────────────────────────────
async function loadOverview() {
  const data = await apiFetch('/dashboard_stats.php');
  if (!data.success) return;
  const s = data.stats;

  // Header badges
  document.getElementById('headerOnline').textContent = s.online_drivers + ' online';
  document.getElementById('headerTrips').textContent = s.active_bookings + ' active';
  document.getElementById('nav-online-count').textContent = s.online_drivers;

  // Stats grid
  document.getElementById('statsGrid').innerHTML = `
    <div class="stat-card blue">
      <div class="stat-header"><div class="stat-icon icon-blue"><i class="ri-money-dollar-circle-line"></i></div><span class="stat-label">Total Revenue</span></div>
      <div class="stat-value">${formatKES(s.total_revenue)}</div>
      <div class="stat-change" style="color:var(--accent-green);">Today: ${formatKES(s.today_revenue)}</div>
    </div>
    <div class="stat-card green">
      <div class="stat-header"><div class="stat-icon icon-green"><i class="ri-taxi-line"></i></div><span class="stat-label">Total Rides</span></div>
      <div class="stat-value">${s.total_bookings}</div>
      <div class="stat-change" style="color:var(--accent-blue);">Today: ${s.today_bookings}</div>
    </div>
    <div class="stat-card yellow">
      <div class="stat-header"><div class="stat-icon icon-yellow"><i class="ri-steering-2-line"></i></div><span class="stat-label">Drivers</span></div>
      <div class="stat-value">${s.total_drivers}</div>
      <div class="stat-change" style="color:var(--accent-green);">${s.online_drivers} online · ${s.on_trip_drivers} on trip</div>
    </div>
    <div class="stat-card purple">
      <div class="stat-header"><div class="stat-icon icon-purple"><i class="ri-user-heart-line"></i></div><span class="stat-label">Passengers</span></div>
      <div class="stat-value">${s.total_passengers}</div>
      <div class="stat-change" style="color:var(--accent-yellow);">Avg rating: ${s.avg_rating} ★</div>
    </div>
    <div class="stat-card green">
      <div class="stat-header"><div class="stat-icon icon-green"><i class="ri-checkbox-circle-line"></i></div><span class="stat-label">Completed</span></div>
      <div class="stat-value">${s.completed_bookings}</div>
    </div>
    <div class="stat-card red">
      <div class="stat-header"><div class="stat-icon icon-red"><i class="ri-close-circle-line"></i></div><span class="stat-label">Cancelled</span></div>
      <div class="stat-value">${s.cancelled_bookings}</div>
    </div>
  `;

  // Load charts
  loadOverviewCharts();
  loadRecentBookings();
}

async function loadOverviewCharts() {
  const data = await apiFetch('/revenue.php');
  if (!data.success) return;

  // Revenue line chart
  const labels = data.daily_revenue.map(d => {
    const dt = new Date(d.day);
    return dt.toLocaleDateString('en-KE', { day: 'numeric', month: 'short' });
  });
  const values = data.daily_revenue.map(d => d.revenue);

  if (revenueChart) revenueChart.destroy();
  revenueChart = new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Revenue (KES)',
        data: values,
        borderColor: '#1570EF',
        backgroundColor: 'rgba(21, 112, 239, 0.1)',
        fill: true,
        tension: 0.4,
        pointRadius: 3,
        pointBackgroundColor: '#1570EF',
        borderWidth: 2,
      }],
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: 'rgba(55,65,81,0.3)' }, ticks: { color: '#6B7280', font: { size: 11 } } },
        y: { grid: { color: 'rgba(55,65,81,0.3)' }, ticks: { color: '#6B7280', font: { size: 11 }, callback: v => 'KES ' + v.toLocaleString() } },
      },
    },
  });

  // Payment donut
  const payLabels = data.payment_breakdown.map(p => (p.payment_method || 'other').charAt(0).toUpperCase() + (p.payment_method || '').slice(1));
  const payValues = data.payment_breakdown.map(p => p.total);
  const payColors = data.payment_breakdown.map(p => {
    if (p.payment_method === 'mpesa') return '#10B981';
    if (p.payment_method === 'cash') return '#F59E0B';
    return '#8B5CF6';
  });

  if (paymentChart) paymentChart.destroy();
  paymentChart = new Chart(document.getElementById('paymentChart'), {
    type: 'doughnut',
    data: {
      labels: payLabels,
      datasets: [{ data: payValues, backgroundColor: payColors, borderWidth: 0, hoverOffset: 8 }],
    },
    options: {
      responsive: true, maintainAspectRatio: false, cutout: '65%',
      plugins: {
        legend: { position: 'bottom', labels: { color: '#9CA3AF', padding: 14, usePointStyle: true, font: { size: 12 } } },
      },
    },
  });
}

async function loadRecentBookings() {
  const data = await apiFetch('/bookings.php?limit=10');
  if (!data.success) return;
  const tbody = document.getElementById('recentBookingsBody');
  if (data.bookings.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="empty-state"><p>No bookings yet</p></td></tr>';
    return;
  }
  tbody.innerHTML = data.bookings.map(b => `
    <tr>
      <td style="font-weight:700;color:var(--accent-blue);">BB${String(b.id).padStart(4,'0')}</td>
      <td style="color:var(--text-primary)">${b.customer_name || b.passenger_name || '—'}</td>
      <td>${shortLocation(b.pickup_location)}</td>
      <td>${b.driver_name || '<span style="color:var(--text-muted)">Unassigned</span>'}</td>
      <td>${statusBadge(b.booking_status)}</td>
      <td style="font-weight:600;">${formatKES(b.total_amount)}</td>
      <td style="white-space:nowrap;">${formatDate(b.created_at)}</td>
    </tr>
  `).join('');
}

// ─── LIVE MAP ───────────────────────────────────────────────────────────────
function initMap() {
  if (mapInstance) {
    refreshMap();
    return;
  }
  mapboxgl.accessToken = MAPBOX_TOKEN;
  mapInstance = new mapboxgl.Map({
    container: 'live-map',
    style: 'mapbox://styles/mapbox/dark-v11',
    center: [NAIROBI.lng, NAIROBI.lat],
    zoom: 11,
  });
  mapInstance.addControl(new mapboxgl.NavigationControl(), 'top-right');
  mapInstance.on('load', refreshMap);
}

async function refreshMap() {
  const data = await apiFetch('/live_drivers.php');
  if (!data.success) return;

  // Clear old markers
  mapMarkers.forEach(m => m.remove());
  mapMarkers = [];

  data.drivers.forEach(d => {
    if (!d.current_lat || !d.current_lng) return;

    const color = d.status === 'on_trip' ? '#F59E0B' : '#10B981';
    const el = document.createElement('div');
    el.style.cssText = `width:14px;height:14px;border-radius:50%;background:${color};border:3px solid #fff;box-shadow:0 0 8px ${color};cursor:pointer;`;

    const popup = new mapboxgl.Popup({ offset: 12, closeButton: false }).setHTML(`
      <div style="font-family:Inter,sans-serif;padding:4px;font-size:13px;color:#111;">
        <strong>${d.name}</strong><br>
        <span style="color:#666;">${d.vehicle_model} · ${d.vehicle_plate}</span><br>
        <span style="color:${color};font-weight:600;">${d.status === 'on_trip' ? '● On Trip' : '● Online'}</span>
        ${d.booking_id ? `<br><span style="font-size:11px;color:#888;">Ride: ${d.pickup_location?.split(',')[0]} → ${d.dropoff_location?.split(',')[0]}</span>` : ''}
      </div>
    `);

    const marker = new mapboxgl.Marker(el)
      .setLngLat([parseFloat(d.current_lng), parseFloat(d.current_lat)])
      .setPopup(popup)
      .addTo(mapInstance);
    mapMarkers.push(marker);
  });

  // Update header counts
  const online = data.drivers.filter(d => d.status === 'online').length;
  const onTrip = data.drivers.filter(d => d.status === 'on_trip').length;
  document.getElementById('headerOnline').textContent = online + ' online';
  document.getElementById('headerTrips').textContent = onTrip + ' active';
  document.getElementById('nav-online-count').textContent = online + onTrip;
}

// ─── DRIVERS ────────────────────────────────────────────────────────────────
async function loadDrivers() {
  const search = document.getElementById('driverSearch').value;
  const status = document.getElementById('driverStatusFilter').value;
  const data = await apiFetch(`/drivers.php?search=${encodeURIComponent(search)}&status=${status}`);
  if (!data.success) return;
  const tbody = document.getElementById('driversBody');

  if (data.drivers.length === 0) {
    tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><div class="empty-icon">🚗</div><p>No drivers found</p></div></td></tr>';
    return;
  }

  tbody.innerHTML = data.drivers.map(d => {
    const isActive = d.is_active == 1;
    return `
      <tr>
        <td style="color:var(--text-primary);font-weight:600;">${d.name}</td>
        <td>${d.phone}</td>
        <td>
          <div>${d.vehicle_model || '—'}</div>
          <div style="font-size:0.75rem;color:var(--text-muted);">${d.vehicle_plate || ''} · ${d.vehicle_color || ''}</div>
        </td>
        <td>${starsHTML(d.average_rating)}</td>
        <td>${d.completed_rides}</td>
        <td style="font-weight:600;">${formatKES(d.total_earnings)}</td>
        <td>${isActive ? statusBadge(d.status) : statusBadge('suspended')}</td>
        <td>
          ${isActive
            ? `<button class="btn btn-sm btn-danger" onclick="driverAction(${d.id}, 'suspend')">Suspend</button>`
            : `<button class="btn btn-sm btn-success" onclick="driverAction(${d.id}, 'activate')">Activate</button>`
          }
        </td>
      </tr>
    `;
  }).join('');
}

async function driverAction(id, action) {
  if (!confirm(`Are you sure you want to ${action} this driver?`)) return;
  const data = await apiFetch('/drivers.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id, action }),
  });
  if (data.success) loadDrivers();
  else alert(data.error || 'Action failed.');
}

// ─── BOOKINGS ───────────────────────────────────────────────────────────────
async function loadBookings() {
  const search = document.getElementById('bookingSearch').value;
  const status = document.getElementById('bookingStatusFilter').value;
  const data = await apiFetch(`/bookings.php?search=${encodeURIComponent(search)}&status=${status}&limit=${BOOKING_LIMIT}&offset=${bookingOffset}`);
  if (!data.success) return;
  const tbody = document.getElementById('bookingsBody');

  document.getElementById('bookingPagination').textContent =
    `Showing ${bookingOffset + 1}–${Math.min(bookingOffset + BOOKING_LIMIT, data.total)} of ${data.total}`;
  document.getElementById('prevPage').disabled = bookingOffset === 0;
  document.getElementById('nextPage').disabled = bookingOffset + BOOKING_LIMIT >= data.total;

  if (data.bookings.length === 0) {
    tbody.innerHTML = '<tr><td colspan="9"><div class="empty-state"><div class="empty-icon">📋</div><p>No bookings found</p></div></td></tr>';
    return;
  }

  tbody.innerHTML = data.bookings.map(b => `
    <tr>
      <td style="font-weight:700;color:var(--accent-blue);">BB${String(b.id).padStart(4,'0')}</td>
      <td style="color:var(--text-primary)">${b.customer_name || b.passenger_name || '—'}</td>
      <td>${shortLocation(b.pickup_location)}</td>
      <td>${shortLocation(b.dropoff_location)}</td>
      <td>${b.driver_name || '<span style="color:var(--text-muted)">—</span>'}</td>
      <td>${statusBadge(b.booking_status)}</td>
      <td>${statusBadge(b.payment_status || 'unpaid')}</td>
      <td style="font-weight:600;">${formatKES(b.total_amount)}</td>
      <td style="white-space:nowrap;">${formatDate(b.created_at)}</td>
    </tr>
  `).join('');
}

function changeBookingPage(dir) {
  bookingOffset = Math.max(0, bookingOffset + dir * BOOKING_LIMIT);
  loadBookings();
}

// ─── REVENUE ────────────────────────────────────────────────────────────────
async function loadRevenue() {
  const data = await apiFetch('/revenue.php');
  if (!data.success) return;

  // Period stat cards
  const p = data.periods;
  document.getElementById('revenueStatsGrid').innerHTML = `
    <div class="stat-card green">
      <div class="stat-header"><div class="stat-icon icon-green"><i class="ri-calendar-check-line"></i></div><span class="stat-label">Today</span></div>
      <div class="stat-value">${formatKES(p.today.revenue)}</div>
      <div class="stat-change" style="color:var(--text-muted);">${p.today.rides} rides</div>
    </div>
    <div class="stat-card blue">
      <div class="stat-header"><div class="stat-icon icon-blue"><i class="ri-calendar-line"></i></div><span class="stat-label">This Week</span></div>
      <div class="stat-value">${formatKES(p.week.revenue)}</div>
      <div class="stat-change" style="color:var(--text-muted);">${p.week.rides} rides</div>
    </div>
    <div class="stat-card yellow">
      <div class="stat-header"><div class="stat-icon icon-yellow"><i class="ri-calendar-2-line"></i></div><span class="stat-label">This Month</span></div>
      <div class="stat-value">${formatKES(p.month.revenue)}</div>
      <div class="stat-change" style="color:var(--text-muted);">${p.month.rides} rides</div>
    </div>
    <div class="stat-card purple">
      <div class="stat-header"><div class="stat-icon icon-purple"><i class="ri-bar-chart-grouped-line"></i></div><span class="stat-label">All Time</span></div>
      <div class="stat-value">${formatKES(p.all_time.revenue)}</div>
      <div class="stat-change" style="color:var(--text-muted);">${p.all_time.rides} rides</div>
    </div>
  `;

  // Revenue detail chart
  const labels = data.daily_revenue.map(d => new Date(d.day).toLocaleDateString('en-KE', { day: 'numeric', month: 'short' }));
  const values = data.daily_revenue.map(d => d.revenue);
  const rides  = data.daily_revenue.map(d => d.rides);

  if (revenueDetailChart) revenueDetailChart.destroy();
  revenueDetailChart = new Chart(document.getElementById('revenueDetailChart'), {
    type: 'bar',
    data: {
      labels,
      datasets: [
        { label: 'Revenue', data: values, backgroundColor: 'rgba(21,112,239,0.6)', borderRadius: 6, barPercentage: 0.6 },
        { label: 'Rides', data: rides, backgroundColor: 'rgba(16,185,129,0.5)', borderRadius: 6, barPercentage: 0.6, yAxisID: 'y1' },
      ],
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { labels: { color: '#9CA3AF', usePointStyle: true, font: { size: 11 } } } },
      scales: {
        x: { grid: { display: false }, ticks: { color: '#6B7280', font: { size: 10 } } },
        y: { grid: { color: 'rgba(55,65,81,0.3)' }, ticks: { color: '#6B7280', callback: v => 'KES ' + v.toLocaleString() } },
        y1: { position: 'right', grid: { display: false }, ticks: { color: '#6B7280' } },
      },
    },
  });

  // Payment detail chart
  const payLabels = data.payment_breakdown.map(p => (p.payment_method || 'other').charAt(0).toUpperCase() + (p.payment_method || '').slice(1));
  const payValues = data.payment_breakdown.map(p => parseFloat(p.total));
  const payCounts = data.payment_breakdown.map(p => p.count);
  const payColors = data.payment_breakdown.map(p => {
    if (p.payment_method === 'mpesa') return '#10B981';
    if (p.payment_method === 'cash') return '#F59E0B';
    return '#8B5CF6';
  });

  if (paymentDetailChart) paymentDetailChart.destroy();
  paymentDetailChart = new Chart(document.getElementById('paymentDetailChart'), {
    type: 'doughnut',
    data: {
      labels: payLabels.map((l, i) => `${l} (${payCounts[i]} rides)`),
      datasets: [{ data: payValues, backgroundColor: payColors, borderWidth: 0, hoverOffset: 10 }],
    },
    options: {
      responsive: true, maintainAspectRatio: false, cutout: '60%',
      plugins: { legend: { position: 'bottom', labels: { color: '#9CA3AF', padding: 12, usePointStyle: true } } },
    },
  });

  // Top drivers
  document.getElementById('topDriversBody').innerHTML = data.top_drivers.map((d, i) => `
    <tr>
      <td style="font-weight:800;color:${i < 3 ? 'var(--accent-yellow)' : 'var(--text-muted)'};">${i + 1}</td>
      <td>
        <div style="color:var(--text-primary);font-weight:600;">${d.name}</div>
        <div style="font-size:0.75rem;color:var(--text-muted);">${d.phone}</div>
      </td>
      <td>${d.rides}</td>
      <td>${starsHTML(d.average_rating)}</td>
      <td style="font-weight:700;color:var(--accent-green);">${formatKES(d.revenue)}</td>
    </tr>
  `).join('') || '<tr><td colspan="5"><div class="empty-state"><p>No completed rides yet</p></div></td></tr>';

  // M-Pesa transactions
  document.getElementById('mpesaBody').innerHTML = data.mpesa_transactions.map(t => `
    <tr>
      <td style="font-weight:600;color:var(--accent-green);">${t.mpesa_receipt_number || '—'}</td>
      <td>${t.phone}</td>
      <td style="font-weight:600;">${formatKES(t.amount)}</td>
      <td>${statusBadge(t.status)}</td>
      <td style="white-space:nowrap;">${formatDate(t.created_at)}</td>
    </tr>
  `).join('') || '<tr><td colspan="5"><div class="empty-state"><p>No M-Pesa transactions yet</p></div></td></tr>';
}

// ─── Auto-refresh ───────────────────────────────────────────────────────────
setInterval(() => {
  if (currentPage === 'overview') loadOverview();
  else if (currentPage === 'map') refreshMap();
}, 30000); // 30 seconds

// ─── Initial Load ───────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  loadOverview();
});
