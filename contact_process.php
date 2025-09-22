<?php
include("dbconnection.php");

// Check if form was submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Collect data safely
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';

    if ($name && $email && $subject && $message) {
        $sql = "INSERT INTO contact_message (name, email, subject, message) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $subject, $message);

        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('✅ Message sent successfully!'); window.location.href='coffee_home.php';</script>";
        } else {
            echo "❌ Error: " . mysqli_error($conn);
        }

        mysqli_stmt_close($stmt);
    } else {
        echo "⚠️ All fields are required.";
    }

} else {
    echo "🚫 Invalid access. Please use the contact form.";
}

mysqli_close($conn);
?>
