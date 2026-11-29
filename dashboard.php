<?php
require_once __DIR__ . '/auth.php';
require_role('admin'); // payroll and faculty accounts are sent to their own dashboards
csrf_token();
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
<meta name="csrf-token" content="<?= $_SESSION['csrf'] ?>">
<title>Dashboard | Integrated Faculty Loading & Payroll</title>
<link rel="stylesheet" href="assets/style.css?v=<?= @filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body class="app-page">
<div class="scrim" id="scrim"></div>

<aside class="sidebar" id="sidebar">
    <div class="side-brand"><div class="brand-mark small">IF</div><div><strong>IFLPS</strong><small>Administration</small></div></div>
    <nav id="nav">
        <a href="#/dashboard" data-route="dashboard"><span class="nav-ico">⌂</span><span>Dashboard</span></a>
        <a href="#/loading" data-route="loading"><span class="nav-ico">▤</span><span>Faculty Loading</span></a>
        <a href="#/payroll" data-route="payroll"><span class="nav-ico">₱</span><span>Payroll</span></a>
        <a href="#/faculty" data-route="faculty"><span class="nav-ico">☺</span><span>Faculty Records</span></a>
        <a href="#/reports" data-route="reports"><span class="nav-ico">◔</span><span>Reports</span></a>
        <a href="#/accounts" data-route="accounts"><span class="nav-ico">⚿</span><span>Accounts</span></a>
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
            <div>
                <span class="mini-label" id="crumb">ACADEMIC YEAR 2026–2027</span>
                <h1 id="pageTitle">Good day, <?= $first ?>.</h1>
            </div>
        </div>
        <div class="top-actions"><div class="clock" id="clock"></div><div class="profile-chip"><?= $initial ?></div></div>
    </header>

    <!-- DASHBOARD -->
    <section class="view" id="view-dashboard" data-title="Good day, <?= $first ?>." data-crumb="ACADEMIC YEAR 2026–2027">
        <div id="pendingNotice"></div>
        <div class="welcome-banner">
            <div>
                <span class="mini-label light">OVERVIEW</span>
                <h2>Faculty operations, in one place.</h2>
                <p>Review teaching loads, payroll status, and faculty records from a single workspace.</p>
                <div class="banner-actions">
                    <button class="btn light" data-open="faculty">+ Add faculty</button>
                    <button class="btn light" data-open="load">+ Assign load</button>
                </div>
            </div>
            <div class="banner-symbol">✦</div>
        </div>
        <div class="stat-grid">
            <article class="stat-card" data-go="faculty"><span class="stat-label">ACTIVE FACULTY</span><strong id="s-faculty">—</strong><small id="s-faculty-sub">&nbsp;</small></article>
            <article class="stat-card" data-go="loading"><span class="stat-label">TEACHING LOAD</span><strong id="s-hours">—</strong><small id="s-hours-sub">&nbsp;</small></article>
            <article class="stat-card" data-go="payroll"><span class="stat-label">NET PAYROLL</span><strong id="s-net">—</strong><small id="s-net-sub">&nbsp;</small></article>
            <article class="stat-card" data-go="payroll"><span class="stat-label">PAYROLL STATUS</span><strong id="s-paid">—</strong><small id="s-paid-sub">&nbsp;</small></article>
        </div>
        <div class="content-grid">
            <article class="panel">
                <div class="panel-head"><div><span class="mini-label">WORKSPACE</span><h3>Recent teaching loads</h3></div><a class="btn outline-btn" href="#/loading">View all →</a></div>
                <div id="recent"></div>
            </article>
            <article class="panel">
                <div class="panel-head"><div><span class="mini-label">PAYROLL</span><h3>Processing status</h3></div></div>
                <div id="payStatus"></div>
                <div class="divider"></div>
                <div class="status-row"><span class="status-bullet"></span><div><strong>Secure session active</strong><p>Authenticated with email OTP verification.</p></div></div>
            </article>
        </div>
    </section>

    <!-- FACULTY LOADING -->
    <section class="view" id="view-loading" data-title="Faculty loading" data-crumb="WORKSPACE">
        <article class="panel">
            <div class="panel-head">
                <div class="toolbar"><input class="search" id="q-loading" placeholder="Search subject, section or faculty…"></div>
                <div class="toolbar"><button class="btn ghost" data-export="loading">Export CSV</button><button class="btn solid" data-open="load">+ Assign load</button></div>
            </div>
            <div class="table-wrap"><table>
                <thead><tr><th>Faculty</th><th>Subject</th><th>Section</th><th>Schedule</th><th class="num">Units</th><th class="num">Hrs/wk</th><th></th></tr></thead>
                <tbody id="tb-loading"></tbody><tfoot id="tf-loading"></tfoot>
            </table></div>
        </article>
    </section>

    <!-- PAYROLL -->
    <section class="view" id="view-payroll" data-title="Payroll" data-crumb="PROCESSING">
        <article class="panel">
            <div class="panel-head">
                <div class="toolbar">
                    <div class="field"><input type="month" id="payPeriod" aria-label="Payroll month"></div>
                    <div class="field" style="min-width:130px"><input type="number" id="dedRate" value="12" min="0" max="60" step="0.5" title="Deduction rate (%)" aria-label="Deduction rate percent"></div>
                    <span class="mini-label" style="color:var(--muted)">% deductions</span>
                </div>
                <div class="toolbar">
                    <button class="btn ghost" data-export="payroll">Export CSV</button>
                    <button class="btn ghost" id="approveAll">Approve all drafts</button>
                    <button class="btn solid" id="genPayroll">Generate payroll</button>
                </div>
            </div>
            <p style="color:var(--muted);font-size:.82rem;margin-bottom:14px">Gross pay = weekly teaching hours × 4 weeks × hourly rate, for active faculty with assigned loads. Only drafts are regenerated.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>Faculty</th><th class="num">Hours</th><th class="num">Rate</th><th class="num">Gross</th><th class="num">Deductions</th><th class="num">Net pay</th><th>Status</th><th></th></tr></thead>
                <tbody id="tb-payroll"></tbody><tfoot id="tf-payroll"></tfoot>
            </table></div>
        </article>
    </section>

    <!-- FACULTY RECORDS -->
    <section class="view" id="view-faculty" data-title="Faculty records" data-crumb="DIRECTORY">
        <article class="panel">
            <div class="panel-head">
                <div class="toolbar"><input class="search" id="q-faculty" placeholder="Search name, ID or department…"></div>
                <div class="toolbar"><button class="btn ghost" data-export="faculty">Export CSV</button><button class="btn solid" data-open="faculty">+ Add faculty</button></div>
            </div>
            <div class="table-wrap"><table>
                <thead><tr><th>Employee</th><th>Department</th><th>Position</th><th class="num">Rate / hr</th><th class="num">Hrs/wk</th><th>Status</th><th></th></tr></thead>
                <tbody id="tb-faculty"></tbody>
            </table></div>
        </article>
    </section>

    <!-- REPORTS -->
    <section class="view" id="view-reports" data-title="Reports" data-crumb="INSIGHTS">
        <article class="panel">
            <div class="panel-head"><div><span class="mini-label">SUMMARY</span><h3>By department</h3></div>
                <div class="toolbar"><button class="btn ghost" data-export="reports">Export CSV</button><button class="btn ghost" onclick="window.print()">Print</button></div></div>
            <div id="deptBars"></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Department</th><th class="num">Faculty</th><th class="num">Units</th><th class="num">Hrs/wk</th><th class="num">Net payroll</th></tr></thead>
                <tbody id="tb-reports"></tbody>
            </table></div>
        </article>
    </section>

    <!-- ACCOUNTS -->
    <section class="view" id="view-accounts" data-title="Accounts" data-crumb="ACCESS CONTROL">
        <article class="panel">
            <div class="panel-head">
                <div><span class="mini-label">WHO CAN SIGN IN</span><h3>User accounts</h3></div>
                <button class="btn solid" data-open="user">+ New account</button>
            </div>
            <p class="hint"><strong>Admin</strong> manages everything · <strong>Payroll</strong> processes pay and edits hourly rates · <strong>Faculty</strong> sees only their own load, payslips and department.</p>
            <div class="table-wrap"><table>
                <thead><tr><th>User</th><th>Role</th><th>Linked faculty</th><th></th></tr></thead>
                <tbody id="tb-accounts"></tbody>
            </table></div>
        </article>
    </section>
