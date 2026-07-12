let currentPage = 'cashier';
let cashierFilter = '', cashierSearch = '', cashierPage = 1;

// Chart instance references — kept here so we can destroy before re-render
let _dashBarChart   = null;
let _dashDonutChart = null;
let _dashLineChart  = null;

// ── Toast ─────────────────────────────────────────────────────
function toast(msg, type = 'info') {
  document.querySelector('.admin-toast')?.remove();
  const t = document.createElement('div');
  t.className = 'admin-toast';
  const c = { success: '#27ae60', error: '#e74c3c', info: '#3498db', warning: '#f39c12' };
  t.style.cssText = `position:fixed;bottom:24px;right:24px;z-index:9999;background:${c[type] || c.info};color:#fff;padding:13px 20px;border-radius:10px;font-size:.92rem;font-weight:600;box-shadow:0 4px 20px rgba(0,0,0,.25)`;
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3500);
}

function statusBadge(s) {
  const m = {
    pending:   ['#fff3cd', '#856404'],
    preparing: ['#cfe2ff', '#084298'],
    completed: ['#d1e7dd', '#0a3622'],
    cancelled: ['#f8d7da', '#842029']
  };
  const [bg, fg] = m[s] || ['#eee', '#333'];
  return `<span style="background:${bg};color:${fg};padding:3px 10px;border-radius:20px;font-size:.73rem;font-weight:700;text-transform:uppercase">${s}</span>`;
}

function nav(page) {
  currentPage = page;
  document.querySelectorAll('.menu-item').forEach(m =>
    m.classList.toggle('active', m.dataset.page === page)
  );
  const titles = {
    dashboard: 'Dashboard', cashier: 'Cashier',
    menu: 'Menu Management', inventory: 'Inventory', settings: 'Settings'
  };
  document.getElementById('pageTitle').textContent = titles[page] || page;

  const fns = {
    dashboard: renderDashboard,
    cashier:   renderCashier,
    menu:      renderMenu,
    inventory: renderInventory,
    settings:  renderSettings,
    reports:   renderReports,
    messages:  renderMessages,
  };
  const fn = fns[page];
  if (fn) fn();
  else document.getElementById('pageContent').innerHTML = '<p style="padding:40px;color:#aaa">Coming soon.</p>';
}

function destroyDashCharts() {
  if (_dashBarChart)   { _dashBarChart.destroy();   _dashBarChart   = null; }
  if (_dashDonutChart) { _dashDonutChart.destroy();  _dashDonutChart = null; }
  if (_dashLineChart)  { _dashLineChart.destroy();   _dashLineChart  = null; }
}

