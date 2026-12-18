<?php
session_start();
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(16));
}

function redirect($page) {
    header("Location: $page");
    exit;
}

function escape($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['token'] ?? '') !== $_SESSION['token']) {
    http_response_code(403);
    exit('Invalid form. Reload the page.');
}

function requireLogin() {
    if (!isset($_SESSION['role'])) {
        redirect('login.php');
    }
}

$db = new PDO('mysql:host=localhost;dbname=inventory;charset=utf8mb4', 'root', '');
