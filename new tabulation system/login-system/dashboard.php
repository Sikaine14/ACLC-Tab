<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.html');
    exit();
}
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACLC - Tabulation System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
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

        /* make profile section behave like a link */
        .user-profile:hover {
            opacity: 0.8;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background-color: #333;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .user-name {
            color: #333;
            font-weight: bold;
            font-size: 14px;
        }

        .logout-btn {
            padding: 8px 16px;
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s ease;
            align-self: right;
        }

        .logout-btn:hover {
            background-color: #c82333;
        }

        .header-banner {
            text-align: center;
            padding: 60px 30px 40px;
            color: white;
        }

        .aclc-title {
            font-size: 200px;
            font-weight: bold;
            color: #c41e3a;
            text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.7);
            margin-bottom: 5px;
            letter-spacing: 4px;
        }

        .subtitle-banner {
            background-color: rgba(25, 45, 85, 0.95);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 40px;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        .subtitle {
            font-size: 32px;
            font-weight: bold;
            color: white;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 40px;
            padding: 20px;
        }

        .dashboard-actions {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            max-width: 900px;
        }

        .action-button {
            padding: 16px 32px;
            font-size: 16px;
            font-weight: bold;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            background-color: #007bff;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            text-decoration: none;
            display: inline-block;
        }

        .action-button:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
        }

        .action-button:active {
            transform: translateY(0);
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

    <div class="top-bar">
        <div class="user-profile">
            <div class="user-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($username); ?></div>
            <br>
            <br>
        </div>
        <div class="logout-section">
            <button class="logout-btn" onclick="window.location.href='logout.php'">Logout</button>
        </div>
    </div>
        
    <div class="header-banner">
        <div class="aclc-title">ACLC</div>
        <div class="subtitle-banner">
            <div class="subtitle">Tabulation For Team Contests</div>
        </div>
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