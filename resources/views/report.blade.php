@extends('layouts.app')

@section('content')
<header class="topbar">
  <div class="brand" onclick="window.location='{{ route('pos') }}'">
    <div class="logo">
  <img src="{{ asset('images/logo.png') }}" alt="Prakas Grill" class="logo-img" onerror="this.style.display='none'; this.insertAdjacentHTML('afterend','PG')">
</div>

    <div class="brand-text">
      <div class="title">Prakas Grill</div>
      <div class="subtitle">Sales Report</div>
    </div>
  </div>

  @php
    $user = auth()->user();
    $exportParams = array_filter([
      'from' => $filters['from'] ?? null,
      'to' => $filters['to'] ?? null,
      'payment' => (($filters['payment'] ?? 'all') !== 'all') ? ($filters['payment'] ?? null) : null,
    ], fn ($value) => filled($value));
    $fromDate = $filters['from'] ?? null;
    $toDate = $filters['to'] ?? null;
    $paymentFilter = $filters['payment'] ?? 'all';
    $printFilters = [
      'Date Range' => ($fromDate || $toDate)
        ? trim(
            ($fromDate ? \Carbon\Carbon::parse($fromDate)->format('M d, Y') : 'Start') .
            ' – ' .
            ($toDate ? \Carbon\Carbon::parse($toDate)->format('M d, Y') : 'End')
          )
        : 'All Dates',
      'Payment Type' => $paymentFilter !== 'all' ? strtoupper($paymentFilter) : 'All Types',
    ];
  @endphp
  <div class="nav">
    <a href="{{ route('pos') }}" class="nav-btn {{ request()->routeIs('pos') ? 'active' : '' }}">POS</a>
    @if($user && $user->isAdmin())
      <a href="{{ route('inventory') }}" class="nav-btn {{ request()->routeIs('inventory') ? 'active' : '' }}">Inventory</a>
      <a href="{{ route('report') }}" class="nav-btn {{ request()->routeIs('report') ? 'active' : '' }}">Sales Report</a>
    @endif
    <form method="POST" action="{{ route('logout') }}" data-confirm="Log out from Prakas Grill?">
      @csrf
      <button type="submit" class="nav-btn logout-btn">Logout</button>
    </form>
  </div>
</header>

