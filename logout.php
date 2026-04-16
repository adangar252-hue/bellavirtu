<?php
require_once __DIR__ . '/includes/session.php';

unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);
redirect('index.php');
