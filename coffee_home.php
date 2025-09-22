<?php
/* ---------- session + user data ---------- */
session_start();
$isLoggedIn = isset($_SESSION['user']);
if ($isLoggedIn) {
    $role       = $_SESSION['user']['role'];        // 'admin' or 'user'
    $userName   = $_SESSION['user']['name'];
    $profilePic = $_SESSION['user']['profile_photo'];
    $userId     = $_SESSION['user']['id'];
}

// Database connection
require 'dbconnection.php';

// Initialize cart from database if logged in
$cartItems = [];
$cartCount = 0;
if ($isLoggedIn) {
    try {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart_items WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $cartCount = $result->fetch_assoc()['count'];
        $stmt->close();
    } catch (Exception $e) {
        error_log("Error loading cart: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoRe Coffee | Premium Coffee Experience</title>
    <meta name="description" content="Artisan coffee shop serving specialty coffee, fresh pastries, and light meals in a cozy atmosphere.">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="coffee_style.css">
    <script src="coffee_script.js"></script>
    
    <!-- Tailwind Config -->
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
                    animation: {
                        'fade-in': 'fadeIn 0.5s ease-in',
                        'slide-up': 'slideUp 0.5s ease-out'
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' }
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' }
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen bg-cream font-sans antialiased">
   <!-- Navigation -->
<nav class="fixed w-full z-50 bg-cream/90 backdrop-blur-md border-b border-brown/10 transition-all duration-300">
    <div class="container mx-auto px-6 py-4">
        <div class="flex justify-between items-center">
            <a href="coffee_home.php" class="text-3xl font-serif font-bold text-dark-brown tracking-tight">
                <span class="text-espresso">CoRe</span> Coffee
            </a>

            <div class="hidden lg:flex items-center space-x-10">
                <div class="flex space-x-8">
                    <a href="coffee_home.php#about" class="relative text-brown hover:text-dark-brown transition-colors group">
                        About
                    </a>
                    <a href="order.php" class="relative text-brown hover:text-dark-brown transition-colors group">
                        Order Online
                    </a>
                    <a href="coffee_home.php#location" class="relative text-brown hover:text-dark-brown transition-colors group">
                        Location
                    </a>
                    <a href="coffee_home.php#contact" class="relative text-brown hover:text-dark-brown transition-colors group">
                        Contact
                    </a>
                </div>

                <div class="flex items-center space-x-6">
                    <a href="order.php" class="relative text-brown hover:text-dark-brown transition-colors">
                        <i class="fas fa-shopping-cart text-xl"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="cart-count absolute -top-2 -right-2 bg-accent text-cream text-xs rounded-full h-5 w-5 flex items-center justify-center">
                                <?= $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <?php if ($isLoggedIn): ?>
                        <div class="flex items-center space-x-4">
                            <?php if ($role === 'admin'): ?>
                                <a href="admin_dashboard.php" class="flex items-center text-brown hover:text-dark-brown transition-colors">
                                    <img src="<?= htmlspecialchars($profilePic) ?>" class="w-8 h-8 rounded-full mr-2 object-cover border-2 border-brown/20" alt="avatar">
                                    <span><?= htmlspecialchars($userName) ?> (Admin)</span>
                                </a>
                            <?php else: ?>
                                <a href="user_dashboard.php" class="flex items-center text-brown hover:text-dark-brown transition-colors">
                                    <img src="<?= htmlspecialchars($profilePic) ?>" class="w-8 h-8 rounded-full mr-2 object-cover border-2 border-brown/20" alt="avatar">
                                    <span><?= htmlspecialchars($userName) ?></span>
                                </a>
                            <?php endif; ?>
                            <a href="logout.php" class="text-brown hover:text-dark-brown transition-colors">
                                <i class="fas fa-sign-out-alt"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="flex items-center space-x-4">
                            <a href="coffee_home.php?show=login" class="text-brown hover:text-dark-brown transition-colors">
                                Login
                            </a>
                            <a href="coffee_home.php?show=signup" class="bg-brown text-cream px-4 py-2 rounded-full hover:bg-dark-brown transition-colors">
                                Sign Up
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mobile menu button -->
            <button id="mobile-menu-btn" class="lg:hidden text-brown focus:outline-none">
                <i class="fas fa-bars text-2xl"></i>
            </button>
        </div>
    </div>

    <!-- Mobile menu -->
    <div id="mobile-menu" class="hidden lg:hidden bg-cream shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex flex-col space-y-6">
                <a href="coffee_home.php#about" class="text-brown hover:text-dark-brown transition-colors">About</a>
                <a href="order.php" class="text-brown hover:text-dark-brown transition-colors">Order Online</a>
                <a href="coffee_home.php#location" class="text-brown hover:text-dark-brown transition-colors">Location</a>
                <a href="coffee_home.php#contact" class="text-brown hover:text-dark-brown transition-colors">Contact</a>
                
                <hr class="border-brown/20">

                <?php if ($isLoggedIn): ?>
                    <?php if ($role === 'admin'): ?>
                        <a href="admin_dashboard.php" class="flex items-center text-brown hover:text-dark-brown transition-colors">
                            <img src="<?= htmlspecialchars($profilePic) ?>" class="w-8 h-8 rounded-full mr-2 object-cover border-2 border-brown/20" alt="avatar">
                            <?= htmlspecialchars($userName) ?> (Admin)
                        </a>
                    <?php else: ?>
                        <a href="user_dashboard.php" class="flex items-center text-brown hover:text-dark-brown transition-colors">
                            <img src="<?= htmlspecialchars($profilePic) ?>" class="w-8 h-8 rounded-full mr-2 object-cover border-2 border-brown/20" alt="avatar">
                            <?= htmlspecialchars($userName) ?>
                        </a>
                    <?php endif; ?>
                    <a href="logout.php" class="text-brown hover:text-dark-brown transition-colors">Logout</a>
                <?php else: ?>
                    <div class="flex flex-col space-y-4">
                        <a href="coffee_home.php?show=login" class="text-brown hover:text-dark-brown transition-colors">
                            Login
                        </a>
                        <a href="coffee_home.php?show=signup" class="bg-brown text-cream px-4 py-2 rounded-full hover:bg-dark-brown transition-colors">
                            Sign Up
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

    <!-- Main Content -->
    <div id="main-content">
        <!-- Home Page -->
        <div id="home-page" class="page active">
            <!-- Hero Section -->
            <section class="relative h-screen flex items-center justify-center overflow-hidden">
                <div class="absolute inset-0 z-0">
                    <img src="https://images.unsplash.com/photo-1463797221720-6b07e6426c24?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1920&q=80" 
                         alt="Coffee beans and cup" class="w-full h-full object-cover object-center">
                    <div class="absolute inset-0 bg-gradient-to-r from-espresso/70 to-dark-brown/40"></div>
                </div>
                
                <div class="container mx-auto px-6 z-10 relative">
                    <div class="max-w-2xl text-white animate-fade-in">
                        <h1 class="text-5xl md:text-7xl font-serif font-bold mb-6 leading-tight">
                            Crafting <span class="text-cream">Exceptional</span> Coffee Experiences
                        </h1>
                        <p class="text-xl md:text-2xl mb-8 leading-relaxed text-cream/90">
                            Specialty coffee roasted to perfection, served with passion in every cup.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-4">
                            <a href="order.php" class="bg-cream text-espresso px-8 py-4 rounded-full hover:bg-cream/90 transition-all duration-300 text-center font-medium shadow-lg hover:shadow-xl">
                                Order Online <i class="fas fa-arrow-right ml-2"></i>
                            </a>
                            <a href="#location" class="border-2 border-cream text-cream px-8 py-4 rounded-full hover:bg-cream/10 transition-all duration-300 text-center font-medium">
                                Visit Us <i class="fas fa-map-marker-alt ml-2"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="absolute bottom-8 left-0 right-0 text-center animate-bounce">
                    <a href="#about" class="text-cream/80 hover:text-cream transition-colors">
                        <i class="fas fa-chevron-down text-2xl"></i>
                    </a>
                </div>
            </section>

            <!-- About Section -->
            <section id="about" class="py-24 bg-white">
                <div class="container mx-auto px-6">
                    <div class="flex flex-col lg:flex-row items-center gap-16">
                        <div class="lg:w-1/2">
                            <div class="relative rounded-2xl overflow-hidden shadow-2xl">
                                <img src="https://images.unsplash.com/photo-1517705008128-361805f42e86?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1080&q=80" 
                                     alt="Barista making coffee" class="w-full h-auto object-cover transition-transform duration-500 hover:scale-105">
                                <div class="absolute inset-0 bg-brown/10"></div>
                            </div>
                        </div>
                        
                        <div class="lg:w-1/2 animate-slide-up">
                            <span class="text-brown font-medium uppercase tracking-wider">Our Story</span>
                            <h2 class="text-4xl font-serif font-bold text-dark-brown mt-2 mb-6">
                                More Than Just Coffee
                            </h2>
                            
                            <div class="space-y-6 text-brown/90">
                                <p>
                                    Founded in 2015, CoRe Coffee began as a passion project between two friends who believed coffee could be both an art and a science. What started as a small cart at the local farmer's market has grown into a beloved community gathering place.
                                </p>
                                <p>
                                    We travel the world to source the finest beans, then roast them in small batches to bring out their unique characteristics. Every cup tells a story of the land it came from and the hands that cultivated it.
                                </p>
                                <div class="border-l-4 border-brown pl-6 italic text-brown/80 py-2">
                                    "Coffee is a language in itself. At CoRe, we speak it fluently, with every sip telling a story of craftsmanship and care."
                                </div>
                            </div>
                            
                            <div class="mt-8 grid grid-cols-2 gap-6">
                                <div class="flex items-start">
                                    <div class="bg-brown/10 p-3 rounded-full mr-4">
                                        <i class="fas fa-seedling text-brown text-xl"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-dark-brown">Ethically Sourced</h4>
                                        <p class="text-sm text-brown/80">Direct trade with farmers</p>
                                    </div>
                                </div>
                                <div class="flex items-start">
                                    <div class="bg-brown/10 p-3 rounded-full mr-4">
                                        <i class="fas fa-fire text-brown text-xl"></i>
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-dark-brown">Small Batch Roasted</h4>
                                        <p class="text-sm text-brown/80">For optimal flavor</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Order CTA Section -->
            <section class="py-16 bg-dark-brown text-cream">
                <div class="container mx-auto px-6 text-center">
                    <h2 class="text-3xl font-serif font-bold mb-6">
                        Ready to Experience Our Coffee?
                    </h2>
                    <p class="text-xl text-cream/80 mb-8 max-w-2xl mx-auto">
                        Browse our full menu and place your order for pickup or delivery
                    </p>
                    <a href="order.php" class="inline-block bg-accent text-dark-brown px-8 py-4 rounded-full hover:bg-cream transition-all duration-300 font-medium shadow-lg hover:shadow-xl">
                        Order Now <i class="fas fa-arrow-right ml-2"></i>
                    </a>
                </div>
            </section>

            <!-- Gallery Section -->
            <section class="py-24 bg-white">
                <div class="container mx-auto px-6">
                    <div class="text-center max-w-3xl mx-auto mb-16">
                        <span class="text-brown font-medium uppercase tracking-wider">Moments</span>
                        <h2 class="text-4xl font-serif font-bold text-dark-brown mt-2 mb-4">
                            The CoRe Coffee Experience
                        </h2>
                        <p class="text-brown/80">
                            A glimpse into our world of coffee craftsmanship and community
                        </p>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="relative aspect-square overflow-hidden group cursor-pointer rounded-xl">
                            <img src="https://images.unsplash.com/photo-1511920170033-f8396924c348?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80" 
                                 alt="Coffee preparation" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                            <div class="absolute inset-0 bg-dark-brown/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                <i class="fas fa-search-plus text-white text-3xl"></i>
                            </div>
                        </div>
                        <div class="relative aspect-square overflow-hidden group cursor-pointer rounded-xl">
                            <img src="https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=687&q=80" 
                                 alt="Coffee shop interior" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                            <div class="absolute inset-0 bg-dark-brown/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                <i class="fas fa-search-plus text-white text-3xl"></i>
                            </div>
                        </div>
                        <div class="relative aspect-square overflow-hidden group cursor-pointer rounded-xl">
                            <img src="https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1170&q=80" 
                                 alt="Latte art" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                            <div class="absolute inset-0 bg-dark-brown/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                <i class="fas fa-search-plus text-white text-3xl"></i>
                            </div>
                        </div>
                        <div class="relative aspect-square overflow-hidden group cursor-pointer rounded-xl">
                            <img src="https://images.unsplash.com/photo-1447933601403-0c6688de566e?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1171&q=80" 
                                 alt="Coffee beans" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
                            <div class="absolute inset-0 bg-dark-brown/30 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                <i class="fas fa-search-plus text-white text-3xl"></i>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-center mt-12">
                        <a href="#" class="flex items-center text-brown hover:text-dark-brown transition-colors font-medium">
                            <i class="fab fa-instagram text-xl mr-3"></i>
                            Follow our daily coffee journey
                        </a>
                    </div>
                </div>
            </section>

            <!-- Testimonials -->
            <section class="py-24 bg-cream">
                <div class="container mx-auto px-6">
                    <div class="text-center max-w-3xl mx-auto mb-16">
                        <span class="text-brown font-medium uppercase tracking-wider">Testimonials</span>
                        <h2 class="text-4xl font-serif font-bold text-dark-brown mt-2 mb-4">
                            What Our Community Says
                        </h2>
                    </div>

                    <div class="relative max-w-5xl mx-auto">
                        <div class="bg-white p-10 rounded-2xl shadow-lg min-h-[300px] relative overflow-hidden">
                            <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-brown to-dark-brown"></div>
                            
                            <div id="testimonial-container" class="relative z-10">
                                <!-- Testimonial content will be populated by JavaScript -->
                                <div class="text-center py-12">
                                    <i class="fas fa-quote-left text-brown/20 text-5xl mb-6"></i>
                                    <p class="text-xl text-brown/80 italic mb-6">
                                        "The best coffee in town! The attention to detail in every cup is remarkable."
                                    </p>
                                    <div class="flex items-center justify-center">
                                        <img src="https://randomuser.me/api/portraits/women/43.jpg" alt="Customer" class="w-12 h-12 rounded-full mr-4 border-2 border-brown/20">
                                        <div class="text-left">
                                            <h4 class="font-bold text-dark-brown">Sarah J.</h4>
                                            <p class="text-sm text-brown/60">Regular Customer</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-center mt-8 space-x-3">
                            <button id="prev-testimonial" class="p-3 rounded-full bg-brown/10 text-brown hover:bg-brown hover:text-cream transition-colors">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            
                            <div class="flex items-center space-x-2" id="testimonial-dots">
                                <!-- Dots will be populated by JavaScript -->
                                <button class="w-3 h-3 rounded-full bg-brown"></button>
                                <button class="w-3 h-3 rounded-full bg-brown/20"></button>
                                <button class="w-3 h-3 rounded-full bg-brown/20"></button>
                            </div>
                            
                            <button id="next-testimonial" class="p-3 rounded-full bg-brown/10 text-brown hover:bg-brown hover:text-cream transition-colors">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Location Section -->
            <section id="location" class="py-24 bg-white">
                <div class="container mx-auto px-6">
                    <div class="flex flex-col lg:flex-row items-center gap-12">
                        <div class="lg:w-1/2">
                            <div class="bg-cream p-10 rounded-2xl shadow-lg">
                                <h2 class="text-3xl font-serif font-bold text-dark-brown mb-8">
                                    Visit Our Coffee Haven
                                </h2>

                                <div class="space-y-8">
                                    <div class="flex items-start">
                                        <div class="bg-brown/10 p-3 rounded-full mr-5 flex-shrink-0">
                                            <i class="fas fa-map-marker-alt text-brown text-xl"></i>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-dark-brown text-lg mb-1">Address</h3>
                                            <p class="text-brown/90">
                                                123 Coffee Street<br>
                                                New York, NY 10001
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-start">
                                        <div class="bg-brown/10 p-3 rounded-full mr-5 flex-shrink-0">
                                            <i class="fas fa-clock text-brown text-xl"></i>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-dark-brown text-lg mb-1">Hours</h3>
                                            <p class="text-brown/90">
                                                <span class="font-medium">Monday - Friday:</span> 7am - 7pm<br>
                                                <span class="font-medium">Saturday - Sunday:</span> 8am - 6pm
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-start">
                                        <div class="bg-brown/10 p-3 rounded-full mr-5 flex-shrink-0">
                                            <i class="fas fa-phone-alt text-brown text-xl"></i>
                                        </div>
                                        <div>
                                            <h3 class="font-bold text-dark-brown text-lg mb-1">Contact</h3>
                                            <p class="text-brown/90">
                                                info@corecoffee.com<br>
                                                (555) 123-4567
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-10 pt-6 border-t border-brown/10">
                                    <h4 class="font-bold text-dark-brown mb-4">Parking Information</h4>
                                    <p class="text-brown/80 mb-4">
                                        Street parking available on Coffee Street and adjacent roads. Limited parking lot spaces behind the cafe.
                                    </p>
                                    <h4 class="font-bold text-dark-brown mb-4">Public Transport</h4>
                                    <p class="text-brown/80">
                                        Nearest subway: 5th Avenue Station (Lines 1, 2, 3). Bus routes: M5, M7, M20.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="lg:w-1/2 h-[600px] relative rounded-2xl overflow-hidden shadow-xl">
                            <img src="https://images.unsplash.com/photo-1555396273-367ea4eb4db5?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1074&q=80" 
                                 alt="Coffee shop interior" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-dark-brown/60 to-transparent flex items-end p-8">
                                <div class="text-white">
                                    <h3 class="text-2xl font-serif font-bold mb-2">Our Cozy Space</h3>
                                    <p class="text-cream/90">
                                        A welcoming environment designed for coffee lovers to relax, work, and connect.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Contact Section -->
            <section id="contact" class="py-24 bg-cream">
                <div class="container mx-auto px-6">
                    <div class="max-w-4xl mx-auto">
                        <div class="text-center mb-16">
                            <span class="text-brown font-medium uppercase tracking-wider">Get In Touch</span>
                            <h2 class="text-4xl font-serif font-bold text-dark-brown mt-2 mb-4">
                                Contact CoRe Coffee
                            </h2>
                            <p class="text-brown/80 max-w-2xl mx-auto">
                                Have questions about our beans, need help with an order, or want to partner with us? We'd love to hear from you.
                            </p>
                        </div>

                        <div class="bg-white p-10 rounded-2xl shadow-lg">
                            <form id="contact-form" class="space-y-8" method="POST" action="contact_process.php">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                    <div>
                                        <label for="name" class="block text-brown font-medium mb-3">Full Name</label>
                                        <input type="text" id="name" name="name" required 
                                            class="w-full px-5 py-4 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                                            placeholder="John Smith">
                                    </div>

                                    <div>
                                        <label for="email" class="block text-brown font-medium mb-3">Email Address</label>
                                        <input type="email" id="email" name="email" required 
                                            class="w-full px-5 py-4 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                                            placeholder="your@email.com">
                                    </div>
                                </div>

                                <div>
                                    <label for="subject" class="block text-brown font-medium mb-3">Subject</label>
                                    <select id="subject" name="subject" required 
                                            class="w-full px-5 py-4 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors appearance-none">
                                        <option value="" disabled selected>Select a subject</option>
                                        <option value="General Inquiry">General Inquiry</option>
                                        <option value="Coffee Beans">Coffee Beans</option>
                                        <option value="Wholesale Partnership">Wholesale Partnership</option>
                                        <option value="Order Issue">Order Issue</option>
                                        <option value="Feedback">Feedback</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="message" class="block text-brown font-medium mb-3">Your Message</label>
                                    <textarea id="message" name="message" required rows="6" 
                                            class="w-full px-5 py-4 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                                            placeholder="How can we help you?"></textarea>
                                </div>

                                <div>
                                    <button type="submit" id="submit-btn" 
                                            class="w-full py-4 px-6 bg-gradient-to-r from-brown to-dark-brown text-cream hover:opacity-90 transition-opacity rounded-xl font-bold text-lg shadow-md">
                                        Send Message <i class="fas fa-paper-plane ml-2"></i>
                                    </button>
                                </div>

                                <div id="form-message" class="hidden text-center p-4 rounded-xl"></div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Newsletter -->
            <section class="py-16 bg-dark-brown text-cream">
                <div class="container mx-auto px-6">
                    <div class="max-w-4xl mx-auto bg-brown/20 rounded-2xl p-10">
                        <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                            <div class="md:w-2/3">
                                <h3 class="text-2xl font-serif font-bold mb-3">Join Our Coffee Community</h3>
                                <p class="text-cream/80">
                                    Subscribe to our newsletter for exclusive offers, new arrivals, and coffee brewing tips.
                                </p>
                            </div>
                            
                            <form id="newsletter-form" class="md:w-1/3 w-full flex">
                                <input type="email" placeholder="Your email" required
                                    class="flex-grow px-5 py-3 bg-cream/10 border border-cream/20 text-cream focus:outline-none rounded-l-xl placeholder-cream/60">
                                <button type="submit" class="bg-cream text-dark-brown px-5 hover:bg-cream/90 transition-colors rounded-r-xl">
                                    <i class="fas fa-arrow-right"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Footer -->
            <footer class="bg-espresso text-cream pt-20 pb-10">
                <div class="container mx-auto px-6">
                    <div class="flex flex-col lg:flex-row justify-between gap-12">
                        <div class="lg:w-1/3">
                            <h3 class="text-3xl font-serif font-bold mb-6">
                                <span class="text-cream">CoRe</span> Coffee
                            </h3>
                            <p class="text-cream/70 mb-6">
                                Crafting exceptional coffee experiences since 2015. Specialty coffee, warm atmosphere, and genuine connections.
                            </p>
                            <div class="flex space-x-4">
                                <a href="#" class="text-cream/70 hover:text-cream transition-colors text-xl">
                                    <i class="fab fa-instagram"></i>
                                </a>
                                <a href="#" class="text-cream/70 hover:text-cream transition-colors text-xl">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="#" class="text-cream/70 hover:text-cream transition-colors text-xl">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <a href="#" class="text-cream/70 hover:text-cream transition-colors text-xl">
                                    <i class="fab fa-tiktok"></i>
                                </a>
                            </div>
                        </div>

                        <div class="lg:w-2/3 grid grid-cols-2 md:grid-cols-3 gap-8">
                            <div>
                                <h4 class="font-bold text-lg mb-4">Explore</h4>
                                <ul class="space-y-3 text-cream/70">
                                    <li><a href="#about" class="hover:text-cream transition-colors" onclick="showPage('home')">About Us</a></li>
                                    <li><a href="order.php" class="hover:text-cream transition-colors">Order Online</a></li>
                                    <li><a href="#location" class="hover:text-cream transition-colors" onclick="showPage('home')">Visit Us</a></li>
                                    <li><a href="#contact" class="hover:text-cream transition-colors" onclick="showPage('home')">Contact</a></li>
                                </ul>
                            </div>

                            <div>
                                <h4 class="font-bold text-lg mb-4">Information</h4>
                                <ul class="space-y-3 text-cream/70">
                                    <li><a href="#" class="hover:text-cream transition-colors">Privacy Policy</a></li>
                                    <li><a href="#" class="hover:text-cream transition-colors">Terms of Service</a></li>
                                    <li><a href="#" class="hover:text-cream transition-colors">Shipping Policy</a></li>
                                    <li><a href="#" class="hover:text-cream transition-colors">Refund Policy</a></li>
                                    <li><a href="#" class="hover:text-cream transition-colors">FAQ</a></li>
                                </ul>
                            </div>

                            <div>
                                <h4 class="font-bold text-lg mb-4">Contact</h4>
                                <ul class="space-y-3 text-cream/70">
                                    <li class="flex items-start">
                                        <i class="fas fa-map-marker-alt mt-1 mr-3 text-brown"></i>
                                        <span>123 Coffee Street, NY 10001</span>
                                    </li>
                                    <li class="flex items-start">
                                        <i class="fas fa-phone-alt mt-1 mr-3 text-brown"></i>
                                        <span>(555) 123-4567</span>
                                    </li>
                                    <li class="flex items-start">
                                        <i class="fas fa-envelope mt-1 mr-3 text-brown"></i>
                                        <span>info@corecoffee.com</span>
                                    </li>
                                    <li class="flex items-start">
                                        <i class="fas fa-clock mt-1 mr-3 text-brown"></i>
                                        <span>Mon-Fri: 7am-7pm<br>Sat-Sun: 8am-6pm</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-cream/20 mt-12 pt-8 text-center text-cream/60">
                        <p>&copy; <span id="current-year"></span> CoRe Coffee. All rights reserved.</p>
                    </div>
                </div>
            </footer>
        </div>

        <!-- Login Page -->
        <div id="login-page" class="page hidden">
            <div class="min-h-screen flex items-center justify-center py-12 px-6 bg-cream">
                <div class="max-w-md w-full bg-white p-10 rounded-2xl shadow-lg">
                    <div class="text-center mb-8">
                        <h2 class="text-3xl font-serif font-bold text-dark-brown mb-2">
                            Welcome Back
                        </h2>
                        <p class="text-brown/80">
                            Sign in to your account to continue
                        </p>
                    </div>

                    <form id="login-form" class="space-y-6" method="POST" action="login_process.php">
                        <div>
                            <label for="login-email" class="block text-brown font-medium mb-2">Email Address</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-envelope text-brown/50"></i>
                                </div>
                                <input id="login-email" name="email" type="email" required
                                    class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                                    placeholder="your@email.com">
                            </div>
                        </div>

                        <div>
                            <label for="login-password" class="block text-brown font-medium mb-2">Password</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-lock text-brown/50"></i>
                                </div>
                                <input id="login-password" name="password" type="password" required
                                    class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                                    placeholder="••••••••">
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <label class="flex items-center text-sm text-brown">
                                <input id="remember-me" name="remember-me" type="checkbox"
                                    class="h-4 w-4 text-brown focus:ring-brown border-brown/20 rounded">
                                <span class="ml-2">Remember me</span>
                            </label>
                            <a href="#" class="text-sm font-medium text-brown hover:text-dark-brown transition-colors">
                                Forgot password?
                            </a>
                        </div>

                        <button type="submit"
                                class="w-full py-4 px-6 bg-gradient-to-r from-brown to-dark-brown text-cream hover:opacity-90 transition-opacity rounded-xl font-bold shadow-md">
                            Sign In <i class="fas fa-sign-in-alt ml-2"></i>
                        </button>

                        <div id="login-message" class="hidden text-center p-4 rounded-xl"></div>

                        <div class="text-center text-brown/80">
                            Don't have an account? 
                          <button type="button" onclick="showPage('signup')" class="text-brown hover:text-dark-brown transition-colors font-medium">
    Sign up here
</button>
                        </div>

                        <div class="text-center pt-4 border-t border-brown/10">
                            <button type="button" onclick="showPage('home')" class="text-brown hover:text-dark-brown transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i> Back to Home
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

     <!-- Signup Page -->
<div id="signup-page" class="page hidden">
    <div class="min-h-screen flex items-center justify-center py-12 px-6 bg-cream">
        <div class="max-w-md w-full bg-white p-10 rounded-2xl shadow-lg">
            <div class="text-center mb-8">
                <h2 class="text-3xl font-serif font-bold text-dark-brown mb-2">
                    Create Your Account
                </h2>
                <p class="text-brown/80">
                    Join our coffee community today
                </p>
            </div>

            <form id="signup-form" class="space-y-6" method="POST" action="sign_process.php" enctype="multipart/form-data">
                <div>
                    <label for="signup-name" class="block text-brown font-medium mb-2">Full Name</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user text-brown/50"></i>
                        </div>
                        <input id="signup-name" name="name" type="text" required
                            class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                            placeholder="John Smith">
                    </div>
                </div>

                <!-- Added Username Field -->
                <div>
                    <label for="signup-username" class="block text-brown font-medium mb-2">Username</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-at text-brown/50"></i>
                        </div>
                        <input id="signup-username" name="username" type="text" required
                            class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                            placeholder="coffeelover123"
                            pattern="[a-zA-Z0-9_]{4,20}"
                            title="4-20 characters (letters, numbers, underscores)">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <span class="text-brown/50 text-xs">4-20 chars</span>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-brown/60">Letters, numbers, and underscores only</p>
                </div>

                <div>
                    <label for="signup-email" class="block text-brown font-medium mb-2">Email Address</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-envelope text-brown/50"></i>
                        </div>
                        <input id="signup-email" name="email" type="email" required
                            class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                            placeholder="your@email.com">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="signup-password" class="block text-brown font-medium mb-2">Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-brown/50"></i>
                            </div>
                            <input id="signup-password" name="password" type="password" required
                                class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                                placeholder="••••••••">
                        </div>
                    </div>

                    <div>
                        <label for="signup-confirm-password" class="block text-brown font-medium mb-2">Confirm Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-brown/50"></i>
                            </div>
                            <input id="signup-confirm-password" name="confirm-password" type="password" required
                                class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                                placeholder="••••••••">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="signup-photo" class="block text-brown font-medium mb-2">Profile Photo (optional)</label>
                    <div class="relative">
                        <input id="signup-photo" name="profile_photo" type="file" accept="image/*"
                            class="w-full px-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-brown/10 file:text-brown hover:file:bg-brown/20">
                    </div>
                </div>

                <div>
                    <label for="signup-phone" class="block text-brown font-medium mb-2">Phone Number (optional)</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-phone text-brown/50"></i>
                        </div>
                        <input id="signup-phone" name="phone" type="tel"
                            class="w-full pl-10 pr-4 py-3 bg-cream/50 border border-brown/20 focus:border-brown focus:outline-none rounded-xl transition-colors placeholder-brown/40"
                            placeholder="(123) 456-7890">
                    </div>
                </div>

                <div class="flex items-start">
                    <div class="flex items-center h-5">
                        <input id="terms" name="terms" type="checkbox" required
                            class="h-4 w-4 text-brown focus:ring-brown border-brown/20 rounded">
                    </div>
                    <div class="ml-3 text-sm text-brown/80">
                        <label for="terms" class="cursor-pointer">
                            I agree to the <a href="#" class="text-brown hover:text-dark-brown transition-colors font-medium">Terms and Conditions</a> and <a href="#" class="text-brown hover:text-dark-brown transition-colors font-medium">Privacy Policy</a>
                        </label>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-4 px-6 bg-gradient-to-r from-brown to-dark-brown text-cream hover:opacity-90 transition-opacity rounded-xl font-bold shadow-md">
                    Create Account <i class="fas fa-user-plus ml-2"></i>
                </button>

                <div id="signup-message" class="hidden text-center p-4 rounded-xl"></div>

                <div class="text-center text-brown/80">
                    Already have an account? 
                    <button type="button" onclick="showPage('login')" class="text-brown hover:text-dark-brown transition-colors font-medium">
                        Sign in here
                    </button>
                </div>

                <div class="text-center pt-4 border-t border-brown/10">
                    <button type="button" onclick="showPage('home')" class="text-brown hover:text-dark-brown transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Home
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>