<main id="report-page">
  <div class="print-header">
    <h1>Prakas Grill</h1>
    <p>Cebu City</p>
    <h2>Sales Report</h2>
    <p>Generated: {{ now()->format('F d, Y h:i A') }}</p>
    @foreach($printFilters as $label => $value)
      <p><strong>{{ $label }}:</strong> {{ $value }}</p>
    @endforeach
  </div>
  <div class="report-wrapper">
    <div class="page-header">
      <h2>Sales Report</h2>
      <p class="page-header-desc">All completed transactions with VAT, discounts, and payment type</p>
      <form method="GET" action="{{ route('report') }}" class="report-filters">
        <div class="filter-group">
          <label for="from">From</label>
          <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="filter-group">
          <label for="to">To</label>
          <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="filter-group">
          <label for="payment">Payment Type</label>
          <select id="payment" name="payment">
            <option value="all" {{ ($filters['payment'] ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
            <option value="cash" {{ ($filters['payment'] ?? '') === 'cash' ? 'selected' : '' }}>Cash</option>
            <option value="gcash" {{ ($filters['payment'] ?? '') === 'gcash' ? 'selected' : '' }}>GCash</option>
          </select>
        </div>
        <div class="filter-actions">
          <button type="submit" class="btn primary small">Apply</button>
          <a href="{{ route('report') }}" class="btn ghost small">Reset</a>
        </div>
      </form>
      <div class="report-actions">
        <button id="print-report" class="btn ghost small" type="button">🖨 Print</button>
        <a href="{{ route('report.export', $exportParams) }}" class="btn ghost small">⬇ Export CSV</a>
        <button id="clear-sales" class="btn danger small" type="button">🗑 Clear All</button>
      </div>
    </div>

    @if($sales->isNotEmpty())
      <div class="totals-grid">
        <div class="total-card">
          <span class="label">Subtotal</span>
          <span class="value">₱{{ number_format($totals['subtotal'], 2) }}</span>
        </div>
        <div class="total-card">
          <span class="label">VAT</span>
          <span class="value">₱{{ number_format($totals['vat'], 2) }}</span>
        </div>
        <div class="total-card">
          <span class="label">Discount</span>
          <span class="value">₱{{ number_format($totals['discount'], 2) }}</span>
        </div>
        <div class="total-card highlight">
          <span class="label">Total</span>
          <span class="value">₱{{ number_format($totals['total'], 2) }}</span>
        </div>
      </div>
    @endif

    @if($sales->isNotEmpty())
      <div class="analytics-section">
        <div class="analytics-cards">
          <div class="analytics-card">
            <span class="label">Average Ticket</span>
            <span class="value">₱{{ number_format($analytics['average_ticket'], 2) }}</span>
          </div>
          <div class="analytics-card">
            <span class="label">Orders</span>
            <span class="value">{{ number_format($analytics['order_count']) }}</span>
          </div>
        </div>
        <div class="analytics-charts">
          <div class="chart-card">
            <h3>Daily Sales</h3>
            <canvas id="daily-sales-chart" height="160"></canvas>
          </div>
          <div class="chart-card">
            <h3>Payment Mix</h3>
            <canvas id="payment-chart" height="160"></canvas>
          </div>
        </div>
      </div>
    @endif

    <div class="table-wrap">
      <table class="table" id="report-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Items</th>
            <th>Payment Type</th>
            <th>Subtotal</th>
            <th>VAT (12%)</th>
            <th>Discount</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          @forelse($sales as $s)
            <tr>
              <td>{{ $s->created_at->format('Y-m-d H:i') }}</td>
              <td>
                @foreach($s->items as $it)
                  {{ $it->menu->name }} x{{ $it->quantity }}@if(!$loop->last), @endif
                @endforeach
              </td>
              <td>{{ strtoupper($s->payment_type ?? 'CASH') }}</td>
              <td>₱{{ number_format($s->subtotal, 2) }}</td>
              <td>₱{{ number_format($s->vat, 2) }}</td>
              <td>₱{{ number_format($s->discount, 2) }}</td>
              <td style="font-weight:700;color:var(--accent)">₱{{ number_format($s->total_amount, 2) }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align:center;color:var(--muted);padding:20px;">No sales yet</td>
            </tr>
          @endforelse

          @if($sales->isNotEmpty())
            <tr class="grand-total-row">
              <td colspan="3">Grand Totals</td>
              <td>₱{{ number_format($totals['subtotal'], 2) }}</td>
              <td>₱{{ number_format($totals['vat'], 2) }}</td>
              <td>₱{{ number_format($totals['discount'], 2) }}</td>
              <td style="color:var(--accent);font-weight:800;">₱{{ number_format($totals['total'], 2) }}</td>
            </tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>
</main>

<style>
/* ✅ Center the entire page */
#report-page {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: calc(100vh - 100px);
  padding: 20px;
}

/* ✅ Report container */
.report-wrapper {
  background: var(--card);
  padding: 30px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  width: 90%;
  max-width: 1000px;
  text-align: center;
  margin-top: 60px;
}

/* ✅ Header + Buttons */
.page-header {
  text-align: center;
  margin-bottom: 20px;
}
.page-header h2 {
  font-size: 24px;
  margin-bottom: 5px;
  font-weight: 800;
  color: var(--accent);
}
.page-header-desc {
  font-size: 14px;
  color: var(--muted);
}
.report-actions {
  margin-top: 10px;
  display: flex;
  justify-content: center;
  gap: 10px;
  flex-wrap: wrap;
}

/* ✅ Table Styling */
.table-wrap {
  display: flex;
  justify-content: center;
  overflow-x: auto;
}
.table {
  border-collapse: collapse;
  width: 100%;
  max-width: 900px;
}
.table th, .table td {
  text-align: center;
  padding: 10px;
  border-bottom: 1px solid rgba(255,122,24,0.1);
}
.table th {
  background: rgba(255,122,24,0.05);
  font-weight: 700;
}
.grand-total-row {
  font-weight: 800;
  background: rgba(255,122,24,0.1);
}

.report-filters {
  margin-top: 20px;
  display: flex;
  justify-content: center;
  gap: 16px;
  flex-wrap: wrap;
  align-items: flex-end;
}
.filter-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 140px;
  text-align: left;
}
.filter-group label {
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--muted);
}
.filter-group input,
.filter-group select {
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid rgba(255,122,24,0.2);
  background: rgba(255,255,255,0.02);
  color: var(--text);
}
.filter-group input:focus,
.filter-group select:focus {
  outline: none;
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(255,122,24,0.12);
}
.filter-actions {
  display: flex;
  gap: 10px;
}

.totals-grid {
  margin: 24px auto;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 16px;
}
.total-card {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,122,24,0.15);
  border-radius: 12px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}
