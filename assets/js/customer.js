class CustomerApp {
    constructor() {
        this.initEventListeners();
        this.loadCurrentOrder();
        this.loadRecentOrders();
        this.startOrderPolling();
        this.startNotificationPolling();
    }
    
    initEventListeners() {
        // Order form submission
        $('#orderForm').on('submit', (e) => {
            e.preventDefault();
            this.placeOrder();
        });
    }
    
    placeOrder() {
        const quantity = $('#quantity').val();
        const filterPlant = $('#filterPlant').val();
        const button = $('#placeOrderBtn');
        
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Placing Order...');
        
        $.ajax({
            url: '../api/place_order.php',
            method: 'POST',
            data: {
                quantity: quantity,
                filter_plant: filterPlant
            },
            success: (response) => {
                if (response.success) {
                    this.showToast('Success', response.message, 'success');
                    this.loadCurrentOrder();
                    this.loadRecentOrders();
                } else {
                    this.showToast('Error', response.message, 'error');
                }
            },
            error: () => {
                this.showToast('Error', 'Network error occurred', 'error');
            },
            complete: () => {
                button.prop('disabled', false).html('<i class="fas fa-tint"></i> Place Order');
            }
        });
    }
    
    loadCurrentOrder() {
        $.ajax({
            url: '../api/get_current_order.php',
            method: 'GET',
            success: (response) => {
                if (response.success) {
                    $('#currentOrderStatus').html(this.renderOrderStatus(response.data.order));
                }
            }
        });
    }
    
    loadRecentOrders() {
        $.ajax({
            url: '../api/get_recent_orders.php',
            method: 'GET',
            success: (response) => {
                if (response.success) {
                    $('#recentOrdersTable tbody').html(this.renderRecentOrders(response.data.orders));
                }
            }
        });
    }
    
    renderOrderStatus(order) {
        if (!order) {
            return `
                <div class="text-center text-muted">
                    <i class="fas fa-inbox fa-3x mb-3"></i>
                    <p>No active orders</p>
                </div>
            `;
        }
        
        const statusBadges = {
            'pending': 'bg-warning',
            'accepted': 'bg-info',
            'completed': 'bg-success',
            'cancelled': 'bg-danger'
        };
        
        let deliveryBoyInfo = '';
        if (order.status === 'accepted' && order.delivery_boy_name) {
            deliveryBoyInfo = `<p class="mb-0"><strong>Delivery Boy:</strong> ${order.delivery_boy_name}</p>`;
        }
        
        return `
            <div class="order-status">
                <h6>Order #${order.id}</h6>
                <p class="mb-1"><strong>Quantity:</strong> ${order.quantity} bottles</p>
                <p class="mb-1"><strong>Status:</strong> 
                    <span class="badge ${statusBadges[order.status]}">${this.capitalizeFirst(order.status)}</span>
                </p>
                <p class="mb-1"><strong>Planted At:</strong> ${new Date(order.created_at).toLocaleString()}</p>
                ${deliveryBoyInfo}
            </div>
        `;
    }
    
    renderRecentOrders(orders) {
        if (!orders.length) {
            return '<tr><td colspan="5" class="text-center text-muted">No orders found</td></tr>';
        }
        
        return orders.map(order => `
            <tr>
                <td>#${order.id}</td>
                <td>${order.quantity} bottles</td>
                <td>${order.filter_plant}</td>
                <td>
                    <span class="badge ${this.getStatusBadgeClass(order.status)}">
                        ${this.capitalizeFirst(order.status)}
                    </span>
                </td>
                <td>${new Date(order.created_at).toLocaleString()}</td>
            </tr>
        `).join('');
    }
    
    getStatusBadgeClass(status) {
        const badges = {
            'pending': 'bg-warning',
            'accepted': 'bg-info',
            'completed': 'bg-success',
            'cancelled': 'bg-danger'
        };
        return badges[status] || 'bg-secondary';
    }
    
    capitalizeFirst(string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    }
    
    startOrderPolling() {
        // Poll for order status updates every 10 seconds
        setInterval(() => {
            this.loadCurrentOrder();
        }, 10000);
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
                        this.showToast(unread[0].title, unread[0].message, 'info');
                    }
                }
            }
        });
    }
    
    showToast(title, message, type = 'info') {
        $('#toastTitle').text(title);
        $('#toastMessage').text(message);
        
        const toast = new bootstrap.Toast(document.getElementById('liveToast'));
        toast.show();
    }
}

// Initialize the application when document is ready
$(document).ready(function() {
    new CustomerApp();
});