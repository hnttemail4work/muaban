/**
 * PROPERTIES - LIST.JS
 * Handles loading and displaying properties
 */

let allProperties = [];
let currentFilter = 'all';
let currentPage = 1;
const pageSize = 5;
let filteredProperties = null;

/**
 * Load properties from API
 */
async function loadProperties() {
    console.log('📥 Loading properties...');
    
    const result = await apiCall('all-properties', 'GET');
    
    if (result.status === 'success') {
        allProperties = result.data || [];
        console.log(`✅ Loaded ${allProperties.length} properties`);
        displayProperties();
    } else {
        console.error('❌ Failed to load properties:', result.message);
        document.getElementById('properties_list').innerHTML = 
            `<div style="text-align: center; color: #f44336;">${result.message || 'Lỗi tải dữ liệu'}</div>`;
    }
}

/**
 * Filter properties by status
 * @param {string} status
 */
function filterByStatus(status) {
    currentFilter = status;
    filteredProperties = null;
    currentPage = 1;
    displayProperties();
    
    // Update active button
    document.querySelectorAll('.btn-filter').forEach(btn => btn.classList.remove('active'));
    document.querySelector(`[data-filter="${status}"]`)?.classList.add('active');
}

/**
 * Display properties in table
 */
function getDisplayList() {
    let properties = filteredProperties || allProperties;

    if (!filteredProperties && currentFilter !== 'all') {
        properties = properties.filter(p => p.approval_status === currentFilter);
    }

    return properties;
}

function setPage(page) {
    currentPage = page;
    displayProperties();
}

function renderPagination(totalItems) {
    const container = document.getElementById('properties_pagination');
    if (!container) return;

    const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
    if (totalPages <= 1) {
        container.innerHTML = '';
        return;
    }

    const prevDisabled = currentPage <= 1 ? 'disabled' : '';
    const nextDisabled = currentPage >= totalPages ? 'disabled' : '';

    let html = `
        <button class="page-btn" ${prevDisabled} onclick="setPage(${currentPage - 1})">«</button>
    `;

    for (let i = 1; i <= totalPages; i++) {
        const active = i === currentPage ? 'active' : '';
        html += `<button class="page-btn ${active}" onclick="setPage(${i})">${i}</button>`;
    }

    html += `
        <button class="page-btn" ${nextDisabled} onclick="setPage(${currentPage + 1})">»</button>
    `;

    container.innerHTML = html;
}

function renderProperties(properties) {
    if (properties.length === 0) {
        document.getElementById('properties_list').innerHTML = 
            '<div style="text-align: center; padding: 40px; color: #999;">Không có bất động sản nào</div>';
        renderPagination(0);
        return;
    }

    const totalPages = Math.max(1, Math.ceil(properties.length / pageSize));
    if (currentPage > totalPages) {
        currentPage = totalPages;
    }

    const start = (currentPage - 1) * pageSize;
    const pageItems = properties.slice(start, start + pageSize);

    let html = `
        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Tiêu Đề</th>
                    <th>Giá</th>
                    <th>Địa Chỉ</th>
                    <th>Người Đăng</th>
                    <th>Trạng Thái</th>
                    <th>Hành Động</th>
                </tr>
            </thead>
            <tbody>
    `;

    pageItems.forEach((prop, index) => {
        const status = prop.approval_status || 'pending';
        const statusLabel = status === 'approved' ? '✅ Đã Duyệt' : 
                          (status === 'rejected' ? '❌ Từ Chối' : '⏳ Chờ Duyệt');
        const price = formatCurrency(prop.price);
        const isRejected = status === 'rejected';
        const sequenceNumber = start + index + 1;
        const editDisabled = isRejected ? 'disabled' : '';

        html += `
            <tr>
                <td>${sequenceNumber}</td>
                <td><strong><span class="title-truncate" title="${prop.title}">${prop.title}</span></strong></td>
                <td>${price}</td>
                <td>${prop.location}</td>
                <td>${prop.user_name || 'N/A'}</td>
                <td><span class="status-badge ${status}">${statusLabel}</span></td>
                <td style="display: flex; gap: 8px; align-items: center;">
                    <button class="icon-btn view" onclick="window.location.href='./properties-detail.html?id=${prop.id}'" title="Xem chi tiết">👁</button>
                    <button class="icon-btn edit" ${editDisabled} onclick="${!isRejected ? `window.location.href='./properties-form.html?mode=edit&id=${prop.id}'` : 'return false'}" title="${isRejected ? 'Không thể chỉnh sửa - bất động sản bị từ chối' : 'Chỉnh sửa'}">✏</button>
                    ${status === 'pending' ? `
                        <button class="icon-btn approve" title="Duyệt" onclick="approveProperty(${prop.id})">✓</button>
                    ` : ''}
                    <button class="icon-btn delete" title="Xóa" onclick="deleteProperty(${prop.id})">🗑</button>
                </td>
            </tr>
        `;
    });

    html += `
            </tbody>
        </table>
    `;

    document.getElementById('properties_list').innerHTML = html;
    renderPagination(properties.length);
}

function displayProperties() {
    const properties = getDisplayList();
    renderProperties(properties);
}

/**
 * View property details (deprecated - use properties-detail.html)
 * @param {number} propertyId
 */
function viewProperty(propertyId) {
    window.location.href = `./properties-detail.html?id=${propertyId}`;
}

/**
 * Approve property
 * @param {number} propertyId
 */
async function approveProperty(propertyId) {
    if (!confirm('✅ Bạn chắc chắn muốn duyệt bài này?')) return;
    
    const result = await apiCall('approve', 'POST', { property_id: propertyId });
    
    if (result.status === 'success') {
        showAlert(result.message, 'success');
        loadProperties();
    } else {
        showAlert(result.message, 'error');
    }
}

/**
 * Reject property
 * @param {number} propertyId
 */
async function rejectProperty(propertyId) {
    if (!confirm('❌ Bạn chắc chắn muốn từ chối bài này?')) return;
    
    const result = await apiCall('reject', 'POST', { property_id: propertyId });
    
    if (result.status === 'success') {
        showAlert(result.message, 'success');
        loadProperties();
    } else {
        showAlert(result.message, 'error');
    }
}

console.log('✅ properties/list.js loaded');
