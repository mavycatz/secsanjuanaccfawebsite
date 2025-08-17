<?php
require 'connect.php';

$query = "SELECT dp_id, project_title, project_desc, project_approve, proj_img, project_cost, project_startdate 
          FROM project_dp 
          WHERE project_approve = '1'
          ORDER BY project_startdate DESC";


$stmt  = $conn->prepare($query);
$stmt->execute();
$allProjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$projectsByYear = [];
foreach ($allProjects as $project) {
    $timestamp = strtotime($project['project_startdate']);
    $year = ($timestamp === false || empty($project['project_startdate']) || $project['project_startdate'] == '0000-00-00') 
            ? "Previous Year" 
            : date("Y", $timestamp);

    $projectsByYear[$year][] = $project;
}
krsort($projectsByYear, SORT_NUMERIC);

$recentProject = !empty($allProjects) ? $allProjects[0] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects</title>
    <script src="https://cdn.tailwindcss.com"></script>
     <link rel ="icon" href="images/logo.png" type="image">
    <style>
        @keyframes backgroundAnimation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        ::-webkit-scrollbar { display: none; }
            @keyframes fadeIn {
    		from { opacity: 0; transform: translateY(10px); }
    		to { opacity: 1; transform: translateY(0); }
		}

		.fade-in {
    		animation: fadeIn 0.6s ease-in-out;
		}

    </style>
</head>
<body class="bg-cover bg-center bg-no-repeat overflow-scroll font-['Poppins']"
      style="background-image: url('images/bg.png'); animation: backgroundAnimation 10s ease infinite;">

    <div id="navbar-container"></div>

    <div class="flex flex-col items-center p-5 w-[93%] bg-white/50 ml-8 mt-5 rounded-lg shadow-md">
        
        <div class="w-[90%] flex justify-between items-center bg-white/20 p-4 rounded-xl backdrop-blur-md">
            <div class="flex items-center gap-2">
                <img src="images/logo.png" alt="ACCFA Logo" class="h-12">
                <h1 class="text-lg font-bold text-blue-600 whitespace-nowrap">ACCFA Projects</h1>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" id="searchInput" placeholder="Search..."
                    class="p-2 rounded-full border outline-none w-[200px]">
                <button onclick="search()" class="px-4 py-2 bg-blue-600 text-white font-bold rounded-full">Search</button>
            </div>
        </div>

		<div class="w-[95%] max-h-[350px] flex flex-wrap justify-between items-center overflow-hidden gap-1 bg-white/80 p-3 rounded-lg shadow-md fade-in">
            <div class="w-full">
                <?php if ($recentProject): ?>
                    <?php 
                    $projImage = !empty($recentProject['proj_img']) ? 'uploads/' . htmlspecialchars($recentProject['proj_img']) : 'images/default.jpg';
                    ?>
                    <div class="bg-white/30 flex items-center rounded-lg overflow-hidden shadow-md h-[200px]">
                        <a href="projectdetails.php?dp_id=<?= htmlspecialchars($recentProject['dp_id']); ?>" class="flex-[30%] h-full">
                            <img src="<?= $projImage; ?>" 
                                alt="<?= htmlspecialchars($recentProject['project_title']); ?>" 
                                class="w-full h-full object-cover rounded-l-lg">
                        </a>
                        <div class="flex-[70%] h-full p-4 overflow-hidden flex flex-col justify-center">
                            <h2 class="text-lg font-bold"><?= htmlspecialchars($recentProject['project_title']); ?></h2>
                            <h4>Start Date: <?= !empty($recentProject['project_startdate']) ? date("M d, Y", strtotime($recentProject['project_startdate'])) : 'N/A'; ?></h4>
							<?php if (!empty($recentProject['project_status'])): ?>
    						<h4>Status: <?= htmlspecialchars($recentProject['project_status']); ?></h4>
							<?php endif; ?>
                            <h4>Budget: ₱<?= isset($recentProject['project_cost']) ? number_format((float)$recentProject['project_cost'], 0) : 'N/A'; ?></h4>
                            <h4>Description:</h4>
                            <p class="line-clamp-3"><?= htmlspecialchars($recentProject['project_desc'] ?? 'No description available.'); ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-center text-gray-500">No recent projects found.</p>
                <?php endif; ?>
            </div>
        </div>

		<div class="flex flex-col p-5 w-full max-w-[1200px] mx-auto fade-in">
            <?php foreach ($projectsByYear as $year => $projects): ?>
                <h2 class="text-2xl font-bold text-blue-700 pl-4 tracking-wide border-l-4 border-blue-500 px-2">
                    <?= htmlspecialchars($year); ?>
                </h2>

                <div class="flex gap-6 p-4 overflow-x-auto whitespace-nowrap scroll-smooth scrollbar-hide">
                    <?php foreach ($projects as $project): ?>
                        <?php 
                        $projImage = !empty($project['proj_img']) ? 'uploads/' . htmlspecialchars($project['proj_img']) : 'images/default.jpg';
                        ?>
                        <div class="project-card w-[320px] bg-gradient-to-b from-blue-50 to-white p-4 rounded-2xl shadow-lg 
                                    text-center cursor-pointer transform transition-all duration-300 hover:-translate-y-2 
                                    hover:shadow-2xl flex flex-col justify-between h-[340px] flex-shrink-0 border border-blue-200">
                            <a href="projectdetails.php?dp_id=<?= $project['dp_id']; ?>" class="flex-grow">
                                <img src="<?= $projImage; ?>" 
                                    alt="<?= htmlspecialchars($project['project_title']); ?>" 
                                    class="w-full h-[200px] object-cover rounded-xl border border-blue-300 shadow-sm">
                            </a>
                            <h3 class="text-lg font-semibold mt-3 text-blue-900 leading-tight line-clamp-2 h-[48px] px-2">
                                <?= htmlspecialchars($project['project_title']); ?>
                            </h3>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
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

        function search() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const projectCards = document.querySelectorAll('.project-card');

            projectCards.forEach(card => {
                const titleElement = card.querySelector('h3');
                if (titleElement) {
                    const title = titleElement.textContent.toLowerCase();
                    card.style.display = title.includes(query) ? "block" : "none";
                }
            });
        }

        window.onload = function () {
            loadNavBar();
            document.getElementById('searchInput').addEventListener('keyup', search);
        };
    </script>
</body>
</html>
