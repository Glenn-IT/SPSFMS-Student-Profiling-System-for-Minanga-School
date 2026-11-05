<?php
require_once __DIR__ . '/../../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$role = $data['role'] ?? '';
if (!in_array($role, ['teacher', 'student'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid role.']);
    exit;
}

$username    = trim($data['username'] ?? '');
$password    = $data['password'] ?? '';
$confirm     = $data['confirm_password'] ?? '';
$email       = trim($data['email'] ?? '');
$secQuestion = trim($data['sec_question'] ?? '');
$secAnswer   = trim($data['sec_answer'] ?? '');

if (!$username || !$password || !$email || !$secQuestion || !$secAnswer) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Password must be at least 6 characters.']);
    exit;
}
if ($password !== $confirm) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Passwords do not match.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->execute([$username, $email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'message' => 'Username or email is already registered.']);
    exit;
}

$name = null;
$position = null;
$advisoryGrade = null;
$advisorySubject = null;
$lrn = null;
$gradeLevel = null;
$section = null;
$advisoryClasses = [];

if ($role === 'teacher') {
    $name = trim($data['name'] ?? '');
    if (isset($data['advisory_classes']) && is_array($data['advisory_classes'])) {
        foreach ($data['advisory_classes'] as $c) {
            $g = trim($c['grade_level'] ?? '');
            $s = trim($c['section'] ?? '');
            if ($g && $s) {
                $advisoryClasses[] = ['grade_level' => $g, 'section' => $s];
            }
        }
    } else {
        $ag = trim($data['advisory_grade'] ?? '');
        $as = trim($data['advisory_subject'] ?? '');
        if ($ag && $as) {
            $advisoryClasses[] = ['grade_level' => $ag, 'section' => $as];
        }
    }

    if (!$name || empty($advisoryClasses)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Please fill in your name and at least one advisory class (grade & section).']);
        exit;
    }

    if (count($advisoryClasses) > 3) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'A teacher can have at most 3 advisory classes.']);
        exit;
    }

    // Duplicate check within submitted list
    $seen = [];
    foreach ($advisoryClasses as $c) {
        $k = $c['grade_level'] . '|' . $c['section'];
        if (isset($seen[$k])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => "Duplicate class selected: {$c['grade_level']} - {$c['section']}."]);
            exit;
        }
        $seen[$k] = true;
    }

    // Duplicate advisory check against OTHER teachers in teacher_classes
    $dupStmt = $pdo->prepare("
        SELECT tc.teacher_id, u.name
        FROM teacher_classes tc
        JOIN users u ON u.id = tc.teacher_id
        WHERE tc.grade_level = ? AND tc.section = ?
        LIMIT 1
    ");

    foreach ($advisoryClasses as $c) {
        $dupStmt->execute([$c['grade_level'], $c['section']]);
        $existingAdvisor = $dupStmt->fetch();
        if ($existingAdvisor) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'message' => "The section '{$c['section']}' in {$c['grade_level']} is already assigned to advisor '" . $existingAdvisor['name'] . "'."]);
            exit;
        }
    }

    $posParts = [];
    foreach ($advisoryClasses as $c) {
        $posParts[] = $c['grade_level'] . ' - Section ' . $c['section'];
    }
    $position = implode(', ', $posParts);
    $advisoryGrade = $advisoryClasses[0]['grade_level'];
    $advisorySubject = $advisoryClasses[0]['section'];
} else {
    $lrn = trim($data['lrn'] ?? '');
    if (!$lrn || !ctype_digit((string)$lrn) || strlen((string)$lrn) !== 12) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'LRN must be a 12-digit number (no letters allowed).']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT * FROM students WHERE lrn = ? LIMIT 1');
    $stmt->execute([$lrn]);
    $student = $stmt->fetch();
    if (!$student) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'No student record found with that LRN. Please contact the Admin.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE lrn = ? AND role = "student" LIMIT 1');
    $stmt->execute([$lrn]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'An account already exists for this LRN.']);
        exit;
    }

    $name       = trim($student['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $student['last_name']);
    $gradeLevel = $student['grade_level'];
    $section    = $student['section'];
}

$stmt = $pdo->prepare('INSERT INTO users (role, username, password, name, email, position, advisory_grade, advisory_subject, lrn, grade_level, section, status, sec_question, sec_answer) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
$stmt->execute([
    $role,
    $username,
    password_hash($password, PASSWORD_BCRYPT),
    $name,
    $email,
    $position,
    $advisoryGrade,
    $advisorySubject,
    $lrn,
    $gradeLevel,
    $section,
    'active',
    $secQuestion,
    $secAnswer,
]);

$newUserId = (int)$pdo->lastInsertId();

if ($role === 'teacher' && !empty($advisoryClasses)) {
    syncTeacherAdvisoryClasses($pdo, $newUserId, $advisoryClasses);
}

echo json_encode(['ok' => true, 'message' => 'Account created successfully. You can now log in.']);

