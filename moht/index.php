<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

$basePath = moht_base_path();

if (moht_is_logged_in()) {
    moht_redirect($basePath . '/dashboard/index.php');
}

moht_redirect($basePath . '/auth/login.php');

