<?php

require_once 'connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Error: Invalid or missing project ID.");
}

$edit_id = intval($_GET['id']);
$project = null;
$progress_reports = [];

try {
    $stmt = $conn->prepare("SELECT * FROM project_dp WHERE dp_id = ?");
    $stmt->execute([$edit_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        die("Error: Project not found.");
    }

    $stmt = $conn->prepare("SELECT * FROM project_progress WHERE dp_id = ? ORDER BY progress_date DESC");
    $stmt->execute([$edit_id]);
    $progress_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    header("Location: projected.html?error=Database error: " . urlencode($e->getMessage()));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'edit_project') {
        $edit_id = intval($_POST['edit_id']);
        $title = trim($_POST['projectTitle']);
        $desc = trim($_POST['projectDesc']);
        $cost = trim($_POST['projectCost']);
        $start_date = trim($_POST['projectStartDate']);
        $status = trim($_POST['projectStatus']);
        $duration = trim($_POST['projectDuration']);
        $category = trim($_POST['projectCategory']);
        $location = trim($_POST['projectLocation']);
        $personnel = trim($_POST['responsiblePerson']);
        $funding_source = trim($_POST['fundingSource']);
        $impact = trim($_POST['communityImpact']);

        if (!$title || !$desc || !$cost || !$start_date || !$status || !$duration || !$category || !$location || !$personnel || !$funding_source || !$impact) {
            header("Location: edit_project.php?id=$edit_id&error=All fields are required");
            exit();
        }

        try {
            $query = "UPDATE project_dp SET 
                        project_title = ?, 
                        project_desc = ?, 
                        project_cost = ?, 
                        project_startdate = ?, 
                        project_status = ?, 
                        project_duration = ?, 
                        project_category = ?, 
                        project_location = ?, 
                        responsible_person = ?, 
                        funding_source = ?, 
                        community_impact = ?
                      WHERE dp_id = ?";
            $stmt = $conn->prepare($query);
            $stmt->execute([$title, $desc, $cost, $start_date, $status, $duration, $category, $location, $personnel, $funding_source, $impact, $edit_id]);

            header("Location: edit_project.php?id=$edit_id&success=updated");
            exit();
        } catch (PDOException $e) {
            header("Location: edit_project.php?id=$edit_id&error=Database error: " . urlencode($e->getMessage()));
            exit();
        }
    }

    if ($_POST['action'] == 'add_progress') {
        $project_id = intval($_POST['project_id']);
        $progress_desc = trim($_POST['progress_desc']);
        $progress_percentage = intval($_POST['progress_percentage']);

        if (!$progress_desc || $progress_percentage < 0 || $progress_percentage > 100) {
            header("Location: edit_project.php?id=$edit_id&error=Invalid input data");
            exit();
        }

        $image_name = null;
        if (!empty($_FILES['progress_image']['name'])) {
            $target_dir = "uploads/"; 
            $image_name = time() . "_" . basename($_FILES["progress_image"]["name"]);
            $target_file = $target_dir . $image_name;
            $image_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            if (!in_array($image_type, ['jpg', 'jpeg', 'png'])) {
                header("Location: edit_project.php?id=$edit_id&error=Only JPG, JPEG, and PNG files are allowed");
                exit();
            }

            if (!move_uploaded_file($_FILES["progress_image"]["tmp_name"], $target_file)) {
                header("Location: edit_project.php?id=$edit_id&error=Failed to upload image");
                exit();
            }
        }

        try {
            $query = "INSERT INTO project_progress (dp_id, progress_desc, progress_image, progress_percentage) 
                      VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->execute([$project_id, $progress_desc, $image_name, $progress_percentage]);

            header("Location: edit_project.php?id=$project_id&success=progress_added");
            exit();
        } catch (PDOException $e) {
            header("Location: edit_project.php?id=$edit_id&error=Database error: " . urlencode($e->getMessage()));
            exit();
        }
    }
}

$dp_id = $project['dp_id'] ?? null;
$buttonColor = "bg-red-500 hover:bg-red-700";

if ($dp_id) {
    $stmt = $conn->prepare("SELECT approve_budget_by FROM budget_db WHERE dp_id = ? LIMIT 1");
    $stmt->execute([$dp_id]);
    $approveBudgetBy = $stmt->fetchColumn();

    if (!empty($approveBudgetBy)) {
        $buttonColor = "bg-green-500 hover:bg-green-700";
    }
}

$status = isset($_POST['projectStatus']) ? trim($_POST['projectStatus']) : $project['project_status'];

$query = $conn->prepare("SELECT COALESCE(SUM(progress_percentage), 0) AS total_progress FROM project_progress WHERE dp_id = ?");
$query->execute([$edit_id]);
$row = $query->fetch(PDO::FETCH_ASSOC);
$total_progress = $row['total_progress'] ?? 0;

