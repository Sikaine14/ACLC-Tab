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

// Get all teams and their scores
$teams_data = [];
$teams_res = $conn->query("SELECT * FROM teams ORDER BY name");

while ($team = $teams_res->fetch_assoc()) {
    $team_id = $team['id'];
    
    // Get all scores for this team
    $scores_res = $conn->query("SELECT * FROM scores WHERE team_id = $team_id");
    
    $total_matches = 0;
    $wins = 0;
    $losses = 0;
    $draws = 0;
    $total_points_for = 0;
    $total_points_against = 0;
    
    if ($scores_res) {
        while ($score = $scores_res->fetch_assoc()) {
            $total_matches++;
            $total_points_for += $score['team_score'];
            $total_points_against += $score['opponent_score'];
            
            if ($score['team_score'] > $score['opponent_score']) {
                $wins++;
            } elseif ($score['team_score'] < $score['opponent_score']) {
                $losses++;
            } else {
                $draws++;
            }
        }
    }
    
    $total_points_diff = $total_points_for - $total_points_against;
    
    $teams_data[] = [
        'id' => $team_id,
        'name' => $team['name'],
        'president' => $team['president'],
        'matches' => $total_matches,
        'wins' => $wins,
        'losses' => $losses,
        'draws' => $draws,
        'points_for' => $total_points_for,
        'points_against' => $total_points_against,
        'points_diff' => $total_points_diff
    ];
}

// Sort by wins (descending)
usort($teams_data, function($a, $b) {
    return $b['wins'] - $a['wins'];
});
$username = $_SESSION['username'] ?? 'User';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Total Score - All Teams</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Arial', sans-serif;
            color: white;
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('Aclc Building.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            margin-left: 70px;
            transition: margin-left 0.3s ease;
        }
        body.sidebar-expanded {
            margin-left: 280px;
        }
        .top-bar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 15px 30px;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .menu-icon {
            font-size: 28px;
            cursor: pointer;
            color: white;
            font-weight: bold;
            transition: all 0.3s ease;
            padding: 8px 12px;
            border-radius: 4px;
            user-select: none;
        }
        .menu-icon:active {
            transform: scale(0.95);
        }
        .sidebar-menu {
            position: fixed;
            left: 0;
            top: 60px;
            width: 70px;
            height: calc(100vh - 60px);
            background-color: rgba(155, 154, 154, 0.95);
            z-index: 99;
            transition: width 0.3s ease;
            padding-top: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .sidebar-menu:hover {
            width: 280px;
        }
        .sidebar-menu.active {
            width: 280px;
        }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
            border-radius: 4px;
            position: relative;
            overflow: hidden;
            white-space: nowrap;
            cursor: pointer;
            min-height: 45px;
        }
        .sidebar-menu a span {
            min-width: 40px;
            text-align: center;
            font-size: 18px;
        }
        .sidebar-menu a .label {
            opacity: 0;
            transition: opacity 0.3s ease;
            flex: 1;
        }
        .sidebar-menu:hover a .label,
        .sidebar-menu.active a .label {
            opacity: 1;
        }
        .sidebar-menu a:before {
            content: '';
            position: absolute;
            left: -100%;
            top: 0%;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 123, 255, 0.2);
            transition: left 0.3s ease;
            z-index: -1;
        }
        .sidebar-menu a:hover {
            background-color: rgba(0, 123, 255, 0.3);
            border-left-color: #007bff;
            padding-left: 25px;
        }
        .sidebar-menu a:hover:before {
            left: 0;
        }
        .sidebar-menu a:active {
            transform: scale(0.98);
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }
        .page-header h1 {
            font-size: 35px;
            font-weight: bold;
            color: #c41e3a;
            text-shadow: 3px 3px 6px rgba(255, 255, 255, 0.7);
            margin-bottom: 5px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 8px;
            color: black;
        }
        h1 {
            font-size: 35px;
            margin-bottom: 10px;
            color: #333;
        }
        .subtitle {
            color: #666;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }
        th {
            background-color: #f1f1f1;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #f0f0f0;
        }
        td:first-child {
            text-align: left;
        }
        .rank {
            font-weight: bold;
            background-color: #fff3cd;
        }
        .high-score {
            background-color: #d4edda;
        }
        .backlink {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
        .backlink:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="sidebar-menu" id="sidebarMenu">
        <a href="AddTeamName.php">
            <span>➕</span>
            <span class="label">Add Team Name</span>
        </a>
        <a href="Total_Score.php">
            <span>📊</span>
            <span class="label">Total Score</span>
        </a>
    </div>

    <div class="page-header">
        <h1>Total Score - All Teams</h1>
    </div>

    <div class="container">
        <h1>Total Score - All Teams</h1>
        <p class="subtitle">Overall standings and performance summary for all teams.</p>

        <table>
            <tr>
                <th>Rank</th>
                <th>Team Name</th>
                <th>President</th>
                <th>Matches</th>
                <th>Wins</th>
                <th>Losses</th>
                <th>Draws</th>
                <th>Points For</th>
                <th>Points Against</th>
                <th>Point Diff</th>
                <th>Actions</th>
            </tr>
            <?php 
            $rank = 1;
            foreach ($teams_data as $team): 
            ?>
            <tr>
                <td class="rank"><?php echo $rank; ?></td>
                <td><?php echo htmlspecialchars($team['name']); ?></td>
                <td><?php echo htmlspecialchars($team['president'] ?: '—'); ?></td>
                <td><?php echo $team['matches']; ?></td>
                <td class="high-score"><?php echo $team['wins']; ?></td>
                <td><?php echo $team['losses']; ?></td>
                <td><?php echo $team['draws']; ?></td>
                <td><?php echo $team['points_for']; ?></td>
                <td><?php echo $team['points_against']; ?></td>
                <td><?php echo ($team['points_diff'] >= 0 ? '+' : '') . $team['points_diff']; ?></td>
                <td><a href="view_score.php?id=<?php echo $team['id']; ?>" style="color:#007bff; text-decoration:none;">View Scores</a></td>
            </tr>
            <?php 
            $rank++;
            endforeach; 
            ?>
        </table>

        <a href="dashboard.php" class="backlink">← Back to dashboard</a>
</div>

    <script>
        const sidebar = document.getElementById('sidebarMenu');
        const menuIcon = document.getElementById('menuIcon');
        const body = document.body;

        menuIcon.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            body.classList.toggle('sidebar-expanded');
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            const isClickInsideSidebar = sidebar.contains(event.target);
            const isClickOnMenuIcon = menuIcon.contains(event.target);
            
            if (!isClickInsideSidebar && !isClickOnMenuIcon && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                body.classList.remove('sidebar-expanded');
            }
        });

        // Handle hover for auto-expansion
        sidebar.addEventListener('mouseenter', function() {
            body.classList.add('sidebar-expanded');
        });

        sidebar.addEventListener('mouseleave', function() {
            if (!sidebar.classList.contains('active')) {
                body.classList.remove('sidebar-expanded');
            }
        });
    </script>
</body>
</html>
