// pos.js — Final version with logo + styled receipt
const formatCurrency = value =>
  `₱${Number(value || 0).toLocaleString('en-PH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })}`;

const escapeHtml = value =>
  String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');

const sanitizeUrl = value => {
  if (typeof value !== 'string') return null;
  const trimmed = value.trim();
  if (!trimmed || trimmed.toLowerCase().startsWith('javascript:')) return null;
  return trimmed;
};

const resolveImageUrl = value => {
  const sanitized = sanitizeUrl(value);
  if (!sanitized) return null;
  try {
    const url = new URL(sanitized, window.location.origin);
    if (url.protocol === 'http:' || url.protocol === 'https:') return url.href;
    if (url.origin === window.location.origin) return url.href;
  } catch (err) {
    if (sanitized.startsWith('/') && !/[\s"'()]/.test(sanitized)) return sanitized;
  }
  return null;
};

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
  const paymentAmountLabel = document.getElementById('payment-amount-label');
  const cashTenderedGroup = document.getElementById('cash-tendered-group');

  let MENU = [];
  let cart = [];
  let lastComputedTotal = 0;
  let lastTransaction = null;

  const normalizeTransaction = (raw, fallback = {}) => {
    if (!raw && !fallback) return null;
    const base = raw || {};
    const totals = base.totals || {};
    const paymentType = (base.payment_type || fallback.payment_type || 'cash').toUpperCase();
    const fallbackItems = Array.isArray(fallback.items) ? fallback.items : [];
    const menuById = new Map(MENU.map(item => [item.id, item]));
    const fallbackByMenuId = new Map(fallbackItems.map(item => [item.id, item]));

    const sourceItems = Array.isArray(base.items) && base.items.length > 0 ? base.items : fallbackItems;
    const items = sourceItems.map(item => {
      const menuId = item.menu_id ?? item.menuId ?? item.id;
      const fallbackItem = fallbackByMenuId.get(menuId);
      const menuItem = menuById.get(menuId);
      const quantity = toNumber(item.quantity ?? item.qty ?? fallbackItem?.qty);
      const price = toNumber(item.price ?? fallbackItem?.price ?? menuItem?.price);
      const subtotal = toNumber(item.subtotal ?? (quantity * price));

      return {
        menu_id: menuId,
        name: item.name || fallbackItem?.name || menuItem?.name || 'Item',
        quantity,
        price,
        subtotal,
      };
    });

    return {
      ...base,
      subtotal: toNumber(base.subtotal ?? totals.subtotal ?? fallback.subtotal),
      vat: toNumber(base.vat ?? totals.vat ?? fallback.vat),
      discount: toNumber(base.discount ?? totals.discount ?? fallback.discount),
      total: toNumber(base.total ?? base.total_amount ?? totals.total ?? fallback.total ?? fallback.total_amount),
      total_amount: toNumber(base.total_amount ?? totals.total ?? fallback.total_amount ?? fallback.total),
      payment_type: paymentType,
      cash_tendered: toNumber(base.cash_tendered ?? totals.cash_tendered ?? fallback.cash_tendered),
      change_due: toNumber(base.change_due ?? totals.change_due ?? fallback.change_due),
      items,
    };
  };

  const toNumber = value => Number(value ?? 0);

  function renderReceipt(transaction) {
    if (!transaction || !receiptEl) return;
    lastTransaction = transaction;

    const items = Array.isArray(transaction.items) ? transaction.items : [];
    const createdAt = transaction.created_at ? new Date(transaction.created_at) : new Date();
    const paymentType = (transaction.payment_type || 'CASH').toUpperCase();
    const isCash = paymentType === 'CASH';
    const isGcash = paymentType === 'GCASH';
    const subtotal = toNumber(transaction.subtotal);
    const vat = toNumber(transaction.vat);
    const discount = toNumber(transaction.discount);
    const total = toNumber(transaction.total);
    const cashTendered = toNumber(transaction.cash_tendered);
    const changeDue = toNumber(transaction.change_due);
    const tenderedDisplay = (isCash || isGcash) ? formatCurrency(cashTendered) : '--';
    const changeDisplay = (isCash || isGcash) ? formatCurrency(changeDue) : '--';

    const itemsMarkup = items.length
      ? items.map(item => {
          const safeName = escapeHtml(item.name);
          const qty = escapeHtml(item.quantity);
          return `
            <div style="display:flex;justify-content:space-between">
              <div>${safeName} x${qty}</div>
              <div>${formatCurrency(toNumber(item.subtotal))}</div>
            </div>`;
        }).join('')
      : '<div style="text-align:center;color:var(--muted);padding:8px 0;">No items</div>';

    const metaSegments = [];
    if (transaction.code) metaSegments.push(`Transaction: ${escapeHtml(transaction.code)}`);
    if (transaction.cashier) metaSegments.push(`Cashier: ${escapeHtml(transaction.cashier)}`);
    if (createdAt) metaSegments.push(escapeHtml(createdAt.toLocaleString()));
    const metaLine = metaSegments.join(' • ');

    receiptEl.innerHTML = `
      <div class="receipt-header">
        <div class="receipt-logo">
          <img src="/images/logo.png" alt="Prakas Grill Logo">
        </div>
        <h2>Prakas Grill</h2>
        <p>Cebu City</p>
        <p>${metaLine || escapeHtml(createdAt.toLocaleString())}</p>
        <hr>
      </div>
      <div class="receipt-body">
        ${itemsMarkup}
        <hr>
        <div style="display:flex;justify-content:space-between"><div>Subtotal</div><div>${formatCurrency(subtotal)}</div></div>
        <div style="display:flex;justify-content:space-between"><div>VAT (12%)</div><div>${formatCurrency(vat)}</div></div>
        <div style="display:flex;justify-content:space-between"><div>Discount</div><div>${formatCurrency(discount)}</div></div>
        <div style="display:flex;justify-content:space-between;font-weight:700"><div>Total</div><div>${formatCurrency(total)}</div></div>
        <div style="display:flex;justify-content:space-between"><div>Tendered</div><div>${tenderedDisplay}</div></div>
        <div style="display:flex;justify-content:space-between"><div>Change</div><div>${changeDisplay}</div></div>
        <p style="margin-top:10px;text-align:center;">Payment Type: <strong>${escapeHtml(paymentType)}</strong></p>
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
    const requiresPayment = paymentType === 'cash';
    const hasEnoughFunds = !requiresPayment || cashTendered >= totalAmount;
    const shouldDisable = cart.length === 0 || !hasEnoughFunds;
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
            <div class="title"></div>
          </div>
          <div class="price"></div>
          <div class="stock muted"></div>
        </div>
      `;

      const titleEl = card.querySelector('.title');
      if (titleEl) titleEl.textContent = item.name;

      if (item.stock === 0) {
        const badgeEl = document.createElement('div');
        badgeEl.className = 'badge';
        badgeEl.textContent = 'Out of stock';
        card.querySelector('.menu-card-text')?.appendChild(badgeEl);
      }

      const priceEl = card.querySelector('.price');
      if (priceEl) priceEl.textContent = formatCurrency(item.price);

      const stockEl = card.querySelector('.stock');
      if (stockEl) stockEl.textContent = `Stock: ${item.stock}`;

      const imageEl = card.querySelector('.menu-card-image');
      if (imageEl) {
        const imageInitial = imageEl.querySelector('span');
        const safeImageUrl = resolveImageUrl(item.image_url);
        if (safeImageUrl) {
          imageEl.style.backgroundImage = `url("${safeImageUrl}")`;
          imageEl.classList.remove('fallback');
          imageEl.classList.add('has-image');
          if (imageInitial) imageInitial.textContent = '';
        } else if (imageInitial) {
          imageInitial.textContent = (item.name || '?').charAt(0).toUpperCase();
          imageEl.classList.add('fallback');
          imageEl.classList.remove('has-image');
        }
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
          <div class="muted small"></div>
        </div>
        <div class="qty-controls">
          <button class="qty-dec" type="button">−</button>
          <span class="qty-value"></span>
          <button class="qty-inc" type="button">＋</button>
        </div>
      `;
      const nameEl = row.querySelector('.item-name');
      const priceInfoEl = row.querySelector('.muted.small');
      const qtyEl = row.querySelector('.qty-value');
      const decBtn = row.querySelector('.qty-dec');
      const incBtn = row.querySelector('.qty-inc');
      if (nameEl) {
        nameEl.textContent = item.name;
        nameEl.setAttribute('title', item.name);
      }
      if (priceInfoEl) priceInfoEl.textContent = `${formatCurrency(item.price)} each`;
      if (qtyEl) qtyEl.textContent = String(item.qty);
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

  function updatePaymentFieldUi() {
    const paymentType = paymentTypeEl?.value || 'cash';
    if (cashTenderedGroup) {
      cashTenderedGroup.style.display = paymentType === 'cash' ? 'flex' : 'none';
    }
    if (paymentAmountLabel) {
      paymentAmountLabel.textContent = paymentType === 'cash' ? 'Cash Tendered:' : '';
    }
    if (cashTenderedEl) {
      if (paymentType === 'cash') {
        cashTenderedEl.value = '';
        cashTenderedEl.removeAttribute('disabled');
        cashTenderedEl.placeholder = 'Enter cash amount';
      } else {
        cashTenderedEl.value = '';
        cashTenderedEl.setAttribute('disabled', 'disabled');
        cashTenderedEl.placeholder = '';
      }
    }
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
    updatePaymentFieldUi();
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
    const normalizedCashTendered = paymentType === 'cash'
      ? (isNaN(parsedCash) ? 0 : parsedCash)
      : total;
    const changeDue = paymentType === 'cash' ? normalizedCashTendered - total : 0;

    if (paymentType === 'cash' && (isNaN(parsedCash) || normalizedCashTendered < total)) {
      alert('❌ Cash payment must cover the total.');
      return;
    }

    try {
      const cartSnapshot = cart.map(item => ({ ...item }));
      const itemsPayload = cartSnapshot.map(item => ({
        menu_id: item.id,
        quantity: item.qty,
        price: Number(item.price),
        subtotal: Number(item.price) * item.qty,
      }));
      const payload = {
        subtotal,
        vat,
        discount,
        total_amount: total,
        payment_type: paymentType,
        cash_tendered: normalizedCashTendered,
        change_due: paymentType === 'cash' ? changeDue : 0,
        items: itemsPayload,
      };
      if (discountType && discountType !== 'none') {
        payload.discount_type = discountType;
      }

      const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
      const res = await fetch('/checkout', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token
        },
        body: JSON.stringify(payload)
      });
      const contentType = res.headers.get('content-type') || '';
      let data = null;
      if (contentType.includes('application/json')) {
        data = await res.json();
      } else {
        const text = await res.text();
        throw new Error((text || '').trim() || `Unexpected response (status ${res.status})`);
      }

      if (!res.ok) {
        const message = data?.message || data?.error || `Checkout failed (status ${res.status})`;
        throw new Error(message);
      }

      const normalizedTransaction = normalizeTransaction(data.transaction, {
        subtotal,
        vat,
        discount,
        total,
        total_amount: total,
        payment_type: paymentType,
        cash_tendered: normalizedCashTendered,
        change_due: paymentType === 'cash' ? changeDue : 0,
        items: cartSnapshot,
      });

      if (normalizedTransaction) {
        renderReceipt(normalizedTransaction);
      }

      cart = [];
      if (cashTenderedEl) cashTenderedEl.value = '';
      if (discountTypeEl) discountTypeEl.value = 'none';
      if (paymentTypeEl) paymentTypeEl.value = 'cash';
      updatePaymentFieldUi();
      renderCart();
      await fetchMenu();
    } catch (e) {
      alert('Checkout error: ' + (e.message || 'Unexpected error'));
    }
  });

  closeReceiptBtn?.addEventListener('click', () => {
    receiptModal.classList.add('hidden');
    checkoutBtn?.focus();
  });
  const enableReceiptPrintMode = () => document.body.classList.add('receipt-print');
  const disableReceiptPrintMode = () => document.body.classList.remove('receipt-print');

  window.addEventListener('afterprint', disableReceiptPrintMode);

  printReceiptBtn?.addEventListener('click', () => {
    enableReceiptPrintMode();
    window.print();
  });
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
        renderReceipt(normalizeTransaction(data.transaction));
      } else {
        alert(data.message || 'Unable to load last receipt.');
      }
    } catch (err) {
      alert('Failed to load last receipt.');
    }
  });

  menuSearch?.addEventListener('input', renderMenu);
  updatePaymentFieldUi();
  updateCheckoutState(0);
  setTimeout(() => menuSearch?.focus(), 100);
  fetchMenu();
});
