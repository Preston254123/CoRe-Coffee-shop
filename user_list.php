<?php
// user_list.php – list all registered users (ascending order)
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: home.php');
    exit;
}
require 'dbconnection.php';

$users = $conn->query("SELECT id, name, username, email, phone, profile_photo, created_at FROM users ORDER BY id ASC");
$adminName = $_SESSION['user']['name'];
$avatar    = $_SESSION['user']['profile_photo'] ?: 'img/default-avatar.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User List | CoRe Coffee Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="admin.css">
  <style>
    /* extra table polish */
    thead th{ @apply text-xs tracking-wide uppercase bg-brown text-cream sticky top-0 z-10; }
    tbody tr:nth-child(even){ @apply bg-cream/60; }
  </style>
  <script>
    tailwind.config = {
      theme:{extend:{colors:{cream:'#F5F1E9',brown:'#8B7259','dark-brown':'#5D4037'},fontFamily:{serif:['Playfair Display','serif'],sans:['Inter','sans-serif']}}}
    }
  </script>
</head>
<body class="min-h-screen bg-cream font-sans">
  <!-- top bar -->
  <header class="bg-white shadow h-16 flex items-center justify-between px-6">
    <div class="flex items-center">
      <img src="<?= htmlspecialchars($avatar) ?>" class="w-9 h-9 rounded-full object-cover mr-3" alt="avatar">
      <span class="text-brown font-medium">Admin | <?= htmlspecialchars($adminName) ?></span>
    </div>
    <a href="admin_dashboard.php" class="px-4 py-2 bg-brown text-cream rounded hover:bg-dark-brown transition">← Dashboard</a>
  </header>

  <main class="max-w-7xl mx-auto p-6">
    <h1 class="text-2xl font-serif text-dark-brown mb-4">Registered Users <span class="text-brown/60 text-base">(<?= $users?->num_rows ?? 0 ?>)</span></h1>

    <div class="bg-white shadow rounded overflow-x-auto">
      <table class="min-w-full text-sm text-left">
        <thead>
          <tr>
            <th class="px-4 py-3">ID</th>
            <th class="px-4 py-3">Avatar</th>
            <th class="px-4 py-3">Name</th>
            <th class="px-4 py-3">Username</th>
            <th class="px-4 py-3">Email</th>
            <th class="px-4 py-3">Phone</th>
            <th class="px-4 py-3">Joined</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($users && $users->num_rows): ?>
            <?php foreach($users as $user): ?>
              <tr class="hover:bg-brown/5">
                <td class="px-4 py-2 align-middle font-medium text-brown/90"><?= $user['id'] ?></td>
                <td class="px-4 py-2 align-middle"><img src="<?= $user['profile_photo'] ?: 'img/default-avatar.png' ?>" class="w-9 h-9 rounded-full object-cover"></td>
                <td class="px-4 py-2 align-middle"><?= htmlspecialchars($user['name']) ?></td>
                <td class="px-4 py-2 align-middle text-brown/80"><?= htmlspecialchars($user['username']) ?></td>
                <td class="px-4 py-2 align-middle"><?= htmlspecialchars($user['email']) ?></td>
                <td class="px-4 py-2 align-middle"><?= $user['phone'] ? htmlspecialchars($user['phone']) : '<span class="text-brown/40">—</span>' ?></td>
                <td class="px-4 py-2 align-middle text-brown/70"><?= date('d M Y', strtotime($user['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="7" class="text-center py-6 text-brown">No users found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
