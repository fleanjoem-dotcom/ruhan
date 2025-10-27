<?php
// calendar_profile.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header("Location: ../admin/loginform.php");
    exit;
}

// Get user profile data
$user_id = $_SESSION['user_id'];
$sql = "SELECT up.*, u.username, u.email, u.full_name, u.user_type, u.organization_name, u.department_name, u.faculty_position, u.created_at 
        FROM user_profiles up 
        LEFT JOIN users u ON up.user_id = u.id 
        WHERE up.user_id = :user_id";
$stmt = $db->prepare($sql);
$stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);

try {
    $stmt->execute();
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        // Create profile if it doesn't exist
        $auth->createUserProfile($user_id);
        
        // Reload profile
        $stmt->execute();
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // If still no profile, fall back to users table only
    if (!$profile) {
        $sql = "SELECT username, email, full_name, user_type, organization_name, department_name, faculty_position, created_at 
                FROM users 
                WHERE id = :user_id";
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // If no profile data at all, set defaults to avoid warnings
    if (!$profile) {
        $profile = [
            'username' => 'Unknown',
            'full_name' => 'Unknown',
            'email' => 'Unknown',
            'user_type' => 'Unknown',
            'created_at' => date('Y-m-d H:i:s'),
            'organization_name' => null,
            'department_name' => null,
            'faculty_position' => null
        ];
        error_log("No profile found for user_id: $user_id");
    }
} catch (PDOException $e) {
    error_log("Error fetching profile for user_id $user_id: " . $e->getMessage());
    $profile = [
        'username' => 'Error',
        'full_name' => 'Error',
        'email' => 'Error',
        'user_type' => 'Error',
        'created_at' => date('Y-m-d H:i:s'),
        'organization_name' => null,
        'department_name' => null,
        'faculty_position' => null
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile | Calendar System</title>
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
            padding: 20px;
            overflow-x: hidden;
            position: relative;
        }

        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        /* Falling Calendar Numbers Background */
        .calendar-fall {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            opacity: 0.1;
        }

        .calendar-digit {
            position: absolute;
            color: rgba(0, 242, 254, 0.3);
            font-family: 'Courier New', monospace;
            font-size: 18px;
            font-weight: bold;
            animation: digitFall linear infinite;
            text-shadow: 0 0 8px rgba(0, 242, 254, 0.5);
            user-select: none;
        }

        @keyframes digitFall {
            0% {
                transform: translateY(-100px) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 0.6;
            }
            90% {
                opacity: 0.6;
            }
            100% {
                transform: translateY(100vh) rotate(360deg);
                opacity: 0;
            }
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            background: rgba(18, 18, 18, 0.85);
            backdrop-filter: blur(20px) saturate(180%);
            border-radius: 25px;
            padding: 40px;
            box-shadow: 
                0 25px 45px rgba(0, 0, 0, 0.6),
                0 0 50px rgba(0, 242, 254, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(0, 242, 254, 0.2);
            position: relative;
            overflow: hidden;
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 242, 254, 0.1), transparent);
            animation: scanner 4s linear infinite;
        }

        @keyframes scanner {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        /* Back Button Styles - MOVED TO TOP LEFT */
        .back-button {
            margin-bottom: 30px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: linear-gradient(135deg, rgba(0, 242, 254, 0.1), rgba(79, 172, 254, 0.1));
            color: #00f2fe;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            border: 1px solid rgba(0, 242, 254, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .back-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 242, 254, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .back-btn:hover::before {
            left: 100%;
        }

        .back-btn:hover {
            background: linear-gradient(135deg, rgba(0, 242, 254, 0.2), rgba(79, 172, 254, 0.2));
            transform: translateY(-2px);
            box-shadow: 
                0 5px 15px rgba(0, 242, 254, 0.3),
                0 0 20px rgba(0, 242, 254, 0.1);
            border-color: rgba(0, 242, 254, 0.5);
        }

        .profile-header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            padding-bottom: 20px;
        }

        .profile-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 25%;
            width: 50%;
            height: 2px;
            background: linear-gradient(90deg, transparent, #00f2fe, transparent);
            animation: pulseGlow 2s ease-in-out infinite;
        }

        @keyframes pulseGlow {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        .profile-header h1 {
            font-size: 3em;
            font-weight: 300;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #00f2fe, #4facfe, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 30px rgba(0, 242, 254, 0.3);
        }

        .user-badge {
            display: inline-block;
            padding: 8px 20px;
            background: linear-gradient(45deg, #ff4da6, #ff6b9c);
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            box-shadow: 0 5px 15px rgba(255, 77, 166, 0.3);
            transform: translateY(0);
            transition: all 0.3s ease;
        }

        .user-badge:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 77, 166, 0.4);
        }

        .profile-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.05);
            padding: 25px;
            border-radius: 15px;
            border: 1px solid rgba(0, 242, 254, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .info-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 242, 254, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .info-card:hover::before {
            left: 100%;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 
                0 10px 25px rgba(0, 0, 0, 0.3),
                0 0 20px rgba(0, 242, 254, 0.2);
            border-color: rgba(0, 242, 254, 0.4);
        }

        .info-card h3 {
            color: #00f2fe;
            margin-bottom: 20px;
            font-size: 1.3em;
            font-weight: 600;
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.3);
            border-bottom: 1px solid rgba(0, 242, 254, 0.3);
            padding-bottom: 10px;
        }

        .info-card p {
            margin-bottom: 12px;
            font-size: 1em;
            line-height: 1.5;
            display: flex;
            justify-content: space-between;
        }

        .info-card strong {
            color: #4facfe;
            min-width: 120px;
        }

        .info-card span {
            color: #ffffff;
            text-align: right;
            flex: 1;
        }

        .error-message {
            background: linear-gradient(135deg, #ff4757, #ff3838);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(255, 71, 87, 0.3);
            animation: errorPulse 2s ease-in-out infinite;
        }

        @keyframes errorPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        /* Tech corners */
        .tech-corner {
            position: absolute;
            width: 20px;
            height: 20px;
            border: 2px solid #00f2fe;
            opacity: 0.7;
        }

        .tech-corner-tl {
            top: 15px;
            left: 15px;
            border-right: none;
            border-bottom: none;
        }

        .tech-corner-tr {
            top: 15px;
            right: 15px;
            border-left: none;
            border-bottom: none;
        }

        .tech-corner-bl {
            bottom: 15px;
            left: 15px;
            border-right: none;
            border-top: none;
        }

        .tech-corner-br {
            bottom: 15px;
            right: 15px;
            border-left: none;
            border-top: none;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .profile-info {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .container {
                margin: 20px auto;
                padding: 25px;
            }
            
            .profile-header h1 {
                font-size: 2.2em;
            }
            
            .info-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Falling Calendar Numbers Background -->
    <div class="calendar-fall" id="calendarFall"></div>
    
    <div class="container">
        <div class="tech-corner tech-corner-tl"></div>
        <div class="tech-corner tech-corner-tr"></div>
        <div class="tech-corner tech-corner-bl"></div>
        <div class="tech-corner tech-corner-br"></div>
        
        <!-- Back Button - MOVED TO TOP LEFT -->
        <div class="back-button">
            <a href="calendar.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Calendar
            </a>
        </div>
        
        <?php if ($profile['username'] === 'Error'): ?>
            <div class="error-message">Unable to load profile data. Please contact support.</div>
        <?php endif; ?>
        
        <div class="profile-header">
            <h1>User Profile</h1>
            <div class="user-badge"><?php echo htmlspecialchars($profile['user_type'] ?? 'Unknown'); ?></div>
        </div>
        
        <div class="profile-info">
            <div class="info-card">
                <h3>Basic Information</h3>
                <p><strong>Username:</strong> <span><?php echo htmlspecialchars($profile['username'] ?? 'N/A'); ?></span></p>
                <p><strong>Full Name:</strong> <span><?php echo htmlspecialchars($profile['full_name'] ?? 'N/A'); ?></span></p>
                <p><strong>Email:</strong> <span><?php echo htmlspecialchars($profile['email'] ?? 'N/A'); ?></span></p>
                <p><strong>User Type:</strong> <span><?php echo htmlspecialchars($profile['user_type'] ?? 'N/A'); ?></span></p>
            </div>
            
            <div class="info-card">
                <h3>Additional Information</h3>
                <?php if (isset($profile['organization_name']) && $profile['organization_name']): ?>
                    <p><strong>Organization:</strong> <span><?php echo htmlspecialchars($profile['organization_name']); ?></span></p>
                <?php endif; ?>
                <?php if (isset($profile['department_name']) && $profile['department_name']): ?>
                    <p><strong>Department:</strong> <span><?php echo htmlspecialchars($profile['department_name']); ?></span></p>
                <?php endif; ?>
                <?php if (isset($profile['faculty_position']) && $profile['faculty_position']): ?>
                    <p><strong>Position:</strong> <span><?php echo htmlspecialchars($profile['faculty_position']); ?></span></p>
                <?php endif; ?>
                <p><strong>Member Since:</strong> <span><?php echo isset($profile['created_at']) ? date('F j, Y', strtotime($profile['created_at'])) : 'N/A'; ?></span></p>
            </div>
        </div>
    </div>

    <script>
        // Create falling calendar numbers
        function createFallingNumbers() {
            const container = document.getElementById('calendarFall');
            const numbers = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', 
                           '16', '17', '18', '19', '20', '21', '22', '23', '24', '25', '26', '27', '28', '29', '30', '31'];
            
            // Create 40 falling numbers (not too many)
            for (let i = 0; i < 40; i++) {
                const digit = document.createElement('div');
                digit.className = 'calendar-digit';
                digit.textContent = numbers[Math.floor(Math.random() * numbers.length)];
                
                // Random properties for variety
                const left = Math.random() * 100;
                const animationDuration = Math.random() * 20 + 10; // 10-30 seconds
                const animationDelay = Math.random() * 15;
                const fontSize = Math.random() * 8 + 14; // 14-22px
                const opacity = Math.random() * 0.3 + 0.1; // 0.1-0.4 opacity
                
                digit.style.left = `${left}%`;
                digit.style.animationDuration = `${animationDuration}s`;
                digit.style.animationDelay = `${animationDelay}s`;
                digit.style.fontSize = `${fontSize}px`;
                digit.style.opacity = opacity;
                
                container.appendChild(digit);
            }
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', function() {
            createFallingNumbers();
        });
    </script>

    <!-- Font Awesome for the arrow icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>