<?php
ob_start();
session_start();
require 'dbconnection.php';

// Initialize login attempts if not set
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
}

// Brute-force protection (max 3 attempts)
if ($_SESSION['login_attempts'] >= 3) {
    echo json_encode(['success' => false, 'message' => 'Too many login attempts. Please try again later.']);
    exit;
}

// Validate input
if (empty($_POST['email']) || empty($_POST['password'])) {
    echo json_encode(['success' => false, 'message' => 'Please enter both email and password.']);
    exit;
}

$email = trim($_POST['email']);
$password = trim($_POST['password']);

function setUserSession($user, $role) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'profile_photo' => $user['profile_photo'] ?? 'img/default-avatar.png',
        'role' => $role
    ];
}

// Check admin table first
$adminQuery = "SELECT id, admin_name AS name, email, password, profile_photo FROM admin WHERE email = ? LIMIT 1";
if ($stmt = $conn->prepare($adminQuery)) {
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $admin = $result->fetch_assoc();
        if (password_verify($password, $admin['password'])) {
            setUserSession($admin, 'admin');
            $stmt->close();
            echo json_encode(['success' => true, 'redirect' => 'admin_dashboard.php']);
            exit;
        }
    }
    $stmt->close();
}

// Check users table
$userQuery = "SELECT id, name, email, password, profile_photo FROM users WHERE email = ? LIMIT 1";
if ($stmt = $conn->prepare($userQuery)) {
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            setUserSession($user, 'user');
            $stmt->close();
            echo json_encode(['success' => true, 'redirect' => 'user_dashboard.php']);
            exit;
        }
    }
    $stmt->close();
}

// If we get here, login failed
$_SESSION['login_attempts']++;
echo json_encode(['success' => false, 'message' => 'Invalid email or password. Attempts: '.$_SESSION['login_attempts']]);
exit;
?>