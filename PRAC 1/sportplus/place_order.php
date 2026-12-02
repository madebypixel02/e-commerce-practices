<?php
// step 3, save the order (all in one transaction)
require 'includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || empty($_SESSION['checkout'])
    || empty($_SESSION['checkout_token'])
    || !hash_equals($_SESSION['checkout_token'], $_POST['token'] ?? '')) {
    redirect('checkout.php');
}

$data  = $_SESSION['checkout'];
$lines = cart_lines($db);
if (!$lines) {
    flash(['type' => 'error', 'text' => 'Your cart is empty.']);
    redirect('cart.php');
}
$total = cart_total($lines);

mysqli_begin_transaction($db);
try {
    // customer row for registered and guest
    $stmt = mysqli_prepare($db, 'INSERT INTO customer (customer_type) VALUES (?)');
    mysqli_stmt_bind_param($stmt, 's', $data['customer_type']);
    mysqli_stmt_execute($stmt);
    $customerId = mysqli_insert_id($db);

    // registered ones also go to registered_customer
    if ($data['customer_type'] === 'registered') {
        $stmt = mysqli_prepare(
            $db,
            'INSERT INTO registered_customer (customer_id, full_name, email, password_hash, address, city, postcode)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param(
            $stmt, 'issssss',
            $customerId, $data['full_name'], $data['email'], $data['password_hash'],
            $data['address'], $data['city'], $data['postcode']
        );
        mysqli_stmt_execute($stmt);
    }

    // order with a copy of the shipping data
    $shipName = $data['full_name'] !== '' ? $data['full_name'] : null;
    $stmt = mysqli_prepare(
        $db,
        'INSERT INTO orders (customer_id, status_id, contact_email, ship_name, ship_address, ship_city, ship_postcode, order_total)
         VALUES (?, 1, ?, ?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param(
        $stmt, 'isssssd',
        $customerId, $data['email'], $shipName, $data['address'], $data['city'], $data['postcode'], $total
    );
    mysqli_stmt_execute($stmt);
    $orderId = mysqli_insert_id($db);

    // lines and stock
    $stock = mysqli_prepare($db, 'UPDATE product SET stock = stock - ? WHERE product_id = ? AND stock >= ?');
    $line  = mysqli_prepare(
        $db,
        'INSERT INTO order_line (order_id, line_number, product_id, units, unit_price, line_total)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $number = 1;
    foreach ($lines as $l) {
        mysqli_stmt_bind_param($stock, 'iii', $l['units'], $l['product_id'], $l['units']);
        mysqli_stmt_execute($stock);
        if (mysqli_stmt_affected_rows($stock) !== 1) {
            throw new RuntimeException('There are not enough units of ' . $l['name'] . ' in stock.');
        }
        mysqli_stmt_bind_param($line, 'iiiidd', $orderId, $number, $l['product_id'], $l['units'], $l['price'], $l['line_total']);
        mysqli_stmt_execute($line);
        $number++;
    }

    mysqli_commit($db);
} catch (Throwable $e) {
    mysqli_rollback($db);
    $text = $e instanceof RuntimeException
        ? $e->getMessage()
        : 'The order could not be saved. Please try again.';
    if ($e instanceof mysqli_sql_exception && $e->getCode() === 1062) {
        $text = 'There is already a customer registered with this email.';
    }
    flash(['type' => 'error', 'text' => $text]);
    redirect('cart.php');
}

// all saved, empty the cart and the checkout data
$_SESSION['cart'] = [];
unset($_SESSION['checkout'], $_SESSION['checkout_token']);
$_SESSION['last_order'] = $orderId;

redirect('order_confirmed.php?id=' . $orderId);
