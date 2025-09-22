// Enhanced Order.js with Working Cart Badge

// Cart state management
let cart = {
    items: JSON.parse(sessionStorage.getItem('cart')) || [],
    
    addItem: function(item) {
        const existingItem = this.items.find(i => i.id === item.id);
        if (existingItem) {
            existingItem.quantity++;
        } else {
            this.items.push(item);
        }
        this.save();
    },
    
    updateItem: function(itemId, action) {
        const item = this.items.find(i => i.id === itemId);
        if (item) {
            if (action === 'increase') {
                item.quantity++;
            } else {
                item.quantity = Math.max(1, item.quantity - 1);
            }
            this.save();
        }
    },
    
    removeItem: function(itemId) {
        this.items = this.items.filter(item => item.id !== itemId);
        this.save();
    },
    
    clear: function() {
        this.items = [];
        this.save();
    },
    
    getTotalItems: function() {
        return this.items.reduce((sum, item) => sum + item.quantity, 0);
    },
    
    getSubtotal: function() {
        return this.items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    },
    
    getTax: function() {
        return this.getSubtotal() * 0.08;
    },
    
    getTotal: function() {
        return this.getSubtotal() + this.getTax();
    },
    
    save: function() {
        sessionStorage.setItem('cart', JSON.stringify(this.items));
        updateCartDisplay();
    }
};

// DOM Elements
const elements = {
    menuFilters: document.getElementById('menu-filters'),
    menuContainer: document.getElementById('menu-items-container'),
    cartItemsContainer: document.getElementById('order-cart-items'),
    emptyCartElement: document.getElementById('order-empty-cart'),
    itemCountElement: document.getElementById('item-count'),
    subtotalElement: document.getElementById('order-subtotal'),
    taxElement: document.getElementById('order-tax'),
    totalElement: document.getElementById('order-total'),
    checkoutButton: document.getElementById('checkout-button'),
    cartBadge: document.getElementById('cart-badge')
};

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    setupMenuFilters();
    setupAddToCartButtons();
    updateCartDisplay();
    setupCheckoutButton();
    setupCheckoutModal();
});

// Menu Filtering
function setupMenuFilters() {
    if (!elements.menuFilters) return;
    
    elements.menuFilters.querySelectorAll('.menu-filter').forEach(button => {
        button.addEventListener('click', function() {
            // Update active button
            elements.menuFilters.querySelectorAll('.menu-filter').forEach(btn => {
                btn.classList.remove('active', 'bg-accent', 'text-white');
                btn.classList.add('hover:bg-brown/10');
            });
            this.classList.add('active', 'bg-accent', 'text-white');
            this.classList.remove('hover:bg-brown/10');
            
            // Filter items
            const category = this.dataset.category;
            elements.menuContainer.querySelectorAll('.menu-item').forEach(item => {
                const showItem = category === 'all' || item.dataset.category === category;
                item.style.display = showItem ? 'block' : 'none';
            });
        });
    });
}

// Add to Cart Functionality
function setupAddToCartButtons() {
    document.addEventListener('click', function(e) {
        // Handle add to cart button clicks
        if (e.target.classList.contains('add-to-cart') || e.target.closest('.add-to-cart')) {
            const button = e.target.classList.contains('add-to-cart') ? e.target : e.target.closest('.add-to-cart');
            const item = {
                id: button.dataset.id,
                name: button.dataset.name,
                price: parseFloat(button.dataset.price),
                image: button.dataset.image,
                quantity: 1
            };
            
            cart.addItem(item);
            showToast(`${item.name} added to cart`, 'success');
            
            // Button animation
            animateAddToCartButton(button);
        }
        
        // Handle quantity changes
        if (e.target.classList.contains('quantity-update') || e.target.closest('.quantity-update')) {
            const button = e.target.classList.contains('quantity-update') ? e.target : e.target.closest('.quantity-update');
            const itemId = button.closest('.cart-item').dataset.id;
            const action = button.classList.contains('increase') ? 'increase' : 'decrease';
            cart.updateItem(itemId, action);
        }
        
        // Handle item removal
        if (e.target.classList.contains('remove-item') || e.target.closest('.remove-item')) {
            const button = e.target.classList.contains('remove-item') ? e.target : e.target.closest('.remove-item');
            const itemId = button.closest('.cart-item').dataset.id;
            cart.removeItem(itemId);
            showToast('Item removed from cart', 'info');
        }
    });
}

// Button Animation
function animateAddToCartButton(button) {
    const buttonText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-check mr-2"></i> Added';
    button.classList.add('bg-green-500', 'text-white');
    setTimeout(() => {
        button.innerHTML = buttonText;
        button.classList.remove('bg-green-500', 'text-white');
    }, 2000);
}

