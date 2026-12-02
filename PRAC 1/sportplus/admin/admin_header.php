<?php $message = flash(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(($pageTitle ?? 'Admin') . ' | ' . STORE_NAME . ' admin') ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin">
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="orders.php">Sport<span>+</span> <small>admin</small></a>
        <?php if (!empty($_SESSION['admin'])): ?>
            <nav class="main-nav">
                <a href="orders.php">Orders</a>
                <a href="../index.php">View store</a>
            </nav>
            <a class="cart-link" href="logout.php">Log out</a>
        <?php endif; ?>
    </div>
</header>
<main class="container">
<?php if ($message): ?>
    <div class="alert alert-<?= h($message['type']) ?>"><?= h($message['text']) ?></div>
<?php endif; ?>
