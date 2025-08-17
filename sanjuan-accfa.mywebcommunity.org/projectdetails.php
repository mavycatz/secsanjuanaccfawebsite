<?php
require 'connect.php';

$project_dp = null;
$project_progress = null;

if (isset($_GET['dp_id']) && is_numeric($_GET['dp_id'])) {
    $dp_id = (int) $_GET['dp_id'];

    try {
        $query_dp = "SELECT * FROM project_dp WHERE dp_id = :dp_id";
        $stmt_dp = $conn->prepare($query_dp);
        $stmt_dp->bindParam(':dp_id', $dp_id, PDO::PARAM_INT);
        $stmt_dp->execute();
        $project_dp = $stmt_dp->fetch(PDO::FETCH_ASSOC);

        if ($project_dp && !empty($project_dp['dp_id'])) {
            $query_progress = "SELECT * FROM project_progress WHERE dp_id = :dp_id ORDER BY progress_date DESC LIMIT 1";
            $stmt_progress = $conn->prepare($query_progress);
            $stmt_progress->bindParam(':dp_id', $project_dp['dp_id'], PDO::PARAM_INT);
            $stmt_progress->execute();
            $project_progress = $stmt_progress->fetch(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        die("<p style='color: red;'>Database error: " . htmlspecialchars($e->getMessage()) . "</p>");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($project_dp['project_title'] ?? 'Project Details'); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
             <link rel ="icon" href="images/logo.png" type="image">
</head>
<body class="bg-gray-100">
    <div id="navbar-container"></div>

    <div class="container mx-auto px-4 py-6">
        <div class="bg-white bg-opacity-80 rounded-lg shadow-lg p-6">
<h1 class="text-3xl font-bold text-blue-900 hover:text-blue-700 transition duration-300 flex items-center mb-6">
    <a href="project.php?dp_id=<?php echo urlencode($project_dp['dp_id'] ?? ''); ?>" class="flex items-center">
        <i class="fas fa-arrow-left mr-3"></i>
        <?php echo htmlspecialchars($project_dp['project_title'] ?? 'Project Details'); ?>
    </a>
</h1>


<?php if ($project_dp): ?>
    <div class="bg-white rounded-lg shadow-md p-6 mb-8 border-l-4 border-primary">
        <h2 class="text-2xl font-semibold mb-4"><?php echo htmlspecialchars($project_dp['project_title']); ?></h2>
        <div class="flex flex-col md:flex-row">
            <div class="md:w-1/3">
                <img src="<?php echo !empty($project_dp['proj_img']) ? 'uploads/' . htmlspecialchars($project_dp['proj_img']) : 'images/default.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($project_dp['project_title']); ?>" 
                     class="rounded-lg object-cover w-full h-auto">
            </div>
            <div class="md:w-2/3 md:pl-6 mt-4 md:mt-0">
                <p class="mb-2"><span class="font-bold">Description:</span> <?php echo htmlspecialchars($project_dp['project_desc'] ?? 'No description available.'); ?></p>
                <p class="mb-2"><span class="font-bold">Status:</span> <?php echo htmlspecialchars($project_dp['project_status'] ?? 'Unknown'); ?></p>
                <p class="mb-2"><span class="font-bold">Cost:</span> ₱<?php echo number_format((float)($project_dp['project_cost'] ?? 0), 0); ?></p>
                <p class="mb-2"><span class="font-bold">Start Date:</span> <?php echo !empty($project_dp['project_startdate']) ? date("M d, Y", strtotime($project_dp['project_startdate'])) : 'N/A'; ?></p>
                <p class="mb-2"><span class="font-bold">Location:</span> <?php echo htmlspecialchars($project_dp['project_location'] ?? 'Not specified'); ?></p>
                <p class="mb-2"><span class="font-bold">Category:</span> <?php echo htmlspecialchars($project_dp['project_category'] ?? 'Not categorized'); ?></p>
                <p class="mb-2"><span class="font-bold">Duration:</span> <?php echo htmlspecialchars($project_dp['project_duration'] ?? 'Not specified'); ?> months</p>
                <p class="mb-2"><span class="font-bold">Responsible Person:</span> <?php echo htmlspecialchars($project_dp['responsible_person'] ?? 'Not assigned'); ?></p>
                <p class="mb-2"><span class="font-bold">Funding Source:</span> <?php echo htmlspecialchars($project_dp['funding_source'] ?? 'Not specified'); ?></p>
            </div>
        </div>
    </div>

                    
<?php if (!$project_progress): ?>
    <p class="text-blue-700 font-semibold p-3 border border-blue-700 rounded-md bg-blue-50 mt-4">
        <i class="fas fa-info-circle"></i> No project progress has been recorded at this time.
    </p>
<?php endif; ?>

</div>
            
<?php else: ?>
 	<div class="bg-red-100 text-red-800 p-4 rounded mt-4">Project not found.</div>
<?php endif; ?>

<?php if ($project_progress): ?>
    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500 w-full">
        <h2 class="text-2xl font-semibold mb-4 text-blue-600 text-center">Project Progress</h2>
        
        <div class="flex flex-col md:flex-row w-full">
            <div class="w-full md:w-1/2 text-center md:text-left p-4">
                <p class="mb-2"><span class="font-semibold text-gray-700">Description:</span> 
                    <?php echo htmlspecialchars($project_progress['progress_desc'] ?? 'No description available.'); ?>
                </p>
                <p class="mb-2"><span class="font-semibold text-gray-700">Progress:</span> 
                    <?php echo htmlspecialchars($project_progress['progress_percentage'] ?? 0); ?>%
                </p>
                <p class="mb-4"><span class="font-semibold text-gray-700">Date:</span> 
                    <?php echo !empty($project_progress['progress_date']) ? date("M d, Y", strtotime($project_progress['progress_date'])) : 'N/A'; ?>
                </p>

                <div class="flex justify-center mt-4 w-full">
                    <div class="relative p-4 border-8 border-blue-400 rounded-2xl shadow-lg bg-blue-50 w-full max-w-lg">
                        <img src="<?php echo !empty($project_progress['progress_image']) ? 'uploads/' . htmlspecialchars($project_progress['progress_image']) : 'images/default.jpg'; ?>" 
                            alt="Project Progress Image" 
                            class="rounded-lg object-cover w-full max-w-sm h-auto border-4 border-blue-500 shadow-md">
                        <div class="absolute inset-0 border-8 border-dashed border-blue-300 rounded-2xl"></div>
                    </div>
                </div>
            </div>


             <div class="md:w-1/3 flex justify-center items-center ml-[100px]">      
    			<canvas id="progressChart" width="450" height="450"></canvas>
            </div>
      </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
    var ctx = document.getElementById("progressChart").getContext("2d");
    var progressPercentage = <?php echo $project_progress['progress_percentage'] ?? 0; ?>;
    const centerText = {
        id: "centerText",
        afterDraw(chart) {
            const { ctx, chartArea: { width, height } } = chart;
            ctx.save();
            ctx.font = "bold 18px Arial";
            ctx.fillStyle = "#4CAF50";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(progressPercentage + "%", width / 2, height / 2 + 20); // Move text down by 20px
        }
    };

    new Chart(ctx, {
        type: "doughnut",
        data: {
            labels: ["Completed", "Remaining"],
            datasets: [{
                data: [progressPercentage, 100 - progressPercentage],
                backgroundColor: ["#4CAF50", "#ddd"],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: "70%",
            plugins: {
                legend: { display: false }
            }
        },
        plugins: [centerText] 
    });
});

                </script>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function loadNavBar() {
            fetch('nav.html')
                .then(response => response.text())
                .then(data => {
                    document.getElementById('navbar-container').innerHTML = data;
                    let link = document.createElement('link');
                    link.rel = 'stylesheet';
                    link.href = 'nav.css';
                    document.head.appendChild(link);
                })
                .catch(error => console.error('Error loading the navigation bar:', error));
        }
        window.onload = loadNavBar;
    </script>
</body>
</html>
