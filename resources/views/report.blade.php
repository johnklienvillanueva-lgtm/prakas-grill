@extends('layouts.app')

@section('content')
<header class="topbar"> ... same topbar ... </header>

<main class="container">
  <div class="content page active" id="report">
    <div class="page-header">
      <h2>Sales Report</h2>
      <p class="page-header-desc">View daily and total sales.</p>
    </div>

    <div class="table-wrap">
      <table class="table" id="report-table">
        <thead><tr><th>Date</th><th>Items</th><th>Total</th></tr></thead>
        <tbody>
          @foreach($sales as $s)
            <tr>
              <td>{{ $s->created_at->format('Y-m-d H:i') }}</td>
              <td>
                @foreach($s->items as $it)
                  {{ $it->menu->name }} x{{ $it->quantity }}@if(!$loop->last), @endif
                @endforeach
              </td>
              <td>₱{{ number_format($s->total, 2) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:12px;">
      <button id="clear-sales" class="btn ghost">Clear Sales</button>
      <a href="{{ route('pos') }}" class="btn ghost">Back to POS</a>
    </div>
  </div>
</main>
@endsection
