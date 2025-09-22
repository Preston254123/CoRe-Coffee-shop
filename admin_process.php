<?php
include('dbconnection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $admin_name = $_POST['admin_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $username = $_POST['username'];
    $country = $_POST['country'];
    $profile = $_POST['profile'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Handle file upload
    $photo_path = '';
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $photo_name = time() . "_" . basename($_FILES['profile_photo']['name']);
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $target_path = $upload_dir . $photo_name;
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_path)) {
            $photo_path = $target_path;
        }
    }

    $sql = "INSERT INTO admin (admin_name, email, phone, username, country, profile_photo, profile, password)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssssss", $admin_name, $email, $phone, $username, $country, $photo_path, $profile, $password);

    if (mysqli_stmt_execute($stmt)) {
        echo "<script>alert('✅ Admin registered successfully!'); window.location.href='admin_form.html';</script>";
    } else {
        echo "❌ Error: " . mysqli_error($conn);
    }

    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}
?>
