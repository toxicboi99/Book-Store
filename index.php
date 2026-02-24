<?php
require_once __DIR__ . '/includes/db.php';

// Fetch latest 6 books
$stmtBooks = $pdo->prepare(
    'SELECT b.*, c.category_name 
     FROM books b 
     LEFT JOIN categories c ON b.category_id = c.id 
     ORDER BY b.created_at DESC 
     LIMIT 6'
);
$stmtBooks->execute();
$latestBooks = $stmtBooks->fetchAll();

// Fetch categories
$stmtCats = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name ASC');
$categories = $stmtCats->fetchAll();

$isLoggedIn = isset($_SESSION['user_id']);
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<section class="hero-section py-5 bg-light">
    <div class="container">
        <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
            <div class="carousel-inner rounded-4 shadow">
                <div class="carousel-item active bg-primary text-light p-5">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <h1 class="display-5 fw-bold mb-3">Welcome to Book Store Library</h1>
                            <p class="lead mb-4">A secure digital library where you can explore, read, and download your favorite books anytime, anywhere.</p>
                            <a href="<?php echo $isLoggedIn ? 'books.php' : 'login.php'; ?>"
                               class="btn btn-light btn-lg">
                                <?php echo $isLoggedIn ? 'Browse Books' : 'Login to Browse Books'; ?>
                            </a>
                        </div>
                        <div class="col-md-5 text-center">
                            <span class="display-1">📚</span>
                        </div>
                    </div>
                </div>
                <div class="carousel-item bg-dark text-light p-5">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <h2 class="fw-bold mb-3">Secure Digital Downloads</h2>
                            <p class="mb-4">All downloads are protected and require login, keeping your reading history private and secure.</p>
                            <a href="register.php" class="btn btn-outline-light btn-lg">Create Free Account</a>
                        </div>
                        <div class="col-md-5 text-center">
                            <span class="display-1">🔒</span>
                        </div>
                    </div>
                </div>
                <div class="carousel-item bg-secondary text-light p-5">
                    <div class="row align-items-center">
                        <div class="col-md-7">
                            <h2 class="fw-bold mb-3">Discover New Categories</h2>
                            <p class="mb-4">From technology to fiction, SmartBook Library has carefully curated collections for every type of reader.</p>
                            <a href="<?php echo $isLoggedIn ? 'books.php' : 'register.php'; ?>" class="btn btn-light btn-lg">
                                Start Reading
                            </a>
                        </div>
                        <div class="col-md-5 text-center">
                            <span class="display-1">✨</span>
                        </div>
                    </div>
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Next</span>
            </button>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="fw-bold mb-0">Latest Books</h2>
            <?php if ($isLoggedIn): ?>
                <a href="books.php" class="btn btn-outline-primary btn-sm">View all</a>
            <?php endif; ?>
        </div>
        <div class="row g-4">
            <?php if ($latestBooks): ?>
                <?php foreach ($latestBooks as $book): ?>
                    <div class="col-md-4 col-lg-3">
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
                                    if (!$isLoggedIn) {
                                        $desc = mb_substr($desc, 0, 80) . (mb_strlen($desc) > 80 ? '...' : '');
                                    } else {
                                        $desc = mb_substr($desc, 0, 140) . (mb_strlen($desc) > 140 ? '...' : '');
                                    }
                                    echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
                                    ?>
                                </p>
                                <div class="mt-2">
                                    <?php if ($isLoggedIn): ?>
                                        <a href="books.php" class="btn btn-primary btn-sm w-100">View &amp; Download</a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-outline-primary btn-sm w-100">
                                            Login to view details
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-muted">No books available yet. Please check back later.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <h2 class="fw-bold mb-3 text-center">Browse by Category</h2>
        <div class="row g-3 justify-content-center">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-3 col-lg-2">
                    <div class="card border-0 shadow-sm text-center py-3">
                        <span class="fw-semibold">
                            <?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row align-items-center gy-4">
            <div class="col-md-6">
                <h2 class="fw-bold mb-3">About SmartBook Library</h2>
                <p class="mb-3">
                    SmartBook Library is a secure digital platform designed to give students and readers easy access
                    to a wide range of books. With user-friendly navigation, protected downloads, and detailed profiles,
                    you can manage your reading journey in one place.
                </p>
                <p class="mb-3">
                    Create your free account, explore curated categories, and keep track of your personal download
                    history – all in a clean and modern interface optimized for every device.
                </p>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h5 class="fw-semibold mb-3">Why SmartBook Library?</h5>
                        <ul class="mb-0">
                            <li>Secure user authentication with password hashing.</li>
                            <li>Protected PDF downloads with session validation.</li>
                            <li>Responsive design built with Bootstrap 5.</li>
                            <li>Dark/light mode and smooth UI interactions.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

