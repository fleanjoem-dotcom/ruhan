<?php
// calendar.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';

require_once __DIR__ . '/../config/Calendar.php'; 

$database = new Database();
$db = $database->getConnection();
$calendar = new Calendar($db);


// Handle AJAX requests
if(isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch($_POST['action']) {
        case 'get_events':
            $year = $_POST['year'] ?? date('Y');
            $month = $_POST['month'] ?? date('m');
            $events = $calendar->getEventsByMonth($year, $month);
            echo json_encode($events);
            break;
        
        case 'get_date_events':
            $date = $_POST['date'];
            $events = $calendar->getEventsByDate($date);
            echo json_encode($events);
            break;
        
        case 'add_event':
            $data = [
                'title' => $_POST['title'],
                'description' => $_POST['description'],
                'event_date' => $_POST['event_date'],
                'start_time' => $_POST['start_time'],
                'end_time' => $_POST['end_time'],
                'category_id' => $_POST['category_id'],
                'is_all_day' => isset($_POST['is_all_day']) ? 1 : 0,
                'location' => $_POST['location'],
                'priority' => $_POST['priority'],
                'user_id' => $_SESSION['user_id'] ?? 0  // Add user_id from session
            ];
            $result = $calendar->addEvent($data);
            echo json_encode(['success' => $result]);
            break;
        
        case 'update_event':
            $data = [
                'title' => $_POST['title'],
                'description' => $_POST['description'],
                'event_date' => $_POST['event_date'],
                'start_time' => $_POST['start_time'],
                'end_time' => $_POST['end_time'],
                'category_id' => $_POST['category_id'],
                'is_all_day' => isset($_POST['is_all_day']) ? 1 : 0,
                'location' => $_POST['location'],
                'priority' => $_POST['priority']
            ];
            $result = $calendar->updateEvent($_POST['id'], $data);
            echo json_encode(['success' => $result]);
            break;
        
        case 'delete_event':
            $result = $calendar->deleteEvent($_POST['id']);
            echo json_encode(['success' => $result]);
            break;
        
        case 'get_event':
            $event = $calendar->getEvent($_POST['id']);
            echo json_encode($event);
            break;
        
        case 'search_events':
            $query = $_POST['query'] ?? '';
            $events = $calendar->searchEvents($query);  // Assume this method exists or add it
            echo json_encode($events);
            break;
    }
    exit;
}

