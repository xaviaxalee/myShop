var cartEsc = (v => String(v ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';'));
// Cart Management System
const CartManager = {
    // Add to cart
    addToCart(productId, quantity = 1, showToast = true) {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);
        
        fetch('includes/ajax.php?action=add_to_cart', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (showToast) {
                    Toast.show('Added to cart!', 'success');
                }
                updateCartCount();
                
                // Animate cart icon
                const cartIcon = document.querySelector('.fa-shopping-cart');
                if (cartIcon) {
                    cartIcon.classList.add('animate-bounce');
                    setTimeout(() => cartIcon.classList.remove('animate-bounce'), 1000);
                }
            } else {
                Toast.show(data.message || 'Failed to add to cart', 'error');
            }
        })
        .catch(error => {
            console.error('Error adding to cart:', error);
            Toast.show('Failed to add to cart', 'error');
        });
    },
    
    // Update cart item quantity
    updateQuantity(cartId, quantity) {
        const formData = new FormData();
        formData.append('cart_id', cartId);
        formData.append('quantity', quantity);
        
        fetch('includes/ajax.php?action=update_cart', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartDisplay();
                updateCartCount();
            } else {
                Toast.show(data.message || 'Failed to update cart', 'error');
            }
        })
        .catch(error => {
            console.error('Error updating cart:', error);
            Toast.show('Failed to update cart', 'error');
        });
    },
    
    // Remove from cart
    removeItem(cartId) {
        if (!confirm('Remove this item from cart?')) return;
        
        const formData = new FormData();
        formData.append('cart_id', cartId);
        
        fetch('includes/ajax.php?action=remove_from_cart', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Toast.show('Item removed from cart', 'success');
                updateCartDisplay();
                updateCartCount();
            } else {
                Toast.show(data.message || 'Failed to remove item', 'error');
            }
        })
        .catch(error => {
            console.error('Error removing from cart:', error);
            Toast.show('Failed to remove item', 'error');
        });
    },
    
    // Get cart items
    getCartItems() {
        return fetch('includes/ajax.php?action=get_cart_items')
            .then(response => response.json())
            .catch(error => {
                console.error('Error getting cart items:', error);
                return { success: false, items: [] };
            });
    }
};

// Global add to cart function
function addToCart(productId, showToast = true) {
    const quantityInput = document.getElementById('quantity');
    const quantity = quantityInput ? parseInt(quantityInput.value) : 1;
    CartManager.addToCart(productId, quantity, showToast);
}

// Buy Now - Add to cart and redirect to checkout
function buyNow(productId) {
    const quantity = parseInt(document.getElementById('quantity')?.value) || 1;
    
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);
    
    // Show loading state
    const btn = event.target.closest('button');
    const originalHTML = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
    btn.disabled = true;
    
    fetch('includes/ajax.php?action=add_to_cart', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update cart count
            updateCartCount();
            
            // Check if user is logged in
            const isLoggedIn = document.body.getAttribute('data-logged-in') === 'true';
            
            if (isLoggedIn) {
                // Redirect to checkout
                window.location.href = 'pages/checkout.php';
            } else {
                // Redirect to login then checkout
                window.location.href = 'pages/profile.php?require_login=1&redirect=checkout';
            }
        } else {
            Toast.show(data.message || 'Failed to add to cart', 'error');
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Toast.show('Something went wrong', 'error');
        btn.innerHTML = originalHTML;
        btn.disabled = false;
    });
}

// Update cart display on cart page
function updateCartDisplay() {
    const cartContainer = document.getElementById('cartItems');
    if (!cartContainer) return;
    
    CartManager.getCartItems().then(data => {
        if (data.success && data.items.length > 0) {
            displayCartItems(data.items);
        } else {
            displayEmptyCart();
        }
    });
}

