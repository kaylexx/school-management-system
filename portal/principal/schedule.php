<?php
session_start();

// Check if user is logged in and is a principal
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 2) {
    header('Location: ../index.php');
    exit();
}

$principalID = $_SESSION['userID'];
$principalName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Database connection
require_once('../../essentials/config.php');

// Handle AJAX requests for schedule management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit();
    }
    
    $action = $_POST['action'] ?? '';
    
    switch($action) {
        case 'get_schedule_data':
            echo getScheduleData($dbh, $_POST);
            exit();
        case 'add_schedule':
            echo handleAddSchedule($dbh, $_POST);
            exit();
        case 'edit_schedule':
            echo handleEditSchedule($dbh, $_POST);
            exit();
        case 'delete_schedule':
            echo handleDeleteSchedule($dbh, $_POST);
            exit();
        case 'get_schedule_details':
            echo getScheduleDetails($dbh, $_POST['schedule_id']);
            exit();
        case 'check_conflicts':
            echo checkScheduleConflicts($dbh, $_POST);
            exit();
        case 'get_available_resources':
            echo getAvailableResources($dbh, $_POST);
            exit();
        case 'add_event':
            echo handleAddEvent($dbh, $_POST);
            exit();
        case 'get_events':
            echo getEvents($dbh, $_POST);
            exit();
        case 'bulk_schedule_action':
            echo handleBulkScheduleAction($dbh, $_POST);
            exit();
    }
}

// Initialize variables and filters
$currentDate = date('Y-m-d');
$currentWeek = date('Y-m-d', strtotime('monday this week'));
$viewType = $_GET['view'] ?? 'calendar';
$selectedDate = $_GET['date'] ?? $currentDate;
$teacherFilter = $_GET['teacher'] ?? '';
$subjectFilter = $_GET['subject'] ?? '';
$classFilter = $_GET['class'] ?? '';
$searchQuery = $_GET['search'] ?? '';

// Get dashboard statistics
$scheduleStats = [];
$todaySchedules = [];
$upcomingEvents = [];
$conflicts = [];

try {
    error_log("DEBUG: Starting schedule management system");
    
    // Get schedule statistics - Fixed for actual database structure
    $sql = "SELECT 
            COUNT(DISTINCT ts.scheduleID) as totalSchedules,
            COUNT(DISTINCT CASE WHEN ts.dayOfWeek = DAYNAME(CURDATE()) THEN ts.scheduleID END) as todaySchedules,
            COUNT(DISTINCT ts.teacherID) as activeTeachers,
            COUNT(DISTINCT ts.classID) as scheduledClasses,
            COUNT(DISTINCT ts.scheduleID) as activeSchedules
            FROM teacherschedule ts";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute();
    $scheduleStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get today's schedules
    $todaySchedules = getTodaySchedules($dbh);
    
    // Get upcoming events (next 7 days)
    $upcomingEvents = getUpcomingEvents($dbh);
    
    // Check for scheduling conflicts
    $conflicts = checkAllConflicts($dbh);
    
    error_log("DEBUG: Schedule stats loaded successfully");
    
} catch(PDOException $e) {
    error_log("Schedule Management DB Error: " . $e->getMessage());
    $scheduleStats = [
        'totalSchedules' => 0, 'todaySchedules' => 0, 
        'activeTeachers' => 0, 'scheduledClasses' => 0, 'activeSchedules' => 0
    ];
}

// AJAX Handler Functions

/**
 * Get schedule data based on filters and view type
 */
