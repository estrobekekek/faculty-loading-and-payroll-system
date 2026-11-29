<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function out($data = []) { echo json_encode(['status' => 'OK'] + $data); exit; }
function fail($msg, $code = 400) { http_response_code($code); echo json_encode(['status' => 'ERROR', 'message' => $msg]); exit; }

if (!isset($_SESSION['user_id'])) fail('Your session has expired. Please sign in again.', 401);

require_once __DIR__ . '/auth.php';

$action = $_REQUEST['action'] ?? '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// ---- Role permissions: which roles may call which action ----
$role = current_role();
if ($role === '') fail('Your session has expired. Please sign in again.', 401);
$AP = ['admin', 'payroll'];
$perm = [
    'stats' => ['admin'],
    'faculty_list' => $AP, 'faculty_save' => ['admin'], 'faculty_delete' => ['admin'],
    'load_list' => $AP, 'load_save' => ['admin'], 'load_delete' => ['admin'],
    'payroll_list' => $AP, 'payroll_generate' => $AP, 'payroll_status' => $AP,
    'payroll_approve_all' => $AP, 'payroll_delete' => $AP,
    'report_departments' => $AP,
    'payroll_overview' => ['payroll'], 'payroll_history' => $AP, 'rate_save' => ['payroll'],
    'user_list' => ['admin'], 'user_approve' => ['admin'], 'user_save' => ['admin'], 'user_delete' => ['admin'],
    'me_overview' => ['faculty'], 'me_loads' => ['faculty'], 'me_payslips' => ['faculty'], 'dept_overview' => ['faculty'],
];
if (!isset($perm[$action])) fail('Unknown action.', 404);
if (!in_array($role, $perm[$action], true)) fail('You do not have permission to do that.', 403);

// Returns the faculty record linked to the signed-in faculty account.
function me(PDO $pdo): array {
    $fid = (int)($_SESSION['faculty_id'] ?? 0);
    if (!$fid) fail('Your account is not linked to a faculty record yet. Please ask the administrator.', 409);
    $st = $pdo->prepare("SELECT id, employee_no, fullname, email, department, position, status FROM faculty WHERE id=?");
    $st->execute([$fid]);
    $row = $st->fetch();
    if (!$row) fail('Your faculty record could not be found.', 409);
    return $row;
}

if ($isPost) {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) fail('Invalid security token. Refresh the page.', 403);
}

function str($k, $max = 120) { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }
function num($k) { return is_numeric($_POST[$k] ?? null) ? (float)$_POST[$k] : 0.0; }