// Display cart items
function displayCartItems(items) {
    const cartContainer = document.getElementById('cartItems');
    const summaryContainer = document.getElementById('cartSummary');
    
    let total = 0;
    
    const itemsHTML = items.map(item => {
        const price = item.sale_price || item.price;
        const subtotal = price * item.quantity;
        total += subtotal;
        
        return `
            <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
                <div class="flex space-x-3">
                    <img src="assets/uploads/products/${item.image}" 
                         alt="${cartEsc(item.name)}"
                         class="w-20 h-20 object-cover rounded-lg"
                         onerror="this.src='assets/uploads/products/default-product.jpg'">
                    
                    <div class="flex-1 min-w-0">
                        <h4 class="text-sm font-medium text-gray-900 line-clamp-2">${cartEsc(item.name)}</h4>
                        <p class="text-primary font-bold mt-1">₦${parseFloat(price).toLocaleString()}</p>
                        
                        <div class="flex items-center justify-between mt-2">
                            <div class="flex items-center space-x-2">
                                <button onclick="updateQuantity(${item.cart_id}, ${item.quantity - 1})" 
                                        class="w-8 h-8 bg-gray-100 hover:bg-gray-200 rounded-lg flex items-center justify-center text-sm"
                                        ${item.quantity <= 1 ? 'disabled' : ''}>
                                    <i class="fas fa-minus text-xs"></i>
                                </button>
                                <span class="text-sm font-medium w-8 text-center">${item.quantity}</span>
                                <button onclick="updateQuantity(${item.cart_id}, ${item.quantity + 1})" 
                                        class="w-8 h-8 bg-gray-100 hover:bg-gray-200 rounded-lg flex items-center justify-center text-sm">
                                    <i class="fas fa-plus text-xs"></i>
                                </button>
                            </div>
                            
                            <button onclick="removeCartItem(${item.cart_id})" 
                                    class="text-red-500 hover:text-red-700 transition">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    cartContainer.innerHTML = itemsHTML;
    
    // Update summary
    const shipping = total >= 20000 ? 0 : 1500;
    const grandTotal = total + shipping;
    
    summaryContainer.innerHTML = `
        <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-100">
            <h3 class="font-semibold text-gray-900 mb-3">Order Summary</h3>
            
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-600">Subtotal</span>
                    <span class="font-medium">₦${total.toLocaleString()}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Shipping</span>
                    <span class="font-medium ${shipping === 0 ? 'text-green-500' : ''}">
                        ${shipping === 0 ? 'Free' : '₦' + shipping.toLocaleString()}
                    </span>
                </div>
                <hr class="my-2">
                <div class="flex justify-between text-base">
                    <span class="font-semibold">Total</span>
                    <span class="font-bold text-primary">₦${grandTotal.toLocaleString()}</span>
                </div>
            </div>
        </div>
        
        <a href="pages/checkout.php" 
           class="block w-full py-3.5 bg-primary text-white text-center rounded-xl font-medium hover:bg-orange-600 transition mt-4">
            Proceed to Checkout
        </a>
    `;
}

// Display empty cart
function displayEmptyCart() {
    const cartContainer = document.getElementById('cartItems');
    const summaryContainer = document.getElementById('cartSummary');
    
    cartContainer.innerHTML = `
        <div class="text-center py-12">
            <i class="fas fa-shopping-cart text-6xl text-gray-300 mb-4"></i>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Your cart is empty</h3>
            <p class="text-sm text-gray-500 mb-4">Looks like you haven't added anything to your cart yet</p>
            <a href="./" 
               class="inline-block px-6 py-3 bg-primary text-white rounded-xl font-medium hover:bg-orange-600 transition">
                Start Shopping
            </a>
        </div>
    `;
    
    summaryContainer.innerHTML = '';
}

// Update quantity helper
function updateQuantity(cartId, quantity) {
    if (quantity < 1) return;
    CartManager.updateQuantity(cartId, quantity);
}

// Remove cart item helper
function removeCartItem(cartId) {
    CartManager.removeItem(cartId);
}

