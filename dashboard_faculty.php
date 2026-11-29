<?php
require_once __DIR__ . '/auth.php';
require_role('faculty');
$csrf = csrf_token();

$st = $pdo->prepare("SELECT employee_no, fullname, department, position, status FROM faculty WHERE id = ?");
$st->execute([(int)($_SESSION['faculty_id'] ?? 0)]);
$me = $st->fetch();

$name = htmlspecialchars($_SESSION['fullname']);
$email = htmlspecialchars($_SESSION['email']);
$first = htmlspecialchars(explode(' ', $_SESSION['fullname'])[0]);
$initial = strtoupper(substr($name, 0, 1));
$dept = $me ? htmlspecialchars($me['department']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= $csrf ?>">
<title>My Portal | Integrated Faculty Loading & Payroll</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="app-page" data-dept="<?= $dept ?>">
<div class="scrim" id="scrim"></div>

<aside class="sidebar">
    <div class="side-brand"><div class="brand-mark small">IF</div><div><strong>IFLPS</strong><small>Faculty Portal</small></div></div>
    <?php if ($me): ?>
    <div class="dept-chip"><small>Department</small><?= $dept ?></div>
    <nav id="nav">
        <a href="#/overview" data-route="overview"><span class="nav-ico">⌂</span><span>My Overview</span></a>
        <a href="#/myload" data-route="myload"><span class="nav-ico">▤</span><span>My Teaching Load</span></a>
        <a href="#/department" data-route="department"><span class="nav-ico">☺</span><span>My Department</span></a>
        <a href="#/payslips" data-route="payslips"><span class="nav-ico">₱</span><span>My Payslips</span></a>
    </nav>
    <?php else: ?><nav id="nav"></nav><?php endif; ?>
    <div class="side-bottom">
        <div class="user-mini"><div class="avatar"><?= $initial ?></div><div><strong><?= $name ?></strong><small><?= $email ?></small></div></div>
        <a class="logout" href="logout.php">↪ Sign out</a>
    </div>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="top-left">
            <button class="menu-btn" id="menuBtn" aria-label="Open menu">☰</button>
            <div><span class="mini-label" id="crumb"><?= strtoupper($dept) ?: 'FACULTY PORTAL' ?></span><h1 id="pageTitle">Hello, <?= $first ?>.</h1></div>
        </div>
        <div class="top-actions"><div class="clock" id="clock"></div><div class="profile-chip"><?= $initial ?></div></div>
    </header>

<?php if (!$me): ?>
    <article class="panel center-card">
        <div class="empty-icon">!</div>
        <h3>Your account isn’t linked yet</h3>
        <p class="hint" style="margin-top:8px">Your sign-in works, but it isn’t connected to a faculty record. Please ask the administrator to link your account to your faculty profile (Accounts page), then sign in again.</p>
        <a class="btn solid" style="margin-top:14px" href="logout.php">Sign out</a>
    </article>
<?php else: ?>

    <!-- OVERVIEW -->
    <section class="view" id="view-overview" data-title="Hello, <?= $first ?>." data-crumb="<?= strtoupper($dept) ?>">
        <div class="welcome-banner">
            <div>
                <span class="mini-label light"><?= $dept ?></span>
                <h2>Welcome back, <?= $first ?>.</h2>
                <p><?= htmlspecialchars($me['position']) ?> · Employee no. <?= htmlspecialchars($me['employee_no']) ?> · <?= htmlspecialchars($me['status']) ?></p>
                <div class="banner-actions">
                    <a class="btn light" href="#/myload">My teaching load</a>
                    <a class="btn light" href="#/payslips">My payslips</a>
                </div>
            </div>
            <div class="banner-symbol">✦</div>
        </div>
        <div class="stat-grid">
            <article class="stat-card" data-go="myload"><span class="stat-label">WEEKLY HOURS</span><strong id="s-hours">—</strong><small>Across all my subjects</small></article>
            <article class="stat-card" data-go="myload"><span class="stat-label">TOTAL UNITS</span><strong id="s-units">—</strong><small id="s-subjects">&nbsp;</small></article>
            <article class="stat-card" data-go="department"><span class="stat-label">DEPARTMENT</span><strong id="s-dept">—</strong><small id="s-dept-sub">&nbsp;</small></article>
            <article class="stat-card" data-go="payslips"><span class="stat-label">LATEST NET PAY</span><strong id="s-net">—</strong><small id="s-net-sub">&nbsp;</small></article>
        </div>
        <div class="content-grid">
            <article class="panel">
                <div class="panel-head"><div><span class="mini-label">MY SCHEDULE</span><h3>Subjects I teach</h3></div><a class="btn outline-btn" href="#/myload">Full load →</a></div>
                <div id="schedule"></div>
            </article>
            <article class="panel">
                <div class="panel-head"><div><span class="mini-label">DEPARTMENT</span><h3>At a glance</h3></div></div>
                <div id="deptSnap"></div>
                <div class="divider"></div>
                <div class="status-row"><span class="status-bullet"></span><div><strong>Private by design</strong><p>You only see your own pay. Department colleagues show teaching info only.</p></div></div>
            </article>
        </div>
    </section>

    <!-- MY LOAD -->
    <section class="view" id="view-myload" data-title="My teaching load" data-crumb="<?= strtoupper($dept) ?>">
        <article class="panel">
            <div class="panel-head">
                <div><span class="mini-label">ASSIGNED SUBJECTS</span><h3>Teaching load</h3></div>
                <div class="toolbar"><button class="btn ghost" id="exportLoad">Export CSV</button><button class="btn ghost" onclick="window.print()">Print</button></div>
            </div>
            <div class="table-wrap"><table>
                <thead><tr><th>Subject</th><th>Section</th><th>Schedule</th><th>Term</th><th class="num">Units</th><th class="num">Hrs/wk</th></tr></thead>
                <tbody id="tb-myload"></tbody><tfoot id="tf-myload"></tfoot>
            </table></div>
        </article>
    </section>

    <!-- DEPARTMENT -->
    <section class="view" id="view-department" data-title="My department" data-crumb="<?= strtoupper($dept) ?>">
        <div class="stat-grid" style="grid-template-columns:repeat(3,1fr)">
            <article class="stat-card"><span class="stat-label">FACULTY</span><strong id="d-faculty">—</strong><small>Active members</small></article>
            <article class="stat-card"><span class="stat-label">SUBJECTS OFFERED</span><strong id="d-subjects">—</strong><small>Assigned sections</small></article>
            <article class="stat-card"><span class="stat-label">DEPARTMENT HOURS</span><strong id="d-hours">—</strong><small>Per week</small></article>
        </div>
        <article class="panel" style="margin-bottom:18px">
            <div class="panel-head"><div><span class="mini-label">COLLEAGUES</span><h3>Faculty in <?= $dept ?></h3></div><input class="search" id="q-dept" placeholder="Search colleagues…"></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Faculty</th><th>Position</th><th class="num">Subjects</th><th class="num">Hrs/wk</th><th>Status</th></tr></thead>
                <tbody id="tb-colleagues"></tbody>
            </table></div>
        </article>
        <article class="panel">
            <div class="panel-head"><div><span class="mini-label">OFFERINGS</span><h3>Department subjects</h3></div><button class="btn ghost" id="exportDept">Export CSV</button></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Subject</th><th>Section</th><th>Schedule</th><th>Instructor</th><th class="num">Hrs/wk</th></tr></thead>
                <tbody id="tb-deptloads"></tbody>
            </table></div>
        </article>
    </section>

    <!-- PAYSLIPS -->
    <section class="view" id="view-payslips" data-title="My payslips" data-crumb="PAYROLL">
        <article class="panel">
            <div class="panel-head"><div><span class="mini-label">PRIVATE</span><h3>Pay history</h3></div><button class="btn ghost" id="exportSlips">Export CSV</button></div>
            <p class="hint">Payslips appear here after the payroll office approves them.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Period</th><th class="num">Hours</th><th class="num">Gross</th><th class="num">Deductions</th><th class="num">Net pay</th><th>Status</th><th></th></tr></thead>
                <tbody id="tb-slips"></tbody>
            </table></div>
        </article>
    </section>

<?php endif; ?>
</main>

<div class="modal-back" id="m-slip"><div class="modal payslip" id="slipBody"></div></div>
<div class="toasts" id="toasts" aria-live="polite"></div>

<script>window.IFLPS_CSRF = document.querySelector('meta[name="csrf-token"]').content;</script>
<script src="assets/core.js"></script>
<?php if ($me): ?><script src="assets/faculty.js"></script>
<?php else: ?><script>IF.$('#menuBtn').addEventListener('click',()=>document.body.classList.toggle('nav-open'));IF.$('#scrim').addEventListener('click',()=>document.body.classList.remove('nav-open'));</script><?php endif; ?>
</body>
</html>