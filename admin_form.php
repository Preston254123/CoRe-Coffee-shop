<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Admin</title>
</head>
<body>
  <h2>Add New Admin</h2>
  <form action="admin_process.php" method="POST" enctype="multipart/form-data">
    <label>Admin Name:</label><br>
    <input type="text" name="admin_name" required><br><br>

    <label>Email:</label><br>
    <input type="email" name="email" required><br><br>

    <label>Phone:</label><br>
    <input type="text" name="phone"><br><br>

    <label>Username:</label><br>
    <input type="text" name="username" required><br><br>

    <label>Country:</label><br>
    <input type="text" name="country"><br><br>

    <label>Profile Photo:</label><br>
    <input type="file" name="profile_photo" accept="image/*"><br><br>

    <label>Profile Info:</label><br>
    <textarea name="profile" rows="4" cols="40"></textarea><br><br>

    <label>Password:</label><br>
    <input type="password" name="password" required><br><br>

    <button type="submit">Add Admin</button>
  </form>
</body>
</html>
