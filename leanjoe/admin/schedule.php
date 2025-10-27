<?php
// schedule.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../admin/calendar1.php';

$database = new Database();
$db = $database->getConnection();
$calendar = new Calendar($db);

// Handle AJAX requests for schedule view
if(isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch($_POST['action']) {
        case 'get_all_events':
            $events = $calendar->getAllEvents();
            echo json_encode($events);
            break;
            
        case 'get_upcoming_events':
            $limit = $_POST['limit'] ?? 10;
            $events = $calendar->getUpcomingEvents($limit);
            echo json_encode($events);
            break;
            
        case 'get_events_by_range':
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $events = $calendar->getEventsByDateRange($start_date, $end_date);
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
    <title>Schedule | TechCalendar</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reuse the same base styles from calendar.php with additions for schedule view */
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

        /* Navigation Bar Styles */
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
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 40px;
    animation: techSlideDown 1s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    text-align: center;
}

.header-left {
    flex: 1;
    display: flex;
    justify-content: flex-start;
}

.header-right {
    flex: 1;
    display: flex;
    justify-content: flex-end;
}

.logo-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 2;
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
            font-size: 3em;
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

        /* Schedule View Styles */
        .schedule-container {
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
            margin-bottom: 30px;
        }

        .schedule-container::before {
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

        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 242, 254, 0.3);
            position: relative;
        }

        .schedule-header::after {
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

        .schedule-title {
            font-size: 2.2em;
            font-weight: 300;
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

        .schedule-content {
            display: grid;
            grid-template-columns: 1fr 3fr;
            gap: 20px;
        }

        .schedule-sidebar {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            padding: 20px;
            border: 1px solid rgba(0, 242, 254, 0.1);
        }

        .schedule-main {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 10px;
            padding: 20px;
            border: 1px solid rgba(0, 242, 254, 0.1);
            max-height: 600px;
            overflow-y: auto;
        }

        .filter-section {
            margin-bottom: 25px;
        }

        .filter-title {
            font-size: 1.2em;
            margin-bottom: 15px;
            color: var(--primary);
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.3);
        }

        .filter-group {
            margin-bottom: 15px;
        }

        .filter-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.8);
        }

        .filter-select {
            width: 100%;
            padding: 10px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 8px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        .date-range {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .date-input {
            flex: 1;
            padding: 10px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 8px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .date-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        .apply-filters {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .apply-filters:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 242, 254, 0.4);
        }

        .upcoming-events {
            margin-top: 25px;
        }

        .upcoming-title {
            font-size: 1.2em;
            margin-bottom: 15px;
            color: var(--accent);
            text-shadow: 0 0 10px rgba(0, 255, 136, 0.3);
        }

        .upcoming-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .upcoming-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 12px;
            border-left: 4px solid var(--primary);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .upcoming-item:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(5px);
        }

        .upcoming-time {
            font-size: 0.9em;
            opacity: 0.8;
            margin-bottom: 5px;
        }

        .upcoming-name {
            font-weight: 600;
            color: var(--primary);
        }

        /* Timeline Styles */
        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary), var(--accent));
            border-radius: 2px;
        }

        .timeline-day {
            margin-bottom: 30px;
            position: relative;
        }

        .timeline-day:last-child {
            margin-bottom: 0;
        }

        .timeline-day::before {
            content: '';
            position: absolute;
            left: -25px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--primary);
            box-shadow: 0 0 10px var(--primary);
            z-index: 2;
        }

        .day-header {
            font-size: 1.4em;
            margin-bottom: 15px;
            color: var(--primary);
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.3);
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0, 242, 254, 0.2);
        }

        .events-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .timeline-event {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 15px;
            border-left: 4px solid;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .timeline-event::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .timeline-event:hover::before {
            left: 100%;
        }

        .timeline-event:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .event-title {
            font-size: 1.2em;
            font-weight: 600;
            color: var(--primary);
            flex: 1;
        }

        .event-time {
            background: rgba(0, 242, 254, 0.2);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9em;
            color: var(--primary);
            white-space: nowrap;
        }

        .event-description {
            margin-bottom: 10px;
            opacity: 0.8;
            line-height: 1.5;
        }

        .event-meta {
            display: flex;
            gap: 15px;
            font-size: 0.9em;
            opacity: 0.7;
        }

        .event-category, .event-priority, .event-location {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .event-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .event-action-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }

        .edit-btn {
            background: rgba(0, 242, 254, 0.2);
            color: var(--primary);
        }

        .edit-btn:hover {
            background: rgba(0, 242, 254, 0.3);
            transform: translateY(-2px);
        }

        .delete-btn {
            background: rgba(255, 71, 87, 0.2);
            color: #ff4757;
        }

        .delete-btn:hover {
            background: rgba(255, 71, 87, 0.3);
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            opacity: 0.7;
        }

        .empty-icon {
            font-size: 3em;
            margin-bottom: 15px;
            color: var(--primary);
        }

        .empty-text {
            font-size: 1.2em;
            margin-bottom: 20px;
        }

        .empty-action {
            display: inline-block;
            padding: 10px 20px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .empty-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 242, 254, 0.4);
        }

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

            .schedule-content {
                grid-template-columns: 1fr;
            }

            .schedule-header {
                flex-direction: column;
                gap: 15px;
            }

            .schedule-title {
                font-size: 1.8em;
            }

            .logo {
                font-size: 2.5em;
            }

            @media (max-width: 768px) {
    .header {
        flex-direction: column;
        gap: 15px;
    }
    
    .header-left, .header-right {
        flex: none;
        width: 100%;
        justify-content: center;
    }
    
    .logo-container {
        order: -1;
        margin-bottom: 10px;
    }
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
                TechCalendar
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
                <a href="calendar.php" class="nav-link">
                    <i class="fas fa-calendar"></i>
                    Calendar
                </a>
                <a href="schedule.php" class="nav-link active">
                    <i class="fas fa-calendar-week"></i>
                    Schedule
                </a>
                <a href="#" class="nav-link">
                    <i class="fas fa-tasks"></i>
                    Tasks
                </a>
                <a href="#" class="nav-link">
                    <i class="fas fa-chart-bar"></i>
                    Analytics
                </a>
                <a href="settings.php" class="nav-link">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </div>
            
            <div class="user-menu">
                <a href="profile.php" class="nav-link">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                </a>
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
            <a href="calendar.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Calendar
            </a>
            <div class="logo-container">
                <h1 class="logo">Schedule View</h1>
                <p class="subtitle">Complete overview of all your events and programs</p>
            </div>
        </div>

        <div class="schedule-container">
            <div class="tech-corner tech-corner-tl"></div>
            <div class="tech-corner tech-corner-tr"></div>
            <div class="tech-corner tech-corner-bl"></div>
            <div class="tech-corner tech-corner-br"></div>

            <div class="schedule-header">
                <h2 class="schedule-title" id="scheduleTitle">All Events</h2>
                <div class="view-controls">
                    <button class="view-btn active" data-view="all">All Events</button>
                    <button class="view-btn" data-view="upcoming">Upcoming</button>
                    <button class="view-btn" data-view="today">Today</button>
                    <button class="view-btn" data-view="week">This Week</button>
                    <button class="view-btn" data-view="month">This Month</button>
                </div>
            </div>

            <div class="schedule-content">
                <div class="schedule-sidebar">
                    <div class="filter-section">
                        <h3 class="filter-title">Filters</h3>
                        
                        <div class="filter-group">
                            <label class="filter-label">Category</label>
                            <select class="filter-select" id="categoryFilter">
                                <option value="all">All Categories</option>
                                <?php foreach($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label class="filter-label">Priority</label>
                            <select class="filter-select" id="priorityFilter">
                                <option value="all">All Priorities</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label class="filter-label">Date Range</label>
                            <div class="date-range">
                                <input type="date" class="date-input" id="startDate">
                                <input type="date" class="date-input" id="endDate">
                            </div>
                        </div>
                        
                        <button class="apply-filters" id="applyFilters">Apply Filters</button>
                    </div>
                    
                    <div class="upcoming-events">
                        <h3 class="upcoming-title">Upcoming Events</h3>
                        <div class="upcoming-list" id="upcomingList">
                            <!-- Upcoming events will be loaded here -->
                        </div>
                    </div>
                </div>
                
                <div class="schedule-main">
                    <div id="scheduleTimeline">
                        <!-- Timeline content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Create tech particles
        function createTechParticles() {
            const container = document.getElementById('techParticles');
            const particleCount = 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                const size = Math.random() * 5 + 2;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${Math.random() * 100}%`;
                particle.style.background = `hsl(${Math.random() * 360}, 100%, 70%)`;
                particle.style.animationDelay = `${Math.random() * 15}s`;
                particle.style.animationDuration = `${Math.random() * 10 + 10}s`;
                
                container.appendChild(particle);
            }
        }

        // Create binary rain
        function createBinaryRain() {
            const container = document.getElementById('binaryRain');
            const digitCount = 50;
            
            for (let i = 0; i < digitCount; i++) {
                const digit = document.createElement('div');
                digit.classList.add('binary-digit');
                digit.textContent = Math.random() > 0.5 ? '1' : '0';
                digit.style.left = `${Math.random() * 100}%`;
                digit.style.animationDelay = `${Math.random() * 10}s`;
                digit.style.animationDuration = `${Math.random() * 5 + 5}s`;
                digit.style.opacity = `${Math.random() * 0.5 + 0.1}`;
                
                container.appendChild(digit);
            }
        }

        // Load schedule data
        function loadScheduleData(view = 'all', filters = {}) {
            const timeline = document.getElementById('scheduleTimeline');
            const upcomingList = document.getElementById('upcomingList');
            
            // Show loading state
            timeline.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                    <div class="empty-text">Loading schedule data...</div>
                </div>
            `;
            
            upcomingList.innerHTML = `
                <div style="text-align: center; padding: 20px; opacity: 0.7;">
                    <i class="fas fa-spinner fa-spin"></i> Loading...
                </div>
            `;
            
            // Fetch all events
            fetch('schedule.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_all_events'
            })
            .then(response => response.json())
            .then(events => {
                // Apply filters
                let filteredEvents = [...events];
                
                // Apply category filter
                if (filters.category && filters.category !== 'all') {
                    filteredEvents = filteredEvents.filter(event => event.category_id == filters.category);
                }
                
                // Apply priority filter
                if (filters.priority && filters.priority !== 'all') {
                    filteredEvents = filteredEvents.filter(event => event.priority === filters.priority);
                }
                
                // Apply date range filter
                if (filters.startDate && filters.endDate) {
                    filteredEvents = filteredEvents.filter(event => {
                        const eventDate = new Date(event.start_date);
                        const startDate = new Date(filters.startDate);
                        const endDate = new Date(filters.endDate);
                        return eventDate >= startDate && eventDate <= endDate;
                    });
                }
                
                // Apply view filter
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const weekStart = new Date(today);
                weekStart.setDate(today.getDate() - today.getDay());
                const weekEnd = new Date(weekStart);
                weekEnd.setDate(weekStart.getDate() + 6);
                
                const monthStart = new Date(now.getFullYear(), now.getMonth(), 1);
                const monthEnd = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                
                if (view === 'today') {
                    filteredEvents = filteredEvents.filter(event => {
                        const eventDate = new Date(event.start_date);
                        return eventDate.toDateString() === today.toDateString();
                    });
                } else if (view === 'week') {
                    filteredEvents = filteredEvents.filter(event => {
                        const eventDate = new Date(event.start_date);
                        return eventDate >= weekStart && eventDate <= weekEnd;
                    });
                } else if (view === 'month') {
                    filteredEvents = filteredEvents.filter(event => {
                        const eventDate = new Date(event.start_date);
                        return eventDate >= monthStart && eventDate <= monthEnd;
                    });
                } else if (view === 'upcoming') {
                    filteredEvents = filteredEvents.filter(event => {
                        const eventDate = new Date(event.start_date);
                        return eventDate >= today;
                    });
                }
                
                // Sort events by date
                filteredEvents.sort((a, b) => new Date(a.start_date) - new Date(b.start_date));
                
                // Group events by date
                const eventsByDate = {};
                filteredEvents.forEach(event => {
                    const dateKey = new Date(event.start_date).toDateString();
                    if (!eventsByDate[dateKey]) {
                        eventsByDate[dateKey] = [];
                    }
                    eventsByDate[dateKey].push(event);
                });
                
                // Render timeline
                if (Object.keys(eventsByDate).length === 0) {
                    timeline.innerHTML = `
                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="fas fa-calendar-times"></i>
                            </div>
                            <div class="empty-text">No events found</div>
                            <a href="calendar.php" class="empty-action">Add New Event</a>
                        </div>
                    `;
                } else {
                    let timelineHTML = '<div class="timeline">';
                    
                    Object.keys(eventsByDate).forEach(dateKey => {
                        const date = new Date(dateKey);
                        const formattedDate = date.toLocaleDateString('en-US', { 
                            weekday: 'long', 
                            year: 'numeric', 
                            month: 'long', 
                            day: 'numeric' 
                        });
                        
                        timelineHTML += `
                            <div class="timeline-day">
                                <div class="day-header">${formattedDate}</div>
                                <div class="events-container">
                        `;
                        
                        eventsByDate[dateKey].forEach(event => {
                            const startTime = new Date(event.start_date).toLocaleTimeString('en-US', { 
                                hour: '2-digit', 
                                minute: '2-digit' 
                            });
                            
                            const endTime = new Date(event.end_date).toLocaleTimeString('en-US', { 
                                hour: '2-digit', 
                                minute: '2-digit' 
                            });
                            
                            timelineHTML += `
                                <div class="timeline-event" data-event-id="${event.id}">
                                    <div class="event-header">
                                        <div class="event-title">${event.title}</div>
                                        <div class="event-time">${startTime} - ${endTime}</div>
                                    </div>
                                    <div class="event-description">${event.description || 'No description provided'}</div>
                                    <div class="event-meta">
                                        <div class="event-category">
                                            <i class="fas fa-tag"></i>
                                            <span>${event.category_name || 'Uncategorized'}</span>
                                        </div>
                                        <div class="event-priority">
                                            <i class="fas fa-flag"></i>
                                            <span>${event.priority || 'Medium'}</span>
                                        </div>
                                        <div class="event-location">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <span>${event.location || 'No location'}</span>
                                        </div>
                                    </div>
                                    <div class="event-actions">
                                        <button class="event-action-btn edit-btn" onclick="editEvent(${event.id})">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="event-action-btn delete-btn" onclick="deleteEvent(${event.id})">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            `;
                        });
                        
                        timelineHTML += `
                                </div>
                            </div>
                        `;
                    });
                    
                    timelineHTML += '</div>';
                    timeline.innerHTML = timelineHTML;
                }
                
                // Update upcoming events
                const upcomingEvents = events
                    .filter(event => new Date(event.start_date) >= today)
                    .sort((a, b) => new Date(a.start_date) - new Date(b.start_date))
                    .slice(0, 5);
                
                if (upcomingEvents.length === 0) {
                    upcomingList.innerHTML = `
                        <div style="text-align: center; padding: 20px; opacity: 0.7;">
                            No upcoming events
                        </div>
                    `;
                } else {
                    let upcomingHTML = '';
                    upcomingEvents.forEach(event => {
                        const eventDate = new Date(event.start_date);
                        const formattedDate = eventDate.toLocaleDateString('en-US', { 
                            month: 'short', 
                            day: 'numeric' 
                        });
                        const formattedTime = eventDate.toLocaleTimeString('en-US', { 
                            hour: '2-digit', 
                            minute: '2-digit' 
                        });
                        
                        upcomingHTML += `
                            <div class="upcoming-item" onclick="scrollToEvent(${event.id})">
                                <div class="upcoming-time">${formattedDate} at ${formattedTime}</div>
                                <div class="upcoming-name">${event.title}</div>
                            </div>
                        `;
                    });
                    upcomingList.innerHTML = upcomingHTML;
                }
            })
            .catch(error => {
                console.error('Error loading schedule data:', error);
                timeline.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="empty-text">Error loading schedule data</div>
                        <button class="empty-action" onclick="loadScheduleData()">Try Again</button>
                    </div>
                `;
            });
        }

        // Scroll to a specific event in the timeline
        function scrollToEvent(eventId) {
            const eventElement = document.querySelector(`[data-event-id="${eventId}"]`);
            if (eventElement) {
                eventElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                
                // Add highlight effect
                eventElement.style.boxShadow = '0 0 20px rgba(0, 242, 254, 0.5)';
                setTimeout(() => {
                    eventElement.style.boxShadow = '';
                }, 2000);
            }
        }

        // Edit event
        function editEvent(eventId) {
            // In a real implementation, this would open an edit form
            alert(`Edit event with ID: ${eventId}`);
            // window.location.href = `edit_event.php?id=${eventId}`;
        }

        // Delete event
        function deleteEvent(eventId) {
            if (confirm('Are you sure you want to delete this event?')) {
                // In a real implementation, this would send a delete request
                alert(`Delete event with ID: ${eventId}`);
                // Then reload the schedule
                loadScheduleData();
            }
        }

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            createTechParticles();
            createBinaryRain();
            loadScheduleData();
            
            // View controls
            document.querySelectorAll('.view-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    
                    const view = this.getAttribute('data-view');
                    const filters = {
                        category: document.getElementById('categoryFilter').value,
                        priority: document.getElementById('priorityFilter').value,
                        startDate: document.getElementById('startDate').value,
                        endDate: document.getElementById('endDate').value
                    };
                    
                    loadScheduleData(view, filters);
                });
            });
            
            // Apply filters
            document.getElementById('applyFilters').addEventListener('click', function() {
                const activeView = document.querySelector('.view-btn.active').getAttribute('data-view');
                const filters = {
                    category: document.getElementById('categoryFilter').value,
                    priority: document.getElementById('priorityFilter').value,
                    startDate: document.getElementById('startDate').value,
                    endDate: document.getElementById('endDate').value
                };
                
                loadScheduleData(activeView, filters);
            });
            
            // Mobile menu toggle
            document.getElementById('mobileMenuBtn').addEventListener('click', function() {
                document.querySelector('.nav-menu').classList.toggle('active');
            });
            
            // Search functionality
            document.getElementById('searchBtn').addEventListener('click', performSearch);
            document.getElementById('searchInput').addEventListener('keyup', function(e) {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });
            
            function performSearch() {
                const query = document.getElementById('searchInput').value.trim();
                if (query) {
                    // In a real implementation, this would search the events
                    alert(`Searching for: ${query}`);
                    // For now, just filter the current view
                    const activeView = document.querySelector('.view-btn.active').getAttribute('data-view');
                    const filters = {
                        category: document.getElementById('categoryFilter').value,
                        priority: document.getElementById('priorityFilter').value,
                        startDate: document.getElementById('startDate').value,
                        endDate: document.getElementById('endDate').value
                    };
                    
                    loadScheduleData(activeView, filters);
                }
            }
        });
    </script>
</body>
</html>