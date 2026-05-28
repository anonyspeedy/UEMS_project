// ============================================================
//  Faculty Advisor - Shared JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    // Toggle Sidebar (mobile)
    function toggleSidebar() {
        sidebar.classList.toggle('active');
        if (sidebar.classList.contains('active')) {
            sidebarOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        } else {
            sidebarOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    if (menuToggle)    menuToggle.addEventListener('click', toggleSidebar);
    if (closeSidebar)  closeSidebar.addEventListener('click', toggleSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', toggleSidebar);
});

// ── Dashboard: Approve / Reject table row ──────────────────
async function handleAction(button, status, eventId, confirmed = false) {
    const row = button.closest('tr');
    if (!row) return;
    const actionCell = button.parentElement;
    const statusCell = row.querySelector('.status-badge');

    // If rejecting and not yet confirmed, show inline reason form
    if ((status === 'rejected' || status === 'Reject' || status === 'reject') && !confirmed) {
        // save original actions to restore on cancel
        actionCell.dataset.orig = actionCell.innerHTML;
        actionCell.innerHTML = `
            <div style="display:flex;flex-direction:column;gap:6px;">
              <textarea placeholder="Reason for rejection (optional)" style="width:100%; min-height:64px; padding:8px; border:1px solid #cbd5e1; border-radius:6px; font-family:inherit; font-size:0.85rem;"></textarea>
              <div style="display:flex;gap:6px;">
                <button class="btn" style="flex:1;background:#fee2e2;border:1px solid #991b1b;color:#991b1b;" onclick="handleAction(this, 'rejected', ${eventId}, true)">Confirm Reject</button>
                <button class="btn" style="flex:1;background:#fff;border:1px solid #cbd5e1;" onclick="(function(el){ const cell = el.closest('td'); cell.innerHTML = cell.dataset.orig; })(this)">Cancel</button>
              </div>
            </div>`;
        return;
    }

    try {
        const userObj = JSON.parse(localStorage.getItem('ems_user') || '{}');
        const token = userObj.token || '';
        let reason = null;
        const ta = row.querySelector('textarea');
        if (ta) reason = String(ta.value || '').trim() || null;

        const res = await fetch('backend/api/events/approve.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({ event_id: eventId, action: status, reason })
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Error updating status');

        if (status === 'approved' || status === 'Approve' || status === 'approve') {
            statusCell.textContent = 'Approved';
            statusCell.style.background = '#d1fae5';
            statusCell.style.color = '#059669';
            actionCell.innerHTML = '<span style="color:var(--success); font-weight:500;">Approved ✓</span>';
        } else {
            statusCell.textContent = 'Rejected';
            statusCell.style.background = '#fee2e2';
            statusCell.style.color = '#dc2626';
            actionCell.innerHTML = '<span style="color:var(--danger); font-weight:500;">Rejected ✕</span>';
        }

        setTimeout(() => {
            row.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            row.style.opacity = '0';
            row.style.transform = 'translateX(20px)';
            setTimeout(() => {
                row.remove();
                const tbody = document.getElementById('eventsTableBody');
                if (tbody && tbody.children.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding: 30px; color:var(--gray);">No pending event proposals.</td></tr>';
                }
                const countSpan = document.getElementById('pending-count');
                if (countSpan) {
                    let num = parseInt(countSpan.textContent) || 0;
                    if (num > 0) num--;
                    countSpan.textContent = num + ' event' + (num === 1 ? '' : 's') + ' pending';
                }
            }, 500);
        }, 1000);
    } catch (err) {
        alert(err.message);
    }
}

// ── Pending Approvals: Approve / Reject card ───────────────
async function handleCardAction(cardId, action, eventId) {
    const card = document.getElementById(cardId);
    if (!card) return;
    const badge = card.querySelector('.status-badge');
    const actionsDiv = card.querySelector('.actions');

    try {
        const userObj = JSON.parse(localStorage.getItem('ems_user') || '{}');
        const token = userObj.token || '';
        const a = String(action || '').toLowerCase();
        const apiAction = (a === 'approve' || a === 'approved') ? 'approved' : 'rejected';
        
        const reason = (card.querySelector('textarea') && card.querySelector('textarea').value) ? String(card.querySelector('textarea').value).trim() : null;
        const res = await fetch('backend/api/events/approve.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': 'Bearer ' + token
            },
            body: JSON.stringify({ event_id: eventId, action: apiAction, reason })
        });
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'Error updating status');

        if (action === 'Approve') {
            badge.textContent = 'Approved';
            badge.style.background = '#dcfce7';
            badge.style.color = '#166534';
            actionsDiv.innerHTML = '<div style="color:var(--success); font-weight:600; text-align:center; width:100%; padding:8px;">✓ Event Approved successfully</div>';
        } else {
            badge.textContent = 'Rejected';
            badge.style.background = '#fee2e2';
            badge.style.color = '#991b1b';
            actionsDiv.innerHTML = '<div style="color:var(--danger); font-weight:600; text-align:center; width:100%; padding:8px;">✕ Event Rejected</div>';
        }

        setTimeout(() => {
            card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            card.style.opacity = '0';
            card.style.transform = 'scale(0.95)';
            setTimeout(() => {
                card.remove();
                const grid = document.querySelector('.event-grid');
                if (grid && grid.children.length === 0) {
                    grid.innerHTML = '<p style="color:var(--gray); grid-column:1/-1; text-align:center; padding: 40px;">No more pending approvals.</p>';
                }
            }, 300);
        }, 1000);
    } catch (err) {
        alert(err.message);
    }
}
const Auth = {
    getUser() {
        const u = localStorage.getItem('ems_user');
        return u ? JSON.parse(u) : null;
    },
    setUser(user) {
        localStorage.setItem('ems_user', JSON.stringify(user));
    },
    logout() {
        localStorage.removeItem('ems_user');
        window.location.href = 'index.html';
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

// ── Global Fetch Interceptor: attach token and avoid logout during auth flow ──────────
(function() {
    const originalFetch = window.fetch;
    window.fetch = async (input, init = {}) => {
        try {
            init = init || {};
            const headers = new Headers(init.headers || (typeof input !== 'string' && input.headers) || {});
            const user = Auth.getUser();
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

            // Only auto-logout for API calls (excluding auth endpoints) and when not on login page
            if (!isLoginPage && isApi && !isAuthEndpoint) {
                const clone = response.clone();
                try {
                    const data = await clone.json();
                    if (!data.success) {
                        alert(data.message || 'Session expired. Please log in again.');
                        Auth.logout();
                    }
                } catch (e) {
                    // fallback: do not forcibly logout during uncertain responses in login flow
                }
            }
        }
        return response;
    };
})();
