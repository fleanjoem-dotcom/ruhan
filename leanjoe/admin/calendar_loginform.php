<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$error = '';
$success = '';
$user_type = 'administrator';

if($_POST) {
    if(isset($_POST['register'])) {
        $user_type = $_POST['user_type'];
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $email = trim($_POST['email']);
        $full_name = trim($_POST['full_name']);
        
        // Additional fields based on user type
        $organization_name = isset($_POST['organization_name']) ? trim($_POST['organization_name']) : '';
        $department_name = isset($_POST['department_name']) ? trim($_POST['department_name']) : '';
        $faculty_position = isset($_POST['faculty_position']) ? trim($_POST['faculty_position']) : '';
        
        // Validation
        if(empty($username) || empty($password) || empty($email) || empty($full_name)) {
            $error = "Please fill in all required fields!";
        } elseif($user_type == 'organization' && empty($organization_name)) {
            $error = "Please enter organization name!";
        } elseif($user_type == 'department' && empty($department_name)) {
            $error = "Please enter department name!";
        } elseif($user_type == 'faculty' && empty($faculty_position)) {
            $error = "Please enter faculty position!";
        } else {
            // Register user based on type
            $registration_result = $auth->register(
                $username, 
                $password, 
                $email, 
                $full_name, 
                $user_type,
                $organization_name,
                $department_name,
                $faculty_position
            );
            
            if($registration_result['success']) {
                $success = "Registration successful! You can now login.";
                // Clear form
                $_POST = array();
                $user_type = 'administrator';
            } else {
                $error = $registration_result['message'];
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration | Calendar System</title>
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
            overflow-x: hidden;
            color: white;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .stars {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        .star {
            position: absolute;
            background: white;
            border-radius: 50%;
            animation: twinkle var(--duration) ease-in-out infinite;
        }

        @keyframes twinkle {
            0%, 100% { opacity: 0.2; transform: scale(0.8); }
            50% { opacity: 1; transform: scale(1.2); }
        }

        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            position: relative;
            z-index: 2;
            padding: 20px;
        }

        .register-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 25px 45px rgba(0, 0, 0, 0.5);
            animation: slideUp 1s ease-out;
            position: relative;
            overflow: hidden;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Additional styles assumed from truncated content */
        .form-group {
            margin-bottom: 20px;
        }

        input {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .btn {
            width: 100%;
            padding: 10px;
            background: linear-gradient(45deg, #ff4da6, #ff6b9c);
            border: none;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .user-type-btn {
            padding: 10px;
            margin: 5px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            cursor: pointer;
        }

        .user-type-btn.active {
            background: linear-gradient(45deg, #ff4da6, #ff6b9c);
        }
    </style>
</head>
<body>
    <div id="stars" class="stars"></div>
    <div class="container">
        <div class="register-box">
            <?php if($error): ?>
                <div style="color: red;"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div style="color: green;"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="register" value="1">
                <input type="hidden" id="user_type" name="user_type" value="administrator">

                <!-- User type buttons -->
                <div>
                    <button type="button" class="user-type-btn active" data-type="administrator">Administrator</button>
                    <button type="button" class="user-type-btn" data-type="organization">Organization</button>
                    <button type="button" class="user-type-btn" data-type="department">Department</button>
                    <button type="button" class="user-type-btn" data-type="faculty">Faculty</button>
                </div>

                <div class="form-group">
                    <input type="text" name="username" placeholder="Username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email Address" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <input type="text" name="full_name" placeholder="Full Name" required 
                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>

                <!-- Dynamic fields based on user type -->
                <div id="dynamic-fields"></div>  <!-- Dynamic fields will be added here via JS -->

                <button type="submit" class="btn">CREATE ACCOUNT</button>
            </form>

            <div class="login-link">
                Already have an account? <a href="loginform.php">Login here</a>
            </div>
        </div>
    </div>

    <script>
        // Create stars background
        function createStars() {
            const stars = document.getElementById('stars');
            for(let i = 0; i < 100; i++) {
                const star = document.createElement('div');
                star.className = 'star';
                star.style.left = Math.random() * 100 + 'vw';
                star.style.top = Math.random() * 100 + 'vh';
                star.style.width = Math.random() * 3 + 'px';
                star.style.height = star.style.width;
                star.style.animationDelay = Math.random() * 5 + 's';
                star.style.setProperty('--duration', (Math.random() * 10 + 5) + 's');
                stars.appendChild(star);
            }
        }

        // User type selection
        document.querySelectorAll('.user-type-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const type = this.getAttribute('data-type');
                
                // Update active button
                document.querySelectorAll('.user-type-btn').forEach(b => {
                    b.classList.remove('active');
                });
                this.classList.add('active');
                
                // Update hidden field
                document.getElementById('user_type').value = type;
                
                // Update dynamic fields
                updateDynamicFields(type);
            });
        });

        // Update dynamic fields based on user type
        function updateDynamicFields(type) {
            const dynamicFields = document.getElementById('dynamic-fields');
            let html = '';
            
            switch(type) {
                case 'organization':
                    html = `
                        <div class="form-group dynamic-field">
                            <input type="text" name="organization_name" placeholder="Organization Name" 
                                   value="<?php echo isset($_POST['organization_name']) ? htmlspecialchars($_POST['organization_name']) : ''; ?>">
                        </div>
                    `;
                    break;
                case 'department':
                    html = `
                        <div class="form-group dynamic-field">
                            <input type="text" name="department_name" placeholder="Department Name" 
                                   value="<?php echo isset($_POST['department_name']) ? htmlspecialchars($_POST['department_name']) : ''; ?>">
                        </div>
                    `;
                    break;
                case 'faculty':
                    html = `
                        <div class="form-group dynamic-field">
                            <input type="text" name="faculty_position" placeholder="Faculty Position" 
                                   value="<?php echo isset($_POST['faculty_position']) ? htmlspecialchars($_POST['faculty_position']) : ''; ?>">
                        </div>
                    `;
                    break;
                default:
                    html = '';
            }
            
            dynamicFields.innerHTML = html;
        }

        // Initialize effects
        createStars();
        updateDynamicFields('administrator');  // Initial load
    </script>
</body>
</html>