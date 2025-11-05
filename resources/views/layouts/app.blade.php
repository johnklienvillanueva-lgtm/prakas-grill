<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Prakas Grill</title>

  {{-- Kung Vite/Tailwind ka na, ok ito; kung hindi, i-comment mo at gumamit ng asset css mo --}}
  {{-- @vite(['resources/css/app.css','resources/js/app.js']) --}}

  {{-- Old CSS/JS mo (siguraduhing existing ang files na ’to) --}}
  <link rel="stylesheet" href="{{ asset('css/pos.css') }}">
  <script defer src="{{ asset('js/pos.js') }}"></script>
</head>
<body>
  @yield('content')

  <div id="logout-confirm" class="logout-confirm hidden" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="logout-overlay"></div>
    <div class="logout-card">
      <div class="logout-header">
        <div class="logout-receipt-icon">PG</div>
        <div>
          <h3>Prakas Grill</h3>
          <p>Session Checkout</p>
        </div>
      </div>
      <div class="logout-body">
        <p class="logout-message">Do you want to logout?</p>
        <div class="logout-meta">
          <div><span>Cashier</span><strong>{{ auth()->user()->name ?? '—' }}</strong></div>
          <div><span>Time</span><strong id="logout-time"></strong></div>
        </div>
      </div>
      <div class="logout-actions">
        <button type="button" class="btn ghost" id="logout-cancel">Stay</button>
        <button type="button" class="btn primary" id="logout-confirm-btn">Logout</button>
      </div>
    </div>
  </div>

  <style>
    .logout-confirm.hidden { display: none; }
    .logout-confirm {
      position: fixed;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 999;
      font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
    }
    .logout-overlay {
      position: absolute;
      inset: 0;
      background: rgba(10,14,39,0.75);
      backdrop-filter: blur(6px);
    }
    .logout-card {
      position: relative;
      background: var(--card);
      border-radius: 18px;
      box-shadow: 0 24px 60px rgba(0,0,0,0.55);
      padding: 28px;
      width: min(360px, 90vw);
      border: 1px solid rgba(255,122,24,0.18);
      display: flex;
      flex-direction: column;
      gap: 18px;
    }
    .logout-header {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .logout-header h3 {
      margin: 0;
      font-size: 20px;
      font-weight: 800;
      color: var(--accent);
    }
    .logout-header p {
      margin: 4px 0 0;
      font-size: 12px;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--muted);
    }
    .logout-receipt-icon {
      width: 52px;
      height: 52px;
      border-radius: 14px;
      background: linear-gradient(135deg, var(--accent), var(--accent-light));
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 18px;
      color: #1a1a1a;
      box-shadow: 0 12px 24px rgba(255,122,24,0.35);
    }
    .logout-body {
      background: rgba(255,255,255,0.02);
      border-radius: 12px;
      padding: 16px;
      border: 1px dashed rgba(255,122,24,0.25);
    }
    .logout-message {
      margin: 0 0 12px;
      font-size: 15px;
      font-weight: 600;
      text-align: center;
      color: var(--text);
    }
    .logout-meta {
      display: flex;
      justify-content: space-between;
      font-size: 12px;
      color: var(--muted);
    }
    .logout-meta span {
      text-transform: uppercase;
      letter-spacing: 0.08em;
      display: block;
      margin-bottom: 4px;
    }
    .logout-meta strong {
      color: var(--text);
    }
    .logout-actions {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }
    .logout-actions .btn {
      min-width: 90px;
    }
  </style>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const modal = document.getElementById('logout-confirm');
      const messageEl = modal.querySelector('.logout-message');
      const timeEl = document.getElementById('logout-time');
      const cancelBtn = document.getElementById('logout-cancel');
      const confirmBtn = document.getElementById('logout-confirm-btn');
      let pendingForm = null;

      const showModal = (form) => {
        pendingForm = form;
        const msg = form.getAttribute('data-confirm') || 'Do you want to logout?';
        messageEl.textContent = msg;
        timeEl.textContent = new Date().toLocaleString();
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        confirmBtn.focus();
      };

      const hideModal = () => {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        pendingForm = null;
      };

      document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
          event.preventDefault();
          showModal(form);
        });
      });

      cancelBtn.addEventListener('click', function () {
        hideModal();
      });

      confirmBtn.addEventListener('click', function () {
        if (pendingForm) {
          pendingForm.removeAttribute('data-confirm');
          pendingForm.submit();
        }
        hideModal();
      });

      modal.addEventListener('click', function (event) {
        if (event.target === modal || event.target.classList.contains('logout-overlay')) {
          hideModal();
        }
      });

      document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
          hideModal();
        }
      });
    });
  </script>
  @stack('scripts')
</body>
</html>