async function renderDashboard() {
  destroyDashCharts();

  const c = document.getElementById('pageContent');
  c.innerHTML = '<div style="padding:40px;text-align:center;color:#aaa"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';

  const now   = new Date();
  const year  = now.getFullYear();
  const month = now.getMonth() + 1;
  const monthLabel       = now.toLocaleString('default', { month: 'long', year: 'numeric' });
  const currentMonthAbbr = now.toLocaleString('default', { month: 'long' });

  let orders = [], inv = [], analytics = {}, months = [];

  try {
    const [ordRes, invRes, anRes, salesRes] = await Promise.all([
      apiFetch(`${API}/orders.php?action=list&page=1`).then(r => r.json()).catch(() => ({})),
      apiFetch(`${API}/inventory.php?action=list`).then(r => r.json()).catch(() => ({})),
      apiFetch(`${API}/analytics.php?action=monthly&year=${year}&month=${month}`).then(r => r.json()).catch(() => ({})),
      apiFetch(`${API}/analytics.php?action=sales_report&year=${year}`).then(r => r.json()).catch(() => ({ months: [] }))
    ]);

    orders    = ordRes.orders   || [];
    inv       = invRes.inventory || [];
    analytics = anRes.data || anRes || {};
    months    = salesRes.months || [];

    const lowStock      = inv.filter(i => i.is_low).length;
    const criticalStock = inv.filter(i => i.is_critical).length;
    const pending       = orders.filter(o => o.status === 'pending').length;
    const preparing     = orders.filter(o => o.status === 'preparing').length;

    const invBadge  = document.getElementById('invLowBadge');
    const pendBadge = document.getElementById('pendingOrdersBadge');
    if (invBadge)  { const a = lowStock + criticalStock; invBadge.textContent = a + ' alerts'; invBadge.style.display = a > 0 ? 'inline-block' : 'none'; }
    if (pendBadge) { pendBadge.textContent = pending + preparing; pendBadge.style.display = (pending + preparing) > 0 ? 'inline-block' : 'none'; }
  } catch (e) {
    console.error('Dashboard fetch error:', e);
  }

  const pending       = orders.filter(o => o.status === 'pending').length;
  const preparing     = orders.filter(o => o.status === 'preparing').length;
  const completedAll  = orders.filter(o => o.status === 'completed').length;
  const cancelled     = orders.filter(o => o.status === 'cancelled').length;
  const lowStock      = inv.filter(i => i.is_low).length;
  const criticalStock = inv.filter(i => i.is_critical).length;
  const revenue       = parseFloat(analytics.total_revenue || 0);
  const totalOrders   = parseInt(analytics.total_orders || 0);
  const yearlyRev     = parseFloat(analytics.year_total_revenue || months.reduce((s, m) => s + parseFloat(m.total_revenue || 0), 0));

  const dailyMap = {};
  for (let i = 13; i >= 0; i--) {
    const d = new Date(now); d.setDate(d.getDate() - i);
    dailyMap[d.toISOString().slice(0, 10)] = 0;
  }
  orders.filter(o => o.status === 'completed').forEach(o => {
    const key = (o.created_at || '').slice(0, 10);
    if (key in dailyMap) dailyMap[key] += parseFloat(o.total_amount || 0);
  });
  const dailyDays = Object.keys(dailyMap);
  const dailyVals = Object.values(dailyMap);

  const prodCounts = {};
  orders.forEach(o => (o.items || []).forEach(i => {
    prodCounts[i.item_name] = (prodCounts[i.item_name] || 0) + parseInt(i.quantity || 1);
  }));
  const topProds = Object.entries(prodCounts).sort((a, b) => b[1] - a[1]).slice(0, 6);
  const maxProd  = topProds[0]?.[1] || 1;

  const DONUT_COLORS = ['#e6b17e', '#7e9aa5', '#6b8c5c', '#d97a6c'];
  const DONUT_LABELS = ['Pending', 'Preparing', 'Completed', 'Cancelled'];
  const DONUT_VALS   = [pending, preparing, completedAll, cancelled];
  const DONUT_TOTAL  = DONUT_VALS.reduce((a, b) => a + b, 0) || 1;

  c.innerHTML = `
  <div style="padding:24px">

    <!-- KPI Row -->
    <div class="dash-kpi-row">
      ${[
        ['fas fa-receipt',            totalOrders,              'Completed Orders', 'This month',       '#3498db'],
        ['fas fa-peso-sign',          '₱' + revenue.toFixed(2),'Monthly Revenue',  monthLabel,         '#c49a6c'],
        ['fas fa-chart-line',         '₱' + yearlyRev.toFixed(2),'Yearly Revenue', year + ' total',    '#16a085'],
        ['fas fa-clock',              pending,                  'Pending Orders',   'Awaiting action',  '#e6b17e'],
        ['fas fa-boxes',              lowStock + ' items',      'Low Stock',        'Need restock',     '#e74c3c'],
        ['fas fa-exclamation-triangle',criticalStock,           'Critical Stock',   'Urgent restock',   '#c0392b'],
      ].map(([ic, v, l, sub, col]) => `
        <div class="dash-kpi">
          <div class="dash-kpi-icon"><i class="${ic}" style="color:${col}"></i></div>
          <div class="dash-kpi-label">${l}</div>
          <div class="dash-kpi-value">${v}</div>
          <div class="dash-kpi-sub">${sub}</div>
        </div>`).join('')}
    </div>

    <!-- Row 2: Bar + Donut -->
    <div class="dash-row2">
      <div class="dash-card">
        <div class="dash-card-title">${year} Monthly Sales <span>revenue &amp; order count</span></div>
        <div class="dash-legend">
          <div class="dash-legend-item"><div class="dash-legend-dot" style="background:#c49a6c"></div>Revenue (₱)</div>
          <div class="dash-legend-item"><div class="dash-legend-dot" style="background:#555;border:1px dashed #555"></div>Orders</div>
        </div>
        <div style="position:relative;width:100%;height:220px">
          <canvas id="dashBarChart"></canvas>
        </div>
      </div>
      <div class="dash-card">
        <div class="dash-card-title">Order Status <span>${currentMonthAbbr}</span></div>
        <div class="dash-legend">
          ${DONUT_LABELS.map((l, i) => `
            <div class="dash-legend-item">
              <div class="dash-legend-dot" style="background:${DONUT_COLORS[i]}"></div>
              ${l} ${Math.round(DONUT_VALS[i] / DONUT_TOTAL * 100)}%
            </div>`).join('')}
        </div>
        <div style="position:relative;width:100%;height:190px">
          <canvas id="dashDonutChart"></canvas>
        </div>
      </div>
    </div>

    <!-- Row 3: Line + Top Products + Recent Orders -->
    <div class="dash-row3" style="margin-bottom:20px">
      <div class="dash-card">
        <div class="dash-card-title">Daily Sales <span>last 14 days</span></div>
        <div style="position:relative;width:100%;height:160px">
          <canvas id="dashLineChart"></canvas>
        </div>
      </div>
      <div class="dash-card">
        <div class="dash-card-title">Top Products <span>by qty ordered</span></div>
        <div class="dash-top-list">
          ${topProds.length
            ? topProds.map(([name, cnt], i) => `
                <div class="dash-top-item">
                  <div class="dash-top-rank">${i + 1}</div>
                  <div class="dash-top-name" title="${name}">${name.length > 22 ? name.slice(0, 22) + '…' : name}</div>
                  <div class="dash-top-bar-wrap"><div class="dash-top-bar" style="width:${Math.round(cnt / maxProd * 100)}%"></div></div>
                  <div class="dash-top-count">${cnt}</div>
                </div>`).join('')
            : '<div style="color:#b8a28a;font-size:12px;text-align:center;padding:20px 0">No product data yet</div>'}
        </div>
      </div>
      <div class="dash-card">
        <div class="dash-card-title">Recent Orders <span>${orders.slice(0, 10).length} shown</span></div>
        <div class="dash-orders-list">
          ${orders.slice(0, 10).map(o => `
            <div class="dash-order-row">
              <div class="dash-order-code">${o.order_code}</div>
              <div class="dash-order-name">${o.customer_name}</div>
              ${statusBadge(o.status)}
              <div class="dash-order-amt">₱${parseFloat(o.total_amount).toFixed(2)}</div>
            </div>`).join('')
          || '<div style="color:#b8a28a;font-size:12px;text-align:center;padding:20px 0">No orders yet</div>'}
        </div>
      </div>
    </div>

    <!-- Monthly Table -->
    <div class="dash-card">
      <div class="dash-card-title">${year} Monthly Breakdown <span>full year</span></div>
      <div style="overflow-x:auto">
        <table class="dash-monthly-table">
          <thead>
            <tr>
              <th>Month</th>
              <th>Completed Orders</th>
              <th>Revenue</th>
              <th>Delivery Fees</th>
              <th>Avg Order Value</th>
            </tr>
          </thead>
          <tbody>
            ${months.map((m, i) => `
              <tr class="${i + 1 === month ? 'highlight-row' : ''}">
                <td><strong>${m.label}</strong></td>
                <td>${m.total_orders}</td>
                <td><strong>₱${parseFloat(m.total_revenue || 0).toFixed(2)}</strong></td>
                <td>₱${parseFloat(m.total_delivery_fees || 0).toFixed(2)}</td>
                <td>₱${parseFloat(m.average_order_value || 0).toFixed(2)}</td>
              </tr>`).join('')}
          </tbody>
        </table>
      </div>
    </div>

  </div>`;

  
  requestAnimationFrame(() => {
    const barCtx   = document.getElementById('dashBarChart');
    const donutCtx = document.getElementById('dashDonutChart');
    const lineCtx  = document.getElementById('dashLineChart');

    if (!barCtx || !donutCtx || !lineCtx) {
      console.error('Chart canvases not found in DOM');
      return;
    }

    _dashBarChart = new Chart(barCtx, {
      type: 'bar',
      data: {
        labels: months.map(m => m.label.slice(0, 3)),
        datasets: [
          {
            label: 'Revenue',
            data: months.map(m => parseFloat(m.total_revenue || 0)),
            backgroundColor: months.map((m, i) => i + 1 === month ? '#c49a6c' : '#e0cbb0'),
            borderRadius: 5,
            yAxisID: 'y'
          },
          {
            label: 'Orders',
            data: months.map(m => parseInt(m.total_orders || 0)),
            type: 'line',
            borderColor: '#555',
            backgroundColor: 'transparent',
            pointBackgroundColor: '#555',
            pointRadius: 3,
            borderWidth: 1.5,
            borderDash: [4, 3],
            tension: 0.4,
            yAxisID: 'y2'
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: ctx => ctx.datasetIndex === 0
                ? '₱' + ctx.raw.toFixed(2)
                : ctx.raw + ' orders'
            }
          }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { font: { size: 10 }, color: '#8b7355', maxRotation: 0, autoSkip: false }
          },
          y: {
            position: 'left',
            grid: { color: '#f0e6d8' },
            ticks: {
              font: { size: 10 }, color: '#8b7355',
              callback: v => v >= 1000 ? '₱' + (v / 1000).toFixed(0) + 'k' : '₱' + v
            }
          },
          y2: {
            position: 'right',
            grid: { display: false },
            ticks: { font: { size: 10 }, color: '#8b7355' }
          }
        }
      }
    });

    _dashDonutChart = new Chart(donutCtx, {
      type: 'doughnut',
      data: {
        labels: DONUT_LABELS,
        datasets: [{
          data: DONUT_VALS,
          backgroundColor: DONUT_COLORS,
          borderWidth: 2,
          borderColor: '#fffef7',
          hoverOffset: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '62%',
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: ctx => `${ctx.label}: ${ctx.raw} (${Math.round(ctx.raw / DONUT_TOTAL * 100)}%)`
            }
          }
        }
      }
    });

    _dashLineChart = new Chart(lineCtx, {
      type: 'line',
      data: {
        labels: dailyDays.map(d => {
          const dt = new Date(d + 'T00:00:00');
          return (dt.getMonth() + 1) + '/' + dt.getDate();
        }),
        datasets: [{
          label: 'Revenue',
          data: dailyVals,
          borderColor: '#c49a6c',
          backgroundColor: 'rgba(196,154,108,0.12)',
          fill: true,
          tension: 0.4,
          pointRadius: 3,
          pointBackgroundColor: '#c49a6c',
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: ctx => '₱' + ctx.raw.toFixed(2) } }
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { font: { size: 9 }, color: '#b8a28a', maxRotation: 45, autoSkip: true, maxTicksLimit: 7 }
          },
          y: {
            grid: { color: '#f0e6d8' },
            ticks: {
              font: { size: 9 }, color: '#b8a28a',
              callback: v => v >= 1000 ? '₱' + (v / 1000).toFixed(0) + 'k' : '₱' + Math.round(v)
            }
          }
        }
      }
    });
  }); 
}

