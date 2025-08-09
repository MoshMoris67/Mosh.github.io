<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

// Prevent caching of authenticated pages after logout
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

session_unset();
session_destroy();
set_flash('info', 'You have been logged out.');
redirect('/login.php');