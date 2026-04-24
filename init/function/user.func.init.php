<?php

declare(strict_types=1);

/**
 * Checks if a username already exists in the database.
 */
function user_exists(string $username): bool
{
    $db = db();

    $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
    if (!$stmt) {
        throw new RuntimeException("Prepare failed: " . $db->error);
    }

    $stmt->bind_param('s', $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $exists = $result->num_rows > 0;

    $stmt->close();

    return $exists;
}

/**
 * Updates the user's username after checking for duplicates.
 */
function update_username(int $user_id, string $new_name): bool
{
    $conn = db();

    // Check if name already exists
    $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
    $stmt->bind_param('si', $new_name, $user_id);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if ($exists) {
        throw new Exception(t('ឈ្មោះអ្នកប្រើប្រាស់នេះមានរួចហើយ។'));
    }

    // Update the name
    $stmt = $conn->prepare('UPDATE users SET username = ? WHERE id = ?');
    $stmt->bind_param('si', $new_name, $user_id);
    $success = $stmt->execute();
    $stmt->close();

    return $success;
}

/**
 * Validates and updates user password with legacy support.
 */
function change_password(int $user_id, string $old_pass, string $new_pass, string $confirm_pass): bool
{
    if ($new_pass === '' || $old_pass === '') {
        throw new Exception(t('សូមបញ្ចូលពាក្យសម្ងាត់។'));
    }

    if ($new_pass !== $confirm_pass) {
        throw new Exception(t('ពាក្យសម្ងាត់ថ្មីនិងបញ្ជាក់ពាក្យសម្ងាត់មិនត្រូវគ្នាទេ។'));
    }

    $conn = db();
    $stmt = $conn->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $hash = $stmt->get_result()->fetch_assoc()['password_hash'] ?? '';
    $stmt->close();

    // Verify against Modern Hash, Plaintext (legacy), or MD5 (legacy)
    $is_valid = password_verify($old_pass, $hash) || $old_pass === $hash || md5($old_pass) === $hash;

    if (!$is_valid) {
        throw new Exception(t('ពាក្យសម្ងាត់ចាស់មិនត្រឹមត្រូវទេ។'));
    }

    $updated = update_user_password($user_id, $new_pass);
    if (!$updated) {
        throw new Exception(t('ការផ្លាស់ប្តូរពាក្យសម្ងាត់បានបរាជ័យ។'));
    }

    return true;
}

/**
 * Fetches fresh user data from database.
 */
function get_user_by_id(int $user_id): ?array
{
    $conn = db();
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $data;
}


/**
 * Creates a new user with extended attributes. Handles both registration and admin creation.
 * @return int The ID of the newly created user.
 */
function create_user(string $username, string $password, string $role = 'User', ?string $Class = null, ?string $AcademicLevel = null): int {
    $db = db();
    if (user_exists($username)) {
        throw new RuntimeException(t('ឈ្មោះអ្នកប្រើប្រាស់នេះមានរួចហើយ។'));
    }
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password_hash, role, Class, AcademicLevel) VALUES (?, ?, ?, ?, ?)");

    if (!$stmt) {
        throw new RuntimeException("Prepare failed: " . $db->error);
    }
    $stmt->bind_param('sssss', $username, $hashed_password, $role, $Class, $AcademicLevel);

    if (!$stmt->execute()) {
        throw new RuntimeException("Execute failed: " . $stmt->error);
    }
    if ($stmt->affected_rows !== 1) {
        throw new RuntimeException("Insert failed: no row inserted");
    }
    $new_user_id = $db->insert_id;
    $stmt->close();

    return (int)$new_user_id;
}

/**
 * Updates an existing user, optionally updating the password.
 */
function update_user(int $id, string $username, string $role, string $Class, string $AcademicLevel, string $password = ''): bool {
    $conn = db();

    $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
    $stmt->bind_param('si', $username, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        throw new RuntimeException(t('ឈ្មោះអ្នកប្រើប្រាស់នេះមានរួចហើយ។'));
    }
    $stmt->close();
    
    if ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET username=?, password_hash=?, role=?, Class=?, AcademicLevel=? WHERE id=?');
        $stmt->bind_param('sssssi', $username, $hash, $role, $Class, $AcademicLevel, $id);
    } else {
        $stmt = $conn->prepare('UPDATE users SET username=?, role=?, Class=?, AcademicLevel=? WHERE id=?');
        $stmt->bind_param('ssssi', $username, $role, $Class, $AcademicLevel, $id);
    }
    
    $success = $stmt->execute();
    $stmt->close();
    
    return $success;
}

/**
 * Deletes a user after ensuring they aren't deleting themselves.
 */
function delete_user(int $id): bool {
    $me = current_user();
    if ($me && (int)$me['id'] === $id) {
        throw new RuntimeException('Cannot delete self');
    }

    $conn = db();

    // Fetch photo to delete it
    $stmt = $conn->prepare('SELECT photo FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $photo = $stmt->get_result()->fetch_assoc()['photo'] ?? null;
    $stmt->close();

    $stmt = $conn->prepare('DELETE FROM users WHERE id=?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    
    // If DB deletion was successful, delete the photo file
    if ($success && $photo) {
        $photo_path = __DIR__ . '/../../uploads/' . $photo;
        if (file_exists($photo_path)) {
            @unlink($photo_path);
        }
    }
    return $success;
}

/**
 * Retrieves all users for the management list.
 */
function get_all_users(): array {
    $users = [];
    $res = db()->query('SELECT id, username, role, photo, Class, AcademicLevel, created_at FROM users ORDER BY id DESC');
    while ($r = $res->fetch_assoc()) {
        $users[] = $r;
    }
    return $users;
}