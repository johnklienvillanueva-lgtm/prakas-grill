@extends('layouts.app')

@section('content')
<header class="topbar">
  <div class="brand" id="brand-logo" onclick="window.location='{{ route('pos') }}'">
    <div class="logo">PG</div>
    <div class="brand-text">
      <div class="title">Prakas Grill</div>
      <div class="subtitle">Point of Sales</div>
    </div>
  </div>
  <div class="nav">
    <a href="{{ route('pos') }}" class="nav-btn {{ ($activePage ?? '') == 'pos' ? 'active' : '' }}">POS</a>
    <a href="{{ route('inventory') }}" class="nav-btn {{ ($activePage ?? '') == 'inventory' ? 'active' : '' }}">Inventory</a>
    <a href="{{ route('report') }}" class="nav-btn {{ ($activePage ?? '') == 'report' ? 'active' : '' }}">Sales Report</a>
  </div>
</header>

<main class="container">
  <div class="content page active" id="pos">
    <div class="menu-controls">
      <input type="search" id="menu-search" placeholder="Search menu...">
    </div>

    <div class="menu-grid" id="menu-grid">
      <div class="loading">Loading menu...</div>
    </div>
  </div>

  <aside class="sidebar" id="sidebar">
    <div class="cart-header">
      <div class="cart-title">Cart (<span id="cart-count">0 items</span>)</div>
    </div>
    <div class="cart-list" id="cart-items"></div>
    <div class="cart-summary">
      <div>Total:</div>
      <div class="cart-total" id="cart-total">₱0</div>
    </div>
    <div class="cart-actions">
      <button id="clear-cart" class="btn ghost">Clear Cart</button>
      <button id="checkout" class="btn primary">Checkout</button>
    </div>
  </aside>

  <!-- Receipt Modal -->
  <div id="receipt-modal" class="modal hidden" aria-hidden="true">
    <div class="modal-content">
      <div id="receipt"></div>
      <div class="modal-actions">
        <button id="print-receipt" class="btn primary">Print</button>
        <button id="close-receipt" class="btn ghost">Close</button>
      </div>
    </div>
  </div>

  <div id="toast" class="toast hidden"></div>
</main>
@endsection
