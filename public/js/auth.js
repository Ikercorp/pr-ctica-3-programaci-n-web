/**
 * Auth Module — Shared authentication logic for protected views.
 * 
 * Verifies the JWT stored in localStorage against /api/me.
 * If valid, shows the main content and sets the username.
 * If invalid, redirects to /auth/login.
 * Also handles the logout button.
 */

async function initAuth() {
    const token = localStorage.getItem('auth_token');

    if (!token) {
        window.location.href = '/auth/login';
        return false;
    }

    try {
        const response = await fetch('/api/me', {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Content-Type': 'application/json'
            }
        });

        if (response.ok) {
            const data = await response.json();

            // Update username in navbar
            const userNameEl = document.getElementById('userNameNav');
            if (userNameEl) {
                userNameEl.textContent = data.user.name;
            }

            // Hide loading, show content
            const loadingEl = document.getElementById('loading');
            const mainEl = document.getElementById('mainContent');
            if (loadingEl) loadingEl.style.display = 'none';
            if (mainEl) mainEl.style.display = 'block';

            return true;
        } else {
            throw new Error('Token inválido');
        }
    } catch (error) {
        localStorage.removeItem('auth_token');
        window.location.href = '/auth/login';
        return false;
    }
}

function initLogout() {
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function (e) {
            e.preventDefault();
            localStorage.removeItem('auth_token');
            window.location.href = '/auth/login';
        });
    }
}

// Auto-initialize on DOM ready
document.addEventListener('DOMContentLoaded', async function () {
    const authenticated = await initAuth();
    if (authenticated) {
        initLogout();
    }
});
