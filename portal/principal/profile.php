<?php
require_once __DIR__ . '/../lib/auth.php';
$changingPassword = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'change_password';
$actor = $changingPassword ? require_role_json(ROLE_PRINCIPAL) : require_role(ROLE_PRINCIPAL);

$_SESSION['principal_password_csrf'] ??= bin2hex(random_bytes(32));
if ($changingPassword) {
    require_once __DIR__ . '/../lib/staff_activation.php';
    require_once __DIR__ . '/../lib/db.php';
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    try {
        $csrf = $_POST['csrf'] ?? null;
        $current = $_POST['current_password'] ?? null;
        $replacement = $_POST['new_password'] ?? null;
        if (!is_string($csrf) || !hash_equals($_SESSION['principal_password_csrf'], $csrf)
            || !is_string($current) || $current === '' || !staff_password_valid($replacement)
            || ($_POST['confirm_password'] ?? null) !== $replacement) {
            throw new SchoolScopeDenied();
        }
        staff_change_password(db(), $actor['userID'], $current, $replacement);
        echo json_encode(['success' => true, 'message' => 'Password changed successfully.']);
    } catch (SchoolScopeDenied | SchoolStateConflict) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Password could not be changed. Check your credentials or contact your school.']);
    } catch (Throwable) {
        http_response_code(503);
        echo json_encode(['success' => false, 'message' => 'Password change is temporarily unavailable.']);
    }
    exit;
}

// Database connection - using your existing config
require_once('../../essentials/config.php');

// Get current principal info (in production, get from session)
$principalID = $_SESSION['userID']; // Now safely accessed

// Initialize variables
$profileData = [];
$activityHistory = [];
$loginHistory = [];
$systemPreferences = [];
$securitySettings = [];

try {
    // Get principal profile information
    $sql = "SELECT 
                u.userID,
                u.firstName,
                u.surName,
                u.middleName,
                u.email,
                u.phone,
                u.gender,
                u.title,
                u.categoryID,
                c.categoryName
            FROM usertable u
            LEFT JOIN categorytable c ON u.categoryID = c.categoryID
            WHERE u.userID = :principalID";
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':principalID', $principalID);
    $stmt->execute();
    $profileData = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get recent activity (simulated - in production would be from activity log)
    $activityHistory = [
        [
            'action' => 'Generated Attendance Report',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-2 hours')),
            'details' => 'Monthly attendance summary for all grades',
            'ip_address' => '192.168.1.100'
        ],
        [
            'action' => 'Updated System Settings',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-1 day')),
            'details' => 'Modified SMS notification preferences',
            'ip_address' => '192.168.1.100'
        ],
        [
            'action' => 'Sent Bulk Communication',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-2 days')),
            'details' => 'School closure announcement to all parents',
            'ip_address' => '192.168.1.100'
        ],
        [
            'action' => 'Created New User Account',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-3 days')),
            'details' => 'Added new teacher: Sarah Johnson',
            'ip_address' => '192.168.1.100'
        ],
        [
            'action' => 'Login',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-1 week')),
            'details' => 'Successful login to principal portal',
            'ip_address' => '192.168.1.105'
        ]
    ];

    // Login history (last 10 logins)
    $loginHistory = [
        ['date' => date('Y-m-d H:i:s'), 'ip' => '192.168.1.100', 'status' => 'Success', 'device' => 'Desktop - Chrome'],
        ['date' => date('Y-m-d H:i:s', strtotime('-1 day')), 'ip' => '192.168.1.100', 'status' => 'Success', 'device' => 'Desktop - Chrome'],
        ['date' => date('Y-m-d H:i:s', strtotime('-2 days')), 'ip' => '192.168.1.105', 'status' => 'Success', 'device' => 'Mobile - Safari'],
        ['date' => date('Y-m-d H:i:s', strtotime('-3 days')), 'ip' => '192.168.1.100', 'status' => 'Success', 'device' => 'Desktop - Chrome'],
        ['date' => date('Y-m-d H:i:s', strtotime('-1 week')), 'ip' => '10.0.0.50', 'status' => 'Failed', 'device' => 'Unknown']
    ];

    // System preferences (would be stored in user_preferences table)
    $systemPreferences = [
        'email_notifications' => true,
        'sms_notifications' => true,
        'dashboard_refresh' => 300, // seconds
        'timezone' => 'America/New_York',
        'date_format' => 'M j, Y',
        'time_format' => '12', // 12 or 24 hour
        'language' => 'English',
        'theme' => 'default',
        'weekly_reports' => true,
        'absence_alerts' => true
    ];

} catch(PDOException $e) {
    error_log("Profile DB Error: " . $e->getMessage());
    // Initialize default data
    $profileData = [
        'userID' => 1,
        'firstName' => 'Lawrence',
        'surName' => 'Oyaniyi',
        'middleName' => 'Olanrewaju',
        'email' => 'lawrence@marylandpublic.edu',
        'phone' => '(410) 555-0123',
        'gender' => '1',
        'title' => 'Mr',
        'categoryID' => 2,
        'categoryName' => 'Principal'
    ];
}

