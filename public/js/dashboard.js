document.addEventListener('DOMContentLoaded', async function() {
    const token = localStorage.getItem('auth_token');

    if (!token) {
        window.location.href = '/auth/login';
        return;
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
            const user = data.user;

            // Actualizar UI
            document.getElementById('userNameDisplay').innerText = user.name;
            document.getElementById('userAvatar').innerText = user.name.charAt(0).toUpperCase();
            
            // Mostrar dashboard
            document.getElementById('loading').style.display = 'none';
            document.getElementById('dashboardContent').style.display = 'flex';
        } else {
            throw new Error('Token inválido');
        }
    } catch (error) {
        console.error('Auth error:', error);
        localStorage.removeItem('auth_token');
        window.location.href = '/auth/login';
    }

    // Logout logic
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            localStorage.removeItem('auth_token');
            window.location.href = '/auth/login';
        });
    }
});