function renderCashier() {
  document.getElementById('pageContent').innerHTML = `
  <div style="padding:24px">
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px;align-items:center">
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        ${['', 'pending', 'preparing', 'completed', 'cancelled'].map(s => `
          <button onclick="setCF('${s}',this)" class="cf-btn"
            style="padding:7px 15px;border-radius:20px;border:1.5px solid ${s === cashierFilter ? '#2f3133' : '#ddd'};background:${s === cashierFilter ? '#2f3133' : '#fff'};color:${s === cashierFilter ? '#fff' : '#555'};cursor:pointer;font-size:.83rem;font-weight:600">
            ${s || 'All'}
          </button>`).join('')}
      </div>
      <input id="cashierSearch" placeholder="Search order / customer…" value="${cashierSearch}"
        oninput="cashierSearch=this.value;clearTimeout(window._ct);window._ct=setTimeout(loadCashier,350)"
        style="padding:8px 13px;border:1.5px solid #ddd;border-radius:8px;font-size:.86rem;min-width:210px">
    </div>
    <div id="cashierOrders">
      <div style="text-align:center;padding:40px;color:#aaa"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
    </div>
    <div id="cashierPages" style="text-align:center;margin-top:14px"></div>
  </div>`;
  loadCashier();
}

function setCF(s, btn) {
  cashierFilter = s;
  cashierPage   = 1;
  document.querySelectorAll('.cf-btn').forEach(b => {
    const bs = b.getAttribute('onclick').match(/'([^']*)'/)?.[1] ?? '';
    b.style.background  = bs === cashierFilter ? '#2f3133' : '#fff';
    b.style.color       = bs === cashierFilter ? '#fff' : '#555';
    b.style.borderColor = bs === cashierFilter ? '#2f3133' : '#ddd';
  });
  loadCashier();
}

async function loadCashier(page = cashierPage) {
  cashierPage = page;
  const co = document.getElementById('cashierOrders');
  if (!co) return;
  co.innerHTML = '<div style="text-align:center;padding:40px;color:#aaa"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';

  const qs = new URLSearchParams({
    action: 'list', page,
    ...(cashierFilter ? { status: cashierFilter } : {}),
    ...(cashierSearch ? { search: cashierSearch } : {})
  });

  const data = await apiFetch(`${API}/orders.php?${qs}`).then(r => r.json());

  if (!data.orders?.length) {
    co.innerHTML = '<div style="text-align:center;padding:60px;color:#aaa"><i class="fas fa-inbox fa-2x" style="display:block;margin-bottom:10px"></i>No orders found.</div>';
    return;
  }

  co.innerHTML = `
  <table class="orders-table">
    <thead>
      <tr>
        <th>Order Code</th><th>Customer</th><th>Items</th><th>Total</th>
        <th>Status</th><th>Payment</th><th>Delivery</th><th>Date</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      ${data.orders.map(o => `
      <tr>
        <td><strong>${o.order_code}</strong></td>
        <td>${o.customer_name}</td>
        <td>${o.items.map(i => `${i.item_name} ×${i.quantity}`).join('<br>')}</td>
        <td><strong>₱${parseFloat(o.total_amount).toFixed(2)}</strong></td>
        <td>${statusBadge(o.status)}</td>
        <td>
          ${(o.payment_method || '').toUpperCase()}
          ${o.gcash_reference ? `<br><small>Ref: ${o.gcash_reference}</small>` : ''}
          ${o.payment_proof ? `<br><a href="${o.payment_proof}" target="_blank" style="font-size:.78rem;color:#c49a6c"><i class="fas fa-image"></i> Proof</a>` : ''}
        </td>
        <td>
          ${o.delivery_address || 'N/A'}
          ${o.delivery_area ? `<br><small>Area: ${o.delivery_area}</small>` : ''}
        </td>
        <td>${new Date(o.created_at).toLocaleString('en-PH', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</td>
        <td>
          <div style="display:flex;gap:3px;flex-wrap:wrap">
            ${['pending', 'preparing', 'completed', 'cancelled'].filter(s => s !== o.status).map(s => `
              <button onclick="updateStatus(${o.id},'${s}')"
                style="padding:4px 8px;border-radius:6px;border:none;cursor:pointer;font-size:.75rem;font-weight:600;
                  background:${{ pending: '#fff3cd', preparing: '#cfe2ff', completed: '#d1e7dd', cancelled: '#f8d7da' }[s]};
                  color:${{ pending: '#856404', preparing: '#084298', completed: '#0a3622', cancelled: '#842029' }[s]}">
                ${s.charAt(0).toUpperCase() + s.slice(1)}
              </button>`).join('')}
          </div>
          ${o.notes ? `<div style="font-size:.7rem;color:#888;font-style:italic;margin-top:4px">Note: ${o.notes}</div>` : ''}
        </td>
      </tr>`).join('')}
    </tbody>
  </table>`;

  const pg = document.getElementById('cashierPages');
  if (pg) {
    pg.innerHTML = data.total_pages > 1
      ? Array.from({ length: data.total_pages }, (_, i) => `
          <button onclick="loadCashier(${i + 1})"
            style="margin:2px;padding:6px 12px;border-radius:6px;border:1.5px solid ${i + 1 === page ? '#2f3133' : '#ddd'};background:${i + 1 === page ? '#2f3133' : '#fff'};color:${i + 1 === page ? '#fff' : '#555'};cursor:pointer">
            ${i + 1}
          </button>`).join('')
      : '';
  }

  const pend  = data.orders.filter(o => ['pending', 'preparing'].includes(o.status)).length;
  const badge = document.getElementById('pendingOrdersBadge');
  if (badge) { badge.textContent = pend; badge.style.display = pend > 0 ? 'inline-block' : 'none'; }
}

async function updateStatus(id, status) {
  const res  = await apiFetch(`${API}/orders.php?action=update`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ order_id: id, status })
  });
  const data = await res.json();
  if (data.success) { toast(`Marked as ${status}`, 'success'); loadCashier(); }
  else toast(data.message, 'error');
}

async function renderMenu() {
  const c = document.getElementById('pageContent');
  c.innerHTML = '<div style="padding:40px;text-align:center;color:#aaa"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  const data = await apiFetch(`${API}/menu.php?action=list`).then(r => r.json());
  const cats = data.categories || [];

  c.innerHTML = `
  <div style="padding:24px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px">
      <h2 style="margin:0;font-family:'Playfair Display',serif">Menu Items</h2>
      <button onclick="openMenuModal()" style="padding:10px 20px;background:#2f3133;color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:600">
        <i class="fas fa-plus"></i> Add Item
      </button>
    </div>
    ${cats.map(cat => `
    <div style="margin-bottom:26px">
      <h3 style="font-family:'Playfair Display',serif;color:#c49a6c;border-bottom:2px solid #f5f0eb;padding-bottom:7px;margin-bottom:12px">${cat.name}</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px">
        ${cat.items.map(item => `
        <div style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.07);opacity:${item.is_available ? 1 : .5}">
          ${item.image_url
            ? `<img src="${item.image_url}" style="width:100%;height:150px;object-fit:cover" alt="${item.name}">`
            : `<div style="width:100%;height:150px;background:#f5f0eb;display:flex;align-items:center;justify-content:center;color:#ccc;font-size:2rem"><i class="fas fa-image"></i></div>`}
          <div style="padding:13px">
            <strong style="font-size:.92rem;color:#2f3133">${item.name}</strong>
            <div style="color:#c49a6c;font-weight:700;margin:4px 0">₱${parseFloat(item.base_price).toFixed(2)}</div>
            <div style="font-size:.76rem;color:${item.is_available ? '#27ae60' : '#e74c3c'};margin-bottom:9px">
              ${item.is_available ? '● Available' : '● Unavailable'}
            </div>
            <div style="display:flex;gap:6px">
              <button onclick='openMenuModal(${JSON.stringify(item)})'
                style="flex:1;padding:6px;background:#f5f0eb;border:none;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600">
                <i class="fas fa-edit"></i> Edit
              </button>
              <button onclick="toggleItem(${item.id})"
                style="flex:1;padding:6px;background:${item.is_available ? '#fff3cd' : '#d1e7dd'};border:none;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600;color:${item.is_available ? '#856404' : '#0a3622'}">
                ${item.is_available ? 'Disable' : 'Enable'}
              </button>
              <button onclick="deleteItem(${item.id},'${item.name.replace(/'/g, "\\'")}')"
                style="padding:6px 10px;background:#f8d7da;border:none;border-radius:6px;cursor:pointer;font-size:.78rem;color:#842029">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
        </div>`).join('')}
      </div>
    </div>`).join('')}
  </div>
  ${menuModal(cats)}`;
}

