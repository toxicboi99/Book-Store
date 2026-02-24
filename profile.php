<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireUserLogin();

$userId = (int)($_SESSION['user_id'] ?? 0);

// Fetch current user
$stmtUser = $pdo->prepare('SELECT id, name, email, phone, password FROM users WHERE id = :id LIMIT 1');
$stmtUser->bindValue(':id', $userId, PDO::PARAM_INT);
$stmtUser->execute();
$user = $stmtUser->fetch();

if (!$user) {
    $_SESSION['flash_error'] = 'User not found.';
    header('Location: logout.php');
    exit;
}

$errorsProfile = [];
$errorsPassword = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($name === '') {
            $errorsProfile['name'] = 'Name is required.';
        }

        if (!$errorsProfile) {
            $stmtUpdate = $pdo->prepare('UPDATE users SET name = :name, phone = :phone WHERE id = :id');
            $stmtUpdate->bindValue(':name', $name);
            $stmtUpdate->bindValue(':phone', $phone !== '' ? $phone : null);
            $stmtUpdate->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmtUpdate->execute();

            $_SESSION['user_name'] = $name;
            $_SESSION['flash_success'] = 'Profile updated successfully.';
            header('Location: profile.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || !password_verify($currentPassword, $user['password'])) {
            $errorsPassword['current_password'] = 'Current password is incorrect.';
        }

        if ($newPassword === '' || strlen($newPassword) < 8) {
            $errorsPassword['new_password'] = 'New password must be at least 8 characters.';
        }

        if ($confirmPassword === '' || $confirmPassword !== $newPassword) {
            $errorsPassword['confirm_password'] = 'Passwords do not match.';
        }

        if (!$errorsPassword) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmtPw = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
            $stmtPw->bindValue(':password', $newHash);
            $stmtPw->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmtPw->execute();

            $_SESSION['flash_success'] = 'Password changed successfully.';
            header('Location: profile.php');
            exit;
        }
    }
}

// Refresh user data for display
$stmtUser->execute();
$user = $stmtUser->fetch();

// Download history
$stmtHistory = $pdo->prepare(
    'SELECT d.downloaded_at, b.title, b.author 
     FROM downloads d 
     INNER JOIN books b ON d.book_id = b.id 
     WHERE d.user_id = :user_id 
     ORDER BY d.downloaded_at DESC 
     LIMIT 50'
);
$stmtHistory->bindValue(':user_id', $userId, PDO::PARAM_INT);
$stmtHistory->execute();
$history = $stmtHistory->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <div class="row gy-4">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h4 class="fw-bold mb-3">Profile</h4>
                    <form method="post" novalidate>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label class="form-label" for="name">Full Name</label>
                            <input type="text" id="name" name="name"
                                   class="form-control<?php echo isset($errorsProfile['name']) ? ' is-invalid' : ''; ?>"
                                   value="<?php echo htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php if (isset($errorsProfile['name'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errorsProfile['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>" disabled>
                            <div class="form-text">Email cannot be changed.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="phone">Phone</label>
                            <input type="text" id="phone" name="phone" class="form-control"
                                   value="<?php echo htmlspecialchars((string)($user['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="fw-bold mb-3">Change Password</h4>
                    <form method="post" novalidate>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label" for="current_password">Current Password</label>
                            <input type="password"
                                   id="current_password" name="current_password"
                                   class="form-control<?php echo isset($errorsPassword['current_password']) ? ' is-invalid' : ''; ?>">
                            <?php if (isset($errorsPassword['current_password'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errorsPassword['current_password'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="new_password">New Password</label>
                            <input type="password"
                                   id="new_password" name="new_password"
                                   class="form-control<?php echo isset($errorsPassword['new_password']) ? ' is-invalid' : ''; ?>">
                            <?php if (isset($errorsPassword['new_password'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errorsPassword['new_password'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="confirm_password">Confirm New Password</label>
                            <input type="password"
                                   id="confirm_password" name="confirm_password"
                                   class="form-control<?php echo isset($errorsPassword['confirm_password']) ? ' is-invalid' : ''; ?>">
                            <?php if (isset($errorsPassword['confirm_password'])): ?>
                                <div class="invalid-feedback">
                                    <?php echo htmlspecialchars($errorsPassword['confirm_password'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-primary">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <h4 class="fw-bold mb-3">Download History</h4>
                    <?php if ($history): ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Author</th>
                                    <th>Downloaded At</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($history as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($row['author'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($row['downloaded_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">You have not downloaded any books yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

