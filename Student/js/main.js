/**
 * University Event Management System
 * Student Frontend – Shared JS Utilities
 */

/* ── Toast Notifications ─────────────────────────────────────────── */
function showToast(message, type = 'info', duration = 3500) {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const icons = { success: '✅', info: 'ℹ️', warning: '⚠️', danger: '❌' };

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<span class="toast-icon">${icons[type] || 'ℹ️'}</span><span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.add('hide');
    setTimeout(() => toast.remove(), 350);
  }, duration);
}

/* ── Modal Helpers ───────────────────────────────────────────────── */
function openModal(id)  { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

// Close on overlay click
document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

/* ── Active Nav Link ─────────────────────────────────────────────── */
(function () {
  const current = window.location.pathname.split('/').pop();
  document.querySelectorAll('.nav-links a').forEach(a => {
    if (a.getAttribute('href') === current) a.classList.add('active');
  });
})();

/* ── Fake Auth Helpers (localStorage simulation) ─────────────────── */
const Auth = {
  getUser() {
    const u = localStorage.getItem('ems_user');
    return u ? JSON.parse(u) : null;
  },
  setUser(userData) {
    localStorage.setItem('ems_user', JSON.stringify(userData));
  },
  logout() {
    localStorage.removeItem('ems_user');
    window.location.href = 'index.html';
  },
  requireAuth() {
    const user = this.getUser();
    if (!user) { window.location.href = 'index.html'; }
    return user;
  },
  async handleResponse(res) {
    const data = await res.json();
    if (!data.success && res.status === 401) {
      alert(data.message || 'Session expired. Please log in again.');
      this.logout();
      throw new Error(data.message);
    }
    return data;
  }
};

/* ── Render User Avatar Initial ──────────────────────────────────── */
function renderNavUser() {
  const user = Auth.getUser();
  const avatarEl = document.getElementById('nav-avatar');
  const nameEl   = document.getElementById('nav-user-name');
  if (!avatarEl) return;
  if (user) {
    const initials = user.name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
    avatarEl.textContent = initials;
    if (nameEl) nameEl.textContent = user.name;
  }
}
document.addEventListener('DOMContentLoaded', renderNavUser);

/* Sample events removed — front-end now fetches events from the API */

/* ── Render Event Cards ───────────────────────────────────────────── */
function renderEventCard(event, options = {}) {
  const date = new Date(event.date);
  const dateStr = date.toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric' });
  const timeStr = date.toLocaleTimeString('en-US', { hour:'2-digit', minute:'2-digit' });
  const fillPct = Math.round((event.registered / event.capacity) * 100);
  const isFull  = event.registered >= event.capacity;

  return `
    <div class="event-card" onclick="window.location.href='event_detail.html?id=${event.id}'">
      <div class="event-card-banner">
        <div class="event-card-banner-inner" style="background:${event.gradient}">
          ${event.emoji}
        </div>
      </div>
      <div class="event-card-body">
        <div class="event-card-date">📅 ${dateStr} · ${timeStr}</div>
        <div class="event-card-title">${event.title}</div>
        <div class="event-card-desc">${event.description}</div>
        <div class="mb-2">
          <div class="d-flex justify-between text-xs text-secondary mb-1">
            <span>${event.registered} registered</span>
            <span>${fillPct}%</span>
          </div>
          <div class="progress-bar">
            <div class="progress-fill" style="width:${fillPct}%"></div>
          </div>
        </div>
        <div class="event-card-footer">
          <span class="badge badge-${isFull ? 'danger' : 'success'}">${isFull ? '🔴 Full' : '🟢 Open'}</span>
          <span class="badge badge-primary">${event.category}</span>
          ${options.showActions !== false ? `
            <button class="btn btn-primary btn-sm" onclick="event.stopPropagation(); handleRegister(${event.id})">
              ${isFull ? 'Waitlist' : 'Register'}
            </button>
          ` : ''}
        </div>
      </div>
    </div>`;
}

/* ── Registration Handler ─────────────────────────────────────────── */
function handleRegister(eventId) {
  const user = Auth.getUser();
  if (!user) {
    showToast('Please log in to register for events.', 'warning');
    setTimeout(() => window.location.href = 'index.html', 1200);
    return;
  }
  // Simulate registration
  const regs = JSON.parse(localStorage.getItem('ems_registrations') || '[]');
  if (regs.includes(eventId)) {
    showToast('You are already registered for this event!', 'warning');
    return;
  }
  regs.push(eventId);
  localStorage.setItem('ems_registrations', JSON.stringify(regs));
  showToast('🎉 Successfully registered! Check your dashboard.', 'success');
}

/* ── Get User Registrations ──────────────────────────────────────── */
function getUserRegistrations() {
  return JSON.parse(localStorage.getItem('ems_registrations') || '[]');
}

/* ── Format Date ─────────────────────────────────────────────────── */
function formatDate(iso) {
  return new Date(iso).toLocaleDateString('en-US', {
    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
  });
}
function formatTime(iso) {
  return new Date(iso).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
}

/* ── Debounce ────────────────────────────────────────────────────── */
function debounce(fn, delay = 300) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), delay); };
}

