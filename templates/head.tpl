<!DOCTYPE html>

<?php
// dark / light / auto. For "auto" the page starts dark and the script below switches it before the styles are drawn
$themePref = in_array($pageData['theme'] ?? 'dark', ['dark', 'light', 'auto'], true) ? $pageData['theme'] : 'dark';
?>
<html lang="en" data-theme="<?= $themePref === 'light' ? 'light' : 'dark' ?>" data-theme-pref="<?= $themePref ?>">

<head>

    <meta charset="UTF-8">

    <script>
        // "Auto" theme: follow the device and react when the device changes its theme
        (function () {
            var root = document.documentElement;
            var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;
            function sync() {
                if (root.getAttribute('data-theme-pref') === 'auto') {
                    root.setAttribute('data-theme', mq && mq.matches ? 'light' : 'dark');
                }
            }
            sync();
            if (mq) {
                if (mq.addEventListener) { mq.addEventListener('change', sync); }
                else if (mq.addListener) { mq.addListener(sync); }
            }
        })();
    </script>

    <?php if (!empty($pageData['csrf'])): ?>
    <meta name="csrf-token" content="<?= htmlspecialchars($pageData['csrf'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $pageData['title'] ?></title>

    <link rel="shortcut icon" href="/assets/img/logo-dark-70.png" type="image/x-icon">

    <link rel="stylesheet" href="/assets/css/bootstrap.min.css?v=5.3">

    <base href="<?= (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . htmlspecialchars($_SERVER['HTTP_HOST'], ENT_QUOTES, 'UTF-8') . '/' ?>">

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dark_theme.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.3.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <script src="/assets/js/jquery.min.js"></script>

    <script src="/assets/js/bootstrap.bundle.min.js"></script>


</head>