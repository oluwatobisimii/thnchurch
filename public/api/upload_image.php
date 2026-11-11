<?php
// Admin-only image upload (event posters). Saves to /uploads/posters/ and
// returns the public URL. Only real JPEG/PNG/WebP images up to 5 MB are accepted.
require_once __DIR__ . '/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed. Use POST."]);
    exit();
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(["error" => "No image received, or the upload failed. Try a smaller file."]);
    exit();
}

$file = $_FILES['image'];
if ($file['size'] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(["error" => "Image is larger than 5 MB."]);
    exit();
}

// Check the real file type from its contents, not the name the browser sent.
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
    http_response_code(400);
    echo json_encode(["error" => "Only JPG, PNG or WebP images are allowed."]);
    exit();
}

$dir = dirname(__DIR__) . '/uploads/posters';
if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
    http_response_code(500);
    echo json_encode(["error" => "Could not create the uploads folder."]);
    exit();
}

$name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
    http_response_code(500);
    echo json_encode(["error" => "Could not save the image."]);
    exit();
}

echo json_encode(["success" => true, "url" => "/uploads/posters/" . $name]);
?>
