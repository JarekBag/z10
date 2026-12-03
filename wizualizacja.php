<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
z10_require_viewer();
header('Location: panel.php' . (isset($_GET['podklad']) ? '?podklad=' . rawurlencode((string)$_GET['podklad']) : ''));
exit;
