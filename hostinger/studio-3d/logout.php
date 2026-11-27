<?php
declare(strict_types=1);
require __DIR__ . '/_lib.php';
flowba_session();
$_SESSION = [];
session_destroy();
header('Location: ./', true, 303);