function menuModal(cats) {
  return `
  <div id="menuOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:16px;padding:30px;width:90%;max-width:460px;max-height:90vh;overflow-y:auto">
      <h3 id="mModalTitle" style="font-family:'Playfair Display',serif;margin:0 0 18px">Add Menu Item</h3>
      <input type="hidden" id="mId">
      <label style="font-size:.8rem;color:#888;font-weight:600">Category</label>
      <select id="mCat" style="width:100%;padding:9px;border:1.5px solid #e0d6cc;border-radius:8px;margin-bottom:11px;font-size:.9rem">
        ${cats.map(c => `<option value="${c.id}">${c.name}</option>`).join('')}
      </select>
      <label style="font-size:.8rem;color:#888;font-weight:600">Name</label>
      <input type="text" id="mName" style="width:100%;padding:9px;border:1.5px solid #e0d6cc;border-radius:8px;margin-bottom:11px;font-size:.9rem;box-sizing:border-box">
      <label style="font-size:.8rem;color:#888;font-weight:600">Description</label>
      <textarea id="mDesc" rows="2" style="width:100%;padding:9px;border:1.5px solid #e0d6cc;border-radius:8px;margin-bottom:11px;font-size:.9rem;font-family:inherit;box-sizing:border-box"></textarea>
      <label style="font-size:.8rem;color:#888;font-weight:600">Price (₱)</label>
      <input type="number" id="mPrice" min="0" step="0.01" style="width:100%;padding:9px;border:1.5px solid #e0d6cc;border-radius:8px;margin-bottom:11px;font-size:.9rem;box-sizing:border-box">
      <label style="font-size:.8rem;color:#888;font-weight:600">Image</label>
      <input type="file" id="mImage" accept="image/*" style="margin-bottom:5px">
      <img id="mPreview" style="display:none;width:100%;height:140px;object-fit:cover;border-radius:8px;margin-bottom:11px">
      <p id="mMsg" style="font-size:.82rem;display:none;margin-bottom:8px"></p>
      <div style="display:flex;gap:10px;margin-top:6px">
        <button onclick="closeMenuModal()" style="flex:1;padding:10px;background:#f5f0eb;border:none;border-radius:8px;font-weight:600;cursor:pointer">Cancel</button>
        <button onclick="saveMenuItem()" style="flex:1;padding:10px;background:#2f3133;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer">Save</button>
      </div>
    </div>
  </div>`;
}

async function openMenuModal(item = null) {
  document.getElementById('mModalTitle').textContent = item ? 'Edit Menu Item' : 'Add Menu Item';
  document.getElementById('mId').value    = item?.id || '';
  document.getElementById('mName').value  = item?.name || '';
  document.getElementById('mDesc').value  = item?.description || '';
  document.getElementById('mPrice').value = item?.base_price || '';
  document.getElementById('mMsg').style.display = 'none';
  if (item?.category_id) document.getElementById('mCat').value = item.category_id;
  const prev = document.getElementById('mPreview');
  if (item?.image_url) { prev.src = item.image_url; prev.style.display = 'block'; }
  else prev.style.display = 'none';
  document.getElementById('menuOverlay').style.display = 'flex';
}

function closeMenuModal() { document.getElementById('menuOverlay').style.display = 'none'; }

document.addEventListener('change', e => {
  if (e.target.id === 'mImage' && e.target.files[0]) {
    const r = new FileReader();
    r.onload = ev => { const p = document.getElementById('mPreview'); p.src = ev.target.result; p.style.display = 'block'; };
    r.readAsDataURL(e.target.files[0]);
  }
});

async function saveMenuItem() {
  const msg = document.getElementById('mMsg');
  const id  = document.getElementById('mId').value;
  const fd  = new FormData();
  fd.append('name',        document.getElementById('mName').value.trim());
  fd.append('description', document.getElementById('mDesc').value.trim());
  fd.append('base_price',  document.getElementById('mPrice').value);
  fd.append('category_id', document.getElementById('mCat').value);
  const img = document.getElementById('mImage').files[0];
  if (img) fd.append('image', img);
  const url  = id ? `${API}/menu.php?action=update&id=${id}` : `${API}/menu.php?action=create`;
  const data = await apiFetch(url, { method: 'POST', body: fd }).then(r => r.json());
  msg.textContent = data.message;
  msg.style.color = data.success ? '#27ae60' : '#e74c3c';
  msg.style.display = 'block';
  if (data.success) setTimeout(() => { closeMenuModal(); renderMenu(); }, 700);
}

async function toggleItem(id) {
  const data = await apiFetch(`${API}/menu.php?action=toggle&id=${id}`, { method: 'POST' }).then(r => r.json());
  if (data.success) { toast('Toggled', 'success'); renderMenu(); }
  else toast(data.message, 'error');
}

async function deleteItem(id, name) {
  if (!confirm(`Delete "${name}"?`)) return;
  const data = await apiFetch(`${API}/menu.php?action=delete&id=${id}`, { method: 'POST' }).then(r => r.json());
  if (data.success) { toast(`"${name}" deleted`, 'success'); renderMenu(); }
  else toast(data.message, 'error');
}

