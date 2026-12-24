<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/theme.css">
    <script src="assets/theme-init.js"></script>
    <title>GradeFlow · Sign in</title>
</head>

<body class="auth">
    <main class="auth-card"><button class="theme-toggle auth-theme" type="button" aria-label="Switch color theme"
            title="Switch color theme"><?= icon('moon') ?></button><img class="brand-image auth-brand"
            src="assets/gflow.png" alt="GradeFlow Academic Portal">
        <p class="eyebrow">ACADEMIC PORTAL</p>
        <h1>Sign in to GradeFlow</h1>
        <p class="muted">Sign in to access your dashboard.</p>
        <?php $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        if ($f): ?>
            <div class="alert <?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div><?php endif ?>
        <form method="post" data-loading-form><input type="hidden" name="csrf"
                value="<?= e(csrf_token()) ?>"><label>Email<input type="email" name="email" required autofocus
                    autocomplete="username"></label><label>Password<input type="password" name="password" required
                    autocomplete="current-password"></label><button class="primary full sign-in-button"><span
                    class="button-label">Sign in</span><span class="button-spinner" aria-hidden="true"></span></button>
        </form>
    </main>
    <script src="assets/app.js" defer></script>
</body>

</html>
