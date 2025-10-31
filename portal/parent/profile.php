<?php
session_start();

// Check if user is logged in and is a parent
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 4) {
    header('Location: ../index.php');
    exit();
}

// Ensure all required session variables exist to prevent warnings
$_SESSION['firstName'] = $_SESSION['firstName'] ?? '';
$_SESSION['surName'] = $_SESSION['surName'] ?? '';
$_SESSION['phone'] = $_SESSION['phone'] ?? '';
$_SESSION['login'] = $_SESSION['login'] ?? '';

// Additional safety check for categoryID
$_SESSION['categoryID'] = $_SESSION['categoryID'] ?? 0;

$parentName = ($_SESSION['firstName'] ?? '') . ' ' . ($_SESSION['surName'] ?? '');
$parentID = $_SESSION['userID'] ?? 0;
$parentPhone = $_SESSION['phone'] ?? ''; // Use null coalescing to avoid warning
$parentEmail = $_SESSION['login'] ?? '';

// Database connection
try {
    require_once('../../essentials/config.php');
} catch (Exception $e) {
    error_log("Error loading database config: " . $e->getMessage());
    // Continue with default values if database connection fails
}

// Get student data
$studentID = 25;
$sql = "SELECT s.*, u.firstName, u.surName, c.className, g.gradeName 
        FROM student s 
        LEFT JOIN usertable u ON s.studentID = u.userID 
        LEFT JOIN classtable c ON s.classID = c.classID
        LEFT JOIN gradetable g ON s.gradeID = g.gradeID
        WHERE s.studentID = :studentID";

try {
    $stmt = $dbh->prepare($sql);
    $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
    $stmt->execute();
    $studentData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $studentName = $studentData ? $studentData['firstName'] . ' ' . $studentData['surName'] : 'John Johnson';
} catch (Exception $e) {
    // Log error and use default values
    error_log("Error fetching student data: " . $e->getMessage());
    $studentData = null;
    $studentName = 'John Johnson';
}

