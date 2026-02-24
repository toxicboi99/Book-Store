<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireUserLogin();

// Search and filter parameters
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$search = trim($_GET['q'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(b.title LIKE :search OR b.author LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

if ($categoryId > 0) {
    $where[] = 'b.category_id = :category_id';
    $params[':category_id'] = $categoryId;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total count for pagination
$countSql = "SELECT COUNT(*) FROM books b $whereSql";
$stmtCount = $pdo->prepare($countSql);
foreach ($params as $key => $value) {
    $stmtCount->bindValue($key, $value);
}
$stmtCount->execute();
$totalBooks = (int)$stmtCount->fetchColumn();

$totalPages = max(1, (int)ceil($totalBooks / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// Fetch books
$sql = "SELECT b.*, c.category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id
        $whereSql
        ORDER BY b.created_at DESC
        LIMIT :limit OFFSET :offset";
$stmtBooks = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmtBooks->bindValue($key, $value);
}
$stmtBooks->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtBooks->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtBooks->execute();
$books = $stmtBooks->fetchAll();

// Categories for filter
$stmtCats = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC');
$categories = $stmtCats->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="fw-bold mb-0">All Books</h2>
        <form class="d-flex gap-2" method="get">
            <input type="text" class="form-control form-control-sm" name="q" placeholder="Search by title or author"
                   value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
            <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int)$cat['id']; ?>"<?php echo $categoryId === (int)$cat['id'] ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Search</button>
        </form>
    </div>

    <div class="row g-4">
        <?php if ($books): ?>
            <?php foreach ($books as $book): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 border-0 shadow-sm">
                        <?php if (!empty($book['image'])): ?>
                            <img src="uploads/images/<?php echo htmlspecialchars($book['image'], ENT_QUOTES, 'UTF-8'); ?>"
                                 class="card-img-top" alt="<?php echo htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php else: ?>
                            <div class="bg-secondary text-light text-center py-5">
                                <span class="fs-1">📖</span>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-truncate">
                                <?php echo htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8'); ?>
                            </h5>
                            <p class="card-subtitle mb-1 text-muted small">
                                by <?php echo htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <p class="small text-primary mb-2">
                                <?php echo htmlspecialchars($book['category_name'] ?? 'Uncategorized', ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <p class="card-text small flex-grow-1">
                                <?php
                                $desc = strip_tags((string)($book['description'] ?? ''));
                                $desc = mb_substr($desc, 0, 160) . (mb_strlen($desc) > 160 ? '...' : '');
                                echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
                                ?>
                            </p>
                            <div class="mt-2">
                                <?php if (!empty($book['pdf_file'])): ?>
                                    <a href="download.php?id=<?php echo (int)$book['id']; ?>"
                                       class="btn btn-primary btn-sm w-100">
                                        Download PDF
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-sm w-100" disabled>No file available</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">No books found matching your criteria.</p>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-4" aria-label="Book pagination">
            <ul class="pagination justify-content-center">
                <li class="page-item<?php echo $page <= 1 ? ' disabled' : ''; ?>">
                    <a class="page-link"
                       href="?<?php
                            $qs = $_GET;
                            $qs['page'] = max(1, $page - 1);
                            echo htmlspecialchars(http_build_query($qs), ENT_QUOTES, 'UTF-8');
                       ?>">Previous</a>
                </li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item<?php echo $p === $page ? ' active' : ''; ?>">
                        <a class="page-link"
                           href="?<?php
                                $qs = $_GET;
                                $qs['page'] = $p;
                                echo htmlspecialchars(http_build_query($qs), ENT_QUOTES, 'UTF-8');
                           ?>"><?php echo $p; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item<?php echo $page >= $totalPages ? ' disabled' : ''; ?>">
                    <a class="page-link"
                       href="?<?php
                            $qs = $_GET;
                            $qs['page'] = min($totalPages, $page + 1);
                            echo htmlspecialchars(http_build_query($qs), ENT_QUOTES, 'UTF-8');
                       ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

