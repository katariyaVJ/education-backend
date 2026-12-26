<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    jsonResponse(['status' => 'ok']);
}

$pdo = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Normalize path so it works both with `php -S` and Apache/XAMPP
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

// 5. GET /api/questions?topic_id=1&lang=en&page=1&search=
if ($method === 'GET' && $path === '/api/questions') {
    $topicId = (int)($_GET['topic_id'] ?? 0);
    $lang = in_array($_GET['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $_GET['lang'] : 'en';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 30;
    $offset = ($page - 1) * $limit;
    $search = trim($_GET['search'] ?? '');

    $where = 'topic_id = ?';
    $params = [$topicId];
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

// 6. POST /api/generate-paper
if ($method === 'POST' && $path === '/api/generate-paper') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $topicIds = array_filter(array_map('intval', $input['topic_ids'] ?? []));
    $count = max(1, min(200, (int)($input['count'] ?? 20)));
    $lang = in_array($input['lang'] ?? 'en', ['en', 'gu', 'hi'], true) ? $input['lang'] : 'en';

    if (empty($topicIds)) {
        jsonResponse(['error' => 'Please select at least one topic.'], 400);
    }

    $placeholders = implode(',', array_fill(0, count($topicIds), '?'));
    $sql = "SELECT id, source_qid, level, correct_answer,
                   {$lang}_question AS question,
                   {$lang}_opt_a AS opt_a, {$lang}_opt_b AS opt_b,
                   {$lang}_opt_c AS opt_c, {$lang}_opt_d AS opt_d,
                   {$lang}_solution AS solution,
                   {$lang}_q_img AS q_img, {$lang}_s_img AS s_img
            FROM questions
            WHERE topic_id IN ({$placeholders})
            ORDER BY RANDOM()
            LIMIT {$count}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($topicIds);

    jsonResponse(['data' => $stmt->fetchAll()]);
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
    }
    jsonResponse(['message' => 'Question deleted']);
}

jsonResponse(['error' => 'Endpoint not found'], 404);
