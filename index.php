<?php
require __DIR__ . '/backend/config.php';
$page = $_GET['page'] ?? (user() ? 'dashboard' : 'login');
if ($_SERVER['REQUEST_METHOD'] === 'POST')
    verify_csrf();

if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = db()->prepare('SELECT * FROM users WHERE email=? AND active=1');
    $q->execute([trim($_POST['email'] ?? '')]);
    $found = $q->fetch();
    if ($found && password_verify($_POST['password'] ?? '', $found['password'])) {
        session_regenerate_id(true);
        unset($found['password']);
        $_SESSION['user'] = $found;
        $_SESSION['welcome_loading'] = true;
        go('dashboard');
    }
    notice('The email or password is incorrect.', 'error');
    go('login');
}
if ($page === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

if (user() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = user()['role'];
    $pdo = db();
    if (($_POST['action'] ?? '') === 'user_save' && $role === 'admin') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $name = trim($_POST['name'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $urole = $_POST['role'] ?? '';
        if ($id === false || !$name || !$email || !in_array($urole, ['admin', 'teacher', 'student'], true)) {
            notice('Check the name, email, and role.', 'error');
            go('users');
        }
        if ($id) {
            if ($_POST['password'] !== '') {
                $q = $pdo->prepare('UPDATE users SET name=?,email=?,role=?,student_no=?,section=?,password=? WHERE id=?');
                $q->execute([$name, $email, $urole, $_POST['student_no'], $_POST['section'], password_hash($_POST['password'], PASSWORD_DEFAULT), $id]);
            } else {
                $q = $pdo->prepare('UPDATE users SET name=?,email=?,role=?,student_no=?,section=? WHERE id=?');
                $q->execute([$name, $email, $urole, $_POST['student_no'], $_POST['section'], $id]);
            }
        } else {
            $q = $pdo->prepare('INSERT INTO users(name,email,password,role,student_no,section) VALUES(?,?,?,?,?,?)');
            $q->execute([$name, $email, password_hash($_POST['password'], PASSWORD_DEFAULT), $urole, $_POST['student_no'], $_POST['section']]);
        }
        notice('User account saved.');
        go('users');
    }
    if (($_POST['action'] ?? '') === 'user_delete' && $role === 'admin') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) user()['id']) {
            notice('You cannot delete the account currently signed in.', 'error');
        } else {
            $q = $pdo->prepare('DELETE FROM users WHERE id=?');
            $q->execute([$id]);
            notice('User account deleted.');
        }
        go('users');
    }
    if (($_POST['action'] ?? '') === 'subject_save' && $role === 'admin') {
        $id = (int) ($_POST['id'] ?? 0);
        $values = [trim($_POST['code'] ?? ''), trim($_POST['subject'] ?? ''), trim($_POST['section'] ?? ''), $_POST['teacher_id'] ?: null];
        if (!$values[0] || !$values[1] || !$values[2]) {
            notice('Enter a subject code, name, and section.', 'error');
            go('classes');
        }
        if ($id) {
            $q = $pdo->prepare('UPDATE subjects SET code=?,name=?,section=?,teacher_id=? WHERE id=?');
            $q->execute([...$values, $id]);
        } else {
            $q = $pdo->prepare('INSERT INTO subjects(code,name,section,teacher_id) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),teacher_id=VALUES(teacher_id)');
            $q->execute($values);
        }
        notice('Subject assignment saved.');
        go('classes');
    }
    if (($_POST['action'] ?? '') === 'subject_delete' && $role === 'admin') {
        $q = $pdo->prepare('DELETE FROM subjects WHERE id=?');
        $q->execute([(int) ($_POST['id'] ?? 0)]);
        notice('Subject assignment and its grade records deleted.');
        go('classes');
    }
    if (($_POST['action'] ?? '') === 'student_assignment_save' && $role === 'admin') {
        $studentId = (int) ($_POST['student_id'] ?? 0);
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $q = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id=? AND role='student' AND active=1");
        $q->execute([$studentId]);
        $studentOk = (int) $q->fetchColumn();
        $q = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id=? AND role='teacher' AND active=1");
        $q->execute([$teacherId]);
        $teacherOk = (int) $q->fetchColumn();
        if ($studentOk && $teacherOk) {
            $q = $pdo->prepare('INSERT INTO student_assignments(student_id,teacher_id) VALUES(?,?) ON DUPLICATE KEY UPDATE teacher_id=VALUES(teacher_id)');
            $q->execute([$studentId, $teacherId]);
            notice('Teacher assigned to student.');
        } else {
            notice('Select a valid student and teacher.', 'error');
        }
        go('classes');
    }
    if (($_POST['action'] ?? '') === 'grade_save' && $role === 'teacher') {
        $q = $pdo->prepare("SELECT s.id FROM subjects s JOIN student_assignments a ON a.teacher_id=s.teacher_id AND a.student_id=? WHERE s.id=? AND s.teacher_id=?");
        $q->execute([(int) $_POST['student_id'], (int) $_POST['subject_id'], user()['id']]);
        $scores = [filter_var($_POST['written'] ?? null, FILTER_VALIDATE_FLOAT), filter_var($_POST['performance'] ?? null, FILTER_VALIDATE_FLOAT), filter_var($_POST['exam'] ?? null, FILTER_VALIDATE_FLOAT)];
        $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
        $quarter = filter_var($_POST['quarter'] ?? null, FILTER_VALIDATE_INT);
        if (!$studentId || !$quarter || $quarter < 1 || $quarter > 4 || in_array(false, $scores, true) || min($scores) < 0 || max($scores) > 100) {
            notice('Enter a valid quarter and grades from 0 to 100.', 'error');
            go('encode');
        }
        if ($q->fetch()) {
            $status = isset($_POST['submit_grade']) ? 'submitted' : 'draft';
            $q = $pdo->prepare("INSERT INTO grades(student_id,subject_id,quarter,written,performance,exam,status,submitted_at) VALUES(?,?,?,?,?,?,?,IF(?='submitted',NOW(),NULL)) ON DUPLICATE KEY UPDATE written=IF(grades.status IN ('approved','locked'),grades.written,VALUES(written)),performance=IF(grades.status IN ('approved','locked'),grades.performance,VALUES(performance)),exam=IF(grades.status IN ('approved','locked'),grades.exam,VALUES(exam)),status=IF(grades.status IN ('approved','locked'),grades.status,VALUES(status)),submitted_at=IF(VALUES(status)='submitted',NOW(),grades.submitted_at)");
            $q->execute([$studentId, (int) $_POST['subject_id'], $quarter, $scores[0], $scores[1], $scores[2], $status, $status]);
            log_event($studentId, 'A grade was updated in your portal.');
            notice('Grade saved.');
        }
        go('encode');
    }
    if (($_POST['action'] ?? '') === 'grade_status' && $role === 'admin') {
        $status = $_POST['status'];
        if (in_array($status, ['approved', 'locked', 'submitted'], true)) {
            $q = $pdo->prepare('UPDATE grades SET status=? WHERE id=?');
            $q->execute([$status, (int) $_POST['grade_id']]);
            $g = $pdo->prepare('SELECT student_id FROM grades WHERE id=?');
            $g->execute([(int) $_POST['grade_id']]);
            if ($x = $g->fetch())
                log_event((int) $x['student_id'], 'Your grade status changed to ' . $status . '.');
        }
        notice('Grade status updated.');
        go('monitor');
    }
    if (($_POST['action'] ?? '') === 'read_notifications') {
        $q = $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?');
        $q->execute([user()['id']]);
        go('notifications');
    }
}

if ($page === 'setup') {
    go('login');
}
if ($page === 'login' && !user()) {
    include __DIR__ . '/components/login.php';
    exit;
}
require_login();
if (!file_exists(__DIR__ . '/components/pages.php')) {
    exit('Missing application pages.');
}
include __DIR__ . '/components/layout.php';
