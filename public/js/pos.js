// simple pos.js — loads menu, handles cart, checkout
document.addEventListener('DOMContentLoaded', function () {
  const menuGrid = document.getElementById('menu-grid');
  const menuSearch = document.getElementById('menu-search');
  const cartItemsEl = document.getElementById('cart-items');
  const cartTotalEl = document.getElementById('cart-total');
  const cartCountEl = document.getElementById('cart-count');
  const checkoutBtn = document.getElementById('checkout');
  const clearCartBtn = document.getElementById('clear-cart');
  const receiptModal = document.getElementById('receipt-modal');
  const receiptEl = document.getElementById('receipt');
  const closeReceiptBtn = document.getElementById('close-receipt');
  const printReceiptBtn = document.getElementById('print-receipt');

  let MENU = [];
  let cart = [];

  async function fetchMenu() {
    menuGrid.innerHTML = '<div class="loading">Loading menu...</div>';
    try {
      const res = await fetch('/menu/fetch');
      MENU = await res.json();
      renderMenu();
    } catch (e) {
      menuGrid.innerHTML = '<div style="color:red">Failed to load menu</div>';
    }
  }

  function renderMenu() {
    const q = (menuSearch?.value || '').trim().toLowerCase();
    menuGrid.innerHTML = '';
    let matched = 0;
    MENU.forEach(item => {
      if (q && !item.name.toLowerCase().includes(q)) return;
      matched++;
      const card = document.createElement('div');
      card.className = 'menu-card' + (item.stock <= 0 ? ' out-of-stock' : (item.stock <= 5 ? ' low-stock-card' : ''));
      card.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:flex-start">
          <div class="title">${item.name}</div>
          ${item.stock === 0 ? '<div class="badge">Out of stock</div>' : ''}
        </div>
        <div class="price">₱${Number(item.price).toLocaleString('en-PH')}</div>
        <div class="stock muted">Stock: ${item.stock}</div>
      `;
      if (item.stock > 0) {
        card.addEventListener('click', () => addToCart(item.id, item.name, Number(item.price)));
      }
      menuGrid.appendChild(card);
    });
    if (q && matched === 0) {
      const msg = document.createElement('div');
      msg.className = 'no-results muted';
      msg.textContent = 'No menu items match your search.';
      menuGrid.appendChild(msg);
    }
  }

  function addToCart(id, name, price) {
    const existing = cart.find(c => c.id === id);
    const menuItem = MENU.find(m => m.id === id);
    const stock = menuItem ? menuItem.stock : 0;
    if (existing) {
      if (existing.qty + 1 > stock) { alert(`Only ${stock} left of ${name}`); return; }
      existing.qty++;
    } else {
      if (stock <= 0) { alert(`${name} is out of stock`); return; }
      cart.push({ id, name, price, qty: 1 });
    }
    renderCart();
  }

  function renderCart() {
    cartItemsEl.innerHTML = '';
    let total = 0;
    cart.forEach(item => {
      total += item.price * item.qty;
      const row = document.createElement('div');
      row.className = 'cart-item';
      row.innerHTML = `
        <div style="flex:1">
          <div style="font-weight:700">${item.name}</div>
          <div class="muted small">₱${item.price} each</div>
        </div>
        <div style="display:flex;align-items:center;gap:8px">
          <div class="qty-controls">
            <button class="qty-dec">−</button>
            <span style="padding:0 8px">${item.qty}</span>
            <button class="qty-inc">＋</button>
          </div>
          <div style="min-width:70px;text-align:right;font-weight:700">₱${(item.price*item.qty).toLocaleString('en-PH')}</div>
        </div>
      `;
      row.querySelector('.qty-dec').addEventListener('click', () => {
        item.qty--; if (item.qty <= 0) cart = cart.filter(i => i.id !== item.id); renderCart();
      });
      row.querySelector('.qty-inc').addEventListener('click', () => {
        const menuItem = MENU.find(m => m.id === item.id);
        if (menuItem && item.qty + 1 > menuItem.stock) { alert('Insufficient stock'); return; }
        item.qty++; renderCart();
      });
      cartItemsEl.appendChild(row);
    });

    cartTotalEl.textContent = `₱${total.toLocaleString('en-PH')}`;
    cartCountEl.textContent = `${cart.reduce((a,b)=>a+b.qty,0)} items`;
  }

  clearCartBtn?.addEventListener('click', () => { cart = []; renderCart(); });

  checkoutBtn?.addEventListener('click', async () => {
    if (cart.length === 0) { 
        alert('Cart is empty'); 
        return; 
    }
    
    try {
        console.log('Sending cart:', cart); // 🔍 debug
        
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const res = await fetch('/checkout', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({ cart })
        });
        
        const data = await res.json();
        console.log('Response:', data); // 🔍 debug
        
        if (data.success === true) {
            // show receipt
            receiptEl.innerHTML = `<div style="padding:10px">
                <div style="text-align:center;font-weight:800">PRAKAS GRILL</div>
                <div style="text-align:center">${new Date().toLocaleString()}</div>
                <hr>
                ${cart.map(i=>`<div style="display:flex;justify-content:space-between"><div>${i.name} x${i.qty}</div><div>₱${(i.price*i.qty).toLocaleString('en-PH')}</div></div>`).join('')}
                <hr>
                <div style="display:flex;justify-content:space-between;font-weight:700">
                    <div>Total</div>
                    <div>₱${cart.reduce((sum,i)=>sum+(i.price*i.qty),0).toLocaleString('en-PH')}</div>
                </div>
            </div>`;
            receiptModal.classList.remove('hidden');
            cart = [];
            renderCart();
            await fetchMenu(); // reload menu to reflect updated stock
            alert('Checkout successful!'); // ✅ success feedback
        } else {
            alert('Checkout failed: ' + (data.message || 'Unknown error'));
        }
    } catch (e) {
        console.error('Checkout error:', e); // 🔍 debug
        alert('Checkout error: ' + e.message);
    }
});

  closeReceiptBtn?.addEventListener('click', () => receiptModal.classList.add('hidden'));
  printReceiptBtn?.addEventListener('click', () => window.print());

  menuSearch?.addEventListener('input', renderMenu);

  // inventory page: save inventory button
  const saveInventoryBtn = document.getElementById('save-inventory');
  if (saveInventoryBtn) {
    saveInventoryBtn.addEventListener('click', async () => {
      const rows = document.querySelectorAll('#inventory-table tbody tr');
      const items = [];
      rows.forEach(r => {
        const id = r.getAttribute('data-id');
        const stock = r.querySelector('.stock-input').value;
        items.push({ id: parseInt(id), stock: parseInt(stock) });
      });
      try {
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const res = await fetch('/inventory/update', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
          body: JSON.stringify({ items })
        });
        const json = await res.json();
        alert(json.message || 'Saved');
        // if on pos, refresh menu stocks by fetching menu again
        if (document.getElementById('menu-grid')) await fetchMenu();
      } catch (e) {
        alert('Failed to save inventory');
      }
    });
  }

  // report page: clear sales
  const clearSalesBtn = document.getElementById('clear-sales');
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
      } catch (e) { alert('Failed to clear sales'); }
    });
  }

  // initial load
  if (menuGrid) fetchMenu();
});
