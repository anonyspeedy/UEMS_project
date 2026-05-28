<?php
// ============================================================
//  Shared CORS + JSON Headers
// ============================================================
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── Helpers ─────────────────────────────────────────────────
function respond(bool $success, $data = null, string $message = '', int $code = 200): void {
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}

function respondError(string $message, int $code = 400): void {
    respond(false, null, $message, $code);
}

function getBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

// ── Simple JWT-like session token (base64 payload) ──────────
function generateToken(array $payload): string {
    $payload['exp'] = time() + 86400; // 24 hours
    return base64_encode(json_encode($payload));
}

function verifyToken(string $token): ?array {
    $payload = json_decode(base64_decode($token), true);
    if (!$payload || !isset($payload['exp'])) return null;
    if ($payload['exp'] < time()) return null;
    return $payload;
}

function requireAuth(): array {
    // Robustly obtain Authorization header (works with PHP built-in server and proxies)
    $header = '';
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        $h = getallheaders();
        foreach ($h as $k => $v) {
            if (strtolower($k) === 'authorization') { $header = $v; break; }
        }
    }
    $token  = str_replace('Bearer ', '', $header);
    $payload = verifyToken($token);
    if (!$payload) respondError('Unauthorized. Please log in.', 401);
    
    // Check DB for status and password version
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT password, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$payload['id']]);
    $user = $stmt->fetch();
    
    if (!$user) respondError('User not found.', 401);
    if ($user['status'] !== 'active') {
        respondError('Your account has been deactivated. Access denied.', 401);
    }
    
    // Check if password hash version matches (if present in token)
    if (isset($payload['h'])) {
        $currentH = substr($user['password'], 0, 10);
        if ($currentH !== $payload['h']) {
            respondError('Session expired due to password change. Please log in again.', 401);
        }
    }
    
    return $payload;
}
