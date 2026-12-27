<?php
if (session_status() === PHP_SESSION_NONE) session_start();

// ---------- ADMIN AUTH ----------
function require_login() {
    if (empty($_SESSION['admin_id'])) {
        header("Location: login.php");
        exit;
    }
}

function is_logged_in() { return !empty($_SESSION['admin_id']); }

// ---------- FLASH MESSAGES ----------
function set_flash($msg, $type = 'success') {
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ---------- IMAGE UPLOAD ----------
function upload_image($file, $folder = 'uploads') {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['jpg','jpeg','png','gif','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        set_flash("Only JPG, PNG, GIF or WEBP images are allowed.", "danger");
        return false;
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        set_flash("Image is too large (max 3MB).", "danger");
        return false;
    }
    $newName = uniqid('img_', true) . '.' . $ext;
    $target = __DIR__ . '/../' . $folder . '/' . $newName;
    if (move_uploaded_file($file['tmp_name'], $target)) return $newName;
    set_flash("Image upload failed.", "danger");
    return false;
}

function delete_image($filename, $folder = 'uploads') {
    if ($filename) {
        $path = __DIR__ . '/../' . $folder . '/' . basename($filename);
        if (file_exists($path)) unlink($path);
    }
}

function e($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }
?>
