/**
 * Dashboard JavaScript
 * Handles dashboard statistics, charts, and interactions
 */

class DashboardManager {
    constructor() {
        this.csrfToken = null;
        this.init();
    }
    
    async init() {
        await this.getCSRFToken();
        this.loadDashboardData();
        this.bindEvents();
        this.setupAutoRefresh();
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
     * Load all dashboard data
     */
    async loadDashboardData() {
        await Promise.all([
            this.loadStatistics(),
            this.loadOverdueDebtors(),
            this.loadDebtorsDueToday(),
            this.loadSMSStats()
        ]);
    }
    
    /**
     * Load dashboard statistics
     */
    async loadStatistics() {
        try {
            const response = await fetch('api/dashboard.php?action=stats');
            const data = await response.json();
            
            if (data.success && data.stats) {
                const stats = data.stats;
                
                // Update stat cards
                document.getElementById('totalDebtors').textContent = stats.total_debtors || 0;
                document.getElementById('overdueCount').textContent = stats.overdue_count || 0;
                document.getElementById('dueTodayCount').textContent = stats.due_today_count || 0;
                document.getElementById('totalOutstanding').textContent = 
                    this.formatCurrency(stats.total_outstanding || 0);
                
                // Add animation to stat cards
                this.animateStatCards();
            }
        } catch (error) {
            console.error('Error loading statistics:', error);
        }
    }
    
    /**
     * Load overdue debtors for the table
     */
    async loadOverdueDebtors() {
        try {
            const response = await fetch('api/dashboard.php?action=overdue_debtors&limit=5');
            const data = await response.json();
            
            if (data.success) {
                this.renderOverdueDebtorsTable(data.debtors);
            }
        } catch (error) {
            console.error('Error loading overdue debtors:', error);
            this.showTableError('overdueDebtorsTable', 'Failed to load overdue debtors');
        }
    }
    
    /**
     * Load debtors due today
     */
    async loadDebtorsDueToday() {
        try {
            const response = await fetch('api/dashboard.php?action=due_today');
            const data = await response.json();
            
            if (data.success) {
                this.renderDebtorsDueToday(data.debtors);
            }
        } catch (error) {
            console.error('Error loading debtors due today:', error);
        }
    }
    
    /**
     * Load SMS statistics
     */
    async loadSMSStats() {
        try {
            const response = await fetch('api/dashboard.php?action=sms_stats');
            const data = await response.json();
            
            if (data.success && data.today) {
                document.getElementById('smsSentToday').textContent = data.today.successful || 0;
                document.getElementById('smsFailedToday').textContent = data.today.failed || 0;
            }
        } catch (error) {
            console.error('Error loading SMS stats:', error);
        }
    }
    
    /**
     * Render overdue debtors table
     */
    renderOverdueDebtorsTable(debtors) {
        const tbody = document.querySelector('#overdueDebtorsTable tbody');
        
        if (!debtors || debtors.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-muted">
                        <i class="fas fa-check-circle me-2"></i>No overdue debtors
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = debtors.map(debtor => `
            <tr>
                <td>
                    <strong>${this.escapeHtml(debtor.full_name)}</strong>
                </td>
                <td>
                    <a href="tel:${debtor.phone}" class="text-decoration-none">
                        <i class="fas fa-phone me-1"></i>${this.escapeHtml(debtor.phone)}
                    </a>
                </td>
                <td>
                    <span class="text-danger fw-bold">
                        ${this.formatCurrency(debtor.balance)}
                    </span>
                </td>
                <td>
                    <span class="badge status-overdue">
                        ${debtor.days_overdue} days
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn btn-sm btn-primary" onclick="window.debtorManager?.sendSMS(${debtor.id})" title="Send SMS">
                            <i class="fas fa-sms"></i>
                        </button>
                        <button class="btn btn-sm btn-info" onclick="window.debtorManager?.viewDebtor(${debtor.id})" title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }
    
    /**
     * Render debtors due today
     */
    renderDebtorsDueToday(debtors) {
        const container = document.getElementById('dueTodayList');
        
        if (!debtors || debtors.length === 0) {
            container.innerHTML = `
                <div class="text-center text-muted">
                    <i class="fas fa-calendar-check me-2"></i>
                    No debts due today
                </div>
            `;
            return;
        }
        
        container.innerHTML = debtors.map(debtor => `
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div>
                    <div class="fw-bold">${this.escapeHtml(debtor.full_name)}</div>
                    <small class="text-muted">${this.escapeHtml(debtor.phone)}</small>
                </div>
                <div class="text-end">
                    <div class="fw-bold text-warning">${this.formatCurrency(debtor.balance)}</div>
                    <button class="btn btn-sm btn-outline-primary mt-1" onclick="window.debtorManager?.sendSMS(${debtor.id})">
                        <i class="fas fa-sms me-1"></i>SMS
                    </button>
                </div>
            </div>
        `).join('');
    }
    
    /**
     * Show table error
     */
    showTableError(tableId, message) {
        const tbody = document.querySelector(`#${tableId} tbody`);
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>${message}
                    </td>
                </tr>
            `;
        }
    }
    
    /**
     * Animate stat cards
     */
    animateStatCards() {
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(element => {
            element.classList.add('fade-in');
        });
    }
    
    /**
     * Bind event listeners
     */
    bindEvents() {
        // Refresh button
        document.addEventListener('click', (e) => {
            if (e.target.id === 'refreshDashboard' || e.target.closest('#refreshDashboard')) {
                e.preventDefault();
                this.refreshDashboard();
            }
        });
        
        // Quick action buttons
        document.getElementById('sendBulkSMSBtn')?.addEventListener('click', () => {
            this.showBulkSMSModal();
        });
        
        document.getElementById('generateReportBtn')?.addEventListener('click', () => {
            this.generateReport();
        });
        
        // Auto-refresh toggle
        const autoRefreshToggle = document.getElementById('autoRefreshToggle');
        if (autoRefreshToggle) {
            autoRefreshToggle.addEventListener('change', (e) => {
                if (e.target.checked) {
                    this.setupAutoRefresh();
                } else {
                    this.clearAutoRefresh();
                }
            });
        }
    }
    
    /**
     * Refresh dashboard data
     */
    async refreshDashboard() {
        const refreshBtn = document.getElementById('refreshDashboard');
        if (refreshBtn) {
            const originalContent = refreshBtn.innerHTML;
            refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            refreshBtn.disabled = true;
        }
        
        try {
            await this.loadDashboardData();
            this.showToast('Dashboard refreshed successfully!', 'success');
        } catch (error) {
            this.showToast('Failed to refresh dashboard', 'error');
        } finally {
            if (refreshBtn) {
                refreshBtn.innerHTML = originalContent || '<i class="fas fa-sync-alt"></i>';
                refreshBtn.disabled = false;
            }
        }
    }
    
    /**
     * Setup auto-refresh
     */
    setupAutoRefresh() {
        this.clearAutoRefresh();
        this.autoRefreshInterval = setInterval(() => {
            this.loadDashboardData();
        }, 60000); // Refresh every minute
    }
    
    /**
     * Clear auto-refresh
     */
    clearAutoRefresh() {
        if (this.autoRefreshInterval) {
            clearInterval(this.autoRefreshInterval);
            this.autoRefreshInterval = null;
        }
    }
    
    /**
     * Show bulk SMS modal
     */
    showBulkSMSModal() {
        // This will be implemented when SMS functionality is added
        this.showToast('Bulk SMS feature coming soon!', 'info');
    }
    
    /**
     * Generate report
     */
    generateReport() {
        // This will be implemented when report functionality is added
        this.showToast('Report generation feature coming soon!', 'info');
    }
    
    /**
     * Show toast notification
     */
    showToast(message, type = 'info') {
        const toastContainer = document.getElementById('toastContainer');
        if (!toastContainer) return;
        
        const toastId = 'toast-' + Date.now();
        const toastTypes = {
            success: { class: 'bg-success', icon: 'check-circle' },
            error: { class: 'bg-danger', icon: 'exclamation-circle' },
            warning: { class: 'bg-warning', icon: 'exclamation-triangle' },
            info: { class: 'bg-info', icon: 'info-circle' }
        };
        
        const toastType = toastTypes[type] || toastTypes.info;
        
        const toastHtml = `
            <div class="toast align-items-center text-white ${toastType.class} border-0" id="${toastId}" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas fa-${toastType.icon} me-2"></i>${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;
        
        toastContainer.insertAdjacentHTML('beforeend', toastHtml);
        
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement, { autohide: true, delay: 5000 });
        toast.show();
        
        // Remove toast element after it's hidden
        toastElement.addEventListener('hidden.bs.toast', () => {
            toastElement.remove();
        });
    }
    
    /**
     * Format currency
     */
    formatCurrency(amount) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD'
        }).format(amount || 0);
    }
    
    /**
     * Escape HTML
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialize dashboard manager when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.dashboardManager = new DashboardManager();
});

// Export for use in other scripts
window.DashboardUtils = {
    formatCurrency(amount) {
        return window.dashboardManager.formatCurrency(amount);
    },
    
    showToast(message, type) {
        window.dashboardManager.showToast(message, type);
    },
    
    refreshDashboard() {
        return window.dashboardManager.refreshDashboard();
    }
};