try {
    switch ($action) {

    case 'stats':
        $s = [];
        $s['faculty'] = (int)$pdo->query("SELECT COUNT(*) FROM faculty WHERE status='Active'")->fetchColumn();
        $s['faculty_total'] = (int)$pdo->query("SELECT COUNT(*) FROM faculty")->fetchColumn();
        $s['pending_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE approved=0")->fetchColumn();
        $s['loads'] = (int)$pdo->query("SELECT COUNT(*) FROM teaching_loads")->fetchColumn();
        $s['hours'] = (float)$pdo->query("SELECT COALESCE(SUM(hours_per_week),0) FROM teaching_loads")->fetchColumn();
        $s['units'] = (float)$pdo->query("SELECT COALESCE(SUM(units),0) FROM teaching_loads")->fetchColumn();
        $p = $pdo->query("SELECT period FROM payroll ORDER BY period DESC LIMIT 1")->fetchColumn();
        $s['period'] = $p ?: null;
        if ($p) {
            $st = $pdo->prepare("SELECT COALESCE(SUM(net_pay),0) net, COUNT(*) n, SUM(status='Draft') drafts, SUM(status='Paid') paid FROM payroll WHERE period=?");
            $st->execute([$p]);
            $r = $st->fetch();
            $s['net'] = (float)$r['net']; $s['payroll_count'] = (int)$r['n'];
            $s['drafts'] = (int)$r['drafts']; $s['paid'] = (int)$r['paid'];
        } else { $s['net'] = 0; $s['payroll_count'] = 0; $s['drafts'] = 0; $s['paid'] = 0; }
        $recent = $pdo->query("SELECT l.id, l.subject_code, l.subject_title, l.section, l.hours_per_week, f.fullname
                               FROM teaching_loads l JOIN faculty f ON f.id=l.faculty_id ORDER BY l.id DESC LIMIT 5")->fetchAll();
        out(['stats' => $s, 'recent' => $recent]);

    case 'faculty_list':
        $rows = $pdo->query("SELECT f.*, COALESCE(SUM(l.hours_per_week),0) AS weekly_hours, COUNT(l.id) AS load_count
                             FROM faculty f LEFT JOIN teaching_loads l ON l.faculty_id=f.id
                             GROUP BY f.id ORDER BY f.fullname")->fetchAll();
        out(['rows' => $rows]);

    case 'faculty_save':
        if (!$isPost) fail('Method not allowed.', 405);
        $id = (int)($_POST['id'] ?? 0);
        $f = [
            'employee_no' => str('employee_no', 30), 'fullname' => str('fullname'), 'email' => str('email', 100),
            'department' => str('department', 80), 'position' => str('position', 80),
            'hourly_rate' => num('hourly_rate'), 'status' => str('status', 20),
        ];
        if ($f['employee_no'] === '' || $f['fullname'] === '' || $f['department'] === '') fail('Employee no., name and department are required.');
        $allowedDepts = ['Department of Computer Studies', 'College of Criminal Justice Education', 'Department of General Teacher Training', 'Department of Industrial Technology', 'Department of Business Management', 'Admins'];
        if (!in_array($f['department'], $allowedDepts, true)) {
            $keep = false; // an old free-text department may be kept while editing that record
            if ($id) { $c = $pdo->prepare("SELECT department FROM faculty WHERE id=?"); $c->execute([$id]); $keep = $c->fetchColumn() === $f['department']; }
            if (!$keep) fail('Please choose a department from the list.');
        }
        if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email address.');
        if ($f['hourly_rate'] < 0) fail('Hourly rate cannot be negative.');
        if (!in_array($f['status'], ['Active', 'On Leave', 'Inactive'], true)) $f['status'] = 'Active';
        if ($f['position'] === '') $f['position'] = 'Instructor';
        try {
            if ($id) {
                $f['id'] = $id;
                $pdo->prepare("UPDATE faculty SET employee_no=:employee_no, fullname=:fullname, email=:email, department=:department,
                               position=:position, hourly_rate=:hourly_rate, status=:status WHERE id=:id")->execute($f);
            } else {
                $pdo->prepare("INSERT INTO faculty (employee_no,fullname,email,department,position,hourly_rate,status)
                               VALUES (:employee_no,:fullname,:email,:department,:position,:hourly_rate,:status)")->execute($f);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') fail('That employee number is already in use.');
            throw $e;
        }
        out(['message' => 'Faculty record saved.']);

    case 'faculty_delete':
        if (!$isPost) fail('Method not allowed.', 405);
        $fid = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE users SET faculty_id=NULL WHERE faculty_id=?")->execute([$fid]);
        $pdo->prepare("DELETE FROM faculty WHERE id=?")->execute([$fid]);
        out(['message' => 'Faculty record deleted.']);

    case 'load_list':
        $rows = $pdo->query("SELECT l.*, f.fullname, f.department FROM teaching_loads l
                             JOIN faculty f ON f.id=l.faculty_id ORDER BY f.fullname, l.subject_code")->fetchAll();
        out(['rows' => $rows]);

    case 'load_save':
        if (!$isPost) fail('Method not allowed.', 405);
        $id = (int)($_POST['id'] ?? 0);
        $l = [
            'faculty_id' => (int)($_POST['faculty_id'] ?? 0), 'subject_code' => str('subject_code', 30),
            'subject_title' => str('subject_title'), 'section' => str('section', 40),
            'units' => num('units'), 'hours_per_week' => num('hours_per_week'),
            'schedule' => str('schedule', 80), 'term' => str('term', 40),
        ];
        if (!$l['faculty_id'] || $l['subject_code'] === '' || $l['subject_title'] === '') fail('Faculty, subject code and title are required.');
        if ($l['hours_per_week'] <= 0 || $l['hours_per_week'] > 60) fail('Hours per week must be between 0 and 60.');
        if ($l['units'] < 0 || $l['units'] > 12) fail('Units must be between 0 and 12.');
        if ($l['term'] === '') $l['term'] = '1st Semester 2026-2027';
        $chk = $pdo->prepare("SELECT COUNT(*) FROM faculty WHERE id=?"); $chk->execute([$l['faculty_id']]);
        if (!$chk->fetchColumn()) fail('Selected faculty member does not exist.');
        if ($id) {
            $l['id'] = $id;
            $pdo->prepare("UPDATE teaching_loads SET faculty_id=:faculty_id, subject_code=:subject_code, subject_title=:subject_title,
                           section=:section, units=:units, hours_per_week=:hours_per_week, schedule=:schedule, term=:term WHERE id=:id")->execute($l);
        } else {
            $pdo->prepare("INSERT INTO teaching_loads (faculty_id,subject_code,subject_title,section,units,hours_per_week,schedule,term)
                           VALUES (:faculty_id,:subject_code,:subject_title,:section,:units,:hours_per_week,:schedule,:term)")->execute($l);
        }
        out(['message' => 'Teaching load saved.']);

    case 'load_delete':
        if (!$isPost) fail('Method not allowed.', 405);
        $pdo->prepare("DELETE FROM teaching_loads WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
        out(['message' => 'Teaching load removed.']);

    case 'payroll_list':
        $period = $_GET['period'] ?? '';
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) fail('Invalid period.');
        $st = $pdo->prepare("SELECT p.*, f.fullname, f.employee_no, f.department, f.position FROM payroll p
                             JOIN faculty f ON f.id=p.faculty_id WHERE p.period=? ORDER BY f.fullname");
        $st->execute([$period]);
        out(['rows' => $st->fetchAll()]);

    case 'payroll_generate':
        if (!$isPost) fail('Method not allowed.', 405);
        $period = str('period', 7);
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) fail('Choose a valid payroll month.');
        $rate = num('deduction_rate');
        if ($rate < 0 || $rate > 60) fail('Deduction rate must be between 0 and 60%.');
        $weeks = 4;
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM payroll WHERE period=? AND status='Draft'")->execute([$period]);
        $rows = $pdo->query("SELECT f.id, f.hourly_rate, SUM(l.hours_per_week) wk FROM faculty f
                             JOIN teaching_loads l ON l.faculty_id=f.id WHERE f.status='Active' GROUP BY f.id")->fetchAll();
        $ins = $pdo->prepare("INSERT IGNORE INTO payroll (faculty_id,period,total_hours,hourly_rate,gross_pay,deductions,net_pay)
                              VALUES (?,?,?,?,?,?,?)");
        $n = 0;
        foreach ($rows as $r) {
            $hrs = (float)$r['wk'] * $weeks;
            $gross = round($hrs * (float)$r['hourly_rate'], 2);
            $ded = round($gross * $rate / 100, 2);
            $ins->execute([$r['id'], $period, $hrs, $r['hourly_rate'], $gross, $ded, $gross - $ded]);
            $n += $ins->rowCount();
        }
        $pdo->commit();
        out(['message' => $n ? "Generated $n payroll record(s)." : 'No new records. Add teaching loads for active faculty first, or records already approved/paid.']);

    case 'payroll_status':
        if (!$isPost) fail('Method not allowed.', 405);
        $status = str('status', 10);
        if (!in_array($status, ['Draft', 'Approved', 'Paid'], true)) fail('Invalid status.');
        $pdo->prepare("UPDATE payroll SET status=? WHERE id=?")->execute([$status, (int)($_POST['id'] ?? 0)]);
        out(['message' => "Marked as $status."]);

    case 'payroll_approve_all':
        if (!$isPost) fail('Method not allowed.', 405);
        $period = str('period', 7);
        $st = $pdo->prepare("UPDATE payroll SET status='Approved' WHERE period=? AND status='Draft'");
        $st->execute([$period]);
        out(['message' => $st->rowCount() . ' record(s) approved.']);

    case 'payroll_delete':
        if (!$isPost) fail('Method not allowed.', 405);
        $pdo->prepare("DELETE FROM payroll WHERE id=? AND status='Draft'")->execute([(int)($_POST['id'] ?? 0)]);
        out(['message' => 'Draft record deleted.']);

    case 'report_departments':
        $rows = $pdo->query("SELECT f.department,
                    COUNT(DISTINCT f.id) AS faculty, COALESCE(SUM(l.hours_per_week),0) AS weekly_hours, COALESCE(SUM(l.units),0) AS units
                 FROM faculty f LEFT JOIN teaching_loads l ON l.faculty_id=f.id GROUP BY f.department ORDER BY f.department")->fetchAll();
        $pay = $pdo->query("SELECT f.department, COALESCE(SUM(p.net_pay),0) AS net FROM payroll p JOIN faculty f ON f.id=p.faculty_id GROUP BY f.department")->fetchAll();
        $map = array_column($pay, 'net', 'department');
        foreach ($rows as &$r) $r['payroll_net'] = (float)($map[$r['department']] ?? 0);
        out(['rows' => $rows]);

    // ================= PAYROLL ADMIN =================
    case 'payroll_overview':
        $period = $_GET['period'] ?? date('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) fail('Invalid period.');
        $st = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(gross_pay),0) gross, COALESCE(SUM(deductions),0) ded,
                COALESCE(SUM(net_pay),0) net, COALESCE(SUM(status='Draft'),0) drafts, COALESCE(SUM(status='Approved'),0) approved,
                COALESCE(SUM(status='Paid'),0) paid, COALESCE(SUM(CASE WHEN status='Paid' THEN net_pay END),0) paid_amt
                FROM payroll WHERE period=?");
        $st->execute([$period]);
        $summary = $st->fetch();
        $issues = $pdo->query("SELECT f.id, f.fullname, f.employee_no, f.department, f.hourly_rate, COALESCE(SUM(l.hours_per_week),0) wk
                FROM faculty f LEFT JOIN teaching_loads l ON l.faculty_id=f.id WHERE f.status='Active'
                GROUP BY f.id, f.fullname, f.employee_no, f.department, f.hourly_rate
                HAVING f.hourly_rate = 0 OR wk = 0 ORDER BY f.fullname")->fetchAll();
        foreach ($issues as &$i) $i['issue'] = (float)$i['hourly_rate'] == 0 ? 'No hourly rate set' : 'No teaching load assigned';
        unset($i);
        $st = $pdo->prepare("SELECT COUNT(DISTINCT f.id) FROM faculty f JOIN teaching_loads l ON l.faculty_id=f.id
                WHERE f.status='Active' AND f.hourly_rate > 0 AND f.id NOT IN (SELECT faculty_id FROM payroll WHERE period=?)");
        $st->execute([$period]);
        out(['summary' => $summary, 'issues' => $issues, 'pending' => (int)$st->fetchColumn()]);

    case 'payroll_history':
        $rows = $pdo->query("SELECT period, COUNT(*) n, SUM(gross_pay) gross, SUM(deductions) ded, SUM(net_pay) net,
                SUM(status='Paid') paid, SUM(status='Draft') drafts FROM payroll GROUP BY period ORDER BY period DESC LIMIT 12")->fetchAll();
        out(['rows' => $rows]);

    case 'rate_save': // payroll admins can change ONLY the hourly rate
        if (!$isPost) fail('Method not allowed.', 405);
        $rate = num('hourly_rate');
        if ($rate < 0 || $rate > 100000) fail('Enter a rate between 0 and 100,000.');
        $pdo->prepare("UPDATE faculty SET hourly_rate=? WHERE id=?")->execute([$rate, (int)($_POST['id'] ?? 0)]);
        out(['message' => 'Hourly rate updated. Regenerate draft payroll to apply it.']);

    // ================= ACCOUNTS (admin) =================
    case 'user_list':
        $rows = $pdo->query("SELECT u.id, u.fullname, u.email, u.role, u.faculty_id, u.approved, u.created_at, f.fullname AS faculty_name, f.department
                FROM users u LEFT JOIN faculty f ON f.id=u.faculty_id ORDER BY u.fullname")->fetchAll();
        out(['rows' => $rows, 'me' => (int)$_SESSION['user_id']]);

    case 'user_save':
        if (!$isPost) fail('Method not allowed.', 405);
        $id = (int)($_POST['id'] ?? 0);
        $u = ['fullname' => str('fullname', 100), 'email' => str('email', 100), 'role' => str('role', 10), 'faculty_id' => (int)($_POST['faculty_id'] ?? 0)];
        $pw = (string)($_POST['password'] ?? '');
        if ($u['fullname'] === '' || !filter_var($u['email'], FILTER_VALIDATE_EMAIL)) fail('Enter a name and a valid email address.');
        if (!in_array($u['role'], ['admin', 'payroll', 'faculty'], true)) fail('Choose a role.');
        if ($u['role'] === 'faculty') {
            $c = $pdo->prepare("SELECT COUNT(*) FROM faculty WHERE id=?"); $c->execute([$u['faculty_id']]);
            if (!$u['faculty_id'] || !$c->fetchColumn()) fail('Faculty accounts must be linked to a faculty record.');
        } else { $u['faculty_id'] = null; }
        if (!$id && strlen($pw) < 8) fail('Password must be at least 8 characters.');
        if ($pw !== '' && strlen($pw) < 8) fail('Password must be at least 8 characters.');
        if ($id === (int)$_SESSION['user_id'] && $u['role'] !== 'admin') fail('You cannot remove your own admin role.');
        try {
            if ($id) {
                $u['id'] = $id;
                $pdo->prepare("UPDATE users SET fullname=:fullname, email=:email, role=:role, faculty_id=:faculty_id WHERE id=:id")->execute($u);
                if ($pw !== '') $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                if ($id === (int)$_SESSION['user_id']) { $_SESSION['fullname'] = $u['fullname']; $_SESSION['email'] = $u['email']; }
            } else {
                $u['password'] = password_hash($pw, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (fullname,email,password,role,faculty_id,is_verified) VALUES (:fullname,:email,:password,:role,:faculty_id,1)")->execute($u);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') fail('That email address is already registered.');
            throw $e;
        }
        out(['message' => 'Account saved.']);

    case 'user_approve':
        if (!$isPost) fail('Method not allowed.', 405);
        $pdo->prepare("UPDATE users SET approved=1 WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
        out(['message' => 'Account approved. The user can now sign in.']);

    case 'user_delete':
        if (!$isPost) fail('Method not allowed.', 405);
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) fail('You cannot delete your own account.');
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        out(['message' => 'Account deleted.']);

    // ================= FACULTY (own data + own department only) =================
    case 'me_overview':
        $me = me($pdo);
        $st = $pdo->prepare("SELECT COALESCE(SUM(hours_per_week),0) hours, COALESCE(SUM(units),0) units, COUNT(*) subjects FROM teaching_loads WHERE faculty_id=?");
        $st->execute([$me['id']]);
        $stats = $st->fetch();
        $st = $pdo->prepare("SELECT period, net_pay, status FROM payroll WHERE faculty_id=? AND status IN ('Approved','Paid') ORDER BY period DESC LIMIT 1");
        $st->execute([$me['id']]);
        $stats['latest'] = $st->fetch() ?: null;
        $st = $pdo->prepare("SELECT l.subject_code, l.subject_title, l.section, l.schedule, l.hours_per_week FROM teaching_loads l WHERE l.faculty_id=? ORDER BY l.subject_code");
        $st->execute([$me['id']]);
        $schedule = $st->fetchAll();
        $st = $pdo->prepare("SELECT COUNT(DISTINCT f.id) faculty, COALESCE(SUM(l.hours_per_week),0) hours, COUNT(l.id) subjects
                FROM faculty f LEFT JOIN teaching_loads l ON l.faculty_id=f.id WHERE f.department=? AND f.status='Active'");
        $st->execute([$me['department']]);
        out(['me' => $me, 'stats' => $stats, 'schedule' => $schedule, 'dept' => $st->fetch()]);

    case 'me_loads':
        $me = me($pdo);
        $st = $pdo->prepare("SELECT * FROM teaching_loads WHERE faculty_id=? ORDER BY subject_code");
        $st->execute([$me['id']]);
        out(['rows' => $st->fetchAll()]);

    case 'me_payslips': // drafts are hidden from faculty
        $me = me($pdo);
        $st = $pdo->prepare("SELECT p.*, f.fullname, f.employee_no, f.department, f.position FROM payroll p JOIN faculty f ON f.id=p.faculty_id
                WHERE p.faculty_id=? AND p.status IN ('Approved','Paid') ORDER BY p.period DESC");
        $st->execute([$me['id']]);
        out(['rows' => $st->fetchAll()]);

    case 'dept_overview': // no pay or rate information is ever returned here
        $me = me($pdo);
        $st = $pdo->prepare("SELECT f.id, f.fullname, f.employee_no, f.position, f.status, COALESCE(SUM(l.hours_per_week),0) weekly_hours, COUNT(l.id) subjects
                FROM faculty f LEFT JOIN teaching_loads l ON l.faculty_id=f.id WHERE f.department=? GROUP BY f.id, f.fullname, f.employee_no, f.position, f.status ORDER BY f.fullname");
        $st->execute([$me['department']]);
        $colleagues = $st->fetchAll();
        $st = $pdo->prepare("SELECT l.subject_code, l.subject_title, l.section, l.schedule, l.hours_per_week, f.fullname
                FROM teaching_loads l JOIN faculty f ON f.id=l.faculty_id WHERE f.department=? ORDER BY l.subject_code, l.section");
        $st->execute([$me['department']]);
        out(['department' => $me['department'], 'me' => $me['id'], 'colleagues' => $colleagues, 'loads' => $st->fetchAll()]);

    default:
        fail('Unknown action.', 404);
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('API error: ' . $e->getMessage());
    fail('Something went wrong on the server. Make sure schema_update.sql has been imported.', 500);
}