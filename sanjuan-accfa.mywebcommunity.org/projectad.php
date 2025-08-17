<?php

session_start();
if (!isset($_SESSION['userid'])) {
    header("Location: login.html");
    exit();
}

$loggedInUserPosition = $_SESSION['userposition'] ?? '';
$userPosition = isset($_SESSION['userposition']) ? $_SESSION['userposition'] : ''; 


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == "approve") {
    if (!isset($_SESSION['userposition']) || strtolower($_SESSION['userposition']) !== "Captain") {
        echo json_encode(["success" => false, "message" => "You are not authorized to approve projects."]);
        exit();
    }

    if (!isset($_POST['approve_id'], $_POST['new_status']) || !is_numeric($_POST['approve_id'])) {
        echo json_encode(["success" => false, "message" => "Invalid request parameters."]);
        exit();
    }

    $approveId = intval($_POST['approve_id']);
    $newStatus = intval($_POST['new_status']);

    try {
        $stmt = $conn->prepare("UPDATE project_dp SET project_approve = ? WHERE dp_id = ?");
        $stmt->execute([$newStatus, $approveId]);

        echo json_encode(["success" => true, "message" => "Project approval updated successfully."]);
    } catch (PDOException $e) {
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    }

    exit();
}

require 'connect.php'; 

