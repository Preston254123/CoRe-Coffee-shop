// ===== Global Variables =====
let cart = []; // Shopping cart array
let currentTestimonial = 0; // For testimonials slider

// ===== Page Navigation =====
function showPage(pageId) {
    // Handle shorthand page names
    const pageMap = {
        'login': 'login-page',
        'signup': 'signup-page',
        'order': 'order-page',
        'home': 'home-page'
    };
    
    const fullPageId = pageMap[pageId] || pageId;
    
    // Hide all pages
    document.querySelectorAll('.page').forEach(page => {
        page.classList.add('hidden');
        page.classList.remove('active');
    });
    
    // Show the selected page
    const pageElement = document.getElementById(fullPageId);
    if (pageElement) {
        pageElement.classList.remove('hidden');
        pageElement.classList.add('active');
        window.scrollTo(0, 0);
        
        // Update URL without reloading
        const newUrl = pageId === 'home' 
            ? window.location.pathname 
            : `${window.location.pathname}?show=${pageId}`;
        history.pushState({ pageId }, '', newUrl);
    }
}

// ===== Initialize Page Based on URL =====
function initializePageFromURL() {
    const urlParams = new URLSearchParams(window.location.search);
    const showParam = urlParams.get('show');
    
    if (showParam && ['login', 'signup', 'order'].includes(showParam)) {
        showPage(showParam);
    } else {
        showPage('home');
    }
}

// ===== Setup Navigation Handlers =====
function setupNavigationHandlers() {
    // Handle login/signup buttons
    document.addEventListener('click', function(e) {
        const link = e.target.closest('a');
        if (!link) return;
        
        const href = link.getAttribute('href');
        if (href.includes('show=login')) {
            e.preventDefault();
            showPage('login');
        } else if (href.includes('show=signup')) {
            e.preventDefault();
            showPage('signup');
        }
    });
    
    // Handle back to home buttons
    document.querySelectorAll('[onclick*="showPage(\'home\'"]').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            showPage('home');
        });
    });
    
    // Handle browser back/forward buttons
    window.addEventListener('popstate', function(event) {
        if (event.state && event.state.pageId) {
            showPage(event.state.pageId);
        } else {
            showPage('home');
        }
    });
}

// ===== Mobile Menu Setup =====
function setupMobileMenu() {
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    
    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', function() {
            mobileMenu.classList.toggle('hidden');
            this.querySelector('i').classList.toggle('fa-bars');
            this.querySelector('i').classList.toggle('fa-times');
        });
    }
}

// ===== Page Initialization =====
document.addEventListener('DOMContentLoaded', function() {
    // Set up navigation first
    setupNavigationHandlers();
    
    // Initialize the page based on URL
    initializePageFromURL();
    
    // Set up mobile menu toggle
    setupMobileMenu();
    
    // Initialize menu system
    setupMenuSystem();
    
    // Initialize testimonials slider
    setupTestimonials();
    
    // Set current year in footer
    document.getElementById('current-year').textContent = new Date().getFullYear();
    
    // Set up form submissions
    setupFormHandlers();
    
    // Initialize smooth scrolling
    setupSmoothScrolling();
});

// ===== Menu System =====
function setupMenuSystem() {
    // Filter buttons for both menu sections
    setupMenuFilters('#menu-filters .menu-filter', '#menu-items-container .menu-item');
    setupMenuFilters('#order-menu-filters .order-menu-filter', '#order-menu-items .menu-item');
    
    // Add to cart functionality
    setupAddToCartButtons();
    
    // Cart quantity adjustments
    setupCartQuantityControls();
}

