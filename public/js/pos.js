// pos.js — Final version with logo + styled receipt
const formatCurrency = value =>
  `₱${Number(value || 0).toLocaleString('en-PH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })}`;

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
  const reprintBtn = document.getElementById('reprint-last');

  // 🆕 Field references for discount, payment, cash & change
  const discountTypeEl = document.getElementById('discount-type');
  const paymentTypeEl = document.getElementById('payment-type');
  const cashTenderedEl = document.getElementById('cash-tendered');
  const changeEl = document.getElementById('cart-change');

  let MENU = [];
  let cart = [];
  let lastComputedTotal = 0;
  let lastTransaction = null;

  const toNumber = value => Number(value ?? 0);

  function renderReceipt(transaction) {
    if (!transaction || !receiptEl) return;
    lastTransaction = transaction;

    const items = Array.isArray(transaction.items) ? transaction.items : [];
    const createdAt = transaction.created_at ? new Date(transaction.created_at) : new Date();
    const paymentType = (transaction.payment_type || 'CASH').toUpperCase();
    const subtotal = toNumber(transaction.subtotal);
    const vat = toNumber(transaction.vat);
    const discount = toNumber(transaction.discount);
    const total = toNumber(transaction.total);
    const cashTendered = toNumber(transaction.cash_tendered);
    const changeDue = toNumber(transaction.change_due);

    const itemsMarkup = items.length
      ? items.map(item => `
            <div style="display:flex;justify-content:space-between">
              <div>${item.name} x${item.quantity}</div>
              <div>${formatCurrency(toNumber(item.subtotal))}</div>
            </div>`).join('')
      : '<div style="text-align:center;color:var(--muted);padding:8px 0;">No items</div>';

    const metaLine = [
      transaction.code ? `Transaction: ${transaction.code}` : null,
      transaction.cashier ? `Cashier: ${transaction.cashier}` : null,
      createdAt ? createdAt.toLocaleString() : null,
    ].filter(Boolean).join(' • ');

    receiptEl.innerHTML = `
      <div class="receipt-header">
        <div class="receipt-logo">
          <img src="/images/logo.png" alt="Prakas Grill Logo">
        </div>
        <h2>Prakas Grill</h2>
        <p>Mandaluyong City</p>
        <p>${metaLine || createdAt.toLocaleString()}</p>
        <hr>
      </div>
      <div class="receipt-body">
        ${itemsMarkup}
        <hr>
        <div style="display:flex;justify-content:space-between"><div>Subtotal</div><div>${formatCurrency(subtotal)}</div></div>
        <div style="display:flex;justify-content:space-between"><div>VAT (12%)</div><div>${formatCurrency(vat)}</div></div>
        <div style="display:flex;justify-content:space-between"><div>Discount</div><div>${formatCurrency(discount)}</div></div>
        <div style="display:flex;justify-content:space-between;font-weight:700"><div>Total</div><div>${formatCurrency(total)}</div></div>
        <div style="display:flex;justify-content:space-between"><div>Tendered</div><div>${paymentType === 'CASH' ? formatCurrency(cashTendered) : '—'}</div></div>
        <div style="display:flex;justify-content:space-between"><div>Change</div><div>${paymentType === 'CASH' ? formatCurrency(changeDue) : '—'}</div></div>
        <p style="margin-top:10px;text-align:center;">Payment Type: <strong>${paymentType}</strong></p>
      </div>
      <div class="receipt-footer">
        <hr>
        <p>Thank you for dining with us!</p>
      </div>
    `;

    receiptModal.classList.remove('hidden');
    setTimeout(() => printReceiptBtn?.focus(), 0);
  }

  function updateCheckoutState(totalAmount = lastComputedTotal) {
    if (!checkoutBtn) return;
    const paymentType = paymentTypeEl?.value || 'cash';
    const cashValue = parseFloat(cashTenderedEl?.value || 0);
    const cashTendered = isNaN(cashValue) ? 0 : cashValue;
    const requiresCash = paymentType === 'cash';
    const hasEnoughCash = !requiresCash || cashTendered >= totalAmount;
    const shouldDisable = cart.length === 0 || !hasEnoughCash;
    if (shouldDisable) {
      checkoutBtn.setAttribute('disabled', 'disabled');
    } else {
      checkoutBtn.removeAttribute('disabled');
    }
  }

  // Load menu from backend
  async function fetchMenu() {
    menuGrid.innerHTML = '<div class="loading">Loading menu...</div>';
    try {
      const res = await fetch('/menu/fetch');
      const data = await res.json();
      if (Array.isArray(data)) {
        const uniqueByName = new Map();
        data.forEach(item => {
          if (!item || typeof item.name !== 'string') return;
          const key = item.name.trim().toLowerCase();
          if (!uniqueByName.has(key)) {
            uniqueByName.set(key, item);
          }
        });
        MENU = Array.from(uniqueByName.values());
      } else {
        MENU = [];
      }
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
        <div class="menu-card-image"><span></span></div>
        <div class="menu-card-body">
          <div class="menu-card-text">
            <div class="title">${item.name}</div>
            ${item.stock === 0 ? '<div class="badge">Out of stock</div>' : ''}
          </div>
          <div class="price">${formatCurrency(item.price)}</div>
          <div class="stock muted">Stock: ${item.stock}</div>
        </div>
      `;

      const imageEl = card.querySelector('.menu-card-image');
      const imageInitial = imageEl?.querySelector('span');
      if (item.image_url) {
        imageEl.style.backgroundImage = `url('${item.image_url}')`;
        imageEl.classList.remove('fallback');
        imageEl.classList.add('has-image');
        if (imageInitial) imageInitial.textContent = '';
      } else if (imageInitial) {
        imageInitial.textContent = (item.name || '?').charAt(0).toUpperCase();
        imageEl.classList.add('fallback');
        imageEl.classList.remove('has-image');
      }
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
        <div class="cart-item-info">
          <div class="item-name"></div>
          <div class="muted small">${formatCurrency(item.price)} each</div>
        </div>
        <div class="qty-controls">
          <button class="qty-dec" type="button">−</button>
          <span>${item.qty}</span>
          <button class="qty-inc" type="button">＋</button>
        </div>
      `;
      const nameEl = row.querySelector('.item-name');
      const decBtn = row.querySelector('.qty-dec');
      const incBtn = row.querySelector('.qty-inc');
      if (nameEl) {
        nameEl.textContent = item.name;
        nameEl.setAttribute('title', item.name);
      }
      decBtn?.setAttribute('aria-label', `Remove one ${item.name}`);
      incBtn?.setAttribute('aria-label', `Add one ${item.name}`);

      decBtn?.addEventListener('click', () => {
        item.qty--;
        if (item.qty <= 0) cart = cart.filter(i => i.id !== item.id);
        renderCart();
      });
      incBtn?.addEventListener('click', () => {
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
    lastComputedTotal = total;

    document.getElementById('cart-subtotal').textContent = formatCurrency(subtotal);
    document.getElementById('cart-vat').textContent = formatCurrency(vat);
    document.getElementById('cart-discount').textContent = formatCurrency(discount);
    cartTotalEl.textContent = formatCurrency(total);
    const totalItems = cart.reduce((a, b) => a + b.qty, 0);
    cartCountEl.textContent = `${totalItems} ${totalItems === 1 ? 'item' : 'items'}`;

    updateChange(total);
    updateCheckoutState(total);
  }

  // Update change display
  function updateChange(total) {
    if (!changeEl) return;
    const paymentType = paymentTypeEl?.value || 'cash';
    const cashValue = parseFloat(cashTenderedEl?.value || 0);
    const cash = isNaN(cashValue) ? 0 : cashValue;
    const change = paymentType === 'cash' ? cash - total : 0;
    changeEl.textContent = formatCurrency(change >= 0 ? change : 0);
  }

  // Live update change when typing cash
  cashTenderedEl?.addEventListener('input', () => {
    const subtotal = cart.reduce((acc, item) => acc + item.price * item.qty, 0);
    const discountType = discountTypeEl?.value || 'none';
    const vat = subtotal * 0.12;
    const discount = (discountType === 'senior' || discountType === 'pwd') ? subtotal * 0.20 : 0;
    const total = subtotal + vat - discount;
    lastComputedTotal = total;
    updateChange(total);
    updateCheckoutState(total);
  });
  discountTypeEl?.addEventListener('change', renderCart);
  paymentTypeEl?.addEventListener('change', () => {
    updateChange(lastComputedTotal);
    updateCheckoutState(lastComputedTotal);
  });

  // Clear cart
  clearCartBtn?.addEventListener('click', () => {
    cart = [];
    if (cashTenderedEl) cashTenderedEl.value = '';
    renderCart();
  });

  // Checkout
  checkoutBtn?.addEventListener('click', async () => {
    if (cart.length === 0) { alert('Cart is empty'); return; }

    const subtotal = cart.reduce((acc, item) => acc + item.price * item.qty, 0);
    const discountType = discountTypeEl?.value || 'none';
    const vat = subtotal * 0.12;
    const discount = (discountType === 'senior' || discountType === 'pwd') ? subtotal * 0.20 : 0;
    const total = subtotal + vat - discount;
    const paymentType = paymentTypeEl?.value || 'cash';
    const rawCash = cashTenderedEl?.value ?? '';
    const parsedCash = parseFloat(rawCash);
    const cashTendered = isNaN(parsedCash) ? 0 : parsedCash;
    const changeDue = paymentType === 'cash' ? cashTendered - total : 0;

    if (paymentType === 'cash' && (isNaN(parsedCash) || cashTendered < total)) {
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
        if (data.transaction) {
          renderReceipt(data.transaction);
        }
        cart = [];
        if (cashTenderedEl) cashTenderedEl.value = '';
        if (discountTypeEl) discountTypeEl.value = 'none';
        if (paymentTypeEl) paymentTypeEl.value = 'cash';
        renderCart();
        await fetchMenu();
      } else {
        alert('Checkout failed: ' + (data.message || 'Unknown error'));
      }
    } catch (e) {
      alert('Checkout error: ' + e.message);
    }
  });

  closeReceiptBtn?.addEventListener('click', () => {
    receiptModal.classList.add('hidden');
    checkoutBtn?.focus();
  });
  printReceiptBtn?.addEventListener('click', () => window.print());
  reprintBtn?.addEventListener('click', async () => {
    if (lastTransaction) {
      renderReceipt(lastTransaction);
      return;
    }
    try {
      const res = await fetch('/receipt/last', { headers: { 'Accept': 'application/json' } });
      if (!res.ok) {
        if (res.status === 404) {
          alert('No previous receipts available yet.');
          return;
        }
        throw new Error(`Failed with status ${res.status}`);
      }
      const data = await res.json();
      if (data.success && data.transaction) {
        renderReceipt(data.transaction);
      } else {
        alert(data.message || 'Unable to load last receipt.');
      }
    } catch (err) {
      alert('Failed to load last receipt.');
    }
  });

  menuSearch?.addEventListener('input', renderMenu);
  updateCheckoutState(0);
  setTimeout(() => menuSearch?.focus(), 100);
  fetchMenu();
});
