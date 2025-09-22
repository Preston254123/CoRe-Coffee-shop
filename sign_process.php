<?php
session_start();
require 'dbconnection.php';

header('Content-Type: application/json');

// Validate request method
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Input validation
$required = ['name', 'username', 'email', 'password', 'confirm-password'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        echo json_encode(['success' => false, 'message' => "Please fill in all required fields"]);
        exit;
    }
}

$name = trim($_POST['name']);
$username = trim($_POST['username']);
$email = trim($_POST['email']);
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'];
$confirm = $_POST['confirm-password'];

// Username validation
if (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
    echo json_encode([
        'success' => false, 
        'message' => 'Username must be 4-20 characters (letters, numbers, underscores only)'
    ]);
    exit;
}

// Password validation
if ($password !== $confirm) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
    exit;
}

if (strlen($password) < 8) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
    exit;
}

// Email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Check if email or username already exists
$checkUser = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
$checkUser->bind_param("ss", $email, $username);
$checkUser->execute();
$checkUser->store_result();

if ($checkUser->num_rows > 0) {
    // Determine which field caused the conflict
    $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $checkEmail->store_result();
    
    if ($checkEmail->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Username already taken']);
    }
    exit;
}
$checkUser->close();

// Handle profile photo upload
$profile_photo_path = 'img/default-avatar.png'; // Default image
if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = $_FILES['profile_photo']['type'];
    
    if (!in_array($fileType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, and GIF images are allowed']);
        exit;
    }

    $uploadDir = "uploads/";
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $extension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
    $fileName = uniqid("user_", true) . '.' . $extension;
    $targetFile = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $targetFile)) {
        $profile_photo_path = $targetFile;
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload profile photo']);
        exit;
    }
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$stmt = $conn->prepare("INSERT INTO users (name, username, email, phone, profile_photo, password, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW())");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("ssssss", $name, $username, $email, $phone, $profile_photo_path, $hashedPassword);

if ($stmt->execute()) {
    // Get the new user's ID
    $user_id = $stmt->insert_id;
    
    // Set session variables
    $_SESSION['user'] = [
        'id' => $user_id,
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'profile_photo' => $profile_photo_path,
        'role' => 'user'
    ];
    
    echo json_encode([
        'success' => true, 
        'message' => 'Account created successfully!',
        'redirect' => 'user_dashboard.php'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>