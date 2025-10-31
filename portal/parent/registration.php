<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 1); // if using HTTPS
    ini_set('session.use_strict_mode', 1);
    session_start();
}

try {
    $sender = $_SESSION['login'] ?? null;
    $firstName = isset($_SESSION['firstName']) ? ucfirst(strtolower($_SESSION['firstName'])) : '';
    $surName = isset($_SESSION['surName']) ? ucfirst($_SESSION['surName']) : '';
    $userName = trim($firstName . ' ' . $surName);
    if (!$sender) {
        header("Location: ../index.php");
        exit;
    }
} catch (Exception $e) {
    header("Location: ../index.php");
    exit;
}
?>

<?php include('head.php'); ?>
<?php include('header.php'); ?>
<?php include('LeftMenu.php'); ?>

<div class="content-wrapper">
    <!-- Content Header -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row sm-2">
                <div class="col-sm-6">
                    <h5>Course Registration</h5>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="#">Home</a></li>
                        <li class="breadcrumb-item active">Course Registration</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Search Criteria Card -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card card-primary">
                        <div class="card-header"><h3 class="card-title">Search Criteria</h3></div>
                        <div class="card-body">
                            <form id="searchForm" enctype="multipart/form-data" onsubmit="return false;">
                                <div class="row">
                                    <div class="col-sm-3">
                                        <div class="form-group">
                                            <label>Class Name</label>
                                            <select class="form-control select2" style="width: 100%;" id="class">
                                                <option value="0">-- Select Class --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-3">
                                        <div class="form-group">
                                            <label>Grade</label>
                                            <select class="form-control select2" style="width: 100%;" id="grade">
                                                <option value="0">-- Select Grade --</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-3">
                                        <div class="form-group">
                                            <label>Quarter</label>
                                            <select class="form-control select2" style="width: 100%;" id="quater">
                                                <option value="0">-- Select Quarter --</option>
                                            </select>
                                        </div>
                                    </div>
									<div class="col-sm-2">
									  <div class="form-group">
										<label>Year</label>
										<select class="form-control select2" style="width: 100%;" id="year">
										  <option value="0">-- Select Year --</option>
										  <!-- options will be loaded dynamically -->
										</select>
									  </div>
									</div>
                                    <div class="col-sm-1">
                                        <div class="form-group">
                                            <label for="btnsearch" class="d-block invisible">Search</label>
                                            <button type="button" class="btn btn-primary" id="btnsearch">Search</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Courses & Registered Courses -->
            <div class="row">
                <!-- Available Courses -->
                <div class="col-md-6">
                    <div class="card card-primary">
                        <div class="card-header"><h3 class="card-title">Course(s)</h3></div>
                        <div class="card-body" style="padding: 0.5rem !important;">
                            <table id="subjectTable" class="table table-bordered table-hover mb-1" style="margin-bottom: 0 !important;">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" id="selectAllAvailable"></th>
                                        <th>Code</th>
                                        <th>Course/Subject</th>
                                        <th>Unit</th>
                                    </tr>
                                </thead>
                                <tbody id="subjectTableBody"></tbody>
                            </table>
                            <button type="button" class="btn btn-primary btn-sm" id="btnRegister" style="margin-top: 0.35rem; margin-bottom: 0.25rem;">Register</button>
                        </div>
                    </div>
                </div>

                <!-- Registered Courses -->
                <div class="col-md-6">
                    <div class="card card-primary">
                        <div class="card-header"><h3 class="card-title">Registered Course(s)</h3></div>
                        <div class="card-body" style="padding: 0.5rem !important;">
                            <table id="registeredTable" class="table table-bordered table-hover mb-1" style="margin-bottom: 0 !important;">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" id="selectAllRegistered"></th>
                                        <th>Code</th>
                                        <th>Course/Subject</th>
                                        <th>Unit</th>
                                    </tr>
                                </thead>
                                <tbody id="registeredTableBody"></tbody>
                            </table>
                            <button type="button" class="btn btn-primary btn-sm" id="btnDeregister" style="margin-top: 0.35rem; margin-bottom: 0.25rem;">De-Register</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include('footer.php'); ?>

