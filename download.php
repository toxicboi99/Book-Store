<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireUserLogin();

$bookId = (int)($_GET['id'] ?? 0);

if ($bookId <= 0) {
    $_SESSION['flash_error'] = 'Invalid download request.';
    header('Location: books.php');
    exit;
}

// Fetch book
$stmt = $pdo->prepare('SELECT id, title, pdf_file FROM books WHERE id = :id LIMIT 1');
$stmt->bindValue(':id', $bookId, PDO::PARAM_INT);
$stmt->execute();
$book = $stmt->fetch();

if (!$book || empty($book['pdf_file'])) {
    $_SESSION['flash_error'] = 'File not found for this book.';
    header('Location: books.php');
    exit;
}

// Sanitize filename (prevent directory traversal)
$fileName = basename($book['pdf_file']);
$filePath = __DIR__ . '/uploads/books/' . $fileName;

if (!is_file($filePath) || !is_readable($filePath)) {
    $_SESSION['flash_error'] = 'File is missing or not accessible.';
    header('Location: books.php');
    exit;
}

// Log download
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId > 0) {
    $stmtLog = $pdo->prepare('INSERT INTO downloads (user_id, book_id) VALUES (:user_id, :book_id)');
    $stmtLog->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $stmtLog->bindValue(':book_id', $bookId, PDO::PARAM_INT);
    $stmtLog->execute();
}

// Send file securely
header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . rawurlencode($fileName) . '"');
header('Content-Transfer-Encoding: binary');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Expires: 0');

// Clear output buffer if any
if (ob_get_level()) {
    ob_end_clean();
}

readfile($filePath);
exit;