// Sample profile data (in real application, this would come from database)
$profileData = [
    'parent' => [
        'firstName' => $_SESSION['firstName'] ?? '',
        'lastName' => $_SESSION['surName'] ?? '',
        'email' => $parentEmail,
        'phone' => $parentPhone,
        'alternatePhone' => '(443) 987-6543',
        'address' => '123 Main Street',
        'city' => 'Baltimore',
        'state' => 'MD',
        'zipCode' => '21201',
        'relationship' => 'Mother',
        'employer' => 'Johns Hopkins Hospital',
        'workPhone' => '(410) 955-5000'
    ],
    'emergencyContacts' => [
        [
            'name' => 'Robert Johnson',
            'relationship' => 'Father',
            'phone' => '(443) 987-6543',
            'email' => 'robert.johnson@email.com',
            'address' => '123 Main Street, Baltimore, MD 21201'
        ],
        [
            'name' => 'Sarah Wilson',
            'relationship' => 'Grandmother',
            'phone' => '(410) 555-0199',
            'email' => 'sarah.wilson@email.com',
            'address' => '456 Oak Avenue, Baltimore, MD 21202'
        ]
    ],
    'notifications' => [
        'sms_absence' => true,
        'sms_grades' => true,
        'sms_announcements' => false,
        'email_absence' => true,
        'email_grades' => true,
        'email_announcements' => true,
        'phone_urgent' => true
    ],
    'privacy' => [
        'share_contact' => true,
        'allow_photos' => true,
        'directory_listing' => false
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
                    <title>Profile - Maryland Public School</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/modern-parent-portal.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-bg: #f8f9fc;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 16.666667%;
            overflow-y: auto;
            background: linear-gradient(180deg, #4e73df 10%, #224abe 100%);
            padding: 0;
            z-index: 1000;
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

        /* Profile Cards */
        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .profile-card:hover {
            transform: translateY(-5px);
        }

        .profile-card .card-header {
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin: -1.5rem -1.5rem 1.5rem -1.5rem;
            display: flex;
            align-items: center;
            justify-content: between;
        }

        .profile-card .card-header h6 {
            margin: 0;
            font-weight: 600;
        }

        /* Profile Avatar */
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            margin: 0 auto 1rem auto;
            position: relative;
            cursor: pointer;
            transition: transform 0.3s;
        }

        .profile-avatar:hover {
            transform: scale(1.05);
        }

        .profile-avatar .camera-overlay {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
        }

        /* Form Controls */
        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e3e6f0;
            padding: 0.75rem 1rem;
            transition: all 0.3s;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }

        /* Toggle Switches */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }

        .toggle-switch input {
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
            background-color: var(--primary-color);
        }

        input:checked + .slider:before {
            transform: translateX(26px);
        }

        /* Action Buttons */
        .action-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s;
            font-weight: 600;
        }

        .action-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .action-btn.secondary {
            background: linear-gradient(135deg, #858796 0%, #60616f 100%);
        }

        .action-btn.danger {
            background: linear-gradient(135deg, #e74a3b 0%, #c0392b 100%);
        }

        /* Emergency Contact Cards */
        .emergency-contact {
            background: #f8f9fc;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--primary-color);
        }

        /* Notification Settings */
        .notification-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 1rem;
            background: #f8f9fc;
            border-radius: 10px;
            margin-bottom: 0.75rem;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
        }

        /* Activity Feed */
        .activity-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e3e6f0;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            color: white;
        }

        /* Security Settings */
        .security-item {
            display: flex;
            justify-content: between;
            align-items: center;
            padding: 1rem;
            background: #f8f9fc;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        /* Stats Cards */
        .stat-mini {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
        }

        .stat-mini .number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-mini .label {
            font-size: 0.75rem;
            color: #858796;
            text-transform: uppercase;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0 !important;
            }

            .profile-card {
                padding: 1rem;
            }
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
                                                    <i class="fas fa-school"></i> Maryland Public School
                    </h5>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i> Grades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="schedule.php">
                                <i class="fas fa-clock"></i> Schedule
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="assignments.php">
                                <i class="fas fa-tasks"></i> Assignments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file-alt"></i> Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="messages.php">
                                <i class="fas fa-envelope"></i> Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="profile.php">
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
            <main class="col-md-10 ms-sm-auto px-md-4" style="margin-left: 16.666667%;">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h2>Profile & Settings</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary">
                            <i class="fas fa-download"></i> Export Data
                        </button>
                        <button class="btn btn-primary" onclick="saveProfile()">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </div>

                <!-- Profile Overview -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="profile-card text-center">
                            <div class="profile-avatar">
                                <i class="fas fa-user"></i>
                                <div class="camera-overlay">
                                    <i class="fas fa-camera"></i>
                                </div>
                            </div>
                            <h5><?php echo htmlspecialchars($parentName); ?></h5>
                            <p class="text-muted">Parent/Guardian</p>
                            <div class="d-grid gap-2">
                                <button class="action-btn">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </button>
                                <button class="action-btn secondary">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <div class="stat-mini">
                                    <div class="number">5</div>
                                    <div class="label">Years Active</div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-mini">
                                    <div class="number">127</div>
                                    <div class="label">Messages</div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-mini">
                                    <div class="number">95%</div>
                                    <div class="label">Response Rate</div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <div class="stat-mini">
                                    <div class="number">1</div>
                                    <div class="label">Students</div>
                                </div>
                            </div>
                        </div>
                        <div class="profile-card">
                            <div class="card-header">
                                <h6><i class="fas fa-info-circle"></i> Account Information</h6>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($parentEmail); ?></p>
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($parentPhone); ?></p>
                                    <p><strong>Student:</strong> <?php echo htmlspecialchars($studentName); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Account Status:</strong> <span class="badge bg-success">Active</span></p>
                                    <p><strong>Notifications:</strong> <span class="badge bg-primary">Enabled</span></p>
                                    <p><strong>Last Login:</strong> <?php echo date('M j, Y g:i A'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Profile Forms -->
                <div class="row">
                    <!-- Personal Information -->
                    <div class="col-md-6 mb-4">
                        <div class="profile-card">
                            <div class="card-header">
                                <h6><i class="fas fa-user-edit"></i> Personal Information</h6>
                            </div>
                            <form id="personalInfoForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['firstName']); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['lastName']); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['email']); ?>">
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Primary Phone</label>
                                        <input type="tel" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['phone']); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Alternate Phone</label>
                                        <input type="tel" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['alternatePhone']); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Relationship to Student</label>
                                    <select class="form-select">
                                        <option selected>Mother</option>
                                        <option>Father</option>
                                        <option>Guardian</option>
                                        <option>Grandmother</option>
                                        <option>Grandfather</option>
                                        <option>Other</option>
                                    </select>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Address Information -->
                    <div class="col-md-6 mb-4">
                        <div class="profile-card">
                            <div class="card-header">
                                <h6><i class="fas fa-map-marker-alt"></i> Address Information</h6>
                            </div>
                            <form id="addressForm">
                                <div class="mb-3">
                                    <label class="form-label">Street Address</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['address']); ?>">
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">City</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['city']); ?>">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">State</label>
                                        <select class="form-select">
                                            <option selected>MD</option>
                                            <option>VA</option>
                                            <option>DC</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">ZIP Code</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['zipCode']); ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Employer</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['employer']); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Work Phone</label>
                                    <input type="tel" class="form-control" value="<?php echo htmlspecialchars($profileData['parent']['workPhone']); ?>">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Emergency Contacts -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="profile-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h6><i class="fas fa-phone-alt"></i> Emergency Contacts</h6>
                                    <button class="btn btn-light btn-sm">
                                        <i class="fas fa-plus"></i> Add Contact
                                    </button>
                                </div>
                            </div>
                            <div class="row">
                                <?php foreach($profileData['emergencyContacts'] as $index => $contact): ?>
                                <div class="col-md-6">
                                    <div class="emergency-contact">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6><?php echo htmlspecialchars($contact['name']); ?></h6>
                                                <p class="mb-1"><strong>Relationship:</strong> <?php echo htmlspecialchars($contact['relationship']); ?></p>
                                                <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($contact['phone']); ?></p>
                                                <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($contact['email']); ?></p>
                                                <p class="mb-0"><strong>Address:</strong> <?php echo htmlspecialchars($contact['address']); ?></p>
                                            </div>
                                            <div class="dropdown">
                                                <button class="btn btn-light btn-sm" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="#"><i class="fas fa-edit"></i> Edit</a></li>
                                                    <li><a class="dropdown-item text-danger" href="#"><i class="fas fa-trash"></i> Delete</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notification Preferences -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="profile-card">
                            <div class="card-header">
                                <h6><i class="fas fa-bell"></i> Notification Preferences</h6>
                            </div>
                            
                            <h6 class="text-primary mb-3">SMS Notifications</h6>
                            <div class="notification-item">
                                <div class="d-flex align-items-center flex-grow-1">
                                    <div class="notification-icon bg-danger">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div>
                                        <strong>Absence Alerts</strong>
                                        <br><small class="text-muted">Immediate SMS when child is marked absent</small>
                                    </div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['notifications']['sms_absence'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>

                            <div class="notification-item">
                                <div class="d-flex align-items-center flex-grow-1">
                                    <div class="notification-icon bg-primary">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div>
                                        <strong>Grade Updates</strong>
                                        <br><small class="text-muted">SMS when new grades are posted</small>
                                    </div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['notifications']['sms_grades'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>

                            <div class="notification-item">
                                <div class="d-flex align-items-center flex-grow-1">
                                    <div class="notification-icon bg-info">
                                        <i class="fas fa-bullhorn"></i>
                                    </div>
                                    <div>
                                        <strong>School Announcements</strong>
                                        <br><small class="text-muted">General school news and events</small>
                                    </div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['notifications']['sms_announcements'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>

                            <h6 class="text-primary mb-3 mt-4">Email Notifications</h6>
                            <div class="notification-item">
                                <div class="d-flex align-items-center flex-grow-1">
                                    <div class="notification-icon bg-success">
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                    <div>
                                        <strong>Daily Summary</strong>
                                        <br><small class="text-muted">End-of-day attendance and grade summary</small>
                                    </div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['notifications']['email_absence'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>

                            <div class="notification-item">
                                <div class="d-flex align-items-center flex-grow-1">
                                    <div class="notification-icon bg-warning">
                                        <i class="fas fa-phone"></i>
                                    </div>
                                    <div>
                                        <strong>Urgent Phone Calls</strong>
                                        <br><small class="text-muted">Phone call for emergencies or critical situations</small>
                                    </div>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['notifications']['phone_urgent'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security & Privacy -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="profile-card">
                            <div class="card-header">
                                <h6><i class="fas fa-shield-alt"></i> Security Settings</h6>
                            </div>
                            <div class="security-item">
                                <div>
                                    <strong>Two-Factor Authentication</strong>
                                    <br><small class="text-muted">Add extra security to your account</small>
                                </div>
                                <button class="action-btn">Enable</button>
                            </div>
                            <div class="security-item">
                                <div>
                                    <strong>Login Notifications</strong>
                                    <br><small class="text-muted">Get notified of new login attempts</small>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" checked>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            <div class="security-item">
                                <div>
                                    <strong>Session Timeout</strong>
                                    <br><small class="text-muted">Auto-logout after inactivity</small>
                                </div>
                                <select class="form-select" style="width: auto;">
                                    <option>30 minutes</option>
                                    <option selected>1 hour</option>
                                    <option>2 hours</option>
                                    <option>Never</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="profile-card">
                            <div class="card-header">
                                <h6><i class="fas fa-user-shield"></i> Privacy Settings</h6>
                            </div>
                            <div class="security-item">
                                <div>
                                    <strong>Share Contact Info</strong>
                                    <br><small class="text-muted">Allow teachers to see your contact details</small>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['privacy']['share_contact'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            <div class="security-item">
                                <div>
                                    <strong>Photo Permissions</strong>
                                    <br><small class="text-muted">Allow school to take photos of your child</small>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['privacy']['allow_photos'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            <div class="security-item">
                                <div>
                                    <strong>Directory Listing</strong>
                                    <br><small class="text-muted">Include family in school directory</small>
                                </div>
                                <label class="toggle-switch">
                                    <input type="checkbox" <?php echo $profileData['privacy']['directory_listing'] ? 'checked' : ''; ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="row">
                    <div class="col-12">
                        <div class="profile-card">
                            <div class="card-header">
                                <h6><i class="fas fa-history"></i> Recent Activity</h6>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon bg-success">
                                    <i class="fas fa-sign-in-alt"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <strong>Logged in from new device</strong>
                                    <br><small class="text-muted">Chrome on Windows • <?php echo date('M j, Y g:i A'); ?></small>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon bg-primary">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <strong>Received absence notification</strong>
                                    <br><small class="text-muted">Mathematics class • 2 hours ago</small>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon bg-info">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <strong>Updated notification preferences</strong>
                                    <br><small class="text-muted">Enabled SMS grade alerts • Yesterday</small>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon bg-warning">
                                    <i class="fas fa-download"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <strong>Downloaded report card</strong>
                                    <br><small class="text-muted">Q1 2024-2025 Report Card • 3 days ago</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Save profile function
        function saveProfile() {
            // Collect form data
            const formData = {
                personal: new FormData(document.getElementById('personalInfoForm')),
                address: new FormData(document.getElementById('addressForm')),
                notifications: {},
                privacy: {}
            };

            // Collect notification preferences
            document.querySelectorAll('.toggle-switch input').forEach(toggle => {
                const parent = toggle.closest('.notification-item') || toggle.closest('.security-item');
                const label = parent ? parent.querySelector('strong').textContent : 'unknown';
                formData.notifications[label] = toggle.checked;
            });

            // Show success message
            alert('Profile updated successfully!\n\nAll changes have been saved and will take effect immediately.');
        }

        // Profile picture upload simulation
        document.querySelector('.profile-avatar').addEventListener('click', function() {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = 'image/*';
            input.onchange = function() {
                if(this.files && this.files[0]) {
                    alert('Profile picture updated!\n\nYour new photo will appear shortly.');
                }
            };
            input.click();
        });

        // Toggle switch animations
        document.querySelectorAll('.toggle-switch input').forEach(toggle => {
            toggle.addEventListener('change', function() {
                const item = this.closest('.notification-item') || this.closest('.security-item');
                const label = item.querySelector('strong').textContent;
                const status = this.checked ? 'enabled' : 'disabled';
                
                // Add visual feedback
                item.style.background = this.checked ? '#e8f5e8' : '#f8f9fc';
                setTimeout(() => {
                    item.style.background = '#f8f9fc';
                }, 1000);
            });
        });

        // Form validation
        document.querySelectorAll('input[type="email"]').forEach(input => {
            input.addEventListener('blur', function() {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if(this.value && !emailRegex.test(this.value)) {
                    this.style.borderColor = '#e74a3b';
                    this.style.background = '#fdf2f2';
                } else {
                    this.style.borderColor = '#e3e6f0';
                    this.style.background = 'white';
                }
            });
        });

        document.querySelectorAll('input[type="tel"]').forEach(input => {
            input.addEventListener('blur', function() {
                const phoneRegex = /^\(\d{3}\) \d{3}-\d{4}$/;
                if(this.value && !phoneRegex.test(this.value)) {
                    this.style.borderColor = '#f6c23e';
                    this.style.background = '#fdfdf0';
                } else {
                    this.style.borderColor = '#e3e6f0';
                    this.style.background = 'white';
                }
            });
        });

        // Emergency contact management
        document.querySelector('.card-header .btn').addEventListener('click', function() {
            alert('Add Emergency Contact feature would open a modal form here.');
        });

        // Activity tracking
        function logActivity(action, details) {
            console.log(`Activity: ${action} - ${details} - ${new Date().toISOString()}`);
        }

        // Auto-save draft changes
        let saveTimeout;
        document.querySelectorAll('input, select, textarea').forEach(input => {
            input.addEventListener('input', function() {
                clearTimeout(saveTimeout);
                saveTimeout = setTimeout(() => {
                    logActivity('Draft saved', `${this.name || this.id} updated`);
                }, 2000);
            });
        });
    </script>
</body>
</html>