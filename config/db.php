<?php
declare(strict_types=1);

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $candidates = [
            __DIR__ . '/../../education.db', // Local layout (education.db beside php_backend/)
            __DIR__ . '/../education.db',    // Hostinger layout (education.db inside subdomain root)
        ];
        $dbPath = null;
        foreach ($candidates as $candidate) {
            $resolved = realpath($candidate);
            if ($resolved && file_exists($resolved)) {
                $dbPath = $resolved;
                break;
            }
        }
        if (!$dbPath) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Database file education.db not found.']);
            exit;
        }
        $pdo = new PDO('sqlite:' . $dbPath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        ensureAppTables($pdo);
    }
    return $pdo;
}

function ensureAppTables(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS institutes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            code TEXT UNIQUE,
            logo_url TEXT DEFAULT '',
            address TEXT DEFAULT '',
            phone TEXT DEFAULT '',
            status TEXT DEFAULT 'verified',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'teacher',
            institute_id INTEGER,
            status TEXT NOT NULL DEFAULT 'verified',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(institute_id) REFERENCES institutes(id)
        );

        CREATE TABLE IF NOT EXISTS generated_papers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            institute_name TEXT DEFAULT '',
            board TEXT DEFAULT 'GSEB',
            medium TEXT DEFAULT 'en',
            standard_id INTEGER,
            subject_id INTEGER,
            total_marks INTEGER DEFAULT 0,
            duration TEXT DEFAULT '1 Hour',
            exam_date TEXT DEFAULT '',
            watermark_text TEXT DEFAULT '',
            sets_count INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor TEXT DEFAULT 'Admin',
            action TEXT NOT NULL,
            details TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS exams (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            standard_id INTEGER,
            subject_id INTEGER,
            topic_ids_json TEXT DEFAULT '[]',
            lang TEXT DEFAULT 'en',
            total_questions INTEGER DEFAULT 0,
            marks_per_q REAL DEFAULT 1.0,
            negative_marks REAL DEFAULT 0.0,
            duration_minutes INTEGER DEFAULT 30,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS exam_questions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            exam_id INTEGER NOT NULL,
            question_id INTEGER NOT NULL,
            sort_order INTEGER DEFAULT 0,
            FOREIGN KEY(exam_id) REFERENCES exams(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS exam_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            exam_id INTEGER NOT NULL,
            student_name TEXT NOT NULL,
            student_identifier TEXT DEFAULT '',
            started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            submitted_at DATETIME,
            total_questions INTEGER DEFAULT 0,
            correct_count INTEGER DEFAULT 0,
            wrong_count INTEGER DEFAULT 0,
            unattempted_count INTEGER DEFAULT 0,
            score REAL DEFAULT 0.0,
            max_score REAL DEFAULT 0.0,
            percentage REAL DEFAULT 0.0,
            status TEXT DEFAULT 'in_progress',
            FOREIGN KEY(exam_id) REFERENCES exams(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS exam_answers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            attempt_id INTEGER NOT NULL,
            question_id INTEGER NOT NULL,
            selected_option TEXT DEFAULT '',
            is_correct INTEGER DEFAULT 0,
            FOREIGN KEY(attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS contact_inquiries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $adminExists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE email = 'admin@gmail.com'")->fetchColumn();
    if ($adminExists === 0) {
        $pdo->prepare("INSERT OR IGNORE INTO institutes (name, code, address, phone, status) VALUES (?, ?, ?, ?, 'verified')")
            ->execute(['Default Coaching Institute', 'INST001', 'Gujarat, India', '9999999999']);
        $instId = (int)$pdo->query("SELECT id FROM institutes LIMIT 1")->fetchColumn();

        $hash = password_hash('admin', PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (name, email, password_hash, role, institute_id, status) VALUES (?, ?, ?, 'admin', ?, 'verified')")
            ->execute(['Super Admin', 'admin@gmail.com', $hash, $instId]);
    }
}

function logActivity(PDO $pdo, string $actor, string $action, string $details = ''): void {
    $stmt = $pdo->prepare('INSERT INTO activity_logs (actor, action, details) VALUES (?, ?, ?)');
    $stmt->execute([$actor, $action, $details]);
}

function jsonResponse($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
