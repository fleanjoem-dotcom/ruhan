<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);



$user = $auth->getUserInfo();
$userProfile = $auth->getUserProfile();

// Handle settings updates
$message = '';
$messageType = '';

if ($_POST) {
    // Update notification settings
    if (isset($_POST['update_notifications'])) {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $push_notifications = isset($_POST['push_notifications']) ? 1 : 0;
        $event_reminders = isset($_POST['event_reminders']) ? 1 : 0;
        $weekly_digest = isset($_POST['weekly_digest']) ? 1 : 0;
        
        try {
            $query = "UPDATE user_profiles SET 
                      email_notifications = :email_notifications,
                      push_notifications = :push_notifications,
                      event_reminders = :event_reminders,
                      weekly_digest = :weekly_digest,
                      updated_at = NOW()
                      WHERE user_id = :user_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":email_notifications", $email_notifications);
            $stmt->bindParam(":push_notifications", $push_notifications);
            $stmt->bindParam(":event_reminders", $event_reminders);
            $stmt->bindParam(":weekly_digest", $weekly_digest);
            $stmt->bindParam(":user_id", $user['id']);
            
            if ($stmt->execute()) {
                $message = "Notification settings updated successfully!";
                $messageType = "success";
                $userProfile = $auth->getUserProfile();
            } else {
                $message = "Error updating notification settings.";
                $messageType = "error";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "error";
        }
    }
    
    // Update calendar settings
    if (isset($_POST['update_calendar'])) {
        $default_view = $_POST['default_view'];
        $start_week_on = $_POST['start_week_on'];
        $time_format = $_POST['time_format'];
        $timezone = $_POST['timezone'];
        
        try {
            $query = "UPDATE user_profiles SET 
                      default_view = :default_view,
                      start_week_on = :start_week_on,
                      time_format = :time_format,
                      timezone = :timezone,
                      updated_at = NOW()
                      WHERE user_id = :user_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":default_view", $default_view);
            $stmt->bindParam(":start_week_on", $start_week_on);
            $stmt->bindParam(":time_format", $time_format);
            $stmt->bindParam(":timezone", $timezone);
            $stmt->bindParam(":user_id", $user['id']);
            
            if ($stmt->execute()) {
                $message = "Calendar settings updated successfully!";
                $messageType = "success";
                $userProfile = $auth->getUserProfile();
            } else {
                $message = "Error updating calendar settings.";
                $messageType = "error";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "error";
        }
    }
    
    // Update privacy settings
    if (isset($_POST['update_privacy'])) {
        $profile_visibility = $_POST['profile_visibility'];
        $event_visibility = $_POST['event_visibility'];
        $allow_event_invites = isset($_POST['allow_event_invites']) ? 1 : 0;
        $show_in_search = isset($_POST['show_in_search']) ? 1 : 0;
        
        try {
            $query = "UPDATE user_profiles SET 
                      profile_visibility = :profile_visibility,
                      event_visibility = :event_visibility,
                      allow_event_invites = :allow_event_invites,
                      show_in_search = :show_in_search,
                      updated_at = NOW()
                      WHERE user_id = :user_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":profile_visibility", $profile_visibility);
            $stmt->bindParam(":event_visibility", $event_visibility);
            $stmt->bindParam(":allow_event_invites", $allow_event_invites);
            $stmt->bindParam(":show_in_search", $show_in_search);
            $stmt->bindParam(":user_id", $user['id']);
            
            if ($stmt->execute()) {
                $message = "Privacy settings updated successfully!";
                $messageType = "success";
                $userProfile = $auth->getUserProfile();
            } else {
                $message = "Error updating privacy settings.";
                $messageType = "error";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "error";
        }
    }
    
    // Update theme settings
    if (isset($_POST['update_theme'])) {
        $theme = $_POST['theme'];
        $accent_color = $_POST['accent_color'];
        $font_size = $_POST['font_size'];
        $animations = isset($_POST['animations']) ? 1 : 0;
        
        try {
            $query = "UPDATE user_profiles SET 
                      theme = :theme,
                      accent_color = :accent_color,
                      font_size = :font_size,
                      animations = :animations,
                      updated_at = NOW()
                      WHERE user_id = :user_id";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(":theme", $theme);
            $stmt->bindParam(":accent_color", $accent_color);
            $stmt->bindParam(":font_size", $font_size);
            $stmt->bindParam(":animations", $animations);
            $stmt->bindParam(":user_id", $user['id']);
            
            if ($stmt->execute()) {
                $message = "Theme settings updated successfully!";
                $messageType = "success";
                $userProfile = $auth->getUserProfile();
            } else {
                $message = "Error updating theme settings.";
                $messageType = "error";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $messageType = "error";
        }
    }
    
    // Handle account deletion
    if (isset($_POST['delete_account'])) {
        $confirm_text = $_POST['confirm_text'];
        
        if ($confirm_text === 'DELETE MY ACCOUNT') {
            try {
                // Begin transaction
                $db->beginTransaction();
                
                // Delete user profile
                $query = "DELETE FROM user_profiles WHERE user_id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":user_id", $user['id']);
                $stmt->execute();
                
                // Delete user events
                $query = "DELETE FROM calendar_events WHERE user_id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":user_id", $user['id']);
                $stmt->execute();
                
                // Delete login attempts
                $query = "DELETE FROM login_attempts WHERE username = :username";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":username", $user['username']);
                $stmt->execute();
                
                // Delete user
                $query = "DELETE FROM users WHERE id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(":user_id", $user['id']);
                $stmt->execute();
                
                // Commit transaction
                $db->commit();
                
                // Logout and redirect
                $auth->logout();
                header("Location: calendar_loginform.php?message=account_deleted");
                exit;
                
            } catch (PDOException $e) {
                $db->rollBack();
                $message = "Error deleting account: " . $e->getMessage();
                $messageType = "error";
            }
        } else {
            $message = "Please type 'DELETE MY ACCOUNT' exactly to confirm deletion.";
            $messageType = "error";
        }
    }
}