async function renderInventory() {
  const c = document.getElementById('pageContent');
  c.innerHTML = '<div style="padding:40px;text-align:center;color:#aaa"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
  const data = await apiFetch(`${API}/inventory.php?action=list`).then(r => r.json());
  const inv  = data.inventory || [];
  const cats = {};
  inv.forEach(i => { const k = i.category || 'Uncategorized'; if (!cats[k]) cats[k] = []; cats[k].push(i); });

  c.innerHTML = `
  <div style="padding:24px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px">
      <h2 style="margin:0;font-family:'Playfair Display',serif">Inventory</h2>
      <button onclick="openInvModal()" style="padding:10px 20px;background:#2f3133;color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:600">
        <i class="fas fa-plus"></i> Add Item
      </button>
    </div>
    ${Object.entries(cats).map(([cat, items]) => `
    <div style="margin-bottom:22px">
      <h3 style="font-family:'Playfair Display',serif;color:#c49a6c;margin-bottom:10px">${cat}</h3>
      <div style="background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.07)">
        <table style="width:100%;border-collapse:collapse;font-size:.88rem">
          <thead style="background:#f5f0eb">
            <tr>${['Item','Current Qty','Add Stock','Unit','Low Alert','Critical Alert','Status','Action'].map(h =>
              `<th style="padding:11px 14px;text-align:left;font-weight:600;color:#555">${h}</th>`).join('')}</tr>
          </thead>
          <tbody>
            ${items.map(i => `
            <tr style="border-top:1px solid #f5f5f5">
              <td style="padding:10px 14px;font-weight:600;color:#2f3133">${i.item_name}</td>
              <td style="padding:10px 14px;font-weight:700;color:#2f3133">${parseFloat(i.quantity).toFixed(2)}</td>
              <td style="padding:10px 14px">
                <input type="number" id="iq${i.id}" placeholder="+0" min="0" step="0.01"
                  style="width:75px;padding:5px 7px;border:1.5px solid ${i.is_critical ? '#c0392b' : i.is_low ? '#e74c3c' : '#ddd'};border-radius:6px;font-size:.88rem">
              </td>
              <td style="padding:10px 14px;color:#888">${i.unit}</td>
              <td style="padding:10px 14px;color:#888">${i.low_threshold} ${i.unit}</td>
              <td style="padding:10px 14px;color:#888">${i.critical_threshold || Math.round(i.low_threshold * 0.5)} ${i.unit}</td>
              <td style="padding:10px 14px">
                <span style="padding:3px 9px;border-radius:20px;font-size:.73rem;font-weight:700;
                  background:${i.is_critical ? '#c0392b' : i.is_low ? '#f8d7da' : '#d1e7dd'};
                  color:${i.is_critical ? '#fff' : i.is_low ? '#842029' : '#0a3622'}">
                  ${i.is_critical ? '🚨 Critical' : i.is_low ? '⚠ Low' : '✓ OK'}
                </span>
              </td>
              <td style="padding:10px 14px">
                <button onclick="saveInv(${i.id})"
                  style="padding:5px 12px;background:#d1e7dd;border:none;border-radius:6px;cursor:pointer;font-size:.79rem;font-weight:600;color:#0a3622">
                  Add
                </button>
              </td>
            </tr>`).join('')}
          </tbody>
        </table>
      </div>
    </div>`).join('')}
  </div>
  <div id="invOverlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:#fff;border-radius:16px;padding:30px;width:90%;max-width:400px">
      <h3 style="font-family:'Playfair Display',serif;margin:0 0 16px">Add Inventory Item</h3>
      <label style="font-size:.8rem;color:#888;font-weight:600">Item Name</label>
      <input type="text" id="inName" style="width:100%;padding:9px;border:1.5px solid #e0d6cc;border-radius:8px;margin-bottom:10px;font-size:.9rem;box-sizing:border-box">
      <label style="font-size:.8rem;color:#888;font-weight:600">Category</label>
      <input type="text" id="inCat" style="width:100%;padding:9px;border:1.5px solid #e0d6cc;border-radius:8px;margin-bottom:10px;font-size:.9rem;box-sizing:border-box">
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:9px;margin-bottom:14px">
        <div><label style="font-size:.78rem;color:#888;font-weight:600">Quantity</label>
          <input type="number" id="inQty" placeholder="0" min="0" style="width:100%;padding:8px;border:1.5px solid #e0d6cc;border-radius:8px;font-size:.88rem;box-sizing:border-box"></div>
        <div><label style="font-size:.78rem;color:#888;font-weight:600">Unit</label>
          <input type="text" id="inUnit" placeholder="pcs" style="width:100%;padding:8px;border:1.5px solid #e0d6cc;border-radius:8px;font-size:.88rem;box-sizing:border-box"></div>
        <div><label style="font-size:.78rem;color:#888;font-weight:600">Low Alert</label>
          <input type="number" id="inThresh" placeholder="10" min="0" style="width:100%;padding:8px;border:1.5px solid #e0d6cc;border-radius:8px;font-size:.88rem;box-sizing:border-box"></div>
      </div>
      <p id="invMsg" style="font-size:.82rem;display:none;margin-bottom:8px"></p>
      <div style="display:flex;gap:10px">
        <button onclick="document.getElementById('invOverlay').style.display='none'"
          style="flex:1;padding:10px;background:#f5f0eb;border:none;border-radius:8px;font-weight:600;cursor:pointer">Cancel</button>
        <button onclick="addInv()"
          style="flex:1;padding:10px;background:#2f3133;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer">Add</button>
      </div>
    </div>
  </div>`;
}

function openInvModal() { document.getElementById('invOverlay').style.display = 'flex'; }