if ($total_progress >= 100) {
    $status = "Completed";
    
    $stmt = $conn->prepare("UPDATE project_dp SET project_status = ? WHERE dp_id = ?");
    $stmt->execute([$status, $edit_id]);
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $status = isset($_POST['projectStatus']) ? trim($_POST['projectStatus']) : '';

    $stmt = $conn->prepare("UPDATE project_dp SET project_status = ? WHERE dp_id = ?");
    $stmt->execute([$status, $edit_id]);

    header("Location: edit_project.php?id=$edit_id&success=status_updated");
    exit();
}


$project_id = $project['dp_id'] ?? null;

if ($project_id) {
    $query = $conn->prepare("SELECT SUM(progress_percentage) AS total_progress FROM project_progress WHERE dp_id = ?");
    $query->execute([$project_id]);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    $total_progress = $row['total_progress'] ?? 0;

    $remaining_progress = 100 - $total_progress;
} else {
    $remaining_progress = 100;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Project</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="edit_project.css">
    <link rel ="icon" href="images/logo.png" type="image">
</head>
<body>
    <div id="navbar-container"></div>
<div class="container">
<div class="form-container">
    <h2>Edit Project</h2>
    <?php if (isset($_GET['success'])): ?>
        <p class="success-msg">Project updated successfully!</p>       
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <p class="error-msg">
            <?= htmlspecialchars($_GET['error']) ?>
        </p>
    <?php endif; ?>

    <form action="edit_project.php?id=<?= htmlspecialchars($project['dp_id']) ?>" method="POST">
        <input type="hidden" name="edit_id" value="<?= htmlspecialchars($project['dp_id']) ?>">
        <input type="hidden" name="action" value="edit_project">

        <label>Project Title:</label>
        <input type="text" name="projectTitle" value="<?= htmlspecialchars($project['project_title']) ?>" required>

        <label>Description:</label>
        <textarea name="projectDesc" required><?= htmlspecialchars($project['project_desc']) ?></textarea>

        <label>Project Cost:</label>
        <input type="number" name="projectCost" value="<?= htmlspecialchars($project['project_cost']) ?>" required>

        <label>Start Date:</label>
        <input type="date" name="projectStartDate" value="<?= htmlspecialchars($project['project_startdate']) ?>" required>

        <label>Approved By:</label>
		<p>
    	<?= ($project['project_approve'] == 1) ? "Approved by Captain" : "Not Approved"; ?>
		</p>


        <label>Status:</label>
        <select name="projectStatus" required>
            <option value="Pending" <?= ($project['project_status'] == 'Pending') ? 'selected' : '' ?>>Pending</option>
            <option value="Ongoing" <?= ($project['project_status'] == 'Ongoing') ? 'selected' : '' ?>>Ongoing</option>
            <option value="Completed" <?= ($project['project_status'] == 'Completed') ? 'selected' : '' ?>>Completed</option>
        </select>

        <label>Estimated Duration (in months):</label>
        <input type="number" name="projectDuration" value="<?= htmlspecialchars($project['project_duration']) ?>" required>

        <label>Project Category:</label>
        <select name="projectCategory" required>
            <option value="Infrastructure" <?= ($project['project_category'] == 'Infrastructure') ? 'selected' : '' ?>>Infrastructure</option>
            <option value="Health" <?= ($project['project_category'] == 'Health') ? 'selected' : '' ?>>Health</option>
            <option value="Education" <?= ($project['project_category'] == 'Education') ? 'selected' : '' ?>>Education</option>
            <option value="Environment" <?= ($project['project_category'] == 'Environment') ? 'selected' : '' ?>>Environment</option>
            <option value="Livelihood" <?= ($project['project_category'] == 'Livelihood') ? 'selected' : '' ?>>Livelihood</option>
        </select>

        <label>Project Location (Barangay/Zone):</label>
        <input type="text" name="projectLocation" value="<?= htmlspecialchars($project['project_location']) ?>" required>

        <label>Responsible Personnel:</label>
        <input type="text" name="responsiblePerson" value="<?= htmlspecialchars($project['responsible_person']) ?>" required>

        <label>Funding Source:</label>
        <select name="fundingSource" required>
            <option value="LGU" <?= ($project['funding_source'] == 'LGU') ? 'selected' : '' ?>>Local Government Unit (LGU)</option>
            <option value="Private" <?= ($project['funding_source'] == 'Private') ? 'selected' : '' ?>>Private Funding</option>
            <option value="NGO" <?= ($project['funding_source'] == 'NGO') ? 'selected' : '' ?>>Non-Government Organization (NGO)</option>
            <option value="Donations" <?= ($project['funding_source'] == 'Donations') ? 'selected' : '' ?>>Community Donations</option>
        </select>

        <label>Community Impact:</label>
        <textarea name="communityImpact" required><?= htmlspecialchars($project['community_impact']) ?></textarea>

        <button type="submit">Update Project</button>
    </form>

    <button onclick="printProject()">Print Project</button>
<div class="ml-[210px]">
    <button onclick="window.location.href='project_planningphase.php?dp_id=<?= urlencode($dp_id) ?>'"
        class="w-full <?= $buttonColor ?> text-white text-center font-semibold py-3 px-6 rounded-xl shadow-lg transform hover:scale-105 transition duration-300">
        Go to Project Planning Phase
    </button>
</div>



<div id="printArea" style="display:none; text-align:center;">
    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin-bottom:20px;">
        <img src="images/accfa.png" alt="Barangay Logo" style="height:100px; margin-bottom:10px;">
        <div style="text-align: center;">
            <h2 style="margin:0;">Republic of the Philippines</h2>
            <h3 style="margin:0;">Barangay San Juan, Municipality of ACCFA</h3>
            <h4 style="margin:0;">Cabanatuan, Nueva Ecija</h4>
        </div>
    </div>
    <h3>PROJECT DETAILS</h3>
    <table border="1" style="width:100%; border-collapse: collapse; text-align:left;">
        <tr><th style="padding:8px;">Project Title:</th><td><?= htmlspecialchars($project['project_title']) ?></td></tr>
        <tr><th style="padding:8px;">Description:</th><td><?= htmlspecialchars($project['project_desc']) ?></td></tr>
        <tr><th style="padding:8px;">Project Cost:</th><td>₱<?= number_format($project['project_cost'], 2) ?></td></tr>
        <tr><th style="padding:8px;">Start Date:</th><td><?= htmlspecialchars($project['project_startdate']) ?></td></tr>
        <tr><th style="padding:8px;">Approved By:</th><td><?= htmlspecialchars($project['project_approve']) ?></td></tr>
        <tr><th style="padding:8px;">Status:</th><td><?= htmlspecialchars($project['project_status']) ?></td></tr>
        <tr><th style="padding:8px;">Duration:</th><td><?= htmlspecialchars($project['project_duration']) ?> months</td></tr>
        <tr><th style="padding:8px;">Category:</th><td><?= htmlspecialchars($project['project_category']) ?></td></tr>
        <tr><th style="padding:8px;">Location:</th><td><?= htmlspecialchars($project['project_location']) ?></td></tr>
        <tr><th style="padding:8px;">Responsible Personnel:</th><td><?= htmlspecialchars($project['responsible_person']) ?></td></tr>
        <tr><th style="padding:8px;">Funding Source:</th><td><?= htmlspecialchars($project['funding_source']) ?></td></tr>
        <tr><th style="padding:8px;">Community Impact:</th><td><?= htmlspecialchars($project['community_impact']) ?></td></tr>
    </table>

    <br><br>
    <p>Certified by:</p>
    <br><br>
    <p>_________________________</p>
    <p>Barangay Captain</p>
</div>
</div>
<script>
function printProject() {
    var printContent = document.getElementById("printArea").innerHTML;
    var originalContent = document.body.innerHTML;
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    location.reload(); 
}
</script>



    <div class="form-container">
        <h3>Add Progress Report</h3>
        <?php if (isset($_GET['success'])): ?>
            <p class="success-msg"><?= htmlspecialchars($_GET['success'] == "updated" ? "Project updated successfully!" : "Progress report added successfully!") ?></p>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <p class="error-msg"><?= htmlspecialchars($_GET['error']) ?></p>
        <?php endif; ?>
        <form action="edit_project.php?id=<?= $edit_id ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="project_id" value="<?= htmlspecialchars($project['dp_id']) ?>">
            <input type="hidden" name="action" value="add_progress">

            <label>Progress Description:</label>
            <textarea name="progress_desc" required></textarea>

        <label>Progress Percentage (Remaining: <?= $remaining_progress ?>%):</label>
        <input type="number" name="progress_percentage" min="0" max="<?= $remaining_progress ?>" required>

            <label>Upload Image:</label>
            <input type="file" name="progress_image" accept="image/*">

            <button type="submit">Add Progress</button>
                
        </form>
    </div>
</div>

<hr>
        <div class="progress-container">
    		<h3>Progress Reports</h3>
    		<?php if (!empty($progress_reports)): ?>
        <ul>
            <?php foreach ($progress_reports as $progress): ?>
                <li>
                    <strong><?= htmlspecialchars($progress['progress_desc']) ?></strong>
                    <br> Progress: <?= $progress['progress_percentage'] ?>%
                    <br> Date: <?= $progress['progress_date'] ?>
                    <?php if (!empty($progress['progress_image'])): ?>
                        <br><img src="uploads/<?= htmlspecialchars($progress['progress_image']) ?>" width="150" alt="Progress Image">
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No progress reports yet.</p>
    <?php endif; ?>
</div>
<script>
function loadNavBar() {
    fetch('navad.php')
        .then(response => response.text())
        .then(data => {
            document.getElementById('navbar-container').innerHTML = data;
        })
        .catch(error => console.error('Error loading the navigation bar:', error));
}

window.onload = loadNavBar;
</script>
</body>
</html>
