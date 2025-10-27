<?php
// tasks.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/Calendar.php';


$database = new Database();
$db = $database->getConnection();
$calendar = new Calendar($db);

// Handle AJAX requests for tasks view
if(isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch($_POST['action']) {
        case 'get_all_events':
            $events = $calendar->getAllEvents();
            echo json_encode($events);
            break;
            
        case 'get_archived_events':
            $events = $calendar->getArchivedEvents();
            echo json_encode($events);
            break;
            
        case 'archive_event':
            $result = $calendar->archiveEvent($_POST['id']);
            echo json_encode(['success' => $result]);
            break;
            
        case 'restore_event':
            $result = $calendar->restoreEvent($_POST['id']);
            echo json_encode(['success' => $result]);
            break;
            
        case 'delete_permanent':
            $result = $calendar->deletePermanent($_POST['id']);
            echo json_encode(['success' => $result]);
            break;
            
        case 'search_events_advanced':
            $query = $_POST['query'] ?? '';
            $category = $_POST['category'] ?? '';
            $priority = $_POST['priority'] ?? '';
            $date_from = $_POST['date_from'] ?? '';
            $date_to = $_POST['date_to'] ?? '';
            
            $events = $calendar->searchEventsAdvanced($query, $category, $priority, $date_from, $date_to);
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
    <title>Events Archive | TechCalendar</title>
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

        /* BIGGER SEARCH BAR */
        .nav-search {
            flex: 1;
            max-width: 600px; /* Increased from 400px */
            margin: 0 30px;
            position: relative;
        }

        .search-container {
            position: relative;
            width: 100%;
        }

        .search-input {
            width: 100%;
            padding: 15px 50px 15px 20px; /* Increased padding */
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 25px;
            color: white;
            font-size: 16px; /* Larger font */
            transition: all 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 25px rgba(0, 242, 254, 0.4); /* Enhanced glow */
            background: rgba(255, 255, 255, 0.08);
        }

        .search-btn {
            position: absolute;
            right: 8px; /* Adjusted position */
            top: 50%;
            transform: translateY(-50%);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            border-radius: 50%;
            width: 40px; /* Larger button */
            height: 40px;
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .search-btn:hover {
            transform: translateY(-50%) scale(1.1);
            box-shadow: 0 0 20px rgba(0, 242, 254, 0.6);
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

        /* Enhanced Search Results */
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: rgba(30, 30, 46, 0.98);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(0, 242, 254, 0.4);
            border-radius: 15px;
            margin-top: 8px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1001;
            display: none;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.6);
        }

        .search-result-item {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .search-result-item:hover {
            background: rgba(0, 242, 254, 0.15);
            transform: translateX(5px);
        }

        .search-result-item:last-child {
            border-bottom: none;
        }

        .search-event-title {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
            font-size: 1.1em;
        }

        .search-event-date {
            font-size: 0.9em;
            opacity: 0.8;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-event-category {
            display: inline-block;
            padding: 3px 8px;
            background: rgba(0, 242, 254, 0.2);
            border-radius: 12px;
            font-size: 0.8em;
            margin-left: 10px;
        }

        .no-results {
            padding: 25px;
            text-align: center;
            opacity: 0.7;
            font-size: 1.1em;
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

        /* Tasks Container Styles */
        .tasks-container {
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

        .tasks-container::before {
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

        .tasks-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(0, 242, 254, 0.3);
            position: relative;
        }

        .tasks-header::after {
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

        .tasks-title {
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

        /* Advanced Search Panel */
        .advanced-search {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            border: 1px solid rgba(0, 242, 254, 0.2);
        }

        .search-panel-title {
            font-size: 1.3em;
            margin-bottom: 20px;
            color: var(--primary);
            text-shadow: 0 0 10px rgba(0, 242, 254, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-label {
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9em;
        }

        .filter-select, .filter-input {
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(0, 242, 254, 0.3);
            border-radius: 8px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 15px rgba(0, 242, 254, 0.3);
            background: rgba(255, 255, 255, 0.08);
        }

        .search-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 242, 254, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        /* Events Grid */
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .event-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 20px;
            border-left: 4px solid var(--primary);
            transition: all 0.3s ease;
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
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
        }

        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .event-title {
            font-size: 1.3em;
            font-weight: 600;
            color: var(--primary);
            flex: 1;
            margin-right: 15px;
        }

        .event-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
        }

        .status-active {
            background: rgba(0, 255, 136, 0.2);
            color: var(--accent);
        }

        .status-archived {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .event-date {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            opacity: 0.8;
            font-size: 0.9em;
        }

        .event-description {
            margin-bottom: 15px;
            line-height: 1.5;
            opacity: 0.9;
        }

        .event-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 0.85em;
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
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85em;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .edit-btn {
            background: rgba(0, 242, 254, 0.2);
            color: var(--primary);
        }

        .edit-btn:hover {
            background: rgba(0, 242, 254, 0.3);
            transform: translateY(-2px);
        }

        .archive-btn {
            background: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .archive-btn:hover {
            background: rgba(255, 193, 7, 0.3);
            transform: translateY(-2px);
        }

        .restore-btn {
            background: rgba(0, 255, 136, 0.2);
            color: var(--accent);
        }

        .restore-btn:hover {
            background: rgba(0, 255, 136, 0.3);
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
            padding: 60px 20px;
            opacity: 0.7;
        }

        .empty-icon {
            font-size: 4em;
            margin-bottom: 20px;
            color: var(--primary);
        }

        .empty-text {
            font-size: 1.3em;
            margin-bottom: 25px;
        }

        .empty-action {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 8px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .empty-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 242, 254, 0.4);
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

            .tasks-header {
                flex-direction: column;
                gap: 15px;
            }

            .tasks-title {
                font-size: 1.8em;
            }

            .logo {
                font-size: 2.5em;
            }

            .@media (max-width: 768px) {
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


            .back-btn {
                order: -1;
                margin-bottom: 10px;
            }

            .events-grid {
                grid-template-columns: 1fr;
            }

            .search-filters {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="calendar.php" class="nav-brand">
                <i class="fas fa-calendar-alt"></i>
                Calendar
            </a>
            
            <div class="nav-search">
                <div class="search-container">
                    <input type="text" class="search-input" id="searchInput" placeholder="Search events, programs, tasks...">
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
                <a href="#" class="nav-link active">
                    <i class="fas fa-tasks"></i>
                    Events Archive
                </a>
                <a href="schedule.php" class="nav-link">
                    <i class="fas fa-calendar-week"></i>
                    Schedule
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

    <div class="container">
        <div class="header">
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
            <div class="logo-container">
                <h1 class="logo">Events Archive</h1>
                <p class="subtitle">Store, Archive, and Manage All Your Events</p>
            </div>
        </div>

        <div class="tasks-container">
            <div class="tech-corner tech-corner-tl"></div>
            <div class="tech-corner tech-corner-tr"></div>
            <div class="tech-corner tech-corner-bl"></div>
            <div class="tech-corner tech-corner-br"></div>

            <div class="tasks-header">
                <h2 class="tasks-title" id="tasksTitle">All Events & Programs</h2>
                <div class="view-controls">
                    <button class="view-btn active" data-view="all">All Events</button>
                    <button class="view-btn" data-view="active">Active</button>
                    <button class="view-btn" data-view="archived">Archived</button>
                </div>
            </div>

            <!-- Advanced Search Panel -->
            <div class="advanced-search">
                <h3 class="search-panel-title">
                    <i class="fas fa-search-plus"></i>
                    Advanced Search
                </h3>
                <div class="search-filters">
                    <div class="filter-group">
                        <label class="filter-label">Search Query</label>
                        <input type="text" class="filter-input" id="searchQuery" placeholder="Title, description, location...">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Category</label>
                        <select class="filter-select" id="searchCategory">
                            <option value="all">All Categories</option>
                            <?php foreach($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Priority</label>
                        <select class="filter-select" id="searchPriority">
                            <option value="all">All Priorities</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Date From</label>
                        <input type="date" class="filter-input" id="searchDateFrom">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Date To</label>
                        <input type="date" class="filter-input" id="searchDateTo">
                    </div>
                </div>
                <div class="search-actions">
                    <button class="btn-secondary" id="resetSearch">
                        <i class="fas fa-redo"></i> Reset
                    </button>
                    <button class="btn-primary" id="applySearch">
                        <i class="fas fa-search"></i> Search Events
                    </button>
                </div>
            </div>

            <!-- Events Grid -->
            <div id="eventsContainer">
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                    <div class="empty-text">Loading events...</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let currentView = 'all';
        let currentSearchTerm = '';
        let currentFilters = {
            category: 'all',
            priority: 'all',
            dateFrom: '',
            dateTo: ''
        };

        // DOM Elements
        const searchInput = document.getElementById('searchInput');
        const searchBtn = document.getElementById('searchBtn');
        const searchResults = document.getElementById('searchResults');
        const eventsContainer = document.getElementById('eventsContainer');
        const viewButtons = document.querySelectorAll('.view-btn');
        const applySearchBtn = document.getElementById('applySearch');
        const resetSearchBtn = document.getElementById('resetSearch');

        // Initialize the page
        document.addEventListener('DOMContentLoaded', function() {
            loadEvents();
            setupEventListeners();
        });

        // Setup event listeners
        function setupEventListeners() {
            // Search functionality
            searchInput.addEventListener('input', handleSearch);
            searchBtn.addEventListener('click', performSearch);
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });

            // View controls
            viewButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    viewButtons.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentView = this.getAttribute('data-view');
                    loadEvents();
                });
            });

            // Advanced search
            applySearchBtn.addEventListener('click', performAdvancedSearch);
            resetSearchBtn.addEventListener('click', resetSearch);

            // Mobile menu
            document.getElementById('mobileMenuBtn').addEventListener('click', () => {
                document.querySelector('.nav-menu').classList.toggle('active');
            });

            // Close search results when clicking outside
            document.addEventListener('click', (e) => {
                if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                    searchResults.style.display = 'none';
                }
            });
        }

        // Handle search input
        function handleSearch() {
            const query = searchInput.value.trim();
            if (query.length > 2) {
                performSearch();
            } else {
                searchResults.style.display = 'none';
            }
        }

        // Perform search
        function performSearch() {
            const query = searchInput.value.trim();
            if (!query) {
                searchResults.style.display = 'none';
                return;
            }
            
            currentSearchTerm = query;
            
            const formData = new FormData();
            formData.append('action', 'search_events_advanced');
            formData.append('query', query);
            formData.append('category', currentFilters.category);
            formData.append('priority', currentFilters.priority);
            formData.append('date_from', currentFilters.dateFrom);
            formData.append('date_to', currentFilters.dateTo);
            
            fetch('tasks.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(results => {
                displaySearchResults(results, query);
                loadEvents(); // Also update the main events view
            })
            .catch(error => {
                console.error('Error searching events:', error);
                searchResults.innerHTML = '<div class="no-results">Error searching events</div>';
                searchResults.style.display = 'block';
            });
        }

        // Display search results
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
                        <div class="search-event-date">
                            <i class="far fa-calendar"></i>${formattedDate}
                            ${event.category_name ? `<span class="search-event-category">${event.category_name}</span>` : ''}
                        </div>
                    `;
                    
                    resultItem.addEventListener('click', () => {
                        // Highlight and scroll to the event
                        highlightEvent(event.id);
                        searchResults.style.display = 'none';
                        searchInput.value = '';
                    });
                    
                    searchResults.appendChild(resultItem);
                });
            }
            
            searchResults.style.display = 'block';
        }

        // Perform advanced search
        function performAdvancedSearch() {
            currentFilters = {
                category: document.getElementById('searchCategory').value,
                priority: document.getElementById('searchPriority').value,
                dateFrom: document.getElementById('searchDateFrom').value,
                dateTo: document.getElementById('searchDateTo').value
            };
            
            currentSearchTerm = document.getElementById('searchQuery').value;
            
            loadEvents();
        }

        // Reset search
        function resetSearch() {
            document.getElementById('searchQuery').value = '';
            document.getElementById('searchCategory').value = 'all';
            document.getElementById('searchPriority').value = 'all';
            document.getElementById('searchDateFrom').value = '';
            document.getElementById('searchDateTo').value = '';
            
            currentSearchTerm = '';
            currentFilters = {
                category: 'all',
                priority: 'all',
                dateFrom: '',
                dateTo: ''
            };
            
            loadEvents();
        }

        // Load events
        function loadEvents() {
            eventsContainer.innerHTML = `
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-spinner fa-spin"></i>
                    </div>
                    <div class="empty-text">Loading events...</div>
                </div>
            `;
            
            const formData = new FormData();
            formData.append('action', 'get_all_events');
            
            fetch('tasks.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(events => {
                displayEvents(events);
            })
            .catch(error => {
                console.error('Error loading events:', error);
                eventsContainer.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="empty-text">Error loading events</div>
                        <button class="empty-action" onclick="loadEvents()">Try Again</button>
                    </div>
                `;
            });
        }

        // Display events
        function displayEvents(events) {
            // Apply filters
            let filteredEvents = [...events];
            
            // Apply view filter
            if (currentView === 'active') {
                filteredEvents = filteredEvents.filter(event => !event.is_archived);
            } else if (currentView === 'archived') {
                filteredEvents = filteredEvents.filter(event => event.is_archived);
            }
            
            // Apply search term filter
            if (currentSearchTerm) {
                const term = currentSearchTerm.toLowerCase();
                filteredEvents = filteredEvents.filter(event => 
                    event.title.toLowerCase().includes(term) ||
                    (event.description && event.description.toLowerCase().includes(term)) ||
                    (event.location && event.location.toLowerCase().includes(term))
                );
            }
            
            // Apply category filter
            if (currentFilters.category !== 'all') {
                filteredEvents = filteredEvents.filter(event => event.category_id == currentFilters.category);
            }
            
            // Apply priority filter
            if (currentFilters.priority !== 'all') {
                filteredEvents = filteredEvents.filter(event => event.priority === currentFilters.priority);
            }
            
            // Apply date range filter
            if (currentFilters.dateFrom) {
                filteredEvents = filteredEvents.filter(event => 
                    new Date(event.event_date) >= new Date(currentFilters.dateFrom)
                );
            }
            if (currentFilters.dateTo) {
                filteredEvents = filteredEvents.filter(event => 
                    new Date(event.event_date) <= new Date(currentFilters.dateTo)
                );
            }
            
            // Sort events by date (newest first)
            filteredEvents.sort((a, b) => new Date(b.event_date) - new Date(a.event_date));
            
            // Display events
            if (filteredEvents.length === 0) {
                eventsContainer.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <div class="empty-text">No events found</div>
                        <a href="calendar.php" class="empty-action">Add New Event</a>
                    </div>
                `;
            } else {
                let eventsHTML = '<div class="events-grid">';
                
                filteredEvents.forEach(event => {
                    const eventDate = new Date(event.event_date);
                    const formattedDate = eventDate.toLocaleDateString('en-US', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    });
                    
                    const startTime = event.start_time ? new Date(`1970-01-01T${event.start_time}`).toLocaleTimeString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit'
                    }) : '';
                    
                    const endTime = event.end_time ? new Date(`1970-01-01T${event.end_time}`).toLocaleTimeString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit'
                    }) : '';
                    
                    eventsHTML += `
                        <div class="event-card" data-event-id="${event.id}">
                            <div class="event-header">
                                <div class="event-title">${event.title}</div>
                                <div class="event-status ${event.is_archived ? 'status-archived' : 'status-active'}">
                                    ${event.is_archived ? 'Archived' : 'Active'}
                                </div>
                            </div>
                            <div class="event-date">
                                <i class="far fa-calendar"></i>
                                ${formattedDate}
                                ${startTime && endTime ? `• ${startTime} - ${endTime}` : ''}
                                ${event.is_all_day ? '• All Day' : ''}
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
                                ${event.location ? `
                                <div class="event-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span>${event.location}</span>
                                </div>
                                ` : ''}
                            </div>
                            <div class="event-actions">
                                ${!event.is_archived ? `
                                <button class="event-action-btn edit-btn" onclick="editEvent(${event.id})">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="event-action-btn archive-btn" onclick="archiveEvent(${event.id})">
                                    <i class="fas fa-archive"></i> Archive
                                </button>
                                ` : `
                                <button class="event-action-btn restore-btn" onclick="restoreEvent(${event.id})">
                                    <i class="fas fa-redo"></i> Restore
                                </button>
                                <button class="event-action-btn delete-btn" onclick="deleteEventPermanent(${event.id})">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                                `}
                            </div>
                        </div>
                    `;
                });
                
                eventsHTML += '</div>';
                eventsContainer.innerHTML = eventsHTML;
            }
        }

        // Highlight event in the grid
        function highlightEvent(eventId) {
            // Remove any existing highlights
            document.querySelectorAll('.event-card.highlighted').forEach(card => {
                card.classList.remove('highlighted');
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

        // Event actions
        function editEvent(eventId) {
            // Redirect to calendar with edit mode
            window.location.href = `calendar.php?edit=${eventId}`;
        }

        function archiveEvent(eventId) {
            if (confirm('Are you sure you want to archive this event?')) {
                const formData = new FormData();
                formData.append('action', 'archive_event');
                formData.append('id', eventId);
                
                fetch('tasks.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        loadEvents();
                    } else {
                        alert('Error archiving event');
                    }
                })
                .catch(error => {
                    console.error('Error archiving event:', error);
                    alert('Error archiving event');
                });
            }
        }

        function restoreEvent(eventId) {
            if (confirm('Are you sure you want to restore this event?')) {
                const formData = new FormData();
                formData.append('action', 'restore_event');
                formData.append('id', eventId);
                
                fetch('tasks.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        loadEvents();
                    } else {
                        alert('Error restoring event');
                    }
                })
                .catch(error => {
                    console.error('Error restoring event:', error);
                    alert('Error restoring event');
                });
            }
        }

        function deleteEventPermanent(eventId) {
            if (confirm('Are you sure you want to permanently delete this event? This action cannot be undone.')) {
                const formData = new FormData();
                formData.append('action', 'delete_permanent');
                formData.append('id', eventId);
                
                fetch('tasks.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        loadEvents();
                    } else {
                        alert('Error deleting event');
                    }
                })
                .catch(error => {
                    console.error('Error deleting event:', error);
                    alert('Error deleting event');
                });
            }
        }

        // Add CSS for pulse animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0.7); }
                70% { box-shadow: 0 0 0 15px rgba(0, 242, 254, 0); }
                100% { box-shadow: 0 0 0 0 rgba(0, 242, 254, 0); }
            }
            .event-card.highlighted {
                animation: pulse 2s infinite !important;
                border-color: var(--accent) !important;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>