function setupMenuFilters(filterButtonsSelector, menuItemsSelector) {
    document.querySelectorAll(filterButtonsSelector).forEach(button => {
        button.addEventListener('click', function() {
            // Update active button
            document.querySelectorAll(filterButtonsSelector).forEach(btn => {
                btn.classList.remove('active');
            });
            this.classList.add('active');
            
            // Filter items
            const category = this.dataset.category;
            document.querySelectorAll(menuItemsSelector).forEach(item => {
                item.style.display = (category === 'all' || item.dataset.category === category) 
                    ? 'block' 
                    : 'none';
            });
        });
    });
}
function setupAddToCartButtons() {
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('add-to-cart')) {
            const button = e.target;
            const item = {
                id: button.dataset.id,
                name: button.dataset.name,
                price: parseFloat(button.dataset.price),
                image: button.dataset.image || 'img/default-food.jpg',
                quantity: 1
            };
            
            // Button animation
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-check mr-2"></i>Added';
            button.classList.add('bg-green-500', 'text-white');
            button.classList.remove('bg-brown/10', 'text-brown', 'hover:bg-brown');
            
            // Check if already in cart
            const existingItemIndex = cart.findIndex(i => i.id === item.id);
            if (existingItemIndex !== -1) {
                cart[existingItemIndex].quantity++;
            } else {
                cart.push(item);
            }
            
            // Update cart display
            updateCartDisplay();
            
            // Show success toast
            showToast(`${item.name} added to order!`, 'success');
            
            // Reset button after animation
            setTimeout(() => {
                button.innerHTML = '<i class="fas fa-plus mr-2"></i>Add to Order';
                button.classList.remove('bg-green-500', 'text-white');
                button.classList.add('bg-brown/10', 'text-brown', 'hover:bg-brown');
                button.disabled = false;
            }, 2000);
        }
    });
}

// ===== Cart Management =====
function setupCartQuantityControls() {
    document.addEventListener('click', function(e) {
        // Handle quantity increase
        if (e.target.classList.contains('increase-quantity')) {
            const itemId = e.target.closest('.cart-item').dataset.id;
            const itemIndex = cart.findIndex(item => item.id === itemId);
            
            if (itemIndex !== -1) {
                cart[itemIndex].quantity++;
                updateCartDisplay();
                showToast(`Increased ${cart[itemIndex].name} quantity`, 'info');
            }
        }
        
        // Handle quantity decrease
        if (e.target.classList.contains('decrease-quantity')) {
            const itemId = e.target.closest('.cart-item').dataset.id;
            const itemIndex = cart.findIndex(item => item.id === itemId);
            
            if (itemIndex !== -1) {
                if (cart[itemIndex].quantity > 1) {
                    cart[itemIndex].quantity--;
                    updateCartDisplay();
                    showToast(`Decreased ${cart[itemIndex].name} quantity`, 'info');
                } else {
                    const removedItem = cart.splice(itemIndex, 1)[0];
                    updateCartDisplay();
                    showToast(`${removedItem.name} removed from cart`, 'info');
                }
            }
        }
        
        // Handle item removal
        if (e.target.classList.contains('remove-item')) {
            const itemId = e.target.closest('.cart-item').dataset.id;
            const itemIndex = cart.findIndex(item => item.id === itemId);
            
            if (itemIndex !== -1) {
                const removedItem = cart.splice(itemIndex, 1)[0];
                updateCartDisplay();
                showToast(`${removedItem.name} removed from cart`, 'info');
            }
        }
    });
}

