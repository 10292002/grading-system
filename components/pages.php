<?php
$uid = (int) user()['id'];
$role = user()['role'];
$pdo = db();
if ($page === 'dashboard') {
    echo '<div class="welcome"><div><p class="eyebrow">WELCOME BACK</p><h1>' . e(user()['name']) . '</h1><p class="muted">Here is your academic overview.</p></div><time class="welcome-date" datetime="' . date('Y-m-d') . '"><span>' . date('l') . '</span><strong>' . date('j') . '</strong><span>' . date('F Y') . '</span></time></div><div class="section-heading"><div><h2>Overview</h2><p class="muted">Summary of your academic workspace.</p></div></div>';
    if ($role === 'admin') {
        $studentTotal = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND active=1")->fetchColumn();
        $subjectTotal = (int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
        $sectionTotal = (int) $pdo->query("SELECT COUNT(DISTINCT section) FROM users WHERE role='student' AND active=1 AND section IS NOT NULL AND section<>''")->fetchColumn();
        $submittedTotal = (int) $pdo->query("SELECT COUNT(*) FROM grades WHERE status='submitted'")->fetchColumn();
        $stats = [['Total students', $studentTotal, 'Active student accounts'], ['Subjects', $subjectTotal, 'Configured subjects'], ['Sections', $sectionTotal, 'Student groups'], ['Grades submitted', $submittedTotal, 'Awaiting review']];
    } elseif ($role === 'teacher') {
        $q = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE teacher_id=?');
        $q->execute([$uid]);
        $subjectCount = $q->fetchColumn();
        $q = $pdo->prepare('SELECT COUNT(*) FROM student_assignments WHERE teacher_id=?');
        $q->execute([$uid]);
        $studentCount = $q->fetchColumn();
        $q = $pdo->prepare("SELECT COUNT(*) FROM grades g JOIN subjects s ON s.id=g.subject_id WHERE s.teacher_id=? AND g.status='submitted'");
        $q->execute([$uid]);
        $pending = $q->fetchColumn();
        $stats = [['My Students', $studentCount, 'Total students'], ['My subjects', $subjectCount, 'Assigned classes'], ['For review', $pending, 'Submitted grades'], ['Status', 'Active', 'Teacher account']];
    } else {
        $q = $pdo->prepare('SELECT COUNT(*) FROM grades WHERE student_id=?');
        $q->execute([$uid]);
        $stats = [['Grade records', $q->fetchColumn(), 'Across all subjects'], ['Current quarter', 'Q4', 'Academic year 2026–2027'], ['Report cards', 'Ready', 'View or print grades'], ['Notifications', $unread, 'Unread updates']];
    }
    echo '<div class="stat-grid">';
    foreach ($stats as [$t, $v, $d])
        echo '<article class="stat"><span>' . e($t) . '</span><strong>' . e($v) . '</strong><small>' . e($d) . '</small></article>';
    echo '</div>';
    if ($role === 'admin') {
        $sectionRows = $pdo->query("SELECT section,COUNT(*) AS total FROM users WHERE role='student' AND active=1 AND section IS NOT NULL AND section<>'' GROUP BY section ORDER BY section LIMIT 8")->fetchAll();
        $maxStudents = 1;
        foreach ($sectionRows as $row)
            $maxStudents = max($maxStudents, (int) $row['total']);
        $barHeight = max(190, count($sectionRows) * 34 + 24);
        $barSvg = '<svg class="bar-chart" viewBox="0 0 520 ' . $barHeight . '" role="img" aria-labelledby="section-chart-title section-chart-desc"><title id="section-chart-title">Students by section</title><desc id="section-chart-desc">Horizontal bar chart of active students in each section.</desc>';
        if (!$sectionRows)
            $barSvg .= '<text x="14" y="35" class="chart-empty">No section data available</text>';
        foreach ($sectionRows as $i => $row) {
            $y = 15 + $i * 34;
            $width = round(300 * (int) $row['total'] / $maxStudents);
            $barSvg .= '<text x="0" y="' . ($y + 13) . '" class="chart-label">' . e($row['section']) . '</text><rect class="chart-track" x="155" y="' . $y . '" width="300" height="18" rx="8"/><rect class="chart-bar" x="155" y="' . $y . '" width="' . $width . '" height="18" rx="8"/><text x="465" y="' . ($y + 13) . '" class="chart-value">' . (int) $row['total'] . '</text>';
        }
        $barSvg .= '</svg>';
        $gradeStatuses = ['draft' => 0, 'submitted' => 0, 'approved' => 0, 'locked' => 0];
        foreach ($pdo->query('SELECT status,COUNT(*) AS total FROM grades GROUP BY status')->fetchAll() as $row)
            $gradeStatuses[$row['status']] = (int) $row['total'];
        $circ = 263.89;
        $offset = 0;
        $pieSvg = '<svg class="pie-chart" viewBox="0 0 120 120" role="img" aria-labelledby="grade-chart-title grade-chart-desc"><title id="grade-chart-title">Grade status distribution</title><desc id="grade-chart-desc">Donut chart showing grade records by status.</desc><circle class="chart-track-circle" cx="60" cy="60" r="42" fill="none" stroke-width="16"/>';
        $totalGrades = array_sum($gradeStatuses);
        foreach ($gradeStatuses as $status => $count) {
            $segment = $totalGrades ? round($circ * $count / $totalGrades, 2) : 0;
            $pieSvg .= '<circle class="pie-segment status-' . $status . '" cx="60" cy="60" r="42" fill="none" stroke-width="16" stroke-dasharray="' . $segment . ' ' . ($circ - $segment) . '" stroke-dashoffset="-' . $offset . '" transform="rotate(-90 60 60)"/>';
            $offset += $segment;
        }
        $pieSvg .= '<text x="60" y="57" class="pie-total">' . $totalGrades . '</text><text x="60" y="70" class="pie-caption">GRADES</text></svg>';
        echo '<div class="chart-grid"><article class="panel chart-panel"><div class="chart-heading"><div><h2>Students by section</h2><p class="muted">Active student enrollment</p></div></div>' . $barSvg . '</article><article class="panel chart-panel"><div class="chart-heading"><div><h2>Grade status</h2><p class="muted">All encoded grade records</p></div></div><div class="pie-layout">' . $pieSvg . '<ul class="chart-legend">';
        foreach ($gradeStatuses as $status => $count)
            echo '<li><span class="legend-dot status-' . e($status) . '"></span><span>' . ucfirst($status) . '</span><strong>' . (int) $count . '</strong></li>';
        echo '</ul></div></article></div>';
    }
    if ($role === 'teacher') {
        $q = $pdo->prepare('SELECT u.id,u.name,u.student_no,u.section FROM student_assignments a JOIN users u ON u.id=a.student_id WHERE a.teacher_id=? AND u.active=1 ORDER BY u.section,u.name');
        $q->execute([$uid]);
        $students = $q->fetchAll();
        echo '<div class="section-heading"><div><h2>My Students</h2><p class="muted">Roster assigned by the administrator.</p></div></div><div class="panel table-panel"><table><thead><tr><th>Student</th><th>Student number</th><th>Section</th></tr></thead><tbody>';
        if (!$students)
            echo '<tr><td class="empty" colspan="3">No students have been assigned yet.</td></tr>';
        foreach ($students as $s)
            echo '<tr><td><strong>' . e($s['name']) . '</strong></td><td>' . e($s['student_no'] ?? '—') . '</td><td>' . e($s['section'] ?? '—') . '</td></tr>';
        echo '</tbody></table></div>';
    }
    echo '<div class="section-heading"><div><h2>Quick access</h2><p class="muted">Go directly to a common task.</p></div></div><div class="quick-grid">';
    $quick = $role === 'admin' ? [['classes', 'Assign teachers', 'Manage subject and student assignments.'], ['monitor', 'Review grades', 'Approve or lock submissions.'], ['reports', 'Open reports', 'Review class performance.'], ['users', 'Manage users', 'Add accounts and update roles.']] : ($role === 'teacher' ? [['encode', 'Encode grades', 'Enter grades for assigned students.'], ['notifications', 'Notifications', 'See grade and system alerts.']] : [['grades', 'View my grades', 'Review quarterly results.'], ['grades', 'Report card', 'Print your grade report.'], ['notifications', 'Notifications', 'Check recent announcements.']]);
    foreach ($quick as [$u, $t, $d])
        echo '<a class="quick-card" href="index.php?page=' . $u . '"><span class="quick-icon">' . icon('arrow') . '</span><h3>' . $t . '</h3><p>' . $d . '</p></a>';
    echo '</div>';
} elseif ($page === 'users') {
    require_role('admin');
    $edit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
    $editing = null;
    if ($edit) {
        $q = $pdo->prepare('SELECT * FROM users WHERE id=?');
        $q->execute([$edit]);
        $editing = $q->fetch();
    }
    $users = $pdo->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
    echo '<div class="section-heading"><div><h2>Accounts</h2><p class="muted">Separate directories for each account type.</p></div><span class="pill">' . count($users) . ' total</span></div><div class="panel form-panel"><h3>' . ($editing ? 'Edit account' : 'Add an account') . '</h3><form class="form-grid" method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="user_save"><input type="hidden" name="id" value="' . ($editing ? (int) $editing['id'] : 0) . '"><label>Full name<input name="name" required value="' . e($editing['name'] ?? '') . '"></label><label>Email<input type="email" name="email" required value="' . e($editing['email'] ?? '') . '"></label><label>Role<select name="role">';
    foreach (['admin', 'teacher', 'student'] as $r)
        echo '<option ' . (($editing['role'] ?? 'student') === $r ? 'selected' : '') . ' value="' . $r . '">' . ucfirst($r) . '</option>';
    echo '</select></label><label>Student number<input name="student_no" value="' . e($editing['student_no'] ?? '') . '"></label><label>Section<input name="section" value="' . e($editing['section'] ?? '') . '"></label><label>Password ' . ($editing ? '<small>(leave blank to keep)</small>' : '') . '<input type="password" name="password" ' . ($editing ? '' : 'required minlength="8"') . '></label><div class="form-actions"><button class="primary">Save account</button></div></form></div>';
    foreach (['admin' => 'Administrators', 'teacher' => 'Teachers', 'student' => 'Students'] as $accountRole => $heading) {
        $group = array_values(array_filter($users, fn($u) => $u['role'] === $accountRole));
        $hasActions = $accountRole !== 'admin';
        echo '<section class="user-group"><div class="section-heading"><div><h2>' . $heading . '</h2><p class="muted">' . count($group) . ' accounts</p></div></div><div class="panel table-panel"><table><thead><tr><th>Name</th><th>Email</th>';
        if ($accountRole === 'student')
            echo '<th>Section</th><th>Student number</th>';
        if ($hasActions)
            echo '<th>Actions</th>';
        echo '</tr></thead><tbody>';
        if (!$group)
            echo '<tr><td class="empty" colspan="' . ($accountRole === 'admin' ? 2 : ($accountRole === 'student' ? 5 : 3)) . '">No accounts in this group yet.</td></tr>';
        foreach ($group as $u) {
            echo '<tr><td><strong>' . e($u['name']) . '</strong></td><td>' . e($u['email']) . '</td>';
            if ($accountRole === 'student')
                echo '<td>' . e($u['section'] ?? '—') . '</td><td>' . e($u['student_no'] ?? '—') . '</td>';
            if ($hasActions)
                echo '<td class="row-actions"><a class="text-link" href="index.php?page=users&edit=' . $u['id'] . '">Edit</a><form class="inline" method="post" data-confirm="Delete this user account?"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="user_delete"><input type="hidden" name="id" value="' . $u['id'] . '"><button class="text-link danger-link">Delete</button></form></td>';
            echo '</tr>';
        }
        echo '</tbody></table></div></section>';
    }
} elseif ($page === 'classes') {
    require_role('admin');
    $teachers = $pdo->query("SELECT id,name FROM users WHERE role='teacher' AND active=1 ORDER BY name")->fetchAll();
    $students = $pdo->query("SELECT id,name,student_no,section FROM users WHERE role='student' AND active=1 ORDER BY section,name")->fetchAll();
    $assignments = $pdo->query('SELECT a.student_id,u.name student,u.student_no,u.section,t.name teacher FROM student_assignments a JOIN users u ON u.id=a.student_id JOIN users t ON t.id=a.teacher_id ORDER BY t.name,u.name')->fetchAll();
    $rows = $pdo->query('SELECT s.*,u.name teacher FROM subjects s LEFT JOIN users u ON u.id=s.teacher_id ORDER BY s.section,s.name')->fetchAll();
    $subjectId = (int) ($_GET['edit_subject'] ?? 0);
    $editingSubject = null;
    if ($subjectId) {
        $q = $pdo->prepare('SELECT * FROM subjects WHERE id=?');
        $q->execute([$subjectId]);
        $editingSubject = $q->fetch();
    }
    echo '<div class="section-heading"><div><h2>Student–teacher assignments</h2><p class="muted">Only administrators assign students to teachers.</p></div></div><div class="panel form-panel"><form class="form-grid" method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="student_assignment_save"><label>Student<select name="student_id" required>';
    foreach ($students as $s)
        echo '<option value="' . $s['id'] . '">' . e($s['name'] . ' · ' . ($s['section'] ?? 'No section')) . '</option>';
    echo '</select></label><label>Teacher<select name="teacher_id" required>';
    foreach ($teachers as $t)
        echo '<option value="' . $t['id'] . '">' . e($t['name']) . '</option>';
    echo '</select></label><div class="form-actions"><button class="primary">Assign student</button></div></form></div><div class="panel table-panel"><table><thead><tr><th>Student</th><th>Student number</th><th>Section</th><th>Assigned teacher</th></tr></thead><tbody>';
    if (!$assignments)
        echo '<tr><td class="empty" colspan="4">No student–teacher assignments yet.</td></tr>';
    foreach ($assignments as $a)
        echo '<tr><td><strong>' . e($a['student']) . '</strong></td><td>' . e($a['student_no'] ?? '—') . '</td><td>' . e($a['section'] ?? '—') . '</td><td>' . e($a['teacher']) . '</td></tr>';
    echo '</tbody></table></div>';
    echo '<div class="section-heading section-spaced"><div><h2>Subject assignments</h2><p class="muted">Connect each subject and section to its teacher.</p></div></div><div class="panel form-panel"><form class="form-grid" method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="subject_save"><input type="hidden" name="id" value="' . (int) ($editingSubject['id'] ?? 0) . '"><label>Subject code<input name="code" placeholder="ENG-101" value="' . e($editingSubject['code'] ?? '') . '" required></label><label>Subject name<input name="subject" placeholder="English" value="' . e($editingSubject['name'] ?? '') . '" required></label><label>Section<input name="section" placeholder="Grade 10 - A" value="' . e($editingSubject['section'] ?? '') . '" required></label><label>Assigned teacher<select name="teacher_id"><option value="">Unassigned</option>';
    foreach ($teachers as $t)
        echo '<option value="' . $t['id'] . '" ' . ((int) ($editingSubject['teacher_id'] ?? 0) === (int) $t['id'] ? 'selected' : '') . '>' . e($t['name']) . '</option>';
    echo '</select></label><div class="form-actions"><a class="secondary button-link" href="index.php?page=classes">' . ($editingSubject ? 'Cancel edit' : 'Clear form') . '</a><button class="primary">' . ($editingSubject ? 'Update subject' : 'Save assignment') . '</button></div></form></div><div class="panel table-panel"><table><thead><tr><th>Code</th><th>Subject</th><th>Section</th><th>Teacher</th><th>Actions</th></tr></thead><tbody>';
    if (!$rows)
        echo '<tr><td class="empty" colspan="5">No subject assignments yet.</td></tr>';
    foreach ($rows as $r)
        echo '<tr><td><strong>' . e($r['code']) . '</strong></td><td>' . e($r['name']) . '</td><td>' . e($r['section']) . '</td><td>' . e($r['teacher'] ?? 'Unassigned') . '</td><td class="row-actions"><a class="text-link" href="index.php?page=classes&edit_subject=' . $r['id'] . '">Edit</a><form class="inline" method="post" data-confirm="Delete this subject and its grade records?"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="subject_delete"><input type="hidden" name="id" value="' . $r['id'] . '"><button class="text-link danger-link">Delete</button></form></td></tr>';
    echo '</tbody></table></div>';
} elseif (in_array($page, ['monitor', 'reports', 'grades', 'encode'], true)) {
    if ($page === 'encode')
        require_role('teacher');
    elseif ($page === 'grades')
        require_role('student');
    else
        require_role('admin');
    if ($page === 'encode') {
        $q = $pdo->prepare('SELECT * FROM subjects WHERE teacher_id=? ORDER BY section,name');
        $q->execute([$uid]);
        $subjects = $q->fetchAll();
        $q = $pdo->prepare("SELECT u.id,u.name,u.section FROM student_assignments a JOIN users u ON u.id=a.student_id WHERE a.teacher_id=? AND u.active=1 ORDER BY u.section,u.name");
        $q->execute([$uid]);
        $students = $q->fetchAll();
        $editGradeId = (int) ($_GET['edit_grade'] ?? 0);
        $editingGrade = null;
        if ($editGradeId) {
            $q = $pdo->prepare("SELECT g.* FROM grades g JOIN subjects s ON s.id=g.subject_id WHERE g.id=? AND s.teacher_id=? AND g.status='draft'");
            $q->execute([$editGradeId, $uid]);
            $editingGrade = $q->fetch();
        }
        echo '<div class="section-heading"><div><h2>' . ($editingGrade ? 'Edit grade draft' : 'Grade encoding') . '</h2><p class="muted">Weights: written work 30%, performance 50%, exam 20%.</p></div></div><div class="panel form-panel"><form class="form-grid" method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="grade_save"><label>Subject<select name="subject_id" required>';
        foreach ($subjects as $s)
            echo '<option value="' . $s['id'] . '" ' . ((int) ($editingGrade['subject_id'] ?? 0) === (int) $s['id'] ? 'selected' : '') . '>' . e($s['code'] . ' · ' . $s['name'] . ' / ' . $s['section']) . '</option>';
        echo '</select></label><label>Student<select name="student_id" required>';
        foreach ($students as $s)
            echo '<option value="' . $s['id'] . '" ' . ((int) ($editingGrade['student_id'] ?? 0) === (int) $s['id'] ? 'selected' : '') . '>' . e($s['name'] . ' / ' . $s['section']) . '</option>';
        echo '</select></label><label>Quarter<select name="quarter">';
        for ($i = 1; $i <= 4; $i++)
            echo '<option value="' . $i . '" ' . ((int) ($editingGrade['quarter'] ?? 1) === $i ? 'selected' : '') . '>Quarter ' . $i . '</option>';
        echo '</select></label>';
        foreach (['written' => 'Written work (30%)', 'performance' => 'Performance (50%)', 'exam' => 'Quarterly exam (20%)'] as $n => $label)
            echo '<label>' . e($label) . '<input type="number" name="' . $n . '" min="0" max="100" step="0.01" value="' . e($editingGrade[$n] ?? '') . '" required></label>';
        echo '<div class="form-actions">' . ($editingGrade ? '<a class="secondary button-link" href="index.php?page=encode">Cancel edit</a>' : '') . '<button class="secondary" name="save_draft" value="1">Save draft</button><button class="primary" name="submit_grade" value="1">Submit grade</button></div></form></div>';
        $sql = "SELECT g.*,u.name student,s.name subject,s.code,s.section FROM grades g JOIN users u ON u.id=g.student_id JOIN subjects s ON s.id=g.subject_id JOIN student_assignments a ON a.student_id=g.student_id AND a.teacher_id=s.teacher_id WHERE s.teacher_id=? ORDER BY g.quarter DESC";
        $q = $pdo->prepare($sql);
        $q->execute([$uid]);
        $rows = $q->fetchAll();
        render_grades($rows, false, true);
    } elseif ($page === 'grades') {
        $q = $pdo->prepare("SELECT g.*,s.name subject,s.code,s.section FROM grades g JOIN subjects s ON s.id=g.subject_id WHERE g.student_id=? AND g.status IN ('approved','locked') ORDER BY g.quarter,s.name");
        $q->execute([$uid]);
        echo '<div class="section-heading"><div><h2>Quarterly grades</h2><p class="muted">Released grades are available to print using your browser.</p></div><button class="secondary" data-action="print">Print report card</button></div>';
        render_grades($q->fetchAll(), false);
    } else {
        $q = $pdo->query('SELECT g.*,u.name student,s.name subject,s.code,s.section FROM grades g JOIN users u ON u.id=g.student_id JOIN subjects s ON s.id=g.subject_id ORDER BY g.status,g.quarter,s.section,u.name');
        $rows = $q->fetchAll();
        if ($page === 'monitor')
            render_grades($rows, true);
        else {
            echo '<div class="section-heading"><div><h2>Grade summary</h2><p class="muted">Class performance by student and subject.</p></div><button class="secondary" data-action="print">Print summary</button></div>';
            render_grades($rows, false);
        }
    }
} elseif ($page === 'notifications') {
    require_role('teacher', 'student');
    $q = $pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC');
    $q->execute([$uid]);
    $rows = $q->fetchAll();
    $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$uid]);
    echo '<div class="section-heading"><div><h2>Recent updates</h2><p class="muted">Grade submissions and school announcements.</p></div></div><div class="panel">';
    if (!$rows)
        echo '<div class="empty">No notifications yet.</div>';
    foreach ($rows as $n)
        echo '<article class="notification"><span class="notice-icon">' . icon('bell') . '</span><div><strong>' . e($n['message']) . '</strong><small>' . e(date('M d, Y · g:i A', strtotime($n['created_at']))) . '</small></div></article>';
    echo '</div>';
} else {
    echo '<div class="empty">Page not found.</div>';
}
function render_grades(array $rows, bool $actions, bool $teacherDrafts = false): void
{
    echo '<div class="panel table-panel"><table><thead><tr><th>Student</th><th>Subject / section</th><th>Quarter</th><th>Written</th><th>Performance</th><th>Exam</th><th>Final</th><th>Status</th>' . (($actions || $teacherDrafts) ? '<th>Action</th>' : '') . '</tr></thead><tbody>';
    if (!$rows)
        echo '<tr><td colspan="9" class="empty">No grade records yet.</td></tr>';
    foreach ($rows as $r) {
        echo '<tr><td><strong>' . e($r['student'] ?? user()['name']) . '</strong></td><td>' . e(($r['code'] ?? '') . ' · ' . $r['subject'] . ' / ' . ($r['section'] ?? '')) . '</td><td>Q' . (int) $r['quarter'] . '</td><td>' . number_format((float) $r['written'], 2) . '</td><td>' . number_format((float) $r['performance'], 2) . '</td><td>' . number_format((float) $r['exam'], 2) . '</td><td><strong>' . number_format((float) $r['final_grade'], 2) . '</strong></td><td><span class="status ' . e($r['status']) . '">' . e($r['status']) . '</span></td>';
        if ($actions || $teacherDrafts) {
            echo '<td>';
            if ($teacherDrafts && $r['status'] === 'draft')
                echo '<a class="text-link" href="index.php?page=encode&edit_grade=' . $r['id'] . '">Edit draft</a>';
            if ($actions && $r['status'] === 'submitted') {
                foreach (['approved' => 'Approve', 'locked' => 'Lock'] as $st => $label)
                    echo '<form class="inline" method="post"><input type="hidden" name="csrf" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="grade_status"><input type="hidden" name="grade_id" value="' . $r['id'] . '"><input type="hidden" name="status" value="' . $st . '"><button class="text-link">' . $label . '</button></form>';
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
