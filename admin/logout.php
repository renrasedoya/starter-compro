<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

logout_admin();
header('Location: ' . url_path('/admin/login.php'));
exit;
