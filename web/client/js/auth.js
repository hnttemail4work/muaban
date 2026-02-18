// assets/js/auth.js
// Authentication utility functions

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return !!localStorage.getItem('auth_token');
}

/**
 * Get current user info
 */
function getCurrentUser() {
    return {
        id: localStorage.getItem('user_id'),
        name: localStorage.getItem('user_name'),
        email: localStorage.getItem('user_email'),
        role: localStorage.getItem('user_role'),
        token: localStorage.getItem('auth_token')
    };
}

/**
 * Save user after login/register
 */
function saveUser(userData) {
    localStorage.setItem('auth_token', userData.token);
    if (userData.user_id) localStorage.setItem('user_id', userData.user_id);
    if (userData.user && userData.user.id) localStorage.setItem('user_id', userData.user.id);
    if (userData.user && userData.user.name) localStorage.setItem('user_name', userData.user.name);
    if (userData.user && userData.user.email) localStorage.setItem('user_email', userData.user.email);
    if (userData.user && userData.user.role) localStorage.setItem('user_role', userData.user.role);
    if (userData.role) localStorage.setItem('user_role', userData.role);
}

/**
 * Clear session and logout
 */
function logout() {
    localStorage.clear();
    window.location.href = 'http://localhost:4000/auth/login.html';
}

/**
 * Protected page - redirect if not logged in
 */
function requireAuth() {
    if (!isAuthenticated()) {
        window.location.href = 'http://localhost:4000/auth/login.html';
    }
}

/**
 * Redirect after login based on role
 */
function redirectAfterLogin() {
    const user = getCurrentUser();
    const role = user.role;
    
    if (role === 'admin' || role === 'saler') {
        window.location.href = 'http://localhost:3000/admin/dashboard.html';
    } else {
        // User role - vào trang danh sách bất động sản
        window.location.href = 'http://localhost:4000/listings/products.html';
    }
}

/**
 * Make API call with token
 */
async function apiCall(endpoint, options = {}) {
    const token = localStorage.getItem('auth_token');
    
    if (!token) {
        throw new Error('Not authenticated');
    }

    const headers = {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`,
        ...options.headers
    };

    const response = await fetch(`http://localhost:8000/api${endpoint}`, {
        ...options,
        headers
    });

    return await response.json();
}