.total-card .label {
  font-size: 12px;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.08em;
}
.total-card .value {
  font-size: 20px;
  font-weight: 800;
  color: var(--text);
}
.total-card.highlight {
  background: linear-gradient(135deg, rgba(255,122,24,0.18), rgba(255,180,107,0.12));
  border-color: rgba(255,122,24,0.4);
}

.analytics-section {
  margin: 28px auto;
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.analytics-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: 16px;
}
.analytics-card {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,122,24,0.15);
  border-radius: 12px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}
.analytics-card .label {
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--muted);
}
.analytics-card .value {
  font-size: 22px;
  font-weight: 800;
  color: var(--text);
}
.analytics-charts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 18px;
}
.chart-card {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,122,24,0.1);
  border-radius: 12px;
  padding: 18px;
  box-shadow: var(--shadow-sm);
  text-align: left;
}
.chart-card h3 {
  margin: 0 0 12px;
  font-size: 14px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--muted);
}
.chart-card canvas {
  width: 100% !important;
  max-height: 240px;
}

/* ✅ Responsive */
@media (max-width: 768px) {
  .report-wrapper {
    width: 95%;
    padding: 20px;
  }
  .table th, .table td {
    padding: 8px 5px;
    font-size: 13px;
  }
  .report-filters {
    flex-direction: column;
    align-items: stretch;
  }
  .filter-actions {
    justify-content: flex-start;
  }
}

@media (max-width: 480px) {
  .report-wrapper {
    width: 100%;
    padding: 15px;
    border-radius: 10px;
  }
  .page-header h2 {
    font-size: 20px;
  }
  .table th, .table td {
    font-size: 12px;
  }
}

/* ✅ Print Styles */
 .print-header { display: none; }
