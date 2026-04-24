<?php
declare(strict_types=1);

if (!function_exists('start_app_session')) {
    function start_app_session(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function current_user(): ?array
{
    start_app_session();
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('/index.php?page=login');
    }
}

function require_admin(): void
{
    require_login();
    $u = current_user();
    if (!$u || ($u['role'] ?? '') !== 'Admin') {
        http_response_code(403);
        echo t('មិនមានសិទ្ធិចូលប្រើទំព័រនេះទេ។');
        exit;
    }
}

/**
 * Attempts to log in a user.
 * Supports Bcrypt, MD5 fallback, and auto-rehashing.
 */
function login_attempt(string $username, string $password): bool
{
    start_app_session();
    $username = trim($username);
    
    if ($username === '' || $password === '') {
        return false;
    }

    // Rate Limiting Logic
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = ['count' => 0, 'locked_until' => 0];
    }
    if ($_SESSION['login_attempts']['locked_until'] > time()) {
        return false;
    }

    $db = db();
    $stmt = $db->prepare('SELECT id, username, password_hash, role, photo FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if (!$row) {
        record_failed_attempt();
        return false;
    }

    $hash = (string)$row['password_hash'];
    $authenticated = false;

    // 1. Standard Bcrypt check
    if (password_verify($password, $hash)) {
        $authenticated = true;
    } 
    // 2. Legacy Fallback (MD5 or Plaintext)
    elseif ($password === $hash || md5($password) === $hash || $password === trim($hash)) {
        $authenticated = true;
        // Immediate upgrade to modern hash
        update_user_password((int)$row['id'], $password);
    }

    if (!$authenticated) {
        record_failed_attempt();
        return false;
    }

    // 3. Check if hash needs re-tuning (e.g. higher cost)
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        update_user_password((int)$row['id'], $password);
    }

    // Finalize Login
    session_regenerate_id(true);
    $_SESSION['login_attempts'] = ['count' => 0, 'locked_until' => 0];
    $_SESSION['user'] = [
        'id' => (int)$row['id'],
        'username' => (string)$row['username'],
        'role' => (string)$row['role'],
        'photo' => $row['photo'] ?? null,
    ];
    $_SESSION['_regen'] = time(); // Sync timer so the dashboard doesn't immediately wipe it

    return true;
}

function record_failed_attempt(): void {
    $_SESSION['login_attempts']['count'] = ($_SESSION['login_attempts']['count'] ?? 0) + 1;
    if ($_SESSION['login_attempts']['count'] >= 5) {
        $_SESSION['login_attempts']['locked_until'] = time() + 300; // 5 minute lock
    }
}

function update_user_password(int $userId, string $password): bool {
    // Auto-expand the database column so the secure hash doesn't get cut off!
    db()->query('ALTER TABLE users MODIFY password_hash VARCHAR(255)');
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $up = db()->prepare('UPDATE users SET password_hash=? WHERE id=?');
    $up->bind_param('si', $newHash, $userId);
    $success = $up->execute();
    $up->close();
    return $success;
}

/**
 * Handles user profile photo upload.
 * Deletes the old photo if it exists.
 * Renames the new photo based on the username.
 *
 * @param integer $userId
 * @param string $username
 * @param array $file The $_FILES['photo'] array.
 * @return string The new filename on success.
 * @throws RuntimeException on failure.
 */
function update_user_photo(int $userId, string $username, array $file): string
{
    // 1. Basic validation
    if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(t('File upload error or no file selected.'));
    }

    $target_dir = __DIR__ . '/../../uploads/';
    if (!is_dir($target_dir)) {
        if (!mkdir($target_dir, 0755, true)) {
            throw new RuntimeException(t('Failed to create uploads directory.'));
        }
    }

    // 2. Check file type
    $image_info = getimagesize($file['tmp_name']);
    if ($image_info === false) {
        throw new RuntimeException(t('Invalid image file.'));
    }
    $allowed_mime_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($image_info['mime'], $allowed_mime_types)) {
        throw new RuntimeException(t('Only JPG, PNG, and GIF files are allowed.'));
    }
    $extension = image_type_to_extension($image_info[2], true); // .jpeg, .png, etc.

    // 3. Rename based on username
    $safe_username = preg_replace('/[^a-zA-Z0-9_-]/', '', $username);
    $new_filename = $safe_username . $extension;
    $target_file = $target_dir . $new_filename;

    $conn = db();

    // 4. Fetch old photo to delete it later
    $stmt = $conn->prepare('SELECT photo FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $old_photo = $stmt->get_result()->fetch_assoc()['photo'] ?? null;
    $stmt->close();

    // 5. Move the uploaded file
    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        throw new RuntimeException(t('Failed to move uploaded file.'));
    }

    // 6. Update database
    $stmt = $conn->prepare('UPDATE users SET photo = ? WHERE id = ?');
    $stmt->bind_param('si', $new_filename, $userId);
    $stmt->execute();
    $stmt->close();

    // 7. Delete old photo if it's different from the new one
    if ($old_photo && $old_photo !== $new_filename && file_exists($target_dir . $old_photo)) {
        unlink($target_dir . $old_photo);
    }

    // 8. Update session so the change is reflected immediately
    start_app_session();
    if (isset($_SESSION['user']) && (int)$_SESSION['user']['id'] === $userId) {
        $_SESSION['user']['photo'] = $new_filename;
    }

    return $new_filename;
}

function logout(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

// --- HELPER FUNCTIONS ---

function e(mixed $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void {
    // Ensure session data is saved and file lock is released before bouncing the user
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    // If path is already a full URL, redirect immediately
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        header('Location: ' . $path);
        exit;
    }

    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Normalize BASE_URL so it ALWAYS has a leading slash
    $base = BASE_URL;
    if ($base !== '' && !str_starts_with($base, '/')) {
        $base = '/' . $base;
    }
    $base = rtrim($base, '/');

    // Force leading slash for the path to prevent relative URL resolution
    if (!str_starts_with($path, '/')) {
        $path = '/' . $path;
    }

    // Prevent double prepending
    if ($base !== '' && str_starts_with($path, $base)) {
        header('Location: ' . $protocol . $host . $path);
    } else {
        header('Location: ' . $protocol . $host . $base . $path);
    }
    exit;
}

function csrf_token(): string {
    start_app_session();
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf'];
}

function csrf_verify(?string $token): bool {
    start_app_session();
    return isset($_SESSION['csrf']) && is_string($token) && hash_equals((string)$_SESSION['csrf'], $token);
}

function post_string(string $key): string {
    $value = trim((string)($_POST[$key] ?? ''));
    $value = str_replace("\0", '', $value);
    return mb_substr($value, 0, 255);
}

function post_int(string $key): int {
    return isset($_POST[$key]) ? (int)$_POST[$key] : 0;
}

function flash_set(string $type, string $message): void {
    start_app_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * @return array{type:string,message:string}|null
 */
function flash_get(): ?array {
    start_app_session();
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

?>