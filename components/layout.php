<?php
$nav = [['dashboard', 'Dashboard', 'grid', ['admin', 'teacher', 'student']], ['classes', 'Classes & teachers', 'classes', ['admin']], ['monitor', 'Grade monitoring', 'review', ['admin']], ['reports', 'Reports', 'report', ['admin']], ['users', 'User management', 'users', ['admin']], ['encode', 'Grade encoding', 'edit', ['teacher']], ['grades', 'My grades', 'grades', ['student']], ['notifications', 'Notifications', 'bell', ['teacher', 'student']]];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$nq = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
$nq->execute([user()['id']]);
$unread = (int) $nq->fetchColumn();
$showWelcome = !empty($_SESSION['welcome_loading']) && $page === 'dashboard';
unset($_SESSION['welcome_loading']);
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/theme.css">
    <script src="assets/theme-init.js"></script>
    <link rel="icon" type="image/png" href="assets/gflow.png">
    <title><?= e(ucwords(str_replace('-', ' ', $page))) ?> · GradeFlow</title>
</head>

<body><?php if ($showWelcome): ?>
        <div class="welcome-loader" role="status" aria-live="polite">
            <div class="welcome-loader-card"><img src="assets/gflow.png" alt="" /><span class="welcome-orbit"></span>
                <p>Welcome back, <?= e(user()['name']) ?></p><small>Preparing your dashboard</small>
            </div>
        </div><?php endif; ?>
    <div class="app">
        <aside class="sidebar" id="app-sidebar">
            <div class="sidebar-head"><a class="logo" href="index.php"><img class="brand-image sidebar-brand"
                        src="assets/gflow.png" alt="GradeFlow"><span class="logo-copy">Grade<span
                            class="logo-light">Flow</span><small>ACADEMIC PORTAL</small></span></a><button
                    class="sidebar-close" type="button" aria-label="Close navigation"><?= icon('close') ?></button>
            </div>
            <div class="nav-label">WORKSPACE</div>
            <nav aria-label="Main navigation">
                <?php foreach ($nav as [$url, $label, $icon, $roles]): ?>
                    <?php if (in_array(user()['role'], $roles, true)): ?>
                        <a class="nav-item <?= $page === $url ? 'active' : '' ?>" href="index.php?page=<?= $url ?>"
                            aria-label="<?= $label ?>" title="<?= $label ?>" <?= $page === $url ? 'aria-current="page"' : '' ?>><span><?= icon($icon) ?></span><span
                                class="nav-item-label"><?= $label ?></span><?php if ($url === 'notifications' && $unread): ?><b
                                    class="badge"><?= $unread ?></b><?php endif; ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <div class="side-bottom">
                <div class="user-mini"><span class="avatar"><?= e(strtoupper(substr(user()['name'], 0, 1))) ?></span>
                    <div class="user-details">
                        <strong><?= e(user()['name']) ?></strong><small><?= e(ucfirst(user()['role'])) ?></small>
                    </div>
                </div><a class="nav-item" href="index.php?page=logout" aria-label="Sign out"
                    title="Sign out"><span><?= icon('logout') ?></span><span class="nav-item-label">Sign out</span></a>
            </div>
        </aside>
        <main class="main">
            <header class="topbar"><button class="sidebar-toggle" type="button" aria-controls="app-sidebar"
                    aria-expanded="false" aria-label="Open navigation"><?= icon('menu') ?></button>
                <div class="page-heading"><span class="crumb">ACADEMIC YEAR 2026–2027</span>
                    <h1><?= e($page === 'dashboard' ? 'Dashboard' : ucwords(str_replace('-', ' ', $page))) ?></h1>
                </div>
                <div class="top-actions"><button class="theme-toggle" type="button" aria-label="Switch color theme"
                        title="Switch color theme"><?= icon('moon') ?></button>
                    <div class="top-user"><span class="status-dot"></span> <?= e(user()['name']) ?></div>
                </div>
            </header>
            <section class="content"><?php if ($flash): ?>
                    <div class="alert <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
                <?php endif; ?>
                <div class="page-content"><?php include __DIR__ . '/pages.php'; ?></div>
            </section>
        </main>
    </div>
    <script src="assets/app.js" defer></script>
</body>

</html>
