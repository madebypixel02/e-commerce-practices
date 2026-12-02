<?php
// step 2, check the form and show the summary
// the data stays in the session until the customer confirms
require 'includes/bootstrap.php';

if (cart_count() === 0) {
    flash(['type' => 'error', 'text' => 'Your cart is empty.']);
    redirect('cart.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = ($_POST['customer_type'] ?? '') === 'registered' ? 'registered' : 'guest';

    $data = [
        'customer_type' => $type,
        'full_name'     => trim($_POST['full_name'] ?? ''),
        'email'         => trim($_POST['email'] ?? ''),
        'address'       => trim($_POST['address'] ?? ''),
        'city'          => trim($_POST['city'] ?? ''),
        'postcode'      => trim($_POST['postcode'] ?? ''),
    ];
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // the browser checks this too but it can be skiped so check it again
    $errors = [];
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'The email address is not valid.';
    }
    if ($data['address'] === '' || $data['city'] === '') {
        $errors[] = 'The shipping address and the city are required.';
    }
    if (!preg_match('/^[0-9]{5}$/', $data['postcode'])) {
        $errors[] = 'The postcode must have 5 digits.';
    }
    if ($type === 'registered') {
        if ($data['full_name'] === '') {
            $errors[] = 'The full name is required.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'The password must have at least 8 characters.';
        } elseif ($password !== $password2) {
            $errors[] = 'The two passwords do not match.';
        }
        $exists = db_select($db, 'SELECT customer_id FROM registered_customer WHERE email = ?', 's', [$data['email']]);
        if ($exists) {
            $errors[] = 'There is already a customer registered with this email. Use another email or buy as a guest.';
        }
    } else {
        $data['full_name'] = '';
    }

    if ($errors) {
        $_SESSION['checkout_errors'] = $errors;
        $_SESSION['checkout_old'] = $data;
        redirect('checkout.php?type=' . $type);
    }

    // keep only the hash
    $data['password_hash'] = $type === 'registered' ? password_hash($password, PASSWORD_DEFAULT) : null;
    $_SESSION['checkout'] = $data;
    // token so the order is confirmed only once
    $_SESSION['checkout_token'] = bin2hex(random_bytes(16));

    // PRG so reloading does not send the form again
    redirect('summary.php');
}

if (empty($_SESSION['checkout'])) {
    redirect('checkout.php');
}

$data  = $_SESSION['checkout'];
$lines = cart_lines($db);
$total = cart_total($lines);

$pageTitle = 'Order summary';
require 'includes/header.php';
?>
<p class="breadcrumb"><a href="cart.php">Cart</a> / <a href="checkout.php?type=<?= h($data['customer_type']) ?>">Checkout</a> / Summary</p>
<ol class="steps">
    <li class="done">1. Your details</li><li class="current">2. Summary</li><li>3. Confirmation</li>
</ol>
<h1>Order summary</h1>

<div class="summary">
    <section class="box">
        <h2><?= $data['customer_type'] === 'registered' ? 'New registered customer' : 'Guest customer' ?></h2>
        <dl>
            <?php if ($data['customer_type'] === 'registered'): ?>
                <dt>Full name</dt><dd><?= h($data['full_name']) ?></dd>
            <?php endif; ?>
            <dt>Email</dt><dd><?= h($data['email']) ?></dd>
            <?php if ($data['customer_type'] === 'registered'): ?>
                <dt>Password</dt><dd>•••••••• (stored encrypted)</dd>
            <?php endif; ?>
            <dt>Shipping address</dt>
            <dd><?= h($data['address']) ?><br><?= h($data['postcode']) ?> <?= h($data['city']) ?></dd>
        </dl>
        <a href="checkout.php?type=<?= h($data['customer_type']) ?>">Edit my details</a>
    </section>

    <section class="box">
        <h2>Products</h2>
        <table class="table">
            <thead><tr><th>Product</th><th>Units</th><th>Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($lines as $line): ?>
                <tr>
                    <td><?= h($line['name']) ?></td>
                    <td><?= (int) $line['units'] ?> × <?= money($line['price']) ?></td>
                    <td><?= money($line['line_total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="2">Total</th><th><?= money($total) ?></th></tr></tfoot>
        </table>
        <a href="cart.php">Edit the cart</a>
    </section>
</div>

<form method="post" action="place_order.php" class="actions">
    <input type="hidden" name="token" value="<?= h($_SESSION['checkout_token']) ?>">
    <button type="submit" class="btn">Confirm order</button>
</form>
<?php require 'includes/footer.php'; ?>