</main>

<!-- Modals -->
<div class="modal-back" id="m-faculty"><form class="modal" id="f-faculty" novalidate>
    <h3 id="t-faculty">Add faculty</h3><p style="color:var(--muted);font-size:.85rem">Faculty profile and hourly rate used for payroll.</p>
    <input type="hidden" name="id">
    <div class="form-grid">
        <div><label>Employee no.</label><input name="employee_no" required></div>
        <div><label>Status</label><select name="status"><option>Active</option><option>On Leave</option><option>Inactive</option></select></div>
        <div class="full"><label>Full name</label><input name="fullname" required></div>
        <div class="full"><label>Email</label><input name="email" type="email"></div>
        <div class="full"><label>Department</label><select name="department" id="facultyDept" required><option value="">Select department…</option><option value="Department of Computer Studies">Department of Computer Studies</option><option value="College of Criminal Justice Education">College of Criminal Justice Education</option><option value="Department of General Teacher Training">Department of General Teacher Training</option><option value="Department of Industrial Technology">Department of Industrial Technology</option><option value="Department of Business Management">Department of Business Management</option><option value="Admins">Admins</option></select></div>
        <div><label>Position</label><input name="position" placeholder="Instructor"></div>
        <div><label>Hourly rate (₱)</label><input name="hourly_rate" type="number" min="0" step="0.01" value="0"></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn ghost" data-close>Cancel</button><button class="btn solid" type="submit">Save</button></div>