$categories = $calendar->getCategories();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechCalendar | Advanced Event Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Arial', sans-serif;
        }

        :root {
            --primary: #00f2fe;
            --secondary: #4facfe;
            --accent: #00ff88;
            --dark: #0a0a0a;
            --darker: #121212;
            --dark-blue: #1a1a2e;
            --blue: #16213e;
            --tech-glow: #00f2fe;
            --hologram: rgba(0, 242, 254, 0.1);
        }

        body {
            background: 
                radial-gradient(circle at 20% 80%, rgba(79, 172, 254, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 242, 254, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(0, 255, 136, 0.05) 0%, transparent 50%),
                linear-gradient(135deg, var(--dark) 0%, var(--darker) 50%, var(--dark-blue) 100%);
            background-size: 400% 400%;
            animation: gradientFlow 15s ease infinite, hologramEffect 20s linear infinite;
            min-height: 100vh;
            color: #ffffff;
            overflow-x: hidden;
            position: relative;
        }

        @keyframes gradientFlow {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        @keyframes hologramEffect {
            0%, 100% { filter: hue-rotate(0deg); }
            50% { filter: hue-rotate(180deg); }
        }

        /* NEW: Navigation Bar Styles */
        .navbar {
            background: rgba(18, 18, 18, 0.9);
            backdrop-filter: blur(20px) saturate(180%);
            border-bottom: 1px solid rgba(0, 242, 254, 0.2);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5em;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
        }

        .nav-brand i {
            font-size: 1.2em;
        }

        .nav-search {
            flex: 1;
            max-width: 400px;
            margin: 0 30px;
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
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 25px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        .search-btn {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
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
            align-items: center;
            gap: 20px;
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
            color: var(--primary);
            background: rgba(0, 242, 254, 0.1);
            transform: translateY(-2px);
        }

        .nav-link.active {
            color: var(--primary);
            background: rgba(0, 242, 254, 0.15);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.2);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .user-avatar:hover {
            transform: scale(1.1);
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.4);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var(--primary);
            font-size: 1.5em;
            cursor: pointer;
        }

        /* Search Results Dropdown */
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

        .search-event-title {
            font-weight: 600;
            color: var(--primary);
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

        .cyber-grid {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                linear-gradient(90deg, transparent 95%, rgba(0, 242, 254, 0.03) 100%),
                linear-gradient(0deg, transparent 95%, rgba(0, 242, 254, 0.03) 100%);
            background-size: 50px 50px;
            animation: gridMove 20s linear infinite;
            pointer-events: none;
            z-index: -2;
        }

        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }

        .tech-particles {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        .particle {
            position: absolute;
            background: var(--tech-glow);
            border-radius: 50%;
            filter: blur(5px);
            animation: particleFloat 15s infinite linear;
        }

        @keyframes particleFloat {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }

        .binary-rain {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            opacity: 0.1;
        }

        .binary-digit {
            position: absolute;
            color: var(--accent);
            font-family: 'Courier New', monospace;
            font-size: 14px;
            animation: binaryFall 10s linear infinite;
            text-shadow: 0 0 10px currentColor;
        }

        @keyframes binaryFall {
            0% {
                transform: translateY(-100px);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(100vh);
                opacity: 0;
            }
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            animation: techSlideDown 1s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        @keyframes techSlideDown {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
                filter: blur(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
                filter: blur(0);
            }
        }

        .logo {
            font-size: 4em;
            font-weight: 800;
            margin-bottom: 15px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 50%, var(--accent) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 
                0 0 30px rgba(0, 242, 254, 0.5),
                0 0 60px rgba(79, 172, 254, 0.3),
                0 0 90px rgba(0, 255, 136, 0.2);
            animation: techGlow 3s ease-in-out infinite alternate, hologramText 8s linear infinite;
            letter-spacing: 2px;
            position: relative;
        }

        .logo::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 200px;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--primary), transparent);
            animation: scanLine 2s linear infinite;
        }

        @keyframes scanLine {
            0% { transform: translateX(-50%) scaleX(0); opacity: 0; }
            50% { transform: translateX(-50%) scaleX(1); opacity: 1; }
            100% { transform: translateX(-50%) scaleX(0); opacity: 0; }
        }

        @keyframes techGlow {
            from {
                text-shadow: 
                    0 0 20px rgba(0, 242, 254, 0.5),
                    0 0 40px rgba(79, 172, 254, 0.3),
                    0 0 60px rgba(0, 255, 136, 0.2);
            }
            to {
                text-shadow: 
                    0 0 30px rgba(0, 242, 254, 0.8),
                    0 0 60px rgba(79, 172, 254, 0.5),
                    0 0 90px rgba(0, 255, 136, 0.3);
            }
        }

        @keyframes hologramText {
            0%, 100% { filter: hue-rotate(0deg) brightness(1); }
            25% { filter: hue-rotate(90deg) brightness(1.2); }
            50% { filter: hue-rotate(180deg) brightness(1); }
            75% { filter: hue-rotate(270deg) brightness(1.2); }
        }

        .subtitle {
            font-size: 1.2em;
            color: var(--primary);
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.5);
            animation: subtitlePulse 4s ease-in-out infinite;
        }

        @keyframes subtitlePulse {
            0%, 100% { opacity: 0.7; }
            50% { opacity: 1; }
        }

        .calendar-container {
            background: rgba(18, 18, 18, 0.8);
            backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(0, 242, 254, 0.2);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 
                0 0 50px rgba(0, 242, 254, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            animation: containerAppear 1s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .calendar-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 242, 254, 0.1), transparent);
            animation: scanner 3s linear infinite;
        }

        @keyframes scanner {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        @keyframes containerAppear {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(30px);
                filter: blur(10px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
                filter: blur(0);
            }
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 242, 254, 0.3);
            position: relative;
        }

        .calendar-header::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--primary), transparent);
            animation: headerGlow 2s ease-in-out infinite;
        }

        @keyframes headerGlow {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        .nav-btn {
            background: linear-gradient(135deg, rgba(0, 242, 254, 0.1), rgba(79, 172, 254, 0.1));
            border: 1px solid rgba(0, 242, 254, 0.3);
            color: var(--primary);
            padding: 12px 20px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .nav-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(0, 242, 254, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .nav-btn:hover::before {
            left: 100%;
        }

        .nav-btn:hover {
            background: linear-gradient(135deg, rgba(0, 242, 254, 0.2), rgba(79, 172, 254, 0.2));
            transform: translateY(-2px);
            box-shadow: 
                0 5px 15px rgba(0, 242, 254, 0.3),
                0 0 20px rgba(0, 242, 254, 0.1);
            border-color: var(--primary);
        }

        .current-month {
            font-size: 2.2em;
            font-weight: 300;
            text-align: center;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 20px rgba(0, 242, 254, 0.3);
            animation: monthPulse 4s ease-in-out infinite;
        }

        @keyframes monthPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .view-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .view-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 242, 254, 0.2);
            color: rgba(255, 255, 255, 0.7);
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            position: relative;
            overflow: hidden;
        }

        .view-btn.active {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-color: var(--primary);
            color: white;
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.3);
        }

        .view-btn:hover {
            background: rgba(0, 242, 254, 0.1);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        /* FIXED: Calendar Grid Layout */
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            margin-bottom: 20px;
            background: rgba(0, 242, 254, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }

        .day-header {
            text-align: center;
            padding: 12px 5px;
            font-weight: 600;
            background: rgba(0, 242, 254, 0.15);
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9em;
            color: var(--primary);
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.3);
        }

        /* FIXED: Calendar Day Cells */
        .calendar-day {
            background: rgba(255, 255, 255, 0.03);
            border: none;
            padding: 8px 5px;
            min-height: 80px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .calendar-day::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, transparent, rgba(0, 242, 254, 0.05), transparent);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .calendar-day:hover::before {
            opacity: 1;
        }

        .calendar-day:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: scale(1.02);
            box-shadow: 
                0 5px 15px rgba(0, 0, 0, 0.3),
                0 0 10px rgba(0, 242, 254, 0.2);
        }

        .calendar-day.other-month {
            opacity: 0.3;
            background: rgba(255, 255, 255, 0.02);
        }

        .calendar-day.today {
            background: linear-gradient(135deg, rgba(0, 242, 254, 0.15), rgba(0, 255, 136, 0.1));
            animation: todayPulse 2s ease-in-out infinite;
        }

        @keyframes todayPulse {
            0%, 100% { 
                box-shadow: 0 0 10px rgba(0, 255, 136, 0.3);
            }
            50% { 
                box-shadow: 0 0 20px rgba(0, 255, 136, 0.5);
            }
        }

        .day-number {
            font-size: 1em;
            font-weight: 600;
            margin-bottom: 5px;
            color: white;
            text-align: right;
            position: relative;
            z-index: 2;
        }

        .calendar-day.today .day-number {
            color: var(--accent);
            text-shadow: 0 0 10px rgba(0, 255, 136, 0.5);
        }

        .day-events {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 1px;
            position: relative;
            z-index: 2;
        }

        .event-indicator {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 4px;
            animation: eventPulse 2s infinite;
        }

        @keyframes eventPulse {
            0%, 100% { opacity: 0.7; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.2); }
        }

        .event-item {
            font-size: 0.7em;
            padding: 3px 5px;
            margin-bottom: 1px;
            border-radius: 3px;
            background: rgba(255, 255, 255, 0.1);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 2px solid;
            position: relative;
            overflow: hidden;
        }

        .event-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .event-item:hover::before {
            left: 100%;
        }

        .event-item:hover {
            transform: translateX(3px) scale(1.05);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        .action-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 30px;
        }

        .action-btn {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            color: white;
            padding: 15px 30px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .action-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .action-btn:hover::before {
            left: 100%;
        }

        .action-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 
                0 15px 30px rgba(0, 242, 254, 0.4),
                0 0 30px rgba(79, 172, 254, 0.3);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            backdrop-filter: blur(10px);
            z-index: 1000;
            animation: modalFadeIn 0.3s ease;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(30, 30, 46, 0.95);
            backdrop-filter: blur(20px) saturate(180%);
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 20px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 
                0 0 50px rgba(0, 242, 254, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translate(-50%, -60%) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(0, 242, 254, 0.3);
            position: relative;
        }

        .modal-header::after {
            content: '';
            position: absolute;
            bottom: -1px;
            left: 0;
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, var(--primary), transparent);
            animation: modalHeaderGlow 2s ease-in-out infinite;
        }

        @keyframes modalHeaderGlow {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        .modal-title {
            font-size: 1.5em;
            font-weight: 600;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .close-btn {
            background: none;
            border: none;
            color: var(--primary);
            font-size: 1.5em;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            background: rgba(0, 242, 254, 0.1);
            transform: rotate(90deg);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary);
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.3);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 8px;
            color: white;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 
                0 0 20px rgba(0, 242, 254, 0.3),
                inset 0 0 10px rgba(0, 242, 254, 0.1);
            background: rgba(255, 255, 255, 0.08);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input {
            width: auto;
            accent-color: var(--primary);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
            position: relative;
            overflow: hidden;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 
                0 10px 20px rgba(0, 242, 254, 0.4),
                0 0 30px rgba(79, 172, 254, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ff4757, #ff3838);
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 71, 87, 0.4);
        }

        .events-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .event-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary);
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .event-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .event-card:hover::before {
            left: 100%;
        }

        .event-card:hover {
            transform: translateX(5px);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .event-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--primary);
        }

        .event-time {
            font-size: 0.9em;
            opacity: 0.8;
        }

        .event-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .event-actions button {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8em;
            transition: all 0.3s ease;
        }

        /* NEW: Quick Add Event Button */
        .quick-add-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            width: 20px;
            height: 20px;
            background: rgba(0, 242, 254, 0.2);
            border: 1px solid rgba(0, 242, 254, 0.5);
            border-radius: 50%;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            cursor: pointer;
            opacity: 0;
            transition: all 0.3s ease;
            z-index: 3;
        }

        .calendar-day:hover .quick-add-btn {
            opacity: 1;
        }

        .quick-add-btn:hover {
            background: rgba(0, 242, 254, 0.4);
            transform: scale(1.2);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .navbar {
                padding: 10px 0;
            }

            .nav-container {
                flex-wrap: wrap;
            }

            .nav-brand {
                font-size: 1.2em;
            }

            .nav-search {
                order: 3;
                max-width: 100%;
                margin: 10px 0 0 0;
            }

            .mobile-menu-btn {
                display: block;
            }

            .nav-menu {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: rgba(18, 18, 18, 0.95);
                backdrop-filter: blur(20px);
                flex-direction: column;
                padding: 20px;
                border-top: 1px solid rgba(0, 242, 254, 0.2);
            }

            .nav-menu.active {
                display: flex;
            }

            .calendar-grid {
                grid-template-columns: repeat(7, 1fr);
                gap: 1px;
            }
            
            .calendar-day {
                min-height: 70px;
                padding: 6px 3px;
            }
            
            .day-number {
                font-size: 0.9em;
            }
            
            .event-item {
                font-size: 0.6em;
                padding: 2px 3px;
            }
            
            .calendar-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .current-month {
                font-size: 1.8em;
            }
            
            .logo {
                font-size: 2.5em;
            }
        }

        /* Tech Elements */
        .tech-corner {
            position: absolute;
            width: 20px;
            height: 20px;
            border: 2px solid var(--primary);
            opacity: 0.7;
        }

        .tech-corner-tl {
            top: 10px;
            left: 10px;
            border-right: none;
            border-bottom: none;
        }

        .tech-corner-tr {
            top: 10px;
            right: 10px;
            border-left: none;
            border-bottom: none;
        }

        .tech-corner-bl {
            bottom: 10px;
            left: 10px;
            border-right: none;
            border-top: none;
        }

        .tech-corner-br {
            bottom: 10px;
            right: 10px;
            border-left: none;
            border-top: none;
        }

        .pulse-dot {
            position: absolute;
            width: 4px;
            height: 4px;
            background: var(--accent);
            border-radius: 50%;
            animation: dotPulse 2s ease-in-out infinite;
        }

        @keyframes dotPulse {
            0%, 100% { 
                opacity: 0.3; 
                transform: scale(1);
            }
            50% { 
                opacity: 1; 
                transform: scale(1.5);
            }
 .header {
            text-align: center;
            margin-bottom: 40px;
            animation: techSlideDown 1s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 20px;
        }

        .back-btn {
            background: linear-gradient(135deg, rgba(0, 242, 254, 0.1), rgba(79, 172, 254, 0.1));
            border: 1px solid rgba(0, 242, 254, 0.3);
            color: var(--primary);
            padding: 12px 20px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            overflow: hidden;
            text-decoration: none;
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
            border-color: var(--primary);
        }

        .logo-container {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

       
        @media max-width: 768px{
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            .back-btn {
                order: -1;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
 
    <nav class="navbar">
        <div class="nav-container">
            <a href="#" class="nav-brand">
                <i class="fas fa-calendar-alt"></i>
                Calendar Scheduling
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
    <a href="dashboard.php" class="nav-link">
        <i class="fas fa-home"></i>
        Dashboard
    </a>
    <a href="schedule.php" class="nav-link active">
        <i class="fas fa-calendar"></i>
        Schedule
    </a>
    <a href="calendar_profile.php" class="nav-link">
        <i class="fas fa-user"></i>
        Profile
    </a>
    <a href="settings.php" class="nav-link">
        <i class="fas fa-cog"></i>
        Settings
    </a>
</div>
            
            <div class="user-menu">
                <a href="calendar_profile.php" class="nav-link">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                    </a>
                </div>
            </div>
            
            <button class="mobile-menu-btn" id="mobileMenuBtn">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <div class="cyber-grid"></div>
    <div class="tech-particles" id="techParticles"></div>
    <div class="binary-rain" id="binaryRain"></div>
    
    <div class="container">
        <div class="header">
            <div class="logo-container">
                <div class="logo">CALENDAR SCHEDULING</div>
                <p class="subtitle">Advanced Digital Scheduling System</p>
            </div>
        </div>
        
        <div class="calendar-container">
            <div class="tech-corner tech-corner-tl"></div>
            <div class="tech-corner tech-corner-tr"></div>
            <div class="tech-corner tech-corner-bl"></div>
            <div class="tech-corner tech-corner-br"></div>
            
            <div class="calendar-header">
                <button class="nav-btn" id="prevMonth">
                    <i class="fas fa-chevron-left"></i> Previous
                </button>
                
                <div class="current-month" id="currentMonth">
                    <?php echo date('F Y'); ?>
                </div>
                
                <button class="nav-btn" id="nextMonth">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
            </div>
            
            <div class="view-controls">
                <button class="view-btn active" data-view="month">Month</button>
                <button class="view-btn" data-view="week">Week</button>
                <button class="view-btn" data-view="day">Day</button>
            </div>
            
            <!-- FIXED: Calendar Grid with proper layout -->
            <div class="calendar-grid" id="calendarGrid">
                <!-- Day headers -->
                <div class="day-header">Sun</div>
                <div class="day-header">Mon</div>
                <div class="day-header">Tue</div>
                <div class="day-header">Wed</div>
                <div class="day-header">Thu</div>
                <div class="day-header">Fri</div>
                <div class="day-header">Sat</div>
                
                <!-- Calendar days will be populated by JavaScript -->
            </div>
            
            <div class="action-buttons">
                <button class="action-btn" id="addEventBtn">
                    <i class="fas fa-plus"></i> Add New Event
                </button>
                <button class="action-btn" id="todayBtn">
                    <i class="fas fa-calendar-day"></i> Today
                </button>
            </div>
        </div>
    </div>
    
    <!-- Event Modal -->
    <div class="modal" id="eventModal">
        <div class="modal-content">
            <div class="tech-corner tech-corner-tl"></div>
            <div class="tech-corner tech-corner-tr"></div>
            <div class="tech-corner tech-corner-bl"></div>
            <div class="tech-corner tech-corner-br"></div>
            
            <div class="modal-header">
                <h2 class="modal-title" id="modalTitle">Add New Event</h2>
                <button class="close-btn" id="closeModal">&times;</button>
            </div>
            
            <form id="eventForm">
                <input type="hidden" id="eventId">
                
                <div class="form-group">
                    <label for="eventTitle">Event Title</label>
                    <input type="text" id="eventTitle" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="eventDescription">Description</label>
                    <textarea id="eventDescription" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="eventDate">Date</label>
                        <input type="date" id="eventDate" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="eventCategory">Category</label>
                        <select id="eventCategory" class="form-control">
                            <option value="">Select Category</option>
                            <?php foreach($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="startTime">Start Time</label>
                        <input type="time" id="startTime" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="endTime">End Time</label>
                        <input type="time" id="endTime" class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="eventLocation">Location</label>
                    <input type="text" id="eventLocation" class="form-control">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="eventPriority">Priority</label>
                        <select id="eventPriority" class="form-control">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    
                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="isAllDay">
                        <label for="isAllDay">All Day Event</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn-primary" id="saveEvent">Save Event</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Events List Modal -->
    <div class="modal" id="eventsModal">
        <div class="modal-content">
            <div class="tech-corner tech-corner-tl"></div>
            <div class="tech-corner tech-corner-tr"></div>
            <div class="tech-corner tech-corner-bl"></div>
            <div class="tech-corner tech-corner-br"></div>
            
            <div class="modal-header">
                <h2 class="modal-title" id="eventsModalTitle">Events for <span id="selectedDate"></span></h2>
                <button class="close-btn" id="closeEventsModal">&times;</button>
            </div>
            
            <div class="events-list" id="eventsList">
                <!-- Events will be populated here -->
            </div>
            
            <div class="form-group" style="margin-top: 20px;">
                <button class="btn-primary" id="addEventForDate">Add Event for This Date</button>
            </div>
        </div>
    </div>

    <script>
        // Calendar state
        let currentDate = new Date();
        let currentYear = currentDate.getFullYear();
        let currentMonth = currentDate.getMonth();
        let events = {};
        
        // DOM Elements
        const calendarGrid = document.getElementById('calendarGrid');
        const currentMonthEl = document.getElementById('currentMonth');
        const prevMonthBtn = document.getElementById('prevMonth');
        const nextMonthBtn = document.getElementById('nextMonth');
        const todayBtn = document.getElementById('todayBtn');
        const addEventBtn = document.getElementById('addEventBtn');
        const eventModal = document.getElementById('eventModal');
        const eventsModal = document.getElementById('eventsModal');
        const closeModalBtn = document.getElementById('closeModal');
        const closeEventsModalBtn = document.getElementById('closeEventsModal');
        const eventForm = document.getElementById('eventForm');
        const eventsList = document.getElementById('eventsList');
        const selectedDateEl = document.getElementById('selectedDate');
        const addEventForDateBtn = document.getElementById('addEventForDate');
        const modalTitle = document.getElementById('modalTitle');
        const eventId = document.getElementById('eventId');
        
        // NEW: Search Elements
        const searchInput = document.getElementById('searchInput');
        const searchBtn = document.getElementById('searchBtn');
        const searchResults = document.getElementById('searchResults');
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const navMenu = document.querySelector('.nav-menu');
        
        // Initialize calendar
        document.addEventListener('DOMContentLoaded', function() {
            generateCalendar(currentYear, currentMonth);
            loadEventsForMonth(currentYear, currentMonth);
            createTechParticles();
            createBinaryRain();
            
            // Event listeners
            prevMonthBtn.addEventListener('click', () => changeMonth(-1));
            nextMonthBtn.addEventListener('click', () => changeMonth(1));
            todayBtn.addEventListener('click', goToToday);
            addEventBtn.addEventListener('click', openAddEventModal);
            closeModalBtn.addEventListener('click', closeEventModal);
            closeEventsModalBtn.addEventListener('click', closeEventsModal);
            eventForm.addEventListener('submit', saveEvent);
            addEventForDateBtn.addEventListener('click', addEventForSelectedDate);
            
            // NEW: Search functionality
            searchInput.addEventListener('input', handleSearch);
            searchBtn.addEventListener('click', performSearch);
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });
            
            // NEW: Mobile menu
            mobileMenuBtn.addEventListener('click', () => {
                navMenu.classList.toggle('active');
            });
            
            // View controls
            document.querySelectorAll('.view-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    // In a real app, this would switch between month/week/day views
                });
            });
            
            // Close search results when clicking outside
            document.addEventListener('click', (e) => {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.style.display = 'none';
                }
            });
        });
        
        // NEW: Handle search input
        function handleSearch() {
            const query = searchInput.value.trim();
            if (query.length > 2) {
                performSearch();
            } else {
                searchResults.style.display = 'none';
            }
        }
        
        // NEW: Perform search
        function performSearch() {
            const query = searchInput.value.trim();
            if (!query) {
                searchResults.style.display = 'none';
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'search_events');
            formData.append('query', query);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(results => {
                displaySearchResults(results, query);
            })
            .catch(error => {
                console.error('Error searching events:', error);
                searchResults.innerHTML = '<div class="no-results">Error searching events</div>';
                searchResults.style.display = 'block';
            });
        }
        
        // NEW: Display search results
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
                        <div class="search-event-date">${formattedDate}</div>
                    `;
                    
                    resultItem.addEventListener('click', () => {
                        // Navigate to the date of the event
                        const eventDate = new Date(event.event_date);
                        currentYear = eventDate.getFullYear();
                        currentMonth = eventDate.getMonth();
                        generateCalendar(currentYear, currentMonth);
                        loadEventsForMonth(currentYear, currentMonth);
                        
                        // Highlight the event
                        setTimeout(() => {
                            highlightEvent(event.id);
                        }, 100);
                        
                        searchResults.style.display = 'none';
                        searchInput.value = '';
                    });
                    
                    searchResults.appendChild(resultItem);
                });
            }
            
            searchResults.style.display = 'block';
        }
        
        // NEW: Highlight event on calendar
        function highlightEvent(eventId) {
            // Remove any existing highlights
            document.querySelectorAll('.event-item.highlighted').forEach(item => {
                item.classList.remove('highlighted');
            });
            
            // Find and highlight the event
            const eventElement = document.querySelector(`[data-event-id="${eventId}"]`);
            if (eventElement) {
                eventElement.classList.add('highlighted');
                eventElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Add pulsing animation
                eventElement.style.animation = 'pulse 2s infinite';
                setTimeout(() => {
                    eventElement.style.animation = '';
                }, 2000);
            }
        }
        
        // Generate calendar grid
        function generateCalendar(year, month) {
            // Clear existing days (keep day headers)
            while (calendarGrid.children.length > 7) {
                calendarGrid.removeChild(calendarGrid.lastChild);
            }
            
            // Update current month display
            currentMonthEl.textContent = new Date(year, month).toLocaleDateString('en-US', { 
                month: 'long', 
                year: 'numeric' 
            });
            
            // Get first day of month and number of days
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const daysInMonth = lastDay.getDate();
            const startingDay = firstDay.getDay(); // 0 = Sunday, 1 = Monday, etc.
            
            // Add empty cells for days before the first day of the month
            for (let i = 0; i < startingDay; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day other-month';
                calendarGrid.appendChild(emptyDay);
            }
            
            // Add days of the month
            const today = new Date();
            for (let day = 1; day <= daysInMonth; day++) {
                const dayElement = document.createElement('div');
                dayElement.className = 'calendar-day';
                
                // Check if this is today
                if (year === today.getFullYear() && month === today.getMonth() && day === today.getDate()) {
                    dayElement.classList.add('today');
                }
                
                // Day number
                const dayNumber = document.createElement('div');
                dayNumber.className = 'day-number';
                dayNumber.textContent = day;
                dayElement.appendChild(dayNumber);
                
                // Events container
                const eventsContainer = document.createElement('div');
                eventsContainer.className = 'day-events';
                dayElement.appendChild(eventsContainer);
                
                // Quick add button
                const quickAddBtn = document.createElement('div');
                quickAddBtn.className = 'quick-add-btn';
                quickAddBtn.innerHTML = '<i class="fas fa-plus"></i>';
                quickAddBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openAddEventModalForDate(year, month, day);
                });
                dayElement.appendChild(quickAddBtn);
                
                // Click event to show events for this day
                dayElement.addEventListener('click', () => {
                    showEventsForDate(year, month, day);
                });
                
                calendarGrid.appendChild(dayElement);
            }
            
            // Add empty cells for days after the last day of the month
            const totalCells = 42; // 6 rows x 7 days
            const remainingCells = totalCells - (startingDay + daysInMonth);
            for (let i = 0; i < remainingCells; i++) {
                const emptyDay = document.createElement('div');
                emptyDay.className = 'calendar-day other-month';
                calendarGrid.appendChild(emptyDay);
            }
        }
        
        // Change month
        function changeMonth(direction) {
            currentMonth += direction;
            
            if (currentMonth < 0) {
                currentMonth = 11;
                currentYear--;
            } else if (currentMonth > 11) {
                currentMonth = 0;
                currentYear++;
            }
            
            generateCalendar(currentYear, currentMonth);
            loadEventsForMonth(currentYear, currentMonth);
        }
        
        // Go to today
        function goToToday() {
            currentDate = new Date();
            currentYear = currentDate.getFullYear();
            currentMonth = currentDate.getMonth();
            
            generateCalendar(currentYear, currentMonth);
            loadEventsForMonth(currentYear, currentMonth);
        }
        
        // Load events for the current month
        function loadEventsForMonth(year, month) {
            const formData = new FormData();
            formData.append('action', 'get_events');
            formData.append('year', year);
            formData.append('month', month + 1); // JavaScript months are 0-indexed
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                events = data;
                renderEvents();
            })
            .catch(error => console.error('Error loading events:', error));
        }
        
        // Render events on the calendar
        function renderEvents() {
            // Clear all event indicators
            document.querySelectorAll('.day-events').forEach(container => {
                container.innerHTML = '';
            });
            
            // Add events to their respective days
            Object.keys(events).forEach(date => {
                const dayEvents = events[date];
                const [year, month, day] = date.split('-').map(Number);
                
                // Find the day element
                const firstDay = new Date(currentYear, currentMonth, 1).getDay();
                const dayIndex = firstDay + day - 1;
                const dayElement = calendarGrid.children[dayIndex];
                
                if (dayElement && dayElement.classList.contains('calendar-day')) {
                    const eventsContainer = dayElement.querySelector('.day-events');
                    
                    dayEvents.forEach(event => {
                        const eventElement = document.createElement('div');
                        eventElement.className = 'event-item';
                        eventElement.textContent = event.title;
                        eventElement.style.borderLeftColor = getCategoryColor(event.category_id);
                        eventElement.setAttribute('data-event-id', event.id);
                        
                        eventElement.addEventListener('click', (e) => {
                            e.stopPropagation();
                            openEditEventModal(event.id);
                        });
                        
                        eventsContainer.appendChild(eventElement);
                    });
                }
            });
        }
        
        // Show events for a specific date
        function showEventsForDate(year, month, day) {
            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const formattedDate = new Date(year, month, day).toLocaleDateString('en-US', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
            
            selectedDateEl.textContent = formattedDate;
            
            // Load events for this date
            const formData = new FormData();
            formData.append('action', 'get_date_events');
            formData.append('date', dateStr);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                displayEventsList(data, dateStr);
            })
            .catch(error => console.error('Error loading date events:', error));
            
            eventsModal.style.display = 'block';
        }
        
        // Display events in the events modal
        function displayEventsList(events, dateStr) {
            eventsList.innerHTML = '';
            
            if (events.length === 0) {
                eventsList.innerHTML = '<p style="text-align: center; opacity: 0.7;">No events for this date.</p>';
                return;
            }
            
            events.forEach(event => {
                const eventCard = document.createElement('div');
                eventCard.className = 'event-card';
                
                const eventTitle = document.createElement('div');
                eventTitle.className = 'event-title';
                eventTitle.textContent = event.title;
                
                const eventTime = document.createElement('div');
                eventTime.className = 'event-time';
                
                if (event.is_all_day) {
                    eventTime.textContent = 'All day';
                } else {
                    eventTime.textContent = `${event.start_time} - ${event.end_time}`;
                }
                
                const eventActions = document.createElement('div');
                eventActions.className = 'event-actions';
                
                const editBtn = document.createElement('button');
                editBtn.className = 'btn-primary';
                editBtn.textContent = 'Edit';
                editBtn.addEventListener('click', () => {
                    closeEventsModal();
                    openEditEventModal(event.id);
                });
                
                const deleteBtn = document.createElement('button');
                deleteBtn.className = 'btn-danger';
                deleteBtn.textContent = 'Delete';
                deleteBtn.addEventListener('click', () => {
                    if (confirm('Are you sure you want to delete this event?')) {
                        deleteEvent(event.id);
                    }
                });
                
                eventActions.appendChild(editBtn);
                eventActions.appendChild(deleteBtn);
                
                eventCard.appendChild(eventTitle);
                eventCard.appendChild(eventTime);
                eventCard.appendChild(eventActions);
                
                eventsList.appendChild(eventCard);
            });
            
            // Store the selected date for adding new events
            eventsModal.dataset.selectedDate = dateStr;
        }
        
        // Open add event modal for a specific date
        function openAddEventModalForDate(year, month, day) {
            const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            openAddEventModal();
            document.getElementById('eventDate').value = dateStr;
        }
        
        // Open add event modal
        function openAddEventModal() {
            modalTitle.textContent = 'Add New Event';
            eventForm.reset();
            eventId.value = '';
            eventModal.style.display = 'block';
        }
        
        // Open edit event modal
        function openEditEventModal(eventId) {
            const formData = new FormData();
            formData.append('action', 'get_event');
            formData.append('id', eventId);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(event => {
                modalTitle.textContent = 'Edit Event';
                
                // Populate form with event data
                document.getElementById('eventId').value = event.id;
                document.getElementById('eventTitle').value = event.title;
                document.getElementById('eventDescription').value = event.description || '';
                document.getElementById('eventDate').value = event.event_date;
                document.getElementById('startTime').value = event.start_time || '';
                document.getElementById('endTime').value = event.end_time || '';
                document.getElementById('eventCategory').value = event.category_id || '';
                document.getElementById('eventLocation').value = event.location || '';
                document.getElementById('eventPriority').value = event.priority || 'medium';
                document.getElementById('isAllDay').checked = event.is_all_day == 1;
                
                eventModal.style.display = 'block';
            })
            .catch(error => console.error('Error loading event:', error));
        }
        
        // Close event modal
        function closeEventModal() {
            eventModal.style.display = 'none';
        }
        
        // Close events modal
        function closeEventsModal() {
            eventsModal.style.display = 'none';
        }
        
        // Add event for selected date
        function addEventForSelectedDate() {
            closeEventsModal();
            openAddEventModal();
            document.getElementById('eventDate').value = eventsModal.dataset.selectedDate;
        }
        
        // Save event
       function saveEvent() {
            const form = document.getElementById('eventForm');
            const formData = new FormData(form);
            const action = formData.get('id') ? 'update_event' : 'add_event';
            const eventDate = formData.get('event_date');
            
            // Add confirmation
            if (!confirm(`Are you sure you want to ${action === 'add_event' ? 'add' : 'update'} this event on ${eventDate}?`)) {
                return;
            }
            
            // Proceed with AJAX
            formData.append('action', action);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeEventModal();
                    loadCalendar(currentYear, currentMonth);
                } else {
                    alert('Error saving event');
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function renderEvents() {
    // Clear all event indicators
    document.querySelectorAll('.day-events').forEach(container => {
        container.innerHTML = '';
    });

    // Add events to their respective days
    events.forEach(event => {
        const eventDate = new Date(event.event_date);
        const year = eventDate.getFullYear();
        const month = eventDate.getMonth();
        const day = eventDate.getDate();
        
        if (year === currentYear && month === currentMonth) {
            // Find the day element
            const firstDay = new Date(currentYear, currentMonth, 1).getDay();
            const dayIndex = firstDay + day;
            const dayElement = calendarGrid.children[dayIndex];
            
            if (dayElement && dayElement.classList.contains('calendar-day')) {
                const eventsContainer = dayElement.querySelector('.day-events');
                
                const eventElement = document.createElement('div');
                eventElement.className = 'event-item';
                eventElement.textContent = event.title;
                eventElement.style.borderLeftColor = event.category_color || getCategoryColor(event.category_id);
                eventElement.setAttribute('data-event-id', event.id);
                
                eventElement.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openEditEventModal(event.id);
                });
                
                eventsContainer.appendChild(eventElement);
            }
        }
    });
}
        
        // Delete event
        function deleteEvent(eventId) {
            const formData = new FormData();
            formData.append('action', 'delete_event');
            formData.append('id', eventId);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    closeEventsModal();
                    loadEventsForMonth(currentYear, currentMonth);
                } else {
                    alert('Error deleting event. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error deleting event:', error);
                alert('Error deleting event. Please try again.');
            });
        }
        
        // Get category color
        function getCategoryColor(categoryId) {
            const colors = {
                1: '#00f2fe', // Work
                2: '#4facfe', // Personal
                3: '#00ff88', // Health
                4: '#ff6b6b', // Social
                5: '#ffd93d'  // Other
            };
            
            return colors[categoryId] || '#00f2fe';
        }
        
        // Create tech particles
        function createTechParticles() {
            const particlesContainer = document.getElementById('techParticles');
            const particleCount = 50;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                // Random properties
                const size = Math.random() * 4 + 1;
                const left = Math.random() * 100;
                const animationDuration = Math.random() * 20 + 10;
                const animationDelay = Math.random() * 20;
                const opacity = Math.random() * 0.5 + 0.1;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${left}%`;
                particle.style.animationDuration = `${animationDuration}s`;
                particle.style.animationDelay = `${animationDelay}s`;
                particle.style.opacity = opacity;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // Create binary rain
        function createBinaryRain() {
            const binaryContainer = document.getElementById('binaryRain');
            const digitCount = 100;
            
            for (let i = 0; i < digitCount; i++) {
                const digit = document.createElement('div');
                digit.className = 'binary-digit';
                digit.textContent = Math.round(Math.random());
                
                // Random properties
                const left = Math.random() * 100;
                const animationDuration = Math.random() * 10 + 5;
                const animationDelay = Math.random() * 10;
                const fontSize = Math.random() * 10 + 10;
                
                digit.style.left = `${left}%`;
                digit.style.animationDuration = `${animationDuration}s`;
                digit.style.animationDelay = `${animationDelay}s`;
                digit.style.fontSize = `${fontSize}px`;
                
                binaryContainer.appendChild(digit);
            }
        }
        
        // Close modals when clicking outside
        window.addEventListener('click', function(e) {
            if (e.target === eventModal) {
                closeEventModal();
            }
            if (e.target === eventsModal) {
                closeEventsModal();
            }
        });
        
        // NEW: Add CSS for pulse animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(0, 242, 254, 0); }
                100% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0); }
            }
            .event-item.highlighted {
                animation: pulse 2s infinite !important;
                background: rgba(0, 242, 254, 0.3) !important;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>