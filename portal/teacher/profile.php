<?php
session_start();

// Check if user is logged in and is a teacher
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 3) {
    header('Location: ../index.php');
    exit();
}

$teacherID = $_SESSION['userID'];

$teacherName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];

// Database connection
require_once('../../essentials/config.php');

// Sample teacher profile data - will be replaced with database queries later
$teacherProfile = [
    'userID' => $teacherID,
    'firstName' => $_SESSION['firstName'],
    'surName' => $_SESSION['surName'],
    'email' => $_SESSION['login'],
    'phone' => '(410) 555-0102',
    'employeeID' => 'EMP001234',
    'department' => 'Mathematics Department',
    'position' => 'Senior Mathematics Teacher',
    'hireDate' => '2018-08-15',
    'qualification' => 'Master of Science in Mathematics Education',
    'certification' => 'Maryland State Teaching Certificate',
    'address' => '456 Teacher Lane, Baltimore, MD 21201',
    'emergencyContact' => 'Jane Brown - (410) 555-0103',
    'profilePicture' => 'https://via.placeholder.com/200',
    'bio' => 'Passionate mathematics educator with 7+ years of experience in secondary education. Dedicated to helping students discover the beauty and practical applications of mathematics.',
    'specializations' => ['Algebra', 'Geometry', 'Calculus', 'Statistics'],
    'achievements' => [
        'Teacher of the Year 2023',
        'Mathematics Excellence Award 2022',
        'Professional Development Certification 2021'
    ]
];

$teachingStats = [
    'yearsExperience' => 7,
    'totalStudentsTaught' => 450,
    'currentStudents' => 83,
    'subjectsTaught' => 3,
    'averageClassRating' => 4.8,
    'professionalDevelopmentHours' => 120
];

$preferences = [
    'emailNotifications' => true,
    'smsNotifications' => true,
    'parentCommunication' => true,
    'gradingReminders' => true,
    'attendanceAlerts' => true,
    'professionalUpdates' => false,
    'theme' => 'light',
    'language' => 'english',
    'timezone' => 'America/New_York'
];

