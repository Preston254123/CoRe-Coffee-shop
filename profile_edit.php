<?php
// profile_edit.php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: home.php');  // Changed from login.php to home.php
    exit;
}

require 'dbconnection.php';

$userId = $_SESSION['user']['id'];
$errors = [];
$success = false;

// Fetch current user data
$userQ = $conn->prepare("SELECT name, email, phone, profile_photo FROM users WHERE id = ?");
$userQ->bind_param('i', $userId);
$userQ->execute();
$user = $userQ->get_result()->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate inputs
    if (empty($name)) {
        $errors['name'] = 'Name is required';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }

    // Check if password is being changed
    $passwordChanged = false;
    if (!empty($currentPassword)) {
        if (empty($newPassword)) {
            $errors['new_password'] = 'New password is required';
        } elseif (strlen($newPassword) < 8) {
            $errors['new_password'] = 'Password must be at least 8 characters';
        } elseif ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match';
        } else {
            // Verify current password
            $checkPass = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $checkPass->bind_param('i', $userId);
            $checkPass->execute();
            $hashedPass = $checkPass->get_result()->fetch_row()[0];
            
            if (!password_verify($currentPassword, $hashedPass)) {
                $errors['current_password'] = 'Current password is incorrect';
            } else {
                $passwordChanged = true;
                $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            }
        }
    }

   // Handle profile photo upload
$profilePhoto = $user['profile_photo'];
if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    // Create directory if it doesn't exist
    $uploadDir = 'uploads/profile_photos/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true); // Create with full permissions
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = mime_content_type($_FILES['profile_photo']['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        $errors['profile_photo'] = 'Only JPG, PNG, and GIF images are allowed';
    } elseif ($_FILES['profile_photo']['size'] > 2 * 1024 * 1024) { // 2MB
        $errors['profile_photo'] = 'Image size must be less than 2MB';
    } else {
        // Generate unique filename
        $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
        $newFilename = 'user_' . $userId . '_' . time() . '.' . $ext;
        $uploadPath = $uploadDir . $newFilename;
        
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $uploadPath)) {
            // Delete old photo if it's not the default
            if ($profilePhoto && $profilePhoto !== 'img/default-avatar.png' && file_exists($profilePhoto)) {
                unlink($profilePhoto);
            }
            $profilePhoto = $uploadPath;
        } else {
            $errors['profile_photo'] = 'Failed to upload image. Please try again.';
            // For debugging - check directory permissions
            error_log("Upload failed. Directory writable: " . (is_writable($uploadDir) ? 'Yes' : 'No'));
        }
    }
}
    // Update database if no errors
    if (empty($errors)) {
        if ($passwordChanged) {
            $updateQ = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, profile_photo = ?, password = ? WHERE id = ?");
            $updateQ->bind_param('sssssi', $name, $email, $phone, $profilePhoto, $newPasswordHash, $userId);
        } else {
            $updateQ = $conn->prepare("UPDATE users SET name = ?, email = ?, phone = ?, profile_photo = ? WHERE id = ?");
            $updateQ->bind_param('ssssi', $name, $email, $phone, $profilePhoto, $userId);
        }
        
        if ($updateQ->execute()) {
            // Update session data
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['profile_photo'] = $profilePhoto;
            
            $success = true;
        } else {
            $errors['general'] = 'Failed to update profile. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Profile | CoRe Coffee</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="styles.css">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { 
            cream: '#F5F1E9', 
            brown: '#8B7259', 
            'dark-brown': '#5D4037' 
          },
          fontFamily: { 
            serif: ['Playfair Display', 'serif'], 
            sans: ['Inter', 'sans-serif'] 
          }
        }
      }
    }
  </script>
