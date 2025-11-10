class DeliveryApp {
    constructor() {
        this.initEventListeners();
        this.loadPerformanceStats();
        this.startOrderPolling();
        this.startNotificationPolling();
        this.showColonyInfo();
    }
    
    initEventListeners() {
        // Availability toggle
        $('#availabilityToggle').on('change', (e) => {
            this.updateAvailability(e.target.checked);
        });
        
        // Accept order buttons
        $(document).on('click', '.accept-order', (e) => {
            const orderId = $(e.target).closest('.accept-order').data('order-id');
            this.acceptOrder(orderId, e.target);
        });
        
        // Complete order buttons
        $(document).on('click', '.complete-order', (e) => {
            const orderId = $(e.target).closest('.complete-order').data('order-id');
            this.completeOrder(orderId, e.target);
        });
    }
    
    showColonyInfo() {
        // This would show which colonies the delivery boy is assigned to
        console.log('Delivery boy colonies loaded');
    }
    
    updateAvailability(isAvailable) {
        $.ajax({
            url: '../api/update_availability.php',
            method: 'POST',
            data: {
                is_available: isAvailable ? 1 : 0
            },
            success: (response) => {
                if (response.success) {
                    this.showToast(
                        'Availability Updated', 
                        `You are now ${isAvailable ? 'available' : 'unavailable'} for deliveries`,
                        'success'
                    );
                    
                    // Reload available orders when availability changes
                    if (isAvailable) {
                        setTimeout(() => location.reload(), 1000);
                    }
                } else {
                    this.showToast('Error', response.message, 'error');
                    // Revert toggle
                    $('#availabilityToggle').prop('checked', !isAvailable);
                }
            },
            error: () => {
                this.showToast('Error', 'Network error occurred', 'error');
                $('#availabilityToggle').prop('checked', !isAvailable);
            }
        });
    }
    
    acceptOrder(orderId, button) {
        $(button).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Accepting...');
        
        $.ajax({
            url: '../api/accept_order.php',
            method: 'POST',
            data: {
                order_id: orderId
            },
            success: (response) => {
                if (response.success) {
                    this.showToast('Success', response.message, 'success');
                    // Reload the page to update both lists
                    setTimeout(() => location.reload(), 1000);
                } else {
                    this.showToast('Error', response.message, 'error');
                    $(button).prop('disabled', false).html('<i class="fas fa-handshake"></i> Accept Order');
                }
            },
            error: () => {
                this.showToast('Error', 'Network error occurred', 'error');
                $(button).prop('disabled', false).html('<i class="fas fa-handshake"></i> Accept Order');
            }
        });
    }
    
    completeOrder(orderId, button) {
        $(button).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Completing...');
        
        $.ajax({
            url: '../api/complete_order.php',
            method: 'POST',
            data: {
                order_id: orderId
            },
            success: (response) => {
                if (response.success) {
                    this.showToast('Success', response.message, 'success');
                    // Reload the page to update both lists
                    setTimeout(() => location.reload(), 1000);
                } else {
                    this.showToast('Error', response.message, 'error');
                    $(button).prop('disabled', false).html('<i class="fas fa-check"></i> Mark Completed');
                }
            },
            error: () => {
                this.showToast('Error', 'Network error occurred', 'error');
                $(button).prop('disabled', false).html('<i class="fas fa-check"></i> Mark Completed');
            }
        });
    }
    
    loadPerformanceStats() {
        $.ajax({
            url: '../api/get_performance_stats.php',
            method: 'GET',
            success: (response) => {
                if (response.success) {
                    $('#todayOrders').text(response.data.today_orders);
                    $('#completedOrders').text(response.data.completed_orders);
                    $('#pendingOrders').text(response.data.pending_orders);
                    $('#totalEarnings').text('$' + response.data.total_earnings);
                }
            }
        });
    }
    
    startOrderPolling() {
        // Poll for new orders every 15 seconds
        setInterval(() => {
            this.checkForNewOrders();
        }, 15000);
    }
    
    checkForNewOrders() {
        // Instead of full page reload, we could AJAX refresh just the available orders section
        $.ajax({
            url: '../api/get_available_orders.php',
            method: 'GET',
            success: (response) => {
                if (response.success) {
                    this.updateAvailableOrdersList(response.data.orders);
                }
            }
        });
    }
    
    updateAvailableOrdersList(orders) {
        // This would dynamically update the available orders list without page reload
        console.log('New orders available:', orders);
        // For now, we'll just show a notification
        if (orders && orders.length > 0) {
            this.showToast('New Orders', `You have ${orders.length} new order(s) available`, 'info');
        }
    }
    
    startNotificationPolling() {
        // Poll for notifications every 30 seconds
        setInterval(() => {
            this.checkNotifications();
        }, 30000);
    }
    
    checkNotifications() {
        $.ajax({
            url: '../api/get_notifications.php',
            method: 'GET',
            success: (response) => {
                if (response.success && response.data.notifications.length > 0) {
                    const unread = response.data.notifications.filter(n => !n.is_read);
                    if (unread.length > 0) {
                        unread.forEach(notification => {
                            this.showToast(notification.title, notification.message, 'info');
                        });
                    }
                }
            }
        });
    }
    
    showToast(title, message, type = 'info') {
        $('#toastTitle').text(title);
        $('#toastMessage').text(message);
        
        // Add type-based styling
        const toast = document.getElementById('liveToast');
        toast.className = `toast ${type}`;
        
        const bootstrapToast = new bootstrap.Toast(toast);
        bootstrapToast.show();
    }
}

// Initialize the application when document is ready
$(document).ready(function() {
    new DeliveryApp();
});