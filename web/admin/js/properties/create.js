/**
 * PROPERTIES - CREATE.JS
 * Handles property creation form and submission
 */

/**
 * Open create property modal
 */
function openCreatePropertyModal() {
    console.log('🔓 Opening create property modal...');
    toggleModal('propertyModal', true);
    
    // Reset form
    document.getElementById('propertyForm').reset();
    document.getElementById('propertyForm').dataset.mode = 'create';
    document.getElementById('propertyForm').dataset.id = '';
    
    // Reset image
    if (typeof clearImage === 'function') {
        clearImage();
    }
    
    // Reset title
    document.querySelector('#propertyModal h2').textContent = 'Thêm Bất Động Sản Mới';
    document.querySelector('#propertyModal button[type="submit"]').textContent = 'Tạo';
    
    console.log('✅ Modal ready for new property');
}

/**
 * Handle property form submission
 */
async function handlePropertySubmit(event) {
    event.preventDefault();
    console.log('📝 Property form submitted');
    
    // Show visual feedback immediately
    const btn = event.target.querySelector('button[type="submit"]');
    const originalText = btn.textContent;
    btn.textContent = '⏳ Đang tạo...';
    btn.disabled = true;

    // Get form
    const form = document.getElementById('propertyForm');
    const formMode = form.dataset.mode || 'create';
    const propertyId = parseInt(form.dataset.id) || null;
    
    console.log('📋 Form mode:', formMode);
    console.log('📋 Property ID:', propertyId);

    // Collect form values
    const fields = ['title', 'price', 'location', 'area', 'bedrooms', 'bathrooms', 
                   'land_type', 'legal_status', 'term', 'frontage', 'description'];
    
    let data = getFormValues(fields);
    console.log('📋 Collected form data:', data);

    // Add image data if selected
    if (typeof selectedImage !== 'undefined' && selectedImage) {
        data.image_url = selectedImage;  // Base64 encoded image
        console.log('🖼️ Image added to form data');
    } else if (formMode === 'edit' && propertyId) {
        // Respect explicit image removal when editing
        if (typeof imageCleared !== 'undefined' && imageCleared) {
            data.image_url = '';
            console.log('🧹 Image cleared for edit');
        } else {
            // Keep existing image when editing without new image
            const existingProperty = allProperties.find(p => p.id === propertyId);
            if (existingProperty && existingProperty.image_url) {
                data.image_url = existingProperty.image_url;
                console.log('🖼️ Preserving existing image for edit');
            }
        }
    }

    // Parse numeric fields
    data.price = parsePrice(data.price || '0');
    data.area = parseFloat(data.area) || 0;
    data.bedrooms = parseInt(data.bedrooms) || 0;
    data.bathrooms = parseInt(data.bathrooms) || 0;
    data.frontage = parseFloat(data.frontage) || 0;
    
    console.log('📋 Parsed numeric data:', data);

    // Add user_id from localStorage
    const userId = localStorage.getItem('user_id');
    if (!userId) {
        showAlert('Lỗi: Không tìm thấy thông tin người dùng. Vui lòng đăng nhập lại.', 'error');
        return;
    }
    data.user_id = parseInt(userId);
    console.log('👤 User ID:', data.user_id);

    // Validate
    const errors = validateProperty(data);
    if (errors.length > 0) {
        console.warn('⚠️ Validation errors:', errors);
        showAlert(errors.join('\n'), 'error');
        return;
    }

    console.log('✅ Validation passed');
    console.log('📤 Sending data to API:', data);

    // Determine API action
    const action = formMode === 'edit' ? 'update-property' : 'create-property';
    const method = formMode === 'edit' ? 'PUT' : 'POST';
    if (formMode === 'edit') {
        data.property_id = propertyId;
    }

    // Send to API
    const result = await apiCall(action, method, data);

    console.log('📥 API response:', result);

    if (result.status === 'success') {
        console.log('✅ Property submitted successfully');
        showAlert(result.message, 'success');
        closeModal('propertyModal', 'propertyForm');
        loadProperties(); // Reload the list
    } else {
        console.error('❌ API error:', result.message);
        showAlert('Lỗi: ' + result.message, 'error');
        btn.textContent = originalText;
        btn.disabled = false;
    }
}

/**
 * Open edit modal for existing property
 * @param {number} propertyId
 */
async function openEditModal(propertyId) {
    console.log('🔓 Opening edit modal for property:', propertyId);
    
    const property = allProperties.find(p => p.id === propertyId);
    if (!property) {
        console.error('❌ Property not found:', propertyId);
        showAlert('Không tìm thấy bất động sản', 'error');
        return;
    }

    console.log('📋 Found property:', property);

    // Open modal
    toggleModal('propertyModal', true);

    // Set form mode
    const form = document.getElementById('propertyForm');
    form.dataset.mode = 'edit';
    form.dataset.id = propertyId;

    // Update modal title
    document.querySelector('#propertyModal h2').textContent = 'Chỉnh Sửa Bất Động Sản';
    document.querySelector('#propertyModal button[type="submit"]').textContent = 'Cập Nhật';

    // Fill form with property data
    const values = {
        title: property.title || '',
        price: property.price ? parseInt(property.price).toLocaleString('vi-VN') : '',
        location: property.location || '',
        area: property.area || '',
        bedrooms: property.bedrooms || '',
        bathrooms: property.bathrooms || '',
        land_type: property.land_type || '',
        legal_status: property.legal_status || '',
        term: property.term || '',
        frontage: property.frontage || '',
        description: property.description || ''
    };

    // Reset image when opening edit modal
    if (typeof clearImage === 'function') {
        clearImage();
    }

    if (property.image_url) {
        selectedImage = property.image_url;
        if (typeof imageCleared !== 'undefined') {
            imageCleared = false;
        }
        const previewImg = document.getElementById('previewImg');
        const imagePreview = document.getElementById('imagePreview');
        const imagePlaceholder = document.getElementById('imagePlaceholder');
        if (previewImg && imagePreview && imagePlaceholder) {
            previewImg.src = property.image_url;
            imagePreview.style.display = 'block';
            imagePlaceholder.style.display = 'none';
        }
    }

    console.log('📋 Setting form values:', values);
    setFormValues(values);
}

// Initialize form submission when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🔧 Initializing property form handlers...');
        const form = document.getElementById('propertyForm');
        if (form) {
            form.addEventListener('submit', handlePropertySubmit);
            console.log('✅ Form submit handler attached');
        } else {
            console.warn('⚠️ propertyForm not found in DOM');
        }
    });
} else {
    // DOM already loaded
    const form = document.getElementById('propertyForm');
    if (form) {
        form.addEventListener('submit', handlePropertySubmit);
        console.log('✅ Form submit handler attached (DOM already loaded)');
    }
}

console.log('✅ properties/create.js loaded');
