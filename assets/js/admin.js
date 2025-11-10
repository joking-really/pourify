class AdminApp {
    constructor() {
        this.initEventListeners();
    }
    
    initEventListeners() {
        // View order details
        $(document).on('click', '.view-order', (e) => {
            const orderId = $(e.target).closest('.view-order').data('order-id');
            this.viewOrderDetails(orderId);
        });
        
        // Cancel order
        $(document).on('click', '.cancel-order', (e) => {
            const orderId = $(e.target).closest('.cancel-order').data('order-id');
            this.cancelOrder(orderId);
        });
    }
    
    viewOrderDetails(orderId) {
        $.ajax({
            url: '../api/get_order_details.php',
            method: 'POST',
            data: { order_id: orderId },
            success: (response) => {
                if (response.success) {
                    $('#orderDetailsContent').html(this.renderOrderDetails(response.data.order));
                    new bootstrap.Modal(document.getElementById('orderDetailsModal')).show();
                } else {
                    alert('Error loading order details: ' + response.message);
                }
            }
        });
    }
    
    renderOrderDetails(order) {
        return `
            <div class="row">
                <div class="col-md-6">
                    <h6>Order Information</h6>
                    <p><strong>Order ID:</strong> #${order.id}</p>
                    <p><strong>Quantity:</strong> ${order.quantity} bottles</p>
                    <p><strong>Filter Plant:</strong> ${order.filter_plant}</p>
                    <p><strong>Colony:</strong> ${order.colony}</p>
                    <p><strong>Status:</strong> <span class="badge ${this.getStatusBadgeClass(order.status)}">${order.status}</span></p>
                </div>
                <div class="col-md-6">
                    <h6>Timeline</h6>
                    <p><strong>Created:</strong> ${new Date(order.created_at).toLocaleString()}</p>
                    ${order.accepted_at ? `<p><strong>Accepted:</strong> ${new Date(order.accepted_at).toLocaleString()}</p>` : ''}
                    ${order.completed_at ? `<p><strong>Completed:</strong> ${new Date(order.completed_at).toLocaleString()}</p>` : ''}
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-md-6">
                    <h6>Customer Information</h6>
                    <p><strong>Name:</strong> ${order.customer_name}</p>
                    <p><strong>Phone:</strong> ${order.customer_phone}</p>
                    <p><strong>Address:</strong> ${order.address}</p>
                </div>
                <div class="col-md-6">
                    <h6>Delivery Information</h6>
                    ${order.delivery_boy_name ? `
                        <p><strong>Delivery Boy:</strong> ${order.delivery_boy_name}</p>
                        <p><strong>Phone:</strong> ${order.delivery_boy_phone}</p>
                    ` : '<p class="text-muted">Not assigned yet</p>'}
                </div>
            </div>
        `;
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
    
    cancelOrder(orderId) {
        if (confirm('Are you sure you want to cancel this order?')) {
            $.ajax({
                url: '../api/cancel_order.php',
                method: 'POST',
                data: { order_id: orderId, admin_cancel: true },
                success: (response) => {
                    if (response.success) {
                        this.showToast('Success', 'Order cancelled successfully', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        this.showToast('Error', response.message, 'error');
                    }
                },
                error: () => {
                    this.showToast('Error', 'Network error occurred', 'error');
                }
            });
        }
    }
    
    showToast(title, message, type) {
        const bgColor = type === 'success' ? 'bg-success' : 'bg-danger';
        const toast = `
            <div class="toast align-items-center text-white ${bgColor} border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <strong>${title}:</strong> ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;
        
        if (!$('#toastContainer').length) {
            $('body').append('<div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3"></div>');
        }
        
        const $toast = $(toast);
        $('#toastContainer').append($toast);
        const bsToast = new bootstrap.Toast($toast[0]);
        bsToast.show();
        
        $toast.on('hidden.bs.toast', function() {
            $(this).remove();
        });
    }
    
    capitalizeFirst(string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    }
}

// Initialize the application when document is ready
$(document).ready(function() {
    new AdminApp();
});