<script>
$(document).ready(function() {
    let classID = 0, gradeID = 0, quarterID = 0;

    // Load dropdowns on page load
    loadClass();
    loadGrade();
    loadQuater();
	loadYear();

    // Event handlers for dropdown changes
    $('#class').change(function() {
        classID = $(this).val();
    });

    $('#grade').change(function() {
        gradeID = $(this).val();
    });

    $('#quater').change(function() {
        quarterID = $(this).val();
    });
	
	let yearID = 0;

	$('#year').change(function() {
		yearID = $(this).val();
	});

    // Search button clicked - load subjects and registered courses
    $('#btnsearch').click(function() {
		if (classID <= 0) {
			alert("Please select your class.");
			return;
		}
		if (gradeID <= 0) {
			alert("Please select your grade.");
			return;
		}
		if (quarterID <= 0) {
			alert("Please select a quarter.");
			return;
		}
		if (yearID <= 0) {
			alert("Please select a year.");
			return;
		}
		loadSubjects();
		loadRegisteredCourses();
	});


    // Load classes into dropdown
    function loadClass() {
        $.ajax({
            type: 'POST',
            url: '../principal/subjectdata.php',
            dataType: 'json',
            data: { action: 'LoadClass' },
            success: function(response) {
                let sel = $('#class');
                sel.find('option:not(:first)').remove();
                response.forEach(function(c) {
                    sel.append('<option value="' + c.classID + '">' + c.className + '</option>');
                });
            },
            error: function() {
                alert('Failed to load classes.');
            }
        });
    }

    // Load grades into dropdown
    function loadGrade() {
        $.ajax({
            type: 'POST',
            url: '../principal/subjectdata.php',
            dataType: 'json',
            data: { action: 'LoadGrade' },
            success: function(response) {
                let sel = $('#grade');
                sel.find('option:not(:first)').remove();
                response.forEach(function(g) {
                    sel.append('<option value="' + g.gradeID + '">' + g.gradeName + '</option>');
                });
            },
            error: function() {
                alert('Failed to load grades.');
            }
        });
    }

    // Load quarters into dropdown
    function loadQuater() {
        $.ajax({
            type: 'POST',
            url: '../principal/subjectdata.php',
            dataType: 'json',
            data: { action: 'LoadQuater' },
            success: function(response) {
                let sel = $('#quater');
                sel.find('option:not(:first)').remove();
                response.forEach(function(q) {
                    sel.append('<option value="' + q.quaterID + '">' + q.quaterName + '</option>');
                });
            },
            error: function() {
                alert('Failed to load quarters.');
            }
        });
    }

    // Load subjects based on selected class & grade
    function loadSubjects() {
        $.ajax({
            url: 'registrationdata.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'LoadSubject',
                classID: classID,
                gradeID: gradeID,
				yearID: yearID
            },
            success: function(response) {
                if (response.status === 'success') {
                    let tbody = $('#subjectTableBody');
                    tbody.empty();
                    response.data.forEach(function(course) {
                        tbody.append(`
                            <tr>
                                <td><input type="checkbox" class="rowCheckboxAvailable" value="${course.courseID}"></td>
                                <td>${course.courseCode}</td>
                                <td>${course.courseName}</td>
                                <td>${course.courseUnit}</td>
                            </tr>
                        `);
                    });
                } else {
                    alert('Failed to load courses: ' + response.message);
                }
            },
            error: function() {
                alert('Error loading courses.');
            }
        });
    }

    // Load courses the student has registered for
    function loadRegisteredCourses() {
        $.ajax({
            url: 'registrationdata.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'loadRegisteredCourses'
            },
            success: function(response) {
                if (response.status === 'success') {
                    let tbody = $('#registeredTableBody');
                    tbody.empty();
                    if (response.data.length === 0) {
                        tbody.append('<tr><td colspan="4" class="text-center">No courses registered.</td></tr>');
                    } else {
                        response.data.forEach(function(course) {
                            tbody.append(`
                                <tr>
                                    <td><input type="checkbox" class="rowCheckboxRegistered" value="${course.courseID}"></td>
                                    <td>${course.courseCode}</td>
                                    <td>${course.courseName}</td>
                                    <td>${course.courseUnit}</td>
                                </tr>
                            `);
                        });
                    }
                } else {
                    alert('Failed to load registered courses: ' + response.message);
                }
            },
            error: function() {
                alert('Error loading registered courses.');
            }
        });
    }

    // Register selected courses
    $('#btnRegister').click(function() {
        let selected = [];
        $('.rowCheckboxAvailable:checked').each(function() {
            selected.push($(this).val());
        });
        if (selected.length === 0) {
            alert('Please select at least one course to register.');
            return;
        }
        $.ajax({
            url: 'registrationdata.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'registerCourses',
                courses: selected
            },
            success: function(response) {
                alert(response.message);
                if (response.status === 'success') {
                    loadRegisteredCourses();
                    $('.rowCheckboxAvailable').prop('checked', false);
                }
            },
            error: function() {
                alert('Error registering courses.');
            }
        });
    });

    // Deregister selected courses
    $('#btnDeregister').click(function() {
        let selected = [];
        $('.rowCheckboxRegistered:checked').each(function() {
            selected.push($(this).val());
        });
        if (selected.length === 0) {
            alert('Please select at least one course to de-register.');
            return;
        }
        $.ajax({
            url: 'registrationdata.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'deregisterCourses',
                courses: selected
            },
            success: function(response) {
                alert(response.message);
                if (response.status === 'success') {
                    loadRegisteredCourses();
                }
            },
            error: function() {
                alert('Error deregistering courses.');
            }
        });
    });

    // Select/Deselect all checkboxes on available courses table
    $('#selectAllAvailable').change(function() {
        $('.rowCheckboxAvailable').prop('checked', this.checked);
    });

    // Select/Deselect all checkboxes on registered courses table
    $('#selectAllRegistered').change(function() {
        $('.rowCheckboxRegistered').prop('checked', this.checked);
    });
	
	function loadYear() {
    $.ajax({
        type: 'POST',
        url: '../principal/subjectdata.php',
        dataType: 'json',
        data: { action: 'LoadYear' },
        success: function(response) {
            let sel = $('#year');
            sel.find('option:not(:first)').remove();
            response.forEach(function(y) {
                sel.append('<option value="' + y.yearID + '">' + y.yearName + '</option>');
            });
        },
        error: function() {
            alert('Failed to load years.');
        }
    });
}

	
	
});
</script>
