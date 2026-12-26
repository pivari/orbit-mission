<?php
/**
 * Orbit Mission Leaderboard API — v3.0
 * Copyright (c) 2026 Fabrizio and Irene Pivari
 * Licensed under the MIT License (see LICENSE file).
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

$dataDir = __DIR__ . '/data';
$dbPath  = $dataDir . '/orbit-mission.sqlite';

if (!is_dir($dataDir)) {
    mkdir($dataDir, 0750, true);
}

$htaccessPath = $dataDir . '/.htaccess';
if (!file_exists($htaccessPath)) {
    @file_put_contents(
        $htaccessPath,
        "Deny from all\n<FilesMatch \"\\.(sqlite|db|sqlite3|journal)$\">\nOrder allow,deny\nDeny from all\n</FilesMatch>\n"
    );
}

function respondJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function isBetterRun(
    int $newScore,
    int $newLevel,
    int $newLaunches,
    int $oldScore,
    int $oldLevel,
    int $oldLaunches
): bool {
    if ($newScore !== $oldScore) {
        return $newScore > $oldScore;
    }
    if ($newLevel !== $oldLevel) {
        return $newLevel > $oldLevel;
    }
    if ($newLaunches > 0 && $oldLaunches > 0 && $newLaunches !== $oldLaunches) {
        return $newLaunches < $oldLaunches;
    }
    return false;
}

try {
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA busy_timeout = 4000;');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS leaderboard (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nickname VARCHAR(40) NOT NULL,
            nickname_norm VARCHAR(40) NOT NULL UNIQUE,
            password_hash VARCHAR(255) DEFAULT NULL,
            best_score INTEGER NOT NULL DEFAULT 0,
            max_level INTEGER NOT NULL DEFAULT 1,
            launches INTEGER NOT NULL DEFAULT 0,
            games_played INTEGER NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX IF NOT EXISTS idx_leaderboard_ranking
            ON leaderboard (best_score DESC, max_level DESC, launches ASC, updated_at ASC);
    ');

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 15;
        $limit = max(1, min(50, $limit));

        $stmt = $pdo->prepare('
            SELECT nickname, best_score, max_level, launches, games_played, updated_at
            FROM leaderboard
            ORDER BY best_score DESC, max_level DESC, launches ASC, updated_at ASC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        respondJson(200, [
            'ok'          => true,
            'leaderboard' => $rows,
        ]);
    }

    if ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $data = json_decode($rawBody ?: '', true);
        if (!is_array($data)) {
            $data = $_POST;
        }

        $nicknameRaw = (string)($data['nickname'] ?? '');
        $nickname = trim(preg_replace('/\s+/u', ' ', $nicknameRaw) ?? '');

        $passwordRaw = $data['password'] ?? null;
        $password = ($passwordRaw === null || $passwordRaw === '') ? null : (string)$passwordRaw;

        $score    = max(0, (int)($data['score'] ?? 0));
        $maxLevel = max(1, (int)($data['max_level'] ?? 1));
        $launches = max(0, (int)($data['launches'] ?? 0));

        if ($nickname === '') {
            respondJson(400, [
                'ok'    => false,
                'error' => 'Please enter a nickname to record your score.',
            ]);
        }

        if (mb_strlen($nickname, 'UTF-8') > 32) {
            $nickname = mb_substr($nickname, 0, 32, 'UTF-8');
        }

        $nicknameNorm = mb_strtolower($nickname, 'UTF-8');

        $pdo->beginTransaction();

        $selectStmt = $pdo->prepare('SELECT * FROM leaderboard WHERE nickname_norm = :norm LIMIT 1');
        $selectStmt->execute([':norm' => $nicknameNorm]);
        $existing = $selectStmt->fetch();

        $statusMessage = '';
        $recordUpdated = false;
        $passwordProtected = false;

        if (!$existing) {
            $hash = ($password !== null) ? password_hash($password, PASSWORD_DEFAULT) : null;
            $passwordProtected = ($hash !== null);

            $insertStmt = $pdo->prepare('
                INSERT INTO leaderboard (
                    nickname, nickname_norm, password_hash,
                    best_score, max_level, launches, games_played,
                    created_at, updated_at
                ) VALUES (
                    :nickname, :norm, :hash,
                    :score, :max_level, :launches, 1,
                    CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                )
            ');
            $insertStmt->execute([
                ':nickname'  => $nickname,
                ':norm'      => $nicknameNorm,
                ':hash'      => $hash,
                ':score'     => $score,
                ':max_level' => $maxLevel,
                ':launches'  => $launches,
            ]);

            $recordUpdated = true;
            $statusMessage = $passwordProtected
                ? 'Nickname registered with password protection and score saved!'
                : 'Nickname registered and score saved!';
        } else {
            $storedHash = $existing['password_hash'];

            if ($storedHash !== null && $storedHash !== '') {
                if ($password === null || !password_verify($password, (string)$storedHash)) {
                    $pdo->rollBack();
                    respondJson(401, [
                        'ok'    => false,
                        'error' => 'This nickname is protected by a password. Enter the matching password or choose another nickname.',
                    ]);
                }
                $passwordProtected = true;
            } else {
                if ($password !== null) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $updHash = $pdo->prepare('UPDATE leaderboard SET password_hash = :hash WHERE id = :id');
                    $updHash->execute([':hash' => $newHash, ':id' => $existing['id']]);
                    $passwordProtected = true;
                }
            }

            $improved = isBetterRun(
                $score,
                $maxLevel,
                $launches,
                (int)$existing['best_score'],
                (int)$existing['max_level'],
                (int)$existing['launches']
            );

            if ($improved) {
                $updStmt = $pdo->prepare('
                    UPDATE leaderboard
                    SET nickname = :nickname,
                        best_score = :score,
                        max_level = :max_level,
                        launches = :launches,
                        games_played = games_played + 1,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id
                ');
                $updStmt->execute([
                    ':nickname'  => $nickname,
                    ':score'     => $score,
                    ':max_level' => $maxLevel,
                    ':launches'  => $launches,
                    ':id'        => $existing['id'],
                ]);
                $recordUpdated = true;
                $statusMessage = 'New personal best! Leaderboard updated.';
            } else {
                $playStmt = $pdo->prepare('
                    UPDATE leaderboard
                    SET games_played = games_played + 1,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = :id
                ');
                $playStmt->execute([':id' => $existing['id']]);
                $statusMessage = 'Run recorded. Your previous best score remains on the leaderboard.';
            }
        }

        $pdo->commit();

        $topStmt = $pdo->query('
            SELECT nickname, best_score, max_level, launches, games_played, updated_at
            FROM leaderboard
            ORDER BY best_score DESC, max_level DESC, launches ASC, updated_at ASC
            LIMIT 15
        ');
        $leaderboard = $topStmt ? $topStmt->fetchAll() : [];

        respondJson(200, [
            'ok'                 => true,
            'message'            => $statusMessage,
            'record_updated'     => $recordUpdated,
            'password_protected' => $passwordProtected,
            'leaderboard'        => $leaderboard,
        ]);
    }

    respondJson(405, [
        'ok'    => false,
        'error' => 'Method not allowed.',
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    respondJson(500, [
        'ok'    => false,
        'error' => 'Database error while processing leaderboard request.',
    ]);
}
