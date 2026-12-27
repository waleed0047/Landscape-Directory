<?php
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
require __DIR__ . '/core/bootstrap.php';
require __DIR__ . '/core/routes.php';
