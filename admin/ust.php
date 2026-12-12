<?php
// Admin sayfalarının ortak üst kısmı ($baslik ve $ayar önceden tanımlı olmalı)
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($baslik) ?> · Yönetim</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header class="ust sabit">
    <div class="kapsayici">
        <span class="logo" lang="en"><?= e($ayar['isletme_adi']) ?> · Panel</span>
        <nav>
            <a href="../index.php" class="ust-link">← Siteye dön</a>
            <a href="cikis.php" class="ust-link">Çıkış</a>
        </nav>
    </div>
</header>
<main class="kapsayici admin-main">
