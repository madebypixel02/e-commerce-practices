<?php
// step 1, registered or guest and the form
// the type goes by GET and the personal data by POST to summary.php
require 'includes/bootstrap.php';

if (cart_count() === 0) {
    flash(['type' => 'error', 'text' => 'Your cart is empty.']);
    redirect('cart.php');
}

$type = $_GET['type'] ?? '';
if (!in_array($type, ['registered', 'guest'], true)) {
    $type = '';
}

// values from before (back from the summary or after an error)
$old    = $_SESSION['checkout_old'] ?? ($_SESSION['checkout'] ?? []);
$errors = $_SESSION['checkout_errors'] ?? [];
unset($_SESSION['checkout_old'], $_SESSION['checkout_errors']);

function old($old, $field)
{
    return h($old[$field] ?? '');
}

$pageTitle = 'Checkout';
require 'includes/header.php';
?>
<p class="breadcrumb"><a href="cart.php">Cart</a> / Checkout</p>
<ol class="steps">
    <li class="current">1. Your details</li><li>2. Summary</li><li>3. Confirmation</li>
</ol>

<?php if ($type === ''): ?>
    <h1>How do you want to buy?</h1>
    <section class="choice">
        <a class="card choice-card" href="checkout.php?type=registered">
            <h2>Register</h2>
            <p>Create an account with your name, email, password and shipping address.</p>
            <span class="btn">Continue as a new customer</span>
        </a>
        <a class="card choice-card" href="checkout.php?type=guest">
            <h2>Guest</h2>
            <p>Buy without an account. We only need your email and shipping address.</p>
            <span class="btn btn-light">Continue as a guest</span>
        </a>
    </section>
<?php else: ?>
    <h1><?= $type === 'registered' ? 'Register and buy' : 'Buy as a guest' ?></h1>
    <p><a href="checkout.php">Change the purchase type</a></p>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" action="summary.php" class="form">
        <input type="hidden" name="customer_type" value="<?= h($type) ?>">

        <?php if ($type === 'registered'): ?>
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?= old($old, 'full_name') ?>" maxlength="120" required>
        <?php endif; ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= old($old, 'email') ?>" maxlength="120" required>

        <?php if ($type === 'registered'): ?>
            <label for="password">Password (at least 8 characters)</label>
            <input type="password" id="password" name="password" minlength="8" required>
            <label for="password2">Repeat the password</label>
            <input type="password" id="password2" name="password2" minlength="8" required>
        <?php endif; ?>

        <label for="address">Shipping address</label>
        <input type="text" id="address" name="address" value="<?= old($old, 'address') ?>" maxlength="200" required>

        <div class="form-row">
            <div>
                <label for="city">City</label>
                <input type="text" id="city" name="city" value="<?= old($old, 'city') ?>" maxlength="80" required>
            </div>
            <div>
                <label for="postcode">Postcode</label>
                <input type="text" id="postcode" name="postcode" value="<?= old($old, 'postcode') ?>" pattern="[0-9]{5}" maxlength="5" required>
            </div>
        </div>

        <button type="submit" class="btn">Continue to the summary</button>
    </form>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
