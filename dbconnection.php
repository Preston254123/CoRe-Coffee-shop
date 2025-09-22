<?php
$host = "localhost";
$username = "root";
$password = "";
$dbname = "coffee";

// Attempt to connect to the database
$conn = mysqli_connect($host, $username, $password, $dbname);

if (!$conn) {
    die("❌ Database connection failed: " . mysqli_connect_error());
}
// ✅ Connected (silent in production)

?>
