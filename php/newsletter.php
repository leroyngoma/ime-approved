<?php
// Simple newsletter subscription endpoint using SQLite
// Saves emails to php/newsletter.sqlite in a `subscribers` table

header('Content-Type: text/html; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method Not Allowed';
    exit;
}

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$source = isset($_POST['source']) ? trim($_POST['source']) : '';

// Basic validation
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo 'Invalid email address.';
    exit;
}

try {
    // Ensure storage directory
    $dbPath = __DIR__ . DIRECTORY_SEPARATOR . 'newsletter.sqlite';

    // Create (or open) database
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create table if not exists
    $pdo->exec('CREATE TABLE IF NOT EXISTS subscribers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT NOT NULL UNIQUE,
        source TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )');

    // Insert (ignore duplicates)
    $stmt = $pdo->prepare('INSERT OR IGNORE INTO subscribers (email, source) VALUES (:email, :source)');
    $stmt->execute([
        ':email' => strtolower($email),
        ':source' => $source !== '' ? $source : null,
    ]);

    // If duplicate, treat as success silently
    $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '/newsletter.html';
    // Add simple status query param
    $sep = (parse_url($redirect, PHP_URL_QUERY) === null) ? '?' : '&';
    header('Location: ' . $redirect . $sep . 'subscribed=1');
    exit;
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Subscription failed.';
    // For security, do not echo detailed error in production.
    exit;
}
