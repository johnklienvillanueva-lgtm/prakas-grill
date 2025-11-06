@extends('layouts.app')
@php
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

$resolveImageUrl = function (?string $path) {
    if (!$path) {
        return null;
    }
    if (Str::startsWith($path, ['http://', 'https://', '//'])) {
        return $path;
    }
    if (file_exists(public_path($path))) {
        return asset($path);
    }
    if (Storage::disk('public')->exists($path)) {
        return Storage::disk('public')->url($path);
    }
    return null;
};
@endphp

@section('content')
<header class="topbar">
  <div class="brand" onclick="window.location='{{ route('pos') }}'">
    <div class="logo">
  <img src="{{ asset('images/logo.png') }}" alt="Prakas Grill" class="logo-img" onerror="this.style.display='none'; this.insertAdjacentHTML('afterend','PG')">
</div>

    <div class="brand-text">
      <div class="title">Prakas Grill</div>
      <div class="subtitle">Inventory</div>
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

<main id="inventory-page">
  <style>
    .photo-cell .image-edit-fields {
      display: none;
    }
    .inventory-row.editing .image-edit-fields {
      display: block;
      margin-top: 0.5rem;
    }
    .inventory-row.editing .image-edit-fields .image-path-input {
      width: 100%;
    }
  </style>
  <div class="inventory-wrapper">
    <div class="page-header">
      <h2>Inventory Management</h2>
      <p class="page-header-desc">Update stock quantities here.</p>
    </div>

    @php
      $uploadStatus = session('inventory_upload_status');
      $createStatus = session('inventory_create_status');
    @endphp
    @if($createStatus && ($createStatus['success'] ?? false))
      <div class="inventory-alert success">
        New menu item <strong>{{ $createStatus['menu']['name'] ?? '' }}</strong> added.
      </div>
    @endif
    @if($uploadStatus)
      <div class="inventory-alert {{ !empty($uploadStatus['failed']) ? 'error' : 'success' }}">
        @if(($uploadStatus['success'] ?? 0) > 0)
          <p><strong>{{ $uploadStatus['success'] }}</strong> item(s) updated from CSV.</p>
        @endif
        @if(!empty($uploadStatus['failed']))
          <p>Some rows were skipped:</p>
          <ul>
            @foreach(array_slice($uploadStatus['failed'], 0, 5) as $fail)
              <li>Row {{ $fail['row'] ?? '?' }} – {{ $fail['reason'] }}</li>
            @endforeach
            @if(count($uploadStatus['failed']) > 5)
              <li>…and {{ count($uploadStatus['failed']) - 5 }} more.</li>
            @endif
          </ul>
        @endif
      </div>
    @endif
    @if($errors->has('inventory_csv'))
      <div class="inventory-alert error">
        {{ $errors->first('inventory_csv') }}
      </div>
    @endif

    <div class="table-wrap">
      <table class="inventory-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Photo</th>
            <th>Price (₱)</th>
            <th>Stock</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($menus as $menu)
            @php
              $stock = (int) $menu->stock;
              $rowClass = $stock <= 0 ? 'out-stock' : ($stock < 10 ? 'low-stock' : '');
              $imageUrl = $resolveImageUrl($menu->image_path ?? null);
            @endphp
            <tr data-id="{{ $menu->id }}" data-stock="{{ $stock }}" data-image="{{ $imageUrl }}" data-price="{{ $menu->price }}" class="inventory-row {{ $rowClass }}">
              <td class="inventory-name">{{ $menu->name }}</td>
              <td class="photo-cell">
                <div class="menu-photo {{ $imageUrl ? '' : 'no-image' }}" @if($imageUrl) style="background-image:url('{{ $imageUrl }}')" @endif>
                  <span>{{ strtoupper(substr($menu->name,0,1)) }}</span>
                </div>
                <div class="image-edit-fields">
                  <input type="text" class="image-path-input" placeholder="images/menu/{{ Str::slug($menu->name) }}.jpg" value="{{ $menu->image_path }}" disabled aria-label="{{ $menu->name }} image path">
                  <small class="image-hint">Path relative to <code>public/</code> or full URL.</small>
                </div>
              </td>
              <td>
                <div class="price-cell">
                  <span class="peso">₱</span>
                  <input type="number" class="price-input" min="0" step="0.01" value="{{ number_format($menu->price, 2, '.', '') }}" disabled aria-label="{{ $menu->name }} price in pesos">
                </div>
              </td>
              <td>
                <div class="stock-cell">
                  <input type="number" class="stock-input" value="{{ $stock }}" min="0" step="1" disabled aria-label="{{ $menu->name }} stock count">
                  <span class="stock-pill"></span>
                </div>
              </td>
              <td>
                <div class="row-actions">
                  <button class="btn primary edit-btn" type="button">Edit</button>
                  <button class="btn ghost cancel-btn" type="button" hidden>Cancel</button>
                  <button class="btn danger delete-btn" type="button">Delete</button>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</main>

