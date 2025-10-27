<?php

class Calendar {
    private $conn;
    private $events_table = "calendar_events";
    private $categories_table = "event_categories";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Get events for a specific month
    public function getEventsByMonth($year, $month) {
        $start_date = "$year-$month-01";
        $end_date = date("Y-m-t", strtotime($start_date));
        
        $query = "SELECT ce.*, ec.name as category_name, ec.color as category_color 
                  FROM {$this->events_table} ce 
                  LEFT JOIN {$this->categories_table} ec ON ce.category_id = ec.id 
                  WHERE event_date BETWEEN :start_date AND :end_date 
                  ORDER BY event_date, start_time";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":start_date", $start_date);
        $stmt->bindParam(":end_date", $end_date);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get events for a specific date
    public function getEventsByDate($date) {
        $query = "SELECT ce.*, ec.name as category_name, ec.color as category_color 
                  FROM {$this->events_table} ce 
                  LEFT JOIN {$this->categories_table} ec ON ce.category_id = ec.id 
                  WHERE event_date = :date 
                  ORDER BY start_time";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":date", $date);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get events for a specific week
    public function getEventsByWeek($start_date, $end_date) {
        $query = "SELECT ce.*, ec.name as category_name, ec.color as category_color 
                  FROM {$this->events_table} ce 
                  LEFT JOIN {$this->categories_table} ec ON ce.category_id = ec.id 
                  WHERE event_date BETWEEN :start_date AND :end_date 
                  ORDER BY event_date, start_time";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":start_date", $start_date);
        $stmt->bindParam(":end_date", $end_date);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Add new event
    public function addEvent($data) {
        $query = "INSERT INTO {$this->events_table} 
                  (title, description, event_date, start_time, end_time, category_id, is_all_day, location, priority) 
                  VALUES (:title, :description, :event_date, :start_time, :end_time, :category_id, :is_all_day, :location, :priority)";
        
        $stmt = $this->conn->prepare($query);
        
        // Bind parameters properly
        $stmt->bindParam(":title", $data['title']);
        $stmt->bindParam(":description", $data['description']);
        $stmt->bindParam(":event_date", $data['event_date']);
        $stmt->bindParam(":start_time", $data['start_time']);
        $stmt->bindParam(":end_time", $data['end_time']);
        $stmt->bindParam(":category_id", $data['category_id']);
        $stmt->bindParam(":is_all_day", $data['is_all_day']);
        $stmt->bindParam(":location", $data['location']);
        $stmt->bindParam(":priority", $data['priority']);
        
        return $stmt->execute();
    }

    // Update event
    public function updateEvent($id, $data) {
        $query = "UPDATE {$this->events_table} 
                  SET title = :title, description = :description, event_date = :event_date, 
                      start_time = :start_time, end_time = :end_time, category_id = :category_id, 
                      is_all_day = :is_all_day, location = :location, priority = :priority,
                      updated_at = NOW()
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Bind parameters properly
        $stmt->bindParam(":id", $id);
        $stmt->bindParam(":title", $data['title']);
        $stmt->bindParam(":description", $data['description']);
        $stmt->bindParam(":event_date", $data['event_date']);
        $stmt->bindParam(":start_time", $data['start_time']);
        $stmt->bindParam(":end_time", $data['end_time']);
        $stmt->bindParam(":category_id", $data['category_id']);
        $stmt->bindParam(":is_all_day", $data['is_all_day']);
        $stmt->bindParam(":location", $data['location']);
        $stmt->bindParam(":priority", $data['priority']);
        
        return $stmt->execute();
    }

    // Delete event
    public function deleteEvent($id) {
        $query = "DELETE FROM {$this->events_table} WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }

    // Get event by ID
    public function getEvent($id) {
        $query = "SELECT ce.*, ec.name as category_name, ec.color as category_color 
                  FROM {$this->events_table} ce 
                  LEFT JOIN {$this->categories_table} ec ON ce.category_id = ec.id 
                  WHERE ce.id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get all categories
    public function getCategories() {
        $query = "SELECT * FROM {$this->categories_table} ORDER BY name";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get events for today
    public function getTodayEvents() {
        $today = date('Y-m-d');
        return $this->getEventsByDate($today);
    }

    // Get week range for a given date
    public function getWeekRange($date) {
        $ts = strtotime($date);
        $start = (date('w', $ts) == 0) ? $ts : strtotime('last sunday', $ts);
        $end = strtotime('next saturday', $start);
        
        return [
            'start' => date('Y-m-d', $start),
            'end' => date('Y-m-d', $end)
        ];
    }

    // Added missing method: Get all events
    public function getAllEvents() {
        $query = "SELECT ce.*, ec.name as category_name, ec.color as category_color 
                  FROM {$this->events_table} ce 
                  LEFT JOIN {$this->categories_table} ec ON ce.category_id = ec.id 
                  ORDER BY event_date DESC, start_time DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Added missing method: Get upcoming events
    public function getUpcomingEvents($limit = 10) {
        $query = "SELECT ce.*, ec.name as category_name, ec.color as category_color 
                  FROM {$this->events_table} ce 
                  LEFT JOIN {$this->categories_table} ec ON ce.category_id = ec.id 
                  WHERE event_date >= CURDATE() 
                  ORDER BY event_date ASC, start_time ASC 
                  LIMIT :limit";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Added missing method: Get events by date range
    public function getEventsByDateRange($start_date, $end_date) {
        $query = "SELECT ce.*, ec.name as category_name, ec.color as category_color 
                  FROM {$this->events_table} ce 
                  LEFT JOIN {$this->categories_table} ec ON ce.category_id = ec.id 
                  WHERE event_date BETWEEN :start_date AND :end_date 
                  ORDER BY event_date, start_time";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":start_date", $start_date);
        $stmt->bindParam(":end_date", $end_date);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>