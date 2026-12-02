<?php
// admin login (user in config.php)
require '../includes/bootstrap.php';

if (!empty($_SESSION['admin'])) {
    redirect('orders.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['user'] ?? '';
    $pass = $_POST['password'] ?? '';
    if (hash_equals(ADMIN_USER, $user) && password_verify($pass, ADMIN_PASS_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        redirect('orders.php');
    }
    $error = 'Wrong user or password.';
}

$pageTitle = 'Login';
require 'admin_header.php';
?>
<form method="post" class="form login-form">
    <h1>Administration</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
    <label for="user">User</label>
    <input type="text" id="user" name="user" required autofocus>
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required>
    <button type="submit" class="btn">Log in</button>
</form>
</main>
</body>
</html>
