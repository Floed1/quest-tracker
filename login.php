<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        die('Bitte Benutzername und Passwort eingeben.');
    }

    $stmt = $pdo->prepare("SELECT user_ID, password_hash FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        die('Benutzername oder Passwort falsch.');
    }

    $_SESSION['user_ID'] = $user['user_ID'];
    $_SESSION['username'] = $username;

    $stmt = $pdo->query("SELECT quest_id FROM quests");
        $allQuests = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($allQuests as $quest_id) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_quests WHERE user_id = ? AND quest_id = ?");
            $stmt->execute([$user['user_ID'], $quest_id]);
            $exists = $stmt->fetchColumn();

            if (!$exists) {
                $stmt = $pdo->prepare("INSERT INTO user_quests (user_id, quest_id, completed) VALUES (?, ?, 0)");
                $stmt->execute([$user['user_ID'], $quest_id]);
            }
        }

    header('Location: dashboard.php');
    exit;
}
?>