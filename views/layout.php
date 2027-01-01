<?php
/** MHUTU — Layout utama storefront */
$meta = $meta ?? ['title' => setting('site_name'), 'desc' => setting('meta_default_id')];
$lang = current_lang();
$rtl = is_rtl();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" <?= $rtl ? 'dir="rtl"' : '' ?>>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($meta['title']) ?></title>
<meta name="description" content="<?= e($meta['desc']) ?>">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<meta property="og:description" content="<?= e($meta['desc']) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= e(base_url() . setting('og_image')) ?>">
<meta property="og:site_name" content="<?= e(setting('site_name')) ?>">
<?php if (MHUTU_APP_ENV === 'staging'): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<?php if (setting('gsc_verification') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('gsc_verification')) ?>"><?php endif; ?>
<?php if (setting('ga4_id') !== ''): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(setting('ga4_id')) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e(setting('ga4_id')) ?>');</script>
<?php endif; ?>
<link rel="icon" type="image/svg+xml" href="/assets/img/logo-mhutu.svg">
<link rel="stylesheet" href="/assets/css/mhutu.css?v=<?= MHUTU_ASSET_VER ?>">
<script src="/assets/js/hijri.js?v=<?= MHUTU_ASSET_VER ?>" defer></script>
</head>
<body class="<?= $rtl ? 'rtl' : '' ?>">
<?php require __DIR__ . '/partials/header.php'; ?>
<main><?= $content ?? '' ?></main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<?php require __DIR__ . '/partials/wa-widget.php'; ?>
<script src="/assets/js/mhutu.js?v=<?= MHUTU_ASSET_VER ?>" defer></script>
</body>
</html>
