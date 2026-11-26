<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

unset($_SESSION['healix_user_id']);
setFlash('success', 'Anda telah keluar dari portal Healix.');
redirectTo('login.php');
