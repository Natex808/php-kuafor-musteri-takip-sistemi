<?php
require __DIR__ . '/../inc/fonksiyonlar.php';
$_SESSION = [];
session_destroy();
header('Location: giris.php');
exit;
