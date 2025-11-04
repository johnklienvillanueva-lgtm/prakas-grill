@extends('layouts.app')

@section('content')
<header class="topbar">
  <div class="brand" onclick="window.location='{{ route('pos') }}'">
    <div class="logo">PG</div>
    <div class="brand-text">
      <div class="title">Prakas Grill</div>
      <div class="subtitle">Sales Report</div>
    </div>
  </div>

  <div class="nav">
    <a href="{{ route('pos') }}" class="nav-btn">POS</a>
    <a href="{{ route('inventory') }}" class="nav-btn">Inventory</a>
    <a href="{{ route('report') }}" class="nav-btn active">Sales Report</a>
  </div>
</header>

<main id="report-page">
  <div class="report-wrapper">
    <div class="page-header">
      <h2>Sales Report</h2>
      <p class="page-header-desc">All completed transactions with VAT, discounts, and payment type</p>
      <div class="report-actions">
        <button id="print-report" class="btn ghost small">🖨 Print</button>
        <button id="clear-sales" class="btn danger small">🗑 Clear All</button>
      </div>
    </div>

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
          @php
            $grandSubtotal = 0;
            $grandVat = 0;
            $grandDiscount = 0;
            $grandTotal = 0;
          @endphp

          @forelse($sales as $s)
            @php
              $grandSubtotal += $s->subtotal;
              $grandVat += $s->vat;
              $grandDiscount += $s->discount;
              $grandTotal += $s->total_amount;
            @endphp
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

          @if(count($sales) > 0)
            <tr class="grand-total-row">
              <td colspan="3">Grand Totals</td>
              <td>₱{{ number_format($grandSubtotal, 2) }}</td>
              <td>₱{{ number_format($grandVat, 2) }}</td>
              <td>₱{{ number_format($grandDiscount, 2) }}</td>
              <td style="color:var(--accent);font-weight:800;">₱{{ number_format($grandTotal, 2) }}</td>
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
@media print {
  body { background: white; color: black; }
  .topbar, .nav, .btn, #clear-sales { display: none !important; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #000; padding: 6px; }
  h2 { color: black !important; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const printBtn = document.getElementById('print-report');
  const clearSalesBtn = document.getElementById('clear-sales');

  // 🖨 Print report
  if (printBtn) {
    printBtn.addEventListener('click', () => window.print());
  }

  // 🗑 Clear sales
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
});
</script>
@endsection