<section class="inventory-forms">
  <form method="POST" action="{{ route('inventory.store') }}" class="inventory-create">
    @csrf
    <div class="create-field">
      <label for="new-name">Name</label>
      <input type="text" id="new-name" name="name" value="{{ old('name') }}" required>
    </div>
    <div class="create-field">
      <label for="new-price">Price (₱)</label>
      <input type="number" step="0.01" min="0" id="new-price" name="price" value="{{ old('price', 0) }}" required>
    </div>
    <div class="create-field">
      <label for="new-stock">Stock</label>
      <input type="number" min="0" id="new-stock" name="stock" value="{{ old('stock', 0) }}" required>
    </div>
    <div class="create-field">
      <label for="new-image">Photo path (optional)</label>
      <input type="text" id="new-image" name="image_path" placeholder="images/menu/new-item.jpg" value="{{ old('image_path') }}">
    </div>
    <button type="submit" class="btn primary small">Add Menu Item</button>
  </form>

  <form method="POST" action="{{ route('inventory.upload') }}" enctype="multipart/form-data" class="inventory-upload">
    @csrf
    <label class="upload-field">
      <span>Bulk update via CSV</span>
      <input type="file" name="inventory_csv" accept=".csv" required>
    </label>
    <button type="submit" class="btn ghost small">Upload</button>
    <p class="upload-hint">Columns supported: <code>id</code> or <code>name</code>, optional <code>price</code>, required <code>stock</code>.</p>
  </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const csrfToken = '{{ csrf_token() }}';
  const rows = document.querySelectorAll('.inventory-table tbody tr');

  const updateRowAppearance = (row, stock) => {
    if (Number.isNaN(stock)) return;
    row.dataset.stock = stock;
    row.classList.remove('low-stock', 'out-stock');
    const pill = row.querySelector('.stock-pill');
    if (pill) {
      pill.textContent = '';
      pill.classList.remove('show', 'danger');
    }
    if (stock <= 0) {
      row.classList.add('out-stock');
      if (pill) {
        pill.textContent = 'Out of stock';
        pill.classList.add('show', 'danger');
      }
    } else if (stock < 10) {
      row.classList.add('low-stock');
      if (pill) {
        pill.textContent = `Low (${stock})`;
        pill.classList.add('show');
      }
    }
  };

  rows.forEach(row => {
    const editBtn = row.querySelector('.edit-btn');
    const cancelBtn = row.querySelector('.cancel-btn');
    const deleteBtn = row.querySelector('.delete-btn');
    const stockInput = row.querySelector('.stock-input');
    const priceInput = row.querySelector('.price-input');
    const imagePathInput = row.querySelector('.image-path-input');
    const photo = row.querySelector('.menu-photo');
    const id = row.dataset.id;
    let original = {
      stock: Number(stockInput?.value ?? 0),
      price: Number(priceInput?.value ?? 0),
      image: imagePathInput?.value || '',
    };

    const setPhoto = (url) => {
      if (!photo) return;
      if (url) {
        photo.style.backgroundImage = `url('${url}')`;
        photo.classList.remove('no-image');
      } else {
        photo.style.backgroundImage = '';
        photo.classList.add('no-image');
      }
    };

    setPhoto(row.dataset.image || imagePathInput?.value || null);

    updateRowAppearance(row, Number(stockInput.value));
    if (priceInput) {
      priceInput.value = Number(priceInput.value || row.dataset.price || 0).toFixed(2);
    }

    imagePathInput?.addEventListener('input', () => {
      const raw = imagePathInput.value.trim();
      if (raw) {
        setPhoto(raw);
      } else {
        setPhoto(row.dataset.image || null);
      }
    });

    stockInput.addEventListener('input', () => {
      const value = parseInt(stockInput.value, 10);
      if (!Number.isNaN(value)) {
        updateRowAppearance(row, value);
      }
    });

    const toggleEditing = (editing) => {
      [stockInput, priceInput, imagePathInput].forEach(input => {
        if (input) input.disabled = !editing;
      });
      if (editing) {
        row.classList.add('editing');
        editBtn.textContent = 'Save';
        cancelBtn.hidden = false;
        original = {
          stock: Number(stockInput?.value ?? 0),
          price: Number(priceInput?.value ?? 0),
          image: imagePathInput?.value || '',
        };
      } else {
        row.classList.remove('editing');
        editBtn.textContent = 'Edit';
        cancelBtn.hidden = true;
      }
    };

    cancelBtn?.addEventListener('click', () => {
      stockInput.value = original.stock;
      priceInput.value = Number(original.price).toFixed(2);
      if (imagePathInput) imagePathInput.value = original.image;
      updateRowAppearance(row, Number(original.stock));
      setPhoto(row.dataset.image || original.image || null);
      toggleEditing(false);
    });

    const flashSaved = () => {
      if (!editBtn) return;
      editBtn.classList.add('btn-flash');
      editBtn.textContent = 'Saved';
      setTimeout(() => {
        editBtn.classList.remove('btn-flash');
        if (!row.classList.contains('editing')) {
          editBtn.textContent = 'Edit';
        }
      }, 1600);
    };

    editBtn?.addEventListener('click', async () => {
      const editing = row.classList.contains('editing');
      if (!editing) {
        toggleEditing(true);
        return;
      }

      const stock = parseInt(stockInput.value, 10);
      if (Number.isNaN(stock) || stock < 0) {
        alert('Enter a valid stock amount.');
        stockInput.focus();
        return;
      }

      const price = parseFloat(priceInput?.value ?? '');
      if (priceInput && (Number.isNaN(price) || price < 0)) {
        alert('Enter a valid price.');
        priceInput.focus();
        return;
      }

      const defaultLabel = 'Save';
      editBtn.disabled = true;
      editBtn.textContent = 'Saving…';
      cancelBtn.disabled = true;
      deleteBtn.disabled = true;

      let saved = false;
      try {
        const payload = {
          stock,
          price: priceInput ? price : Number(row.dataset.price || 0),
          image_path: imagePathInput?.value?.trim?.() || ''
        };

        const response = await fetch(`/inventory/update/${id}`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: JSON.stringify(payload)
        });

        if (!response.ok) {
          let message = 'Save failed';
          try {
            const errorData = await response.json();
            message = errorData.message || Object.values(errorData.errors || {})[0]?.[0] || message;
          } catch (_) {}
          throw new Error(message);
        }

        const json = await response.json();
        if (json.success && json.menu) {
          const updatedStock = Number(json.menu.stock);
          stockInput.value = updatedStock;
          updateRowAppearance(row, updatedStock);
          if (priceInput && Object.prototype.hasOwnProperty.call(json.menu, 'price')) {
            priceInput.value = Number(json.menu.price).toFixed(2);
          }
          if (Object.prototype.hasOwnProperty.call(json.menu, 'price')) {
            row.dataset.price = json.menu.price;
          }

          if (Object.prototype.hasOwnProperty.call(json.menu, 'image_url')) {
            setPhoto(json.menu.image_url || (imagePathInput?.value?.trim?.() || null));
            row.dataset.image = json.menu.image_url || (imagePathInput?.value?.trim?.() || '');
          }
          toggleEditing(false);
          saved = true;
        } else {
          alert(json.message || 'Save failed.');
        }
      } catch (error) {
        console.error(error);
        setPhoto(row.dataset.image || null);
        alert(error.message || 'Save failed.');
      } finally {
        editBtn.disabled = false;
        editBtn.textContent = row.classList.contains('editing') ? defaultLabel : 'Edit';
        if (cancelBtn) cancelBtn.disabled = false;
        if (deleteBtn) deleteBtn.disabled = false;
      }

      if (saved) {
        flashSaved();
      }
    });

    deleteBtn?.addEventListener('click', async () => {
      if (!confirm(`Remove ${row.querySelector('.inventory-name')?.textContent || 'this item'}?`)) {
        return;
      }
      deleteBtn.disabled = true;
      deleteBtn.textContent = 'Deleting…';
      try {
        const response = await fetch(`/inventory/${id}`, {
          method: 'DELETE',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
        });
        if (!response.ok) {
          const json = await response.json().catch(() => ({}));
          throw new Error(json.message || 'Delete failed');
        }
        row.remove();
      } catch (err) {
        console.error(err);
        alert(err.message || 'Delete failed.');
        deleteBtn.disabled = false;
        deleteBtn.textContent = 'Delete';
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
.photo-cell {
  display: flex;
  align-items: center;
  gap: 12px;
  justify-content: center;
  flex-direction: column;
}
.image-path-input {
  width: 160px;
  padding: 6px 8px;
  border-radius: 6px;
  border: 1px solid rgba(255,122,24,0.25);
  background: rgba(255,255,255,0.02);
  color: var(--text);
  font-size: 12px;
  text-align: center;
}
.image-path-input:focus {
  outline: none;
  border-color: var(--accent);
  box-shadow: 0 0 0 2px rgba(255,122,24,0.18);
}
.image-hint {
  font-size: 11px;
  color: var(--muted);
  text-align: center;
}
.price-cell {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}
.price-cell .peso {
  color: var(--muted);
  font-weight: 600;
}
.price-input {
  width: 90px;
  padding: 6px;
  border-radius: 6px;
  border: 1px solid rgba(255,122,24,0.2);
  background: transparent;
  color: var(--text);
  text-align: right;
}
.price-input:focus {
  outline: none;
  border-color: var(--accent);
  box-shadow: 0 0 0 2px rgba(255,122,24,0.15);
}
.menu-photo {
  width: 72px;
  height: 72px;
  border-radius: 16px;
  background: rgba(255,255,255,0.04);
  background-size: cover;
  background-position: center;
  border: 1px solid rgba(255,122,24,0.18);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  position: relative;
  box-shadow: 0 12px 24px rgba(0,0,0,0.25);
}
.menu-photo span {
  display: none;
  font-size: 28px;
  font-weight: 800;
  color: rgba(233,236,239,0.7);
}
.menu-photo.no-image {
  background: linear-gradient(140deg, rgba(255,122,24,0.25), rgba(20,24,41,0.85));
}
.menu-photo.no-image span {
  display: block;
}
.stock-cell {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.stock-pill {
  display: none;
  font-size: 12px;
  padding: 4px 8px;
  border-radius: 999px;
  background: rgba(250,173,20,0.15);
  color: #ffb74d;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 600;
}
.stock-pill.show {
  display: inline-flex;
  align-items: center;
}
.stock-pill.danger {
  background: rgba(255,77,79,0.2);
  color: #ff9b9d;
}
.inventory-row.low-stock {
  background: rgba(250,173,20,0.08);
}
.inventory-row.out-stock {
  background: rgba(255,77,79,0.08);
}
.inventory-row.low-stock .stock-input {
  border-color: rgba(250,173,20,0.4);
}
.inventory-row.out-stock .stock-input {
  border-color: rgba(255,77,79,0.4);
}
.row-actions {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  flex-wrap: nowrap;
  white-space: nowrap;
}
.row-actions .btn {
  flex: 0 0 auto;
}
.row-actions .btn-flash {
  background: rgba(82,196,26,0.18);
  border-color: rgba(82,196,26,0.4);
  color: #c9ffbf;
}
.btn.danger {
  background: rgba(255,77,79,0.15);
  border: 1px solid rgba(255,77,79,0.25);
  color: #ff9b9d;
}
.btn.danger:hover {
  background: rgba(255,77,79,0.25);
  border-color: rgba(255,77,79,0.45);
  color: #ffbfc1;
}

.inventory-forms {
  width: 90%;
  max-width: 900px;
  margin: 40px auto 80px;
  background: var(--card);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 24px;
  display: grid;
  gap: 18px;
}
.inventory-create,
.inventory-upload {
  display: flex;
  align-items: flex-end;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
}
.create-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  text-align: left;
}
.create-field label {
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--muted);
}
.create-field input {
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid rgba(255,122,24,0.2);
  background: rgba(255,255,255,0.02);
  color: var(--text);
}
.create-field input:focus {
  outline: none;
  border-color: var(--accent);
  box-shadow: 0 0 0 2px rgba(255,122,24,0.15);
}
.upload-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 13px;
  color: var(--muted);
  text-align: left;
}
.upload-field input[type="file"] {
  max-width: 220px;
  color: var(--text);
}
.upload-hint {
  margin: 0;
  font-size: 12px;
  color: var(--muted);
  width: 100%;
  text-align: center;
}
.inventory-forms {
  width: 90%;
  max-width: 900px;
  margin: 40px auto 80px;
  background: var(--card);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 24px;
  display: grid;
  gap: 18px;
}
.inventory-create,
.inventory-upload {
  display: flex;
  align-items: flex-end;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
}
.inventory-alert {
  margin-bottom: 18px;
  padding: 14px 16px;
  border-radius: 12px;
  border: 1px solid rgba(82,196,26,0.3);
  background: rgba(82,196,26,0.12);
  color: #c0f5bd;
  text-align: left;
}
.inventory-alert.error {
  border-color: rgba(255,77,79,0.4);
  background: rgba(255,77,79,0.18);
  color: #ffd6d6;
}
.inventory-alert ul {
  margin: 8px 0 0;
  padding-left: 18px;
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
  .photo-cell {
    flex-direction: row;
    align-items: flex-start;
  }
  .image-hint {
    text-align: left;
  }
  .inventory-forms {
    width: 95%;
    padding: 20px;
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
  .menu-photo {
    width: 60px;
    height: 60px;
  }
  .inventory-forms {
    width: 100%;
    padding: 18px;
  }
}
</style>
@endsection
