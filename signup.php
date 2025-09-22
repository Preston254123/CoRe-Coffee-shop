<<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
  
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brew & Co. | Artisan Coffee Experience</title>
    <meta name="description" content="A premium coffee shop serving artisan coffee, pastries, and light meals in a warm, welcoming atmosphere.">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="styles.css">
    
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
                    },
                    fontFamily: {
                        'serif': ['Playfair Display', 'serif'],
                        'sans': ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
  
</head>
<body>


       <!-- Signup Page -->
<div id="signup-page">
    <form id="signup-form" class="mt-8 space-y-6" method="POST" action="sign_process.php">
        <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
            <div class="max-w-md w-full space-y-8">
                <div>
                    <h2 class="mt-6 text-center text-3xl font-serif text-dark-brown">Create your account</h2>
                    <p class="mt-2 text-center text-sm text-brown">
                        Or
                        <button onclick="showPage('login')" class="font-medium text-dark-brown hover:underline">
                            sign in to existing account
                        </button>
                    </p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="signup-name" class="block text-brown mb-2">Full Name</label>
                        <input id="signup-name" name="name" type="text" required
                            class="w-full px-4 py-3 bg-white border border-brown/20 focus:border-brown focus:outline-none transition-colors rounded-sm"
                            placeholder="Enter your full name">
                    </div>
                    <div>
                        <label for="signup-email" class="block text-brown mb-2">Email address</label>
                        <input id="signup-email" name="email" type="email" required
                            class="w-full px-4 py-3 bg-white border border-brown/20 focus:border-brown focus:outline-none transition-colors rounded-sm"
                            placeholder="Enter your email">
                    </div>
                    <div>
                        <label for="signup-password" class="block text-brown mb-2">Password</label>
                        <input id="signup-password" name="password" type="password" required
                            class="w-full px-4 py-3 bg-white border border-brown/20 focus:border-brown focus:outline-none transition-colors rounded-sm"
                            placeholder="Create a password">
                    </div>
                    <div>
                        <label for="signup-confirm-password" class="block text-brown mb-2">Confirm Password</label>
                        <input id="signup-confirm-password" name="confirm-password" type="password" required
                            class="w-full px-4 py-3 bg-white border border-brown/20 focus:border-brown focus:outline-none transition-colors rounded-sm"
                            placeholder="Confirm your password">
                    </div>
                    <!-- Username -->
                    <div>
                        <label for="signup-username" class="block text-brown mb-2">Username</label>
                        <input id="signup-username" name="username" type="text" required
                            class="w-full px-4 py-3 bg-white border border-brown/20 focus:border-brown focus:outline-none transition-colors rounded-sm"
                            placeholder="Choose a username">
                    </div>

                    <!-- Phone Number -->
                    <div>
                        <label for="signup-phone" class="block text-brown mb-2">Phone Number (optional)</label>
                        <input id="signup-phone" name="phone" type="tel"
                            class="w-full px-4 py-3 bg-white border border-brown/20 focus:border-brown focus:outline-none transition-colors rounded-sm"
                            placeholder="09xxxxxxxxx">
                    </div>
                </div>

                <div class="flex items-center">
                    <input id="terms" name="terms" type="checkbox" required
                        class="h-4 w-4 text-brown focus:ring-brown border-brown/20 rounded">
                    <label for="terms" class="ml-2 block text-sm text-brown">
                        I agree to the <a href="#" class="text-dark-brown hover:underline">Terms and Conditions</a>
                    </label>
                </div>

                <div>
                    <button type="submit"
                        class="w-full py-3 px-6 bg-brown text-cream hover:bg-dark-brown transition-colors rounded-sm">
                        Create Account
                    </button>
                </div>

                <div id="signup-message" class="hidden text-center p-3"></div>

                <div class="text-center">
                    <button onclick="showPage('home')" class="text-brown hover:text-dark-brown transition-colors">
                        ← Back to Home
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
</body>
</html>