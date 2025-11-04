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

<main id="inventory-page">
  <div class="inventory-wrapper">
    <div class="page-header">
      <h2>Inventory Management</h2>
      <p class="page-header-desc">Update stock quantities here.</p>
    </div>

    <div class="table-wrap">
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
/* ✅ Fully Centered Layout */
#inventory-page {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: calc(100vh - 100px);
  padding: 20px;
}

/* ✅ Inventory Wrapper */
.inventory-wrapper {
  background: var(--card);
  padding: 30px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  width: 85%;
  max-width: 900px;
  text-align: center;
  margin-top: 60px;
}

/* ✅ Header */
.page-header {
  text-align: center;
  margin-bottom: 20px;
}
.page-header h2 {
  font-size: 24px;
  font-weight: 800;
  color: var(--accent);
}
.page-header-desc {
  color: var(--muted);
  font-size: 14px;
}

/* ✅ Table Wrapper */
.table-wrap {
  display: flex;
  justify-content: center;
  overflow-x: auto;
}

/* ✅ Table Styles */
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
  text-align: center;
}
.inventory-table th {
  background: rgba(255,122,24,0.05);
  font-weight: 700;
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

/* ✅ Responsive */
@media (max-width: 768px) {
  .inventory-wrapper {
    width: 95%;
    padding: 20px;
  }
  .inventory-table th, .inventory-table td {
    padding: 8px 5px;
    font-size: 13px;
  }
}

@media (max-width: 480px) {
  .inventory-wrapper {
    width: 100%;
    padding: 15px;
    border-radius: 10px;
  }
  .page-header h2 {
    font-size: 20px;
  }
  .inventory-table th, .inventory-table td {
    font-size: 12px;
  }
  .stock-input {
    width: 55px;
    padding: 4px;
  }
}
</style>
@endsection
