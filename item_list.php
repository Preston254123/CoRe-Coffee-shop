<?php
// items_list.php  –  list of menu items (admin‑only)
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: home.php');
    exit;
}
require 'dbconnection.php';
$items = $conn->query("SELECT id,name,category,price,image,created_at FROM items ORDER BY id ASC");
$adminName = $_SESSION['user']['name'];
$avatar    = $_SESSION['user']['profile_photo'] ?: 'img/default-avatar.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Item List | CoRe Coffee Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="admin.css"><!-- reuse palette -->
  <style>
    thead th{
      @apply bg-brown text-cream text-xs font-semibold uppercase tracking-wider sticky top-0 z-10 px-6 py-3;
    }
    tbody tr:nth-child(even){background:#f9f6f2;}
    tbody tr:hover{background:rgba(139,114,89,.1);}  /* light brown hover */
    td{ @apply px-6 py-3 whitespace-nowrap align-middle; }
  </style>
  <script>tailwind.config={theme:{extend:{colors:{cream:'#F5F1E9',brown:'#8B7259','dark-brown':'#5D4037'},fontFamily:{serif:['Playfair Display','serif'],sans:['Inter','sans-serif']}}}}</script>
</head>
<body class="min-h-screen bg-cream font-sans">
  <!-- Top bar -->
  <header class="bg-white shadow h-16 flex items-center justify-between px-6 sticky top-0 z-30">
    <div class="flex items-center">
      <img src="<?= htmlspecialchars($avatar) ?>" class="w-9 h-9 rounded-full object-cover mr-3 ring-2 ring-brown/30" alt="avatar">
      <span class="text-brown/90 font-medium">Admin | <?= htmlspecialchars($adminName) ?></span>
    </div>
    <div class="flex items-center gap-2">
      <a href="item_add.php" class="inline-flex items-center gap-1 px-4 py-2 bg-brown text-cream rounded hover:bg-dark-brown transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Add Item
      </a>
      <a href="admin_dashboard.php" class="inline-flex items-center gap-1 px-4 py-2 bg-brown/10 text-brown rounded hover:bg-brown/20 transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Dashboard
      </a>
    </div>
  </header>

  <main class="max-w-7xl mx-auto p-6 space-y-6">
    <h1 class="text-3xl font-serif text-dark-brown mb-4">Menu Items <span class="text-brown/60 text-lg">(<?= $items?->num_rows ?? 0 ?>)</span></h1>

    <div class="bg-white shadow-lg rounded-lg overflow-hidden overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead>
          <tr>
            <th>ID</th>
            <th>Photo</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price ($)</th>
            <th>Added</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($items && $items->num_rows): ?>
            <?php foreach($items as $it): ?>
              <tr>
                <td><?= $it['id'] ?></td>
                <td><img src="<?= $it['image'] ?: 'img/default-item.png' ?>" class="w-12 h-12 rounded object-cover ring-1 ring-brown/20"></td>
                <td class="font-medium text-dark-brown"><?= htmlspecialchars($it['name']) ?></td>
                <td class="text-brown/80 capitalize"><?= htmlspecialchars($it['category']) ?></td>
                <td class="text-right pr-6"><?= number_format($it['price'],2) ?></td>
                <td class="text-brown/70 pl-6"><?= date('d M Y', strtotime($it['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="6" class="text-center py-6 text-brown">No items found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>
