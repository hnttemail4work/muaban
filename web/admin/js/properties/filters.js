/**
 * PROPERTIES - FILTERS.JS
 * Handles property filtering and searching
 */

/**
 * Search properties by title, location, or price range
 */
function searchProperties() {
    console.log('🔍 Searching properties...');
    
    const keyword = (document.getElementById('searchKeyword')?.value || '').toLowerCase();
    const minPrice = parseInt(document.getElementById('filterMinPrice')?.value || '0');
    const maxPrice = parseInt(document.getElementById('filterMaxPrice')?.value || '999999999');

    console.log('🔍 Search criteria:', { keyword, minPrice, maxPrice });

    let filtered = allProperties.filter(prop => {
        const matchesKeyword = !keyword || 
            prop.title.toLowerCase().includes(keyword) ||
            prop.location.toLowerCase().includes(keyword) ||
            (prop.description && prop.description.toLowerCase().includes(keyword));
        
        const matchesPrice = prop.price >= minPrice && prop.price <= maxPrice;
        
        const matchesStatus = currentFilter === 'all' || prop.approval_status === currentFilter;

        return matchesKeyword && matchesPrice && matchesStatus;
    });

    console.log(`📋 Found ${filtered.length} matching properties`);

    filteredProperties = filtered;
    currentPage = 1;
    renderProperties(filteredProperties);
}

/**
 * Clear all filters and show all properties
 */
function clearFilters() {
    console.log('🔄 Clearing all filters...');
    
    document.getElementById('searchKeyword').value = '';
    document.getElementById('filterMinPrice').value = '';
    document.getElementById('filterMaxPrice').value = '';
    
    currentFilter = 'all';
    filteredProperties = null;
    currentPage = 1;
    document.querySelectorAll('.btn-filter').forEach(btn => btn.classList.remove('active'));
    document.querySelector('[data-filter="all"]')?.classList.add('active');
    
    displayProperties();
    console.log('✅ Filters cleared');
}

// Keyboard shortcut for search (Enter key)
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        console.log('🔧 Initializing filter event handlers...');
        
        const searchKeywordInput = document.getElementById('searchKeyword');
        if (searchKeywordInput) {
            searchKeywordInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchProperties();
                }
            });
        }

        const minPriceInput = document.getElementById('filterMinPrice');
        if (minPriceInput) {
            minPriceInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchProperties();
                }
            });
        }

        const maxPriceInput = document.getElementById('filterMaxPrice');
        if (maxPriceInput) {
            maxPriceInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    searchProperties();
                }
            });
        }

        console.log('✅ Filter event handlers attached');
    });
} else {
    const searchKeywordInput = document.getElementById('searchKeyword');
    if (searchKeywordInput) {
        searchKeywordInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchProperties();
            }
        });
    }
}

console.log('✅ properties/filters.js loaded');
