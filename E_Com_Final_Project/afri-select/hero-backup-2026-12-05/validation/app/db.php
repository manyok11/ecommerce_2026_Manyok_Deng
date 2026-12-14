<?php
function pdo() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $d = cfg('db');
    $dsn = 'mysql:host=' . $d['host'] . ';dbname=' . $d['name'] . ';charset=' . ($d['charset'] ?? 'utf8mb4');
    try {
        $pdo = new PDO($dsn, $d['user'], $d['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit(cfg('env') === 'development' ? 'Database connection failed: ' . e($e->getMessage()) : 'Service temporarily unavailable.');
    }
    return $pdo;
}
function db_all($sql, $params = []) { $s = pdo()->prepare($sql); $s->execute($params); return $s->fetchAll(); }
function db_one($sql, $params = []) { $s = pdo()->prepare($sql); $s->execute($params); $r = $s->fetch(); return $r ?: null; }
function db_val($sql, $params = []) { $s = pdo()->prepare($sql); $s->execute($params); $r = $s->fetchColumn(); return $r === false ? null : $r; }
function db_exec($sql, $params = []) { $s = pdo()->prepare($sql); $s->execute($params); return $s->rowCount(); }
