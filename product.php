<?php
require 'common.php';
requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$delete = isset($_GET['delete']);
if ($delete && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Only admins can delete products.');
}

$product = [];
if ($id || $delete) {
    $statement = $db->prepare('SELECT * FROM products WHERE id = ?');
    $statement->execute([$id]);
    $product = $statement->fetch();
    if (!$product) {
        exit('Product not found.');
    }
}

$categories = [];
foreach ($db->query('SELECT id, name FROM categories ORDER BY name') as $row) {
    $categories[$row['id']] = $row['name'];
}

if ($delete) {
    $title = 'Delete product';
} elseif ($id) {
    $title = 'Edit product';
} else {
    $title = 'Add product';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($delete) {
        $statement = $db->prepare('DELETE FROM products WHERE id = ?');
        $statement->execute([$id]);
        unlink($product['image']);
        redirect('index.php');
    }

    $name = trim($_POST['name']);
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $category = (int) $_POST['category'];
    if ($name === '' || mb_strlen($name) > 100 || !isset($categories[$category])) {
        exit('Check the product name and category.');
    }
    if (!ctype_digit($quantity) || $quantity > 4294967295) {
        exit('Quantity must be a whole number from 0 to 4294967295.');
    }
    if (!is_numeric($price) || $price < 0 || $price > 99999999.99 || round($price, 2) != $price) {
        exit('Enter a price from 0 to 99999999.99 with up to two decimal places.');
    }

    $image = $product['image'] ?? '';
    $file = $_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE];
    if (!$id || $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2097152) {
            exit('Upload an image up to 2 MB.');
        }
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $type = mime_content_type($file['tmp_name']);
        if (!isset($extensions[$type]) || !getimagesize($file['tmp_name'])) {
            exit('Choose a JPEG or PNG image.');
        }
        if (!is_dir('uploads')) {
            mkdir('uploads');
        }
        $image = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $extensions[$type];
        if (!move_uploaded_file($file['tmp_name'], $image)) {
            exit('Could not save the image.');
        }
    }

    if ($id) {
        $statement = $db->prepare('UPDATE products SET name=?, quantity=?, price=?, category_id=?, image=? WHERE id=?');
        $statement->execute([$name, $quantity, $price, $category, $image, $id]);
        if ($image !== $product['image']) {
            unlink($product['image']);
        }
    } else {
        $statement = $db->prepare('INSERT INTO products (name, quantity, price, category_id, image) VALUES (?, ?, ?, ?, ?)');
        $statement->execute([$name, $quantity, $price, $category, $image]);
    }
    redirect('index.php');
}
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?></title>
<link rel="stylesheet" href="style.css">
<h1><?= $title ?></h1>
<form method="post" enctype="multipart/form-data">
    <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
    <?php if ($delete) { ?>
        Delete <?= escape($product['name']) ?> and its image?
        <button class="delete">Confirm deletion</button>
    <?php } else { ?>
        <label>Name <input name="name" maxlength="100" required value="<?= escape($product['name'] ?? '') ?>"></label>
        <label>Quantity <input type="number" name="quantity" min="0" max="4294967295" required value="<?= $product['quantity'] ?? '' ?>"></label>
        <label>Price <input type="number" name="price" min="0" max="99999999.99" step="0.01" required value="<?= $product['price'] ?? '' ?>"></label>
        <label>Category
            <select name="category" required>
                <?php foreach ($categories as $key => $name) { ?>
                    <option value="<?= $key ?>" <?= ($product['category_id'] ?? 0) == $key ? 'selected' : '' ?>><?= escape($name) ?></option>
                <?php } ?>
            </select>
        </label>
        <label><?= $id ? 'Replace image (optional)' : 'Image' ?> (JPEG or PNG, up to 2 MB)
            <input type="file" name="image" accept="image/jpeg,image/png" <?= $id ? '' : 'required' ?>>
        </label>
        <button>Save</button>
    <?php } ?>
    <a href="index.php">Cancel</a>
</form>
</html>
