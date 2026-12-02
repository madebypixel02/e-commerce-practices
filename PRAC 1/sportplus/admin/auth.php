<?php
// included in the admin pages, if not loged in go back to the login
if (empty($_SESSION['admin'])) {
    redirect('index.php');
}