</head>
<body class="min-h-screen bg-cream font-sans">
  <!-- Navigation -->
  <header class="bg-white shadow sticky top-0 z-40 h-16 flex items-center justify-between px-6">
    <div class="flex items-center gap-3">
      <img src="<?php echo htmlspecialchars($user['profile_photo'] ?: 'img/default-avatar.png'); ?>" 
           class="w-10 h-10 rounded-full object-cover ring-2 ring-brown/30" alt="avatar">
      <span class="text-brown font-medium">Edit Profile</span>
    </div>
    <a href="user_dashboard.php" class="px-4 py-2 bg-brown text-cream rounded hover:bg-dark-brown transition">← Back to Dashboard</a>
  </header>

  <main class="max-w-3xl mx-auto p-6">
    <h1 class="text-2xl font-serif text-dark-brown mb-6">Edit Your Profile</h1>
    
    <?php if ($success): ?>
      <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
        Profile updated successfully!
      </div>
    <?php elseif (!empty($errors['general'])): ?>
      <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
        <?php echo htmlspecialchars($errors['general']); ?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="bg-white shadow rounded p-6 space-y-6">
      <!-- Profile Photo -->
      <div>
        <label class="block text-brown text-sm font-medium mb-2">Profile Photo</label>
        <div class="flex items-center space-x-6">
          <div class="relative">
            <img src="<?php echo htmlspecialchars($user['profile_photo'] ?: 'img/default-avatar.png'); ?>" 
                 class="w-20 h-20 rounded-full object-cover ring-2 ring-brown/30" 
                 id="profile-photo-preview">
            <input type="file" name="profile_photo" id="profile-photo-input" 
                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" 
                   accept="image/*">
          </div>
          <div>
            <button type="button" onclick="document.getElementById('profile-photo-input').click()" 
                    class="px-4 py-2 bg-cream text-brown rounded hover:bg-brown hover:text-cream transition">
              Change Photo
            </button>
            <?php if (!empty($errors['profile_photo'])): ?>
              <p class="mt-1 text-sm text-red-600"><?php echo htmlspecialchars($errors['profile_photo']); ?></p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Name -->
      <div>
        <label for="name" class="block text-brown text-sm font-medium mb-2">Full Name</label>
        <input type="text" id="name" name="name" 
               value="<?php echo htmlspecialchars($_POST['name'] ?? $user['name']); ?>" 
               class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-1 focus:ring-brown <?php echo !empty($errors['name']) ? 'border-red-500' : 'border-gray-300'; ?>">
        <?php if (!empty($errors['name'])): ?>
          <p class="mt-1 text-sm text-red-600"><?php echo htmlspecialchars($errors['name']); ?></p>
        <?php endif; ?>
      </div>

      <!-- Email -->
      <div>
        <label for="email" class="block text-brown text-sm font-medium mb-2">Email</label>
        <input type="email" id="email" name="email" 
               value="<?php echo htmlspecialchars($_POST['email'] ?? $user['email']); ?>" 
               class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-1 focus:ring-brown <?php echo !empty($errors['email']) ? 'border-red-500' : 'border-gray-300'; ?>">
        <?php if (!empty($errors['email'])): ?>
          <p class="mt-1 text-sm text-red-600"><?php echo htmlspecialchars($errors['email']); ?></p>
        <?php endif; ?>
      </div>

      <!-- Phone -->
      <div>
        <label for="phone" class="block text-brown text-sm font-medium mb-2">Phone Number</label>
        <input type="tel" id="phone" name="phone" 
               value="<?php echo htmlspecialchars($_POST['phone'] ?? $user['phone']); ?>" 
               class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-1 focus:ring-brown <?php echo !empty($errors['phone']) ? 'border-red-500' : 'border-gray-300'; ?>">
        <?php if (!empty($errors['phone'])): ?>
          <p class="mt-1 text-sm text-red-600"><?php echo htmlspecialchars($errors['phone']); ?></p>
        <?php endif; ?>
      </div>

      <!-- Password Change Section -->
      <div class="pt-4 border-t border-gray-200">
        <h3 class="text-lg font-medium text-brown mb-4">Change Password</h3>
        
        <!-- Current Password -->
        <div class="mb-4">
          <label for="current_password" class="block text-brown text-sm font-medium mb-2">Current Password</label>
          <input type="password" id="current_password" name="current_password" 
                 class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-1 focus:ring-brown <?php echo !empty($errors['current_password']) ? 'border-red-500' : 'border-gray-300'; ?>">
          <?php if (!empty($errors['current_password'])): ?>
            <p class="mt-1 text-sm text-red-600"><?php echo htmlspecialchars($errors['current_password']); ?></p>
          <?php endif; ?>
        </div>

        <!-- New Password -->
        <div class="mb-4">
          <label for="new_password" class="block text-brown text-sm font-medium mb-2">New Password</label>
          <input type="password" id="new_password" name="new_password" 
                 class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-1 focus:ring-brown <?php echo !empty($errors['new_password']) ? 'border-red-500' : 'border-gray-300'; ?>">
          <?php if (!empty($errors['new_password'])): ?>
            <p class="mt-1 text-sm text-red-600"><?php echo htmlspecialchars($errors['new_password']); ?></p>
          <?php else: ?>
            <p class="mt-1 text-sm text-gray-500">Leave blank to keep current password</p>
          <?php endif; ?>
        </div>

        <!-- Confirm Password -->
        <div>
          <label for="confirm_password" class="block text-brown text-sm font-medium mb-2">Confirm New Password</label>
          <input type="password" id="confirm_password" name="confirm_password" 
                 class="w-full px-3 py-2 border rounded focus:outline-none focus:ring-1 focus:ring-brown <?php echo !empty($errors['confirm_password']) ? 'border-red-500' : 'border-gray-300'; ?>">
          <?php if (!empty($errors['confirm_password'])): ?>
            <p class="mt-1 text-sm text-red-600"><?php echo htmlspecialchars($errors['confirm_password']); ?></p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Submit Button -->
      <div class="pt-4">
        <button type="submit" 
                class="w-full px-4 py-3 bg-brown text-cream rounded hover:bg-dark-brown transition font-medium">
          Save Changes
        </button>
      </div>
    </form>
  </main>

  <script>
    // Preview profile photo before upload
    document.getElementById('profile-photo-input').addEventListener('change', function(e) {
      const file = e.target.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = function(event) {
          document.getElementById('profile-photo-preview').src = event.target.result;
        };
        reader.readAsDataURL(file);
      }
    });
  </script>
</body>
</html>