try {
    $stmt = $conn->query("SELECT * FROM project_dp ORDER BY dp_id DESC");
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $title = trim($_POST['projectTitle'] ?? '');
        $desc = trim($_POST['projectDesc'] ?? '');
        $cost = trim($_POST['projectCost'] ?? '');
        $start_date = trim($_POST['projectStartDate'] ?? '');
        $approved_by = trim($_POST['projectApprove'] ?? '');
        $status = trim($_POST['projectStatus'] ?? '');
        $duration = trim($_POST['projectDuration'] ?? '');
        $category = trim($_POST['projectCategory'] ?? '');
        $location = trim($_POST['projectLocation'] ?? '');
        $responsible_person = trim($_POST['responsiblePerson'] ?? '');
        $funding_source = trim($_POST['fundingSource'] ?? '');
        $community_impact = trim($_POST['communityImpact'] ?? '');
        $projectImage = '';

        if (!$title || !$desc || !$cost || !$start_date || !$approved_by || !$status || !$duration || !$category || !$location || !$responsible_person || !$funding_source || !$community_impact) {
            header("Location: projectad.php?error=All fields are required");
            exit();
        }

        try {
            $checkQuery = "SELECT COUNT(*) FROM project_dp WHERE project_title = ?";
            $stmt = $conn->prepare($checkQuery);
            $stmt->execute([$title]);
            $exists = $stmt->fetchColumn();

            if ($exists > 0) {
                header("Location: projectad.php?error=Project title already exists");
                exit();
            }
        } catch (PDOException $e) {
            header("Location: projectad.php?error=Database error: " . urlencode($e->getMessage()));
            exit();
        }

        if (!empty($_FILES["projectImage"]["name"])) {
            $uploadDir = "uploads/";
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $projectImage = basename($_FILES["projectImage"]["name"]);
            $targetFilePath = $uploadDir . $projectImage;
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $fileType = mime_content_type($_FILES["projectImage"]["tmp_name"]);

            if (!in_array($fileType, $allowedTypes) || $_FILES["projectImage"]["size"] > 2 * 1024 * 1024) {
                header("Location: projectad.php?error=Invalid image file");
                exit();
            }

            if (!move_uploaded_file($_FILES["projectImage"]["tmp_name"], $targetFilePath)) {
                header("Location: projectad.php?error=Image upload failed");
                exit();
            }
        }

        try {
            $query = "INSERT INTO project_dp (project_title, project_desc, project_cost, project_startdate, project_approve, project_status, project_duration, project_category, project_location, responsible_person, funding_source, community_impact, proj_img) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->execute([$title, $desc, $cost, $start_date, $approved_by, $status, $duration, $category, $location, $responsible_person, $funding_source, $community_impact, $projectImage]);

            header("Location: projectad.php?success=added");
            exit();
        } catch (PDOException $e) {
            header("Location: projectad.php?error=Database error: " . urlencode($e->getMessage()));
            exit();
        }
    }

    if ($_POST['action'] == 'delete') {
        $delete_id = intval($_POST['delete_id']);

        try {
            $conn->beginTransaction();

            $stmt1 = $conn->prepare("DELETE FROM project_progress WHERE dp_id = ?");
            $stmt1->execute([$delete_id]);

            $stmt2 = $conn->prepare("DELETE FROM budget_db WHERE dp_id = ?");
            $stmt2->execute([$delete_id]);

            $stmt3 = $conn->prepare("DELETE FROM project_dp WHERE dp_id = ? LIMIT 1");
            $stmt3->execute([$delete_id]);

            $conn->commit();

            header("Location: projectad.php?delete_success=true");
            exit();
        } catch (PDOException $e) {
            $conn->rollBack();
            header("Location: projectad.php?delete_error=database");
            exit();
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Project Monitoring</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/a22814e4f6.js" crossorigin="anonymous"></script>
     <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
      <link rel="stylesheet" href="projectad.css">
              <link rel ="icon" href="images/logo.png" type="image">

</head>

<body>
    <div id="navbar-container"></div>

        <div class="text-center mt-3">
    <button id="open-modal" class="btn btn-primary">
    <i class="fas fa-plus-circle"></i> Add Project
</button>

        </div>

<div id="addProjectModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2 class="text-center">Add New Project</h2>
        <form method="POST" enctype="multipart/form-data" class="container">
            
            <div class="text-center">
                <input type="file" id="projectImage" name="projectImage" accept="image/*" required>
                <img id="imagePreview" class="project-image-preview d-none" alt="Project Image">
            </div>

            <div class="form-group">
                <label for="projectTitle">Project Title:</label>
                <input type="text" class="form-control" id="projectTitle" name="projectTitle" required>
            </div>

            <div class="form-group">
                <label for="projectDesc">Project Description:</label>
                <textarea class="form-control" id="projectDesc" name="projectDesc" required></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="projectCost">Project Cost (₱):</label>
                    <input type="number" class="form-control" id="projectCost" name="projectCost" step="0.01" required>
                </div>

                <div class="col-md-6 form-group">
                    <label for="projectDuration">Estimated Duration (in months):</label>
                    <input type="number" class="form-control" id="projectDuration" name="projectDuration" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="projectCategory">Project Category:</label>
                    <select class="form-control" id="projectCategory" name="projectCategory" required>
                        <option value="Infrastructure">Infrastructure</option>
                        <option value="Health">Health</option>
                        <option value="Education">Education</option>
                        <option value="Environment">Environment</option>
                        <option value="Livelihood">Livelihood</option>
                    </select>
                </div>

                <div class="col-md-6 form-group">
                    <label for="projectLocation">Project Location (Barangay/Zone):</label>
                    <input type="text" class="form-control" id="projectLocation" name="projectLocation" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label for="responsiblePerson">Responsible Personnel:</label>
                    <input type="text" class="form-control" id="responsiblePerson" name="responsiblePerson" required>
                </div>

                <div class="col-md-6 form-group">
                    <label for="fundingSource">Funding Source:</label>
                    <select class="form-control" id="fundingSource" name="fundingSource" required>
                        <option value="LGU">Local Government Unit (LGU)</option>
                        <option value="Private">Private Funding</option>
                        <option value="NGO">Non-Government Organization (NGO)</option>
                        <option value="Donations">Community Donations</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="communityImpact">Community Impact:</label>
                <textarea class="form-control" id="communityImpact" name="communityImpact" placeholder="How will this benefit the barangay?" required></textarea>
            </div>

            <div class="row">
                <div class="col-md-4 form-group">
                    <label for="projectStartDate">Start Date:</label>
                    <input type="date" class="form-control" id="projectStartDate" name="projectStartDate" required>
                </div>

                <div class="col-md-4 form-group">
                    <label for="projectStatus">Project Status:</label>
                    <select class="form-control" id="projectStatus" name="projectStatus" required>
                        <option value="Pending">Pending</option>
                        <option value="Ongoing">Ongoing</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>

                <div class="col-md-4 form-group">
                    <label for="projectApprove">Approval Status:</label>
                    <select class="form-control" id="projectApprove" name="projectApprove" required 
                        <?php echo ($userPosition !== 'Captain') ? 'disabled' : ''; ?>>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Rejected">Rejected</option>
                    </select>

                    <?php if ($userPosition !== 'Captain') : ?>
                        <input type="hidden" name="projectApprove" value="Pending">
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-success mt-3 w-100" name="action" value="add">Add Project</button>
        </form>
    </div>
</div>




<div class="project-container mt-4">
    <?php if (!empty($projects)) { ?>
        <?php foreach ($projects as $row) { ?>
            <div class="project-card">
                <img src="uploads/<?php echo htmlspecialchars($row['proj_img']); ?>" alt="Image for <?php echo htmlspecialchars($row['project_title']); ?>">
                <div class="card-body">
                    <h3 class="card-title"><?php echo htmlspecialchars($row['project_title']); ?></h3>
                    <p class="card-text"><?php echo htmlspecialchars($row['project_desc']); ?></p>
                    
                    <button class="btn btn-warning btn-edit text-white" data-id="<?php echo $row['dp_id']; ?>">
                        <i class="bi bi-pencil-square text-white"></i> Edit/Add Report
                    </button>
					<?php if (strcasecmp($_SESSION['userposition'], 'Captain') === 0) { ?>
    					<button class="btn <?php echo ($row['project_approve'] == 1) ? 'btn-danger' : 'btn-success'; ?> btn-approve" 
            				data-id="<?php echo $row['dp_id']; ?>" 
            				data-status="<?php echo $row['project_approve']; ?>">
        					<i class="bi <?php echo ($row['project_approve'] == 1) ? 'bi-x-circle-fill' : 'bi-check-circle-fill'; ?>"></i>
        					<span class="ms-1"><?php echo ($row['project_approve'] == 1) ? 'Disapprove' : 'Approve'; ?></span>
    					</button>
						<?php } ?>

                    <form class="d-inline" method="POST" action="projectad.php" onsubmit="return confirm('Are you sure you want to delete this project?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="delete_id" value="<?php echo $row['dp_id']; ?>">
                        <button type="submit" class="btn btn-danger btn-delete">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </form>
                </div>
            </div>
        <?php } ?>
    <?php } else { ?>
        <p>No projects found.</p>
    <?php } ?>
</div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".btn-edit").forEach(button => {
        button.addEventListener("click", function () {
            let projectId = this.getAttribute("data-id");
            console.log("DEBUG: Button Clicked, ID =", projectId); 
            window.location.href = "edit_project.php?id=" + projectId;
        });
    });
});
</script>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).on("click", ".btn-approve", function () {
    let button = $(this);
    let dp_id = button.data("id");

    $.ajax({
        url: "approve_project.php", 
        type: "POST",
        data: { dp_id: dp_id },
        dataType: "json",
        success: function (response) {
            if (response.success) {
                if (response.new_status == 1) {
                    button.removeClass("btn-success").addClass("btn-danger").text("Disapproved");
                } else {
                    button.removeClass("btn-danger").addClass("btn-success").text("Approve");
                }
            } else {
                alert(response.message);
            }
        },
        error: function () {
            alert("Error processing request.");
        }
    });
});


