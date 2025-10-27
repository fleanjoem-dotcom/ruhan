<?php
// Calendar.php
class Calendar {
    private $conn;
    private $table_name = "events";

    public function __construct($db) {
        $this->conn = $db;
    }

    // Get events by month (optimized query)
    public function getEventsByMonth($year, $month) {
        try {
            // Validate input
            if (!is_numeric($year) || !is_numeric($month) || $month < 1 || $month > 12) {
                throw new InvalidArgumentException("Invalid year or month");
            }
            
            // Use date range for better performance
            $firstDay = date('Y-m-d', strtotime("$year-$month-01"));
            $lastDay = date('Y-m-t', strtotime($firstDay));
            
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE event_date BETWEEN :first_day AND :last_day
                      ORDER BY event_date, start_time";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":first_day", $firstDay);
            $stmt->bindParam(":last_day", $lastDay);
            $stmt->execute();

            $events = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $date = $row['event_date'];
                if (!isset($events[$date])) {
                    $events[$date] = [];
                }
                $events[$date][] = $row;
            }
            return $events;
        } catch(PDOException $e) {
            error_log("Error getting events: " . $e->getMessage());
            return [];
        } catch(InvalidArgumentException $e) {
            error_log("Invalid argument: " . $e->getMessage());
            return [];
        }
    }

    // Get events by date
    public function getEventsByDate($date) {
        try {
            // Validate date format
            if (!DateTime::createFromFormat('Y-m-d', $date)) {
                throw new InvalidArgumentException("Invalid date format. Use YYYY-MM-DD");
            }
            
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE event_date = :date 
                      ORDER BY start_time";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":date", $date);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting date events: " . $e->getMessage());
            return [];
        } catch(InvalidArgumentException $e) {
            error_log("Invalid argument: " . $e->getMessage());
            return [];
        }
    }

    // Get single event
    public function getEvent($id) {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new InvalidArgumentException("Invalid event ID");
            }
            
            $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result : null;
        } catch(PDOException $e) {
            error_log("Error getting event: " . $e->getMessage());
            return null;
        } catch(InvalidArgumentException $e) {
            error_log("Invalid argument: " . $e->getMessage());
            return null;
        }
    }

    // Add event
    public function addEvent($data) {
        try {
            // Validate required fields
            $required = ['title', 'event_date', 'start_time', 'user_id'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    throw new InvalidArgumentException("Missing required field: $field");
                }
            }
            
            // Validate date format
            if (!DateTime::createFromFormat('Y-m-d', $data['event_date'])) {
                throw new InvalidArgumentException("Invalid event_date format. Use YYYY-MM-DD");
            }

            $query = "INSERT INTO " . $this->table_name . " 
                      (title, description, event_date, start_time, end_time, category_id, is_all_day, location, priority, user_id, created_at) 
                      VALUES (:title, :description, :event_date, :start_time, :end_time, :category_id, :is_all_day, :location, :priority, :user_id, NOW())";
            
            $stmt = $this->conn->prepare($query);
            
            // Handle NULL values for optional fields
            $description = !empty($data['description']) ? $data['description'] : null;
            $end_time = !empty($data['end_time']) ? $data['end_time'] : null;
            $category_id = !empty($data['category_id']) ? $data['category_id'] : null;
            $is_all_day = isset($data['is_all_day']) ? (int)$data['is_all_day'] : 0;
            $location = !empty($data['location']) ? $data['location'] : null;
            $priority = !empty($data['priority']) ? $data['priority'] : 'medium';
            
            $stmt->bindParam(":title", $data['title']);
            $stmt->bindParam(":description", $description);
            $stmt->bindParam(":event_date", $data['event_date']);
            $stmt->bindParam(":start_time", $data['start_time']);
            $stmt->bindParam(":end_time", $end_time);
            $stmt->bindParam(":category_id", $category_id, PDO::PARAM_INT);
            $stmt->bindParam(":is_all_day", $is_all_day, PDO::PARAM_INT);
            $stmt->bindParam(":location", $location);
            $stmt->bindParam(":priority", $priority);
            $stmt->bindParam(":user_id", $data['user_id'], PDO::PARAM_INT);

            if ($stmt->execute()) {
                return $this->conn->lastInsertId(); // Return the ID of the created event
            }
            return false;
        } catch(PDOException $e) {
            error_log("Error adding event: " . $e->getMessage());
            return false;
        } catch(InvalidArgumentException $e) {
            error_log("Invalid argument: " . $e->getMessage());
            return false;
        }
    }

    // Update event
    public function updateEvent($id, $data) {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new InvalidArgumentException("Invalid event ID");
            }
            
            // Validate date format if provided
            if (isset($data['event_date']) && !DateTime::createFromFormat('Y-m-d', $data['event_date'])) {
                throw new InvalidArgumentException("Invalid event_date format. Use YYYY-MM-DD");
            }

            // Build dynamic update query
            $fields = [];
            $params = [':id' => $id];
            
            $updatableFields = [
                'title', 'description', 'event_date', 'start_time', 'end_time',
                'category_id', 'is_all_day', 'location', 'priority'
            ];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                throw new InvalidArgumentException("No fields to update");
            }
            
            $fields[] = "updated_at = NOW()";
            
            $query = "UPDATE " . $this->table_name . " 
                      SET " . implode(', ', $fields) . " 
                      WHERE id = :id";
            
            $stmt = $this->conn->prepare($query);
            
            // Bind all parameters
            foreach ($params as $key => &$value) {
                $paramType = PDO::PARAM_STR;
                if ($key === ':id' || $key === ':category_id' || $key === ':user_id') {
                    $paramType = PDO::PARAM_INT;
                } elseif ($key === ':is_all_day') {
                    $value = (int)$value;
                    $paramType = PDO::PARAM_INT;
                }
                $stmt->bindParam($key, $value, $paramType);
            }

            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error updating event: " . $e->getMessage());
            return false;
        } catch(InvalidArgumentException $e) {
            error_log("Invalid argument: " . $e->getMessage());
            return false;
        }
    }

    // Delete event
    public function deleteEvent($id) {
        try {
            if (!is_numeric($id) || $id <= 0) {
                throw new InvalidArgumentException("Invalid event ID");
            }
            
            $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch(PDOException $e) {
            error_log("Error deleting event: " . $e->getMessage());
            return false;
        } catch(InvalidArgumentException $e) {
            error_log("Invalid argument: " . $e->getMessage());
            return false;
        }
    }

    // Get categories
    public function getCategories() {
        try {
            $query = "SELECT * FROM event_categories ORDER BY name";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting categories: " . $e->getMessage());
            return [];
        }
    }

    // Search events
    public function searchEvents($query, $userId = null) {
        try {
            if (empty(trim($query))) {
                throw new InvalidArgumentException("Search query cannot be empty");
            }
            
            $searchQuery = "SELECT * FROM " . $this->table_name . " 
                           WHERE (title LIKE :query OR description LIKE :query)";
            
            // Optional: filter by user ID
            if ($userId !== null) {
                $searchQuery .= " AND user_id = :user_id";
            }
            
            $searchQuery .= " ORDER BY event_date, start_time";
            
            $stmt = $this->conn->prepare($searchQuery);
            $searchTerm = "%" . trim($query) . "%";
            $stmt->bindParam(":query", $searchTerm);
            
            if ($userId !== null) {
                $stmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
            }
            
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error searching events: " . $e->getMessage());
            return [];
        } catch(InvalidArgumentException $e) {
            error_log("Invalid argument: " . $e->getMessage());
            return [];
        }
    }

    // New method: Get upcoming events
    public function getUpcomingEvents($limit = 10, $userId = null) {
        try {
            $query = "SELECT * FROM " . $this->table_name . " 
                      WHERE event_date >= CURDATE()";
            
            if ($userId !== null) {
                $query .= " AND user_id = :user_id";
            }
            
            $query .= " ORDER BY event_date, start_time LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(":limit", (int)$limit, PDO::PARAM_INT);
            
            if ($userId !== null) {
                $stmt->bindParam(":user_id", $userId, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(PDOException $e) {
            error_log("Error getting upcoming events: " . $e->getMessage());
            return [];
        }
    }
}
?>