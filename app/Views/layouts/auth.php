<?php
declare(strict_types=1);

use App\Core\Url;

$pageTitle = $pageTitle ?? 'Acceso';
$assetVer  = APP_ASSET_VERSION;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= Url::e($pageTitle) ?> | <?= Url::e(APP_NAME) ?></title>
    <link rel="icon" href="<?= Url::e(Url::file('favicon.ico?v=' . $assetVer)) ?>" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= Url::e(Url::asset('img/favicon-32x32.png?v=' . $assetVer)) ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= Url::e(Url::asset('img/favicon-16x16.png?v=' . $assetVer)) ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= Url::e(Url::asset('img/apple-touch-icon.png?v=' . $assetVer)) ?>">
    <link href="<?= Url::e(Url::asset('vendor/fonts/fonts.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('vendor/bootstrap/css/bootstrap.min.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css?v=' . $assetVer)) ?>" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('css/styles.css?v=' . $assetVer)) ?>" rel="stylesheet">
</head>
<body class="auth-body">
    <?= $content ?>
    <script src="<?= Url::e(Url::asset('vendor/bootstrap/js/bootstrap.bundle.min.js?v=' . $assetVer)) ?>"></script>
    <script src="<?= Url::e(Url::asset('js/app.js?v=' . $assetVer)) ?>"></script>
</body>
</html>
