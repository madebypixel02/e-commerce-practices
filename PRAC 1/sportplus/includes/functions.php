<?php
// escape before printing in the html (XSS)
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// spanish format 1.234,50 €
function money($amount)
{
    return number_format((float) $amount, 2, ',', '.') . ' €';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// prepared SELECT, returns all the rows
function db_select($db, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($db, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function get_categories($db)
{
    return db_select($db, 'SELECT category_id, name, description, image FROM category ORDER BY name');
}

// cart in $_SESSION['cart'] as [product_id => units]

function cart_init()
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

function cart_count()
{
    cart_init();
    return array_sum($_SESSION['cart']);
}

// cart lines with the product data, prices allways come from the database
function cart_lines($db)
{
    cart_init();
    if (empty($_SESSION['cart'])) {
        return [];
    }
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_select(
        $db,
        "SELECT product_id, name, price, stock, image FROM product WHERE product_id IN ($placeholders)",
        str_repeat('i', count($ids)),
        $ids
    );
    $lines = [];
    foreach ($rows as $row) {
        $units = $_SESSION['cart'][$row['product_id']];
        $row['units'] = $units;
        $row['line_total'] = $units * $row['price'];
        $lines[] = $row;
    }
    return $lines;
}

function cart_total($lines)
{
    return array_sum(array_column($lines, 'line_total'));
}

function flash($message = null)
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $msg = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $msg;
}
