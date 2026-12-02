<?php
require 'includes/bootstrap.php';

$categories = get_categories($db);
$pageTitle = 'Home';
require 'includes/header.php';
?>
<section class="hero">
    <h1>Everything you need for your sport</h1>
    <p>Choose a category to see its products.</p>
</section>

<section class="grid">
    <?php foreach ($categories as $cat): ?>
        <a class="card" href="category.php?id=<?= (int) $cat['category_id'] ?>">
            <img src="assets/img/categories/<?= h($cat['image']) ?>" alt="<?= h($cat['name']) ?>">
            <div class="card-body">
                <h2><?= h($cat['name']) ?></h2>
                <p><?= h($cat['description']) ?></p>
            </div>
        </a>
    <?php endforeach; ?>
</section>
<?php require 'includes/footer.php'; ?>