</form></div>

<div class="modal-back" id="m-load"><form class="modal" id="f-load" novalidate>
    <h3 id="t-load">Assign teaching load</h3><p style="color:var(--muted);font-size:.85rem">Weekly hours drive payroll computation.</p>
    <input type="hidden" name="id">
    <div class="form-grid">
        <div class="full"><label>Faculty</label><select name="faculty_id" id="loadFaculty" required></select></div>
        <div><label>Subject code</label><input name="subject_code" required></div>
        <div><label>Section</label><input name="section"></div>
        <div class="full"><label>Subject title</label><input name="subject_title" required></div>
        <div><label>Units</label><input name="units" type="number" min="0" max="12" step="0.5" value="3"></div>
        <div><label>Hours per week</label><input name="hours_per_week" type="number" min="0.5" max="60" step="0.5" value="3" required></div>
        <div><label>Schedule</label><input name="schedule" placeholder="MWF 8:00–9:00"></div>
        <div><label>Term</label><input name="term" value="1st Semester 2026-2027"></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn ghost" data-close>Cancel</button><button class="btn solid" type="submit">Save</button></div>
</form></div>

<div class="modal-back" id="m-user"><form class="modal" id="f-user" novalidate autocomplete="off">
    <h3 id="t-user">New account</h3><p style="color:var(--muted);font-size:.85rem">Sign-in uses email + password, then an emailed code.</p>
    <input type="hidden" name="id">
    <div class="form-grid">
        <div class="full"><label>Full name</label><input name="fullname" required></div>
        <div class="full"><label>Email (must be a real inbox — codes are sent here)</label><input name="email" type="email" required></div>
        <div><label>Role</label><select name="role" id="userRole"><option value="faculty">Faculty</option><option value="payroll">Payroll admin</option><option value="admin">Admin</option></select></div>
        <div><label>Password</label><input name="password" type="password" id="userPw" autocomplete="new-password" minlength="8"></div>
        <div class="full" id="userFacultyWrap"><label>Linked faculty record</label><select name="faculty_id" id="userFaculty"></select></div>
    </div>
    <div class="modal-foot"><button type="button" class="btn ghost" data-close>Cancel</button><button class="btn solid" type="submit">Save</button></div>
</form></div>

<div class="modal-back" id="m-slip"><div class="modal payslip" id="slipBody"></div></div>
<div class="toasts" id="toasts" aria-live="polite"></div>

