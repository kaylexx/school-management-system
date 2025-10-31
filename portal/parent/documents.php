<?php
session_start();

// Check if user is logged in and is a parent
if (!isset($_SESSION['userID']) || $_SESSION['categoryID'] != 4) {
    header('Location: ../index.php');
    exit();
}

$parentName = $_SESSION['firstName'] . ' ' . $_SESSION['surName'];
$parentID = $_SESSION['userID'];

// Database connection
require_once('../../essentials/config.php');

// Get all students associated with this parent
$sql = "SELECT s.*, u.firstName, u.surName, c.className, g.gradeName 
        FROM student s 
        LEFT JOIN usertable u ON s.studentID = u.userID 
        LEFT JOIN classtable c ON s.classID = c.classID
        LEFT JOIN gradetable g ON s.gradeID = g.gradeID
        WHERE s.studentID IN (SELECT studentID FROM studentparenttable WHERE parentid = :parentId)";

$stmt = $dbh->prepare($sql);
$stmt->bindParam(':parentId', $parentID);
$stmt->execute();
$studentData = $stmt->fetchAll(PDO::FETCH_ASSOC);

// For display purposes, we'll show the first student's info in the header
$primaryStudent = !empty($studentData) ? $studentData[0] : null;

// Sample documents data (in a real application, this would come from a documents table)
$documentsData = [
    [
        'category' => 'Report Cards',
        'documents' => [
            [
                'name' => 'Q1 2024-2025 Report Card',
                'type' => 'PDF',
                'size' => '2.3 MB',
                'date' => '2024-11-15',
                'status' => 'new',
                'description' => 'First quarter academic report',
                'icon' => 'fa-file-pdf',
                'color' => 'danger'
            ],
            [
                'name' => 'Q4 2023-2024 Report Card',
                'type' => 'PDF',
                'size' => '2.1 MB',
                'date' => '2024-06-10',
                'status' => 'viewed',
                'description' => 'Final quarter academic report',
                'icon' => 'fa-file-pdf',
                'color' => 'danger'
            ],
            [
                'name' => 'Q3 2023-2024 Report Card',
                'type' => 'PDF',
                'size' => '2.0 MB',
                'date' => '2024-03-15',
                'status' => 'viewed',
                'description' => 'Third quarter academic report',
                'icon' => 'fa-file-pdf',
                'color' => 'danger'
            ]
        ]
    ],
    [
        'category' => 'Academic Records',
        'documents' => [
            [
                'name' => '2024-2025 Official Transcript',
                'type' => 'PDF',
                'size' => '1.8 MB',
                'date' => '2024-09-01',
                'status' => 'viewed',
                'description' => 'Complete academic transcript',
                'icon' => 'fa-file-alt',
                'color' => 'primary'
            ],
            [
                'name' => 'Course Schedule 2024-2025',
                'type' => 'PDF',
                'size' => '0.5 MB',
                'date' => '2024-08-20',
                'status' => 'viewed',
                'description' => 'Current year class schedule',
                'icon' => 'fa-calendar',
                'color' => 'info'
            ],
            [
                'name' => 'Academic Progress Summary',
                'type' => 'PDF',
                'size' => '1.2 MB',
                'date' => '2024-10-01',
                'status' => 'new',
                'description' => 'Mid-semester progress report',
                'icon' => 'fa-chart-line',
                'color' => 'success'
            ]
        ]
    ],
    [
        'category' => 'Forms & Permissions',
        'documents' => [
            [
                'name' => 'Field Trip Permission - Science Museum',
                'type' => 'PDF',
                'size' => '0.8 MB',
                'date' => '2025-01-10',
                'status' => 'requires_action',
                'description' => 'Permission slip for upcoming field trip',
                'icon' => 'fa-file-signature',
                'color' => 'warning'
            ],
            [
                'name' => 'Emergency Contact Form',
                'type' => 'PDF',
                'size' => '0.6 MB',
                'date' => '2024-08-15',
                'status' => 'completed',
                'description' => 'Updated emergency contact information',
                'icon' => 'fa-file-medical',
                'color' => 'success'
            ],
            [
                'name' => 'Media Release Form',
                'type' => 'PDF',
                'size' => '0.4 MB',
                'date' => '2024-08-15',
                'status' => 'completed',
                'description' => 'Photo and video permission form',
                'icon' => 'fa-camera',
                'color' => 'info'
            ]
        ]
    ],
    [
        'category' => 'Health Records',
        'documents' => [
            [
                'name' => '2024-2025 Immunization Records',
                'type' => 'PDF',
                'size' => '1.1 MB',
                'date' => '2024-07-30',
                'status' => 'viewed',
                'description' => 'Complete vaccination records',
                'icon' => 'fa-file-medical-alt',
                'color' => 'success'
            ],
            [
                'name' => 'Physical Examination Form',
                'type' => 'PDF',
                'size' => '0.9 MB',
                'date' => '2024-06-15',
                'status' => 'viewed',
                'description' => 'Annual physical exam results',
                'icon' => 'fa-stethoscope',
                'color' => 'info'
            ],
            [
                'name' => 'Medication Authorization',
                'type' => 'PDF',
                'size' => '0.3 MB',
                'date' => '2024-08-20',
                'status' => 'completed',
                'description' => 'Authorization for school medication',
                'icon' => 'fa-pills',
                'color' => 'primary'
            ]
        ]
    ],
    [
        'category' => 'School Information',
        'documents' => [
            [
                'name' => '2024-2025 Student Handbook',
                'type' => 'PDF',
                'size' => '5.2 MB',
                'date' => '2024-08-01',
                'status' => 'viewed',
                'description' => 'Complete student handbook and policies',
                'icon' => 'fa-book',
                'color' => 'primary'
            ],
            [
                'name' => 'School Calendar 2024-2025',
                'type' => 'PDF',
                'size' => '1.5 MB',
                'date' => '2024-07-15',
                'status' => 'viewed',
                'description' => 'Academic year calendar with important dates',
                'icon' => 'fa-calendar-alt',
                'color' => 'warning'
            ],
            [
                'name' => 'Parent Communication Guidelines',
                'type' => 'PDF',
                'size' => '0.7 MB',
                'date' => '2024-08-01',
                'status' => 'new',
                'description' => 'Guidelines for parent-school communication',
                'icon' => 'fa-comments',
                'color' => 'info'
            ]
        ]
    ]
];