// Get recent login attempts for security section
$recent_logins = $auth->getRecentLoginAttempts(5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Calendar Scheduling</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(-45deg, #0c0c0c, #1a1a2e, #16213e, #0f3460);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            color: white;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Navigation Bar Styles */
        .navbar {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .nav-brand {
            font-size: 1.5em;
            font-weight: 700;
            background: linear-gradient(45deg, #00f2fe, #4facfe);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-container {
            display: flex;
            align-items: center;
            gap: 30px;
            flex: 1;
            justify-content: space-between;
        }

        .nav-search {
            flex: 1;
            max-width: 400px;
            margin: 0 20px;
            position: relative;
        }

        .search-container {
            position: relative;
            width: 100%;
        }

        .search-input {
            width: 100%;
            padding: 12px 45px 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #00f2fe;
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        .search-input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .search-btn {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(45deg, #00f2fe, #4facfe);
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .search-btn:hover {
            transform: translateY(-50%) scale(1.1);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.5);
        }

        .nav-menu {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 20px;
            transition: all 0.3s ease;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link:hover {
            color: #00f2fe;
            background: rgba(0, 242, 254, 0.1);
            transform: translateY(-2px);
        }

        .nav-link.active {
            color: #00f2fe;
            background: rgba(0, 242, 254, 0.15);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.2);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout-btn {
            background: linear-gradient(45deg, #00f2fe, #4facfe);
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            transition: transform 0.3s ease;
            font-weight: 500;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 242, 254, 0.4);
        }

        .settings-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 30px;
        }

        @media (max-width: 968px) {
            .settings-container {
                grid-template-columns: 1fr;
            }
        }

        .settings-sidebar {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 25px;
            height: fit-content;
            animation: slideUp 0.5s ease;
        }

        .settings-nav {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .settings-nav-item {
            padding: 15px 20px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
        }

        .settings-nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(5px);
        }

        .settings-nav-item.active {
            background: rgba(0, 242, 254, 0.15);
            color: #00f2fe;
            border-left: 3px solid #00f2fe;
        }

        .settings-content {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 30px;
            animation: slideUp 0.5s ease 0.1s both;
        }

        .settings-section {
            display: none;
        }

        .settings-section.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        .section-title {
            font-size: 1.8em;
            margin-bottom: 10px;
            color: #00f2fe;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-subtitle {
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 30px;
            font-size: 1em;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            color: white;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #00f2fe;
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #00f2fe;
        }

        .checkbox-group label {
            margin-bottom: 0;
            cursor: pointer;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .btn {
            background: linear-gradient(45deg, #00f2fe, #4facfe);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 242, 254, 0.4);
        }

        .btn-danger {
            background: linear-gradient(45deg, #ff4757, #ff3838);
        }

        .btn-danger:hover {
            box-shadow: 0 10px 20px rgba(255, 71, 87, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            text-align: center;
            animation: fadeIn 0.5s ease;
        }

        .message.success {
            background: rgba(76, 175, 80, 0.2);
            border: 1px solid rgba(76, 175, 80, 0.5);
            color: #4CAF50;
        }

        .message.error {
            background: rgba(244, 67, 54, 0.2);
            border: 1px solid rgba(244, 67, 54, 0.5);
            color: #F44336;
        }

        .message.warning {
            background: rgba(255, 152, 0, 0.2);
            border: 1px solid rgba(255, 152, 0, 0.5);
            color: #FF9800;
        }

        .login-attempts {
            margin-top: 20px;
        }

        .login-attempt {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .login-success {
            border-left: 4px solid #4CAF50;
        }

        .login-failed {
            border-left: 4px solid #F44336;
        }

        .danger-zone {
            background: rgba(244, 67, 54, 0.1);
            border: 1px solid rgba(244, 67, 54, 0.3);
            border-radius: 12px;
            padding: 25px;
            margin-top: 30px;
        }

        .danger-zone h3 {
            color: #F44336;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .theme-preview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .theme-option {
            padding: 15px;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .theme-option:hover {
            transform: translateY(-3px);
        }

        .theme-option.selected {
            border-color: #00f2fe;
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
        }

        .theme-dark {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
        }

        .theme-light {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .theme-blue {
            background: linear-gradient(135deg, #00f2fe, #4facfe);
            color: white;
        }

        .theme-green {
            background: linear-gradient(135deg, #00ff88, #00cc6a);
            color: white;
        }

        .color-options {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .color-option {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .color-option.selected {
            border-color: white;
            transform: scale(1.2);
        }

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: rgba(30, 30, 46, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 10px;
            margin-top: 5px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1001;
            display: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .search-result-item {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-result-item:hover {
            background: rgba(0, 242, 254, 0.1);
        }

        .search-result-item:last-child {
            border-bottom: none;
        }

        .search-setting-title {
            font-weight: 600;
            color: #00f2fe;
            margin-bottom: 5px;
        }

        .search-setting-desc {
            font-size: 0.8em;
            opacity: 0.8;
        }

        .no-results {
            padding: 20px;
            text-align: center;
            opacity: 0.7;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .setting-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            border-left: 4px solid #00f2fe;
        }

        .setting-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.9em;
            margin-bottom: 15px;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }

            .nav-container {
                flex-direction: column;
                gap: 15px;
                width: 100%;
            }

            .nav-search {
                max-width: 100%;
                margin: 10px 0;
                order: 3;
            }

            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }

            .settings-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .settings-sidebar {
                order: 2;
            }

            .settings-content {
                order: 1;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="dashboard.php" class="nav-brand">
                <i class="fas fa-calendar-alt"></i>
                CALENDAR SCHEDULING
            </a>
            
            <div class="nav-search">
                <div class="search-container">
                    <input type="text" class="search-input" id="searchInput" placeholder="Search settings...">
                    <button class="search-btn" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                    <div class="search-results" id="searchResults"></div>
                </div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
                <a href="calendar.php" class="nav-link">
                    <i class="fas fa-calendar"></i>
                    Calendar
                </a>
                <a href="calendar_profile.php" class="nav-link">
                    <i class="fas fa-user"></i>
                    Profile
                </a>
                <a href="settings.php" class="nav-link active">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </div>

            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</span>
                <form method="POST" action="dashboard.php" style="display: inline;">
                    <button type="submit" name="logout" class="logout-btn">Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="settings-container">
        <!-- Settings Sidebar -->
        <div class="settings-sidebar">
            <div class="settings-nav">
                <a href="#" class="settings-nav-item active" data-section="notifications">
                    <i class="fas fa-bell"></i>
                    Notifications
                </a>
                <a href="#" class="settings-nav-item" data-section="calendar">
                    <i class="fas fa-calendar"></i>
                    Calendar
                </a>
                <a href="#" class="settings-nav-item" data-section="privacy">
                    <i class="fas fa-shield-alt"></i>
                    Privacy
                </a>
                <a href="#" class="settings-nav-item" data-section="appearance">
                    <i class="fas fa-palette"></i>
                    Appearance
                </a>
                <a href="#" class="settings-nav-item" data-section="security">
                    <i class="fas fa-lock"></i>
                    Security
                </a>
                <a href="#" class="settings-nav-item" data-section="account">
                    <i class="fas fa-user-cog"></i>
                    Account
                </a>
            </div>
        </div>

        <!-- Settings Content -->
        <div class="settings-content">
            <?php if ($message): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Notifications Section -->
            <div class="settings-section active" id="notifications">
                <h2 class="section-title">
                    <i class="fas fa-bell"></i>
                    Notification Settings
                </h2>
                <p class="section-subtitle">Manage how and when you receive notifications</p>

                <form method="POST">
                    <div class="setting-card">
                        <h3>Email Notifications</h3>
                        <p class="setting-description">Receive notifications via email</p>
                        <div class="checkbox-group">
                            <input type="checkbox" id="email_notifications" name="email_notifications" value="1" <?php echo (!empty($userProfile['email_notifications']) && $userProfile['email_notifications']) ? 'checked' : ''; ?>>
                            <label for="email_notifications">Enable email notifications</label>
                        </div>
                    </div>

                    <div class="setting-card">
                        <h3>Push Notifications</h3>
                        <p class="setting-description">Receive browser push notifications</p>
                        <div class="checkbox-group">
                            <input type="checkbox" id="push_notifications" name="push_notifications" value="1" <?php echo (!empty($userProfile['push_notifications']) && $userProfile['push_notifications']) ? 'checked' : ''; ?>>
                            <label for="push_notifications">Enable push notifications</label>
                        </div>
                    </div>

                    <div class="setting-card">
                        <h3>Event Reminders</h3>
                        <p class="setting-description">Get reminded before events start</p>
                        <div class="checkbox-group">
                            <input type="checkbox" id="event_reminders" name="event_reminders" value="1" <?php echo (!empty($userProfile['event_reminders']) && $userProfile['event_reminders']) ? 'checked' : ''; ?>>
                            <label for="event_reminders">Enable event reminders</label>
                        </div>
                    </div>

                    <div class="setting-card">
                        <h3>Weekly Digest</h3>
                        <p class="setting-description">Receive a weekly summary of your events</p>
                        <div class="checkbox-group">
                            <input type="checkbox" id="weekly_digest" name="weekly_digest" value="1" <?php echo (!empty($userProfile['weekly_digest']) && $userProfile['weekly_digest']) ? 'checked' : ''; ?>>
                            <label for="weekly_digest">Enable weekly digest</label>
                        </div>
                    </div>

                    <button type="submit" name="update_notifications" class="btn">
                        <i class="fas fa-save"></i> Save Notification Settings
                    </button>
                </form>
            </div>

            <!-- Calendar Section -->
            <div class="settings-section" id="calendar">
                <h2 class="section-title">
                    <i class="fas fa-calendar"></i>
                    Calendar Settings
                </h2>
                <p class="section-subtitle">Customize your calendar view and behavior</p>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="default_view">Default View</label>
                            <select id="default_view" name="default_view" class="form-control">
                                <option value="month" <?php echo (!empty($userProfile['default_view']) && $userProfile['default_view'] === 'month') ? 'selected' : ''; ?>>Month</option>
                                <option value="week" <?php echo (!empty($userProfile['default_view']) && $userProfile['default_view'] === 'week') ? 'selected' : ''; ?>>Week</option>
                                <option value="day" <?php echo (!empty($userProfile['default_view']) && $userProfile['default_view'] === 'day') ? 'selected' : ''; ?>>Day</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="start_week_on">Start Week On</label>
                            <select id="start_week_on" name="start_week_on" class="form-control">
                                <option value="sunday" <?php echo (!empty($userProfile['start_week_on']) && $userProfile['start_week_on'] === 'sunday') ? 'selected' : ''; ?>>Sunday</option>
                                <option value="monday" <?php echo (!empty($userProfile['start_week_on']) && $userProfile['start_week_on'] === 'monday') ? 'selected' : ''; ?>>Monday</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="time_format">Time Format</label>
                            <select id="time_format" name="time_format" class="form-control">
                                <option value="12" <?php echo (!empty($userProfile['time_format']) && $userProfile['time_format'] === '12') ? 'selected' : ''; ?>>12-hour (AM/PM)</option>
                                <option value="24" <?php echo (!empty($userProfile['time_format']) && $userProfile['time_format'] === '24') ? 'selected' : ''; ?>>24-hour</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="timezone">Timezone</label>
                            <select id="timezone" name="timezone" class="form-control">
                                <option value="UTC" <?php echo (!empty($userProfile['timezone']) && $userProfile['timezone'] === 'UTC') ? 'selected' : ''; ?>>UTC</option>
                                <option value="America/New_York" <?php echo (!empty($userProfile['timezone']) && $userProfile['timezone'] === 'America/New_York') ? 'selected' : ''; ?>>Eastern Time</option>
                                <option value="America/Chicago" <?php echo (!empty($userProfile['timezone']) && $userProfile['timezone'] === 'America/Chicago') ? 'selected' : ''; ?>>Central Time</option>
                                <option value="America/Denver" <?php echo (!empty($userProfile['timezone']) && $userProfile['timezone'] === 'America/Denver') ? 'selected' : ''; ?>>Mountain Time</option>
                                <option value="America/Los_Angeles" <?php echo (!empty($userProfile['timezone']) && $userProfile['timezone'] === 'America/Los_Angeles') ? 'selected' : ''; ?>>Pacific Time</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" name="update_calendar" class="btn">
                        <i class="fas fa-save"></i> Save Calendar Settings
                    </button>
                </form>
            </div>

            <!-- Privacy Section -->
            <div class="settings-section" id="privacy">
                <h2 class="section-title">
                    <i class="fas fa-shield-alt"></i>
                    Privacy Settings
                </h2>
                <p class="section-subtitle">Control your privacy and visibility</p>

                <form method="POST">
                    <div class="form-group">
                        <label for="profile_visibility">Profile Visibility</label>
                        <select id="profile_visibility" name="profile_visibility" class="form-control">
                            <option value="public" <?php echo (!empty($userProfile['profile_visibility']) && $userProfile['profile_visibility'] === 'public') ? 'selected' : ''; ?>>Public</option>
                            <option value="private" <?php echo (!empty($userProfile['profile_visibility']) && $userProfile['profile_visibility'] === 'private') ? 'selected' : ''; ?>>Private</option>
                            <option value="contacts" <?php echo (!empty($userProfile['profile_visibility']) && $userProfile['profile_visibility'] === 'contacts') ? 'selected' : ''; ?>>Contacts Only</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="event_visibility">Event Visibility</label>
                        <select id="event_visibility" name="event_visibility" class="form-control">
                            <option value="public" <?php echo (!empty($userProfile['event_visibility']) && $userProfile['event_visibility'] === 'public') ? 'selected' : ''; ?>>Public</option>
                            <option value="private" <?php echo (!empty($userProfile['event_visibility']) && $userProfile['event_visibility'] === 'private') ? 'selected' : ''; ?>>Private</option>
                            <option value="invite" <?php echo (!empty($userProfile['event_visibility']) && $userProfile['event_visibility'] === 'invite') ? 'selected' : ''; ?>>Invite Only</option>
                        </select>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="allow_event_invites" name="allow_event_invites" value="1" <?php echo (!empty($userProfile['allow_event_invites']) && $userProfile['allow_event_invites']) ? 'checked' : ''; ?>>
                        <label for="allow_event_invites">Allow event invitations from other users</label>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="show_in_search" name="show_in_search" value="1" <?php echo (!empty($userProfile['show_in_search']) && $userProfile['show_in_search']) ? 'checked' : ''; ?>>
                        <label for="show_in_search">Show my profile in search results</label>
                    </div>

                    <button type="submit" name="update_privacy" class="btn">
                        <i class="fas fa-save"></i> Save Privacy Settings
                    </button>
                </form>
            </div>

            <!-- Appearance Section -->
            <div class="settings-section" id="appearance">
                <h2 class="section-title">
                    <i class="fas fa-palette"></i>
                    Appearance Settings
                </h2>
                <p class="section-subtitle">Customize the look and feel of your calendar</p>

                <form method="POST">
                    <div class="form-group">
                        <label for="theme">Theme</label>
                        <select id="theme" name="theme" class="form-control">
                            <option value="dark" <?php echo (!empty($userProfile['theme']) && $userProfile['theme'] === 'dark') ? 'selected' : ''; ?>>Dark</option>
                            <option value="light" <?php echo (!empty($userProfile['theme']) && $userProfile['theme'] === 'light') ? 'selected' : ''; ?>>Light</option>
                            <option value="blue" <?php echo (!empty($userProfile['theme']) && $userProfile['theme'] === 'blue') ? 'selected' : ''; ?>>Blue</option>
                            <option value="green" <?php echo (!empty($userProfile['theme']) && $userProfile['theme'] === 'green') ? 'selected' : ''; ?>>Green</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="accent_color">Accent Color</label>
                        <select id="accent_color" name="accent_color" class="form-control">
                            <option value="#00f2fe" <?php echo (!empty($userProfile['accent_color']) && $userProfile['accent_color'] === '#00f2fe') ? 'selected' : ''; ?>>Blue</option>
                            <option value="#4facfe" <?php echo (!empty($userProfile['accent_color']) && $userProfile['accent_color'] === '#4facfe') ? 'selected' : ''; ?>>Light Blue</option>
                            <option value="#00ff88" <?php echo (!empty($userProfile['accent_color']) && $userProfile['accent_color'] === '#00ff88') ? 'selected' : ''; ?>>Green</option>
                            <option value="#ff6b6b" <?php echo (!empty($userProfile['accent_color']) && $userProfile['accent_color'] === '#ff6b6b') ? 'selected' : ''; ?>>Red</option>
                            <option value="#ffd93d" <?php echo (!empty($userProfile['accent_color']) && $userProfile['accent_color'] === '#ffd93d') ? 'selected' : ''; ?>>Yellow</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="font_size">Font Size</label>
                        <select id="font_size" name="font_size" class="form-control">
                            <option value="small" <?php echo (!empty($userProfile['font_size']) && $userProfile['font_size'] === 'small') ? 'selected' : ''; ?>>Small</option>
                            <option value="medium" <?php echo (!empty($userProfile['font_size']) && $userProfile['font_size'] === 'medium') ? 'selected' : ''; ?>>Medium</option>
                            <option value="large" <?php echo (!empty($userProfile['font_size']) && $userProfile['font_size'] === 'large') ? 'selected' : ''; ?>>Large</option>
                        </select>
                    </div>

                    <div class="checkbox-group">
                        <input type="checkbox" id="animations" name="animations" value="1" <?php echo (!empty($userProfile['animations']) && $userProfile['animations']) ? 'checked' : ''; ?>>
                        <label for="animations">Enable animations</label>
                    </div>

                    <button type="submit" name="update_theme" class="btn">
                        <i class="fas fa-save"></i> Save Appearance Settings
                    </button>
                </form>
            </div>

            <!-- Security Section -->
            <div class="settings-section" id="security">
                <h2 class="section-title">
                    <i class="fas fa-lock"></i>
                    Security Settings
                </h2>
                <p class="section-subtitle">Manage your account security and login activity</p>

                <div class="setting-card">
                    <h3>Recent Login Activity</h3>
                    <p class="setting-description">Monitor your account access</p>
                    
                    <div class="login-attempts">
                        <?php if (!empty($recent_logins)): ?>
                            <?php foreach ($recent_logins as $attempt): ?>
                                <div class="login-attempt <?php echo $attempt['success'] ? 'login-success' : 'login-failed'; ?>">
                                    <div>
                                        <strong><?php echo htmlspecialchars($attempt['ip_address']); ?></strong>
                                        <div style="font-size: 0.8em; opacity: 0.8;">
                                            <?php echo date('M j, Y g:i A', strtotime($attempt['attempt_time'])); ?>
                                        </div>
                                    </div>
                                    <div>
                                        <?php if ($attempt['success']): ?>
                                            <span style="color: #4CAF50;">Successful</span>
                                        <?php else: ?>
                                            <span style="color: #F44336;">Failed</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; opacity: 0.7;">No recent login attempts found.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="setting-card">
                    <h3>Change Password</h3>
                    <p class="setting-description">Update your password regularly for better security</p>
                    <a href="change_password.php" class="btn">
                        <i class="fas fa-key"></i> Change Password
                    </a>
                </div>
            </div>

            <!-- Account Section -->
            <div class="settings-section" id="account">
                <h2 class="section-title">
                    <i class="fas fa-user-cog"></i>
                    Account Settings
                </h2>
                <p class="section-subtitle">Manage your account information and preferences</p>

                <div class="setting-card">
                    <h3>Account Information</h3>
                    <p class="setting-description">Your basic account details</p>
                    
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" readonly>
                    </div>
                </div>

                <div class="danger-zone">
                    <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
                    <p class="setting-description">Permanently delete your account and all associated data</p>
                    
                    <form method="POST" onsubmit="return confirmAccountDeletion();">
                        <div class="form-group">
                            <label for="confirm_text">Type "DELETE MY ACCOUNT" to confirm</label>
                            <input type="text" id="confirm_text" name="confirm_text" class="form-control" placeholder="DELETE MY ACCOUNT" required>
                        </div>
                        
                        <button type="submit" name="delete_account" class="btn btn-danger">
                            <i class="fas fa-trash-alt"></i> Delete Account Permanently
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Settings navigation
        document.addEventListener('DOMContentLoaded', function() {
            const navItems = document.querySelectorAll('.settings-nav-item');
            const sections = document.querySelectorAll('.settings-section');

            navItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Remove active class from all items and sections
                    navItems.forEach(nav => nav.classList.remove('active'));
                    sections.forEach(section => section.classList.remove('active'));
                    
                    // Add active class to clicked item
                    this.classList.add('active');
                    
                    // Show corresponding section
                    const sectionId = this.getAttribute('data-section');
                    document.getElementById(sectionId).classList.add('active');
                });
            });

            // Search functionality
            const searchInput = document.getElementById('searchInput');
            const searchResults = document.getElementById('searchResults');
            const searchBtn = document.getElementById('searchBtn');

            // Define searchable settings
            const searchableSettings = [
                {
                    title: 'Email Notifications',
                    description: 'Receive notifications via email',
                    section: 'notifications',
                    keywords: ['email', 'notification', 'notifications']
                },
                {
                    title: 'Push Notifications',
                    description: 'Receive browser push notifications',
                    section: 'notifications',
                    keywords: ['push', 'notification', 'notifications']
                },
                {
                    title: 'Event Reminders',
                    description: 'Get reminded before events start',
                    section: 'notifications',
                    keywords: ['event', 'reminder', 'reminders']
                },
                {
                    title: 'Weekly Digest',
                    description: 'Receive a weekly summary of your events',
                    section: 'notifications',
                    keywords: ['weekly', 'digest', 'summary']
                },
                {
                    title: 'Default Calendar View',
                    description: 'Set your preferred calendar view',
                    section: 'calendar',
                    keywords: ['default', 'view', 'calendar', 'month', 'week', 'day']
                },
                {
                    title: 'Start Week On',
                    description: 'Choose which day starts your week',
                    section: 'calendar',
                    keywords: ['start', 'week', 'sunday', 'monday']
                },
                {
                    title: 'Time Format',
                    description: 'Choose between 12-hour and 24-hour format',
                    section: 'calendar',
                    keywords: ['time', 'format', '12-hour', '24-hour', 'am', 'pm']
                },
                {
                    title: 'Timezone',
                    description: 'Set your preferred timezone',
                    section: 'calendar',
                    keywords: ['timezone', 'time', 'zone', 'utc', 'eastern', 'central']
                },
                {
                    title: 'Profile Visibility',
                    description: 'Control who can see your profile',
                    section: 'privacy',
                    keywords: ['profile', 'visibility', 'public', 'private']
                },
                {
                    title: 'Event Visibility',
                    description: 'Control who can see your events',
                    section: 'privacy',
                    keywords: ['event', 'visibility', 'public', 'private', 'invite']
                },
                {
                    title: 'Event Invitations',
                    description: 'Allow event invitations from other users',
                    section: 'privacy',
                    keywords: ['event', 'invitation', 'invite', 'allow']
                },
                {
                    title: 'Search Visibility',
                    description: 'Show your profile in search results',
                    section: 'privacy',
                    keywords: ['search', 'visibility', 'profile', 'show']
                },
                {
                    title: 'Theme',
                    description: 'Choose your preferred theme',
                    section: 'appearance',
                    keywords: ['theme', 'dark', 'light', 'blue', 'green']
                },
                {
                    title: 'Accent Color',
                    description: 'Choose your accent color',
                    section: 'appearance',
                    keywords: ['accent', 'color', 'blue', 'green', 'red', 'yellow']
                },
                {
                    title: 'Font Size',
                    description: 'Adjust the font size',
                    section: 'appearance',
                    keywords: ['font', 'size', 'small', 'medium', 'large']
                },
                {
                    title: 'Animations',
                    description: 'Enable or disable animations',
                    section: 'appearance',
                    keywords: ['animation', 'animations', 'enable', 'disable']
                },
                {
                    title: 'Login Activity',
                    description: 'View recent login attempts',
                    section: 'security',
                    keywords: ['login', 'activity', 'security', 'attempts']
                },
                {
                    title: 'Change Password',
                    description: 'Update your password',
                    section: 'security',
                    keywords: ['change', 'password', 'security', 'update']
                },
                {
                    title: 'Account Information',
                    description: 'View your account details',
                    section: 'account',
                    keywords: ['account', 'information', 'details', 'username', 'email']
                },
                {
                    title: 'Delete Account',
                    description: 'Permanently delete your account',
                    section: 'account',
                    keywords: ['delete', 'account', 'permanent', 'danger']
                }
            ];

            function performSearch(query) {
                const results = searchableSettings.filter(setting => {
                    const searchText = (setting.title + ' ' + setting.description + ' ' + setting.keywords.join(' ')).toLowerCase();
                    return searchText.includes(query.toLowerCase());
                });

                displayResults(results);
            }

            function displayResults(results) {
                searchResults.innerHTML = '';
                
                if (results.length === 0) {
                    searchResults.innerHTML = '<div class="no-results">No settings found</div>';
                    searchResults.style.display = 'block';
                    return;
                }

                results.forEach(result => {
                    const resultItem = document.createElement('div');
                    resultItem.className = 'search-result-item';
                    resultItem.innerHTML = `
                        <div class="search-setting-title">${result.title}</div>
                        <div class="search-setting-desc">${result.description}</div>
                    `;
                    
                    resultItem.addEventListener('click', function() {
                        // Navigate to the section
                        navItems.forEach(nav => nav.classList.remove('active'));
                        sections.forEach(section => section.classList.remove('active'));
                        
                        const targetNav = document.querySelector(`[data-section="${result.section}"]`);
                        const targetSection = document.getElementById(result.section);
                        
                        if (targetNav && targetSection) {
                            targetNav.classList.add('active');
                            targetSection.classList.add('active');
                        }
                        
                        searchInput.value = '';
                        searchResults.style.display = 'none';
                    });
                    
                    searchResults.appendChild(resultItem);
                });
                
                searchResults.style.display = 'block';
            }

            searchInput.addEventListener('input', function() {
                const query = this.value.trim();
                
                if (query.length === 0) {
                    searchResults.style.display = 'none';
                    return;
                }
                
                if (query.length < 2) {
                    searchResults.innerHTML = '<div class="no-results">Type at least 2 characters</div>';
                    searchResults.style.display = 'block';
                    return;
                }
                
                performSearch(query);
            });

            searchBtn.addEventListener('click', function() {
                const query = searchInput.value.trim();
                
                if (query.length >= 2) {
                    performSearch(query);
                }
            });

            // Close search results when clicking outside
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target) && !searchBtn.contains(e.target)) {
                    searchResults.style.display = 'none';
                }
            });

            // Handle Enter key in search
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    const query = this.value.trim();
                    if (query.length >= 2) {
                        performSearch(query);
                    }
                }
            });
        });

        function confirmAccountDeletion() {
            const confirmText = document.getElementById('confirm_text').value;
            if (confirmText !== 'DELETE MY ACCOUNT') {
                alert('Please type "DELETE MY ACCOUNT" exactly to confirm deletion.');
                return false;
            }
            return confirm('Are you absolutely sure? This will permanently delete your account and all your data. This action cannot be undone.');
        }
    </script>
</body>
</html>