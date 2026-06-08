<!doctype html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>iRegen V3</title>
<?php if (! empty($devServerUrl)): ?>
    <script type="module" src="<?= esc($devServerUrl) ?>/@vite/client"></script>
    <script type="module" src="<?= esc($devServerUrl) ?>/resources/js/app.js"></script>
<?php else: ?>
    <link rel="stylesheet" href="/spa/assets/app.css" />
    <script type="module" src="/spa/assets/app.js"></script>
<?php endif; ?>
</head>
<body class="bg-slate-950 antialiased">
    <div id="app"></div>
</body>
</html>
