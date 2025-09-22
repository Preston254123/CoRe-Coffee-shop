<?php
session_start();
require 'dbconnection.php';

// Get all menu items from database
$menuItems = [];
$stmt = $conn->prepare("SELECT * FROM items ORDER BY category, name");
$stmt->execute();
$menuItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order | CoRe Coffee</title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Order Page Specific CSS -->
    <link rel="stylesheet" href="order.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'cream': '#F5F1E9',
                        'light-cream': '#FFFFFF',
                        'brown': '#8B7259',
                        'light-brown': '#C4B19E',
                        'dark-brown': '#5D4037',
                        'espresso': '#3A2C21',
                        'accent': '#D4A762',
                    },
                    fontFamily: {
                        'serif': ['Playfair Display', 'serif'],
                        'sans': ['Inter', 'sans-serif'],
                    },
                    boxShadow: {
                        'soft': '0 10px 30px -15px rgba(0, 0, 0, 0.1)',
                        'hard': '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-cream font-sans antialiased">
    <!-- Header with Navigation -->
    <header class="bg-white shadow-sm fixed w-full z-10">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <a href="coffee_home.php" class="flex items-center">
                <span class="text-2xl font-serif font-bold text-dark-brown">CoRe Coffee</span>
            </a>
            <div class="flex items-center space-x-6">
                <a href="coffee_home.php" class="text-brown hover:text-dark-brown transition-colors">
                    <i class="fas fa-home mr-1"></i> Home
                </a>
                <a href="#" class="text-accent font-medium">
                    <i class="fas fa-mug-hot mr-1"></i> Order
                </a>
                <a href="#" class="text-brown hover:text-dark-brown transition-colors">
                    <i class="fas fa-user mr-1"></i> Account
                </a>
               <div class="relative">
                 <span id="cart-badge" class="absolute -top-2 -right-2 bg-accent text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center hidden">0</span>
                <a href="#" class="text-brown hover:text-dark-brown transition-colors">
                <i class="fas fa-shopping-cart"></i>
    </a>
</div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="min-h-screen py-12 px-6 sm:px-8 bg-gradient-to-b from-cream/30 to-cream/70 pt-32">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-16">
                <h1 class="text-4xl md:text-5xl font-serif font-bold text-dark-brown mb-4">Our Artisanal Menu</h1>
                <p class="text-brown/80 max-w-2xl mx-auto">Discover our carefully crafted selection of specialty coffees, premium teas, and homemade pastries - each made with passion and the finest ingredients.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Menu Items Column -->
                <div class="lg:col-span-2">
                    <!-- Menu Filter -->
                    <div class="flex justify-center mb-12 overflow-x-auto pb-4">
                        <div class="flex space-x-2 bg-white p-1 rounded-xl shadow-hard" id="menu-filters">
                            <button class="menu-filter active px-6 py-2 rounded-lg transition-all duration-300 bg-accent text-white" data-category="all">
                                <i class="fas fa-utensils mr-2"></i> All
                            </button>
                            <button class="menu-filter px-6 py-2 rounded-lg transition-all duration-300 hover:bg-brown/10" data-category="coffee">
                                <i class="fas fa-coffee mr-2"></i> Coffee
                            </button>
                            <button class="menu-filter px-6 py-2 rounded-lg transition-all duration-300 hover:bg-brown/10" data-category="tea">
                                <i class="fas fa-mug-hot mr-2"></i> Tea
                            </button>
                            <button class="menu-filter px-6 py-2 rounded-lg transition-all duration-300 hover:bg-brown/10" data-category="pastry">
                                <i class="fas fa-cookie mr-2"></i> Pastries
                            </button>
                            <button class="menu-filter px-6 py-2 rounded-lg transition-all duration-300 hover:bg-brown/10" data-category="food">
                                <i class="fas fa-egg mr-2"></i> Food
                            </button>
                        </div>
                    </div>

                    <!-- Menu Items Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8" id="menu-items-container">
                        <?php foreach ($menuItems as $item): ?>
                            <div class="menu-item bg-white rounded-2xl shadow-soft hover:shadow-hard transition-all duration-300 overflow-hidden transform hover:-translate-y-1 border border-cream/50"
                                 data-category="<?= strtolower($item['category']) ?>">
                                <div class="relative h-52 overflow-hidden">
                                    <img src="<?= htmlspecialchars($item['image']) ?>" 
                                         alt="<?= htmlspecialchars($item['name']) ?>" 
                                         class="w-full h-full object-cover transition-transform duration-500 hover:scale-105">
                                    <div class="absolute top-4 right-4 bg-accent text-white px-3 py-1 rounded-full text-xs font-medium shadow-hard">
                                        <?= ucfirst($item['category']) ?>
                                    </div>
                                    <div class="absolute bottom-0 left-0 right-0 bg-gradient-to-t from-black/60 to-transparent p-4">
                                        <h3 class="text-xl font-bold text-white"><?= htmlspecialchars($item['name']) ?></h3>
                                        <span class="text-white/90 font-medium">$<?= number_format($item['price'], 2) ?></span>
                                    </div>
                                </div>
                                <div class="p-6">
                                    <?php if (!empty($item['description'])): ?>
                                        <p class="text-brown/80 mb-5"><?= htmlspecialchars($item['description']) ?></p>
                                    <?php endif; ?>
                                    <button class="add-to-cart w-full py-3 px-6 bg-gradient-to-r from-brown to-dark-brown text-cream hover:opacity-90 transition-all duration-300 rounded-xl font-medium shadow-md"
                                            data-id="<?= $item['id'] ?>"
                                            data-name="<?= htmlspecialchars($item['name']) ?>"
                                            data-price="<?= $item['price'] ?>"
                                            data-image="<?= htmlspecialchars($item['image']) ?>">
                                        <i class="fas fa-plus mr-2"></i> Add to Order
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Summary Column -->
                <div class="lg:col-span-1">
                    <div class="bg-white p-6 rounded-2xl shadow-hard sticky top-32 border border-cream/50">
                        <div class="flex items-center justify-between mb-6 pb-4 border-b border-brown/20">
                            <h2 class="text-2xl font-serif font-bold text-dark-brown">Your Order</h2>
                            <span id="item-count" class="bg-brown/10 text-brown text-sm px-3 py-1 rounded-full font-medium">0 items</span>
                        </div>
                        
                        <div id="order-cart-items" class="space-y-4 mb-6 max-h-96 overflow-y-auto">
                            <div id="order-empty-cart" class="text-center py-12 text-brown/70">
                                <i class="fas fa-shopping-cart text-5xl text-brown/30 mb-4"></i>
                                <p class="text-lg font-medium">Your cart is empty</p>
                                <p class="text-sm mt-1">Add items to get started</p>
                            </div>
                        </div>
                        
                        <div id="order-summary" class="border-t border-brown/20 pt-4 space-y-3">
                            <div class="flex justify-between text-brown/80">
                                <span>Subtotal:</span>
                                <span id="order-subtotal" class="text-dark-brown font-medium">$0.00</span>
                            </div>
                            <div class="flex justify-between text-brown/80">
                                <span>Tax (8%):</span>
                                <span id="order-tax" class="text-dark-brown font-medium">$0.00</span>
                            </div>
                            <div class="flex justify-between text-lg font-bold pt-2 border-t border-brown/20 mt-2">
                                <span class="text-dark-brown">Total:</span>
                                <span id="order-total" class="text-dark-brown">$0.00</span>
                            </div>
                        </div>
                        
                        <div class="mt-8 space-y-3">
                            <button id="checkout-button" class="w-full py-4 px-6 bg-gradient-to-r from-accent to-brown text-white hover:opacity-90 transition-opacity disabled:opacity-50 disabled:cursor-not-allowed rounded-xl font-bold shadow-md flex items-center justify-center">
                                <span>Proceed to Checkout</span>
                                <i class="fas fa-arrow-right ml-3 transition-transform group-hover:translate-x-1"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Two-Step Checkout Modal -->
    <div id="checkout-modal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-8 shadow-xl">
            <!-- Step 1: Order Review -->
            <div id="checkout-step-1">
                <h2 class="text-3xl font-serif font-bold text-dark-brown mb-6 text-center">Review Your Order</h2>
                
                <div id="order-review-items" class="mb-6 max-h-64 overflow-y-auto">
                    <!-- Items will be inserted here by JavaScript -->
                </div>
                
                <div class="border-t border-brown/20 pt-4 space-y-3 mb-6">
                    <div class="flex justify-between text-brown/80">
                        <span>Subtotal:</span>
                        <span id="review-subtotal" class="text-dark-brown font-medium">$0.00</span>
                    </div>
                    <div class="flex justify-between text-brown/80">
                        <span>Tax (8%):</span>
                        <span id="review-tax" class="text-dark-brown font-medium">$0.00</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold pt-2 border-t border-brown/20">
                        <span class="text-dark-brown">Total:</span>
                        <span id="review-total" class="text-dark-brown">$0.00</span>
                    </div>
                </div>
                
                <button id="proceed-to-payment" class="w-full py-4 px-6 bg-gradient-to-r from-accent to-brown text-white hover:opacity-90 transition-opacity rounded-xl font-bold shadow-md">
                    Continue to Payment <i class="fas fa-arrow-right ml-2"></i>
                </button>
            </div>
            
            <!-- Step 2: Payment Form (hidden initially) -->
            <div id="checkout-step-2" class="hidden">
                <h2 class="text-3xl font-serif font-bold text-dark-brown mb-6 text-center">Payment Details</h2>
                
                <form id="checkout-form">
                    <div class="space-y-4 mb-6">
                        <div>
                            <label class="block text-brown font-medium mb-2">Payment Method</label>
                            <select id="payment-method" class="w-full px-4 py-3 border border-brown/20 rounded-lg focus:ring-2 focus:ring-accent focus:border-accent outline-none transition-all" required>
                                <option value="">Select payment method</option>
                                <option value="Cash">Cash</option>
                                <option value="Credit Card">Credit Card</option>
                                <option value="Mobile Payment">Mobile Payment</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-brown font-medium mb-2">Delivery Address</label>
                            <textarea id="delivery-address" rows="3" class="w-full px-4 py-3 border border-brown/20 rounded-lg focus:ring-2 focus:ring-accent focus:border-accent outline-none transition-all" required></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-brown font-medium mb-2">Contact Number</label>
                            <input type="tel" id="contact-number" class="w-full px-4 py-3 border border-brown/20 rounded-lg focus:ring-2 focus:ring-accent focus:border-accent outline-none transition-all" required>
                        </div>
                        
                        <div>
                            <label class="block text-brown font-medium mb-2">Special Instructions</label>
                            <textarea id="special-instructions" rows="2" class="w-full px-4 py-3 border border-brown/20 rounded-lg focus:ring-2 focus:ring-accent focus:border-accent outline-none transition-all"></textarea>
                        </div>
                    </div>
                    
                    <div class="flex justify-between space-x-3">
                        <button type="button" id="back-to-review" class="px-6 py-3 text-brown hover:text-dark-brown transition-colors">
                            <i class="fas fa-arrow-left mr-2"></i> Back
                        </button>
                        <button type="submit" class="px-6 py-3 bg-gradient-to-r from-accent to-brown text-white rounded-xl hover:opacity-90 transition-all font-medium shadow-md">
                            Place Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
  
    <!-- Order Page Specific JavaScript -->
    <script src="order.js"></script>
</body>
</html>