<?php
require_once __DIR__ . '/_bootstrap.php';

$errors = [];

// Handle add / update / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['category_name'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($name === '') {
        $errors['category_name'] = 'Category name is required.';
    }

    if (!$errors) {
        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO categories (category_name) VALUES (:name)');
            $stmt->bindValue(':name', $name);
            $stmt->execute();
        } elseif ($action === 'edit' && $id > 0) {
            $stmt = $pdo->prepare('UPDATE categories SET category_name = :name WHERE id = :id');
            $stmt->bindValue(':name', $name);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
        }
        header('Location: manage-categories.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId > 0) {
        // Only delete if no books attached (to avoid FK restriction)
        $check = $pdo->prepare('SELECT COUNT(*) FROM books WHERE category_id = :id');
        $check->bindValue(':id', $delId, PDO::PARAM_INT);
        $check->execute();
        if ((int)$check->fetchColumn() === 0) {
            $stmtDel = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $stmtDel->bindValue(':id', $delId, PDO::PARAM_INT);
            $stmtDel->execute();
        }
    }
    header('Location: manage-categories.php');
    exit;
}

// Fetch categories
$stmtCats = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC');
$categories = $stmtCats->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Categories - Book Store Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">Book Store Admin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav"
                aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="manage-books.php">Books</a></li>
                <li class="nav-item"><a class="nav-link active" href="manage-categories.php">Categories</a></li>
                <li class="nav-item"><a class="nav-link" href="manage-users.php">Users</a></li>
            </ul>
            <div class="d-flex">
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </div>
</nav>

<main class="container py-4">
    <h1 class="h4 mb-3">Manage Categories</h1>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">Add New Category</h5>
            <form method="post" class="row g-2">
                <input type="hidden" name="action" value="add">
                <div class="col-md-6">
                    <input type="text" name="category_name"
                           class="form-control<?php echo isset($errors['category_name']) ? ' is-invalid' : ''; ?>"
                           placeholder="Category name">
                    <?php if (isset($errors['category_name'])): ?>
                        <div class="invalid-feedback">
                            <?php echo htmlspecialchars($errors['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Add</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="card-title mb-3">Existing Categories</h5>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th style="width: 200px;">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?php echo (int)$cat['id']; ?></td>
                            <td><?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>
                                <form method="post" class="d-inline-block">
                                    <input type="hidden" name="action" value="edit">
                                    <input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
                                    <input type="text" name="category_name"
                                           class="form-control form-control-sm d-inline-block w-auto"
                                           value="<?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                </form>
                                <a href="?delete=<?php echo (int)$cat['id']; ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Delete this category? It must not be used by any books.');">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>

