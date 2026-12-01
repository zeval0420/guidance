<?php
if (!isset($formTitle)) {
    http_response_code(404);
    exit;
}

$asset_base = '../';
$system_name = 'Guidance Forms';
header('Cache-Control: no-store');

if (($adminOnly ?? false) && session_status() !== PHP_SESSION_ACTIVE) {
    require __DIR__ . '/../helperFiles/session_handler.php';
} elseif (!isset($_SESSION)) {
    // Public slips should stay available even if an old admin session has expired.
    session_start(['read_and_close' => true]);
}

if ($adminOnly ?? false) {
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ../index.php?redirect=interview-report.php');
        exit;
    }
}

$returnToHub = ($_SESSION['role'] ?? '') === 'admin'
    && time() - ($_SESSION['last_activity'] ?? 0) <= 28800;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($formTitle) ?></title>
    <link rel="icon" href="../img/logo.png">
    <link rel="stylesheet" href="../css/universal.css">
    <link rel="stylesheet" href="../css/header.css">
    <link rel="stylesheet" href="../css/guidance-forms.css">
</head>
<body class="guidance-form-page">
    <?php require __DIR__ . '/../helperFiles/header.php'; ?>
    <main class="guidance-form-main<?= ($widePage ?? false) ? ' guidance-form-wide' : '' ?>">
        <nav class="guidance-form-nav" aria-label="Guidance navigation">
            <?php if (isset($dashboardLink)): ?>
                <a href="call-slip-dashboard.php">Back to Call Slip Dashboard</a>
            <?php elseif ($returnToHub): ?>
                <a href="../admin/hub.php">Back to Guidance Hub</a>
            <?php else: ?>
                <a href="../index.php">Back to main page</a>
            <?php endif; ?>
        </nav>
        <article class="guidance-form-card">
            <header class="guidance-form-heading">
                <p><?= htmlspecialchars($formInstitution ?? 'Philippine Science High School System') ?></p>
                <h1><?= htmlspecialchars($formTitle) ?></h1>
                <?php if (($formInstructions ?? null) !== ''): ?>
                    <p class="guidance-form-instructions"><?= htmlspecialchars($formInstructions ?? 'Fill in this form, then print it or save it as a PDF from the print dialog. Entries stay in this tab.') ?></p>
                <?php endif; ?>
            </header>
            <?php if (($formMode ?? 'print') !== 'display'): ?>
            <form id="guidance-form" method="post" autocomplete="off">
                <?php if (($formMode ?? 'print') === 'print'): ?>
                <script src="guidance-forms.js"></script>
                <?php endif; ?>
            <?php endif; ?>
