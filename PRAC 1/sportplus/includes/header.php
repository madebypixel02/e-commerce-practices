<?php
// header of the public pages, needs $db and $pageTitle if there is one
$menuCategories = get_categories($db);
$currentCategory = isset($_GET['id']) && basename($_SERVER['PHP_SELF']) === 'category.php' ? (int) $_GET['id'] : 0;
$message = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h(isset($pageTitle) ? $pageTitle . ' | ' . STORE_NAME : STORE_NAME . ' | Sports store') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="index.php">Sport<span>+</span></a>
        <nav class="main-nav">
            <a href="index.php">Home</a>
            <?php foreach ($menuCategories as $cat): ?>
                <a href="category.php?id=<?= (int) $cat['category_id'] ?>"
                   class="<?= $currentCategory === (int) $cat['category_id'] ? 'active' : '' ?>"><?= h($cat['name']) ?></a>
            <?php endforeach; ?>
        </nav>
        <a class="cart-link" href="cart.php">Cart <span class="badge"><?= cart_count() ?></span></a>
    </div>
</header>
<main class="container">
<?php if ($message): ?>
    <div class="alert alert-<?= h($message['type']) ?>"><?= h($message['text']) ?></div>
<?php endif; ?>
