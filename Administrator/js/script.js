// ============================================================
//  Administrator - Shared JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    // Toggle Sidebar (mobile)
    function toggleSidebar() {
        sidebar.classList.toggle('show');
        sidebarOverlay.classList.toggle('show');
        document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
    }

    if (menuToggle)     menuToggle.addEventListener('click', toggleSidebar);
    if (closeSidebar)   closeSidebar.addEventListener('click', toggleSidebar);
    if (sidebarOverlay) sidebarOverlay.addEventListener('click', toggleSidebar);

    // Search Bar focus expand (dashboard / system_logs)
    const searchInput = document.querySelector('.search-bar input');
    if (searchInput) {
        searchInput.addEventListener('focus', () => {
            if (window.innerWidth > 768) searchInput.style.width = '350px';
        });
        searchInput.addEventListener('blur', () => {
            if (window.innerWidth > 768) searchInput.style.width = '300px';
        });
    }

    // Make admin avatar clickable (go to profile)
    const adminProfile = document.querySelector('.admin-profile');
    if (adminProfile) {
        adminProfile.style.cursor = 'pointer';
        adminProfile.addEventListener('click', () => { window.location.href = 'profile.html'; });
    }
});

// ── User Management: Toggle Activate / Deactivate ─────────
function toggleStatus(btn) {
    const row = btn.closest('tr');
    const statusBadge = row ? row.querySelector('.status') : null;

    btn.innerHTML = 'Updating...';
    btn.style.opacity = '0.7';

    setTimeout(() => {
        if (btn.textContent.includes('Updating')) {
            if (btn.classList.contains('active-state') || btn.dataset.state === 'active') {
                btn.textContent = 'Activate';
                btn.style.color = 'var(--success)';
                btn.style.borderColor = '#86efac';
                btn.dataset.state = 'inactive';
                if (statusBadge) { statusBadge.className = 'status inactive'; statusBadge.textContent = 'Inactive'; }
            } else {
                btn.textContent = 'Deactivate';
                btn.style.color = 'var(--danger)';
                btn.style.borderColor = '#fca5a5';
                btn.dataset.state = 'active';
                if (statusBadge) { statusBadge.className = 'status active'; statusBadge.textContent = 'Active'; }
            }
        }
        btn.style.opacity = '1';

        if (row) {
            row.style.background = 'rgba(29, 78, 216, 0.05)';
            setTimeout(() => { row.style.background = 'transparent'; }, 500);
        }
    }, 600);
}
const Auth = {
    getUser() {
        const u = localStorage.getItem('uniAdminUser');
        const t = localStorage.getItem('uniAdminToken');
        return (u && t) ? { ...JSON.parse(u), token: t } : null;
    },
    setUser(user, token) {
        localStorage.setItem('uniAdminUser', JSON.stringify(user));
        localStorage.setItem('uniAdminToken', token);
    },
    logout() {
        localStorage.removeItem('uniAdminToken');
        localStorage.removeItem('uniAdminUser');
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

// ── Global Fetch Interceptor for immediate logout ──────────
(function() {
    const originalFetch = window.fetch;
    window.fetch = async (...args) => {
        const response = await originalFetch(...args);
        if (response.status === 401) {
            const isLoginPage = window.location.pathname.endsWith('index.html') || window.location.pathname.endsWith('login.html');
            if (!isLoginPage) {
                const clone = response.clone();
                try {
                    const data = await clone.json();
                    if (!data.success) {
                        alert(data.message || 'Session expired. Please log in again.');
                        Auth.logout();
                    }
                } catch (e) {}
            }
        }
        return response;
    };
})();

