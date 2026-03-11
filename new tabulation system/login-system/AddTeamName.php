<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.html');
    exit();
}

$username = $_SESSION['username'] ?? 'User';

/* database configuration */
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'PhpmyAdmin';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('DB connection error: ' . $conn->connect_error);
}

/* make sure the table exists */
$conn->query(
    "CREATE TABLE IF NOT EXISTS teams (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        president VARCHAR(255) DEFAULT '',
        status ENUM('pending','accepted','declined') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
);
// if the table already existed before we added president field, make sure column is present
$conn->query("ALTER TABLE teams ADD COLUMN IF NOT EXISTS president VARCHAR(255) DEFAULT ''");

/* handle incoming requests */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['team_name'])) {
    $name = $conn->real_escape_string(trim($_POST['team_name']));
    $pres  = $conn->real_escape_string(trim($_POST['team_president'] ?? ''));
    if ($name !== '') {
        $conn->query("INSERT INTO teams (name, president) VALUES ('$name', '$pres')");
    }
}

/* handle UPDATE team name and president */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_id'], $_POST['update_name'])) {
    $update_id = (int)$_POST['update_id'];
    $update_name = $conn->real_escape_string(trim($_POST['update_name']));
    $update_pres = $conn->real_escape_string(trim($_POST['update_president'] ?? ''));
    if ($update_name !== '') {
        $conn->query("UPDATE teams SET name='$update_name', president='$update_pres' WHERE id=$update_id");
    }
}

if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'accept') {
        $conn->query("UPDATE teams SET status='accepted' WHERE id=$id");
    } elseif ($_GET['action'] === 'decline') {
        // used previously for a soft decline, keep for backward compatibility
        $conn->query("UPDATE teams SET status='declined' WHERE id=$id");
    } elseif ($_GET['action'] === 'delete') {
        // remove team entirely (ensure valid id)
        if ($id > 0) {
            if (!$conn->query("DELETE FROM teams WHERE id=$id")) {
                error_log('Delete team failed: ' . $conn->error);
            }
            // also cascade delete members if table defined with foreign key
            $conn->query("DELETE FROM members WHERE team_id=$id");
        }
        // refresh page to update list and avoid duplicate delete on reload
        header('Location: AddTeamName.php');
        exit();
    }
}

$teams = $conn->query("SELECT * FROM teams ORDER BY created_at DESC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Competition Team Management</title>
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

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }
        .page-header h1 {
            font-size: 50px;
            font-weight: bold;
            color: #c41e3a;
            text-shadow: 3px 3px 6px rgba(255, 255, 255, 0.7);
            margin-bottom: 5px;
        }
        
        table.team-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.team-table th, table.team-table td {
            padding: 10px;
            border: 1px solid #000000;
            text-align: left;
            color: white;
        }
        table.team-table th {
            background-color: #000000;
        }
        .action-links a {
            margin-right: 10px;
            color: #007bff;
            text-decoration: none;
        }
        
        .drop-button {
            color: #dc3545;
            font-weight: bold;
            cursor: pointer;
        }
        .view-members-btn {
            background-color: #17a2b8;
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9em;
        }
        .view-members-btn:hover {
            background-color: #117a8b;
        }
        .view-score-btn {
            color: #212529;
            padding: 4px 8px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9em;
            margin-right: 8px;
        }
        
        /* Edit Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border: 1px solid #888;
            border-radius: 8px;
            width: 400px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        /* second line / header styling */
        .modal-content h3 {
            background-color: navy;
            color: white;
            padding: 10px;
            margin: -20px -20px 20px -20px;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        
        .dashboard-actions {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            max-width: 900px;
        }

        .close-btn {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-btn:hover {
            color: #000;
        }

        .modal-content input {
            width: 100%;
            padding: 8px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .modal-content button {
            background-color: #007bff;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 10px;
        }

        .modal-content button:hover {
            background-color: #0056b3;
        }

        .edit-button {
            color: #28a745;
            font-weight: bold;
            cursor: pointer;
            margin-right: 10px;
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
        <a href="total_score.php">
            <span>📊</span>
            <span class="label">Total Score</span>
        </a>
    </div>

    <div class="page-header">
        <h1>Competition Team Management</h1>
    </div>

    <!-- add form section -->
    <div id="add-form">
        <form method="post" action="" style="margin-bottom:20px;">
            <input type="text" name="team_name" placeholder="Team name" required>
            <input type="text" name="team_president" placeholder="Team president">
            <button type="submit">Add team</button>
        </form>
    </div>

    <h2>Registered Teams</h2>
    <br>
    <div style="margin-bottom: 10px;">
        <br>
    </div>
    <table class="team-table">
        <tr>
            <th>Team Name</th>
            <th>Team President</th>
            <th>Members</th>
            <th>Actions</th>
        </tr>
        <?php while ($team = $teams->fetch_assoc()): ?>
        <tr>
            <td><?php echo htmlspecialchars($team['name']); ?></td>
            <td><?php echo htmlspecialchars($team['president'] ?? '—'); ?></td>
            <td><a href="view_members.php?team_id=<?php echo $team['id']; ?>" class="view-members-btn">View Members</a></td>
            <td class="action-links">
                <span class="edit-button" onclick="editTeam(<?php echo $team['id']; ?>, '<?php echo htmlspecialchars($team['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($team['president'] ?? '', ENT_QUOTES); ?>')">Edit</span>
                <a href="view_score.php?id=<?php echo $team['id']; ?>" class="view-score-btn">View Score</a>
                <span class="drop-button" onclick="if(confirm('Drop this team?')) window.location='?action=delete&id=<?php echo $team['id']; ?>'">Drop</span>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>

    <!-- Edit Team Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h3>Team Name and President</h3>
            <form method="POST" action="">
                <input type="hidden" id="update_id" name="update_id">
                <label for="update_name">Team Name:</label>
                <input type="text" id="update_name" name="update_name" required>
                <label for="update_president">Team President:</label>
                <input type="text" id="update_president" name="update_president">
                <button type="submit">Update</button>
                <button type="button" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
            <br>
    <p><a href="dashboard.php" class="backlink">← Back to dashboard</a></p>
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

        // Edit Team Modal Functions
        function editTeam(id, name, pres) {
            document.getElementById('update_id').value = id;
            document.getElementById('update_name').value = name;
            document.getElementById('update_president').value = pres;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        };
    </script>
</body>
</html>