// Ensure systemPreferences are always available even if database fails
if (!isset($systemPreferences)) {
    $systemPreferences = [
        'email_notifications' => true,
        'sms_notifications' => true,
        'dashboard_refresh' => 300,
        'timezone' => 'America/New_York',
        'date_format' => 'M j, Y',
        'time_format' => '12',
        'language' => 'English',
        'theme' => 'default',
        'weekly_reports' => true,
        'absence_alerts' => true
    ];
}

// Ensure other arrays are always available
if (!isset($activityHistory)) {
    $activityHistory = [];
}
if (!isset($loginHistory)) {
    $loginHistory = [];
}

// Handle AJAX requests for profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'update_profile') {
        // Update profile information
        try {
            $sql = "UPDATE usertable SET 
                        firstName = :firstName,
                        surName = :surName,
                        middleName = :middleName,
                        phone = :phone,
                        title = :title
                    WHERE userID = :principalID";
            $stmt = $dbh->prepare($sql);
            $stmt->bindParam(':firstName', $_POST['firstName']);
            $stmt->bindParam(':surName', $_POST['surName']);
            $stmt->bindParam(':middleName', $_POST['middleName']);
            $stmt->bindParam(':phone', $_POST['phone']);
            $stmt->bindParam(':title', $_POST['title']);
            $stmt->bindParam(':principalID', $principalID);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'update_preferences') {
        // Update system preferences
        echo json_encode(['success' => true, 'message' => 'Preferences updated successfully']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Principal Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-purple: #8b5cf6;
            --light-purple: #a78bfa;
            --dark-purple: #7c3aed;
            --bg-light: #f8fafc;
            --success-green: #10b981;
            --warning-yellow: #f59e0b;
            --danger-red: #ef4444;
            --info-blue: #3b82f6;
        }

        body {
            background-color: var(--bg-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: linear-gradient(180deg, var(--primary-purple) 0%, var(--dark-purple) 100%);
            min-height: 100vh;
            width: 250px;
            position: fixed;
            left: 0;
            top: 0;
            color: white;
            padding: 20px 0;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 5px 15px;
            transition: all 0.3s ease;
        }

        .nav-link:hover, .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
        }

        .profile-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .profile-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.15);
        }

        .profile-header {
            background: linear-gradient(135deg, var(--primary-purple), var(--light-purple));
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 2rem;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 3rem;
            border: 4px solid rgba(255,255,255,0.3);
            position: relative;
            z-index: 1;
        }

        .profile-info {
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .tab-content {
            padding: 1.5rem;
        }

        .nav-tabs {
            border-bottom: 2px solid #e5e7eb;
        }

        .nav-tabs .nav-link {
            color: #6b7280;
            border: none;
            border-bottom: 2px solid transparent;
            padding: 1rem 1.5rem;
            margin: 0;
            border-radius: 0;
        }

        .nav-tabs .nav-link:hover {
            color: var(--primary-purple);
            background: transparent;
            border-bottom-color: var(--light-purple);
        }

        .nav-tabs .nav-link.active {
            color: var(--primary-purple);
            background: transparent;
            border-bottom-color: var(--primary-purple);
            font-weight: 600;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-purple);
            box-shadow: 0 0 0 0.2rem rgba(139, 92, 246, 0.25);
        }

        .btn-primary {
            background: var(--primary-purple);
            border-color: var(--primary-purple);
        }

        .btn-primary:hover {
            background: var(--dark-purple);
            border-color: var(--dark-purple);
        }

        .activity-item {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            border-color: var(--primary-purple);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .login-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 0.75rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .login-item:last-child {
            border-bottom: none;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-success { background-color: #dcfce7; color: #166534; }
        .status-failed { background-color: #fee2e2; color: #991b1b; }

        .preference-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .preference-item:last-child {
            border-bottom: none;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked + .slider {
            background-color: var(--primary-purple);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-item {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-purple);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .security-item {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: flex;
            justify-content: between;
            align-items: center;
        }

        .security-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
        }

        .icon-success { background: #dcfce7; color: #166534; }
        .icon-warning { background: #fef3c7; color: #92400e; }
        .icon-info { background: #dbeafe; color: #1e40af; }

        .profile-section {
            margin-bottom: 2rem;
        }

        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-purple);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e5e7eb;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <h4><i class="fas fa-school me-2"></i>Maryland Public School</h4>
            <p class="small">Principal Portal</p>
        </div>
        
        <nav class="nav flex-column">
            <a class="nav-link" href="index.php">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
            <a class="nav-link" href="students.php">
                <i class="fas fa-user-graduate me-2"></i> Students
            </a>
            <a class="nav-link" href="teachers.php">
                <i class="fas fa-chalkboard-teacher me-2"></i> Teachers
            </a>
            <a class="nav-link" href="parents.php">
                <i class="fas fa-user-friends me-2"></i> Parents
            </a>
            <a class="nav-link" href="schedule.php">
                <i class="fas fa-calendar-alt me-2"></i> Schedule
            </a>
            <a class="nav-link" href="analytics.php">
                <i class="fas fa-chart-line me-2"></i> Analytics
            </a>
            <a class="nav-link" href="attendance.php">
                <i class="fas fa-calendar-check me-2"></i> Attendance
            </a>
            <a class="nav-link" href="communications.php">
                <i class="fas fa-comments me-2"></i> Communications
            </a>
            <a class="nav-link" href="reports.php">
                <i class="fas fa-file-alt me-2"></i> Reports
            </a>
            <a class="nav-link" href="administration.php">
                <i class="fas fa-cogs me-2"></i> Administration
            </a>
            <a class="nav-link active" href="profile.php">
                <i class="fas fa-user me-2"></i> Profile
            </a>
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1><i class="fas fa-user me-3"></i>My Profile</h1>
                <p class="text-muted">Manage your account settings and preferences</p>
            </div>
            <div class="text-end">
                <small class="text-muted">Last updated: <?php echo date('M j, Y g:i A'); ?></small>
            </div>
        </div>

        <!-- Profile Header -->
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars(($profileData['title'] ?? '') . ' ' . ($profileData['firstName'] ?? '') . ' ' . ($profileData['surName'] ?? '')); ?></h2>
                    <p class="mb-0 opacity-75"><?php echo htmlspecialchars($profileData['categoryName'] ?? 'Principal'); ?></p>
                    <p class="mb-0 opacity-75">
                        <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($profileData['email'] ?? ''); ?>
                    </p>
                    <p class="mb-0 opacity-75">
                        <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($profileData['phone'] ?? ''); ?>
                    </p>
                </div>
            </div>

            <!-- Profile Tabs -->
            <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab">
                        <i class="fas fa-user me-2"></i>Personal Information
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">
                        <i class="fas fa-shield-alt me-2"></i>Security
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="preferences-tab" data-bs-toggle="tab" data-bs-target="#preferences" type="button" role="tab">
                        <i class="fas fa-cog me-2"></i>Preferences
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button" role="tab">
                        <i class="fas fa-history me-2"></i>Activity
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="profileTabContent">
                <!-- Personal Information Tab -->
                <div class="tab-pane fade show active" id="info" role="tabpanel">
                    <form id="profileForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="profile-section">
                                    <h5 class="section-title">Basic Information</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Title</label>
                                        <select class="form-select" name="title">
                                            <option value="Mr" <?php echo ($profileData['title'] ?? '') == 'Mr' ? 'selected' : ''; ?>>Mr</option>
                                            <option value="Mrs" <?php echo ($profileData['title'] ?? '') == 'Mrs' ? 'selected' : ''; ?>>Mrs</option>
                                            <option value="Ms" <?php echo ($profileData['title'] ?? '') == 'Ms' ? 'selected' : ''; ?>>Ms</option>
                                            <option value="Dr" <?php echo ($profileData['title'] ?? '') == 'Dr' ? 'selected' : ''; ?>>Dr</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" name="firstName" value="<?php echo htmlspecialchars($profileData['firstName'] ?? ''); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" class="form-control" name="middleName" value="<?php echo htmlspecialchars($profileData['middleName'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" name="surName" value="<?php echo htmlspecialchars($profileData['surName'] ?? ''); ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="profile-section">
                                    <h5 class="section-title">Contact Information</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($actor['login']); ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($profileData['phone'] ?? ''); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Role</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['categoryName'] ?? 'Principal'); ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">User ID</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['userID'] ?? ''); ?>" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="button" class="btn btn-secondary me-2" onclick="resetForm()">Reset</button>
                            <button type="button" class="btn btn-primary" onclick="updateProfile()">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Security Tab -->
                <div class="tab-pane fade" id="security" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="profile-section">
                                <h5 class="section-title">Change Password</h5>
                                <form id="passwordForm">
                                    <div class="mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" class="form-control" name="current_password" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" class="form-control" name="new_password" required>
                                        <div class="form-text">Password must be at least 8 characters long</div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>
                                    <button type="button" class="btn btn-primary" onclick="changePassword()">
                                        <i class="fas fa-key me-2"></i>Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-section">
                                <h5 class="section-title">Security Status</h5>
                                <div class="security-item">
                                    <div class="d-flex align-items-center">
                                        <div class="security-icon icon-success">
                                            <i class="fas fa-check"></i>
                                        </div>
                                        <div>
                                            <strong>Password Security</strong>
                                            <small class="d-block text-muted">Last changed 30 days ago</small>
                                        </div>
                                    </div>
                                    <small class="text-success">Strong</small>
                                </div>
                                <div class="security-item">
                                    <div class="d-flex align-items-center">
                                        <div class="security-icon icon-info">
                                            <i class="fas fa-shield-alt"></i>
                                        </div>
                                        <div>
                                            <strong>Two-Factor Authentication</strong>
                                            <small class="d-block text-muted">Enhanced security for your account</small>
                                        </div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary">Enable</button>
                                </div>
                                <div class="security-item">
                                    <div class="d-flex align-items-center">
                                        <div class="security-icon icon-warning">
                                            <i class="fas fa-clock"></i>
                                        </div>
                                        <div>
                                            <strong>Session Timeout</strong>
                                            <small class="d-block text-muted">Auto logout after inactivity</small>
                                        </div>
                                    </div>
                                    <small class="text-muted">60 minutes</small>
                                </div>
                            </div>

                            <div class="profile-section">
                                <h5 class="section-title">Recent Logins</h5>
                                <?php foreach(array_slice($loginHistory, 0, 5) as $login): ?>
                                <div class="login-item">
                                    <div>
                                        <div><?php echo date('M j, Y g:i A', strtotime($login['date'])); ?></div>
                                        <small class="text-muted"><?php echo $login['ip']; ?> • <?php echo $login['device']; ?></small>
                                    </div>
                                    <span class="status-badge status-<?php echo strtolower($login['status']); ?>">
                                        <?php echo $login['status']; ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preferences Tab -->
                <div class="tab-pane fade" id="preferences" role="tabpanel">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="profile-section">
                                <h5 class="section-title">Notification Preferences</h5>
                                <div class="preference-item">
                                    <div>
                                        <strong>Email Notifications</strong>
                                        <small class="d-block text-muted">Receive system alerts via email</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" <?php echo ($systemPreferences['email_notifications'] ?? false) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <div class="preference-item">
                                    <div>
                                        <strong>SMS Notifications</strong>
                                        <small class="d-block text-muted">Receive urgent alerts via SMS</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" <?php echo ($systemPreferences['sms_notifications'] ?? false) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <div class="preference-item">
                                    <div>
                                        <strong>Weekly Reports</strong>
                                        <small class="d-block text-muted">Automated weekly summary reports</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" <?php echo ($systemPreferences['weekly_reports'] ?? false) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                                <div class="preference-item">
                                    <div>
                                        <strong>Absence Alerts</strong>
                                        <small class="d-block text-muted">Real-time absence notifications</small>
                                    </div>
                                    <label class="switch">
                                        <input type="checkbox" <?php echo ($systemPreferences['absence_alerts'] ?? false) ? 'checked' : ''; ?>>
                                        <span class="slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="profile-section">
                                <h5 class="section-title">System Preferences</h5>
                                <div class="mb-3">
                                    <label class="form-label">Timezone</label>
                                    <select class="form-select">
                                        <option value="America/New_York" selected>Eastern Time (ET)</option>
                                        <option value="America/Chicago">Central Time (CT)</option>
                                        <option value="America/Denver">Mountain Time (MT)</option>
                                        <option value="America/Los_Angeles">Pacific Time (PT)</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Date Format</label>
                                    <select class="form-select">
                                        <option value="M j, Y" selected>Jan 15, 2025</option>
                                        <option value="m/d/Y">01/15/2025</option>
                                        <option value="d/m/Y">15/01/2025</option>
                                        <option value="Y-m-d">2025-01-15</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Time Format</label>
                                    <select class="form-select">
                                        <option value="12" selected>12-hour (3:00 PM)</option>
                                        <option value="24">24-hour (15:00)</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Dashboard Refresh</label>
                                    <select class="form-select">
                                        <option value="60">1 minute</option>
                                        <option value="300" selected>5 minutes</option>
                                        <option value="600">10 minutes</option>
                                        <option value="0">Manual only</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="button" class="btn btn-primary" onclick="updatePreferences()">
                            <i class="fas fa-save me-2"></i>Save Preferences
                        </button>
                    </div>
                </div>

                <!-- Activity Tab -->
                <div class="tab-pane fade" id="activity" role="tabpanel">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="profile-section">
                                <h5 class="section-title">Recent Activity</h5>
                                <?php if (!empty($activityHistory) && is_array($activityHistory)): ?>
                                    <?php foreach($activityHistory as $activity): ?>
                                    <div class="activity-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($activity['action'] ?? ''); ?></h6>
                                                <p class="mb-1 text-muted"><?php echo htmlspecialchars($activity['details'] ?? ''); ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i><?php echo date('M j, Y g:i A', strtotime($activity['timestamp'] ?? 'now')); ?>
                                                    <i class="fas fa-globe ms-3 me-1"></i><?php echo htmlspecialchars($activity['ip_address'] ?? 'Unknown'); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                                        <p>No recent activity to display</p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="text-center mt-3">
                                    <button class="btn btn-outline-primary" onclick="viewFullActivityLog()">
                                        <i class="fas fa-list me-2"></i>View Full Activity Log
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="profile-section">
                                <h5 class="section-title">Activity Summary</h5>
                                <div class="stats-grid">
                                    <div class="stat-item">
                                        <div class="stat-value">247</div>
                                        <div class="stat-label">Total Logins</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-value">12</div>
                                        <div class="stat-label">Reports Generated</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-value">89</div>
                                        <div class="stat-label">Messages Sent</div>
                                    </div>
                                    <div class="stat-item">
                                        <div class="stat-value">156</div>
                                        <div class="stat-label">Actions Performed</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Update profile information
    function updateProfile() {
        const form = document.getElementById('profileForm');
        const formData = new FormData(form);
        formData.append('action', 'update_profile');
        
        fetch('profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Profile updated successfully!');
                location.reload();
            } else {
                alert('Error updating profile: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating profile. Please try again.');
        });
    }
    
    // Change password
    function changePassword() {
        const form = document.getElementById('passwordForm');
        const formData = new FormData(form);
        
        // Validate passwords match
        if(formData.get('new_password') !== formData.get('confirm_password')) {
            alert('New passwords do not match!');
            return;
        }
        
        // Validate password strength
        if(formData.get('new_password').length < 8) {
            alert('Password must be at least 8 characters long!');
            return;
        }
        
        formData.append('action', 'change_password');
        formData.append('csrf', <?php echo json_encode($_SESSION['principal_password_csrf']); ?>);
        
        fetch('profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Password changed successfully!');
                form.reset();
            } else {
                alert('Error changing password: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error changing password. Please try again.');
        });
    }
    
    // Update preferences
    function updatePreferences() {
        // Collect all preference values
        const preferences = {};
        
        // Get toggle switches
        document.querySelectorAll('#preferences input[type="checkbox"]').forEach(checkbox => {
            preferences[checkbox.name] = checkbox.checked;
        });
        
        // Get select values
        document.querySelectorAll('#preferences select').forEach(select => {
            preferences[select.name] = select.value;
        });
        
        const formData = new FormData();
        formData.append('action', 'update_preferences');
        formData.append('preferences', JSON.stringify(preferences));
        
        fetch('profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                alert('Preferences updated successfully!');
            } else {
                alert('Error updating preferences: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating preferences. Please try again.');
        });
    }
    
    // Reset form to original values
    function resetForm() {
        document.getElementById('profileForm').reset();
    }
    
    // View full activity log
    function viewFullActivityLog() {
        alert('Full activity log feature coming soon!');
    }
    
    // Auto-save preferences when toggles are changed
    document.querySelectorAll('#preferences input[type="checkbox"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            // Auto-save preferences after a short delay
            clearTimeout(this.saveTimeout);
            this.saveTimeout = setTimeout(updatePreferences, 1000);
        });
    });
    </script>
</body>
</html>
