<?php
//layout blueprint for pages
if (!isset($content)) {   // opened directly instead of through a view
    http_response_code(403);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Darts app') ?></title>
    <link rel="stylesheet" href="/myStyles.css">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <?= $head ?? '' ?>
</head>

<body>
    <?php require __DIR__ . '/Partials/Nav.php'; ?>

    <main class="site-main">
        <?= $content ?>
    </main>

    <?php require __DIR__ . '/Partials/Footer.php'; ?>

    <?= $scripts ?? '' ?>
</body>

</html>