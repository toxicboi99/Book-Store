<?php
// One-time script to create admin user ritesh@book.com / ritesh@143
// Run this once in your browser, then DELETE this file for security.

require_once __DIR__ . '/../includes/db.php';

$email = 'book@store.com';
$plainPassword = 'book@143';

// Check if already exists
$stmt = $pdo->prepare('SELECT id FROM admins WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo 'Admin already exists: ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    exit;
}

$hash = password_hash($plainPassword, PASSWORD_DEFAULT);

$insert = $pdo->prepare('INSERT INTO admins (email, password) VALUES (?, ?)');
$insert->execute([$email, $hash]);

echo 'Admin created successfully. You can now login with:<br>';
echo 'Email: ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '<br>';
echo 'Password: ' . htmlspecialchars($plainPassword, ENT_QUOTES, 'UTF-8') . '<br>';
echo '<br><strong>IMPORTANT:</strong> Delete the file <code>admin/create_admin_ritesh.php</code> now.';