// Update Cart Display
function updateCartDisplay() {
    const totalItems = cart.getTotalItems();
    
    // Update cart badge
    if (elements.cartBadge) {
        if (totalItems > 0) {
            elements.cartBadge.textContent = totalItems;
            elements.cartBadge.classList.remove('hidden');
        } else {
            elements.cartBadge.classList.add('hidden');
        }
    }
    
    // Update cart count
    elements.itemCountElement.textContent = `${totalItems} ${totalItems === 1 ? 'item' : 'items'}`;
    
    // Update cart items
    if (cart.items.length === 0) {
        elements.emptyCartElement.style.display = 'block';
        elements.cartItemsContainer.innerHTML = '';
        elements.checkoutButton.disabled = true;
    } else {
        elements.emptyCartElement.style.display = 'none';
        elements.cartItemsContainer.innerHTML = cart.items.map(item => `
            <div class="cart-item flex items-start py-4 border-b border-brown/10" data-id="${item.id}">
                <img src="${item.image}" alt="${item.name}" class="w-16 h-16 object-cover rounded-md mr-4">
                <div class="flex-1">
                    <h3 class="font-medium text-dark-brown">${item.name}</h3>
                    <p class="text-sm text-brown/80">$${item.price.toFixed(2)} each</p>
                    <div class="flex items-center mt-2">
                        <button class="quantity-update decrease w-6 h-6 flex items-center justify-center border border-brown/30 rounded-l-md text-brown hover:bg-brown/10">
                            −
                        </button>
                        <span class="quantity-display w-8 h-6 flex items-center justify-center border-t border-b border-brown/30 text-sm">
                            ${item.quantity}
                        </span>
                        <button class="quantity-update increase w-6 h-6 flex items-center justify-center border border-brown/30 rounded-r-md text-brown hover:bg-brown/10">
                            +
                        </button>
                        <span class="ml-auto font-medium text-dark-brown">$${(item.price * item.quantity).toFixed(2)}</span>
                    </div>
                </div>
                <button class="remove-item ml-4 text-brown/50 hover:text-red-500 transition-colors">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `).join('');
        elements.checkoutButton.disabled = false;
    }
    
    // Update totals
    elements.subtotalElement.textContent = `$${cart.getSubtotal().toFixed(2)}`;
    elements.taxElement.textContent = `$${cart.getTax().toFixed(2)}`;
    elements.totalElement.textContent = `$${cart.getTotal().toFixed(2)}`;
}

// Checkout Button Setup
function setupCheckoutButton() {
    if (!elements.checkoutButton) return;
    
    elements.checkoutButton.addEventListener('click', function(e) {
        e.preventDefault();
        
        if (cart.items.length === 0) {
            showToast('Your cart is empty', 'error');
            return;
        }
        
        showCheckoutModal();
    });
}

// Checkout Modal Functions
function setupCheckoutModal() {
    const checkoutModal = document.getElementById('checkout-modal');
    const proceedToPaymentBtn = document.getElementById('proceed-to-payment');
    const backToReviewBtn = document.getElementById('back-to-review');
    const checkoutForm = document.getElementById('checkout-form');

    // Show modal with order review
    window.showCheckoutModal = function() {
        // Populate order review
        const reviewItemsContainer = document.getElementById('order-review-items');
        reviewItemsContainer.innerHTML = cart.items.map(item => `
            <div class="flex justify-between py-3 border-b border-brown/10">
                <div>
                    <span class="font-medium">${item.quantity} × ${item.name}</span>
                    ${item.quantity > 1 ? `<span class="text-sm text-brown/60">($${item.price.toFixed(2)} each)</span>` : ''}
                </div>
                <span class="font-medium">$${(item.price * item.quantity).toFixed(2)}</span>
            </div>
        `).join('');
        
        // Update review totals
        document.getElementById('review-subtotal').textContent = `$${cart.getSubtotal().toFixed(2)}`;
        document.getElementById('review-tax').textContent = `$${cart.getTax().toFixed(2)}`;
        document.getElementById('review-total').textContent = `$${cart.getTotal().toFixed(2)}`;
        
        // Show step 1
        document.getElementById('checkout-step-1').classList.remove('hidden');
        document.getElementById('checkout-step-2').classList.add('hidden');
        
        // Show modal
        checkoutModal.classList.remove('hidden');
    };

    // Hide modal
    window.hideCheckoutModal = function() {
        checkoutModal.classList.add('hidden');
    };

    // Proceed to payment step
    if (proceedToPaymentBtn) {
        proceedToPaymentBtn.addEventListener('click', function() {
            document.getElementById('checkout-step-1').classList.add('hidden');
            document.getElementById('checkout-step-2').classList.remove('hidden');
        });
    }

    // Back to review step
    if (backToReviewBtn) {
        backToReviewBtn.addEventListener('click', function() {
            document.getElementById('checkout-step-2').classList.add('hidden');
            document.getElementById('checkout-step-1').classList.remove('hidden');
        });
    }

    // Form submission
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            e.preventDefault();
            placeOrder();
        });
    }

    // Close modal when clicking outside
    checkoutModal.addEventListener('click', function(e) {
        if (e.target === checkoutModal) {
            hideCheckoutModal();
        }
    });
}

// Place order function
function placeOrder() {
    const checkoutInfo = {
        paymentMethod: document.getElementById('payment-method').value,
        deliveryAddress: document.getElementById('delivery-address').value,
        contactNumber: document.getElementById('contact-number').value,
        specialInstructions: document.getElementById('special-instructions').value,
        items: cart.items.map(item => ({
            id: item.id,
            quantity: item.quantity,
            name: item.name,
            price: item.price
        })),
        subtotal: cart.getSubtotal(),
        tax: cart.getTax(),
        total: cart.getTotal()
    };

    // Show loading state
    const submitBtn = document.querySelector('#checkout-form button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing...';

    fetch('process_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(checkoutInfo)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            cart.clear();
            showToast('Order placed successfully!', 'success');
            setTimeout(() => {
                window.location.href = `order_confirmation.php?order_id=${data.order_id}`;
            }, 1500);
        } else {
            showToast(data.message || 'Order failed', 'error');
        }
    })
    .catch(error => {
        showToast('Order processing error', 'error');
        console.error('Error:', error);
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Place Order';
    });
}

// Toast Notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        warning: 'bg-yellow-500',
        info: 'bg-blue-500'
    };
    
    toast.className = `fixed bottom-6 right-6 px-6 py-3 rounded-xl text-white shadow-lg transform translate-y-10 opacity-0 transition-all duration-300 ${colors[type]}`;
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'} mr-2"></i>
            <span>${message}</span>
        </div>
    `;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
    }, 10);
    
    setTimeout(() => {
        toast.style.transform = 'translateY(10px)';
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}