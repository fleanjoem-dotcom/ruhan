<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if(!$auth->isLoggedIn()) {
    header("Location: calendar_loginform.php");
    exit;
}

$user = $auth->getUserInfo();

// Handle logout
if(isset($_POST['logout'])) {
    $auth->logout();
    header("Location: calendarloginform.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Calendar Explore your Activities</title>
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
            background: linear-gradient(45deg, #ff4da6, #ff6b9c);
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
            border-color: #ff4da6;
            box-shadow: 0 0 20px rgba(255, 77, 166, 0.3);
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
            background: linear-gradient(45deg, #ff4da6, #ff6b9c);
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
            box-shadow: 0 0 15px rgba(255, 77, 166, 0.5);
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
            color: #ff4da6;
            background: rgba(255, 77, 166, 0.1);
            transform: translateY(-2px);
        }

        .nav-link.active {
            color: #ff4da6;
            background: rgba(255, 77, 166, 0.15);
            box-shadow: 0 0 15px rgba(255, 77, 166, 0.2);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout-btn {
            background: linear-gradient(45deg, #ff4da6, #ff6b9c);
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
            box-shadow: 0 5px 15px rgba(255, 77, 166, 0.4);
        }

        .dashboard-content {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 50px;
            animation: fadeIn 1s ease;
        }

        .welcome-section h1 {
            font-size: 3em;
            margin-bottom: 20px;
            background: linear-gradient(45deg, #ff4da6, #ff6b9c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: glow 2s ease-in-out infinite alternate;
        }

        @keyframes glow {
            from { text-shadow: 0 0 20px rgba(255, 77, 166, 0.5); }
            to { text-shadow: 0 0 30px rgba(255, 77, 166, 0.8); }
        }

        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }

        .feature-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            animation: slideUp 0.5s ease;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .feature-icon {
            font-size: 3em;
            margin-bottom: 20px;
        }

        /* Calendar Button Styles */
        .calendar-section {
            text-align: center;
            margin-top: 50px;
            animation: fadeIn 1s ease 0.5s both;
        }

        .calendar-btn {
            background: linear-gradient(45deg, #00f2fe, #4facfe);
            border: none;
            color: white;
            padding: 20px 40px;
            font-size: 1.2em;
            font-weight: 600;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
            box-shadow: 0 10px 30px rgba(0, 242, 254, 0.3);
            position: relative;
            overflow: hidden;
        }

        .calendar-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .calendar-btn:hover::before {
            left: 100%;
        }

        .calendar-btn:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: 0 20px 40px rgba(0, 242, 254, 0.5);
        }

        .calendar-btn i {
            font-size: 1.5em;
        }

        /* Search Results Styles */
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: rgba(30, 30, 46, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 77, 166, 0.3);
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
            background: rgba(255, 77, 166, 0.1);
        }

        .search-result-item:last-child {
            border-bottom: none;
        }

        .search-event-title {
            font-weight: 600;
            color: #ff4da6;
            margin-bottom: 5px;
        }

        .search-event-date {
            font-size: 0.8em;
            opacity: 0.8;
        }

        .no-results {
            padding: 20px;
            text-align: center;
            opacity: 0.7;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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

            .welcome-section h1 {
                font-size: 2em;
            }

            .calendar-btn {
                padding: 15px 30px;
                font-size: 1.1em;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="dashboard.php" class="nav-brand">
                <i class="fas fa-calendar-alt"></i>
                CALENDAR<br>
                SCHEDULING
            </a>
            
            <div class="nav-search">
                <div class="search-container">
                    <input type="text" class="search-input" id="searchInput" placeholder="Search events...">
                    <button class="search-btn" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                    <div class="search-results" id="searchResults"></div>
                </div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-home"></i>
                    Dashboard
                </a>
                <a href="calendar.php" class="nav-link">
                    <i class="fas fa-calendar"></i>
                    Calendar
                </a>
                <a href="task.php" class="nav-link">
                    <i class="fas fa-tasks"></i>
                    Tasks
                </a>
            
                <a href="settings.php" class="nav-link">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </div>

            <div class="user-info">
    <span>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>!</span>
    <form method="POST" style="display: inline;">
        <button type="submit" name="logout" class="logout-btn"> </i>Logout</button>
    </form>
</div>
        </div>
    </nav>

    <div class="dashboard-content">
        <div class="welcome-section">
            <h1>Welcome to the Calendar World</h1>
            <p>You have successfully entered the magical world of Calendar</p>
        </div>

        <div class="features">
            <div class="feature-card" style="animation-delay: 0.1s">
                <div class="feature-icon">🎬</div>
                <h3>Schedule your Program</h3>
                <p>Calendar scheduling will help you to organize your events, programs, activities and other matters</p>
            </div>
            
            <div class="feature-card" style="animation-delay: 0.2s">
                <div class="feature-icon">⚡</div>
                <h3>Lightning Fast</h3>
                <p>Plan and Schedule your events in advance with our intuitive interface</p>
            </div>
            
            <div class="feature-card" style="animation-delay: 0.3s">
                <div class="feature-icon">🔒</div>
                <h3>Secure</h3>
                <p>Your data is protected with industry-standard security measures</p>
            </div>
        </div>

        <!-- Calendar Button Section -->
        <div class="calendar-section">
            <a href="calendar.php" class="calendar-btn">
                <i class="fas fa-calendar-plus"></i>
                Go to Calendar
            </a>
        </div>
    </div>

    <script>
        // Add interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.feature-card');
            
            cards.forEach((card, index) => {
                card.style.animationDelay = (index * 0.1) + 's';
            });

            // Add cursor follower effect
            document.addEventListener('mousemove', function(e) {
                const cards = document.querySelectorAll('.feature-card');
                cards.forEach(card => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    
                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);
                });
            });

            // Add ripple effect to calendar button
            const calendarBtn = document.querySelector('.calendar-btn');
            calendarBtn.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Create ripple effect
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;
                
                ripple.style.cssText = `
                    position: absolute;
                    border-radius: 50%;
                    background: rgba(255, 255, 255, 0.6);
                    transform: scale(0);
                    animation: ripple 0.6s linear;
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                `;
                
                this.appendChild(ripple);
                
                // Navigate after animation
                setTimeout(() => {
                    window.location.href = this.href;
                }, 300);
            });

            // Search functionality
            const searchInput = document.getElementById('searchInput');
            const searchBtn = document.getElementById('searchBtn');
            const searchResults = document.getElementById('searchResults');

            // Handle search input
            searchInput.addEventListener('input', handleSearch);
            searchBtn.addEventListener('click', performSearch);
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });

            function handleSearch() {
                const query = searchInput.value.trim();
                if (query.length > 2) {
                    performSearch();
                } else {
                    searchResults.style.display = 'none';
                }
            }

            function performSearch() {
                const query = searchInput.value.trim();
                if (!query) {
                    searchResults.style.display = 'none';
                    return;
                }
                
                // Simulate search results (in a real app, this would be an API call)
                const mockResults = [
                    { id: 1, title: 'Team Meeting', event_date: '2024-01-15', start_time: '10:00' },
                    { id: 2, title: 'Project Deadline', event_date: '2024-01-20', start_time: '14:00' },
                    { id: 3, title: 'Client Call', event_date: '2024-01-25', start_time: '11:30' }
                ];

                const filteredResults = mockResults.filter(event => 
                    event.title.toLowerCase().includes(query.toLowerCase())
                );

                displaySearchResults(filteredResults, query);
            }

            function displaySearchResults(results, query) {
                searchResults.innerHTML = '';
                
                if (results.length === 0) {
                    searchResults.innerHTML = '<div class="no-results">No events found for "' + query + '"</div>';
                } else {
                    results.forEach(event => {
                        const resultItem = document.createElement('div');
                        resultItem.className = 'search-result-item';
                        
                        const eventDate = new Date(event.event_date);
                        const formattedDate = eventDate.toLocaleDateString('en-US', {
                            weekday: 'short',
                            month: 'short',
                            day: 'numeric',
                            year: 'numeric'
                        });
                        
                        resultItem.innerHTML = `
                            <div class="search-event-title">${event.title}</div>
                            <div class="search-event-date">${formattedDate} at ${event.start_time}</div>
                        `;
                        
                        resultItem.addEventListener('click', () => {
                            // Redirect to calendar with the search term
                            window.location.href = 'calendar.php?search=' + encodeURIComponent(query);
                        });
                        
                        searchResults.appendChild(resultItem);
                    });
                }
                
                searchResults.style.display = 'block';
            }

            // Close search results when clicking outside
            document.addEventListener('click', (e) => {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.style.display = 'none';
                }
            });

            // Add ripple animation
            const style = document.createElement('style');
            style.textContent = `
                @keyframes ripple {
                    to {
                        transform: scale(4);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>