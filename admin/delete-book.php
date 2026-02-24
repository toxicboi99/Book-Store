<?php
require_once __DIR__ . '/_bootstrap.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT image, pdf_file FROM books WHERE id = :id LIMIT 1');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $book = $stmt->fetch();

    if ($book) {
        if (!empty($book['image'])) {
            @unlink(__DIR__ . '/../uploads/images/' . $book['image']);
        }
        if (!empty($book['pdf_file'])) {
            @unlink(__DIR__ . '/../uploads/books/' . $book['pdf_file']);
        }

        $del = $pdo->prepare('DELETE FROM books WHERE id = :id');
        $del->bindValue(':id', $id, PDO::PARAM_INT);
        $del->execute();
    }
}

header('Location: manage-books.php');
exit;

