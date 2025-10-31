<?php
// Universal Registration Handler - Works for All Roles (Parent, Student, Teacher, etc.)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set session security settings
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_strict_mode', 1);

// Include database configuration
require_once('../essentials/config.php');

// Set JSON header
header('Content-Type: application/json');

// Response array
$response = array();

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        
        // Get role from form (parent, student, teacher, etc.)
        $role = trim($_POST['role'] ?? 'parent');
        
        // Map role to categoryID
        $roleMap = [
            'admin' => 1,
            'principal' => 2,
            'teacher' => 3,
            'parent' => 4,
            'student' => 5
        ];
        
        // Validate role
        if (!isset($roleMap[$role])) {
            throw new Exception("Invalid registration role.");
        }
        
        $categoryID = $roleMap[$role];
        $roleName = ucfirst($role);
        
        // Sanitize and validate inputs
        $firstName = trim($_POST['firstName'] ?? '');
        $middleName = trim($_POST['middleName'] ?? ''); // Optional - can be empty
        $surName = trim($_POST['surName'] ?? '');
        $dateOfBirth = trim($_POST['dateOfBirth'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $gender = intval($_POST['gender'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Optional parent information (for students)
        $parentName = trim($_POST['parentName'] ?? '');
        $relationship = trim($_POST['relationship'] ?? '');

        // Role-specific data
        $studentIDs = $_POST['studentIDs'] ?? []; // For parents

        // Sanitize optional fields (can be NULL if empty)
        $middleName = !empty($middleName) ? $middleName : null;
        $parentName = !empty($parentName) ? $parentName : null;
        $relationship = !empty($relationship) ? $relationship : null;

        // Validation: If one parent field is filled, both must be filled
        if (($parentName && !$relationship) || (!$parentName && $relationship)) {
            throw new Exception("If you provide parent information, both name and relationship are required.");
        }

        // Validation
        if (empty($firstName) || empty($surName) || empty($email) || empty($password) || empty($phone)) {
            throw new Exception("All required fields must be filled.");
        }

        // Validate Date of Birth for students (if provided)
        if ($role === 'student' && !empty($dateOfBirth)) {
            $dobTimestamp = strtotime($dateOfBirth);
            $minAge = strtotime('-25 years');
            $maxAge = strtotime('-5 years');

            if ($dobTimestamp < $minAge || $dobTimestamp > $maxAge) {
                throw new Exception("Student must be between 5 and 25 years old.");
            }
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }

        if (strlen($password) < 6) {
            throw new Exception("Password must be at least 6 characters long.");
        }

        // Check if email already exists
        $checkEmailSQL = "SELECT userID FROM usertable WHERE email = :email";
        $stmt = $dbh->prepare($checkEmailSQL);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            throw new Exception("This email is already registered. Please login or use a different email.");
        }

        // Parent-specific validation
        if ($role === 'parent') {
            if (empty($studentIDs) || !is_array($studentIDs)) {
                throw new Exception("Please provide at least one Student ID.");
            }

            // Verify all student IDs exist and are students (categoryID = 5)
            $validStudentIDs = [];
            $studentNames = [];
            
            foreach ($studentIDs as $studentID) {
                $studentID = intval($studentID);
                if ($studentID <= 0) continue;

                $checkStudentSQL = "SELECT userID, firstName, surName FROM usertable WHERE userID = :studentID AND categoryID = 5";
                $stmt = $dbh->prepare($checkStudentSQL);
                $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
                $stmt->execute();
                
                if ($stmt->rowCount() === 0) {
                    throw new Exception("Student ID {$studentID} not found. Please verify the Student ID.");
                }

                $studentData = $stmt->fetch(PDO::FETCH_ASSOC);
                $validStudentIDs[] = $studentID;
                $studentNames[] = $studentData['firstName'] . ' ' . $studentData['surName'];
            }

            if (empty($validStudentIDs)) {
                throw new Exception("No valid Student IDs provided.");
            }
        }

        // Generate 6-digit OTP
        $otp = sprintf("%06d", mt_rand(100000, 999999));
        
        // Set OTP expiry (15 minutes from now)
        $otpExpiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Hash password using MD5 (to match existing system)
        $hashedPassword = md5($password);

        // Begin transaction
        $dbh->beginTransaction();

        // ═══════════════════════════════════════════════════════
        // STUDENT ID REUSE WITH ROW LOCKING - PhD Defense Project
        // ═══════════════════════════════════════════════════════

        $userID = null;
        $isReusedID = false;

        if ($role === 'student') {

            // ═══════════════════════════════════════════════════════
            // STUDENT ID REUSE - COMPLETENESS-BASED (UNLIMITED)
            // Prevents race conditions and ensures data integrity
            // NO RANGE LIMIT - Reuses ANY student with incomplete data
            // ═══════════════════════════════════════════════════════

            error_log("========================================");
            error_log("STUDENT ID REUSE - COMPLETENESS CHECK");
            error_log("========================================");
            error_log("Searching for reusable students:");
            error_log("  - ANY categoryID = 5 (no range limit)");
            error_log("  - dateOfBirth IS NULL");
            error_log("  - address IS NULL");
            error_log("  - NOT linked to parent");

            // Find ANY student with incomplete data (no range limit)
            // CRITICAL: FOR UPDATE prevents simultaneous access by multiple registrations
            $findReusableSQL = "
                SELECT MIN(u.userID) as userID
                FROM usertable u
                WHERE u.categoryID = 5
                AND u.dateOfBirth IS NULL
                AND u.address IS NULL
                AND u.userID NOT IN (
                    SELECT DISTINCT studentID
                    FROM studentparenttable
                    WHERE studentID IS NOT NULL
                )
                FOR UPDATE
            ";

            $stmt = $dbh->prepare($findReusableSQL);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result && $result['userID']) {
                // ✅ Found reusable student
                $userID = (int)$result['userID'];
                $isReusedID = true;

                error_log("✅ Found reusable student ID: {$userID}");
                error_log("   This ID has incomplete/placeholder data");
                error_log("   Overwriting with new student information");

                // ═══════════════════════════════════════════════════════
                // UPDATE USERTABLE - Personal Information Only
                // CRITICAL: Do NOT update categoryID - it MUST remain 5
                // ═══════════════════════════════════════════════════════

                $updateStudentSQL = "UPDATE usertable SET
                                        email = :email,
                                        surName = :surName,
                                        firstName = :firstName,
                                        middleName = :middleName,
                                        dateOfBirth = :dateOfBirth,
                                        address = :address,
                                        phone = :phone,
                                        parentName = :parentName,
                                        relationship = :relationship,
                                        gender = :gender,
                                        title = :title,
                                        password = :password,
                                        email_verified = 0,
                                        verification_token = :verificationToken,
                                        verification_expiry = :verificationExpiry,
                                        created_at = NOW()
                                    WHERE userID = :userID
                                    AND categoryID = 5";

                $stmt = $dbh->prepare($updateStudentSQL);

                // Bind all parameters with correct types
                $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                $stmt->bindParam(':surName', $surName, PDO::PARAM_STR);
                $stmt->bindParam(':firstName', $firstName, PDO::PARAM_STR);
                $stmt->bindParam(':middleName', $middleName, PDO::PARAM_STR); // Can be NULL
                $stmt->bindParam(':dateOfBirth', $dateOfBirth, PDO::PARAM_STR);
                $stmt->bindParam(':address', $address, PDO::PARAM_STR);
                $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
                $stmt->bindParam(':parentName', $parentName, PDO::PARAM_STR); // Can be NULL
                $stmt->bindParam(':relationship', $relationship, PDO::PARAM_STR); // Can be NULL
                $stmt->bindParam(':gender', $gender, PDO::PARAM_INT);
                $stmt->bindParam(':title', $title, PDO::PARAM_STR);
                $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
                $stmt->bindParam(':verificationToken', $otp, PDO::PARAM_STR);
                $stmt->bindParam(':verificationExpiry', $otpExpiry, PDO::PARAM_STR);
                $stmt->bindParam(':userID', $userID, PDO::PARAM_INT);

                $stmt->execute();

                // Verify update was successful
                if ($stmt->rowCount() === 0) {
                    error_log("❌ Student UPDATE failed - UserID: {$userID}, No rows affected");
                    throw new Exception("Failed to register student. Please try again.");
                }

                // ═══════════════════════════════════════════════════════
                // VERIFY USERTABLE INTEGRITY
                // Ensure categoryID is still 5 (catches corruption)
                // ═══════════════════════════════════════════════════════

                $verifySQL = "SELECT userID, email, categoryID, verification_token
                              FROM usertable
                              WHERE userID = :userID";
                $verifyStmt = $dbh->prepare($verifySQL);
                $verifyStmt->bindParam(':userID', $userID, PDO::PARAM_INT);
                $verifyStmt->execute();
                $verifyData = $verifyStmt->fetch(PDO::FETCH_ASSOC);

                if (!$verifyData || $verifyData['categoryID'] != 5) {
                    error_log("❌ CRITICAL: CategoryID corrupted! UserID: {$userID}, CategoryID: " . ($verifyData['categoryID'] ?? 'NULL'));
                    throw new Exception("Registration failed - data integrity error.");
                }

                error_log("✅ Usertable Updated Successfully");
                error_log("   UserID: {$userID}");
                error_log("   Name: {$firstName} " . ($middleName ? $middleName . " " : "") . "{$surName}");
                error_log("   Email: {$email}");
                error_log("   DOB: {$dateOfBirth}");
                error_log("   CategoryID: {$verifyData['categoryID']}");

                // ═══════════════════════════════════════════════════════
                // CREATE/UPDATE STUDENT TABLE RECORD
                // CRITICAL: Portal pages require this table for profiles, grades, schedules
                // ═══════════════════════════════════════════════════════

                // Check if student record already exists in student table
                $checkStudentTableSQL = "SELECT studentID FROM student WHERE studentID = :studentID";
                $checkStmt = $dbh->prepare($checkStudentTableSQL);
                $checkStmt->bindParam(':studentID', $userID, PDO::PARAM_INT);
                $checkStmt->execute();

                if ($checkStmt->rowCount() === 0) {
                    // No record exists - INSERT new student record with complete data
                    // classID and gradeID start as NULL (assigned by admin/principal later)
                    $insertStudentTableSQL = "INSERT INTO student (
                                                studentID,
                                                dateOfBirth,
                                                email,
                                                address,
                                                phone,
                                                parentName,
                                                relationship,
                                                classID,
                                                gradeID,
                                                schoolyear
                                              ) VALUES (
                                                :studentID,
                                                :dateOfBirth,
                                                :email,
                                                :address,
                                                :phone,
                                                :parentName,
                                                :relationship,
                                                NULL,
                                                NULL,
                                                '2025'
                                              )";

                    $insertStmt = $dbh->prepare($insertStudentTableSQL);
                    $insertStmt->bindParam(':studentID', $userID, PDO::PARAM_INT);
                    $insertStmt->bindParam(':dateOfBirth', $dateOfBirth, PDO::PARAM_STR);
                    $insertStmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $insertStmt->bindParam(':address', $address, PDO::PARAM_STR);
                    $insertStmt->bindParam(':phone', $phone, PDO::PARAM_STR);
                    $insertStmt->bindParam(':parentName', $parentName, PDO::PARAM_STR); // Can be NULL
                    $insertStmt->bindParam(':relationship', $relationship, PDO::PARAM_STR); // Can be NULL
                    $insertStmt->execute();

                    error_log("✅ Created student table with parent info: parentName=" . ($parentName ?? 'NULL') . ", relationship=" . ($relationship ?? 'NULL'));

                } else {
                    // Record exists - update with complete data
                    $updateStudentTableSQL = "UPDATE student
                                              SET dateOfBirth = :dateOfBirth,
                                                  email = :email,
                                                  address = :address,
                                                  phone = :phone,
                                                  parentName = :parentName,
                                                  relationship = :relationship,
                                                  schoolyear = '2025'
                                              WHERE studentID = :studentID";

                    $updateStmt = $dbh->prepare($updateStudentTableSQL);
                    $updateStmt->bindParam(':studentID', $userID, PDO::PARAM_INT);
                    $updateStmt->bindParam(':dateOfBirth', $dateOfBirth, PDO::PARAM_STR);
                    $updateStmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $updateStmt->bindParam(':address', $address, PDO::PARAM_STR);
                    $updateStmt->bindParam(':phone', $phone, PDO::PARAM_STR);
                    $updateStmt->bindParam(':parentName', $parentName, PDO::PARAM_STR); // Can be NULL
                    $updateStmt->bindParam(':relationship', $relationship, PDO::PARAM_STR); // Can be NULL
                    $updateStmt->execute();

                    error_log("✅ Updated student table with parent info: parentName=" . ($parentName ?? 'NULL') . ", relationship=" . ($relationship ?? 'NULL'));
                }

                error_log("✅ STUDENT REGISTRATION COMPLETE");
                error_log("   Both usertable and student table synchronized");
                error_log("========================================");

            } else {
                // ═══════════════════════════════════════════════════════
                // NO REUSABLE STUDENTS - CREATE NEW ONE (SYSTEM SCALES UP)
                // All existing students have complete data or are linked
                // ═══════════════════════════════════════════════════════

                error_log("⚠️ No reusable students found");
                error_log("   All existing students have complete data or are linked");
                error_log("   Creating NEW student record (system scales up)");

                // INSERT new student with complete data
                $insertStudentSQL = "INSERT INTO usertable (
                                        email, surName, firstName, middleName, dateOfBirth,
                                        phone, address, parentName, relationship,
                                        gender, title, categoryID, password,
                                        email_verified, verification_token, verification_expiry, created_at
                                      ) VALUES (
                                        :email, :surName, :firstName, :middleName, :dateOfBirth,
                                        :phone, :address, :parentName, :relationship,
                                        :gender, :title, 5, :password,
                                        0, :verificationToken, :verificationExpiry, NOW()
                                      )";

                $stmt = $dbh->prepare($insertStudentSQL);
                $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                $stmt->bindParam(':surName', $surName, PDO::PARAM_STR);
                $stmt->bindParam(':firstName', $firstName, PDO::PARAM_STR);
                $stmt->bindParam(':middleName', $middleName, PDO::PARAM_STR);
                $stmt->bindParam(':dateOfBirth', $dateOfBirth, PDO::PARAM_STR);
                $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
                $stmt->bindParam(':address', $address, PDO::PARAM_STR);
                $stmt->bindParam(':parentName', $parentName, PDO::PARAM_STR);
                $stmt->bindParam(':relationship', $relationship, PDO::PARAM_STR);
                $stmt->bindParam(':gender', $gender, PDO::PARAM_INT);
                $stmt->bindParam(':title', $title, PDO::PARAM_STR);
                $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
                $stmt->bindParam(':verificationToken', $otp, PDO::PARAM_STR);
                $stmt->bindParam(':verificationExpiry', $otpExpiry, PDO::PARAM_STR);
                $stmt->execute();

                $userID = $dbh->lastInsertId();

                error_log("✅ Created NEW student ID: {$userID}");
                error_log("   System expanded to accommodate new student");

                // Create student table record for new student
                $insertStudentTableSQL = "INSERT INTO student (
                                            studentID,
                                            dateOfBirth,
                                            email,
                                            address,
                                            phone,
                                            parentName,
                                            relationship,
                                            classID,
                                            gradeID,
                                            schoolyear
                                          ) VALUES (
                                            :studentID,
                                            :dateOfBirth,
                                            :email,
                                            :address,
                                            :phone,
                                            :parentName,
                                            :relationship,
                                            NULL,
                                            NULL,
                                            '2025'
                                          )";

                $insertStmt = $dbh->prepare($insertStudentTableSQL);
                $insertStmt->bindParam(':studentID', $userID, PDO::PARAM_INT);
                $insertStmt->bindParam(':dateOfBirth', $dateOfBirth, PDO::PARAM_STR);
                $insertStmt->bindParam(':email', $email, PDO::PARAM_STR);
                $insertStmt->bindParam(':address', $address, PDO::PARAM_STR);
                $insertStmt->bindParam(':phone', $phone, PDO::PARAM_STR);
                $insertStmt->bindParam(':parentName', $parentName, PDO::PARAM_STR);
                $insertStmt->bindParam(':relationship', $relationship, PDO::PARAM_STR);
                $insertStmt->execute();

                error_log("✅ Created student table with parent info: parentName=" . ($parentName ?? 'NULL') . ", relationship=" . ($relationship ?? 'NULL'));
                error_log("✅ NEW STUDENT REGISTRATION COMPLETE");
                error_log("   Both usertable and student table created");
                error_log("========================================");
            }

        } else {

            // ═══════════════════════════════════════════════════════
            // NON-STUDENT REGISTRATION (Parent, Teacher, Admin, Principal)
            // These use normal INSERT - no ID reuse, no student table
            // ═══════════════════════════════════════════════════════

            $insertUserSQL = "INSERT INTO usertable (
                                    email, surName, firstName, phone, categoryID, gender, title,
                                    password, email_verified, verification_token, verification_expiry, created_at
                                ) VALUES (
                                    :email, :surName, :firstName, :phone, :categoryID, :gender, :title,
                                    :password, 0, :verificationToken, :verificationExpiry, NOW()
                                )";

            $stmt = $dbh->prepare($insertUserSQL);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->bindParam(':surName', $surName, PDO::PARAM_STR);
            $stmt->bindParam(':firstName', $firstName, PDO::PARAM_STR);
            $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
            $stmt->bindParam(':categoryID', $categoryID, PDO::PARAM_INT);
            $stmt->bindParam(':gender', $gender, PDO::PARAM_INT);
            $stmt->bindParam(':title', $title, PDO::PARAM_STR);
            $stmt->bindParam(':password', $hashedPassword, PDO::PARAM_STR);
            $stmt->bindParam(':verificationToken', $otp, PDO::PARAM_STR);
            $stmt->bindParam(':verificationExpiry', $otpExpiry, PDO::PARAM_STR);
            $stmt->execute();

            $userID = $dbh->lastInsertId();

            error_log("✅ New {$role} created - UserID: {$userID}, Email: {$email}");
        }

        // At this point, $userID is set (either reused or newly created)

        // Parent-specific: Link to students
        if ($role === 'parent' && !empty($validStudentIDs)) {
            $insertLinkSQL = "INSERT INTO studentparenttable (studentID, parentid) VALUES (:studentID, :parentID)";
            $stmt = $dbh->prepare($insertLinkSQL);

            foreach ($validStudentIDs as $studentID) {
                $stmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
                $stmt->bindParam(':parentID', $userID, PDO::PARAM_INT);
                $stmt->execute();
            }

            // ═══════════════════════════════════════════════════════
            // UPDATE STUDENT'S PARENT INFORMATION
            // After parent-student link is created, update student's records
            // ═══════════════════════════════════════════════════════

            // Get parent's full name from usertable
            $getParentInfoSQL = "SELECT CONCAT(firstName, ' ', COALESCE(CONCAT(middleName, ' '), ''), surName) as fullName
                                 FROM usertable
                                 WHERE userID = :parentID";
            $parentStmt = $dbh->prepare($getParentInfoSQL);
            $parentStmt->bindParam(':parentID', $userID, PDO::PARAM_INT);
            $parentStmt->execute();
            $parentInfo = $parentStmt->fetch(PDO::FETCH_ASSOC);

            $parentFullName = $parentInfo['fullName'] ?? null;

            // Get relationship from form (should be provided during parent registration)
            // Note: This assumes the parent registration form collects relationship
            $parentRelationship = trim($_POST['relationship'] ?? 'Parent');

            error_log("✅ Parent-Student Link Created");
            error_log("   Parent: {$parentFullName} (ID: {$userID})");
            error_log("   Relationship: {$parentRelationship}");

            // Update each linked student's records with parent information
            foreach ($validStudentIDs as $studentID) {
                // Update student table
                $updateStudentParentInfoSQL = "UPDATE student
                                                SET parentName = :parentName,
                                                    relationship = :relationship
                                                WHERE studentID = :studentID";

                $updateStudentStmt = $dbh->prepare($updateStudentParentInfoSQL);
                $updateStudentStmt->bindParam(':parentName', $parentFullName, PDO::PARAM_STR);
                $updateStudentStmt->bindParam(':relationship', $parentRelationship, PDO::PARAM_STR);
                $updateStudentStmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
                $updateStudentStmt->execute();

                // Also update usertable (student's record)
                $updateUserTableParentInfoSQL = "UPDATE usertable
                                                  SET parentName = :parentName,
                                                      relationship = :relationship
                                                  WHERE userID = :studentID
                                                  AND categoryID = 5";

                $updateUserStmt = $dbh->prepare($updateUserTableParentInfoSQL);
                $updateUserStmt->bindParam(':parentName', $parentFullName, PDO::PARAM_STR);
                $updateUserStmt->bindParam(':relationship', $parentRelationship, PDO::PARAM_STR);
                $updateUserStmt->bindParam(':studentID', $studentID, PDO::PARAM_INT);
                $updateUserStmt->execute();

                error_log("✅ Updated student's parent information");
                error_log("   StudentID: {$studentID}");
                error_log("   Parent: {$parentFullName}");
                error_log("   Relationship: {$parentRelationship}");
            }
        }

        // Commit transaction
        $dbh->commit();

        // Send OTP via email
        $subject = "Your Verification Code - Maryland Public School";
        
        // Prepare additional info for email
        $additionalInfo = '';
        if ($role === 'parent' && !empty($studentNames)) {
            $childrenList = implode(", ", $studentNames);
            $additionalInfo = "<div class='info-box'>
                <strong>👶 Linked Children:</strong> {$childrenList}
            </div>";
        }
        
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f4f4f4; }
                .container { max-width: 600px; margin: 20px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 0 20px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .content { padding: 40px 30px; }
                .otp-box { background: #f8f9fc; border: 3px dashed #667eea; padding: 20px; text-align: center; margin: 30px 0; border-radius: 10px; }
                .otp-code { font-size: 48px; font-weight: bold; color: #667eea; letter-spacing: 8px; font-family: monospace; }
                .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
                .footer { background: #f8f9fc; padding: 20px; text-align: center; color: #666; font-size: 12px; }
                .info-box { background: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px; margin: 20px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1 style='margin:0; font-size: 28px;'>🏫 Maryland Public School</h1>
                    <p style='margin: 10px 0 0 0; opacity: 0.9;'>{$roleName} Portal Registration</p>
                </div>
                <div class='content'>
                    <h2 style='color: #2d3748;'>Hello {$firstName} {$surName}!</h2>
                    <p style='font-size: 16px;'>Thank you for registering as a <strong>{$roleName}</strong> with Maryland Public School. To complete your registration, please verify your email address.</p>
                    
                    <div class='otp-box'>
                        <p style='margin: 0 0 10px 0; color: #666; font-size: 14px;'>Your Verification Code:</p>
                        <div class='otp-code'>{$otp}</div>
                        <p style='margin: 15px 0 0 0; color: #666; font-size: 12px;'>Enter this code on the verification page</p>
                    </div>
                    
                    <div class='info-box'>
                        <strong>📧 Email:</strong> {$email}<br>
                        <strong>👤 Role:</strong> {$roleName}
                    </div>
                    
                    {$additionalInfo}
                    
                    <div class='warning'>
                        <strong>⏰ Important:</strong> This code will expire in <strong>15 minutes</strong>. Please complete verification promptly.
                    </div>
                    
                    <p style='font-size: 14px; color: #666;'>After verification, you'll be able to access your {$roleName} portal and all its features.</p>
                    
                    <p style='font-size: 14px; color: #999; margin-top: 30px;'>If you did not create this account, please ignore this email or contact the school administration.</p>
                </div>
                <div class='footer'>
                    <p style='margin: 0;'><strong>Maryland Public School</strong></p>
                    <p style='margin: 5px 0;'>Real-Time Student Attendance System</p>
                    <p style='margin: 5px 0;'>This is an automated message, please do not reply.</p>
                    <p style='margin: 15px 0 0 0; font-size: 11px;'>© 2025 Maryland Public School. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Maryland Public School <noreply@marylandschool.edu>" . "\r\n";
        $headers .= "Reply-To: support@marylandschool.edu" . "\r\n";

        // Send email
        $emailSent = @mail($email, $subject, $message, $headers);

        // Success response
        $response['status'] = 'success';
        $response['userID'] = $userID;
        $response['email'] = $email;
        $response['role'] = $role;

        // For students, include the Student ID in response
        if ($role === 'student') {
            $response['studentID'] = $userID;
            $response['isReusedID'] = $isReusedID;
        }
        
        if ($emailSent) {
            $response['message'] = "Registration successful! We've sent a 6-digit verification code to {$email}. Please check your email and enter the code to complete registration.";
        } else {
            $response['message'] = "Registration successful! Please check your email for the verification code. (Email sending may be delayed)";
            error_log("OTP Email failed to send to: {$email}. OTP Code: {$otp}");
        }
        
        $response['redirectUrl'] = 'verify_otp.php?email=' . urlencode($email) . '&role=' . $role;

    } else {
        throw new Exception("Invalid request method.");
    }

} catch (Exception $e) {
    // Rollback transaction if it was started
    if (isset($dbh) && $dbh->inTransaction()) {
        $dbh->rollBack();
    }
    
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    
    // Log error for debugging
    error_log("Registration Error: " . $e->getMessage());
}

// Output JSON response
echo json_encode($response);
exit();
?>