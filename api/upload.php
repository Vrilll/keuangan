<?php
/**
 * File Upload Handler
 * Handle file uploads for bukti transfer/nota
 */

require_once '../config.php';
require_once '../auth.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    json_response(['success' => false, 'message' => 'Unauthorized'], 401);
}

// Check permission
if (!$auth->hasPermission('create_transactions')) {
    json_response(['success' => false, 'message' => 'Tidak memiliki akses untuk upload file'], 403);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['success' => false, 'message' => 'Method not allowed'], 405);
    }

    handleUpload();
} catch (Exception $e) {
    json_response(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

function handleUpload() {
    // Check if file was uploaded
    if (!isset($_FILES['file'])) {
        json_response(['success' => false, 'message' => 'Tidak ada file yang diupload'], 400);
    }

    $file = $_FILES['file'];

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessage = getUploadErrorMessage($file['error']);
        json_response(['success' => false, 'message' => $errorMessage], 400);
    }

    // Validate file size (max 2MB)
    $maxSize = 2 * 1024 * 1024; // 2MB in bytes
    if ($file['size'] > $maxSize) {
        json_response(['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 2MB'], 400);
    }

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf'];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedTypes)) {
        json_response(['success' => false, 'message' => 'Tipe file tidak diizinkan. Hanya JPG, PNG, dan PDF'], 400);
    }

    // Get file extension
    $pathInfo = pathinfo($file['name']);
    $extension = strtolower($pathInfo['extension']);

    if (!in_array($extension, $allowedExtensions)) {
        json_response(['success' => false, 'message' => 'Ekstensi file tidak diizinkan'], 400);
    }

    // Create upload directory if not exists
    $uploadDir = '../uploads/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            json_response(['success' => false, 'message' => 'Gagal membuat direktori upload'], 500);
        }
    }

    // Generate unique filename
    $uniqueId = uniqid('bukti_', true);
    $timestamp = date('Ymd_His');
    $newFilename = $uniqueId . '_' . $timestamp . '.' . $extension;
    $destination = $uploadDir . $newFilename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        json_response(['success' => false, 'message' => 'Gagal memindahkan file'], 500);
    }

    // Return file path (relative path for database storage)
    $relativePath = 'uploads/' . $newFilename;

    json_response([
        'success' => true,
        'message' => 'File berhasil diupload',
        'file_path' => $relativePath,
        'file_name' => $newFilename,
        'original_name' => $file['name'],
        'file_size' => $file['size'],
        'file_type' => $mimeType
    ], 201);
}

function getUploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'File terlalu besar';
        case UPLOAD_ERR_PARTIAL:
            return 'File hanya terupload sebagian';
        case UPLOAD_ERR_NO_FILE:
            return 'Tidak ada file yang diupload';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Direktori temporary tidak ditemukan';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Gagal menulis file ke disk';
        case UPLOAD_ERR_EXTENSION:
            return 'Upload dihentikan oleh ekstensi PHP';
        default:
            return 'Error upload tidak diketahui';
    }
}