</script>

<script>
    $(document).ready(function () {
        $('#open-modal').on('click', function () {
            console.log("Button clicked!"); 
            $('#addProjectModal').fadeIn(); 
        });

        $('.close').on('click', function () {
            $('#addProjectModal').fadeOut(); 
        });

        $(window).on('click', function (e) {
            if ($(e.target).is('#addProjectModal')) {
                $('#addProjectModal').fadeOut();
            }
        });
    });
</script>

<script>
function loadNavBar() {
    fetch('navad.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }
            return response.text();
        })
        .then(data => {
            document.getElementById('navbar-container').innerHTML = data;

            var currentPage = window.location.pathname.split('/').pop().split('?')[0]; 
            console.log('Current page:', currentPage);

            var links = document.querySelectorAll('#navbar-container a');
            links.forEach(link => link.classList.remove('active'));

            links.forEach(link => {
                var linkHref = link.getAttribute('href').split('?')[0];
                if (linkHref === currentPage) {
                    link.classList.add('active');
                }
            });
        })
        .catch(error => console.error('Error loading the navigation bar:', error));
}

$(document).on("click", ".delete-btn", function() {
    var projectId = $(this).data("id");

    if (confirm("Are you sure you want to delete this project?")) {
        $.ajax({
            url: "projectad.php",
            type: "POST",
            data: { action: "delete", delete_id: projectId },
            dataType: "json",
            success: function(response) {
                if (response.status === "success") {
                    alert(response.message);
                    location.reload();
                } else {
                    alert(response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", error);
                alert("An error occurred while deleting.");
            }
        });
    }
});


window.onload = loadNavBar;
</script>
</body>
</html>
