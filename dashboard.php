<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_ID'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_ID'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $completed = isset($_POST['completed']) ? $_POST['completed'] : [];


    $stmt = $pdo->prepare("UPDATE user_quests SET completed = 0, completed_at = NULL WHERE user_id = ? AND quest_id NOT IN (" . str_repeat('?,', count($completed) - 1) . "?)");
    if (!empty($completed)) {
        $stmt->execute(array_merge([$userId], $completed));
    } else {

        $stmt = $pdo->prepare("UPDATE user_quests SET completed = 0, completed_at = NULL WHERE user_id = ?");
        $stmt->execute([$userId]);
    }


    foreach ($completed as $quest_id) {
        $stmt = $pdo->prepare("UPDATE user_quests SET completed = 1, completed_at = IF(completed_at IS NULL, NOW(), completed_at) WHERE user_id = ? AND quest_id = ?");
        $stmt->execute([$userId, $quest_id]);
    }
}

$stmt = $pdo->prepare("
    SELECT q.quest_id, q.name, q.description, 
           COALESCE(uq.completed, 0) AS completed,
           uq.completed_at
    FROM quests q
    LEFT JOIN user_quests uq ON q.quest_id = uq.quest_id AND uq.user_id = ?
");
$stmt->execute([$userId]);
$quests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <h1>Willkommen, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>

        <h2>Questlist</h2>

        <form method="post" action="dashboard.php">
            <ul class="quest-list">
                <?php foreach ($quests as $quest): ?>
                    <li class="quest-item <?php echo $quest['completed'] ? 'completed' : ''; ?>">
                        <label>
                            <input type="checkbox" name="completed[]" value="<?php echo $quest['quest_id']; ?>" 
                                <?php echo $quest['completed'] ? 'checked' : ''; ?>>
                            <span class="quest-title"><?php echo htmlspecialchars($quest['name']); ?></span>
                        </label>
                        <div class="quest-desc"><?php echo htmlspecialchars($quest['description']); ?></div>

                        <?php if ($quest['completed_at']): ?>
                            <div class="quest-date">✔ completed: <?php echo $quest['completed_at']; ?></div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <button type="submit" class="save-button">Speichern</button>
        </form>

        <a href="logout.php" class="logout">Logout</a>
    </div>
</body>
</html>
