// Toast Notification System
class Toast {
    static show(message, type = 'success') {
        const toast = document.getElementById('toast');
        const icon = toast.querySelector('i');
        const messageEl = toast.querySelector('span');
        
        // Update icon and message
        icon.className = type === 'success' ? 'fas fa-check-circle text-green-400' : 'fas fa-exclamation-circle text-red-400';
        messageEl.textContent = message;
        
        // Show toast
        toast.classList.add('toast-show');
        
        // Hide after 3 seconds
        setTimeout(() => {
            toast.classList.remove('toast-show');
        }, 3000);
    }
}


// Loading Skeleton
function showSkeleton(container, count = 6) {
    const skeletonHTML = `
        <div class="skeleton rounded-xl" style="height: 200px;"></div>
    `;
    
    container.innerHTML = skeletonHTML.repeat(count);
}

// Debounce function for search
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        Toast.show('Copied to clipboard!');
    });
}

// Format currency
function formatCurrency(amount) {
    return '₦' + parseFloat(amount).toLocaleString('en-NG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    // Add touch feedback to all buttons
    document.querySelectorAll('button, .btn, [role="button"]').forEach(btn => {
        btn.addEventListener('touchstart', function() {
            this.style.transform = 'scale(0.95)';
        });
        
        btn.addEventListener('touchend', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Update cart count
    updateCartCount();
});

// Update cart count in navigation
function updateCartCount() {
    fetch('includes/ajax.php?action=get_cart_count')
        .then(response => response.json())
        .then(data => {
            const cartCount = document.querySelector('.cart-count');
            if (cartCount) {
                if (data.count > 0) {
                    cartCount.textContent = data.count;
                    cartCount.style.display = 'flex';
                } else {
                    cartCount.style.display = 'none';
                }
            }
        })
        .catch(error => console.error('Error updating cart count:', error));
}