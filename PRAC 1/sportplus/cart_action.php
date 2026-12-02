<?php
// all the cart changes come here by POST and then redirect (PRG)
require 'includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

cart_init();
$action    = $_POST['action'] ?? '';
$productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$units     = isset($_POST['units']) ? (int) $_POST['units'] : 1;

function product_stock($db, $productId)
{
    $rows = db_select($db, 'SELECT name, stock FROM product WHERE product_id = ?', 'i', [$productId]);
    return $rows ? $rows[0] : null;
}

switch ($action) {
    case 'add':
        $product = product_stock($db, $productId);
        if (!$product || $units < 1) {
            flash(['type' => 'error', 'text' => 'The product could not be added.']);
            redirect('index.php');
        }
        // if it is already in the cart add the units
        $newUnits = ($_SESSION['cart'][$productId] ?? 0) + $units;
        if ($newUnits > $product['stock']) {
            $newUnits = (int) $product['stock'];
            flash(['type' => 'error', 'text' => 'Only ' . $product['stock'] . ' units of ' . $product['name'] . ' are available.']);
        } else {
            flash(['type' => 'ok', 'text' => $product['name'] . ' added to the cart.']);
        }
        $_SESSION['cart'][$productId] = $newUnits;
        redirect('cart.php');

    case 'update':
        $product = product_stock($db, $productId);
        if ($product && isset($_SESSION['cart'][$productId])) {
            if ($units < 1) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $_SESSION['cart'][$productId] = min($units, (int) $product['stock']);
            }
            flash(['type' => 'ok', 'text' => 'Cart updated.']);
        }
        redirect('cart.php');

    case 'remove':
        unset($_SESSION['cart'][$productId]);
        flash(['type' => 'ok', 'text' => 'Product removed from the cart.']);
        redirect('cart.php');

    case 'empty':
        $_SESSION['cart'] = [];
        flash(['type' => 'ok', 'text' => 'The cart is now empty.']);
        redirect('cart.php');

    default:
        redirect('cart.php');
}
