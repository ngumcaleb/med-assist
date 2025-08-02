/**
 * Universal Search Suggestions for MedsAssist Dashboards
 * Provides real-time search autocomplete functionality
 */

class SearchSuggestions {
    constructor(inputId = 'globalSearchInput', resultsId = 'searchResults', apiPath = '../api/search_users.php') {
        this.searchInput = document.getElementById(inputId);
        this.searchResults = document.getElementById(resultsId);
        this.apiPath = apiPath;
        this.searchTimeout = null;
        this.minSearchLength = 2;
        this.searchDelay = 300;
        
        if (this.searchInput && this.searchResults) {
            this.init();
        }
    }
    
    init() {
        // Add input event listener for real-time search
        this.searchInput.addEventListener('input', (e) => {
            this.handleSearchInput(e.target.value.trim());
        });
        
        // Hide results when clicking outside
        document.addEventListener('click', (event) => {
            if (!event.target.closest('#searchForm')) {
                this.hideResults();
            }
        });
        
        // Handle keyboard navigation
        this.searchInput.addEventListener('keydown', (e) => {
            this.handleKeyboardNavigation(e);
        });
    }
    
    handleSearchInput(query) {
        clearTimeout(this.searchTimeout);
        
        if (query.length < this.minSearchLength) {
            this.hideResults();
            return;
        }
        
        this.showLoading();
        
        this.searchTimeout = setTimeout(() => {
            this.performSearch(query);
        }, this.searchDelay);
    }
    
    async performSearch(query) {
        try {
            const response = await fetch(`${this.apiPath}?query=${encodeURIComponent(query)}`);
            
            if (!response.ok) {
                throw new Error('Search request failed');
            }
            
            const data = await response.json();
            
            if (data.error) {
                this.showError(data.error);
                return;
            }
            
            this.displayResults(data);
            
        } catch (error) {
            console.error('Search error:', error);
            this.showError('Search failed. Please try again.');
        }
    }
    
    displayResults(users) {
        if (!Array.isArray(users) || users.length === 0) {
            this.showNoResults();
            return;
        }
        
        const html = users.map(user => this.createUserItem(user)).join('');
        this.searchResults.innerHTML = html;
        this.showResults();
    }
    
    createUserItem(user) {
        const avatarHtml = this.createAvatar(user);
        const userTypeClass = this.getUserTypeClass(user.user_type);
        
        return `
            <div class="search-result-item" onclick="searchSuggestions.selectUser(${user.id}, '${user.user_type}')" data-user-id="${user.id}">
                ${avatarHtml}
                <div class="search-result-info">
                    <div class="search-result-name">${this.escapeHtml(user.full_name)}</div>
                    <div class="search-result-type ${userTypeClass}">${this.formatUserType(user.user_type)}</div>
                    ${user.email ? `<div class="search-result-email">${this.escapeHtml(user.email)}</div>` : ''}
                </div>
                <div class="search-result-actions">
                    <i class="fas fa-arrow-right text-muted"></i>
                </div>
            </div>
        `;
    }
    
    createAvatar(user) {
        if (user.profile_picture) {
            return `
                <div class="search-avatar">
                    <img src="../uploads/profile_pictures/${user.profile_picture}" alt="Profile" onerror="this.parentElement.innerHTML='<div class=\\'search-avatar-placeholder user-type-${user.user_type}\\'>${user.full_name.charAt(0).toUpperCase()}</div>'">
                </div>
            `;
        } else {
            return `
                <div class="search-avatar">
                    <div class="search-avatar-placeholder user-type-${user.user_type}">
                        ${user.full_name.charAt(0).toUpperCase()}
                    </div>
                </div>
            `;
        }
    }
    
    selectUser(userId, userType) {
        // Default action - can be overridden
        this.onUserSelect(userId, userType);
        this.hideResults();
        this.clearSearch();
    }
    