// Calculate statistics
$totalDocs = 0;
$newDocs = 0;
$requiresAction = 0;
$recentDocs = 0;

foreach($documentsData as $category) {
    foreach($category['documents'] as $doc) {
        $totalDocs++;
        if($doc['status'] == 'new') $newDocs++;
        if($doc['status'] == 'requires_action') $requiresAction++;
        if(strtotime($doc['date']) > strtotime('-30 days')) $recentDocs++;
    }
}

function getStatusBadge($status) {
    switch($status) {
        case 'new': return '<span class="badge bg-primary">New</span>';
        case 'viewed': return '<span class="badge bg-secondary">Viewed</span>';
        case 'completed': return '<span class="badge bg-success">Completed</span>';
        case 'requires_action': return '<span class="badge bg-warning">Action Required</span>';
        default: return '<span class="badge bg-light">Unknown</span>';
    }
}

function formatFileSize($size) {
    return $size;
}

function getTimeSince($date) {
    $time = time() - strtotime($date);
    
    if($time < 86400) return 'Today';
    if($time < 172800) return 'Yesterday';
    if($time < 604800) return floor($time/86400) . ' days ago';
    if($time < 2419200) return floor($time/604800) . ' weeks ago';
    if($time < 29030400) return floor($time/2419200) . ' months ago';
    return floor($time/29030400) . ' years ago';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
                    <title>Documents - Maryland Public School</title>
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
            color: var(--primary-color);
        }

        /* Document Categories */
        .category-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }

        .category-card:hover {
            transform: translateY(-5px);
        }

        .category-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e3e6f0;
        }

        .category-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        /* Document Items */
        .document-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 0.75rem;
            background: #f8f9fc;
            transition: all 0.3s;
            cursor: pointer;
            border-left: 4px solid transparent;
        }

        .document-item:hover {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transform: translateX(5px);
        }

        .document-item.new {
            border-left-color: var(--primary-color);
            background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fc 100%);
        }

        .document-item.requires-action {
            border-left-color: var(--warning-color);
            background: linear-gradient(135deg, #fff3cd 0%, #f8f9fc 100%);
        }

        /* Document Icons */
        .document-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            margin-right: 1rem;
            flex-shrink: 0;
        }

        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #858796;
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        /* Action Buttons */
        .download-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 0.35rem;
            transition: all 0.3s;
            margin-right: 0.5rem;
        }

        .download-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }

        .view-btn {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 0.35rem;
            transition: all 0.3s;
        }

        .view-btn:hover {
            background: var(--primary-color);
            color: white;
        }

        /* Upload Area */
        .upload-area {
            background: white;
            border: 3px dashed #e3e6f0;
            border-radius: 15px;
            padding: 3rem;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }

        .upload-area:hover {
            border-color: var(--primary-color);
            background: #f8f9fc;
        }

        .upload-area.dragover {
            border-color: var(--success-color);
            background: #d4edda;
        }

        /* Search Bar */
        .search-bar {
            background: white;
            border-radius: 25px;
            padding: 0.75rem 1.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58,59,69,.15);
            margin-bottom: 1.5rem;
        }

        .search-input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 1rem;
        }

        /* Filter Buttons */
        .filter-btn {
            background: transparent;
            border: 2px solid #e3e6f0;
            color: #5a5c69;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.3s;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            cursor: pointer;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        /* Recent Documents */
        .recent-docs {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .recent-doc-item {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 0.75rem;
            transition: all 0.3s;
        }

        .recent-doc-item:hover {
            background: rgba(255,255,255,0.2);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0 !important;
            }

            .category-card {
                padding: 1rem;
            }

            .document-item {
                flex-direction: column;
                text-align: center;
            }

            .document-icon {
                margin-right: 0;
                margin-bottom: 1rem;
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
                            <a class="nav-link active" href="documents.php">
                                <i class="fas fa-file-alt"></i> Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="messages.php">
                                <i class="fas fa-envelope"></i> Messages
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
            <main class="col-md-10 ms-sm-auto px-md-4" style="margin-left: 16.666667%;">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h2>Documents & Files</h2>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                            <i class="fas fa-upload"></i> Upload Document
                        </button>
                        <button class="btn btn-primary">
                            <i class="fas fa-download"></i> Download All
                        </button>
                    </div>
                </div>

                <!-- Student Selector -->
                <?php if (count($studentData) > 1): ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="studentSelector" class="form-label"><strong>Select Student:</strong></label>
                        <select class="form-select" id="studentSelector">
                            <?php foreach ($studentData as $student): ?>
                            <option value="<?php echo $student['studentID']; ?>" <?php echo ($student['studentID'] == $primaryStudent['studentID']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($student['firstName'] . ' ' . $student['surName']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Student Info Bar -->
                <div class="alert alert-light d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Student:</strong> <?php echo $primaryStudent ? htmlspecialchars($primaryStudent['firstName'] . ' ' . $primaryStudent['surName']) : 'No Student'; ?>
                        <span class="ms-3"><strong>Grade:</strong> <?php echo $primaryStudent ? htmlspecialchars($primaryStudent['gradeName']) : '10th Grade'; ?></span>
                        <span class="ms-3"><strong>Academic Year:</strong> 2024-2025</span>
                        <span class="ms-3"><strong>Total Documents:</strong> <?php echo $totalDocs; ?></span>
                    </div>
                </div>

                <!-- Document Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $totalDocs; ?></div>
                            <div class="stat-label">Total Documents</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $newDocs; ?></div>
                            <div class="stat-label">New Documents</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $requiresAction; ?></div>
                            <div class="stat-label">Require Action</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $recentDocs; ?></div>
                            <div class="stat-label">Recent (30 days)</div>
                        </div>
                    </div>
                </div>

                <!-- Search and Filter -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="search-bar">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-search text-muted me-2"></i>
                                <input type="text" class="search-input" placeholder="Search documents..." id="searchInput">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex flex-wrap">
                            <button class="filter-btn active" data-filter="all">All</button>
                            <button class="filter-btn" data-filter="new">New</button>
                            <button class="filter-btn" data-filter="requires_action">Action Needed</button>
                        </div>
                    </div>
                </div>

                <!-- Recent Documents Highlight -->
                <div class="recent-docs">
                    <h5 class="mb-3"><i class="fas fa-clock me-2"></i>Recently Added</h5>
                    <div class="row">
                        <?php 
                        $recentItems = [];
                        foreach($documentsData as $category) {
                            foreach($category['documents'] as $doc) {
                                if(strtotime($doc['date']) > strtotime('-7 days')) {
                                    $recentItems[] = $doc;
                                }
                            }
                        }
                        usort($recentItems, function($a, $b) { return strtotime($b['date']) - strtotime($a['date']); });
                        foreach(array_slice($recentItems, 0, 3) as $doc): 
                        ?>
                        <div class="col-md-4">
                            <div class="recent-doc-item">
                                <div class="d-flex align-items-center">
                                    <i class="fas <?php echo $doc['icon']; ?> me-2"></i>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($doc['name']); ?></div>
                                        <small><?php echo getTimeSince($doc['date']); ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Document Categories -->
                <?php foreach($documentsData as $categoryData): ?>
                <div class="category-card" data-category="<?php echo strtolower(str_replace(' ', '-', $categoryData['category'])); ?>">
                    <div class="category-header">
                        <h5 class="category-title">
                            <i class="fas fa-folder-open me-2"></i><?php echo htmlspecialchars($categoryData['category']); ?>
                        </h5>
                        <span class="badge bg-primary"><?php echo count($categoryData['documents']); ?> files</span>
                    </div>
                    
                    <div class="documents-list">
                        <?php foreach($categoryData['documents'] as $document): ?>
                        <div class="document-item <?php echo str_replace('_', '-', $document['status']); ?>" 
                             data-status="<?php echo $document['status']; ?>"
                             data-name="<?php echo strtolower($document['name']); ?>">
                            <div class="document-icon bg-<?php echo $document['color']; ?>">
                                <i class="fas <?php echo $document['icon']; ?>"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($document['name']); ?></h6>
                                <p class="mb-0 text-muted"><?php echo htmlspecialchars($document['description']); ?></p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i><?php echo date('M j, Y', strtotime($document['date'])); ?>
                                    <i class="fas fa-file me-1 ms-2"></i><?php echo $document['type']; ?>
                                    <i class="fas fa-hdd me-1 ms-2"></i><?php echo formatFileSize($document['size']); ?>
                                </small>
                            </div>
                            <div class="text-end">
                                <?php echo getStatusBadge($document['status']); ?>
                                <div class="mt-2">
                                    <button class="btn download-btn btn-sm">
                                        <i class="fas fa-download"></i> Download
                                    </button>
                                    <button class="btn view-btn btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </main>
        </div>
    </div>

    <!-- Upload Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="uploadModalLabel">Upload Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="upload-area" id="uploadArea">
                        <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Drag & Drop Files Here</h5>
                        <p class="text-muted">or click to browse files</p>
                        <input type="file" id="fileInput" multiple style="display: none;">
                        <button class="btn btn-primary" onclick="document.getElementById('fileInput').click()">
                            <i class="fas fa-folder-open"></i> Browse Files
                        </button>
                    </div>
                    <div class="mt-3">
                        <label for="documentCategory" class="form-label">Category</label>
                        <select class="form-select" id="documentCategory">
                            <option value="">Select Category</option>
                            <option value="medical">Health Records</option>
                            <option value="forms">Forms & Permissions</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mt-3">
                        <label for="documentDescription" class="form-label">Description (Optional)</label>
                        <textarea class="form-control" id="documentDescription" rows="3" placeholder="Brief description of the document..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Upload Documents</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const documents = document.querySelectorAll('.document-item');
            
            documents.forEach(doc => {
                const name = doc.dataset.name;
                if(name.includes(searchTerm)) {
                    doc.style.display = '';
                } else {
                    doc.style.display = 'none';
                }
            });
        });

        // Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const documents = document.querySelectorAll('.document-item');
                
                documents.forEach(doc => {
                    const status = doc.dataset.status;
                    
                    if(filter === 'all' || status === filter) {
                        doc.style.display = '';
                    } else {
                        doc.style.display = 'none';
                    }
                });
            });
        });

        // Download functionality
        document.querySelectorAll('.download-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const docName = this.closest('.document-item').querySelector('h6').textContent;
                alert(`Downloading: ${docName}\n\nIn a real application, this would start the file download.`);
            });
        });

        // View functionality
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const docName = this.closest('.document-item').querySelector('h6').textContent;
                alert(`Viewing: ${docName}\n\nIn a real application, this would open the document in a new tab or viewer.`);
            });
        });

        // Document item click
        document.querySelectorAll('.document-item').forEach(item => {
            item.addEventListener('click', function() {
                const docName = this.querySelector('h6').textContent;
                const description = this.querySelector('p').textContent;
                alert(`Document: ${docName}\n\nDescription: ${description}\n\nClick Download or View buttons for specific actions.`);
            });
        });

        // Upload area functionality
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');

        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            const files = e.dataTransfer.files;
            handleFiles(files);
        });

        uploadArea.addEventListener('click', function() {
            fileInput.click();
        });

        fileInput.addEventListener('change', function() {
            handleFiles(this.files);
        });

        function handleFiles(files) {
            for(let i = 0; i < files.length; i++) {
                const file = files[i];
                console.log('File selected:', file.name);
            }
            alert(`${files.length} file(s) selected for upload.\n\nIn a real application, these would be uploaded to the server.`);
        }
    </script>
</body>
</html> 