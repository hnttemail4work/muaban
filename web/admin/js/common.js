/**
 * COMMON.JS - Shared utilities for admin panel
 * Contains: auth checks, API helpers, shared functions
 */

// ===== AUTH & INITIALIZATION =====
const adminToken = localStorage.getItem('auth_token');
const adminUserId = localStorage.getItem('user_id');

// Check if user is authenticated
function checkAuth() {
    const token = localStorage.getItem('auth_token');
    const userId = localStorage.getItem('user_id');
    
    if (!token || !userId) {
        window.location.href = './login.html';
        return false;
    }
    return true;
}

// Logout function
function logout() {
    if (confirm('Bạn chắc muốn đăng xuất?')) {
        localStorage.clear();
        window.location.href = './login.html';
    }
}

// ===== API HELPERS =====

/**
 * Generic API call function
 * @param {string} action - API action (create-property, delete-property, etc)
 * @param {string} method - HTTP method (GET, POST, PUT, DELETE)
 * @param {object} data - Data to send
 * @returns {Promise}
 */
async function apiCall(action, method = 'POST', data = null) {
    const token = localStorage.getItem('auth_token');
    
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
        }
    };

    if (data && (method === 'POST' || method === 'PUT' || method === 'DELETE')) {
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(`http://localhost:8000/api/admin?action=${action}`, options);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        return {
            status: 'error',
            message: error.message
        };
    }
}

// ===== FORMATTING HELPERS =====

/**
 * Format price with thousand separators
 * @param {number} price
 * @returns {string}
 */
function formatPrice(price) {
    return new Intl.NumberFormat('vi-VN').format(price);
}

/**
 * Format price for currency display
 * @param {number} price
 * @returns {string}
 */
function formatCurrency(price) {
    return `${formatPrice(price)} VND`;
}

/**
 * Extract numeric value from formatted price
 * @param {string} priceStr
 * @returns {number}
 */
function parsePrice(priceStr) {
    return parseInt(priceStr.replace(/[^\d]/g, '')) || 0;
}

// ===== VALIDATION HELPERS =====

/**
 * Validate property data
 * @param {object} data
 * @returns {array} - errors
 */
function validateProperty(data) {
    const errors = [];
    
    if (!data.title || !data.title.trim()) {
        errors.push('❌ Tiêu đề không được để trống');
    }
    
    if (!data.price || data.price <= 0) {
        errors.push('❌ Giá phải lớn hơn 0');
    }
    
    if (!data.location || !data.location.trim()) {
        errors.push('❌ Địa chỉ không được để trống');
    }
    
    if (!data.user_id || data.user_id <= 0) {
        errors.push('❌ User ID không hợp lệ');
    }
    
    return errors;
}

// ===== MODAL HELPERS =====

/**
 * Show/hide modal
 * @param {string} modalId
 * @param {boolean} show
 */
function toggleModal(modalId, show = true) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = show ? 'flex' : 'none';
    }
}

/**
 * Close modal and reset form
 * @param {string} modalId
 * @param {string} formId
 */
function closeModal(modalId, formId) {
    toggleModal(modalId, false);
    if (formId) {
        const form = document.getElementById(formId);
        if (form) form.reset();
    }
}

// ===== DOM HELPERS =====

/**
 * Get form values as object
 * @param {array} fields - array of field IDs
 * @returns {object}
 */
function getFormValues(fields) {
    const values = {};
    fields.forEach(id => {
        const element = document.getElementById(id);
        if (element) {
            values[id] = element.value;
        }
    });
    return values;
}

/**
 * Set form values
 * @param {object} values - { fieldId: value }
 */
function setFormValues(values) {
    Object.entries(values).forEach(([id, value]) => {
        const element = document.getElementById(id);
        if (element) {
            element.value = value || '';
        }
    });
}

/**
 * Show alert notification
 * @param {string} message
 * @param {string} type - 'success' or 'error'
 */
function showAlert(message, type = 'error') {
    const cleaned = (message || '')
        .replace(/^(✅|❌|\s)+/g, '')
        .trim();

    if (type === 'success') {
        message = '✅ ' + cleaned;
    } else if (type === 'error') {
        message = '❌ ' + cleaned;
    } else {
        message = cleaned;
    }
    
    // Use toast instead of alert
    showToast(message, type);
}

// ===== TOAST NOTIFICATIONS =====
let toastContainer = null;

function initToastContainer() {
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        document.body.appendChild(toastContainer);
    }
    return toastContainer;
}

function showToast(message, type = 'info') {
    const container = initToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    const icon = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ⓘ';
    
    toast.innerHTML = `
        <span class="toast-icon">${icon}</span>
        <span class="toast-message">${message}</span>
    `;
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.classList.add('removing');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }, 3000);
}

// ===== SIDEBAR LOADING =====

function loadAdminSidebar(activePage) {
    const container = document.getElementById('admin_sidebar');
    if (!container) return;

    fetch('./components/sidebar.html')
        .then(res => res.text())
        .then(html => {
            container.innerHTML = html;
            if (activePage) {
                const link = container.querySelector(`[data-page="${activePage}"]`);
                if (link) link.classList.add('active');
            }
        })
        .catch(err => console.error('Sidebar load error:', err));
}

console.log('✅ common.js loaded');