async function saveInv(id) {
  const qty = document.getElementById('iq' + id)?.value;
  if (!qty || parseFloat(qty) <= 0) { toast('Enter stock to add', 'warning'); return; }
  const data = await apiFetch(`${API}/inventory.php?action=update&id=${id}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ add_quantity: qty })
  }).then(r => r.json());
  if (data.success) { toast('Stock added', 'success'); renderInventory(); }
  else toast(data.message, 'error');
}

async function addInv() {
  const msg  = document.getElementById('invMsg');
  const data = await apiFetch(`${API}/inventory.php?action=create`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      item_name:     document.getElementById('inName').value.trim(),
      category:      document.getElementById('inCat').value.trim(),
      quantity:      document.getElementById('inQty').value || 0,
      unit:          document.getElementById('inUnit').value || 'pcs',
      low_threshold: document.getElementById('inThresh').value || 10
    })
  }).then(r => r.json());
  msg.textContent   = data.message;
  msg.style.color   = data.success ? '#27ae60' : '#e74c3c';
  msg.style.display = 'block';
  if (data.success) setTimeout(() => { document.getElementById('invOverlay').style.display = 'none'; renderInventory(); }, 700);
}

function renderSettings() {
  const a = JSON.parse(localStorage.getItem('cc_admin') || '{}');
  document.getElementById('pageContent').innerHTML = `
  <div style="padding:24px;max-width:480px">
    <div style="background:#fff;border-radius:12px;padding:26px;box-shadow:0 2px 10px rgba(0,0,0,.07)">
      <h3 style="font-family:'Playfair Display',serif;margin:0 0 16px">Admin Account</h3>
      <p style="color:#555;margin-bottom:6px"><strong>Name:</strong> ${a.name || '—'}</p>
      <p style="color:#555;margin-bottom:6px"><strong>Email:</strong> ${a.email || '—'}</p>
      <p style="color:#555;margin-bottom:20px"><strong>Role:</strong> ${a.role || '—'}</p>
      <button onclick="adminOut()"
        style="padding:10px 22px;background:#e74c3c;color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:600">
        <i class="fas fa-sign-out-alt"></i> Sign Out
      </button>
    </div>
  </div>`;
}

async function adminOut() {
  await apiFetch(`${API}/auth.php?action=logout`, { method: 'POST' });
  clearAuth();
  location.href = 'admin-login.html';
}

document.addEventListener('DOMContentLoaded', async () => {
  document.getElementById('currentDate').textContent =
    new Date().toLocaleDateString('en-PH', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

  if (!getToken()) { location.href = 'admin-login.html'; return; }
  const session = await checkSession();
  if (!session || session.type !== 'admin') { location.href = 'admin-login.html'; return; }

  document.body.classList.add('ready');

  const admin = session.admin;
  localStorage.setItem('cc_admin', JSON.stringify(admin));
  const ni = document.querySelector('.admin-info h4');
  const ri = document.querySelector('.admin-info p');
  if (ni) ni.textContent = admin.name;
  if (ri) ri.textContent = admin.role.charAt(0).toUpperCase() + admin.role.slice(1);

  document.querySelectorAll('.menu-item[data-page]').forEach(m =>
    m.addEventListener('click', () => nav(m.dataset.page))
  );
  document.querySelectorAll('.menu-item').forEach(m => {
    if (m.querySelector('span')?.textContent?.trim() === 'Sign Out')
      m.addEventListener('click', adminOut);
  });

  const si = document.getElementById('searchInput');
  if (si) si.addEventListener('input', e => {
    if (currentPage === 'cashier') {
      cashierSearch = e.target.value;
      clearTimeout(window._ct);
      window._ct = setTimeout(() => loadCashier(1), 350);
    }
  });

  nav('cashier');

  // Load unread messages badge on startup
  apiFetch(`${API}/contact.php?action=list&page=1`).then(r => r.json()).then(data => {
    if (data.success && data.unread > 0) {
      const b = document.getElementById('unreadMsgBadge');
      if (b) { b.textContent = data.unread; b.style.display = 'inline-block'; }
    }
  }).catch(() => {});

  setInterval(() => {
    if (currentPage === 'cashier') loadCashier(cashierPage);
  }, 30000);
});

async function renderReports() {
  const c = document.getElementById('pageContent');
  const today = new Date().toISOString().slice(0, 10);

  c.innerHTML = `
  <div style="padding:24px">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
      <div>
        <h2 style="margin:0;font-family:'Playfair Display',serif">Daily Sales Report</h2>
        <p style="margin:4px 0 0;color:#888;font-size:.85rem">System-generated report</p>
      </div>
      <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <input type="date" id="reportDate" value="${today}"
          style="padding:9px 12px;border:1.5px solid #ddd;border-radius:8px;font-size:.88rem;color:#2f3133">
        <button onclick="loadDailyReport()"
          style="padding:9px 18px;background:#2f3133;color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:600;font-size:.88rem">
          <i class="fas fa-search"></i> Generate
        </button>
        <button onclick="printReport()"
          style="padding:9px 18px;background:#c49a6c;color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:600;font-size:.88rem">
          <i class="fas fa-print"></i> Print / Save PDF
        </button>
      </div>
    </div>
    <div id="reportContent">
      <div style="text-align:center;padding:60px;color:#aaa">
        <i class="fas fa-file-alt fa-3x" style="display:block;margin-bottom:12px;opacity:.3"></i>
        Select a date and click Generate.
      </div>
    </div>
  </div>`;

  loadDailyReport();
}

async function loadDailyReport() {
  const date = document.getElementById('reportDate')?.value;
  if (!date) return;

  const rc = document.getElementById('reportContent');
  rc.innerHTML = '<div style="text-align:center;padding:40px;color:#aaa"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';

  const data = await apiFetch(`${API}/analytics.php?action=daily_report&date=${date}`)
    .then(r => r.json()).catch(() => ({}));

  if (!data.success) {
    rc.innerHTML = `<div style="padding:30px;color:#e74c3c">Failed to load report. ${data.message || ''}</div>`;
    return;
  }

  const s   = data.summary  || {};
  const orders = data.orders || [];
  const tops   = data.top_products || [];

  const rev       = parseFloat(s.total_revenue       || 0);
  const fees      = parseFloat(s.total_delivery_fees || 0);
  const discounts = parseFloat(s.total_discounts     || 0);
  const avg       = parseFloat(s.average_order_value || 0);
  const totalOrds = parseInt(s.total_orders          || 0);

  const completed  = orders.filter(o => o.status === 'completed').length;
  const pending    = orders.filter(o => o.status === 'pending').length;
  const cancelled  = orders.filter(o => o.status === 'cancelled').length;
  const preparing  = orders.filter(o => o.status === 'preparing').length;

  const formatted = new Date(date + 'T00:00:00')
    .toLocaleDateString('en-PH', { weekday:'long', year:'numeric', month:'long', day:'numeric' });

  rc.innerHTML = `
  <!-- This div is what gets printed -->
  <div id="printArea" style="background:#f5f0eb;border-radius:12px;overflow:hidden;box-shadow:0 2px 16px rgba(0,0,0,.08)">

    <!-- Report Header -->
    <div style="background:#2f3133;color:#fff;padding:28px 36px;display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:16px">
      <div style="display:flex;align-items:center;gap:14px">
        <img src="IMAGES/cc-logo.png" alt="Logo"
          style="width:54px;height:54px;border-radius:50%;border:2px solid #c49a6c;object-fit:cover;flex-shrink:0">
        <div>
          <div style="font-family:'Playfair Display',serif;font-size:24px;font-weight:500">Coffee Chapters</div>
          <div style="font-size:18px;margin-top:4px;color:#e0d6cc">Daily Sales Report</div>
          <div style="font-size:13px;color:#a0a8b0;margin-top:6px">${formatted}</div>
        </div>
      </div>
      <div style="text-align:right;font-size:12px;color:#a0a8b0">
        <div style="color:#fff;font-size:13px;font-weight:600">SYSTEM GENERATED</div>
        <div>Generated: ${new Date().toLocaleString('en-PH')}</div>
        <div>Prepared by: ${(JSON.parse(localStorage.getItem('cc_admin') || '{}').name) || 'Admin'}</div>
      </div>
    </div>

    <div style="padding:28px 36px">

      <!-- KPI Summary -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:28px">
        ${[
          ['Total Revenue',     '₱' + rev.toFixed(2),       '#c49a6c'],
          ['Completed Orders',  totalOrds,                   '#16a085'],
          ['Avg Order Value',   '₱' + avg.toFixed(2),        '#3498db'],
          ['Delivery Fees',     '₱' + fees.toFixed(2),       '#8e44ad'],
          ['Discounts Given',   '₱' + discounts.toFixed(2),  '#e67e22'],
        ].map(([label, val, color]) => `
          <div style="background:#f8f6f3;border-radius:10px;padding:16px;border-left:4px solid ${color}">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:.07em;color:#888;margin-bottom:6px">${label}</div>
            <div style="font-size:22px;font-weight:700;color:#2f3133">${val}</div>
          </div>`).join('')}
      </div>

      <!-- Order Status Row — SCREEN (all 4 statuses) -->
      <div class="screen-only-badges" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:28px">
        ${[
          ['Completed',  completed,  '#d1e7dd','#0a3622'],
          ['Preparing',  preparing,  '#cfe2ff','#084298'],
          ['Pending',    pending,    '#fff3cd','#856404'],
          ['Cancelled',  cancelled,  '#f8d7da','#842029'],
        ].map(([label, cnt, bg, fg]) => `
          <div style="background:${bg};color:${fg};border-radius:20px;padding:6px 16px;font-size:.82rem;font-weight:700">
            ${label}: ${cnt}
          </div>`).join('')}
      </div>

      <!-- Order Status Row — PRINT ONLY (completed + cancelled only) -->
      <div class="print-only-badges" style="display:none;gap:10px;flex-wrap:wrap;margin-bottom:28px">
        ${[
          ['Completed',  completed,  '#d1e7dd','#0a3622'],
          ['Cancelled',  cancelled,  '#f8d7da','#842029'],
        ].map(([label, cnt, bg, fg]) => `
          <div style="background:${bg};color:${fg};border-radius:20px;padding:6px 16px;font-size:.82rem;font-weight:700">
            ${label}: ${cnt}
          </div>`).join('')}
      </div>

      <!-- Top Products -->
      ${tops.length ? `
      <div style="margin-bottom:28px">
        <div style="font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#888;margin-bottom:12px;font-weight:600">Top Products Today</div>
        <table style="width:100%;border-collapse:collapse;font-size:.86rem">
          <thead>
            <tr style="border-bottom:2px solid #2f3133">
              <th style="padding:8px 12px;text-align:left;font-weight:600;color:#555">#</th>
              <th style="padding:8px 12px;text-align:left;font-weight:600;color:#555">Product</th>
              <th style="padding:8px 12px;text-align:right;font-weight:600;color:#555">Qty Sold</th>
              <th style="padding:8px 12px;text-align:right;font-weight:600;color:#555">Sales</th>
            </tr>
          </thead>
          <tbody>
            ${tops.map((p, i) => `
            <tr style="border-bottom:1px solid #f0ebe4">
              <td style="padding:9px 12px;color:#888">${i + 1}</td>
              <td style="padding:9px 12px;font-weight:600;color:#2f3133">${p.item_name}</td>
              <td style="padding:9px 12px;text-align:right">${p.total_qty}</td>
              <td style="padding:9px 12px;text-align:right;font-weight:600;color:#c49a6c">₱${parseFloat(p.total_sales).toFixed(2)}</td>
            </tr>`).join('')}
          </tbody>
        </table>
      </div>` : ''}

      <!-- All Orders Table -->
      <div>
        <div style="font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#888;margin-bottom:12px;font-weight:600">
          All Orders — ${orders.length} total
        </div>
        <div style="overflow-x:auto">
          <table style="width:100%;border-collapse:collapse;font-size:.84rem">
            <thead>
              <tr style="border-bottom:2px solid #2f3133;background:#ede8e1">
                <th style="padding:9px 12px;text-align:left;font-weight:600;color:#555">Order Code</th>
                <th style="padding:9px 12px;text-align:left;font-weight:600;color:#555">Customer</th>
                <th style="padding:9px 12px;text-align:left;font-weight:600;color:#555">Items</th>
                <th style="padding:9px 12px;text-align:left;font-weight:600;color:#555">Payment</th>
                <th style="padding:9px 12px;text-align:left;font-weight:600;color:#555">Area</th>
                <th style="padding:9px 12px;text-align:right;font-weight:600;color:#555">Total</th>
                <th style="padding:9px 12px;text-align:center;font-weight:600;color:#555">Status</th>
                <th style="padding:9px 12px;text-align:left;font-weight:600;color:#555">Time</th>
              </tr>
            </thead>
            <tbody>
              ${orders.length ? orders.map((o, idx) => `
              <tr style="border-bottom:1px solid #e8e0d6;background:${idx % 2 === 0 ? '#f5f0eb' : '#ede8e1'}">
                <td style="padding:9px 12px;font-family:monospace;font-size:.8rem;color:#888">${o.order_code}</td>
                <td style="padding:9px 12px;font-weight:600;color:#2f3133">${o.customer_name}</td>
                <td style="padding:9px 12px;color:#555;font-size:.8rem">${(o.items || []).map(i => `${i.item_name} ×${i.quantity}`).join('<br>')}</td>
                <td style="padding:9px 12px;color:#555">${(o.payment_method || '').toUpperCase()}</td>
                <td style="padding:9px 12px;color:#555;font-size:.8rem">${o.delivery_area || '—'}</td>
                <td style="padding:9px 12px;text-align:right;font-weight:700;color:#c49a6c">₱${parseFloat(o.total_amount).toFixed(2)}</td>
                <td style="padding:9px 12px;text-align:center">${statusBadge(o.status)}</td>
                <td style="padding:9px 12px;color:#888;font-size:.8rem">${new Date(o.created_at).toLocaleTimeString('en-PH', { hour:'2-digit', minute:'2-digit' })}</td>
              </tr>`).join('')
              : `<tr><td colspan="8" style="padding:30px;text-align:center;color:#aaa">No orders for this date.</td></tr>`}
            </tbody>
            ${orders.length ? `
            <tfoot>
              <tr style="border-top:2px solid #2f3133;background:#ede8e1">
                <td colspan="5" style="padding:11px 12px;font-weight:700;color:#2f3133">TOTAL (Completed)</td>
                <td style="padding:11px 12px;text-align:right;font-weight:700;color:#c49a6c;font-size:1rem">₱${rev.toFixed(2)}</td>
                <td colspan="2"></td>
              </tr>
            </tfoot>` : ''}
          </table>
        </div>
      </div>

      <!-- Print-only section: Completed & Cancelled grouped -->
      <div class="print-only-orders" style="display:none">
        ${['completed','cancelled'].map(status => {
          const group = orders.filter(o => o.status === status);
          if (!group.length) return '';
          const groupColor = status === 'completed' ? '#0a3622' : '#842029';
          const groupBg    = status === 'completed' ? '#d1e7dd' : '#f8d7da';
          return `
          <div style="margin-bottom:24px">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px;font-weight:700;color:${groupColor};background:${groupBg};padding:6px 12px;border-radius:6px;display:inline-block">
              ${status.charAt(0).toUpperCase()+status.slice(1)} Orders (${group.length})
            </div>
            <table style="width:100%;border-collapse:collapse;font-size:.84rem">
              <thead>
                <tr style="border-bottom:2px solid #2f3133;background:#ede8e1">
                  <th style="padding:8px 12px;text-align:left;font-weight:600;color:#555">Order Code</th>
                  <th style="padding:8px 12px;text-align:left;font-weight:600;color:#555">Customer</th>
                  <th style="padding:8px 12px;text-align:left;font-weight:600;color:#555">Items</th>
                  <th style="padding:8px 12px;text-align:left;font-weight:600;color:#555">Payment</th>
                  <th style="padding:8px 12px;text-align:right;font-weight:600;color:#555">Total</th>
                  <th style="padding:8px 12px;text-align:left;font-weight:600;color:#555">Time</th>
                </tr>
              </thead>
              <tbody>
                ${group.map((o,idx) => `
                <tr style="border-bottom:1px solid #e8e0d6;background:${idx%2===0?'#f5f0eb':'#ede8e1'}">
                  <td style="padding:8px 12px;font-family:monospace;font-size:.8rem;color:#888">${o.order_code}</td>
                  <td style="padding:8px 12px;font-weight:600;color:#2f3133">${o.customer_name}</td>
                  <td style="padding:8px 12px;color:#555;font-size:.8rem">${(o.items||[]).map(i=>`${i.item_name} ×${i.quantity}`).join(', ')}</td>
                  <td style="padding:8px 12px;color:#555">${(o.payment_method||'').toUpperCase()}</td>
                  <td style="padding:8px 12px;text-align:right;font-weight:700;color:#c49a6c">₱${parseFloat(o.total_amount).toFixed(2)}</td>
                  <td style="padding:8px 12px;color:#888;font-size:.8rem">${new Date(o.created_at).toLocaleTimeString('en-PH',{hour:'2-digit',minute:'2-digit'})}</td>
                </tr>`).join('')}
              </tbody>
            </table>
          </div>`;
        }).join('')}
      </div>

    </div><!-- end padding wrapper -->
  </div><!-- end printArea -->`;
}

function printReport() {
  const area = document.getElementById('printArea');
  if (!area) { toast('Generate a report first.', 'warning'); return; }

  // Swap: hide screen elements, show print-only elements
  const fullTable      = area.querySelector('div[style*="overflow-x:auto"]');
  const groupedView    = area.querySelector('.print-only-orders');
  const screenBadges   = area.querySelector('.screen-only-badges');
  const printBadges    = area.querySelector('.print-only-badges');

  if (fullTable)    fullTable.style.display    = 'none';
  if (groupedView)  groupedView.style.display  = 'block';
  if (screenBadges) screenBadges.style.display = 'none';
  if (printBadges)  printBadges.style.display  = 'flex';

  // Capture HTML now (with print view visible)
  const printHTML = area.outerHTML;

  // Restore screen view immediately
  if (fullTable)    fullTable.style.display    = '';
  if (groupedView)  groupedView.style.display  = 'none';
  if (screenBadges) screenBadges.style.display = 'flex';
  if (printBadges)  printBadges.style.display  = 'none';

  const win = window.open('', '_blank');
  win.document.write(`<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Coffee Chapters — Sales Report</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', sans-serif; font-size: 13px; color: #2f3133; background: #f5f0eb; padding: 24px; }
    @media print {
      body { -webkit-print-color-adjust: exact; print-color-adjust: exact; background: #f5f0eb; }
    }
  </style>
</head>
<body>${printHTML}</body>
</html>`);
  win.document.close();
  win.focus();
  setTimeout(() => win.print(), 700);
}
// ── Messages (Contact Form Inbox) ────────────────────────────────────────────
async function renderMessages(page = 1) {
  const c = document.getElementById('pageContent');
  c.innerHTML = `<div style="padding:40px;color:#aaa;text-align:center"><i class="fas fa-spinner fa-spin"></i> Loading messages…</div>`;

  let data = {};
  try {
    const res = await apiFetch(`${API}/contact.php?action=list&page=${page}`);
    data = await res.json();
  } catch {
    c.innerHTML = `<p style="padding:40px;color:#e74c3c">Failed to load messages.</p>`;
    return;
  }

  if (!data.success) {
    c.innerHTML = `<p style="padding:40px;color:#e74c3c">${data.message || 'Error loading messages.'}</p>`;
    return;
  }

  // Update unread badge
  const badge = document.getElementById('unreadMsgBadge');
  if (badge) {
    badge.textContent = data.unread;
    badge.style.display = data.unread > 0 ? 'inline-block' : 'none';
  }

  const msgs = data.messages || [];

  if (msgs.length === 0) {
    c.innerHTML = `
      <div style="padding:60px;text-align:center;color:#aaa">
        <i class="fas fa-inbox" style="font-size:2.5rem;margin-bottom:16px;display:block"></i>
        <p style="margin:0;font-size:1rem">No messages yet.</p>
        <p style="margin:6px 0 0;font-size:.85rem">Customer messages from the contact form will appear here.</p>
      </div>`;
    return;
  }

  const rows = msgs.map(m => {
    const date = new Date(m.created_at).toLocaleString('en-PH', { month:'short', day:'numeric', year:'numeric', hour:'numeric', minute:'2-digit' });
    const preview = m.message.length > 100 ? m.message.slice(0, 100) + '…' : m.message;
    const unreadDot = m.is_read == 0
      ? `<span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#c49a6c;margin-right:8px;flex-shrink:0;margin-top:4px"></span>`
      : `<span style="display:inline-block;width:8px;height:8px;margin-right:8px;flex-shrink:0"></span>`;
    return `
      <div style="background:#fff;border:1.5px solid #f0e9e0;border-radius:12px;padding:18px 20px;margin-bottom:12px;cursor:pointer;transition:border-color .2s"
           onmouseover="this.style.borderColor='#c49a6c'" onmouseout="this.style.borderColor='#f0e9e0'"
           onclick="expandMessage(${m.id})">
        <div style="display:flex;align-items:flex-start;gap:0">
          ${unreadDot}
          <div style="flex:1;min-width:0">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;margin-bottom:4px">
              <span style="font-weight:700;color:#2f3133;font-size:.95rem">${m.name}</span>
              <span style="font-size:.78rem;color:#aaa">${date}</span>
            </div>
            <div style="font-size:.83rem;color:#c49a6c;margin-bottom:5px">${m.email}</div>
            <div style="font-size:.88rem;color:#666;line-height:1.5">${preview}</div>
          </div>
        </div>
      </div>`;
  }).join('');

  // Pagination
  let pagination = '';
  if (data.total_pages > 1) {
    const btns = Array.from({ length: data.total_pages }, (_, i) => {
      const p = i + 1;
      const active = p === data.page;
      return `<button onclick="renderMessages(${p})"
        style="margin:2px;padding:6px 12px;border-radius:6px;border:1.5px solid ${active ? '#2f3133' : '#ddd'};
               background:${active ? '#2f3133' : '#fff'};color:${active ? '#fff' : '#555'};cursor:pointer">${p}</button>`;
    }).join('');
    pagination = `<div style="margin-top:16px;text-align:center">${btns}</div>`;
  }

  c.innerHTML = `
    <div style="padding:28px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:10px">
        <div>
          <span style="font-size:.85rem;color:#888">${data.total} message${data.total !== 1 ? 's' : ''} total</span>
          ${data.unread > 0 ? `<span style="margin-left:10px;background:#fff3cd;color:#856404;font-size:.78rem;padding:2px 9px;border-radius:20px;font-weight:700">${data.unread} unread</span>` : ''}
        </div>
      </div>
      <div id="msgList">${rows}</div>
      ${pagination}
    </div>
    <!-- Message modal overlay -->
    <div id="msgModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center">
      <div style="background:#fff;border-radius:16px;padding:32px;width:90%;max-width:560px;max-height:80vh;overflow-y:auto;position:relative">
        <button onclick="closeMsgModal()" style="position:absolute;top:16px;right:16px;background:none;border:none;font-size:1.3rem;cursor:pointer;color:#aaa">✕</button>
        <div id="msgModalBody"></div>
      </div>
    </div>`;

  // Store messages for modal lookup
  window._ccMessages = msgs;
}

