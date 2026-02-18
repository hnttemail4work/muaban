/**
 * PROPERTIES - DELETE.JS
 * Handles property deletion
 */

/**
 * Delete a property with confirmation
 * @param {number} propertyId
 */
async function deleteProperty(propertyId) {
    const property = allProperties.find(p => p.id === propertyId);
    if (!property) {
        console.error('❌ Property not found:', propertyId);
        return;
    }

    console.log('🗑️  Delete request for property:', propertyId, property.title);

    // Confirm deletion
    if (!confirm(`❌ Bạn chắc chắn muốn xóa "${property.title}"?\n\nHành động này không thể hoàn tác!`)) {
        console.log('⏭️  Delete cancelled by user');
        return;
    }

    console.log('🔄 Deleting property:', propertyId);

    // Send delete request
    const result = await apiCall('delete-property', 'DELETE', { property_id: propertyId });

    console.log('📥 Delete response:', result);

    if (result.status === 'success') {
        console.log('✅ Property deleted successfully');
        showAlert(result.message, 'success');
        loadProperties(); // Reload the list
    } else {
        console.error('❌ Delete failed:', result.message);
        showAlert('Lỗi: ' + result.message, 'error');
    }
}

console.log('✅ properties/delete.js loaded');