function getScheduleData($dbh, $data) {
    try {
        $viewType = $data['view_type'] ?? 'week';
        $date = $data['date'] ?? date('Y-m-d');
        $teacherFilter = $data['teacher_filter'] ?? '';
        $subjectFilter = $data['subject_filter'] ?? '';
        $classFilter = $data['class_filter'] ?? '';
        
        $sql = "SELECT 
                ts.scheduleID,
                ts.teacherID,
                ts.classID,
                ts.subjectID,
                ts.dayOfWeek,
                ts.period,
                ts.startTime,
                ts.endTime,
                CONCAT(u_teacher.firstName, ' ', u_teacher.surName) as teacherName,
                ct.className,
                s.subjectName,
                COUNT(DISTINCT ss.studentID) as studentCount
                FROM teacherschedule ts
                INNER JOIN usertable u_teacher ON ts.teacherID = u_teacher.userID
                INNER JOIN classtable ct ON ts.classID = ct.classID
                INNER JOIN subjects s ON ts.subjectID = s.subjectID
                LEFT JOIN studentschedule ss ON ts.scheduleID = ss.scheduleID
                WHERE 1=1";
        
        $params = [];
        
        // Apply filters
        if (!empty($teacherFilter)) {
            $sql .= " AND ts.teacherID = :teacherFilter";
            $params[':teacherFilter'] = $teacherFilter;
        }
        
        if (!empty($subjectFilter)) {
            $sql .= " AND ts.subjectID = :subjectFilter";
            $params[':subjectFilter'] = $subjectFilter;
        }
        
        if (!empty($classFilter)) {
            $sql .= " AND ts.classID = :classFilter";
            $params[':classFilter'] = $classFilter;
        }
        
        // Date range filter based on view type
        if ($viewType === 'day') {
            $dayName = date('l', strtotime($date)); // Monday, Tuesday, etc.
            $sql .= " AND ts.dayOfWeek = :dayOfWeek";
            $params[':dayOfWeek'] = $dayName;
        }
        // For week view, show all weekdays (no additional filter needed)
        
        $sql .= " GROUP BY ts.scheduleID ORDER BY 
                  FIELD(ts.dayOfWeek, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
                  FIELD(ts.period, '1st', '2nd', '3rd', '4th', '5th', '6th'), 
                  ts.startTime";
        
        $stmt = $dbh->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format schedules for calendar display
        $formattedSchedules = [];
        foreach ($schedules as $schedule) {
            // Convert day name to number for calendar
            $dayNumbers = [
                'Sunday' => 0, 'Monday' => 1, 'Tuesday' => 2, 'Wednesday' => 3,
                'Thursday' => 4, 'Friday' => 5, 'Saturday' => 6
            ];
            $schedule['dayOfWeekNumber'] = $dayNumbers[$schedule['dayOfWeek']] ?? 1;
            $schedule['dayName'] = $schedule['dayOfWeek'];
            $schedule['timeRange'] = $schedule['startTime'] . ' - ' . $schedule['endTime'];
            $schedule['displayTitle'] = $schedule['subjectName'] . ' (' . $schedule['className'] . ')';
            $formattedSchedules[] = $schedule;
        }
        
        return json_encode(['success' => true, 'schedules' => $formattedSchedules]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Add new schedule entry
 */
function handleAddSchedule($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        // Validate required fields
        $required = ['teacherID', 'classID', 'subjectID', 'dayOfWeek', 'period', 'startTime', 'endTime'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception("Field {$field} is required");
            }
        }
        
        // Check for conflicts before adding
        $conflicts = checkScheduleConflictsForNew($dbh, $data);
        if (!empty($conflicts)) {
            throw new Exception("Schedule conflict detected: " . implode(', ', $conflicts));
        }
        
        // Insert into teacherschedule
        $sql = "INSERT INTO teacherschedule 
                (teacherID, classID, subjectID, dayOfWeek, period, startTime, endTime, room, status, createdBy, createdDate) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['teacherID'],
            $data['classID'],
            $data['subjectID'],
            $data['dayOfWeek'],
            $data['period'],
            $data['startTime'],
            $data['endTime'],
            $data['room'] ?? '',
            $_SESSION['userID'],
            date('Y-m-d H:i:s')
        ]);
        
        $scheduleID = $dbh->lastInsertId();
        
        // Auto-assign students from the class to this schedule
        if (isset($data['auto_assign_students']) && $data['auto_assign_students']) {
            assignStudentsToSchedule($dbh, $scheduleID, $data['classID']);
        }
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Schedule created successfully', 'schedule_id' => $scheduleID]);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Edit existing schedule
 */
function handleEditSchedule($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        if (empty($data['schedule_id'])) {
            throw new Exception("Schedule ID is required");
        }
        
        // Check for conflicts before updating (excluding current schedule)
        $conflicts = checkScheduleConflictsForEdit($dbh, $data, $data['schedule_id']);
        if (!empty($conflicts)) {
            throw new Exception("Schedule conflict detected: " . implode(', ', $conflicts));
        }
        
        // Update teacherschedule
        $sql = "UPDATE teacherschedule SET 
                teacherID = ?, classID = ?, subjectID = ?, dayOfWeek = ?, 
                period = ?, startTime = ?, endTime = ?, room = ?,
                modifiedBy = ?, modifiedDate = ?
                WHERE scheduleID = ?";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['teacherID'],
            $data['classID'],
            $data['subjectID'],
            $data['dayOfWeek'],
            $data['period'],
            $data['startTime'],
            $data['endTime'],
            $data['room'] ?? '',
            $_SESSION['userID'],
            date('Y-m-d H:i:s'),
            $data['schedule_id']
        ]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Schedule updated successfully']);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Delete schedule
 */
function handleDeleteSchedule($dbh, $data) {
    try {
        $dbh->beginTransaction();
        
        if (empty($data['schedule_id'])) {
            throw new Exception("Schedule ID is required");
        }
        
        // Check if there are student assignments
        $stmt = $dbh->prepare("SELECT COUNT(*) FROM studentschedule WHERE scheduleID = ?");
        $stmt->execute([$data['schedule_id']]);
        $studentCount = $stmt->fetchColumn();
        
        if ($studentCount > 0 && !isset($data['force_delete'])) {
            return json_encode([
                'success' => false, 
                'message' => "Schedule has {$studentCount} student assignments. Force delete?",
                'has_dependencies' => true,
                'dependency_count' => $studentCount
            ]);
        }
        
        // Remove student assignments first
        $stmt = $dbh->prepare("DELETE FROM studentschedule WHERE scheduleID = ?");
        $stmt->execute([$data['schedule_id']]);
        
        // Delete the schedule
        $stmt = $dbh->prepare("DELETE FROM teacherschedule WHERE scheduleID = ?");
        $stmt->execute([$data['schedule_id']]);
        
        $dbh->commit();
        return json_encode(['success' => true, 'message' => 'Schedule deleted successfully']);
        
    } catch (Exception $e) {
        $dbh->rollBack();
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Get detailed schedule information
 */
function getScheduleDetails($dbh, $scheduleId) {
    try {
        $sql = "SELECT 
                ts.*,
                CONCAT(u_teacher.firstName, ' ', u_teacher.surName) as teacherName,
                u_teacher.email as teacherEmail,
                ct.className,
                s.subjectName,
                COUNT(DISTINCT ss.studentID) as enrolledStudents
                FROM teacherschedule ts
                INNER JOIN usertable u_teacher ON ts.teacherID = u_teacher.userID
                INNER JOIN classtable ct ON ts.classID = ct.classID
                INNER JOIN subjects s ON ts.subjectID = s.subjectID
                LEFT JOIN studentschedule ss ON ts.scheduleID = ss.scheduleID
                WHERE ts.scheduleID = ?
                GROUP BY ts.scheduleID";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$scheduleId]);
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$schedule) {
            throw new Exception("Schedule not found");
        }
        
        // Get enrolled students
        $studentsSql = "SELECT 
                       s.studentID,
                       u.firstName,
                       u.surName,
                       u.email,
                       ss.enrolledDate,
                       ss.status
                       FROM studentschedule ss
                       INNER JOIN student s ON ss.studentID = s.studentID
                       INNER JOIN usertable u ON s.studentID = u.userID
                       WHERE ss.scheduleID = ?";
        
        $stmt = $dbh->prepare($studentsSql);
        $stmt->execute([$scheduleId]);
        $schedule['students'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return json_encode(['success' => true, 'schedule' => $schedule]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Check for scheduling conflicts
 */
function checkScheduleConflicts($dbh, $data) {
    try {
        $conflicts = [];
        
        // Check teacher double-booking
        $sql = "SELECT COUNT(*) as conflicts
                FROM teacherschedule ts
                WHERE ts.teacherID = ? 
                AND ts.dayOfWeek = ? 
                AND ts.status = 'active'
                AND (
                    (ts.startTime <= ? AND ts.endTime > ?) OR
                    (ts.startTime < ? AND ts.endTime >= ?) OR
                    (ts.startTime >= ? AND ts.endTime <= ?)
                )";
        
        if (isset($data['exclude_schedule_id'])) {
            $sql .= " AND ts.scheduleID != ?";
        }
        
        $params = [
            $data['teacherID'],
            $data['dayOfWeek'],
            $data['startTime'], $data['startTime'],
            $data['endTime'], $data['endTime'],
            $data['startTime'], $data['endTime']
        ];
        
        if (isset($data['exclude_schedule_id'])) {
            $params[] = $data['exclude_schedule_id'];
        }
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['conflicts'] > 0) {
            $conflicts[] = "Teacher is already scheduled at this time";
        }
        
        // Check room conflicts
        if (!empty($data['room'])) {
            $sql = "SELECT COUNT(*) as conflicts
                    FROM teacherschedule ts
                    WHERE ts.room = ? 
                    AND ts.dayOfWeek = ? 
                    AND ts.status = 'active'
                    AND (
                        (ts.startTime <= ? AND ts.endTime > ?) OR
                        (ts.startTime < ? AND ts.endTime >= ?) OR
                        (ts.startTime >= ? AND ts.endTime <= ?)
                    )";
            
            if (isset($data['exclude_schedule_id'])) {
                $sql .= " AND ts.scheduleID != ?";
            }
            
            $params = [
                $data['room'],
                $data['dayOfWeek'],
                $data['startTime'], $data['startTime'],
                $data['endTime'], $data['endTime'],
                $data['startTime'], $data['endTime']
            ];
            
            if (isset($data['exclude_schedule_id'])) {
                $params[] = $data['exclude_schedule_id'];
            }
            
            $stmt = $dbh->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['conflicts'] > 0) {
                $conflicts[] = "Room is already booked at this time";
            }
        }
        
        return json_encode(['success' => true, 'conflicts' => $conflicts, 'has_conflicts' => count($conflicts) > 0]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Get available resources (teachers, rooms, etc.)
 */
function getAvailableResources($dbh, $data) {
    try {
        $dayOfWeek = $data['dayOfWeek'];
        $startTime = $data['startTime'];
        $endTime = $data['endTime'];
        
        // Get available teachers
        $sql = "SELECT u.userID, CONCAT(u.firstName, ' ', u.surName) as name
                FROM usertable u
                WHERE u.categoryID IN (3, 4) 
                AND u.userID NOT IN (
                    SELECT ts.teacherID
                    FROM teacherschedule ts
                    WHERE ts.dayOfWeek = ? 
                    AND ts.status = 'active'
                    AND (
                        (ts.startTime <= ? AND ts.endTime > ?) OR
                        (ts.startTime < ? AND ts.endTime >= ?) OR
                        (ts.startTime >= ? AND ts.endTime <= ?)
                    )
                )
                ORDER BY u.firstName, u.surName";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $dayOfWeek,
            $startTime, $startTime,
            $endTime, $endTime,
            $startTime, $endTime
        ]);
        $availableTeachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get all subjects and classes (these don't have time conflicts)
        $stmt = $dbh->prepare("SELECT subjectID, subjectName FROM subjects ORDER BY subjectName");
        $stmt->execute();
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $dbh->prepare("SELECT classID, className FROM classtable ORDER BY className");
        $stmt->execute();
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return json_encode([
            'success' => true,
            'available_teachers' => $availableTeachers,
            'subjects' => $subjects,
            'classes' => $classes
        ]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

/**
 * Event management functions
 */
function handleAddEvent($dbh, $data) {
    try {
        // Create events table if it doesn't exist
        $createTable = "CREATE TABLE IF NOT EXISTS school_events (
            eventID INT PRIMARY KEY AUTO_INCREMENT,
            eventName VARCHAR(255) NOT NULL,
            eventType ENUM('exam', 'holiday', 'assembly', 'meeting', 'other') DEFAULT 'other',
            eventDate DATE NOT NULL,
            startTime TIME,
            endTime TIME,
            description TEXT,
            location VARCHAR(255),
            createdBy INT,
            createdDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('active', 'cancelled') DEFAULT 'active'
        )";
        
        $dbh->exec($createTable);
        
        $sql = "INSERT INTO school_events 
                (eventName, eventType, eventDate, startTime, endTime, description, location, createdBy) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([
            $data['eventName'],
            $data['eventType'],
            $data['eventDate'],
            $data['startTime'] ?? null,
            $data['endTime'] ?? null,
            $data['description'] ?? '',
            $data['location'] ?? '',
            $_SESSION['userID']
        ]);
        
        return json_encode(['success' => true, 'message' => 'Event created successfully']);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function getEvents($dbh, $data) {
    try {
        $startDate = $data['start_date'] ?? date('Y-m-d');
        $endDate = $data['end_date'] ?? date('Y-m-d', strtotime('+30 days'));
        
        $sql = "SELECT * FROM school_events 
                WHERE eventDate BETWEEN ? AND ? 
                AND status = 'active'
                ORDER BY eventDate, startTime";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$startDate, $endDate]);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return json_encode(['success' => true, 'events' => $events]);
        
    } catch (Exception $e) {
        return json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Helper Functions

function getTodaySchedules($dbh) {
    try {
        $dayOfWeek = date('w'); // 0 = Sunday, 1 = Monday, etc.
        
        $sql = "SELECT 
                ts.scheduleID,
                ts.period,
                ts.startTime,
                ts.endTime,
                ts.room,
                CONCAT(u_teacher.firstName, ' ', u_teacher.surName) as teacherName,
                ct.className,
                s.subjectName,
                COUNT(DISTINCT ss.studentID) as studentCount
                FROM teacherschedule ts
                INNER JOIN usertable u_teacher ON ts.teacherID = u_teacher.userID
                INNER JOIN classtable ct ON ts.classID = ct.classID
                INNER JOIN subjects s ON ts.subjectID = s.subjectID
                LEFT JOIN studentschedule ss ON ts.scheduleID = ss.scheduleID
                WHERE ts.dayOfWeek = ? AND ts.status = 'active'
                GROUP BY ts.scheduleID
                ORDER BY ts.period, ts.startTime";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$dayOfWeek]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        return [];
    }
}

function getUpcomingEvents($dbh) {
    try {
        $sql = "SELECT * FROM school_events 
                WHERE eventDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                AND status = 'active'
                ORDER BY eventDate, startTime
                LIMIT 10";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        return [];
    }
}

function checkAllConflicts($dbh) {
    try {
        $conflicts = [];
        
        // Check for teacher double-booking
        $sql = "SELECT 
                t1.scheduleID as schedule1,
                t2.scheduleID as schedule2,
                CONCAT(u.firstName, ' ', u.surName) as teacherName,
                t1.dayOfWeek,
                t1.startTime,
                t1.endTime
                FROM teacherschedule t1
                JOIN teacherschedule t2 ON t1.teacherID = t2.teacherID 
                    AND t1.dayOfWeek = t2.dayOfWeek
                    AND t1.scheduleID < t2.scheduleID
                    AND t1.status = 'active' AND t2.status = 'active'
                    AND (
                        (t1.startTime <= t2.startTime AND t1.endTime > t2.startTime) OR
                        (t1.startTime < t2.endTime AND t1.endTime >= t2.endTime) OR
                        (t1.startTime >= t2.startTime AND t1.endTime <= t2.endTime)
                    )
                JOIN usertable u ON t1.teacherID = u.userID
                LIMIT 20";
        
        $stmt = $dbh->prepare($sql);
        $stmt->execute();
        $teacherConflicts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($teacherConflicts as $conflict) {
            $conflicts[] = [
                'type' => 'teacher_conflict',
                'message' => "Teacher {$conflict['teacherName']} has overlapping schedules",
                'details' => $conflict
            ];
        }
        
        return $conflicts;
        
    } catch (Exception $e) {
        return [];
    }
}

function checkScheduleConflictsForNew($dbh, $data) {
    $conflicts = [];
    
    // Check teacher availability
    $sql = "SELECT COUNT(*) FROM teacherschedule 
            WHERE teacherID = ? AND dayOfWeek = ? AND status = 'active'
            AND (
                (startTime <= ? AND endTime > ?) OR
                (startTime < ? AND endTime >= ?) OR
                (startTime >= ? AND endTime <= ?)
            )";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute([
        $data['teacherID'], $data['dayOfWeek'],
        $data['startTime'], $data['startTime'],
        $data['endTime'], $data['endTime'],
        $data['startTime'], $data['endTime']
    ]);
    
    if ($stmt->fetchColumn() > 0) {
        $conflicts[] = "Teacher is already scheduled during this time";
    }
    
    return $conflicts;
}

function checkScheduleConflictsForEdit($dbh, $data, $excludeScheduleId) {
    $conflicts = [];
    
    // Check teacher availability (excluding current schedule)
    $sql = "SELECT COUNT(*) FROM teacherschedule 
            WHERE teacherID = ? AND dayOfWeek = ? AND status = 'active' AND scheduleID != ?
            AND (
                (startTime <= ? AND endTime > ?) OR
                (startTime < ? AND endTime >= ?) OR
                (startTime >= ? AND endTime <= ?)
            )";
    
    $stmt = $dbh->prepare($sql);
    $stmt->execute([
        $data['teacherID'], $data['dayOfWeek'], $excludeScheduleId,
        $data['startTime'], $data['startTime'],
        $data['endTime'], $data['endTime'],
        $data['startTime'], $data['endTime']
    ]);
    
    if ($stmt->fetchColumn() > 0) {
        $conflicts[] = "Teacher is already scheduled during this time";
    }
    
    return $conflicts;
}

function assignStudentsToSchedule($dbh, $scheduleID, $classID) {
    try {
        // Get all students in the class
        $sql = "SELECT studentID FROM student WHERE classID = ?";
        $stmt = $dbh->prepare($sql);
        $stmt->execute([$classID]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Assign each student to the schedule
        $insertSql = "INSERT INTO studentschedule (scheduleID, studentID, enrolledDate, status) VALUES (?, ?, ?, 'enrolled')";
        $insertStmt = $dbh->prepare($insertSql);
        
        foreach ($students as $student) {
            $insertStmt->execute([$scheduleID, $student['studentID'], date('Y-m-d')]);
        }
        
    } catch (Exception $e) {
        error_log("Error assigning students to schedule: " . $e->getMessage());
    }
}

// Get filter options for dropdowns
try {
    $teachers = $dbh->query("SELECT userID, CONCAT(firstName, ' ', surName) as name FROM usertable WHERE categoryID IN (3, 4) ORDER BY firstName, surName")->fetchAll(PDO::FETCH_ASSOC);
    $subjects = $dbh->query("SELECT subjectID, subjectName FROM subjects ORDER BY subjectName")->fetchAll(PDO::FETCH_ASSOC);
    $classes = $dbh->query("SELECT classID, className FROM classtable ORDER BY className")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $teachers = $subjects = $classes = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Schedule Management - Maryland Public School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
            --principal-primary: #7c4dff;
            --principal-secondary: #9c27b0;
            --principal-dark: #512da8;
            --principal-light: #d1c4e9;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* Sidebar */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--principal-primary) 10%, var(--principal-dark) 100%);
            padding: 0;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,.8);
            padding: 1rem;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }

        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255,255,255,.1);
        }

        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255,255,255,.15);
            border-left: 3px solid #fff;
        }

        .sidebar .nav-link i {
            margin-right: 0.5rem;
            width: 20px;
        }

        /* Dashboard Cards */
        .dashboard-card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .dashboard-card:hover {
            transform: translateY(-3px);
        }

        .dashboard-card .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 700;
            color: var(--principal-primary);
        }

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--principal-primary);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Schedule Calendar Styles */
        .fc-theme-standard .fc-toolbar {
            background: var(--principal-primary);
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 1rem;
        }

        .fc-toolbar-title {
            color: white !important;
            font-size: 1.5rem;
        }

        .fc-button-primary {
            background-color: rgba(255,255,255,0.2) !important;
            border-color: rgba(255,255,255,0.3) !important;
            color: white !important;
        }

        .fc-button-primary:hover {
            background-color: rgba(255,255,255,0.3) !important;
        }

        .fc-event {
            background-color: var(--principal-secondary);
            border-color: var(--principal-secondary);
            border-radius: 6px;
            padding: 2px 6px;
            font-size: 0.8rem;
        }

        .fc-event:hover {
            background-color: var(--principal-dark);
        }

        /* Schedule Table */
        .schedule-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .schedule-table th {
            background: linear-gradient(135deg, var(--principal-primary), var(--principal-secondary));
            color: white;
            font-weight: 600;
            padding: 12px;
            border: none;
        }

        .schedule-table td {
            padding: 12px;
            vertical-align: middle;
            border-bottom: 1px solid #e9ecef;
        }

        .schedule-table tr:hover {
            background-color: #f8f9fc;
        }

        /* Period Grid */
        .period-grid {
            display: grid;
            grid-template-columns: 100px repeat(5, 1fr);
            gap: 10px;
            margin-bottom: 2rem;
        }

        .period-header {
            background: var(--principal-primary);
            color: white;
            padding: 10px;
            text-align: center;
            border-radius: 8px;
            font-weight: 600;
        }

        .period-slot {
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 10px;
            min-height: 80px;
            transition: all 0.3s;
            cursor: pointer;
        }

        .period-slot:hover {
            border-color: var(--principal-primary);
            transform: translateY(-2px);
        }

        .period-slot.occupied {
            background: linear-gradient(135deg, var(--principal-light), rgba(124, 77, 255, 0.1));
            border-color: var(--principal-primary);
        }

        .schedule-item {
            font-size: 0.85rem;
            line-height: 1.3;
        }

        .schedule-item .subject {
            font-weight: 600;
            color: var(--principal-dark);
        }

        .schedule-item .teacher {
            color: #666;
            font-size: 0.75rem;
        }

        /* Conflict Alert */
        .conflict-alert {
            background: linear-gradient(45deg, #ff6b6b, #ffd93d);
            color: #333;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.02); }
            100% { transform: scale(1); }
        }

        /* Filter Controls */
        .filter-controls {
            background: linear-gradient(135deg, var(--principal-primary), var(--principal-secondary));
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .filter-controls .form-control,
        .filter-controls .form-select {
            background: rgba(255,255,255,0.9);
            border: none;
            border-radius: 8px;
        }

        /* View Toggle */
        .view-toggle {
            background: white;
            border-radius: 10px;
            padding: 0.5rem;
            display: inline-flex;
            gap: 0.25rem;
            margin-bottom: 1rem;
        }

        .view-toggle .btn {
            border-radius: 8px;
            border: none;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .view-toggle .btn.active {
            background: var(--principal-primary);
            color: white;
        }

        /* Modal Enhancements */
        .modal-content {
            border-radius: 15px;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--principal-primary), var(--principal-secondary));
            color: white;
            border-radius: 15px 15px 0 0;
        }

        /* Time Selector */
        .time-selector {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            align-items: center;
        }

        /* Quick Actions */
        .quick-actions {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 1000;
        }

        .quick-action-btn {
            background: linear-gradient(135deg, var(--principal-primary), var(--principal-secondary));
            color: white;
            border: none;
            border-radius: 50px;
            width: 60px;
            height: 60px;
            font-size: 1.5rem;
            box-shadow: 0 4px 15px rgba(124, 77, 255, 0.4);
            transition: all 0.3s;
            margin-bottom: 1rem;
        }

        .quick-action-btn:hover {
            transform: scale(1.1);
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .period-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-controls .row > div {
                margin-bottom: 1rem;
            }
        }

        .calendar-container {
            background: white;
            border-radius: 10px;
            padding: 0;
            overflow: hidden;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 sidebar">
                <div class="p-3">
                    <h5 class="text-white text-center mb-4">
                        <i class="fas fa-university"></i> Maryland Public School
                    </h5>
                    <p class="text-white text-center small">Principal Portal</p>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-users"></i> Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="teachers.php">
                                <i class="fas fa-chalkboard-teacher"></i> Teachers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="parents.php">
                                <i class="fas fa-user-friends"></i> Parents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="schedule.php">
                                <i class="fas fa-calendar-alt"></i> Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="analytics.php">
                                <i class="fas fa-chart-line"></i> Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="communications.php">
                                <i class="fas fa-comments"></i> Communications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-file-alt"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="administration.php">
                                <i class="fas fa-cogs"></i> Administration
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="fas fa-user"></i> Profile
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4" style="margin-left: 16.66%;">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <div>
                        <h2><i class="fas fa-calendar-alt me-2"></i>Schedule Management</h2>
                        <p class="text-muted mb-0">Manage school schedules, classes, and events</p>
                    </div>
                    <div class="text-end">
                        <button class="btn btn-info me-2" onclick="exportScheduleData()">
                            <i class="fas fa-download me-2"></i>Export Schedule
                        </button>
                        <button class="btn btn-warning me-2" onclick="showEventModal()">
                            <i class="fas fa-calendar-plus me-2"></i>Add Event
                        </button>
                        <button class="btn btn-success" onclick="showScheduleModal()">
                            <i class="fas fa-plus me-2"></i>Add Schedule
                        </button>
                    </div>
                </div>

                <!-- Conflict Alerts -->
                <?php if(count($conflicts) > 0): ?>
                <div class="conflict-alert">
                    <h6 class="mb-2">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Scheduling Conflicts Detected (<?php echo count($conflicts); ?>)
                    </h6>
                    <div class="row">
                        <?php foreach(array_slice($conflicts, 0, 3) as $conflict): ?>
                        <div class="col-md-4">
                            <small><strong><?php echo ucfirst($conflict['type']); ?>:</strong> <?php echo htmlspecialchars($conflict['message']); ?></small>
                        </div>
                        <?php endforeach; ?>
                        <?php if(count($conflicts) > 3): ?>
                        <div class="col-md-4">
                            <button class="btn btn-sm btn-dark" onclick="showAllConflicts()">
                                <i class="fas fa-list me-1"></i>View All (<?php echo count($conflicts); ?>)
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Schedule Statistics -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value" style="color: var(--principal-primary);"><?php echo $scheduleStats['totalSchedules'] ?? 0; ?></div>
                            <div class="stat-label">Total Schedules</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-success"><?php echo $scheduleStats['todaySchedules'] ?? 0; ?></div>
                            <div class="stat-label">Today's Classes</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-info"><?php echo $scheduleStats['activeTeachers'] ?? 0; ?></div>
                            <div class="stat-label">Active Teachers</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-primary"><?php echo $scheduleStats['scheduledClasses'] ?? 0; ?></div>
                            <div class="stat-label">Scheduled Classes</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-warning"><?php echo count($conflicts); ?></div>
                            <div class="stat-label">Conflicts</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card text-center">
                            <div class="stat-value text-secondary"><?php echo count($upcomingEvents); ?></div>
                            <div class="stat-label">Upcoming Events</div>
                        </div>
                    </div>
                </div>

                <!-- Filter Controls -->
                <div class="filter-controls">
                    <form method="GET" class="row g-3" id="filterForm">
                        <div class="col-md-3">
                            <label class="form-label">Search</label>
                            <input type="text" class="form-control" name="search" placeholder="Search schedules..." 
                                   value="<?php echo htmlspecialchars($searchQuery); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Teacher</label>
                            <select class="form-select" name="teacher">
                                <option value="">All Teachers</option>
                                <?php foreach($teachers as $teacher): ?>
                                <option value="<?php echo $teacher['userID']; ?>" <?php echo $teacherFilter == $teacher['userID'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($teacher['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Subject</label>
                            <select class="form-select" name="subject">
                                <option value="">All Subjects</option>
                                <?php foreach($subjects as $subject): ?>
                                <option value="<?php echo $subject['subjectID']; ?>" <?php echo $subjectFilter == $subject['subjectID'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['subjectName']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Class</label>
                            <select class="form-select" name="class">
                                <option value="">All Classes</option>
                                <?php foreach($classes as $class): ?>
                                <option value="<?php echo $class['classID']; ?>" <?php echo $classFilter == $class['classID'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['className']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-light w-100">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="button" class="btn btn-light w-100" onclick="clearFilters()">
                                <i class="fas fa-times me-2"></i>Clear
                            </button>
                        </div>
                    </form>
                </div>

                <!-- View Toggle -->
                <div class="view-toggle mb-3">
                    <button class="btn active" id="calendarViewBtn" onclick="switchView('calendar')">
                        <i class="fas fa-calendar-alt me-1"></i>Calendar
                    </button>
                    <button class="btn" id="gridViewBtn" onclick="switchView('grid')">
                        <i class="fas fa-th me-1"></i>Grid
                    </button>
                    <button class="btn" id="tableViewBtn" onclick="switchView('table')">
                        <i class="fas fa-table me-1"></i>Table
                    </button>
                </div>

                <!-- Calendar View -->
                <div id="calendarView" class="view-content">
                    <div class="dashboard-card calendar-container">
                        <div id="calendar"></div>
                    </div>
                </div>

                <!-- Grid View -->
                <div id="gridView" class="view-content" style="display: none;">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <h6 class="m-0 font-weight-bold">Weekly Schedule Grid</h6>
                        </div>
                        <div class="card-body">
                            <div id="scheduleGrid">
                                <!-- Grid will be loaded here via JavaScript -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Table View -->
                <div id="tableView" class="view-content" style="display: none;">
                    <div class="dashboard-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold">Schedule List</h6>
                            <button class="btn btn-sm btn-primary" onclick="refreshTableView()">
                                <i class="fas fa-sync me-1"></i>Refresh
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table schedule-table" id="scheduleTable">
                                    <thead>
                                        <tr>
                                            <th>Day</th>
                                            <th>Time</th>
                                            <th>Subject</th>
                                            <th>Teacher</th>
                                            <th>Class</th>
                                            <th>Room</th>
                                            <th>Students</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="scheduleTableBody">
                                        <!-- Table content will be loaded here via JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Schedule Quick View -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Today's Schedule</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($todaySchedules) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Period</th>
                                                    <th>Time</th>
                                                    <th>Subject</th>
                                                    <th>Teacher</th>
                                                    <th>Class</th>
                                                    <th>Room</th>
                                                    <th>Students</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($todaySchedules as $schedule): ?>
                                                <tr>
                                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($schedule['period']); ?></span></td>
                                                    <td><?php echo htmlspecialchars($schedule['startTime'] . ' - ' . $schedule['endTime']); ?></td>
                                                    <td><?php echo htmlspecialchars($schedule['subjectName']); ?></td>
                                                    <td><?php echo htmlspecialchars($schedule['teacherName']); ?></td>
                                                    <td><?php echo htmlspecialchars($schedule['className']); ?></td>
                                                    <td><?php echo htmlspecialchars($schedule['room'] ?: 'TBA'); ?></td>
                                                    <td><span class="badge bg-info"><?php echo $schedule['studentCount']; ?></span></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-calendar fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No schedules for today</h5>
                                        <p class="text-muted">Add some schedules to see them here.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <!-- Upcoming Events -->
                        <div class="dashboard-card">
                            <div class="card-header">
                                <h6 class="m-0 font-weight-bold">Upcoming Events</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($upcomingEvents) > 0): ?>
                                    <?php foreach($upcomingEvents as $event): ?>
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="me-3">
                                            <div class="text-center">
                                                <div class="h6 mb-0 text-primary"><?php echo date('j', strtotime($event['eventDate'])); ?></div>
                                                <small class="text-muted"><?php echo date('M', strtotime($event['eventDate'])); ?></small>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($event['eventName']); ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo $event['startTime'] ? date('g:i A', strtotime($event['startTime'])) : 'All Day'; ?>
                                            </small>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3">
                                        <i class="fas fa-calendar-day fa-2x text-muted mb-2"></i>
                                        <p class="text-muted mb-0">No upcoming events</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Quick Actions Floating Buttons -->
    <div class="quick-actions">
        <button class="quick-action-btn" onclick="showScheduleModal()" title="Add Schedule">
            <i class="fas fa-plus"></i>
        </button>
    </div>

    <!-- Add/Edit Schedule Modal -->
    <div class="modal fade" id="scheduleModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scheduleModalTitle">
                        <i class="fas fa-calendar-plus me-2"></i>Add New Schedule
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="scheduleForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" id="scheduleFormAction" value="add_schedule">
                        <input type="hidden" name="schedule_id" id="scheduleId">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Schedule Details</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Day of Week *</label>
                                    <select class="form-select" name="dayOfWeek" required>
                                        <option value="">Select Day</option>
                                        <option value="1">Monday</option>
                                        <option value="2">Tuesday</option>
                                        <option value="3">Wednesday</option>
                                        <option value="4">Thursday</option>
                                        <option value="5">Friday</option>
                                    </select>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Period *</label>
                                            <select class="form-select" name="period" required>
                                                <option value="">Select Period</option>
                                                <option value="1">1st Period</option>
                                                <option value="2">2nd Period</option>
                                                <option value="3">3rd Period</option>
                                                <option value="4">4th Period</option>
                                                <option value="5">5th Period</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Room</label>
                                            <input type="text" class="form-control" name="room" placeholder="e.g., Room 101">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="time-selector">
                                    <div class="mb-3">
                                        <label class="form-label">Start Time *</label>
                                        <input type="time" class="form-control" name="startTime" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">End Time *</label>
                                        <input type="time" class="form-control" name="endTime" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Assignment</h6>
                                
                                <div class="mb-3">
                                    <label class="form-label">Teacher *</label>
                                    <select class="form-select" name="teacherID" required id="teacherSelect">
                                        <option value="">Select Teacher</option>
                                        <?php foreach($teachers as $teacher): ?>
                                        <option value="<?php echo $teacher['userID']; ?>">
                                            <?php echo htmlspecialchars($teacher['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Subject *</label>
                                    <select class="form-select" name="subjectID" required>
                                        <option value="">Select Subject</option>
                                        <?php foreach($subjects as $subject): ?>
                                        <option value="<?php echo $subject['subjectID']; ?>">
                                            <?php echo htmlspecialchars($subject['subjectName']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Class *</label>
                                    <select class="form-select" name="classID" required>
                                        <option value="">Select Class</option>
                                        <?php foreach($classes as $class): ?>
                                        <option value="<?php echo $class['classID']; ?>">
                                            <?php echo htmlspecialchars($class['className']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="auto_assign_students" id="autoAssignStudents" checked>
                                    <label class="form-check-label" for="autoAssignStudents">
                                        Auto-assign all students from this class
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div id="conflictWarning" class="alert alert-warning" style="display: none;">
                            <h6><i class="fas fa-exclamation-triangle me-2"></i>Conflict Warning</h6>
                            <div id="conflictMessages"></div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning me-2" onclick="checkConflicts()" id="checkConflictsBtn">
                        <i class="fas fa-search me-2"></i>Check Conflicts
                    </button>
                    <button type="button" class="btn btn-primary" onclick="saveSchedule()">
                        <span id="scheduleButtonText">
                            <i class="fas fa-save me-2"></i>Add Schedule
                        </span>
                        <span id="scheduleButtonLoading" style="display: none;">
                            <i class="fas fa-spinner fa-spin me-2"></i>Saving...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Event Modal -->
    <div class="modal fade" id="eventModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-plus me-2"></i>Add School Event
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="eventForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="ajax" value="1">
                        <input type="hidden" name="action" value="add_event">
                        
                        <div class="mb-3">
                            <label class="form-label">Event Name *</label>
                            <input type="text" class="form-control" name="eventName" required placeholder="e.g., Mid-term Exams">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Event Type</label>
                                    <select class="form-select" name="eventType">
                                        <option value="exam">Exam</option>
                                        <option value="holiday">Holiday</option>
                                        <option value="assembly">Assembly</option>
                                        <option value="meeting">Meeting</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Event Date *</label>
                                    <input type="date" class="form-control" name="eventDate" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Start Time</label>
                                    <input type="time" class="form-control" name="startTime">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">End Time</label>
                                    <input type="time" class="form-control" name="endTime">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location" placeholder="e.g., School Auditorium">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Event details..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveEvent()">
                        <i class="fas fa-save me-2"></i>Add Event
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Schedule Details Modal -->
    <div class="modal fade" id="scheduleDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar-day me-2"></i>Schedule Details
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="scheduleDetailsContent">
                    <!-- Schedule details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-warning" onclick="editScheduleFromDetails()">
                        <i class="fas fa-edit me-2"></i>Edit Schedule
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script>
        let currentView = 'calendar';
        let calendar = null;
        let currentScheduleId = null;

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            initializeCalendar();
            loadScheduleData();
        });

        // Show success/error toast messages
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 350px;';
            toast.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.body.appendChild(toast);
            
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 6000);
        }

        // Initialize FullCalendar
        function initializeCalendar() {
            const calendarEl = document.getElementById('calendar');
            calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'timeGridWeek',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                slotMinTime: '08:00:00',
                slotMaxTime: '17:00:00',
                height: 'auto',
                allDaySlot: false,
                events: function(fetchInfo, successCallback, failureCallback) {
                    loadCalendarEvents(fetchInfo.startStr, fetchInfo.endStr, successCallback, failureCallback);
                },
                eventClick: function(info) {
                    if (info.event.extendedProps.type === 'schedule') {
                        showScheduleDetails(info.event.extendedProps.scheduleId);
                    }
                },
                selectable: true,
                select: function(selectionInfo) {
                    const startTime = selectionInfo.start.toTimeString().substring(0, 5);
                    const endTime = selectionInfo.end.toTimeString().substring(0, 5);
                    const dayOfWeek = selectionInfo.start.getDay();
                    
                    showScheduleModal();
                    document.querySelector('select[name="dayOfWeek"]').value = dayOfWeek;
                    document.querySelector('input[name="startTime"]').value = startTime;
                    document.querySelector('input[name="endTime"]').value = endTime;
                }
            });
            
            calendar.render();
        }

        // Load calendar events
        function loadCalendarEvents(start, end, successCallback, failureCallback) {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_schedule_data');
            params.append('view_type', 'week');
            params.append('start_date', start);
            params.append('end_date', end);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const events = result.schedules.map(schedule => {
                        const dayOffset = schedule.dayOfWeek - 1; // Convert to 0-based
                        const startOfWeek = new Date(start);
                        startOfWeek.setDate(startOfWeek.getDate() - startOfWeek.getDay() + 1); // Monday
                        const eventDate = new Date(startOfWeek);
                        eventDate.setDate(eventDate.getDate() + dayOffset);
                        
                        return {
                            id: schedule.scheduleID,
                            title: schedule.displayTitle + '\\n' + schedule.teacherName,
                            start: eventDate.toISOString().split('T')[0] + 'T' + schedule.startTime,
                            end: eventDate.toISOString().split('T')[0] + 'T' + schedule.endTime,
                            backgroundColor: '#7c4dff',
                            borderColor: '#512da8',
                            extendedProps: {
                                type: 'schedule',
                                scheduleId: schedule.scheduleID,
                                teacher: schedule.teacherName,
                                room: schedule.room,
                                studentCount: schedule.studentCount
                            }
                        };
                    });
                    successCallback(events);
                } else {
                    failureCallback(result.message);
                }
            })
            .catch(error => {
                console.error('Error loading calendar events:', error);
                failureCallback('Failed to load events');
            });
        }

        // Switch between views
        function switchView(viewType) {
            // Update button states
            document.querySelectorAll('.view-toggle .btn').forEach(btn => btn.classList.remove('active'));
            document.getElementById(viewType + 'ViewBtn').classList.add('active');
            
            // Hide all views
            document.querySelectorAll('.view-content').forEach(view => view.style.display = 'none');
            
            // Show selected view
            document.getElementById(viewType + 'View').style.display = 'block';
            currentView = viewType;
            
            // Load appropriate data
            if (viewType === 'calendar') {
                calendar.render();
            } else if (viewType === 'grid') {
                loadGridView();
            } else if (viewType === 'table') {
                loadTableView();
            }
        }

        // Load grid view
        function loadGridView() {
            const periods = ['1st Period', '2nd Period', '3rd Period', '4th Period', '5th Period'];
            const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
            
            let gridHtml = '<div class="period-grid">';
            
            // Header row
            gridHtml += '<div class="period-header">Period</div>';
            days.forEach(day => {
                gridHtml += `<div class="period-header">${day}</div>`;
            });
            
            // Period rows
            periods.forEach((period, periodIndex) => {
                gridHtml += `<div class="period-header">${period}</div>`;
                
                days.forEach((day, dayIndex) => {
                    gridHtml += `<div class="period-slot" id="slot-${dayIndex + 1}-${periodIndex + 1}" onclick="addScheduleToSlot(${dayIndex + 1}, ${periodIndex + 1})">
                        <div class="slot-content" id="slot-content-${dayIndex + 1}-${periodIndex + 1}">
                            <small class="text-muted">Click to add</small>
                        </div>
                    </div>`;
                });
            });
            
            gridHtml += '</div>';
            document.getElementById('scheduleGrid').innerHTML = gridHtml;
            
            // Load schedule data for grid
            loadScheduleDataForGrid();
        }

        // Load schedule data for grid view
        function loadScheduleDataForGrid() {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_schedule_data');
            params.append('view_type', 'week');
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    result.schedules.forEach(schedule => {
                        const slotId = `slot-content-${schedule.dayOfWeek}-${schedule.period}`;
                        const slot = document.getElementById(slotId);
                        if (slot) {
                            slot.innerHTML = `
                                <div class="schedule-item" onclick="showScheduleDetails(${schedule.scheduleID})">
                                    <div class="subject">${schedule.subjectName}</div>
                                    <div class="teacher">${schedule.teacherName}</div>
                                    <div class="class">${schedule.className}</div>
                                    <small class="time">${schedule.timeRange}</small>
                                </div>
                            `;
                            slot.parentElement.classList.add('occupied');
                        }
                    });
                }
            })
            .catch(error => console.error('Error loading grid data:', error));
        }

        // Load table view
        function loadTableView() {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_schedule_data');
            params.append('view_type', 'all');
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    let tableHtml = '';
                    result.schedules.forEach(schedule => {
                        tableHtml += `
                            <tr onclick="showScheduleDetails(${schedule.scheduleID})" style="cursor: pointer;">
                                <td><span class="badge bg-primary">${schedule.dayName}</span></td>
                                <td>${schedule.timeRange}</td>
                                <td>${schedule.subjectName}</td>
                                <td>${schedule.teacherName}</td>
                                <td>${schedule.className}</td>
                                <td>${schedule.room || 'TBA'}</td>
                                <td><span class="badge bg-info">${schedule.studentCount}</span></td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="event.stopPropagation(); showScheduleDetails(${schedule.scheduleID})">
                                                <i class="fas fa-eye me-2"></i>View Details
                                            </a></li>
                                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="event.stopPropagation(); editSchedule(${schedule.scheduleID})">
                                                <i class="fas fa-edit me-2"></i>Edit
                                            </a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="javascript:void(0)" onclick="event.stopPropagation(); deleteSchedule(${schedule.scheduleID})">
                                                <i class="fas fa-trash me-2"></i>Delete
                                            </a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                    document.getElementById('scheduleTableBody').innerHTML = tableHtml;
                }
            })
            .catch(error => console.error('Error loading table data:', error));
        }

        // Show schedule modal
        function showScheduleModal() {
            document.getElementById('scheduleModalTitle').innerHTML = '<i class="fas fa-calendar-plus me-2"></i>Add New Schedule';
            document.getElementById('scheduleFormAction').value = 'add_schedule';
            document.getElementById('scheduleId').value = '';
            document.getElementById('scheduleForm').reset();
            document.querySelector('#scheduleButtonText').innerHTML = '<i class="fas fa-save me-2"></i>Add Schedule';
            document.getElementById('conflictWarning').style.display = 'none';
            
            const modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
            modal.show();
        }

        // Show event modal
        function showEventModal() {
            const modal = new bootstrap.Modal(document.getElementById('eventModal'));
            modal.show();
        }

        // Save schedule
        function saveSchedule() {
            const form = document.getElementById('scheduleForm');
            const formData = new FormData(form);
            
            // Show loading state
            document.getElementById('scheduleButtonText').style.display = 'none';
            document.getElementById('scheduleButtonLoading').style.display = 'inline';
            
            const saveButton = document.querySelector('#scheduleModal .btn-primary');
            saveButton.disabled = true;
            
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                document.getElementById('scheduleButtonText').style.display = 'inline';
                document.getElementById('scheduleButtonLoading').style.display = 'none';
                saveButton.disabled = false;
                
                if (result.success) {
                    showToast(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('scheduleModal')).hide();
                    
                    // Refresh current view
                    if (currentView === 'calendar') {
                        calendar.refetchEvents();
                    } else if (currentView === 'grid') {
                        loadGridView();
                    } else if (currentView === 'table') {
                        loadTableView();
                    }
                } else {
                    showToast(result.message || 'Failed to save schedule', 'danger');
                }
            })
            .catch(error => {
                document.getElementById('scheduleButtonText').style.display = 'inline';
                document.getElementById('scheduleButtonLoading').style.display = 'none';
                saveButton.disabled = false;
                
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'danger');
            });
        }

        // Save event
        function saveEvent() {
            const form = document.getElementById('eventForm');
            const formData = new FormData(form);
            
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    showToast(result.message, 'success');
                    bootstrap.Modal.getInstance(document.getElementById('eventModal')).hide();
                    document.getElementById('eventForm').reset();
                } else {
                    showToast(result.message || 'Failed to save event', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred. Please try again.', 'danger');
            });
        }

        // Check for conflicts
        function checkConflicts() {
            const form = document.getElementById('scheduleForm');
            const formData = new FormData(form);
            
            const params = new URLSearchParams();
            for (let [key, value] of formData.entries()) {
                params.append(key, value);
            }
            params.set('action', 'check_conflicts');
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const conflictWarning = document.getElementById('conflictWarning');
                    const conflictMessages = document.getElementById('conflictMessages');
                    
                    if (result.has_conflicts) {
                        conflictMessages.innerHTML = result.conflicts.map(conflict => 
                            `<div><i class="fas fa-exclamation-triangle me-2"></i>${conflict}</div>`
                        ).join('');
                        conflictWarning.style.display = 'block';
                        showToast('Conflicts detected! Check the warning above.', 'warning');
                    } else {
                        conflictWarning.style.display = 'none';
                        showToast('No conflicts found! Schedule looks good.', 'success');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error checking conflicts', 'danger');
            });
        }

        // Show schedule details
        function showScheduleDetails(scheduleId) {
            currentScheduleId = scheduleId;
            
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_schedule_details');
            params.append('schedule_id', scheduleId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const schedule = result.schedule;
                    const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                    
                    const detailsHtml = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Schedule Information</h6>
                                <table class="table table-borderless">
                                    <tr><td><strong>Day:</strong></td><td><span class="badge bg-primary">${dayNames[schedule.dayOfWeek]}</span></td></tr>
                                    <tr><td><strong>Period:</strong></td><td>${schedule.period}</td></tr>
                                    <tr><td><strong>Time:</strong></td><td>${schedule.startTime} - ${schedule.endTime}</td></tr>
                                    <tr><td><strong>Room:</strong></td><td>${schedule.room || 'Not specified'}</td></tr>
                                    <tr><td><strong>Subject:</strong></td><td><strong>${schedule.subjectName}</strong></td></tr>
                                    <tr><td><strong>Teacher:</strong></td><td>${schedule.teacherName} (${schedule.teacherEmail})</td></tr>
                                    <tr><td><strong>Class:</strong></td><td>${schedule.className}</td></tr>
                                    <tr><td><strong>Students:</strong></td><td><span class="badge bg-info">${schedule.enrolledStudents}</span></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary mb-3">Enrolled Students</h6>
                                ${schedule.students && schedule.students.length > 0 ? `
                                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Student Name</th>
                                                    <th>Email</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${schedule.students.map(student => `
                                                    <tr>
                                                        <td>${student.firstName} ${student.surName}</td>
                                                        <td><small>${student.email}</small></td>
                                                        <td><span class="badge ${student.status === 'enrolled' ? 'bg-success' : 'bg-secondary'}">${student.status}</span></td>
                                                    </tr>
                                                `).join('')}
                                            </tbody>
                                        </table>
                                    </div>
                                ` : '<p class="text-muted">No students enrolled yet.</p>'}
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('scheduleDetailsContent').innerHTML = detailsHtml;
                    const modal = new bootstrap.Modal(document.getElementById('scheduleDetailsModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load schedule details', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading schedule details', 'danger');
            });
        }

        // Edit schedule
        function editSchedule(scheduleId) {
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_schedule_details');
            params.append('schedule_id', scheduleId);
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const schedule = result.schedule;
                    
                    // Update modal for editing
                    document.getElementById('scheduleModalTitle').innerHTML = '<i class="fas fa-edit me-2"></i>Edit Schedule';
                    document.getElementById('scheduleFormAction').value = 'edit_schedule';
                    document.getElementById('scheduleId').value = scheduleId;
                    document.querySelector('#scheduleButtonText').innerHTML = '<i class="fas fa-save me-2"></i>Update Schedule';
                    
                    // Fill form with current data
                    document.querySelector('select[name="dayOfWeek"]').value = schedule.dayOfWeek;
                    document.querySelector('select[name="period"]').value = schedule.period;
                    document.querySelector('input[name="startTime"]').value = schedule.startTime;
                    document.querySelector('input[name="endTime"]').value = schedule.endTime;
                    document.querySelector('input[name="room"]').value = schedule.room || '';
                    document.querySelector('select[name="teacherID"]').value = schedule.teacherID;
                    document.querySelector('select[name="subjectID"]').value = schedule.subjectID;
                    document.querySelector('select[name="classID"]').value = schedule.classID;
                    
                    const modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
                    modal.show();
                } else {
                    showToast(result.message || 'Failed to load schedule for editing', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('An error occurred while loading schedule', 'danger');
            });
        }

        // Edit schedule from details modal
        function editScheduleFromDetails() {
            if (currentScheduleId) {
                bootstrap.Modal.getInstance(document.getElementById('scheduleDetailsModal')).hide();
                setTimeout(() => {
                    editSchedule(currentScheduleId);
                }, 300);
            }
        }

        // Delete schedule
        function deleteSchedule(scheduleId) {
            if (confirm('Are you sure you want to delete this schedule? This action cannot be undone.')) {
                const params = new URLSearchParams();
                params.append('ajax', '1');
                params.append('action', 'delete_schedule');
                params.append('schedule_id', scheduleId);
                params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        showToast(result.message, 'success');
                        
                        // Refresh current view
                        if (currentView === 'calendar') {
                            calendar.refetchEvents();
                        } else if (currentView === 'grid') {
                            loadGridView();
                        } else if (currentView === 'table') {
                            loadTableView();
                        }
                        
                        // Close details modal if open
                        const detailsModal = bootstrap.Modal.getInstance(document.getElementById('scheduleDetailsModal'));
                        if (detailsModal) {
                            detailsModal.hide();
                        }
                    } else {
                        if (result.has_dependencies) {
                            if (confirm(`This schedule has ${result.dependency_count} student assignments. Do you want to force delete anyway?`)) {
                                // Force delete
                                params.append('force_delete', '1');
                                fetch(window.location.href, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                    body: params
                                })
                                .then(response => response.json())
                                .then(forceResult => {
                                    if (forceResult.success) {
                                        showToast(forceResult.message, 'success');
                                        location.reload();
                                    } else {
                                        showToast(forceResult.message || 'Failed to delete schedule', 'danger');
                                    }
                                });
                            }
                        } else {
                            showToast(result.message || 'Failed to delete schedule', 'danger');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('An error occurred while deleting the schedule', 'danger');
                });
            }
        }

        // Add schedule to specific slot (grid view)
        function addScheduleToSlot(dayOfWeek, period) {
            showScheduleModal();
            document.querySelector('select[name="dayOfWeek"]').value = dayOfWeek;
            document.querySelector('select[name="period"]').value = period;
            
            // Set default time based on period
            const timeSlots = {
                1: ['08:00', '09:00'],
                2: ['09:15', '10:15'],
                3: ['10:30', '11:30'],
                4: ['12:15', '13:15'],
                5: ['13:30', '14:30']
            };
            
            if (timeSlots[period]) {
                document.querySelector('input[name="startTime"]').value = timeSlots[period][0];
                document.querySelector('input[name="endTime"]').value = timeSlots[period][1];
            }
        }

        // Refresh table view
        function refreshTableView() {
            loadTableView();
            showToast('Schedule table refreshed', 'success');
        }

        // Load schedule data (general function)
        function loadScheduleData() {
            // This function can be used to refresh data across views
            if (currentView === 'calendar') {
                calendar.refetchEvents();
            } else if (currentView === 'grid') {
                loadGridView();
            } else if (currentView === 'table') {
                loadTableView();
            }
        }

        // Clear all filters
        function clearFilters() {
            document.querySelector('input[name="search"]').value = '';
            document.querySelector('select[name="teacher"]').value = '';
            document.querySelector('select[name="subject"]').value = '';
            document.querySelector('select[name="class"]').value = '';
            document.getElementById('filterForm').submit();
        }

        // Export schedule data
        function exportScheduleData() {
            showToast('Preparing schedule export...', 'info');
            
            // Create a download link for CSV export
            const params = new URLSearchParams();
            params.append('ajax', '1');
            params.append('action', 'get_schedule_data');
            params.append('view_type', 'all');
            params.append('format', 'export');
            params.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Convert to CSV
                    const csvContent = convertToCSV(result.schedules);
                    downloadCSV(csvContent, 'school_schedule_' + new Date().toISOString().split('T')[0] + '.csv');
                    showToast('Schedule exported successfully!', 'success');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Export failed. Please try again.', 'danger');
            });
        }

        // Convert data to CSV format
        function convertToCSV(schedules) {
            const headers = ['Day', 'Period', 'Time', 'Subject', 'Teacher', 'Class', 'Room', 'Students'];
            const csvRows = [headers.join(',')];
            
            const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            
            schedules.forEach(schedule => {
                const row = [
                    `"${dayNames[schedule.dayOfWeek]}"`,
                    `"${schedule.period}"`,
                    `"${schedule.startTime} - ${schedule.endTime}"`,
                    `"${schedule.subjectName}"`,
                    `"${schedule.teacherName}"`,
                    `"${schedule.className}"`,
                    `"${schedule.room || 'TBA'}"`,
                    `"${schedule.studentCount}"`
                ];
                csvRows.push(row.join(','));
            });
            
            return csvRows.join('\n');
        }

        // Download CSV file
        function downloadCSV(csvContent, filename) {
            const blob = new Blob([csvContent], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            window.URL.revokeObjectURL(url);
        }

        // Show all conflicts
        function showAllConflicts() {
            // This could open a dedicated conflicts modal
            showToast('Conflicts management feature coming soon!', 'info');
        }

        // Auto-refresh data every 5 minutes
        setInterval(() => {
            if (document.visibilityState === 'visible') {
                loadScheduleData();
            }
        }, 300000);

        // Handle form auto-submit on filter change
        document.getElementById('filterForm').addEventListener('change', function(e) {
            if (e.target.tagName === 'SELECT' || e.target.name === 'search') {
                this.submit();
            }
        });

        // Handle search input with debounce
        let searchTimeout;
        document.querySelector('input[name="search"]').addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 500);
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 'n':
                        e.preventDefault();
                        showScheduleModal();
                        break;
                    case 'e':
                        e.preventDefault();
                        showEventModal();
                        break;
                    case 'r':
                        e.preventDefault();
                        loadScheduleData();
                        break;
                }
            }
        });

        // Responsive calendar adjustments
        window.addEventListener('resize', function() {
            if (calendar && currentView === 'calendar') {
                calendar.updateSize();
            }
        });

        // Initialize tooltips for better UX
        document.addEventListener('DOMContentLoaded', function() {
            // Add tooltips to buttons
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // Real-time conflict checking while typing
        document.addEventListener('DOMContentLoaded', function() {
            const scheduleForm = document.getElementById('scheduleForm');
            if (scheduleForm) {
                const fieldsToWatch = ['dayOfWeek', 'startTime', 'endTime', 'teacherID'];
                fieldsToWatch.forEach(fieldName => {
                    const field = scheduleForm.querySelector(`[name="${fieldName}"]`);
                    if (field) {
                        field.addEventListener('change', function() {
                            // Auto-check conflicts when key fields change
                            const allFieldsFilled = fieldsToWatch.every(fn => {
                                const f = scheduleForm.querySelector(`[name="${fn}"]`);
                                return f && f.value;
                            });
                            
                            if (allFieldsFilled) {
                                setTimeout(checkConflicts, 500); // Debounce
                            }
                        });
                    }
                });
            }
        });
    </script>
</body>
</html>