function updateCartDisplay() {
    const cartContainer = document.getElementById('order-cart-items');
    const subtotalElement = document.getElementById('order-subtotal');
    const taxElement = document.getElementById('order-tax');
    const totalElement = document.getElementById('order-total');
    const itemCountElement = document.getElementById('item-count');
    const emptyCartElement = document.getElementById('order-empty-cart');
    const checkoutButton = document.getElementById('order-checkout-button');
    
    // Update cart count in header
    const headerCartCount = document.getElementById('cart-count');
    if (headerCartCount) {
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        if (totalItems > 0) {
            headerCartCount.textContent = totalItems;
            headerCartCount.classList.remove('hidden');
        } else {
            headerCartCount.classList.add('hidden');
        }
    }
    
    if (cart.length === 0) {
        // Empty cart state
        if (emptyCartElement) emptyCartElement.style.display = 'block';
        if (cartContainer) cartContainer.innerHTML = '';
        if (checkoutButton) checkoutButton.disabled = true;
        if (itemCountElement) itemCountElement.textContent = '0 items';
    } else {
        // Cart has items
        if (emptyCartElement) emptyCartElement.style.display = 'none';
        
        // Calculate totals
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const tax = subtotal * 0.08; // 8% tax
        const total = subtotal + tax;
        
        // Update totals
        if (subtotalElement) subtotalElement.textContent = `$${subtotal.toFixed(2)}`;
        if (taxElement) taxElement.textContent = `$${tax.toFixed(2)}`;
        if (totalElement) totalElement.textContent = `$${total.toFixed(2)}`;
        
        // Update item count
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        if (itemCountElement) {
            itemCountElement.textContent = `${totalItems} ${totalItems === 1 ? 'item' : 'items'}`;
        }
        
        // Generate cart items
        if (cartContainer) {
            cartContainer.innerHTML = cart.map(item => `
                <div class="cart-item flex items-start py-4 border-b border-brown/10" data-id="${item.id}">
                    <img src="${item.image}" alt="${item.name}" class="w-16 h-16 object-cover rounded-md mr-4">
                    <div class="flex-1">
                        <h3 class="font-medium text-dark-brown">${item.name}</h3>
                        <p class="text-sm text-brown/80">$${item.price.toFixed(2)} each</p>
                        <div class="flex items-center mt-2">
                            <button class="decrease-quantity w-6 h-6 flex items-center justify-center border border-brown/30 rounded-l-md text-brown hover:bg-brown/10">
                                −
                            </button>
                            <span class="w-8 h-6 flex items-center justify-center border-t border-b border-brown/30 text-sm">
                                ${item.quantity}
                            </span>
                            <button class="increase-quantity w-6 h-6 flex items-center justify-center border border-brown/30 rounded-r-md text-brown hover:bg-brown/10">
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
        }
        
        if (checkoutButton) checkoutButton.disabled = false;
    }
}

// ===== Testimonials Slider =====
function setupTestimonials() {
    const testimonials = [
        {
            quote: "The best coffee in town! The attention to detail in every cup is remarkable.",
            author: "Sarah J.",
            role: "Regular Customer",
            image: "https://randomuser.me/api/portraits/women/43.jpg"
        },
        {
            quote: "CoRe Coffee has become my daily ritual. The atmosphere and quality keep me coming back.",
            author: "Michael T.",
            role: "Coffee Enthusiast",
            image: "https://randomuser.me/api/portraits/men/32.jpg"
        },
        {
            quote: "As a barista myself, I can appreciate the skill that goes into each drink. Truly exceptional!",
            author: "Emma L.",
            role: "Professional Barista",
            image: "https://randomuser.me/api/portraits/women/65.jpg"
        }
    ];
    
    let currentTestimonial = 0;
    const container = document.getElementById('testimonial-container');
    const dotsContainer = document.getElementById('testimonial-dots');
    const prevBtn = document.getElementById('prev-testimonial');
    const nextBtn = document.getElementById('next-testimonial');
    
    // Create dots
    if (dotsContainer) {
        dotsContainer.innerHTML = testimonials.map((_, index) => `
            <button class="testimonial-dot w-3 h-3 rounded-full ${index === 0 ? 'bg-brown' : 'bg-brown/20'}" data-index="${index}"></button>
        `).join('');
    }
    
    // Update testimonial display
    function updateTestimonial() {
        if (container) {
            container.innerHTML = `
                <div class="text-center">
                    <i class="fas fa-quote-left text-brown/20 text-5xl mb-6"></i>
                    <p class="text-xl text-brown/80 italic mb-6">${testimonials[currentTestimonial].quote}</p>
                    <div class="flex items-center justify-center">
                        <img src="${testimonials[currentTestimonial].image}" alt="${testimonials[currentTestimonial].author}" class="w-12 h-12 rounded-full mr-4 border-2 border-brown/20">
                        <div class="text-left">
                            <h4 class="font-bold text-dark-brown">${testimonials[currentTestimonial].author}</h4>
                            <p class="text-sm text-brown/60">${testimonials[currentTestimonial].role}</p>
                        </div>
                    </div>
                </div>
            `;
        }
        
        // Update dots
        document.querySelectorAll('.testimonial-dot').forEach((dot, index) => {
            dot.classList.toggle('bg-brown', index === currentTestimonial);
            dot.classList.toggle('bg-brown/20', index !== currentTestimonial);
        });
    }
    
    // Navigation handlers
    if (prevBtn) {
        prevBtn.addEventListener('click', function() {
            currentTestimonial = (currentTestimonial - 1 + testimonials.length) % testimonials.length;
            updateTestimonial();
        });
    }
    
    if (nextBtn) {
        nextBtn.addEventListener('click', function() {
            currentTestimonial = (currentTestimonial + 1) % testimonials.length;
            updateTestimonial();
        });
    }
    
    // Dot click handlers
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('testimonial-dot')) {
            currentTestimonial = parseInt(e.target.dataset.index);
            updateTestimonial();
        }
    });
    
    // Initialize
    updateTestimonial();
}

// ===== Form Handlers =====
function setupFormHandlers() {
    // Login form
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(loginForm);
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Signing In...';
            
            // Submit to PHP backend
            fetch('login_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Login successful!', 'success');
                    window.location.href = data.redirect || 'coffee_home.php';
                } else {
                    showToast(data.message || 'Login failed', 'error');
                    const messageDiv = document.getElementById('login-message');
                    if (messageDiv) {
                        messageDiv.textContent = data.message;
                        messageDiv.classList.remove('hidden');
                        messageDiv.className = `text-center p-3 rounded-xl ${data.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
                    }
                }
            })
            .catch(error => {
                showToast('An error occurred', 'error');
            
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Sign In <i class="fas fa-sign-in-alt ml-2"></i>';
            });
        });
    }
    
    // Signup form
    const signupForm = document.getElementById('signup-form');
    if (signupForm) {
        signupForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(signupForm);
            const submitBtn = signupForm.querySelector('button[type="submit"]');
            
            // Validate password match
            const password = signupForm.querySelector('#signup-password').value;
            const confirmPassword = signupForm.querySelector('#signup-confirm-password').value;
            
            if (password !== confirmPassword) {
                showToast('Passwords do not match', 'error');
                return;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Account...';
            
            // Submit to PHP backend
            fetch('sign_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const messageDiv = document.getElementById('signup-message');
                if (messageDiv) {
                    messageDiv.textContent = data.message;
                    messageDiv.classList.remove('hidden');
                    messageDiv.className = `text-center p-3 rounded-xl ${data.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
                }
                
                if (data.success) {
                    showToast('Account created successfully!', 'success');
                    setTimeout(() => {
                        showPage('login-page');
                        if (messageDiv) messageDiv.classList.add('hidden');
                    }, 2000);
                } else {
                    showToast(data.message || 'Signup failed', 'error');
                }
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Create Account <i class="fas fa-user-plus ml-2"></i>';
            });
        });
    }
    
    // Contact form
    const contactForm = document.getElementById('contact-form');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(contactForm);
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
            
            // Submit to PHP backend
            fetch('contact_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const messageDiv = document.getElementById('form-message');
                if (messageDiv) {
                    messageDiv.textContent = data.message;
                    messageDiv.classList.remove('hidden');
                    messageDiv.className = `text-center p-3 rounded-xl ${data.success ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
                }
                
                if (data.success) {
                    showToast('Message sent successfully!', 'success');
                    contactForm.reset();
                } else {
                    showToast(data.message || 'Message failed to send', 'error');
                }
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Send Message <i class="fas fa-paper-plane ml-2"></i>';
            });
        });
    }
    
    // Newsletter form
    const newsletterForm = document.getElementById('newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = newsletterForm.querySelector('input[type="email"]').value;
            
            // Simple validation
            if (!email.includes('@')) {
                showToast('Please enter a valid email', 'error');
                return;
            }
            
            // Submit to PHP backend
            fetch('newsletter_subscribe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email: email })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Thanks for subscribing!', 'success');
                    newsletterForm.reset();
                } else {
                    showToast(data.message || 'Subscription failed', 'error');
                }
            })
            .catch(error => {
                showToast('An error occurred', 'error');
                console.error('Error:', error);
            });
        });
    }
}

