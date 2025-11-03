@extends('layouts.app')

@section('content')
<header class="topbar">
  <div class="brand" onclick="window.location='{{ route('pos') }}'">
    <div class="logo">PG</div>
    <div class="brand-text">
      <div class="title">Prakas Grill</div>
      <div class="subtitle">Inventory</div>
    </div>
  </div>
  <div class="nav">
    <a href="{{ route('pos') }}" class="nav-btn {{ ($activePage == 'pos') ? 'active' : '' }}">POS</a>
    <a href="{{ route('inventory') }}" class="nav-btn {{ ($activePage == 'inventory') ? 'active' : '' }}">Inventory</a>
    <a href="{{ route('report') }}" class="nav-btn {{ ($activePage == 'report') ? 'active' : '' }}">Sales Report</a>
  </div>
</header>

<main class="container">
  <div class="content page active" id="inventory">
    <div class="page-header">
      <h2>Inventory Management</h2>
      <p class="page-header-desc">Update stock quantities here.</p>
    </div>

    <table class="inventory-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Price (₱)</th>
          <th>Stock</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
  @foreach ($menus as $menu)
    <tr data-id="{{ $menu->id }}">
      <td>{{ $menu->name }}</td>
      <td>{{ $menu->price }}</td>
      <td><input type="number" class="stock-input" value="{{ $menu->stock }}"></td>
      <td><button class="btn primary save-btn">Save</button></td>
    </tr>
  @endforeach
</tbody>

    </table>
  </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const rows = document.querySelectorAll('.inventory-table tbody tr');
  rows.forEach(row => {
    const saveBtn = row.querySelector('.save-btn');
    const stockInput = row.querySelector('.stock-input');
    const id = row.dataset.id;

    saveBtn.addEventListener('click', async () => {
      const stock = stockInput.value;
      const response = await fetch(`/inventory/update/${id}`, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({ stock })
      });

      if (response.ok) {
        alert('Stock updated!');
      } else {
        alert('Error updating stock.');
      }
    });
  });
});
</script>

<style>
.inventory-table {
  width: 100%;
  border-collapse: collapse;
  background: var(--card);
  border-radius: 14px;
  overflow: hidden;
}
.inventory-table th, .inventory-table td {
  padding: 12px;
  border-bottom: 1px solid rgba(255,122,24,0.1);
}
.inventory-table th {
  text-align: left;
  background: rgba(255,122,24,0.05);
}
.stock-input {
  width: 70px;
  padding: 6px;
  border-radius: 6px;
  border: 1px solid rgba(255,122,24,0.2);
  background: transparent;
  color: var(--text);
  text-align: center;
}
</style>
@endsection