    onUserSelect(userId, userType) {
        // Default behavior - redirect to user details
        // This can be customized per dashboard
        const currentUserType = this.getCurrentUserType();
        let targetUrl = '';
        
        switch (currentUserType) {
            case 'patient':
                if (userType === 'doctor') {
                    targetUrl = `../features/patient/doctor_profile.php?id=${userId}`;
                } else if (userType === 'hospital') {
                    targetUrl = `../features/patient/hospital_profile.php?id=${userId}`;
                } else {
                    targetUrl = `../features/patient/user_details.php?id=${userId}`;
                }
                break;
            case 'doctor':
                if (userType === 'patient') {
                    targetUrl = `../features/doctor/patient_details.php?id=${userId}`;
                } else {
                    targetUrl = `../features/doctor/user_details.php?id=${userId}`;
                }
                break;
            case 'hospital':
                targetUrl = `../features/hospital/user_details.php?id=${userId}`;
                break;
            case 'pharmacy':
                targetUrl = `../features/pharmacy/user_details.php?id=${userId}`;
                break;
            default:
                targetUrl = `../features/common/user_profile.php?id=${userId}`;
        }
        
        window.open(targetUrl, '_blank');
    }
    
    getCurrentUserType() {
        // Try to detect user type from page class or other indicators
        const body = document.body;
        if (body.classList.contains('patient-dashboard')) return 'patient';
        if (body.classList.contains('doctor-dashboard')) return 'doctor';
        if (body.classList.contains('hospital-dashboard')) return 'hospital';
        if (body.classList.contains('pharmacy-dashboard')) return 'pharmacy';
        if (body.classList.contains('admin-dashboard')) return 'admin';
        return 'unknown';
    }
    
    handleKeyboardNavigation(event) {
        const items = this.searchResults.querySelectorAll('.search-result-item');
        if (items.length === 0) return;
        
        const activeItem = this.searchResults.querySelector('.search-result-item.active');
        let currentIndex = activeItem ? Array.from(items).indexOf(activeItem) : -1;
        
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                currentIndex = Math.min(currentIndex + 1, items.length - 1);
                this.highlightItem(items, currentIndex);
                break;
            case 'ArrowUp':
                event.preventDefault();
                currentIndex = Math.max(currentIndex - 1, 0);
                this.highlightItem(items, currentIndex);
                break;
            case 'Enter':
                event.preventDefault();
                if (activeItem) {
                    activeItem.click();
                }
                break;
            case 'Escape':
                this.hideResults();
                break;
        }
    }
    
    highlightItem(items, index) {
        items.forEach(item => item.classList.remove('active'));
        if (items[index]) {
            items[index].classList.add('active');
            items[index].scrollIntoView({ block: 'nearest' });
        }
    }
    
    showLoading() {
        this.searchResults.innerHTML = `
            <div class="search-loading">
                <i class="fas fa-spinner fa-spin"></i>
                <span class="ms-2">Searching...</span>
            </div>
        `;
        this.showResults();
    }
    
    showNoResults() {
        this.searchResults.innerHTML = `
            <div class="search-no-results">
                <i class="fas fa-search mb-2"></i>
                <div>No users found</div>
                <small class="text-muted">Try a different search term</small>
            </div>
        `;
        this.showResults();
    }
    
    showError(message) {
        this.searchResults.innerHTML = `
            <div class="search-error">
                <i class="fas fa-exclamation-triangle text-warning"></i>
                <span class="ms-2">${this.escapeHtml(message)}</span>
            </div>
        `;
        this.showResults();
    }
    
    showResults() {
        this.searchResults.style.display = 'block';
    }
    
    hideResults() {
        this.searchResults.style.display = 'none';
    }
    
    clearSearch() {
        this.searchInput.value = '';
    }
    
    getUserTypeClass(userType) {
        const typeClasses = {
            'patient': 'text-success',
            'doctor': 'text-primary',
            'hospital': 'text-info',
            'pharmacy': 'text-danger',
            'admin': 'text-secondary'
        };
        return typeClasses[userType] || 'text-muted';
    }
    
    formatUserType(userType) {
        return userType.charAt(0).toUpperCase() + userType.slice(1);
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Auto-initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Create global instance
    window.searchSuggestions = new SearchSuggestions();
});

// Export for manual initialization if needed
if (typeof module !== 'undefined' && module.exports) {
    module.exports = SearchSuggestions;
}