window.expandMessage = async function(id) {
  const m = (window._ccMessages || []).find(x => x.id == id);
  if (!m) return;

  // Mark as read via a quick silent fetch (best-effort)
  apiFetch(`${API}/contact.php?action=list`).catch(() => {});

  const date = new Date(m.created_at).toLocaleString('en-PH', { dateStyle:'long', timeStyle:'short' });
  document.getElementById('msgModalBody').innerHTML = `
    <h3 style="font-family:'Playfair Display',serif;margin:0 0 6px;color:#2f3133">Message from ${m.name}</h3>
    <p style="font-size:.82rem;color:#aaa;margin:0 0 20px">${date}</p>
    <table style="width:100%;font-size:.88rem;color:#555;border-collapse:collapse;margin-bottom:20px">
      <tr><td style="padding:5px 0;color:#aaa;width:60px">Name</td><td style="padding:5px 0;font-weight:600;color:#2f3133">${m.name}</td></tr>
      <tr><td style="padding:5px 0;color:#aaa">Email</td><td style="padding:5px 0"><a href="mailto:${m.email}" style="color:#c49a6c">${m.email}</a></td></tr>
    </table>
    <p style="font-size:.8rem;color:#aaa;text-transform:uppercase;letter-spacing:1px;margin:0 0 8px">Message</p>
    <p style="font-size:.95rem;color:#2f3133;line-height:1.8;white-space:pre-wrap;margin:0 0 24px">${m.message}</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a href="mailto:${m.email}?subject=Re: Your message to Coffee Chapters"
         style="flex:1;text-align:center;padding:10px;background:#2f3133;color:#fff;border-radius:8px;text-decoration:none;font-weight:600;font-size:.88rem">
        <i class="fas fa-reply"></i> Reply via Email
      </a>
      <button onclick="deleteMessage(${m.id})"
        style="padding:10px 18px;background:#fff;border:1.5px solid #e74c3c;color:#e74c3c;border-radius:8px;cursor:pointer;font-weight:600;font-size:.88rem">
        <i class="fas fa-trash"></i> Delete
      </button>
    </div>`;
  document.getElementById('msgModal').style.display = 'flex';
};

window.closeMsgModal = function() {
  document.getElementById('msgModal').style.display = 'none';
};

window.deleteMessage = async function(id) {
  if (!confirm('Delete this message? This cannot be undone.')) return;
  try {
    const res  = await apiFetch(`${API}/contact.php?action=delete`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id })
    });
    const data = await res.json();
    if (data.success) {
      closeMsgModal();
      renderMessages();
    } else {
      alert(data.message || 'Delete failed.');
    }
  } catch {
    alert('Network error.');
  }
};