<script>window.IFLPS_CSRF = document.querySelector('meta[name="csrf-token"]').content;</script>
<script>
// IFLPS dashboard: hash router, data views, modals, CSV export
(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const peso = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
  const n1 = new Intl.NumberFormat('en-PH', { maximumFractionDigits: 1 });
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const state = { faculty: [], loads: [], payroll: [], reports: [], period: '' };
  const routes = ['dashboard', 'loading', 'payroll', 'faculty', 'reports', 'accounts'];

  // ---------- API ----------
  async function api(action, data) {
    const opt = { credentials: 'same-origin' };
    let url = 'api.php?action=' + encodeURIComponent(action);
    if (data && data.__get) { url += '&' + new URLSearchParams(data.__get); }
    else if (data) {
      opt.method = 'POST';
      opt.headers = { 'X-CSRF-Token': window.IFLPS_CSRF };
      opt.body = new URLSearchParams({ ...data });
    }
    let res;
    try { res = await fetch(url, opt); } catch { toast('Network error. Please try again.', 'error'); throw new Error('net'); }
    if (res.status === 401) { location.href = 'index.php'; throw new Error('auth'); }
    const raw = await res.text();
    let json;
    try { json = JSON.parse(raw); } catch {
      const hint = res.status === 404 ? 'api.php not found next to dashboard.php.' : raw.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 140);
      console.error('API raw response (' + res.status + '):', raw);
      toast(`Server error (${res.status}): ${hint || 'empty response'}`, 'error');
      throw new Error('parse');
    }
    if (json.status !== 'OK') { toast(json.message || 'Request failed.', 'error'); throw new Error(json.message); }
    return json;
  }
  function toast(msg, type = 'ok') {
    const t = document.createElement('div');
    t.className = 'toast ' + type; t.textContent = msg;
    $('#toasts').appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(() => t.remove(), 300); }, 3200);
  }
  const skeleton = (cols, rows = 4) => Array.from({ length: rows }, () => `<tr><td colspan="${cols}"><div class="skeleton"></div></td></tr>`).join('');
  const emptyRow = (cols, title, text) => `<tr><td colspan="${cols}"><div class="empty-state"><div class="empty-icon">＋</div><h4>${title}</h4><p>${text}</p></div></td></tr>`;

  // ---------- Router ----------
  function currentRoute() {
    const r = (location.hash.replace(/^#\/?/, '') || 'dashboard').split('?')[0];
    return routes.includes(r) ? r : 'dashboard';
  }
  function navigate() {
    const r = currentRoute();
    $$('.view').forEach(v => v.classList.toggle('active', v.id === 'view-' + r));
    $$('#nav a').forEach(a => a.classList.toggle('active', a.dataset.route === r));
    const v = $('#view-' + r);
    $('#pageTitle').textContent = v.dataset.title;
    $('#crumb').textContent = v.dataset.crumb;
    document.title = v.dataset.title.replace(/\.$/, '') + ' | Integrated Faculty Loading & Payroll';
    document.body.classList.remove('nav-open');
    window.scrollTo({ top: 0, behavior: 'smooth' });
    ({ dashboard: loadDashboard, loading: loadLoads, payroll: loadPayroll, faculty: loadFaculty, reports: loadReports, accounts: loadAccounts })[r]();
  }
  window.addEventListener('hashchange', navigate);
  $('#menuBtn').addEventListener('click', () => document.body.classList.toggle('nav-open'));
  $('#scrim').addEventListener('click', () => document.body.classList.remove('nav-open'));
  $$('[data-go]').forEach(el => el.addEventListener('click', () => { location.hash = '#/' + el.dataset.go; }));

  // ---------- Dashboard ----------
  async function loadDashboard() {
    const { stats: s, recent } = await api('stats');
    $('#pendingNotice').innerHTML = s.pending_users ? `<div class="notice warn">${s.pending_users} account${s.pending_users == 1 ? ' is' : 's are'} waiting for your approval. <a href="#/accounts"><strong>Review →</strong></a></div>` : '';
    $('#s-faculty').textContent = s.faculty;
    $('#s-faculty-sub').textContent = `${s.faculty_total} total record${s.faculty_total === 1 ? '' : 's'}`;
    $('#s-hours').textContent = n1.format(s.hours) + ' hrs';
    $('#s-hours-sub').textContent = `${s.loads} load${s.loads === 1 ? '' : 's'} · ${n1.format(s.units)} units`;
    $('#s-net').textContent = peso.format(s.net);
    $('#s-net-sub').textContent = s.period ? 'Period ' + periodLabel(s.period) : 'No payroll generated yet';
    $('#s-paid').textContent = `${s.paid}/${s.payroll_count}`;
    $('#s-paid-sub').textContent = s.payroll_count ? `${s.drafts} draft${s.drafts === 1 ? '' : 's'} pending` : 'Nothing to process';

    $('#recent').innerHTML = recent.length
      ? `<ul class="recent">${recent.map(r => `<li><div><strong>${esc(r.subject_code)} · ${esc(r.subject_title)}</strong><small>${esc(r.fullname)}${r.section ? ' · ' + esc(r.section) : ''}</small></div><span class="badge Approved">${n1.format(r.hours_per_week)} h</span></li>`).join('')}</ul>`
      : `<div class="empty-state"><div class="empty-icon">＋</div><h4>No loading records yet</h4><p>Add faculty, then assign their first teaching load.</p></div>`;

    const pct = s.payroll_count ? Math.round(s.paid / s.payroll_count * 100) : 0;
    $('#payStatus').innerHTML = s.payroll_count
      ? `<div class="status-row"><span class="status-bullet"></span><div style="flex:1"><strong>${periodLabel(s.period)} payroll</strong><p>${s.paid} of ${s.payroll_count} paid · ${s.drafts} draft(s)</p></div></div><div class="progress"><span style="width:${pct}%"></span></div>`
      : `<div class="status-row"><span class="status-bullet"></span><div><strong>Ready to generate</strong><p>Assign loads to active faculty, then generate payroll.</p></div></div>`;
  }
  const periodLabel = p => new Date(p + '-01T00:00:00').toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

  // ---------- Faculty ----------
  async function loadFaculty() {
    $('#tb-faculty').innerHTML = skeleton(7);
    state.faculty = (await api('faculty_list')).rows;
    renderFaculty();
  }
  function renderFaculty() {
    const q = $('#q-faculty').value.toLowerCase();
    const rows = state.faculty.filter(f => [f.fullname, f.employee_no, f.department, f.position].join(' ').toLowerCase().includes(q));
    $('#tb-faculty').innerHTML = rows.length ? rows.map(f => `<tr>
      <td><strong>${esc(f.fullname)}</strong><span class="sub">${esc(f.employee_no)}${f.email ? ' · ' + esc(f.email) : ''}</span></td>
      <td>${esc(f.department)}</td><td>${esc(f.position)}</td>
      <td class="num">${peso.format(f.hourly_rate)}</td><td class="num">${n1.format(f.weekly_hours)}</td>
      <td><span class="badge ${esc(f.status)}">${esc(f.status)}</span></td>
      <td><div class="actions"><button class="btn ghost sm" data-edit-faculty="${f.id}">Edit</button><button class="btn danger sm" data-del-faculty="${f.id}">Delete</button></div></td></tr>`).join('')
      : emptyRow(7, 'No faculty found', q ? 'Try a different search.' : 'Add your first faculty member to get started.');
  }
  $('#q-faculty').addEventListener('input', renderFaculty);

  // ---------- Loads ----------
  async function loadLoads() {
    $('#tb-loading').innerHTML = skeleton(7);
    state.loads = (await api('load_list')).rows;
    renderLoads();
  }
  function renderLoads() {
    const q = $('#q-loading').value.toLowerCase();
    const rows = state.loads.filter(l => [l.fullname, l.subject_code, l.subject_title, l.section, l.department].join(' ').toLowerCase().includes(q));
    $('#tb-loading').innerHTML = rows.length ? rows.map(l => `<tr>
      <td><strong>${esc(l.fullname)}</strong><span class="sub">${esc(l.department)}</span></td>
      <td>${esc(l.subject_code)}<span class="sub">${esc(l.subject_title)}</span></td>
      <td>${esc(l.section) || '—'}</td><td>${esc(l.schedule) || '—'}<span class="sub">${esc(l.term)}</span></td>
      <td class="num">${n1.format(l.units)}</td><td class="num">${n1.format(l.hours_per_week)}</td>
      <td><div class="actions"><button class="btn ghost sm" data-edit-load="${l.id}">Edit</button><button class="btn danger sm" data-del-load="${l.id}">Remove</button></div></td></tr>`).join('')
      : emptyRow(7, 'No loading records yet', q ? 'Try a different search.' : 'Assign a subject to a faculty member to begin.');
    const u = rows.reduce((a, l) => a + +l.units, 0), h = rows.reduce((a, l) => a + +l.hours_per_week, 0);
    $('#tf-loading').innerHTML = rows.length ? `<tr><td colspan="4">Total (${rows.length})</td><td class="num">${n1.format(u)}</td><td class="num">${n1.format(h)}</td><td></td></tr>` : '';
  }
  $('#q-loading').addEventListener('input', renderLoads);

  // ---------- Payroll ----------
  const now = new Date();
  state.period = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
  $('#payPeriod').value = state.period;
  $('#payPeriod').addEventListener('change', e => { if (e.target.value) { state.period = e.target.value; loadPayroll(); } });
  async function loadPayroll() {
    $('#tb-payroll').innerHTML = skeleton(8);
    state.payroll = (await api('payroll_list', { __get: { period: state.period } })).rows;
    renderPayroll();
  }
  function renderPayroll() {
    const rows = state.payroll;
    $('#tb-payroll').innerHTML = rows.length ? rows.map(p => `<tr>
      <td><strong>${esc(p.fullname)}</strong><span class="sub">${esc(p.employee_no)} · ${esc(p.department)}</span></td>
      <td class="num">${n1.format(p.total_hours)}</td><td class="num">${peso.format(p.hourly_rate)}</td>
      <td class="num">${peso.format(p.gross_pay)}</td><td class="num">${peso.format(p.deductions)}</td><td class="num"><strong>${peso.format(p.net_pay)}</strong></td>
      <td><span class="badge ${p.status}">${p.status}</span></td>
      <td><div class="actions">
        <button class="btn ghost sm" data-slip="${p.id}">Payslip</button>
        ${p.status === 'Draft' ? `<button class="btn ghost sm" data-pstatus="${p.id}:Approved">Approve</button><button class="btn danger sm" data-pdel="${p.id}">Delete</button>` : ''}
        ${p.status === 'Approved' ? `<button class="btn ghost sm" data-pstatus="${p.id}:Paid">Mark paid</button>` : ''}
      </div></td></tr>`).join('')
      : emptyRow(8, 'No payroll for ' + periodLabel(state.period), 'Choose a month and press “Generate payroll”.');
    const sum = k => rows.reduce((a, p) => a + +p[k], 0);
    $('#tf-payroll').innerHTML = rows.length ? `<tr><td>Total (${rows.length})</td><td class="num">${n1.format(sum('total_hours'))}</td><td></td><td class="num">${peso.format(sum('gross_pay'))}</td><td class="num">${peso.format(sum('deductions'))}</td><td class="num">${peso.format(sum('net_pay'))}</td><td colspan="2"></td></tr>` : '';
  }
  $('#genPayroll').addEventListener('click', async e => {
    const b = e.currentTarget; b.disabled = true;
    try { const r = await api('payroll_generate', { period: state.period, deduction_rate: $('#dedRate').value }); toast(r.message); await loadPayroll(); } catch {}
    b.disabled = false;
  });
  $('#approveAll').addEventListener('click', async () => {
    try { const r = await api('payroll_approve_all', { period: state.period }); toast(r.message); loadPayroll(); } catch {}
  });
  function showSlip(id) {
    const p = state.payroll.find(x => x.id == id); if (!p) return;
    $('#slipBody').innerHTML = `<span class="mini-label">PAYSLIP · ${esc(periodLabel(p.period))}</span><h3>${esc(p.fullname)}</h3>
      <p style="color:var(--muted);font-size:.85rem">${esc(p.employee_no)} · ${esc(p.position)} · ${esc(p.department)}</p>
      <dl><dt>Teaching hours</dt><dd>${n1.format(p.total_hours)}</dd><dt>Hourly rate</dt><dd>${peso.format(p.hourly_rate)}</dd>
      <dt>Gross pay</dt><dd>${peso.format(p.gross_pay)}</dd><dt>Deductions</dt><dd>− ${peso.format(p.deductions)}</dd>
      <dt class="total">Net pay</dt><dd class="total">${peso.format(p.net_pay)}</dd><dt>Status</dt><dd>${p.status}</dd></dl>
      <div class="modal-foot"><button class="btn ghost" data-close>Close</button><button class="btn solid" onclick="window.print()">Print</button></div>`;
    openModal('m-slip');
  }

  // ---------- Reports ----------
  async function loadReports() {
    $('#tb-reports').innerHTML = skeleton(5);
    state.reports = (await api('report_departments')).rows;
    const rows = state.reports, max = Math.max(1, ...rows.map(r => +r.weekly_hours));
    $('#deptBars').innerHTML = rows.length ? `<div style="margin-bottom:20px">${rows.map(r => `<div style="display:flex;justify-content:space-between;font-size:.85rem"><strong>${esc(r.department)}</strong><span style="color:var(--muted)">${n1.format(r.weekly_hours)} hrs/wk</span></div><div class="progress"><span style="width:${(r.weekly_hours / max * 100).toFixed(0)}%"></span></div>`).join('')}</div>` : '';
    $('#tb-reports').innerHTML = rows.length ? rows.map(r => `<tr><td><strong>${esc(r.department)}</strong></td><td class="num">${r.faculty}</td><td class="num">${n1.format(r.units)}</td><td class="num">${n1.format(r.weekly_hours)}</td><td class="num">${peso.format(r.payroll_net)}</td></tr>`).join('')
      : emptyRow(5, 'No data yet', 'Reports appear once faculty and loads are added.');
  }

  // ---------- Modals ----------
  function openModal(id) { $('#' + id).classList.add('open'); const i = $('#' + id + ' input:not([type=hidden]),#' + id + ' select'); if (i) setTimeout(() => i.focus(), 60); }
  function closeModals() { $$('.modal-back.open').forEach(m => m.classList.remove('open')); }
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModals(); });
  $$('.modal-back').forEach(m => m.addEventListener('mousedown', e => { if (e.target === m) closeModals(); }));

  async function ensureFaculty() { if (!state.faculty.length) state.faculty = (await api('faculty_list')).rows; }
  function fillForm(form, data) { $$('[name]', form).forEach(el => { el.value = data[el.name] ?? el.defaultValue ?? ''; }); }

  async function openFaculty(f) {
    const form = $('#f-faculty'); form.reset();
    // Departments are a fixed list; keep an old free-text value selectable when editing an old record
    const sel = $('#facultyDept');
    $$('option[data-extra]', sel).forEach(o => o.remove());
    if (f && f.department && ![...sel.options].some(o => o.value === f.department)) {
      const o = new Option(f.department + ' (current)', f.department); o.dataset.extra = '1'; sel.add(o);
    }
    fillForm(form, f || { status: 'Active', hourly_rate: 0 });
    $('#t-faculty').textContent = f ? 'Edit faculty' : 'Add faculty';
    await ensureFaculty();
    openModal('m-faculty');
  }
  async function openLoad(l) {
    await ensureFaculty();
    const active = state.faculty.filter(f => f.status !== 'Inactive' || (l && f.id == l.faculty_id));
    if (!active.length) { toast('Add a faculty member first.', 'error'); location.hash = '#/faculty'; return; }
    $('#loadFaculty').innerHTML = active.map(f => `<option value="${f.id}">${esc(f.fullname)} — ${esc(f.department)}</option>`).join('');
    const form = $('#f-load'); form.reset();
    fillForm(form, l || { units: 3, hours_per_week: 3, term: '1st Semester 2026-2027' });
    $('#t-load').textContent = l ? 'Edit teaching load' : 'Assign teaching load';
    openModal('m-load');
  }

  function bindSubmit(formId, action, after, modalId) {
    $(formId).addEventListener('submit', async e => {
      e.preventDefault();
      const btn = $('[type=submit]', e.target); btn.disabled = true;
      try {
        const r = await api(action, Object.fromEntries(new FormData(e.target)));
        toast(r.message); closeModals(); state.faculty = []; await after();
      } catch {}
      btn.disabled = false;
    });
  }
  bindSubmit('#f-faculty', 'faculty_save', () => refreshCurrent());
  bindSubmit('#f-load', 'load_save', () => refreshCurrent());
  bindSubmit('#f-user', 'user_save', () => refreshCurrent());

  // ---------- Accounts ----------
  const ROLE_LABEL = { admin: 'Admin', payroll: 'Payroll admin', faculty: 'Faculty' };
  async function loadAccounts() {
    $('#tb-accounts').innerHTML = skeleton(4);
    const r = await api('user_list');
    state.users = r.rows; state.me = r.me;
    $('#tb-accounts').innerHTML = r.rows.length ? r.rows.map(u => `<tr>
      <td><strong>${esc(u.fullname)}${u.id == r.me ? ' (you)' : ''}</strong><span class="sub">${esc(u.email)}</span></td>
      <td><span class="badge ${esc(u.role)}">${ROLE_LABEL[u.role] || esc(u.role)}</span>${u.approved == 1 ? '' : ' <span class="badge Draft">Pending approval</span>'}</td>
      <td>${u.role === 'faculty' ? (u.faculty_name ? esc(u.faculty_name) + '<span class="sub">' + esc(u.department) + '</span>' : '<span class="badge Draft">Not linked</span>') : '—'}</td>
      <td><div class="actions">${u.approved == 1 ? '' : `<button class="btn solid sm" data-approve-user="${u.id}">Approve</button>`}<button class="btn ghost sm" data-edit-user="${u.id}">Edit</button>${u.id == r.me ? '' : `<button class="btn danger sm" data-del-user="${u.id}">Delete</button>`}</div></td></tr>`).join('')
      : emptyRow(4, 'No accounts', 'Create the first account.');
  }
  function syncUserForm() { $('#userFacultyWrap').classList.toggle('hidden', $('#userRole').value !== 'faculty'); }
  $('#userRole').addEventListener('change', syncUserForm);
  async function openUser(u) {
    await ensureFaculty();
    $('#userFaculty').innerHTML = '<option value="">— Select faculty —</option>' + state.faculty.map(f => `<option value="${f.id}">${esc(f.fullname)} — ${esc(f.department)}</option>`).join('');
    const form = $('#f-user'); form.reset();
    fillForm(form, u || { role: 'faculty' });
    $('#userPw').placeholder = u ? 'Leave blank to keep current' : 'At least 8 characters';
    $('#t-user').textContent = u ? 'Edit account' : 'New account';
    syncUserForm();
    openModal('m-user');
  }
  const refreshCurrent = () => navigate();

  // ---------- Delegated clicks ----------
  document.addEventListener('click', async e => {
    const t = e.target.closest('button'); if (!t) return;
    const d = t.dataset;
    if ('close' in d) return closeModals();
    if (d.open === 'faculty') return openFaculty();
    if (d.open === 'load') return openLoad();
    if (d.open === 'user') return openUser();
    if (d.approveUser) { try { toast((await api('user_approve', { id: d.approveUser })).message); loadAccounts(); } catch {} }
    if (d.editUser) return openUser(state.users.find(u => u.id == d.editUser));
    if (d.delUser && confirm('Delete this account? The person will no longer be able to sign in.')) {
      try { toast((await api('user_delete', { id: d.delUser })).message); loadAccounts(); } catch {}
    }
    if (d.editFaculty) { await ensureFaculty(); return openFaculty(state.faculty.find(f => f.id == d.editFaculty)); }
    if (d.editLoad) return openLoad(state.loads.find(l => l.id == d.editLoad));
    if (d.delFaculty && confirm('Delete this faculty member? Their loads and payroll records will also be removed.')) {
      try { toast((await api('faculty_delete', { id: d.delFaculty })).message); state.faculty = []; loadFaculty(); } catch {}
    }
    if (d.delLoad && confirm('Remove this teaching load?')) {
      try { toast((await api('load_delete', { id: d.delLoad })).message); loadLoads(); } catch {}
    }
    if (d.pstatus) { const [id, st] = d.pstatus.split(':'); try { toast((await api('payroll_status', { id, status: st })).message); loadPayroll(); } catch {} }
    if (d.pdel && confirm('Delete this draft payroll record?')) { try { toast((await api('payroll_delete', { id: d.pdel })).message); loadPayroll(); } catch {} }
    if (d.slip) return showSlip(d.slip);
    if (d.export) exportCsv(d.export);
  });

  // ---------- CSV export ----------
  function exportCsv(kind) {
    const defs = {
      faculty: [state.faculty, ['employee_no', 'fullname', 'email', 'department', 'position', 'hourly_rate', 'weekly_hours', 'status']],
      loading: [state.loads, ['fullname', 'department', 'subject_code', 'subject_title', 'section', 'schedule', 'term', 'units', 'hours_per_week']],
      payroll: [state.payroll, ['employee_no', 'fullname', 'department', 'period', 'total_hours', 'hourly_rate', 'gross_pay', 'deductions', 'net_pay', 'status']],
      reports: [state.reports, ['department', 'faculty', 'units', 'weekly_hours', 'payroll_net']],
    };
    const [rows, cols] = defs[kind];
    if (!rows.length) return toast('Nothing to export yet.', 'error');
    const cell = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
    const csv = [cols.join(','), ...rows.map(r => cols.map(c => cell(r[c])).join(','))].join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv' }));
    a.download = `iflps-${kind}-${new Date().toISOString().slice(0, 10)}.csv`;
    a.click(); URL.revokeObjectURL(a.href);
  }

  // ---------- Clock ----------
  const tick = () => { $('#clock').textContent = new Date().toLocaleString('en-PH', { weekday: 'short', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' }); };
  tick(); setInterval(tick, 30000);

  if (!location.hash) history.replaceState(null, '', '#/dashboard');
  navigate();
})();

</script>
</body>
</html>