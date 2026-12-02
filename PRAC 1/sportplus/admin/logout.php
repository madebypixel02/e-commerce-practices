<?php
require '../includes/bootstrap.php';
unset($_SESSION['admin']);
session_regenerate_id(true);
redirect('index.php');
