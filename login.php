<?php
require 'common.php';

if (isset($_POST['logout'])) {
    session_destroy();
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statement = $db->prepare('SELECT * FROM users WHERE username = ?');
    $statement->execute([trim($_POST['username'])]);
    $user = $statement->fetch();

    if ($user && password_verify($_POST['password'], $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = $user['role'];
        redirect('index.php');
    }
    $error = 'Incorrect username or password.';
}
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Inventory login</title>
<link rel="stylesheet" href="style.css">
<form class="login" method="post">
    <h1>Inventory login</h1>
    <?php if (isset($error)) { ?>
        <p><?= $error ?></p>
    <?php } ?>
    <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
    <label>Username <input name="username" required></label>
    <label>Password <input type="password" name="password" required></label>
    <button>Log in</button>
</form>
</html>
