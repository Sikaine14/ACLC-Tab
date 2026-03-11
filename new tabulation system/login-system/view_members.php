<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.html');
    exit();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'PhpmyAdmin';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('DB connection error: ' . $conn->connect_error);
}

$teamId = isset($_GET['team_id']) ? (int)$_GET['team_id'] : 0;
$teamName = '';
if ($teamId) {
    $res = $conn->query("SELECT name FROM teams WHERE id = $teamId");
    if ($res && $row = $res->fetch_assoc()) {
        $teamName = $row['name'];
    }
}

// placeholder for members list; create members table if not exists
$conn->query(
    "CREATE TABLE IF NOT EXISTS members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        team_id INT NOT NULL,
        name VARCHAR(255) NOT NULL,
        role VARCHAR(255) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (team_id) REFERENCES teams(id)
    )"
);

// handle adding new member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['member_name'])) {
    $mname = $conn->real_escape_string(trim($_POST['member_name']));
    $mrole = $conn->real_escape_string(trim($_POST['member_role'] ?? ''));
    if ($mname !== '' && $teamId) {
        $conn->query("INSERT INTO members (team_id, name, role) VALUES ($teamId, '$mname', '$mrole')");
    }
}

// handle deleting member
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['member_id'])) {
    $mid = (int)$_GET['member_id'];
    $conn->query("DELETE FROM members WHERE id = $mid AND team_id = $teamId");
    // redirect to avoid re-deleting on refresh
    header("Location: view_members.php?team_id=$teamId");
    exit();
}

$members = [];
if ($teamId) {
    $q = $conn->query("SELECT * FROM members WHERE team_id = $teamId");
    if ($q) {
        while ($m = $q->fetch_assoc()) {
            $members[] = $m;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Members for <?php echo htmlspecialchars($teamName); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('Aclc Building.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: rgba(255, 255, 255, 0.9);
            padding: 20px;
            border-radius: 8px;
            color: black;
        }
        .add-member-form {
            margin-bottom: 20px;
        }
        .add-member-form input {
            padding: 8px;
            margin-right: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .add-member-form button {
            padding: 8px 16px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .add-member-form button:hover {
            background-color: #218838;
        }
        .members-list {
            list-style: none;
            padding: 0;
        }
        .members-list li {
            padding: 10px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .delete-btn {
            background-color: #dc3545;
            color: white;
            padding: 4px 8px;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.9em;
        }
        .delete-btn:hover {
            background-color: #c82333;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .back-link:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Members for <?php echo htmlspecialchars($teamName ?: 'Unknown Team'); ?></h1>

        <!-- Add Member Form -->
        <div class="add-member-form">
            <form method="post" action="">
                <input type="text" name="member_name" placeholder="Member name" required>
                <input type="text" name="member_role" placeholder="Role (optional)">
                <button type="submit">Add Member</button>
            </form>
        </div>

        <?php if (empty($members)): ?>
            <p>No members registered yet.</p>
        <?php else: ?>
            <ul class="members-list">
            <?php foreach ($members as $m): ?>
                <li>
                    <span><?php echo htmlspecialchars($m['name']); ?> (<?php echo htmlspecialchars($m['role'] ?: 'No role'); ?>)</span>
                    <a href="view_members.php?team_id=<?php echo $teamId; ?>&action=delete&member_id=<?php echo $m['id']; ?>" class="delete-btn" onclick="return confirm('Remove this member?');">Delete</a>
                </li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <a href="AddTeamName.php" class="back-link">← Back to teams</a>
    </div>
</body>
</html>
