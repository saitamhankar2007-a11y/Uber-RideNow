<?php
/**
 * RideNow — Shared Page Header
 * Expected variables before include:
 *   $pageTitle (string)
 *   $activePage (string)
 *   $bodyClass (string, optional)
 */
$pageTitle = $pageTitle ?? 'RideNow';
$activePage = $activePage ?? '';
$bodyClass = $bodyClass ?? '';
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <title><?= e($pageTitle) ?> — RideNow</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($bodyClass) ?>">
<script>
    window.RIDENOW_CSRF = <?= json_encode($csrfToken) ?>;
</script>