// ── Global Fetch Interceptor for immediate logout ──────────
(function() {
  const originalFetch = window.fetch;
  window.fetch = async (input, init = {}) => {
    // Normalize inputs and ensure headers object
    try {
      init = init || {};
      const headers = new Headers(init.headers || (typeof input !== 'string' && input.headers) || {});
      const user = typeof Auth !== 'undefined' ? Auth.getUser() : null;
      const token = user?.token;
      if (token && !headers.has('Authorization')) headers.set('Authorization', 'Bearer ' + token);
      init.headers = headers;
    } catch (e) {
      // ignore header setup errors
    }

    const response = await originalFetch(input, init);

    if (response.status === 401) {
      const isLoginPage = window.location.pathname.endsWith('index.html') || window.location.pathname.endsWith('login.html');
      const url = response.url || (typeof input === 'string' ? input : (input && input.url));
      const isApi = url && url.includes('/backend/api/');
      const isAuthEndpoint = url && url.includes('/backend/api/auth/');

      // Only perform auto-logout for API calls (not the login endpoint) and when not on login page
      if (!isLoginPage && isApi && !isAuthEndpoint) {
        const clone = response.clone();
        try {
          const data = await clone.json();
          if (!data.success) {
            alert(data.message || 'Session expired. Please log in again.');
            Auth.logout();
          }
        } catch (e) {
          // fallback: logout to clear session if response not JSON
          Auth.logout();
        }
      }
    }
    return response;
  };
})();

/* ── Forgot Password Form Handler ─────────────────────────────────── */
if (document.getElementById('forgotPasswordForm')) {
  document.getElementById('forgotPasswordForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const email = document.getElementById('email').value;

    try {
      const res = await fetch('/backend/api/auth/request_password_reset.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email })
      });
      const data = await res.json();
      if (data.success) {
        showToast(data.message, 'success');
        // Optionally, redirect to a confirmation page or login after a delay
        // setTimeout(() => window.location.href = 'login.html', 3000);
      } else {
        showToast(data.message || 'Error requesting password reset.', 'danger');
      }
    } catch (error) {
      console.error('Forgot password error:', error);
      showToast('An unexpected error occurred.', 'danger');
    }
  });
}

/* ── Reset Password Form Handler ──────────────────────────────────── */
if (document.getElementById('resetPasswordForm')) {
  document.getElementById('resetPasswordForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm-password').value;

    if (password !== confirmPassword) {
      showToast('Passwords do not match.', 'danger');
      return;
    }
    if (password.length < 8) {
      showToast('New password must be at least 8 characters.', 'danger');
      return;
    }

    const urlParams = new URLSearchParams(window.location.search);
    const token = urlParams.get('token');

    if (!token) {
      showToast('Password reset token is missing.', 'danger');
      return;
    }

    try {
      const res = await fetch('/backend/api/auth/reset_password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ token, new_password: password })
      });
      const data = await res.json();
      if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => window.location.href = 'login.html', 3000);
      } else {
        showToast(data.message || 'Error resetting password.', 'danger');
      }
    } catch (error) {
      console.error('Reset password error:', error);
      showToast('An unexpected error occurred.', 'danger');
    }
  });
}
