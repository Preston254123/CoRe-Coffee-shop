<?php
// item_add.php – add new coffee item (admin only)
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: home.php');
    exit;
}
require 'dbconnection.php';

$feedback = null; // success / error message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']);
    $price       = trim($_POST['price']);
    $category    = trim($_POST['category']);
    $description = trim($_POST['description']);

    // basic validation
    if ($name === '' || $price === '') {
        $feedback = ['error','Name and price are required'];
    } else {
        // handle image upload (optional)
        $imagePath = '';
        if (!empty($_FILES['image']['name'])) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $ext       = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $fileName  = uniqid('item_').'.'.$ext;
            $target    = $uploadDir.$fileName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $imagePath = $target;
            } else {
                $feedback = ['error','Image upload failed'];
            }
        }
        if (!$feedback) {
            $stmt = $conn->prepare("INSERT INTO items (name,description,category,price,image) VALUES (?,?,?,?,?)");
            $stmt->bind_param('sssds', $name, $description, $category, $price, $imagePath);
            if ($stmt->execute()) {
                $feedback = ['success','Item added successfully'];
            } else {
                $feedback = ['error','Database error: '.$stmt->error];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Add Item | CoRe Coffee Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="admin.css" />
  <script>
    tailwind.config={theme:{extend:{colors:{cream:'#F5F1E9',brown:'#8B7259','dark-brown':'#5D4037'},fontFamily:{serif:['Playfair Display','serif'],sans:['Inter','sans-serif']}}}}
  </script>
</head>
<body class="min-h-screen bg-cream font-sans">
  <div class="max-w-xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-serif text-dark-brown">Add New Item</h1>
      <a href="admin_dashboard.php" class="text-brown hover:text-dark-brown">← Dashboard</a>
    </div>

    <?php if($feedback): ?>
      <div class="mb-4 px-4 py-3 rounded <?php echo $feedback[0]==='success'?'bg-green-100 text-green-800':'bg-red-100 text-red-800'; ?>">
        <?= htmlspecialchars($feedback[1]) ?>
      </div>
    <?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data" class="space-y-4 bg-white p-6 rounded shadow">
      <div>
        <label class="block mb-1 text-brown">Item Name *</label>
        <input type="text" name="name" required class="w-full border px-3 py-2 rounded" placeholder="e.g. Caramel Latte" />
      </div>

      <div>
        <label class="block mb-1 text-brown">Price (USD) *</label>
        <input type="number" step="0.01" min="0" name="price" required class="w-full border px-3 py-2 rounded" placeholder="4.50" />
      </div>

      <div>
        <label class="block mb-1 text-brown">Category</label>
        <select name="category" class="w-full border px-3 py-2 rounded">
          <option value="Coffee">Coffee</option>
          <option value="Tea">Tea</option>
          <option value="Pastry">Pastry</option>
          <option value="Food">Food</option>
        </select>
      </div>

      <div>
        <label class="block mb-1 text-brown">Description</label>
        <textarea name="description" rows="3" class="w-full border px-3 py-2 rounded" placeholder="Short description..."></textarea>
      </div>

      <div>
        <label class="block mb-1 text-brown">Image (optional)</label>
        <input type="file" name="image" accept="image/*" class="w-full" />
      </div>

      <button type="submit" class="px-6 py-2 bg-brown text-cream rounded hover:bg-dark-brown transition">Add Item</button>
    </form>
  </div>
</body>
</html>
