<?php
try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=trombinoscope_db;charset=utf8mb4',
        'root',
        'root',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Erreur de connexion : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash_set($key, $message)
{
    $_SESSION[$key] = $message;
}

function flash_get($key)
{
    $message = $_SESSION[$key] ?? '';
    if ($message !== '') {
        unset($_SESSION[$key]);
    }

    return $message;
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_validate($token)
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    return $token !== '' && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function avatar_src($avatarFilename, $seed)
{
    $filename = trim((string) $avatarFilename);
    if (str_starts_with($filename, 'seed:')) {
        $storedSeed = substr($filename, 5);
        if ($storedSeed !== '') {
            return 'https://api.dicebear.com/7.x/personas/svg?seed=' . rawurlencode($storedSeed) . '&backgroundColor=e2ddd6';
        }
    }

    if ($filename !== '') {
        $candidatePath = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;
        if (file_exists($candidatePath)) {
            return 'uploads/' . rawurlencode($filename);
        }
    }

    return 'https://api.dicebear.com/7.x/personas/svg?seed=' . rawurlencode((string) $seed) . '&backgroundColor=e2ddd6';
}
