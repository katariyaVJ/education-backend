<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    jsonResponse(['status' => 'ok']);
}

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = preg_replace('#^.*/api#', '/api', $path);

// 1. GET /api/standards
if ($method === 'GET' && $path === '/api/standards') {
    $rows = $pdo->query('SELECT id, slug, name FROM standards ORDER BY id')->fetchAll();
    jsonResponse(['data' => $rows]);
}

// 2. GET /api/subjects?standard_id=1
if ($method === 'GET' && $path === '/api/subjects') {
    $stdId = (int)($_GET['standard_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, slug, name FROM subjects WHERE standard_id = ? ORDER BY id');
    $stmt->execute([$stdId]);
    jsonResponse(['data' => $stmt->fetchAll()]);
}

// 3. GET /api/chapters?subject_id=1
if ($method === 'GET' && $path === '/api/chapters') {
    $subId = (int)($_GET['subject_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, chapter_number, name FROM chapters WHERE subject_id = ? ORDER BY chapter_number, id');
    $stmt->execute([$subId]);
    jsonResponse(['data' => $stmt->fetchAll()]);
}

// 4. GET /api/topics?chapter_id=1
if ($method === 'GET' && $path === '/api/topics') {
    $chId = (int)($_GET['chapter_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, name, collected_questions FROM topics WHERE chapter_id = ? ORDER BY id');
    $stmt->execute([$chId]);
    jsonResponse(['data' => $stmt->fetchAll()]);
}

// 5. GET /api/questions?topic_id=1&lang=en&page=1&level=&search=
if ($method === 'GET' && $path === '/api/questions') {
    $topicId = (int)($_GET['topic_id'] ?? 0);
    $lang = in_array($_GET['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $_GET['lang'] : 'en';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(10, min(100, (int)($_GET['limit'] ?? 30)));
    $offset = ($page - 1) * $limit;
    $search = trim($_GET['search'] ?? '');
    $level = trim($_GET['level'] ?? '');

    $where = 'topic_id = ?';
    $params = [$topicId];

    if ($level !== '') {
        $where .= ' AND level = ?';
        $params[] = $level;
    }
    if ($search !== '') {
        $where .= " AND ({$lang}_question LIKE ? OR CAST(source_qid AS TEXT) = ?)";
        $params[] = "%{$search}%";
        $params[] = $search;
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE {$where}");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "SELECT id, source_qid, topic_id, level, correct_answer,
                   {$lang}_question AS question,
                   {$lang}_opt_a AS opt_a, {$lang}_opt_b AS opt_b,
                   {$lang}_opt_c AS opt_c, {$lang}_opt_d AS opt_d,
                   {$lang}_solution AS solution,
                   {$lang}_q_img AS q_img, {$lang}_s_img AS s_img
            FROM questions
            WHERE {$where}
            ORDER BY id DESC
            LIMIT {$limit} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    jsonResponse([
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'data' => $stmt->fetchAll()
    ]);
}

// 6. POST /api/generate-paper (Supports sections, sets A/B/C/D with no-repeat, manual_ids)
if ($method === 'POST' && $path === '/api/generate-paper') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $topicIds = array_values(array_filter(array_map('intval', $in['topic_ids'] ?? [])));
    $manualIds = array_values(array_filter(array_map('intval', $in['manual_ids'] ?? [])));
    $lang = in_array($in['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $in['lang'] : 'en';
    $sets = $in['sets'] ?? ['A'];
    if (!is_array($sets) || empty($sets)) {
        $sets = ['A'];
    }
    $sections = $in['sections'] ?? [];
    $simpleCount = max(1, min(200, (int)($in['count'] ?? 20)));

    if (empty($topicIds) && empty($manualIds)) {
        jsonResponse(['error' => 'Please select at least one topic or manual question.'], 400);
    }

    $selectCols = "id, source_qid, level, correct_answer,
                   {$lang}_question AS question,
                   {$lang}_opt_a AS opt_a, {$lang}_opt_b AS opt_b,
                   {$lang}_opt_c AS opt_c, {$lang}_opt_d AS opt_d,
                   {$lang}_solution AS solution,
                   {$lang}_q_img AS q_img, {$lang}_s_img AS s_img";

    $generatedSets = [];
    $usedGlobalIds = [];

    foreach ($sets as $setName) {
        $setSections = [];

        if (!empty($manualIds)) {
            $ph = implode(',', array_fill(0, count($manualIds), '?'));
            $stmt = $pdo->prepare("SELECT {$selectCols} FROM questions WHERE id IN ({$ph})");
            $stmt->execute($manualIds);
            $qs = $stmt->fetchAll();
            shuffle($qs);
            $setSections[] = [
                'name' => 'Section A (Selected Questions)',
                'marks_per_q' => 1,
                'questions' => $qs
            ];
        } elseif (!empty($sections)) {
            foreach ($sections as $sec) {
                $secCount = max(1, min(100, (int)($sec['count'] ?? 10)));
                $secLevel = trim((string)($sec['level'] ?? ''));
                $secMarks = max(1, (int)($sec['marks_per_q'] ?? 1));
                $secName = $sec['name'] ?? 'Section';

                $ph = implode(',', array_fill(0, count($topicIds), '?'));
                $params = $topicIds;
                $where = "topic_id IN ({$ph})";

                if ($secLevel !== '') {
                    $where .= ' AND level = ?';
                    $params[] = $secLevel;
                }
                if (!empty($usedGlobalIds)) {
                    $exPh = implode(',', array_fill(0, count($usedGlobalIds), '?'));
                    $where .= " AND id NOT IN ({$exPh})";
                    $params = array_merge($params, $usedGlobalIds);
                }

                $stmt = $pdo->prepare("SELECT {$selectCols} FROM questions WHERE {$where} ORDER BY RANDOM() LIMIT {$secCount}");
                $stmt->execute($params);
                $qs = $stmt->fetchAll();

                // Fallback if not enough unique questions remain across sets
                if (count($qs) < $secCount && !empty($usedGlobalIds)) {
                    $needed = $secCount - count($qs);
                    $fParams = $topicIds;
                    $fWhere = "topic_id IN ({$ph})";
                    if ($secLevel !== '') {
                        $fWhere .= ' AND level = ?';
                        $fParams[] = $secLevel;
                    }
                    $fStmt = $pdo->prepare("SELECT {$selectCols} FROM questions WHERE {$fWhere} ORDER BY RANDOM() LIMIT {$needed}");
                    $fStmt->execute($fParams);
                    $qs = array_merge($qs, $fStmt->fetchAll());
                }

                foreach ($qs as $q) {
                    $usedGlobalIds[] = (int)$q['id'];
                }

                $setSections[] = [
                    'name' => $secName,
                    'marks_per_q' => $secMarks,
                    'questions' => $qs
                ];
            }
        } else {
            $ph = implode(',', array_fill(0, count($topicIds), '?'));
            $params = $topicIds;
            $where = "topic_id IN ({$ph})";
            if (!empty($usedGlobalIds)) {
                $exPh = implode(',', array_fill(0, count($usedGlobalIds), '?'));
                $where .= " AND id NOT IN ({$exPh})";
                $params = array_merge($params, $usedGlobalIds);
            }
            $stmt = $pdo->prepare("SELECT {$selectCols} FROM questions WHERE {$where} ORDER BY RANDOM() LIMIT {$simpleCount}");
            $stmt->execute($params);
            $qs = $stmt->fetchAll();
            foreach ($qs as $q) {
                $usedGlobalIds[] = (int)$q['id'];
            }
            $setSections[] = [
                'name' => 'Section A (Multiple Choice Questions)',
                'marks_per_q' => 1,
                'questions' => $qs
            ];
        }

        $generatedSets[$setName] = $setSections;
    }

    // Save paper metadata to history
    $totalMarks = 0;
    $firstSet = reset($generatedSets);
    if (is_array($firstSet)) {
        foreach ($firstSet as $s) {
            $totalMarks += count($s['questions']) * (int)$s['marks_per_q'];
        }
    }

    $pdo->prepare("INSERT INTO generated_papers (title, institute_name, board, medium, standard_id, subject_id, total_marks, duration, exam_date, watermark_text, sets_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([
            $in['title'] ?? 'Unit Test Paper',
            $in['institute_name'] ?? 'My Coaching Institute',
            $in['board'] ?? 'GSEB',
            $lang,
            (int)($in['standard_id'] ?? 0),
            (int)($in['subject_id'] ?? 0),
            $totalMarks,
            $in['duration'] ?? '1 Hour',
            $in['exam_date'] ?? date('Y-m-d'),
            $in['watermark_text'] ?? '',
            count($sets)
        ]);
    logActivity($pdo, 'Admin', 'Generated Paper', ($in['title'] ?? 'Paper') . " (" . count($sets) . " Sets, {$totalMarks} Marks)");

    jsonResponse([
        'sets' => $generatedSets,
        'total_marks' => $totalMarks
    ]);
}

// 7. POST /api/admin/questions (Create)
if ($method === 'POST' && $path === '/api/admin/questions') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $topicId = (int)($in['topic_id'] ?? 0);
    if ($topicId <= 0) {
        jsonResponse(['error' => 'Valid topic_id is required.'], 400);
    }

    $sourceQid = (int)($in['source_qid'] ?? time());
    $stmt = $pdo->prepare("
        INSERT INTO questions (
            source_qid, topic_id, level, correct_answer, exams_json,
            en_question, en_opt_a, en_opt_b, en_opt_c, en_opt_d, en_solution, en_q_img, en_s_img,
            gu_question, gu_opt_a, gu_opt_b, gu_opt_c, gu_opt_d, gu_solution, gu_q_img, gu_s_img,
            hi_question, hi_opt_a, hi_opt_b, hi_opt_c, hi_opt_d, hi_solution, hi_q_img, hi_s_img
        ) VALUES (?, ?, ?, ?, '[]', ?, ?, ?, ?, ?, ?, '', '', ?, ?, ?, ?, ?, ?, '', '', ?, ?, ?, ?, ?, ?, '', '')
    ");
    $stmt->execute([
        $sourceQid, $topicId, $in['level'] ?? '1', $in['correct_answer'] ?? 'que_a',
        $in['en_question'] ?? '', $in['en_opt_a'] ?? '', $in['en_opt_b'] ?? '', $in['en_opt_c'] ?? '', $in['en_opt_d'] ?? '', $in['en_solution'] ?? '',
        $in['gu_question'] ?? '', $in['gu_opt_a'] ?? '', $in['gu_opt_b'] ?? '', $in['gu_opt_c'] ?? '', $in['gu_opt_d'] ?? '', $in['gu_solution'] ?? '',
        $in['hi_question'] ?? '', $in['hi_opt_a'] ?? '', $in['hi_opt_b'] ?? '', $in['hi_opt_c'] ?? '', $in['hi_opt_d'] ?? '', $in['hi_solution'] ?? ''
    ]);
    $newId = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE topics SET collected_questions = collected_questions + 1 WHERE id = ?')->execute([$topicId]);
    logActivity($pdo, 'Admin', 'Added Question', "Question #{$newId} in Topic #{$topicId}");
    jsonResponse(['message' => 'Question created', 'id' => $newId], 201);
}

// 8. PUT /api/admin/questions/{id} (Update)
if ($method === 'PUT' && preg_match('#^/api/admin/questions/(\d+)$#', $path, $m)) {
    $id = (int)$m[1];
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $lang = in_array($in['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $in['lang'] : 'en';

    $stmt = $pdo->prepare("
        UPDATE questions
        SET level = ?, correct_answer = ?,
            {$lang}_question = ?, {$lang}_opt_a = ?, {$lang}_opt_b = ?,
            {$lang}_opt_c = ?, {$lang}_opt_d = ?, {$lang}_solution = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $in['level'] ?? '1',
        $in['correct_answer'] ?? 'que_a',
        $in['question'] ?? '',
        $in['opt_a'] ?? '',
        $in['opt_b'] ?? '',
        $in['opt_c'] ?? '',
        $in['opt_d'] ?? '',
        $in['solution'] ?? '',
        $id
    ]);
    logActivity($pdo, 'Admin', 'Updated Question', "Question #{$id} ({$lang})");
    jsonResponse(['message' => 'Question updated']);
}

// 9. DELETE /api/admin/questions/{id} (Delete)
if ($method === 'DELETE' && preg_match('#^/api/admin/questions/(\d+)$#', $path, $m)) {
    $id = (int)$m[1];
    $row = $pdo->prepare('SELECT topic_id FROM questions WHERE id = ?');
    $row->execute([$id]);
    $q = $row->fetch();
    if ($q) {
        $pdo->prepare('DELETE FROM questions WHERE id = ?')->execute([$id]);
        $pdo->prepare('UPDATE topics SET collected_questions = MAX(0, collected_questions - 1) WHERE id = ?')->execute([$q['topic_id']]);
        logActivity($pdo, 'Admin', 'Deleted Question', "Question #{$id}");
    }
    jsonResponse(['message' => 'Question deleted']);
}

// 10. GET /api/admin/dashboard
if ($method === 'GET' && $path === '/api/admin/dashboard') {
    $stats = [
        'standards' => (int)$pdo->query('SELECT COUNT(*) FROM standards')->fetchColumn(),
        'subjects' => (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
        'chapters' => (int)$pdo->query('SELECT COUNT(*) FROM chapters')->fetchColumn(),
        'topics' => (int)$pdo->query('SELECT COUNT(*) FROM topics')->fetchColumn(),
        'questions' => (int)$pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn(),
        'papers' => (int)$pdo->query('SELECT COUNT(*) FROM generated_papers')->fetchColumn(),
        'pyq_exams' => (int)$pdo->query('SELECT COUNT(*) FROM pyq_exams')->fetchColumn(),
        'pyq_papers' => (int)$pdo->query('SELECT COUNT(*) FROM pyq_papers')->fetchColumn(),
        'pyq_questions' => (int)$pdo->query('SELECT COUNT(*) FROM pyq_questions')->fetchColumn(),
        'live_exams' => (int)$pdo->query('SELECT COUNT(*) FROM exams')->fetchColumn(),
        'institutes' => (int)$pdo->query('SELECT COUNT(*) FROM institutes')->fetchColumn(),
        'users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    ];
    $recentPapers = $pdo->query('SELECT * FROM generated_papers ORDER BY id DESC LIMIT 10')->fetchAll();
    $recentActivity = $pdo->query('SELECT * FROM activity_logs ORDER BY id DESC LIMIT 15')->fetchAll();
    jsonResponse(['stats' => $stats, 'recent_papers' => $recentPapers, 'recent_activity' => $recentActivity]);
}

// 11. Institutes & Users Management
if ($method === 'GET' && $path === '/api/admin/institutes') {
    jsonResponse(['data' => $pdo->query('SELECT * FROM institutes ORDER BY id DESC')->fetchAll()]);
}

if ($method === 'POST' && $path === '/api/admin/institutes') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $stmt = $pdo->prepare("INSERT INTO institutes (name, code, logo_url, address, phone, status) VALUES (?, ?, ?, ?, ?, 'verified')");
    $stmt->execute([
        $in['name'] ?? 'New Institute',
        $in['code'] ?? ('INST' . rand(100, 999)),
        $in['logo_url'] ?? '',
        $in['address'] ?? '',
        $in['phone'] ?? ''
    ]);
    logActivity($pdo, 'Admin', 'Added Institute', $in['name'] ?? '');
    jsonResponse(['message' => 'Institute created', 'id' => (int)$pdo->lastInsertId()], 201);
}

if ($method === 'GET' && $path === '/api/admin/users') {
    $rows = $pdo->query('SELECT u.id, u.name, u.email, u.role, u.status, u.created_at, i.name AS institute_name FROM users u LEFT JOIN institutes i ON u.institute_id = i.id ORDER BY u.id DESC')->fetchAll();
    jsonResponse(['data' => $rows]);
}

if ($method === 'POST' && $path === '/api/admin/users') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $hash = password_hash($in['password'] ?? '123456', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, institute_id, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $in['name'] ?? 'User',
        $in['email'] ?? ('user' . time() . '@eduapp.com'),
        $hash,
        $in['role'] ?? 'teacher',
        (int)($in['institute_id'] ?? 1),
        $in['status'] ?? 'verified'
    ]);
    logActivity($pdo, 'Admin', 'Added User', ($in['name'] ?? '') . ' (' . ($in['role'] ?? 'teacher') . ')');
    jsonResponse(['message' => 'User created', 'id' => (int)$pdo->lastInsertId()], 201);
}

if ($method === 'PUT' && preg_match('#^/api/admin/users/(\d+)/status$#', $path, $m)) {
    $id = (int)$m[1];
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $status = in_array($in['status'] ?? 'verified', ['verified', 'pending', 'suspended'], true) ? $in['status'] : 'verified';
    $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $id]);
    logActivity($pdo, 'Admin', 'Updated User Status', "User #{$id} -> {$status}");
    jsonResponse(['message' => 'Status updated']);
}

// ============================================================================
// 12. LIVE EXAM / LIVE TEST APIS (For Website & Flutter Mobile App)
// ============================================================================

// Create Live Exam: POST /api/exams
if ($method === 'POST' && $path === '/api/exams') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $topicIds = array_values(array_filter(array_map('intval', $in['topic_ids'] ?? [])));
    $count = max(1, min(200, (int)($in['total_questions'] ?? 20)));
    $lang = in_array($in['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $in['lang'] : 'en';

    if (empty($topicIds)) {
        jsonResponse(['error' => 'topic_ids is required'], 400);
    }

    $ph = implode(',', array_fill(0, count($topicIds), '?'));
    $stmt = $pdo->prepare("SELECT id FROM questions WHERE topic_id IN ({$ph}) ORDER BY RANDOM() LIMIT {$count}");
    $stmt->execute($topicIds);
    $qIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $pdo->prepare("INSERT INTO exams (title, standard_id, subject_id, topic_ids_json, lang, total_questions, marks_per_q, negative_marks, duration_minutes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')")
        ->execute([
            $in['title'] ?? 'Live Practice Test',
            (int)($in['standard_id'] ?? 0),
            (int)($in['subject_id'] ?? 0),
            json_encode($topicIds),
            $lang,
            count($qIds),
            (float)($in['marks_per_q'] ?? 1.0),
            (float)($in['negative_marks'] ?? 0.0),
            max(1, (int)($in['duration_minutes'] ?? 30))
        ]);
    $examId = (int)$pdo->lastInsertId();

    $insQ = $pdo->prepare('INSERT INTO exam_questions (exam_id, question_id, sort_order) VALUES (?, ?, ?)');
    foreach ($qIds as $idx => $qid) {
        $insQ->execute([$examId, (int)$qid, $idx + 1]);
    }

    logActivity($pdo, 'Admin', 'Created Live Exam', ($in['title'] ?? 'Live Test') . " (#{$examId}, " . count($qIds) . " Qs)");
    jsonResponse(['message' => 'Live exam created', 'exam_id' => $examId, 'total_questions' => count($qIds)], 201);
}

// List Active Live Exams: GET /api/exams
if ($method === 'GET' && $path === '/api/exams') {
    $rows = $pdo->query("SELECT id, title, standard_id, subject_id, lang, total_questions, marks_per_q, negative_marks, duration_minutes, status, created_at FROM exams WHERE status = 'active' ORDER BY id DESC")->fetchAll();
    jsonResponse(['data' => $rows]);
}

// Start Live Exam Attempt (No answers/solutions exposed): POST /api/exams/{id}/start
if ($method === 'POST' && preg_match('#^/api/exams/(\d+)/start$#', $path, $m)) {
    $examId = (int)$m[1];
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $examStmt = $pdo->prepare('SELECT * FROM exams WHERE id = ?');
    $examStmt->execute([$examId]);
    $exam = $examStmt->fetch();
    if (!$exam) {
        jsonResponse(['error' => 'Exam not found'], 404);
    }

    $lang = in_array($exam['lang'], ['en', 'gu', 'hi'], true) ? $exam['lang'] : 'en';
    $qStmt = $pdo->prepare("
        SELECT q.id, q.source_qid, q.level,
               q.{$lang}_question AS question,
               q.{$lang}_opt_a AS opt_a, q.{$lang}_opt_b AS opt_b,
               q.{$lang}_opt_c AS opt_c, q.{$lang}_opt_d AS opt_d,
               q.{$lang}_q_img AS q_img
        FROM exam_questions eq
        JOIN questions q ON q.id = eq.question_id
        WHERE eq.exam_id = ?
        ORDER BY eq.sort_order ASC
    ");
    $qStmt->execute([$examId]);
    $questions = $qStmt->fetchAll();

    $maxScore = count($questions) * (float)$exam['marks_per_q'];
    $pdo->prepare("INSERT INTO exam_attempts (exam_id, student_name, student_identifier, total_questions, max_score, status) VALUES (?, ?, ?, ?, ?, 'in_progress')")
        ->execute([
            $examId,
            $in['student_name'] ?? 'Student',
            $in['student_identifier'] ?? '',
            count($questions),
            $maxScore
        ]);
    $attemptId = (int)$pdo->lastInsertId();

    jsonResponse([
        'attempt_id' => $attemptId,
        'exam' => [
            'id' => $exam['id'],
            'title' => $exam['title'],
            'duration_minutes' => (int)$exam['duration_minutes'],
            'marks_per_q' => (float)$exam['marks_per_q'],
            'negative_marks' => (float)$exam['negative_marks'],
            'total_questions' => count($questions)
        ],
        'questions' => $questions
    ], 201);
}

// Submit Live Exam & Auto-Calculate Marks: POST /api/exams/attempts/{attempt_id}/submit
if ($method === 'POST' && preg_match('#^/api/exams/attempts/(\d+)/submit$#', $path, $m)) {
    $attemptId = (int)$m[1];
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $submittedAnswers = $in['answers'] ?? [];

    $attStmt = $pdo->prepare('SELECT * FROM exam_attempts WHERE id = ?');
    $attStmt->execute([$attemptId]);
    $attempt = $attStmt->fetch();
    if (!$attempt) {
        jsonResponse(['error' => 'Attempt not found'], 404);
    }

    $examStmt = $pdo->prepare('SELECT * FROM exams WHERE id = ?');
    $examStmt->execute([$attempt['exam_id']]);
    $exam = $examStmt->fetch();
    $lang = in_array($exam['lang'], ['en', 'gu', 'hi'], true) ? $exam['lang'] : 'en';

    $qStmt = $pdo->prepare("
        SELECT q.id, q.correct_answer, q.{$lang}_solution AS solution, q.{$lang}_s_img AS s_img
        FROM exam_questions eq
        JOIN questions q ON q.id = eq.question_id
        WHERE eq.exam_id = ?
        ORDER BY eq.sort_order ASC
    ");
    $qStmt->execute([$exam['id']]);
    $questions = $qStmt->fetchAll();

    $correct = 0;
    $wrong = 0;
    $unattempted = 0;
    $review = [];

    $pdo->prepare('DELETE FROM exam_answers WHERE attempt_id = ?')->execute([$attemptId]);
    $insAns = $pdo->prepare('INSERT INTO exam_answers (attempt_id, question_id, selected_option, is_correct) VALUES (?, ?, ?, ?)');

    foreach ($questions as $q) {
        $qid = (string)$q['id'];
        $selected = trim((string)($submittedAnswers[$qid] ?? ''));
        $isCorrect = 0;

        if ($selected === '') {
            $unattempted++;
        } elseif ($selected === $q['correct_answer']) {
            $correct++;
            $isCorrect = 1;
        } else {
            $wrong++;
        }

        $insAns->execute([$attemptId, (int)$q['id'], $selected, $isCorrect]);
        $review[] = [
            'question_id' => (int)$q['id'],
            'selected_option' => $selected,
            'correct_answer' => $q['correct_answer'],
            'is_correct' => (bool)$isCorrect,
            'solution' => $q['solution'],
            's_img' => $q['s_img']
        ];
    }

    $score = ($correct * (float)$exam['marks_per_q']) - ($wrong * (float)$exam['negative_marks']);
    $maxScore = count($questions) * (float)$exam['marks_per_q'];
    $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0.0;

    $pdo->prepare("UPDATE exam_attempts SET submitted_at = CURRENT_TIMESTAMP, correct_count = ?, wrong_count = ?, unattempted_count = ?, score = ?, max_score = ?, percentage = ?, status = 'submitted' WHERE id = ?")
        ->execute([$correct, $wrong, $unattempted, $score, $maxScore, $percentage, $attemptId]);

    jsonResponse([
        'attempt_id' => $attemptId,
        'summary' => [
            'total_questions' => count($questions),
            'correct' => $correct,
            'wrong' => $wrong,
            'unattempted' => $unattempted,
            'score' => $score,
            'max_score' => $maxScore,
            'percentage' => $percentage
        ],
        'review' => $review
    ]);
}

// Get Exam Leaderboard: GET /api/exams/{id}/leaderboard
if ($method === 'GET' && preg_match('#^/api/exams/(\d+)/leaderboard$#', $path, $m)) {
    $examId = (int)$m[1];
    $stmt = $pdo->prepare("SELECT id, student_name, score, max_score, percentage, correct_count, wrong_count, submitted_at FROM exam_attempts WHERE exam_id = ? AND status = 'submitted' ORDER BY score DESC, submitted_at ASC LIMIT 50");
    $stmt->execute([$examId]);
    jsonResponse(['data' => $stmt->fetchAll()]);
}

// ============================================================================
// 13. PREVIOUS YEAR QUESTION PAPERS (PYQ) APIS (Separate from 9-12 Question Bank)
// ============================================================================

if ($method === 'GET' && $path === '/api/pyq/exams') {
    $rows = $pdo->query('SELECT id, slug, name FROM pyq_exams ORDER BY name')->fetchAll();
    jsonResponse(['data' => $rows]);
}

if ($method === 'GET' && $path === '/api/pyq/years') {
    $examId = (int)($_GET['exam_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, year FROM pyq_years WHERE exam_id = ? ORDER BY year DESC');
    $stmt->execute([$examId]);
    jsonResponse(['data' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $path === '/api/pyq/papers') {
    $yearId = (int)($_GET['year_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, slug, name, total_questions FROM pyq_papers WHERE year_id = ? ORDER BY id');
    $stmt->execute([$yearId]);
    jsonResponse(['data' => $stmt->fetchAll()]);
}

if ($method === 'GET' && $path === '/api/pyq/questions') {
    $paperId = (int)($_GET['paper_id'] ?? 0);
    $lang = in_array($_GET['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $_GET['lang'] : 'en';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(10, min(100, (int)($_GET['limit'] ?? 50)));
    $offset = ($page - 1) * $limit;

    $total = (int)$pdo->query("SELECT COUNT(*) FROM pyq_questions WHERE paper_id = {$paperId}")->fetchColumn();
    $stmt = $pdo->prepare("
        SELECT id, source_qid, level, correct_answer,
               {$lang}_question AS question,
               {$lang}_opt_a AS opt_a, {$lang}_opt_b AS opt_b,
               {$lang}_opt_c AS opt_c, {$lang}_opt_d AS opt_d,
               {$lang}_solution AS solution,
               {$lang}_q_img AS q_img, {$lang}_s_img AS s_img
        FROM pyq_questions
        WHERE paper_id = ?
        ORDER BY id ASC
        LIMIT {$limit} OFFSET {$offset}
    ");
    $stmt->execute([$paperId]);
    jsonResponse(['total' => $total, 'page' => $page, 'limit' => $limit, 'data' => $stmt->fetchAll()]);
}

// POST /api/pyq/generate-paper (Generate Paper from Old Question Papers)
if ($method === 'POST' && $path === '/api/pyq/generate-paper') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $paperId = (int)($in['paper_id'] ?? 0);
    $lang = in_array($in['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $in['lang'] : 'en';
    $sets = $in['sets'] ?? ['A'];
    if (!is_array($sets) || empty($sets)) {
        $sets = ['A'];
    }
    $count = max(1, min(200, (int)($in['count'] ?? 30)));

    if ($paperId <= 0) {
        jsonResponse(['error' => 'Please select a valid Old Question Paper.'], 400);
    }

    $selectCols = "id, source_qid, level, correct_answer,
                   {$lang}_question AS question,
                   {$lang}_opt_a AS opt_a, {$lang}_opt_b AS opt_b,
                   {$lang}_opt_c AS opt_c, {$lang}_opt_d AS opt_d,
                   {$lang}_solution AS solution,
                   {$lang}_q_img AS q_img, {$lang}_s_img AS s_img";

    $generatedSets = [];
    $usedIds = [];

    foreach ($sets as $setName) {
        $params = [$paperId];
        $where = "paper_id = ?";
        if (!empty($usedIds)) {
            $exPh = implode(',', array_fill(0, count($usedIds), '?'));
            $where .= " AND id NOT IN ({$exPh})";
            $params = array_merge($params, $usedIds);
        }
        $stmt = $pdo->prepare("SELECT {$selectCols} FROM pyq_questions WHERE {$where} ORDER BY RANDOM() LIMIT {$count}");
        $stmt->execute($params);
        $qs = $stmt->fetchAll();

        if (count($qs) < $count && !empty($usedIds)) {
            $needed = $count - count($qs);
            $fStmt = $pdo->prepare("SELECT {$selectCols} FROM pyq_questions WHERE paper_id = ? ORDER BY RANDOM() LIMIT {$needed}");
            $fStmt->execute([$paperId]);
            $qs = array_merge($qs, $fStmt->fetchAll());
        }

        foreach ($qs as $q) {
            $usedIds[] = (int)$q['id'];
        }
        $generatedSets[$setName] = [[
            'name' => 'Previous Year Questions',
            'marks_per_q' => 1,
            'questions' => $qs
        ]];
    }

    $firstSet = reset($generatedSets);
    $totalMarks = is_array($firstSet) && isset($firstSet[0]) ? count($firstSet[0]['questions']) : 0;
    logActivity($pdo, 'Admin', 'Generated PYQ Paper', ($in['title'] ?? 'PYQ Paper') . " (" . count($sets) . " Sets, {$totalMarks} Marks)");

    jsonResponse(['sets' => $generatedSets, 'total_marks' => $totalMarks]);
}

// POST /api/contact (Store website contact form inquiry)
if ($method === 'POST' && $path === '/api/contact') {
    $in = json_decode(file_get_contents('php://input'), true) ?? [];
    $name = trim((string)($in['name'] ?? ''));
    $email = trim((string)($in['email'] ?? ''));
    $subject = trim((string)($in['subject'] ?? ''));
    $message = trim((string)($in['message'] ?? ''));

    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        jsonResponse(['error' => 'All fields are required.'], 400);
    }

    $stmt = $pdo->prepare('INSERT INTO contact_inquiries (name, email, subject, message) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $email, $subject, $message]);
    logActivity($pdo, $name, 'Contact Inquiry', $subject);
    jsonResponse(['message' => 'Inquiry submitted successfully', 'id' => (int)$pdo->lastInsertId()], 201);
}

jsonResponse(['error' => 'Endpoint not found'], 404);