@media print {
  body {
    background: #fff !important;
    color: #000 !important;
    margin: 0;
    font-family: 'Inter', Arial, sans-serif;
    font-size: 12px;
  }
  #report-page {
    min-height: auto;
    padding: 0;
    display: block;
  }
  .print-header {
    display: block !important;
    text-align: center;
    margin-bottom: 16px;
  }
  .print-header h1,
  .print-header h2 {
    margin: 0;
    font-weight: 700;
  }
  .print-header p {
    margin: 2px 0;
  }
  .report-wrapper {
    background: transparent;
    box-shadow: none;
    margin: 0;
    padding: 0;
    width: 100%;
  }
  .page-header,
  .report-actions,
  .report-filters,
  .analytics-section,
  .topbar,
  .nav,
  .btn,
  #clear-sales {
    display: none !important;
  }
  .totals-grid {
    width: 100%;
    margin: 0 0 12px;
  }
  .total-card {
    border: 1px solid #999;
    background: transparent;
    box-shadow: none;
  }
  .table-wrap {
    display: block;
  }
  table { width: 100%; border-collapse: collapse; }
  th, td {
    border: 1px solid #000;
    padding: 6px;
    text-align: center;
    font-size: 12px;
    color: #000;
  }
  tr { page-break-inside: avoid; }
  h2 { color: black !important; }
  @page { margin: 12mm; }
}
</style>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const printBtn = document.getElementById('print-report');
  const clearSalesBtn = document.getElementById('clear-sales');

  if (printBtn) {
    printBtn.addEventListener('click', () => window.print());
  }

  if (clearSalesBtn) {
    clearSalesBtn.addEventListener('click', async () => {
      if (!confirm('Clear all sales?')) return;
      try {
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const res = await fetch('/report/clear', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token }
        });
        const json = await res.json();
        alert(json.message || 'Cleared');
        window.location.reload();
      } catch (e) {
        alert('Failed to clear sales');
      }
    });
  }

  const analytics = {!! json_encode($analytics ?? [
    'daily' => ['labels' => [], 'totals' => [], 'orders' => []],
    'payment' => ['labels' => [], 'totals' => []],
  ]) !!};

  if (typeof Chart === 'undefined') {
    console.warn('Chart.js not loaded; analytics charts skipped.');
    return;
  }

  const dailyCanvas = document.getElementById('daily-sales-chart');
  if (dailyCanvas && analytics.daily.labels && analytics.daily.labels.length) {
    const dailyTotals = (analytics.daily.totals || []).map(Number);
    const dailyOrders = (analytics.daily.orders || []).map(Number);
    new Chart(dailyCanvas, {
      type: 'line',
      data: {
        labels: analytics.daily.labels,
        datasets: [
          {
            label: 'Total Sales',
            data: dailyTotals,
            borderColor: '#ff7a18',
            backgroundColor: 'rgba(255,122,24,0.2)',
            borderWidth: 2,
            tension: 0.3,
            yAxisID: 'y',
          },
          {
            label: 'Orders',
            data: dailyOrders,
            borderColor: '#6c8cff',
            backgroundColor: 'rgba(108,140,255,0.25)',
            borderDash: [6, 4],
            borderWidth: 1.5,
            tension: 0.3,
            yAxisID: 'y1',
          }
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: value => '₱' + Number(value).toLocaleString('en-PH'),
            },
            grid: { color: 'rgba(255,255,255,0.05)' },
          },
          y1: {
            position: 'right',
            beginAtZero: true,
            grid: { drawOnChartArea: false },
          }
        },
        plugins: {
          legend: { labels: { color: 'rgba(233,236,239,0.8)' } },
          tooltip: {
            callbacks: {
              label: context => {
                if (context.datasetIndex === 0) {
                  return `${context.dataset.label}: ₱${Number(context.parsed.y).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
                }
                return `${context.dataset.label}: ${context.parsed.y}`;
              }
            }
          }
        }
      }
    });
  }

  const paymentCanvas = document.getElementById('payment-chart');
  if (paymentCanvas && analytics.payment.labels && analytics.payment.labels.length) {
    const colors = ['#ff7a18', '#6c8cff', '#00b894', '#e84393', '#fdcb6e'];
    new Chart(paymentCanvas, {
      type: 'doughnut',
      data: {
        labels: analytics.payment.labels,
        datasets: [{
          data: analytics.payment.totals.map(Number),
          backgroundColor: colors.slice(0, analytics.payment.labels.length),
          borderWidth: 1,
        }]
      },
      options: {
        plugins: {
          legend: {
            position: 'bottom',
            labels: { color: 'rgba(233,236,239,0.8)' }
          },
          tooltip: {
            callbacks: {
              label: context => {
                return `${context.label}: ₱${Number(context.parsed).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
              }
            }
          }
        }
      }
    });
  }
});
</script>
@endpush

@endsection
