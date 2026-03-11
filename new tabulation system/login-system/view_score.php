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

$teamId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$teamName = '';
if ($teamId) {
    $res = $conn->query("SELECT name FROM teams WHERE id = $teamId");
    if ($res && $row = $res->fetch_assoc()) {
        $teamName = $row['name'];
    }
}

// ensure scores table exists
$conn->query(
    "CREATE TABLE IF NOT EXISTS scores (
        id INT AUTO_INCREMENT PRIMARY KEY,
        team_id INT NOT NULL,
        opponent VARCHAR(255) NOT NULL,
        team_score INT DEFAULT 0,
        opponent_score INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (team_id) REFERENCES teams(id)
    )"
);

// handle adding new score
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['opponent']) && $teamId) {
    $opponent = $conn->real_escape_string(trim($_POST['opponent']));
    $team_score = (int)($_POST['team_score'] ?? 0);
    $opponent_score = (int)($_POST['opponent_score'] ?? 0);
    if ($opponent !== '') {
        $conn->query("INSERT INTO scores (team_id, opponent, team_score, opponent_score) VALUES ($teamId, '$opponent', $team_score, $opponent_score)");
    }
}

// handle deleting score
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['score_id'])) {
    $score_id = (int)$_GET['score_id'];
    $conn->query("DELETE FROM scores WHERE id = $score_id AND team_id = $teamId");
    // redirect to refresh the page
    header("Location: view_score.php?id=$teamId");
    exit();
}

// fetch scores for team
$scores = [];
$opponentIds = []; // cache opponent name -> team id for linking
if ($teamId) {
    $q = $conn->query("SELECT * FROM scores WHERE team_id=$teamId ORDER BY id");
    while ($r = $q->fetch_assoc()) {
        $scores[] = $r;
        // try find matching team by name (case insensitive)
        $oname = $conn->real_escape_string($r['opponent']);
        if (!isset($opponentIds[$oname])) {
            $res2 = $conn->query("SELECT id FROM teams WHERE LOWER(name)=LOWER('$oname') LIMIT 1");
            if ($res2 && ($row2 = $res2->fetch_assoc())) {
                $opponentIds[$oname] = $row2['id'];
            } else {
                $opponentIds[$oname] = null;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Score Sheet - <?php echo htmlspecialchars($teamName); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { font-family: Arial, sans-serif; padding:20px; background:#f9f9f9; }
        .container { max-width:1000px; margin:0 auto; background:white; padding:20px; border-radius:8px; }
        h1 { margin-bottom:5px; }
        .subtitle { color:#666; margin-bottom:20px; }
        .add-match-form { margin-bottom:30px; padding:15px; background:#f0f8ff; border-radius:8px; border-left:4px solid #007bff; }
        .add-match-form h3 { margin-top:0; }
        .form-group { display:inline-block; margin-right:15px; margin-bottom:10px; }
        .form-group label { display:block; font-weight:bold; margin-bottom:4px; }
        .form-group input { padding:6px; border:1px solid #ddd; border-radius:4px; width:140px; }
        .form-group input[type="number"] { width:100px; }
        .add-match-btn { padding:8px 16px; background:#28a745; color:white; border:none; border-radius:4px; cursor:pointer; font-weight:bold; }
        .add-match-btn:hover { background:#218838; }
        .delete-btn { color:#dc3545; font-weight:bold; cursor:pointer; }
        .delete-btn:hover { text-decoration:underline; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:10px; border:1px solid #ddd; text-align:center; }
        th { background:#f1f1f1; }
        .result-winner { background:#c8e6c9; }
        .result-loser { background:#ffcdd2; }
        .backlink { display:inline-block; margin-top:20px; padding:10px 20px; background:#007bff; color:white; text-decoration:none; border-radius:4px; }
        .backlink:hover { background:#0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Team Scoresheet &amp; Match Results</h1>
        <p class="subtitle">Review overall match performance and scoring differentials.</p>

        <!-- Add Match Form -->
        <div class="add-match-form">
            <h3>Add Match Record</h3>
            <form method="post" action="">
                <div class="form-group">
                    <label for="team_name">Team:</label>
                    <input type="text" id="team_name" name="team_name" value="<?php echo htmlspecialchars($teamName); ?>" disabled>
                </div>
                <div class="form-group">
                    <label for="opponent">Opponent:</label>
                    <input type="text" id="opponent" name="opponent" placeholder="Opponent name" required>
                </div>
                <div class="form-group">
                    <label for="team_score">Team Score:</label>
                    <input type="number" id="team_score" name="team_score" value="0" min="0">
                </div>
                <div class="form-group">
                    <label for="opponent_score">Opponent Score:</label>
                    <input type="number" id="opponent_score" name="opponent_score" value="0" min="0">
                </div>
                <button type="submit" class="add-match-btn">Add Match</button>
            </form>
        </div>

        <table>
            <tr>
                <th>Actions</th>
                <th>Match No.</th>
                <th>Team Name</th>
                <th>Opponent</th>
                <th>Team Score</th>
                <th>Opponent Score</th>
                <th>Point Diff</th>
                <th>Result</th>
            </tr>
            <?php 
            $match_counter = 1;
            foreach ($scores as $s):
                $diff = $s['team_score'] - $s['opponent_score'];
                $class = $diff > 0 ? 'result-winner' : ($diff < 0 ? 'result-loser' : '');
            ?>
            <tr class="<?php echo $class; ?>">
                <td><span class="delete-btn" onclick="if(confirm('Delete this match?')) window.location='view_score.php?id=<?php echo $teamId; ?>&action=delete&score_id=<?php echo $s['id']; ?>'">Delete</span></td>
                <td>MCH-<?php echo str_pad($match_counter,3,'0',STR_PAD_LEFT); ?></td>
                <td><?php echo htmlspecialchars($teamName); ?></td>
                <td><?php
                    $oppName = htmlspecialchars($s['opponent']);
                    $oid = $opponentIds[$s['opponent']] ?? null;
                    if ($oid && $oid != $teamId) {
                        echo "<a href=\"view_score.php?id=$oid\" style=\"color:#007bff;text-decoration:none\">$oppName</a>";
                    } else {
                        echo $oppName;
                    }
                ?></td>
                <td><?php echo $s['team_score']; ?></td>
                <td><?php echo $s['opponent_score']; ?></td>
                <td><?php echo ($diff>=0?'+':'').$diff; ?></td>
                <td><?php echo $diff>0? 'Winner' : ($diff<0? 'Lose' : 'Draw'); ?></td>
            </tr>
            <?php 
            $match_counter++;
            endforeach; 
            ?>
        </table>
        <a href="AddTeamName.php" class="backlink">← Back to teams</a>
    </div>
</body>
</html>