$activityLog = [
    [
        'action' => 'Login',
        'timestamp' => '2025-08-18 08:00:00',
        'details' => 'Logged in from Chrome on Windows',
        'ipAddress' => '192.168.1.100'
    ],
    [
        'action' => 'Attendance Update',
        'timestamp' => '2025-08-18 08:15:00',
        'details' => 'Marked attendance for Mathematics 1st period',
        'ipAddress' => '192.168.1.100'
    ],
    [
        'action' => 'Grade Entry',
        'timestamp' => '2025-08-17 15:30:00',
        'details' => 'Entered grades for Chapter 5 Quiz',
        'ipAddress' => '192.168.1.100'
    ],
    [
        'action' => 'Message Sent',
        'timestamp' => '2025-08-17 10:45:00',
        'details' => 'Sent absence notification SMS',
        'ipAddress' => '192.168.1.100'
    ],
    [
        'action' => 'Profile Update',
        'timestamp' => '2025-08-16 14:20:00',
        'details' => 'Updated contact information',
        'ipAddress' => '192.168.1.100'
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
            transform: translateY(-3px);
        }

        /* Profile Header */
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 1.5rem;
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

        .profile-picture {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            object-fit: cover;
            position: relative;
            z-index: 1;
        }

        .profile-picture-upload {
            position: absolute;
            bottom: 0;
            right: 0;
            background: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--primary-color);
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            text-align: center;
            margin-bottom: 1rem;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            text-transform: uppercase;
        }

        /* Form Styles */
        .form-section {
            border-bottom: 1px solid #e3e6f0;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        /* Achievement Badges */
        .achievement-badge {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            margin: 0.25rem;
            display: inline-block;
        }

        /* Specialization Tags */
        .specialization-tag {
            background: linear-gradient(135deg, #36d1dc 0%, #5b86e5 100%);
            color: white;
            padding: 0.375rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            margin: 0.25rem;
            display: inline-block;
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

        /* Update Buttons */
        .update-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.3s;
        }

        .update-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        /* Activity Log */
        .activity-item {
            border-left: 3px solid var(--primary-color);
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fc;
            border-radius: 0 10px 10px 0;
        }

        .activity-item.login {
            border-left-color: var(--success-color);
        }

        .activity-item.grade {
            border-left-color: var(--warning-color);
        }

        .activity-item.message {
            border-left-color: var(--primary-color);
        }

        .activity-item.update {
            border-left-color: var(--danger-color);
        }

        /* Security Section */
        .security-status {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .security-status.warning {
            background: #fff3cd;
            border-color: #ffeaa7;
            color: #856404;
        }

        /* Rating Stars */
        .rating {
            color: #f6c23e;
            font-size: 1.2rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .profile-picture {
                width: 100px;
                height: 100px;
            }
            
            .stat-number {
                font-size: 2rem;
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
                    <p class="text-white text-center small">Teacher Portal</p>
                    <hr class="bg-white">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="attendance.php">
                                <i class="fas fa-calendar-check"></i> Mark Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="auto_absence.php">
                                <i class="fas fa-random"></i> Auto-Absence System
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="grades.php">
                                <i class="fas fa-chart-line"></i> Manage Grades
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-users"></i> My Students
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
                            <a class="nav-link" href="messages.php">
                                <i class="fas fa-envelope"></i> Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-file-alt"></i> Reports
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
                    <div>
                        <h2>My Profile</h2>
                        <p class="text-muted mb-0">Manage your account settings and preferences</p>
                    </div>
                    <div>
                        <button class="update-btn" onclick="saveAllChanges()">
                            <i class="fas fa-save"></i> Save All Changes
                        </button>
                    </div>
                </div>

                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="row align-items-center">
                        <div class="col-md-3 text-center">
                            <div class="position-relative d-inline-block">
                                <img src="<?php echo $teacherProfile['profilePicture']; ?>" 
                                     class="profile-picture" alt="Profile Picture">
                                <div class="profile-picture-upload" onclick="uploadProfilePicture()">
                                    <i class="fas fa-camera"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <h3><?php echo htmlspecialchars($teacherProfile['firstName'] . ' ' . $teacherProfile['surName']); ?></h3>
                            <p class="mb-2"><?php echo htmlspecialchars($teacherProfile['position']); ?></p>
                            <p class="mb-2"><?php echo htmlspecialchars($teacherProfile['department']); ?></p>
                            <p class="mb-3"><?php echo htmlspecialchars($teacherProfile['bio']); ?></p>
                            <div class="d-flex flex-wrap">
                                <div class="rating me-3">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <span class="ms-2"><?php echo $teachingStats['averageClassRating']; ?>/5.0</span>
                                </div>
                                <span class="text-light">
                                    <i class="fas fa-calendar"></i> 
                                    <?php echo $teachingStats['yearsExperience']; ?> years experience
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Teaching Statistics -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $teachingStats['yearsExperience']; ?></div>
                            <div class="stat-label">Years Teaching</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $teachingStats['totalStudentsTaught']; ?></div>
                            <div class="stat-label">Students Taught</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $teachingStats['currentStudents']; ?></div>
                            <div class="stat-label">Current Students</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $teachingStats['subjectsTaught']; ?></div>
                            <div class="stat-label">Subjects</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $teachingStats['averageClassRating']; ?></div>
                            <div class="stat-label">Class Rating</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $teachingStats['professionalDevelopmentHours']; ?></div>
                            <div class="stat-label">PD Hours</div>
                        </div>
                    </div>
                </div>

                <!-- Profile Tabs -->
                <ul class="nav nav-tabs mb-3" id="profileTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="personal-tab" data-bs-toggle="tab" data-bs-target="#personal">
                            <i class="fas fa-user"></i> Personal Information
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="professional-tab" data-bs-toggle="tab" data-bs-target="#professional">
                            <i class="fas fa-briefcase"></i> Professional Details
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="preferences-tab" data-bs-toggle="tab" data-bs-target="#preferences">
                            <i class="fas fa-cog"></i> Preferences
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security">
                            <i class="fas fa-shield-alt"></i> Security
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity">
                            <i class="fas fa-history"></i> Activity Log
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="profileTabContent">
                    <!-- Personal Information -->
                    <div class="tab-pane fade show active" id="personal">
                        <div class="profile-card">
                            <h5 class="mb-3"><i class="fas fa-user"></i> Personal Information</h5>
                            <form id="personalInfoForm">
                                <div class="form-section">
                                    <h6>Basic Information</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">First Name</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['firstName']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Last Name</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['surName']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Email Address</label>
                                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['email']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Phone Number</label>
                                                <input type="tel" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['phone']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-section">
                                    <h6>Address Information</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Home Address</label>
                                        <textarea class="form-control" rows="2"><?php echo htmlspecialchars($teacherProfile['address']); ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Emergency Contact</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['emergencyContact']); ?>">
                                    </div>
                                </div>
                                
                                <div class="form-section">
                                    <h6>Biography</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Professional Bio</label>
                                        <textarea class="form-control" rows="4"><?php echo htmlspecialchars($teacherProfile['bio']); ?></textarea>
                                        <small class="text-muted">This will be visible to students and parents</small>
                                    </div>
                                </div>
                                
                                <button type="submit" class="update-btn">
                                    <i class="fas fa-save"></i> Update Personal Information
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Professional Details -->
                    <div class="tab-pane fade" id="professional">
                        <div class="profile-card">
                            <h5 class="mb-3"><i class="fas fa-briefcase"></i> Professional Information</h5>
                            <form id="professionalInfoForm">
                                <div class="form-section">
                                    <h6>Employment Details</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Employee ID</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['employeeID']); ?>" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Hire Date</label>
                                                <input type="date" class="form-control" value="<?php echo $teacherProfile['hireDate']; ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Department</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['department']); ?>" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Position</label>
                                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['position']); ?>" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-section">
                                    <h6>Qualifications</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Highest Qualification</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['qualification']); ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Teaching Certification</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($teacherProfile['certification']); ?>">
                                    </div>
                                </div>
                                
                                <div class="form-section">
                                    <h6>Specializations</h6>
                                    <div class="mb-3">
                                        <?php foreach($teacherProfile['specializations'] as $spec): ?>
                                        <span class="specialization-tag"><?php echo htmlspecialchars($spec); ?></span>
                                        <?php endforeach; ?>
                                        <br><small class="text-muted">Contact admin to modify specializations</small>
                                    </div>
                                </div>
                                
                                <div class="form-section">
                                    <h6>Achievements</h6>
                                    <?php foreach($teacherProfile['achievements'] as $achievement): ?>
                                    <span class="achievement-badge">
                                        <i class="fas fa-trophy"></i> <?php echo htmlspecialchars($achievement); ?>
                                    </span>
                                    <?php endforeach; ?>
                                </div>
                                
                                <button type="submit" class="update-btn">
                                    <i class="fas fa-save"></i> Update Professional Information
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Preferences -->
                    <div class="tab-pane fade" id="preferences">
                        <div class="profile-card">
                            <h5 class="mb-3"><i class="fas fa-cog"></i> Account Preferences</h5>
                            <form id="preferencesForm">
                                <div class="form-section">
                                    <h6>Notification Settings</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                                <span>Email Notifications</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox" <?php echo $preferences['emailNotifications'] ? 'checked' : ''; ?>>
                                                    <span class="slider"></span>
                                                </label>
                                            </div>
                                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                                <span>SMS Notifications</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox" <?php echo $preferences['smsNotifications'] ? 'checked' : ''; ?>>
                                                    <span class="slider"></span>
                                                </label>
                                            </div>
                                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                                <span>Parent Communication Alerts</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox" <?php echo $preferences['parentCommunication'] ? 'checked' : ''; ?>>
                                                    <span class="slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                                <span>Grading Reminders</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox" <?php echo $preferences['gradingReminders'] ? 'checked' : ''; ?>>
                                                    <span class="slider"></span>
                                                </label>
                                            </div>
                                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                                <span>Attendance Alerts</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox" <?php echo $preferences['attendanceAlerts'] ? 'checked' : ''; ?>>
                                                    <span class="slider"></span>
                                                </label>
                                            </div>
                                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                                <span>Professional Updates</span>
                                                <label class="toggle-switch">
                                                    <input type="checkbox" <?php echo $preferences['professionalUpdates'] ? 'checked' : ''; ?>>
                                                    <span class="slider"></span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-section">
                                    <h6>System Preferences</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Theme</label>
                                                <select class="form-select">
                                                    <option value="light" <?php echo $preferences['theme'] === 'light' ? 'selected' : ''; ?>>Light</option>
                                                    <option value="dark" <?php echo $preferences['theme'] === 'dark' ? 'selected' : ''; ?>>Dark</option>
                                                    <option value="auto" <?php echo $preferences['theme'] === 'auto' ? 'selected' : ''; ?>>Auto</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Language</label>
                                                <select class="form-select">
                                                    <option value="english" <?php echo $preferences['language'] === 'english' ? 'selected' : ''; ?>>English</option>
                                                    <option value="spanish" <?php echo $preferences['language'] === 'spanish' ? 'selected' : ''; ?>>Spanish</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label">Timezone</label>
                                                <select class="form-select">
                                                    <option value="America/New_York" <?php echo $preferences['timezone'] === 'America/New_York' ? 'selected' : ''; ?>>Eastern Time</option>
                                                    <option value="America/Chicago">Central Time</option>
                                                    <option value="America/Denver">Mountain Time</option>
                                                    <option value="America/Los_Angeles">Pacific Time</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="update-btn">
                                    <i class="fas fa-save"></i> Save Preferences
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Security -->
                    <div class="tab-pane fade" id="security">
                        <div class="profile-card">
                            <h5 class="mb-3"><i class="fas fa-shield-alt"></i> Security Settings</h5>
                            
                            <div class="security-status">
                                <h6><i class="fas fa-check-circle"></i> Account Security Status: Good</h6>
                                <p class="mb-0">Your account is secure. Last password change: 45 days ago.</p>
                            </div>
                            
                            <form id="passwordForm">
                                <div class="form-section">
                                    <h6>Change Password</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Current Password</label>
                                                <input type="password" class="form-control" placeholder="Enter current password">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">New Password</label>
                                                <input type="password" class="form-control" placeholder="Enter new password">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Confirm New Password</label>
                                                <input type="password" class="form-control" placeholder="Confirm new password">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <small class="text-muted">
                                            Password must be at least 8 characters long and contain uppercase, lowercase, numbers, and special characters.
                                        </small>
                                    </div>
                                </div>
                                
                                <button type="submit" class="update-btn">
                                    <i class="fas fa-lock"></i> Update Password
                                </button>
                            </form>
                            
                            <div class="form-section mt-4">
                                <h6>Two-Factor Authentication</h6>
                                <div class="security-status warning">
                                    <h6><i class="fas fa-exclamation-triangle"></i> Two-Factor Authentication: Disabled</h6>
                                    <p class="mb-2">Enable 2FA for enhanced account security.</p>
                                    <button class="btn btn-warning">
                                        <i class="fas fa-mobile-alt"></i> Enable 2FA
                                    </button>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <h6>Login Sessions</h6>
                                <div class="mb-2">
                                    <strong>Current Session:</strong>
                                    <span class="float-end">Chrome on Windows - 192.168.1.100 <span class="badge bg-success">Active</span></span>
                                </div>
                                <div class="mb-2">
                                    <strong>Previous Session:</strong>
                                    <span class="float-end">Chrome on Android - 192.168.1.101 <span class="badge bg-secondary">Ended</span></span>
                                </div>
                                <button class="btn btn-outline-danger btn-sm">
                                    <i class="fas fa-sign-out-alt"></i> End All Other Sessions
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Activity Log -->
                    <div class="tab-pane fade" id="activity">
                        <div class="profile-card">
                            <h5 class="mb-3"><i class="fas fa-history"></i> Recent Activity</h5>
                            <?php foreach($activityLog as $activity): ?>
                            <div class="activity-item <?php echo strtolower($activity['action']); ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6><?php echo htmlspecialchars($activity['action']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($activity['details']); ?></p>
                                        <small class="text-muted">
                                            <i class="fas fa-clock"></i> <?php echo date('M j, Y g:i A', strtotime($activity['timestamp'])); ?>
                                            <span class="ms-3">
                                                <i class="fas fa-map-marker-alt"></i> <?php echo $activity['ipAddress']; ?>
                                            </span>
                                        </small>
                                    </div>
                                    <div>
                                        <i class="fas fa-<?php 
                                            echo $activity['action'] === 'Login' ? 'sign-in-alt' : 
                                                ($activity['action'] === 'Grade Entry' ? 'chart-line' : 
                                                 ($activity['action'] === 'Message Sent' ? 'envelope' : 
                                                  ($activity['action'] === 'Attendance Update' ? 'calendar-check' : 'edit')));
                                        ?> text-primary"></i>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <div class="text-center mt-3">
                                <button class="btn btn-outline-primary">
                                    <i class="fas fa-download"></i> Download Full Activity Log
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Profile Picture Upload Modal -->
    <div class="modal fade" id="uploadPictureModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Profile Picture</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <img id="previewImage" src="<?php echo $teacherProfile['profilePicture']; ?>" 
                             class="img-fluid rounded-circle" style="width: 200px; height: 200px; object-fit: cover;" alt="Preview">
                    </div>
                    <div class="mb-3">
                        <input type="file" class="form-control" id="profilePictureInput" accept="image/*" onchange="previewProfilePicture()">
                        <small class="text-muted">Supported formats: JPG, PNG, GIF. Max size: 5MB.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="uploadPicture()">Upload Picture</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Upload profile picture
        function uploadProfilePicture() {
            const modal = new bootstrap.Modal(document.getElementById('uploadPictureModal'));
            modal.show();
        }

        function previewProfilePicture() {
            const input = document.getElementById('profilePictureInput');
            const preview = document.getElementById('previewImage');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        function uploadPicture() {
            // In real implementation, this would upload to server
            alert('Profile picture updated successfully!');
            const modal = bootstrap.Modal.getInstance(document.getElementById('uploadPictureModal'));
            modal.hide();
        }

        // Form submissions
        document.getElementById('personalInfoForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Personal information updated successfully!');
            // In real implementation, this would submit to server
        });

        document.getElementById('professionalInfoForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Professional information updated successfully!');
            // In real implementation, this would submit to server
        });

        document.getElementById('preferencesForm').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('Preferences saved successfully!');
            // In real implementation, this would submit to server
        });

        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            // Validate password requirements
            alert('Password updated successfully!');
            // In real implementation, this would submit to server
        });

        // Save all changes
        function saveAllChanges() {
            // In real implementation, this would save all modified forms
            alert('All changes saved successfully!');
        }

        // Profile picture file input handling
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize any additional components
            console.log('Profile page loaded');
        });
    </script>
</body>
</html>