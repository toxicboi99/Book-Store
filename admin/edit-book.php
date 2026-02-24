<?php
require_once __DIR__ . '/_bootstrap.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: manage-books.php');
    exit;
}

// Fetch categories
$stmtCats = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC');
$categories = $stmtCats->fetchAll();

// Fetch book
$stmtBook = $pdo->prepare('SELECT * FROM books WHERE id = :id LIMIT 1');
$stmtBook->bindValue(':id', $id, PDO::PARAM_INT);
$stmtBook->execute();
$book = $stmtBook->fetch();

if (!$book) {
    header('Location: manage-books.php');
    exit;
}

$title = $book['title'];
$author = $book['author'];
$categoryId = (int)$book['category_id'];
$description = (string)$book['description'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }
    if ($author === '') {
        $errors['author'] = 'Author is required.';
    }
    if ($categoryId <= 0) {
        $errors['category_id'] = 'Category is required.';
    }

    $imageName = $book['image'];
    if (!empty($_FILES['image']['name'])) {
        if ($_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowedImg = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $mime = mime_content_type($_FILES['image']['tmp_name']);
            if (!isset($allowedImg[$mime])) {
                $errors['image'] = 'Invalid image type. Use JPG, PNG, or WEBP.';
            } else {
                $ext = $allowedImg[$mime];
                $newImage = 'img_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = __DIR__ . '/../uploads/images/' . $newImage;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $errors['image'] = 'Failed to upload image.';
                } else {
                    if (!empty($imageName)) {
                        @unlink(__DIR__ . '/../uploads/images/' . $imageName);
                    }
                    $imageName = $newImage;
                }
            }
        } else {
            $errors['image'] = 'Image upload error.';
        }
    }

    $pdfName = $book['pdf_file'];
    if (!empty($_FILES['pdf_file']['name'])) {
        if ($_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
            $mime = mime_content_type($_FILES['pdf_file']['tmp_name']);
            if ($mime !== 'application/pdf') {
                $errors['pdf_file'] = 'Only PDF files are allowed.';
            } else {
                $newPdf = 'book_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
                $dest = __DIR__ . '/../uploads/books/' . $newPdf;
                if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $dest)) {
                    $errors['pdf_file'] = 'Failed to upload PDF.';
                } else {
                    if (!empty($pdfName)) {
                        @unlink(__DIR__ . '/../uploads/books/' . $pdfName);
                    }
                    $pdfName = $newPdf;
                }
            }
        } else {
            $errors['pdf_file'] = 'PDF upload error.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE books 
             SET title = :title, author = :author, category_id = :category_id, description = :description, 
                 image = :image, pdf_file = :pdf_file
             WHERE id = :id'
        );
        $stmt->bindValue(':title', $title);
        $stmt->bindValue(':author', $author);
        $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':description', $description);
        $stmt->bindValue(':image', $imageName);
        $stmt->bindValue(':pdf_file', $pdfName);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        header('Location: manage-books.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Book - SmartBook Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">SmartBook Admin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav"
                aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="manage-books.php">Books</a></li>
                <li class="nav-item"><a class="nav-link" href="manage-categories.php">Categories</a></li>
                <li class="nav-item"><a class="nav-link" href="manage-users.php">Users</a></li>
            </ul>
            <div class="d-flex">
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    <h1 class="h4 mb-3">Edit Book</h1>

    <form method="post" enctype="multipart/form-data" novalidate>
        <div class="row">
            <div class="col-md-8">
                <div class="mb-3">
                    <label class="form-label" for="title">Title</label>
                    <input type="text" id="title" name="title"
                           class="form-control<?php echo isset($errors['title']) ? ' is-invalid' : ''; ?>"
                           value="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if (isset($errors['title'])): ?>
                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="author">Author</label>
                    <input type="text" id="author" name="author"
                           class="form-control<?php echo isset($errors['author']) ? ' is-invalid' : ''; ?>"
                           value="<?php echo htmlspecialchars($author, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if (isset($errors['author'])): ?>
                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors['author'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="category_id">Category</label>
                    <select id="category_id" name="category_id"
                            class="form-select<?php echo isset($errors['category_id']) ? ' is-invalid' : ''; ?>">
                        <option value="0">Select category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>"<?php echo $categoryId === (int)$cat['id'] ? ' selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['category_id'])): ?>
                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors['category_id'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="description">Description</label>
                    <textarea id="description" name="description" rows="5" class="form-control"><?php
                        echo htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
                        ?></textarea>
                </div>
            </div>
            <div class="col-md-4">
                <div class="mb-3">
                    <label class="form-label" for="image">Book Image</label>
                    <input type="file" id="image" name="image"
                           class="form-control<?php echo isset($errors['image']) ? ' is-invalid' : ''; ?>">
                    <div class="form-text">
                        Current:
                        <?php if (!empty($book['image'])): ?>
                            <?php echo htmlspecialchars($book['image'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            none
                        <?php endif; ?>
                    </div>
                    <?php if (isset($errors['image'])): ?>
                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors['image'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="pdf_file">PDF File</label>
                    <input type="file" id="pdf_file" name="pdf_file"
                           class="form-control<?php echo isset($errors['pdf_file']) ? ' is-invalid' : ''; ?>">
                    <div class="form-text">
                        Current:
                        <?php if (!empty($book['pdf_file'])): ?>
                            <?php echo htmlspecialchars($book['pdf_file'], ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            none
                        <?php endif; ?>
                    </div>
                    <?php if (isset($errors['pdf_file'])): ?>
                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors['pdf_file'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="manage-books.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>

