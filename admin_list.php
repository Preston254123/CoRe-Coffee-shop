<?php
// admin_list.php – list all admin accounts (ascending)
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: home.php');
    exit;
}
require 'dbconnection.php';

$admins = $conn->query("SELECT id, admin_name AS name, username, email, phone, profile_photo, created_at FROM admin ORDER BY id ASC");
$adminName  = $_SESSION['user']['name'];
$avatar     = $_SESSION['user']['profile_photo'] ?: 'img/default-avatar.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin List | CoRe Coffee Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="admin.css">
  <style>
    /* extra table polish like in user_list */
    thead th{@apply bg-brown text-cream text-xs font-semibold uppercase tracking-wider sticky top-0 z-10 px-6 py-3;}
    tbody tr:nth-child(even){background:#f9f6f2;}
    tbody tr:hover{background:rgba(139,114,89,.1);} /* light hover */
    td{@apply px-6 py-3 whitespace-nowrap align-middle;}
  </style>
  <script>
    tailwind.config={theme:{extend:{colors:{cream:'#F5F1E9',brown:'#8B7259','dark-brown':'#5D4037'},fontFamily:{serif:['Playfair Display','serif'],sans:['Inter','sans-serif']}}}}
  </script>
</head>
<body class="min-h-screen bg-cream font-sans">
  <!-- Top bar -->
  <header class="bg-white shadow h-16 flex items-center justify-between px-6 sticky top-0 z-30">
    <div class="flex items-center">
      <img src="<?= htmlspecialchars($avatar) ?>" class="w-9 h-9 rounded-full object-cover mr-3 ring-2 ring-brown/30" alt="avatar">
      <span class="text-brown/90 font-medium">Admin | <?= htmlspecialchars($adminName) ?></span>
    </div>
    <a href="admin_dashboard.php" class="inline-flex items-center gap-1 px-4 py-2 bg-brown text-cream rounded hover:bg-dark-brown transition">
      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
      Dashboard
    </a>
  </header>

  <main class="max-w-7xl mx-auto p-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-4">
      <h1 class="text-3xl font-serif text-dark-brown">Admins <span class="text-brown/60 text-lg">(<?= $admins?->num_rows ?? 0 ?>)</span></h1>
    </div>

    <div class="bg-white shadow-lg rounded-lg overflow-hidden overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead>
          <tr>
            <th>#</th>
            <th>Avatar</th>
            <th>Name</th>
            <th>Username</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Joined</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($admins && $admins->num_rows): ?>
            <?php foreach($admins as $a): ?>
              <tr>
                <td><?= $a['id'] ?></td>
                <td><img src="<?= $a['profile_photo'] ?: 'img/default-avatar.png' ?>" class="w-10 h-10 rounded-full object-cover ring-1 ring-brown/20"></td>
                <td><?= htmlspecialchars($a['name']) ?></td>
                <td class="text-brown/80"><?= htmlspecialchars($a['username']) ?></td>
                <td><?= htmlspecialchars($a['email']) ?></td>
                <td><?= $a['phone'] ? htmlspecialchars($a['phone']) : '<span class=\"text-brown/40\">—</span>' ?></td>
                <td class="text-brown/70"><?= date('d M Y', strtotime($a['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="7" class="text-center py-6 text-brown">No admins found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
