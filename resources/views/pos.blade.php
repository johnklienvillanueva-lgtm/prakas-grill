@extends('layouts.app')

@section('content')
<header class="topbar">
  <div class="brand" onclick="window.location='{{ route('pos') }}'">
    <div class="logo">
  <img src="{{ asset('images/logo.png') }}" alt="Prakas Grill" class="logo-img" onerror="this.style.display='none'; this.insertAdjacentHTML('afterend','PG')">
</div>
    <div class="brand-text">
      <div class="title">Prakas Grill</div>
      <div class="subtitle">Point of Sales</div>
    </div>
  </div>
  @php $user = auth()->user(); @endphp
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

<main class="container">
  <div class="content page active">
    <div class="menu-controls">
      <input type="search" id="menu-search" placeholder="Search menu..." autocomplete="off" aria-label="Search menu by name">
    </div>
    <div class="menu-grid" id="menu-grid">
      <div class="loading">Loading menu...</div>
    </div>
  </div>

  <aside class="sidebar">
    <div class="cart-header">
      <div class="cart-title">Cart (<span id="cart-count">0 items</span>)</div>
    </div>

    <div class="cart-list" id="cart-items"></div>

      <div class="cart-summary">
        <div style="width:100%;">
          <div>Subtotal: <span id="cart-subtotal">₱0.00</span></div>
          <div>VAT (12%): <span id="cart-vat">₱0.00</span></div>
          <div>Discount: <span id="cart-discount">₱0.00</span></div>
          <div>Total: <strong id="cart-total">₱0.00</strong></div>
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:8px;">
      <label>Discount Type:</label>
      <select id="discount-type">
        <option value="none">None</option>
        <option value="senior">Senior (20%)</option>
        <option value="pwd">PWD (20%)</option>
      </select>

      <label>Payment Type:</label>
      <select id="payment-type">
        <option value="cash">Cash</option>
        <option value="gcash">GCash</option>
      </select>

      <div id="cash-tendered-group" class="payment-amount-group">
        <label id="payment-amount-label" for="cash-tendered">Cash Tendered:</label>
        <input type="number" id="cash-tendered" placeholder="Enter cash amount" min="0" step="0.01">
      </div>

      <div>Change: <strong id="cart-change">₱0.00</strong></div>
    </div>

      <div class="cart-actions">
        <button id="clear-cart" class="btn ghost">Clear Cart</button>
        <button id="checkout" class="btn primary" disabled>Checkout</button>
        <button id="reprint-last" class="btn ghost" type="button">Reprint Last Receipt</button>
      </div>
    </aside>

  <!-- 🧾 Receipt Modal with Logo -->
  <div id="receipt-modal" class="modal hidden" aria-hidden="true">
    <div class="modal-content">
      <div id="receipt">
        <div class="receipt-header" style="text-align:center">
          <div class="receipt-logo" style="margin-bottom:8px">
            <img src="{{ asset('images/logo.png') }}" alt="Prakas Grill Logo" style="height:64px; width:auto; object-fit:contain;">
          </div>
          <h2 style="margin:6px 0 0;">Prakas Grill</h2>
          <p style="margin:2px 0 8px;">Cebu City</p>
          <hr>
        </div>

        <div class="receipt-body">
          {{-- JS fills the items + totals here --}}
        </div>

        <div class="receipt-footer" style="text-align:center">
          <hr>
          <p style="margin:6px 0 0;">Thank you for dining with us!</p>
        </div>
      </div>

      <div class="modal-actions">
        <button id="print-receipt" class="btn primary">Print</button>
        <button id="close-receipt" class="btn ghost">Close</button>
      </div>
    </div>
  </div>
</main>
@endsection
