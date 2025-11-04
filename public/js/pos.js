// pos.js — Final version with logo + styled receipt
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

  // 🆕 Field references for discount, payment, cash & change
  const discountTypeEl = document.getElementById('discount-type');
  const paymentTypeEl = document.getElementById('payment-type');
  const cashTenderedEl = document.getElementById('cash-tendered');
  const changeEl = document.getElementById('cart-change');

  let MENU = [];
  let cart = [];

  // Load menu from backend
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

  // Render menu items
  function renderMenu() {
    const q = (menuSearch?.value || '').trim().toLowerCase();
    menuGrid.innerHTML = '';
    let matched = 0;
    MENU.forEach(item => {
      if (q && !item.name.toLowerCase().includes(q)) return;
      matched++;
      const card = document.createElement('div');
      card.className = 'menu-card' + (item.stock <= 0 ? ' out-of-stock' : '');
      card.innerHTML = `
        <div style="display:flex;justify-content:space-between">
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
    if (q && matched === 0) menuGrid.innerHTML = '<div class="muted">No items found</div>';
  }

  // Add to cart
  function addToCart(id, name, price) {
    const existing = cart.find(c => c.id === id);
    const menuItem = MENU.find(m => m.id === id);
    const stock = menuItem ? menuItem.stock : 0;
    if (existing) {
      if (existing.qty + 1 > stock) { alert(`Only ${stock} left of ${name}`); return; }
      existing.qty++;
    } else {
      cart.push({ id, name, price, qty: 1 });
    }
    renderCart();
  }

  // Render cart and compute totals
  function renderCart() {
    cartItemsEl.innerHTML = '';
    let subtotal = 0;
    cart.forEach(item => {
      subtotal += item.price * item.qty;
      const row = document.createElement('div');
      row.className = 'cart-item';
      row.innerHTML = `
        <div style="flex:1">
          <div style="font-weight:700">${item.name}</div>
          <div class="muted small">₱${item.price} each</div>
        </div>
        <div class="qty-controls">
          <button class="qty-dec">−</button>
          <span>${item.qty}</span>
          <button class="qty-inc">＋</button>
        </div>
      `;
      row.querySelector('.qty-dec').addEventListener('click', () => {
        item.qty--;
        if (item.qty <= 0) cart = cart.filter(i => i.id !== item.id);
        renderCart();
      });
      row.querySelector('.qty-inc').addEventListener('click', () => {
        const menuItem = MENU.find(m => m.id === item.id);
        if (menuItem && item.qty + 1 > menuItem.stock) { alert('Insufficient stock'); return; }
        item.qty++;
        renderCart();
      });
      cartItemsEl.appendChild(row);
    });

    const discountType = discountTypeEl?.value || 'none';
    const vat = subtotal * 0.12;
    const discount = (discountType === 'senior' || discountType === 'pwd') ? subtotal * 0.20 : 0;
    const total = subtotal + vat - discount;

    document.getElementById('cart-subtotal').textContent = `₱${subtotal.toFixed(2)}`;
    document.getElementById('cart-vat').textContent = `₱${vat.toFixed(2)}`;
    document.getElementById('cart-discount').textContent = `₱${discount.toFixed(2)}`;
    cartTotalEl.textContent = `₱${total.toFixed(2)}`;
    cartCountEl.textContent = `${cart.reduce((a,b)=>a+b.qty,0)} items`;

    updateChange(total);
  }

  // Update change display
  function updateChange(total) {
    const cash = parseFloat(cashTenderedEl?.value || 0);
    const change = cash - total;
    if (changeEl) changeEl.textContent = `₱${change >= 0 ? change.toFixed(2) : '0.00'}`;
  }

  // Live update change when typing cash
  cashTenderedEl?.addEventListener('input', () => {
    const subtotal = parseFloat(document.getElementById('cart-subtotal').textContent.replace(/[₱,]/g, '')) || 0;
    const vat = subtotal * 0.12;
    const discountType = discountTypeEl?.value || 'none';
    const discount = (discountType === 'senior' || discountType === 'pwd') ? subtotal * 0.20 : 0;
    const total = subtotal + vat - discount;
    updateChange(total);
  });
  discountTypeEl?.addEventListener('change', renderCart);

  // Clear cart
  clearCartBtn?.addEventListener('click', () => { cart = []; renderCart(); });

  // Checkout
  checkoutBtn?.addEventListener('click', async () => {
    if (cart.length === 0) { alert('Cart is empty'); return; }

    const subtotal = parseFloat(document.getElementById('cart-subtotal').textContent.replace(/[₱,]/g, '')) || 0;
    const vat = subtotal * 0.12;
    const discountType = discountTypeEl?.value || 'none';
    const discount = (discountType === 'senior' || discountType === 'pwd') ? subtotal * 0.20 : 0;
    const total = subtotal + vat - discount;
    const paymentType = paymentTypeEl?.value || 'cash';
    const cashTendered = parseFloat(cashTenderedEl?.value || 0);
    const changeDue = cashTendered - total;

    if (isNaN(cashTendered) || cashTendered < total) {
      alert('❌ Insufficient cash!');
      return;
    }

    try {
      const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
      const res = await fetch('/checkout', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify({
          cart,
          discount_type: discountType,
          payment_type: paymentType,
          cash_tendered: cashTendered,
          change_due: changeDue
        })
      });
      const data = await res.json();

      if (data.success) {
        // ✅ Receipt Layout with Logo
        receiptEl.innerHTML = `
          <div class="receipt-header">
            <div class="receipt-logo">
              <img src="/images/logo.png" alt="Prakas Grill Logo">
            </div>
            <h2>Prakas Grill</h2>
            <p>Mandaluyong City</p>
            <p>Contact: Bossing</p>
            <p>${new Date().toLocaleString()}</p>
            <hr>
          </div>
          <div class="receipt-body">
            ${cart.map(i=>`
              <div style="display:flex;justify-content:space-between">
                <div>${i.name} x${i.qty}</div>
                <div>₱${(i.price*i.qty).toFixed(2)}</div>
              </div>`).join('')}
            <hr>
            <div style="display:flex;justify-content:space-between"><div>Subtotal</div><div>₱${subtotal.toFixed(2)}</div></div>
            <div style="display:flex;justify-content:space-between"><div>VAT (12%)</div><div>₱${vat.toFixed(2)}</div></div>
            <div style="display:flex;justify-content:space-between"><div>Discount</div><div>₱${discount.toFixed(2)}</div></div>
            <div style="display:flex;justify-content:space-between;font-weight:700"><div>Total</div><div>₱${total.toFixed(2)}</div></div>
            <div style="display:flex;justify-content:space-between"><div>Cash</div><div>₱${cashTendered.toFixed(2)}</div></div>
            <div style="display:flex;justify-content:space-between"><div>Change</div><div>₱${changeDue.toFixed(2)}</div></div>
            <p style="margin-top:10px;text-align:center;">Payment Type: <strong>${paymentType.toUpperCase()}</strong></p>
          </div>
          <div class="receipt-footer">
            <hr>
            <p>Thank you for dining with us!</p>
          </div>
        `;
        receiptModal.classList.remove('hidden');
        cart = [];
        cashTenderedEl.value = '';
        discountTypeEl.value = 'none';
        paymentTypeEl.value = 'cash';
        changeEl.textContent = '₱0.00';
        renderCart();
        await fetchMenu();
      } else {
        alert('Checkout failed: ' + (data.message || 'Unknown error'));
      }
    } catch (e) {
      alert('Checkout error: ' + e.message);
    }
  });

  closeReceiptBtn?.addEventListener('click', () => receiptModal.classList.add('hidden'));
  printReceiptBtn?.addEventListener('click', () => window.print());

  menuSearch?.addEventListener('input', renderMenu);
  fetchMenu();
});