// ===== Toast Notifications =====
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500',
        warning: 'bg-yellow-500'
    };
    
    toast.className = `fixed bottom-6 right-6 px-6 py-3 rounded-xl text-white shadow-lg transform translate-y-10 opacity-0 transition-all duration-300 ${colors[type]}`;
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : type === 'info' ? 'fa-info-circle' : 'fa-exclamation-triangle'} mr-2"></i>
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


// ===== Checkout Function =====
function proceedToCheckout() {
    if (cart.length === 0) {
        showToast('Your cart is empty', 'error');
        return;
    }

    fetch('checkout_process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ cart: cart })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.redirect || 'checkout.php';
        } else {
            showToast(data.message || 'Checkout failed', 'error');
        }
    })
    .catch(error => {
        showToast('An error occurred during checkout', 'error');
        console.error('Error:', error);
    });
}

// ===== Smooth Scrolling =====
function setupSmoothScrolling() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();
                
                if (document.getElementById('home-page').classList.contains('active')) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 100,
                        behavior: 'smooth'
                    });
                } else {
                    showPage('home-page');
                    setTimeout(() => {
                        const target = document.querySelector(targetId);
                        if (target) {
                            window.scrollTo({
                                top: target.offsetTop - 100,
                                behavior: 'smooth'
                            });
                        }
                    }, 100);
                }
            }
        });
    });
}