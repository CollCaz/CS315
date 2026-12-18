<?php
require 'common.php';
requireLogin();

$name = trim($_GET['name'] ?? '');
$category = (int) ($_GET['category'] ?? 0);
$min = $_GET['min'] ?? '';
$max = $_GET['max'] ?? '';

$sql = 'SELECT products.*, categories.name AS category
        FROM products JOIN categories ON products.category_id = categories.id
        WHERE products.name LIKE ?';
$params = ["%$name%"];
if ($category) {
    $sql .= ' AND category_id = ?';
    $params[] = $category;
}
if (is_numeric($min)) {
    $sql .= ' AND price >= ?';
    $params[] = $min;
}
if (is_numeric($max)) {
    $sql .= ' AND price <= ?';
    $params[] = $max;
}
$products = $db->prepare($sql . ' ORDER BY products.name');
$products->execute($params);
$total = $db->query('SELECT SUM(quantity * price) FROM products')->fetchColumn();
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Inventory</title>
<link rel="stylesheet" href="style.css">
<header>
    <h1>Inventory</h1>
    <form method="post" action="login.php">
        <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
        Signed in as <?= escape($_SESSION['role']) ?>
        <button name="logout">Log out</button>
    </form>
</header>
<div class="summary">
    <p>Total inventory value (all products) <strong><?= number_format($total ?? 0, 2) ?></strong></p>
    <a class="button add" href="product.php">Add product</a>
</div>
<form method="get">
    <label>Name <input name="name" value="<?= escape($name) ?>"></label>
    <label>Category
        <select name="category">
            <option value="">All</option>
            <?php foreach ($db->query('SELECT * FROM categories ORDER BY name') as $row) { ?>
                <option value="<?= $row['id'] ?>" <?= $category == $row['id'] ? 'selected' : '' ?>><?= escape($row['name']) ?></option>
            <?php } ?>
        </select>
    </label>
    <label>Min price <input type="number" name="min" min="0" step="0.01" value="<?= escape($min) ?>"></label>
    <label>Max price <input type="number" name="max" min="0" step="0.01" value="<?= escape($max) ?>"></label>
    <button>Search</button>
    <a href="index.php">Clear</a>
</form>
<div class="products">
<table>
    <tr><th>Image</th><th>Name</th><th>Category</th><th>Quantity</th><th>Price</th><th>Actions</th></tr>
    <?php foreach ($products as $product) { ?>
    <tr>
        <td><img src="<?= escape($product['image']) ?>" alt=""></td>
        <td><?= escape($product['name']) ?></td>
        <td><?= escape($product['category']) ?></td>
        <td><?= $product['quantity'] ?></td>
        <td><?= $product['price'] ?></td>
        <td>
            <a class="button" href="product.php?id=<?= $product['id'] ?>">Edit</a>
            <?php if ($_SESSION['role'] === 'admin') { ?>
                <a class="button delete" href="product.php?id=<?= $product['id'] ?>&amp;delete">Delete</a>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
</table>
</div>
</html>
