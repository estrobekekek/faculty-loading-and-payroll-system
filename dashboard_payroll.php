<?php
require_once __DIR__ . '/auth.php';
require_role('payroll');
$csrf = csrf_token();
$name = htmlspecialchars($_SESSION['fullname']);
$email = htmlspecialchars($_SESSION['email']);
$first = htmlspecialchars(explode(' ', $_SESSION['fullname'])[0]);
$initial = strtoupper(substr($name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= $csrf ?>">
<title>Payroll | Integrated Faculty Loading & Payroll</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="app-page">
<div class="scrim" id="scrim"></div>

<aside class="sidebar">
    <div class="side-brand"><div class="brand-mark small">IF</div><div><strong>IFLPS</strong><small>Payroll Office</small></div></div>
    <nav id="nav">
        <a href="#/overview" data-route="overview"><span class="nav-ico">⌂</span><span>Overview</span></a>
        <a href="#/processing" data-route="processing"><span class="nav-ico">₱</span><span>Payroll Processing</span></a>
        <a href="#/rates" data-route="rates"><span class="nav-ico">✎</span><span>Faculty Rates</span></a>
        <a href="#/history" data-route="history"><span class="nav-ico">◔</span><span>Payroll History</span></a>
    </nav>
    <div class="side-bottom">
        <div class="user-mini"><div class="avatar"><?= $initial ?></div><div><strong><?= $name ?></strong><small><?= $email ?></small></div></div>
        <a class="logout" href="logout.php">↪ Sign out</a>
    </div>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="top-left">
            <button class="menu-btn" id="menuBtn" aria-label="Open menu">☰</button>
            <div><span class="mini-label" id="crumb">PAYROLL OFFICE</span><h1 id="pageTitle">Payroll overview</h1></div>
        </div>
        <div class="top-actions"><div class="clock" id="clock"></div><div class="profile-chip"><?= $initial ?></div></div>
    </header>

    <!-- OVERVIEW -->
    <section class="view" id="view-overview" data-title="Payroll overview" data-crumb="PAYROLL OFFICE">
        <div class="welcome-banner">
            <div>
                <span class="mini-label light">PAYROLL OFFICE</span>
                <h2>Hello, <?= $first ?>. Let’s close the payroll.</h2>
                <p>Track each pay period from draft to approved to paid, and fix anything that blocks it.</p>
                <div class="banner-actions">
                    <div class="field"><input type="month" class="period-input" aria-label="Payroll month"></div>
                    <a class="btn light" href="#/processing">Open processing →</a>
                    <a class="btn light" href="#/rates">Manage rates</a>
                </div>
            </div>
            <div class="banner-symbol">₱</div>
        </div>
        <div class="stat-grid">
            <article class="stat-card" data-go="processing"><span class="stat-label">GROSS PAY</span><strong id="o-gross">—</strong><small id="o-gross-sub">&nbsp;</small></article>
            <article class="stat-card" data-go="processing"><span class="stat-label">DEDUCTIONS</span><strong id="o-ded">—</strong><small>For the selected month</small></article>
            <article class="stat-card" data-go="processing"><span class="stat-label">NET PAYABLE</span><strong id="o-net">—</strong><small id="o-net-sub">&nbsp;</small></article>
            <article class="stat-card" data-go="processing"><span class="stat-label">PAID OUT</span><strong id="o-paid">—</strong><small id="o-paid-sub">&nbsp;</small></article>
        </div>
        <div class="content-grid">
            <article class="panel">
                <div class="panel-head"><div><span class="mini-label">NEEDS ATTENTION</span><h3>Before you generate</h3></div><a class="btn outline-btn" href="#/rates">Fix rates →</a></div>
                <div id="attention"></div>
            </article>
            <article class="panel">
                <div class="panel-head"><div><span class="mini-label">PIPELINE</span><h3>Payment progress</h3></div></div>
                <div id="pipeline"></div>
            </article>
        </div>
    </section>

    <!-- PROCESSING -->
    <section class="view" id="view-processing" data-title="Payroll processing" data-crumb="PROCESSING">
        <article class="panel">
            <div class="panel-head">
                <div class="toolbar">
                    <div class="field"><input type="month" class="period-input" aria-label="Payroll month"></div>
                    <div class="field" style="min-width:110px;max-width:130px"><input type="number" id="dedRate" value="12" min="0" max="60" step="0.5" aria-label="Deduction rate percent"></div>
                    <span class="mini-label" style="color:var(--muted)">% deductions</span>
                </div>
                <div class="toolbar">
                    <button class="btn ghost" id="exportPayroll">Export CSV</button>
                    <button class="btn ghost" id="approveAll">Approve all drafts</button>
                    <button class="btn solid" id="genPayroll">Generate payroll</button>
                </div>
            </div>
            <p class="hint">Gross pay = weekly teaching hours × 4 weeks × hourly rate, for active faculty with assigned loads. Only drafts are regenerated; approved and paid records are never overwritten.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Faculty</th><th class="num">Hours</th><th class="num">Rate</th><th class="num">Gross</th><th class="num">Deductions</th><th class="num">Net pay</th><th>Status</th><th></th></tr></thead>
                <tbody id="tb-payroll"></tbody><tfoot id="tf-payroll"></tfoot>
            </table></div>
        </article>
    </section>

    <!-- RATES -->
    <section class="view" id="view-rates" data-title="Faculty rates" data-crumb="COMPENSATION">
        <article class="panel">
            <div class="panel-head">
                <div class="toolbar"><input class="search" id="q-rates" placeholder="Search name, ID or department…"></div>
                <div class="toolbar"><button class="btn ghost" id="exportRates">Export CSV</button></div>
            </div>
            <p class="hint">You can edit hourly rates only. Faculty profiles and teaching loads are managed by the administrator. New rates apply the next time draft payroll is generated.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Faculty</th><th>Department</th><th class="num">Hrs/wk</th><th class="num">Hourly rate (₱)</th><th>Status</th><th></th></tr></thead>
                <tbody id="tb-rates"></tbody>
            </table></div>
        </article>
    </section>

    <!-- HISTORY -->
    <section class="view" id="view-history" data-title="Payroll history" data-crumb="RECORDS">
        <article class="panel">
            <div class="panel-head"><div><span class="mini-label">LAST 12 PERIODS</span><h3>Totals by month</h3></div><button class="btn ghost" id="exportHistory">Export CSV</button></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Period</th><th class="num">Records</th><th class="num">Gross</th><th class="num">Deductions</th><th class="num">Net</th><th>Paid</th><th></th></tr></thead>
                <tbody id="tb-history"></tbody>
            </table></div>
        </article>
    </section>
</main>

<div class="modal-back" id="m-slip"><div class="modal payslip" id="slipBody"></div></div>
<div class="toasts" id="toasts" aria-live="polite"></div>

<script>window.IFLPS_CSRF = document.querySelector('meta[name="csrf-token"]').content;</script>
<script src="assets/core.js"></script>
<script src="assets/payroll.js"></script>
</body>
</html>