/**
 * Debtors Management JavaScript
 * Handles debtor CRUD operations and related functionality
 */

class DebtorManager {
    constructor() {
        this.csrfToken = null;
        this.currentDebtors = [];
        this.init();
    }
    
    async init() {
        await this.getCSRFToken();
        this.bindEvents();
    }
    
    /**
     * Get CSRF token
     */
    async getCSRFToken() {
        try {
            const response = await fetch('api/auth.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'get_csrf_token' })
            });
            const data = await response.json();
            if (data.success) {
                this.csrfToken = data.csrf_token;
            }
        } catch (error) {
            console.error('Error getting CSRF token:', error);
        }
    }
    
    /**
     * Bind event listeners
     */
    bindEvents() {
        // Add debtor form
        const addDebtorForm = document.getElementById('addDebtorForm');
        if (addDebtorForm) {
            addDebtorForm.addEventListener('submit', (e) => this.handleAddDebtor(e));
        }
        
        // Edit debtor form
        const editDebtorForm = document.getElementById('editDebtorForm');
        if (editDebtorForm) {
            editDebtorForm.addEventListener('submit', (e) => this.handleEditDebtor(e));
        }
        
        // Search and filter functionality
        const searchInput = document.getElementById('debtorSearch');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.searchDebtors(e.target.value);
                }, 500);
            });
        }
        
        // Status filter
        const statusFilter = document.getElementById('statusFilter');
        if (statusFilter) {
            statusFilter.addEventListener('change', (e) => {
                this.filterByStatus(e.target.value);
            });
        }
        
        // Modal events
        const addDebtorModal = document.getElementById('addDebtorModal');
        if (addDebtorModal) {
            addDebtorModal.addEventListener('hidden.bs.modal', () => {
                this.resetForm('addDebtorForm');
            });
        }
    }
    
    /**
     * Handle add debtor form submission
     */
    async handleAddDebtor(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        
        // Show loading state
        this.setButtonLoading(submitBtn, true);
        this.clearAlerts('addDebtorAlert');
        
        try {
            const requestData = {
                action: 'create',
                fullName: formData.get('fullName'),
                phone: formData.get('phone'),
                debtDate: formData.get('debtDate'),
                maturityDate: formData.get('maturityDate'),
                balance: parseFloat(formData.get('balance')),
                notes: formData.get('notes'),
                csrf_token: this.csrfToken
            };
            
            const response = await fetch('api/debtors.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(requestData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('addDebtorAlert', data.message, 'success');
                form.reset();
                
                // Close modal after delay
                setTimeout(() => {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('addDebtorModal'));
                    modal.hide();
                    
                    // Refresh dashboard if available
                    if (window.dashboardManager) {
                        window.dashboardManager.loadDashboardData();
                    }
                    
                    // Show success toast
                    this.showToast('Debtor added successfully!', 'success');
                }, 1500);
                
            } else {
                this.showAlert('addDebtorAlert', data.message, 'error');
            }
            
        } catch (error) {
            console.error('Add debtor error:', error);
            this.showAlert('addDebtorAlert', 'Network error. Please try again.', 'error');
        } finally {
            this.setButtonLoading(submitBtn, false);
        }
    }
    
    /**
     * Handle edit debtor form submission
     */
    async handleEditDebtor(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const debtorId = form.dataset.debtorId;
        
        if (!debtorId) {
            this.showAlert('editDebtorAlert', 'Debtor ID is missing', 'error');
            return;
        }
        
        // Show loading state
        this.setButtonLoading(submitBtn, true);
        this.clearAlerts('editDebtorAlert');
        
        try {
            const requestData = {
                action: 'update',
                id: parseInt(debtorId),
                fullName: formData.get('fullName'),
                phone: formData.get('phone'),
                debtDate: formData.get('debtDate'),
                maturityDate: formData.get('maturityDate'),
                balance: parseFloat(formData.get('balance')),
                notes: formData.get('notes'),
                csrf_token: this.csrfToken
            };
            
            const response = await fetch('api/debtors.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(requestData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('editDebtorAlert', data.message, 'success');
                
                // Close modal after delay
                setTimeout(() => {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editDebtorModal'));
                    modal.hide();
                    
                    // Refresh data
                    if (window.dashboardManager) {
                        window.dashboardManager.loadDashboardData();
                    }
                    
                    this.showToast('Debtor updated successfully!', 'success');
                }, 1500);
                
            } else {
                this.showAlert('editDebtorAlert', data.message, 'error');
            }
            
        } catch (error) {
            console.error('Edit debtor error:', error);
            this.showAlert('editDebtorAlert', 'Network error. Please try again.', 'error');
        } finally {
            this.setButtonLoading(submitBtn, false);
        }
    }
    
    /**
     * Load debtor data for editing
     */
    async loadDebtorForEdit(debtorId) {
        try {
            const response = await fetch(`api/debtors.php?action=get&id=${debtorId}`);
            const data = await response.json();
            
            if (data.success && data.debtor) {
                this.populateEditForm(data.debtor);
                return true;
            } else {
                this.showToast('Failed to load debtor data', 'error');
                return false;
            }
        } catch (error) {
            console.error('Load debtor error:', error);
            this.showToast('Network error while loading debtor', 'error');
            return false;
        }
    }
    
    /**
     * Populate edit form with debtor data
     */
    populateEditForm(debtor) {
        const form = document.getElementById('editDebtorForm');
        if (!form) return;
        
        form.dataset.debtorId = debtor.id;
        form.querySelector('#editFullName').value = debtor.full_name || '';
        form.querySelector('#editPhone').value = debtor.phone || '';
        form.querySelector('#editDebtDate').value = debtor.debt_date || '';
        form.querySelector('#editMaturityDate').value = debtor.maturity_date || '';
        form.querySelector('#editBalance').value = debtor.balance || '';
        form.querySelector('#editNotes').value = debtor.notes || '';
    }
    
    /**
     * Delete debtor
     */
    async deleteDebtor(debtorId, debtorName) {
        if (!confirm(`Are you sure you want to delete ${debtorName}? This action cannot be undone.`)) {
            return;
        }
        
        try {
            const response = await fetch('api/debtors.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'delete',
                    id: debtorId,
                    csrf_token: this.csrfToken
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showToast('Debtor deleted successfully!', 'success');
                
                // Refresh data
                if (window.dashboardManager) {
                    window.dashboardManager.loadDashboardData();
                }
            } else {
                this.showToast(data.message || 'Failed to delete debtor', 'error');
            }
            
        } catch (error) {
            console.error('Delete debtor error:', error);
            this.showToast('Network error while deleting debtor', 'error');
        }
    }
    
    /**
     * Send SMS to debtor
     */
    async sendSMS(debtorId) {
        // This will be implemented when SMS functionality is added
        this.showToast('SMS functionality coming soon!', 'info');
    }
    
    /**
     * View debtor details
     */
    async viewDebtor(debtorId) {
        try {
            const response = await fetch(`api/debtors.php?action=get&id=${debtorId}`);
            const data = await response.json();
            
            if (data.success && data.debtor) {
                this.showDebtorDetailsModal(data.debtor);
            } else {
                this.showToast('Failed to load debtor details', 'error');
            }
        } catch (error) {
            console.error('View debtor error:', error);
            this.showToast('Network error while loading debtor details', 'error');
        }
    }
    
    /**
     * Show debtor details in modal
     */
    showDebtorDetailsModal(debtor) {
        // This would show a detailed view modal
        // For now, just show basic info in a toast
        const info = `${debtor.full_name} - ${debtor.phone} - $${debtor.balance}`;
        this.showToast(info, 'info');
    }
    
    /**
     * Search debtors
     */
    searchDebtors(query) {
        // This would be implemented for the debtors list page
        console.log('Searching for:', query);
    }
    
    /**
     * Filter debtors by status
     */
    filterByStatus(status) {
        // This would be implemented for the debtors list page
        console.log('Filtering by status:', status);
    }
    
    /**
     * Show alert message
     */
    showAlert(containerId, message, type = 'info') {
        const container = document.getElementById(containerId);
        if (!container) return;
        
        const alertTypes = {
            success: 'alert-success',
            error: 'alert-danger',
            warning: 'alert-warning',
            info: 'alert-info'
        };
        
        const alertClass = alertTypes[type] || 'alert-info';
        const iconTypes = {
            success: 'check-circle',
            error: 'exclamation-circle',
            warning: 'exclamation-triangle',
            info: 'info-circle'
        };
        const icon = iconTypes[type] || 'info-circle';
        
        container.innerHTML = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                <i class="fas fa-${icon} me-2"></i>${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }
    
    /**
     * Clear alerts
     */
    clearAlerts(containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = '';
        }
    }
    
    /**
     * Show toast notification
     */
    showToast(message, type = 'info') {
        if (window.dashboardManager) {
            window.dashboardManager.showToast(message, type);
        } else {
            // Fallback if dashboard manager not available
            console.log(`Toast [${type}]: ${message}`);
        }
    }
    
    /**
     * Set button loading state
     */
    setButtonLoading(button, loading) {
        if (!button) return;
        
        if (loading) {
            button.disabled = true;
            const originalText = button.innerHTML;
            button.setAttribute('data-original-text', originalText);
            button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Please wait...';
        } else {
            button.disabled = false;
            const originalText = button.getAttribute('data-original-text');
            if (originalText) {
                button.innerHTML = originalText;
            }
        }
    }
    
    /**
     * Reset form
     */
    resetForm(formId) {
        const form = document.getElementById(formId);
        if (form) {
            form.reset();
            // Clear any validation errors
            form.querySelectorAll('.is-invalid').forEach(input => {
                input.classList.remove('is-invalid');
            });
            form.querySelectorAll('.invalid-feedback').forEach(feedback => {
                feedback.remove();
            });
        }
    }
    
    /**
     * Validate debtor form
     */
    validateDebtorForm(form) {
        let isValid = true;
        const requiredFields = ['fullName', 'phone', 'debtDate', 'maturityDate', 'balance'];
        
        requiredFields.forEach(fieldName => {
            const field = form.querySelector(`[name="${fieldName}"]`);
            if (field && !field.value.trim()) {
                this.showFieldError(field, 'This field is required');
                isValid = false;
            }
        });
        
        // Validate phone number
        const phoneField = form.querySelector('[name="phone"]');
        if (phoneField && phoneField.value && !this.validatePhone(phoneField.value)) {
            this.showFieldError(phoneField, 'Please enter a valid phone number');
            isValid = false;
        }
        
        // Validate balance
        const balanceField = form.querySelector('[name="balance"]');
        if (balanceField && balanceField.value && (isNaN(balanceField.value) || parseFloat(balanceField.value) < 0)) {
            this.showFieldError(balanceField, 'Please enter a valid positive amount');
            isValid = false;
        }
        
        // Validate dates
        const debtDateField = form.querySelector('[name="debtDate"]');
        const maturityDateField = form.querySelector('[name="maturityDate"]');
        
        if (debtDateField && maturityDateField && debtDateField.value && maturityDateField.value) {
            const debtDate = new Date(debtDateField.value);
            const maturityDate = new Date(maturityDateField.value);
            
            if (maturityDate <= debtDate) {
                this.showFieldError(maturityDateField, 'Maturity date must be after debt date');
                isValid = false;
            }
        }
        
        return isValid;
    }
    
    /**
     * Show field error
     */
    showFieldError(field, message) {
        field.classList.add('is-invalid');
        
        // Remove existing error message
        const existingError = field.parentNode.querySelector('.invalid-feedback');
        if (existingError) {
            existingError.remove();
        }
        
        // Add new error message
        const errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        errorDiv.textContent = message;
        field.parentNode.appendChild(errorDiv);
    }
    
    /**
     * Validate phone number
     */
    validatePhone(phone) {
        // Basic phone validation
        const phoneRegex = /^[\+]?[0-9\-\(\)\s]{10,20}$/;
        return phoneRegex.test(phone);
    }
}

// Initialize debtor manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.debtorManager = new DebtorManager();
});

// Export for use in other scripts
window.DebtorUtils = {
    async addDebtor(debtorData) {
        return await window.debtorManager.handleAddDebtor(debtorData);
    },
    
    async editDebtor(debtorId) {
        const modal = new bootstrap.Modal(document.getElementById('editDebtorModal'));
        const success = await window.debtorManager.loadDebtorForEdit(debtorId);
        if (success) {
            modal.show();
        }
    },
    
    async deleteDebtor(debtorId, debtorName) {
        return await window.debtorManager.deleteDebtor(debtorId, debtorName);
    },
    
    async sendSMS(debtorId) {
        return await window.debtorManager.sendSMS(debtorId);
    },
    
    async viewDebtor(debtorId) {
        return await window.debtorManager.viewDebtor(debtorId);
    }
};