<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        die('Bitte Benutzername und Passwort eingeben.');
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetchColumn() > 0) {
        die('Benutzername ist bereits vergeben.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
    $stmt->execute([$username, $passwordHash]);

    $user_id = $pdo->lastInsertId();

    $stmt = $pdo->query("SELECT quest_id FROM quests");
    $allQuests = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $insert = $pdo->prepare("INSERT INTO user_quests (user_id, quest_id, completed) VALUES (?, ?, 0)");
    foreach ($allQuests as $quest_id) {
        $insert->execute([$user_id, $quest_id]);
    }

    header('Location: login.php');
    exit;
}
?>