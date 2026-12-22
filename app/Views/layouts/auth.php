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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= Url::e(Url::asset('css/styles.css?v=' . $assetVer)) ?>" rel="stylesheet">
</head>
<body class="auth-body">
    <?= $content ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= Url::e(Url::asset('js/app.js?v=' . $assetVer)) ?>"></script>
</body>
</html>
