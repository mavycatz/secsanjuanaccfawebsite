<?php

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache"); 
header("Expires: 0"); 
session_start();

$timeout_duration = 10 * 60;

if (!isset($_SESSION['userid']) || empty($_SESSION['userid'])) {
    session_unset();
    session_destroy();
    header("Location: login.html");
    exit();
}

if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
    session_unset(); 
    session_destroy(); 
    header("Location: login.html"); 
    exit();
}

$_SESSION['LAST_ACTIVITY'] = time(); 

error_log("Session User ID: " . ($_SESSION['userid'] ?? 'Not set'));
error_log("Session User Email: " . ($_SESSION['useremail'] ?? 'Not set'));

include 'connect.php'; 

$email = $_SESSION['useremail'];

try {
    $userQuery = "SELECT userid FROM accfausers WHERE useremail = :email LIMIT 1";
    $userStmt = $conn->prepare($userQuery);
    $userStmt->bindParam(':email', $email, PDO::PARAM_STR);
    $userStmt->execute();
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        session_destroy();
        header("Location: login.html"); 
        exit();
    }

$stmt = $conn->query("SELECT * FROM accfausers WHERE userposition != 'Captain' OR userposition IS NULL OR userposition = '' ORDER BY username ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $year = date("Y"); 

    $budgetQuery = "SELECT project_title, project_cost, project_startdate 
                    FROM project_dp 
                    WHERE YEAR(project_startdate) = :year";
    $budgetStmt = $conn->prepare($budgetQuery);
    $budgetStmt->bindParam(':year', $year, PDO::PARAM_INT);
    $budgetStmt->execute();
    $budgetData = $budgetStmt->fetchAll(PDO::FETCH_ASSOC);

    $totalBudgetQuery = "SELECT SUM(project_cost) AS total_budget 
                         FROM project_dp 
                         WHERE YEAR(project_startdate) = :year";
    $totalBudgetStmt = $conn->prepare($totalBudgetQuery);
    $totalBudgetStmt->bindParam(':year', $year, PDO::PARAM_INT);
    $totalBudgetStmt->execute();
    $totalBudget = $totalBudgetStmt->fetch(PDO::FETCH_ASSOC)['total_budget'] ?? 0;

    $budgetLabels = [];
    $budgetValues = [];
    foreach ($budgetData as $row) {
        $budgetLabels[] = $row['project_title'] . " (" . date('M d', strtotime($row['project_startdate'])) . ")";
        $budgetValues[] = $row['project_cost'];
    }

    $query = "
        SELECT 
            SUM(CASE WHEN pp.progress_percentage = 100 THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN pp.progress_percentage < 100 OR pp.progress_percentage IS NULL THEN 1 ELSE 0 END) AS pending
        FROM project_dp dp
        LEFT JOIN project_progress pp ON dp.dp_id = pp.dp_id";

    $stmt = $conn->prepare($query);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $completedProjects = $result['completed'] ?? 0;
    $pendingProjects = $result['pending'] ?? 0;

    $concernQuery = "SELECT COUNT(concern_id) AS concern_count, DATE_FORMAT(reported_at, '%b %d') AS concern_date 
                     FROM concern_db 
                     WHERE YEAR(reported_at) = :year
                     GROUP BY DATE(reported_at)";
    $concernStmt = $conn->prepare($concernQuery);
    $concernStmt->bindParam(':year', $year, PDO::PARAM_INT);
    $concernStmt->execute();
    $concernData = $concernStmt->fetchAll(PDO::FETCH_ASSOC);

    $concernLabels = [];
    $concernValues = [];
    foreach ($concernData as $row) {
        $concernLabels[] = $row['concern_date'];
        $concernValues[] = $row['concern_count'];
    }

} catch (PDOException $e) { 
    echo "Database Error: " . htmlspecialchars($e->getMessage());
    exit();
}

try {

    $newsQuery = "SELECT title, content FROM news_db ORDER BY timestamp DESC LIMIT 3";
    $newsStmt = $conn->prepare($newsQuery);
    $newsStmt->execute();
    $newsData = $newsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

} catch (PDOException $e) {
    echo "Database Error (News): " . htmlspecialchars($e->getMessage());
    $newsData = [];
}
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="homead.css">
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script> 
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> 
    <script src="https://cdn.tailwindcss.com"></script>
        <link rel ="icon" href="images/logo.png" type="image">
</head>
<body class="bg-white text-gray-900 min-h-screen flex flex-col">
    <div id="navbar-container"></div>

    <div class="w-[85%] max-w-none mx-auto ml-[200px] mt-[70px] px-6">
		<div class="grid grid-cols-1 md:grid-cols-11 gap-8">
		<a href="budgetsad.php" class="md:col-span-7 w-full">
    	<div class="bg-gradient-to-br from-blue-100 to-blue-50 p-8 rounded-2xl border border-blue-300 hover:shadow-xl transition-all duration-300 h-[55vh] flex flex-col shadow-lg">
    	    <h2 class="text-3xl font-semibold text-center text-blue-900 tracking-wide">
            Budget Tracking (₱)
        	</h2>
        	<p class="text-xl font-bold text-center text-gray-900 mt-3">
            Total Budget: ₱<?php echo number_format($totalBudget, 2); ?>
        	</p>
        		<div class="flex-grow flex justify-center items-center">
            		<canvas id="budgetChart"></canvas>
        		</div>
        		<div class="mt-4 flex justify-center">
            	<button class="px-6 py-2 bg-blue-700 text-white rounded-full shadow-md hover:bg-blue-800 hover:scale-105 transition-all">
                View Details
            	</button>
        	</div>
    	</div>
		</a>


    <div id="calendar" class="md:col-span-4 bg-white p-8 rounded-2xl border border-gray-300 flex flex-col items-center justify-center h-[55vh] shadow-[0_4px_15px_rgba(0,0,255,0.6)]">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Project Calendar</h2>
        <div class="w-full h-full flex items-center justify-center border border-gray-200 rounded-lg bg-gray-50">
        </div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-8 mt-10">
<a href="projectad.php" class="w-full">
    <div class="bg-gradient-to-b from-white to-blue-50 p-8 rounded-2xl border border-gray-300 flex flex-col 
                hover:shadow-lg hover:scale-[1.02] transition transform duration-300 
                shadow-[0_4px_20px_rgba(0,0,255,0.5)]">
        <h2 class="text-2xl font-semibold text-center text-blue-800 tracking-wide">
            🌍 Community Projects
        </h2>
        <div class="h-[35vh] flex-grow flex justify-center items-center">
            <canvas id="projectChart"></canvas>
        </div>
    </div>
</a>


	<a href="concernsad.php" class="w-full">
    		<div class="bg-gradient-to-b from-white to-blue-50 p-8 rounded-2xl border border-gray-300 flex flex-col 
                hover:shadow-xl hover:scale-[1.02] transition transform duration-300 
                shadow-[0_4px_20px_rgba(0,0,255,0.5)]">
        	<h2 class="text-2xl font-semibold text-center text-blue-800 tracking-wide flex items-center justify-center gap-2">
            🚨 Concerns Raised
        	</h2>
        	<div class="h-[35vh] flex-grow flex justify-center items-center">
            <canvas id="concernChart"></canvas>
        	</div>
    	</div>
	</a>


		<a href="newsad.php" class="w-full md:col-span-2">
    		<div class="bg-gradient-to-b from-white to-blue-50 p-8 rounded-2xl border border-gray-300 
                hover:bg-gray-100 hover:shadow-xl hover:scale-[1.02] transition transform duration-300 
                shadow-[0_4px_20px_rgba(0,0,255,0.5)]">
        	<h2 class="text-2xl font-semibold text-center text-blue-800 flex items-center justify-center gap-2 tracking-wide">
            📰 Latest News
        	</h2>
        		<div class="mt-5 space-y-4">
            	<?php foreach ($newsData as $news): ?>
                <div class="border-b pb-3 last:border-none last:pb-0 transition hover:bg-gray-200 p-3 rounded-lg">
                    <h3 class="text-lg font-bold text-gray-900"><?php echo htmlspecialchars($news['title']); ?></h3>
                    <p class="text-gray-700 text-sm leading-relaxed truncate-2-lines">
                        <?php echo htmlspecialchars($news['content']); ?>
                    </p>
                </div>
            	<?php endforeach; ?>
        	</div>
    	</div>
	</a>
</div>

<div class="w-full p-6 bg-white shadow-md rounded-lg">
    <h2 class="text-3xl font-bold text-[#106EBE] mb-6 text-center">User Management</h2>

    <?php if (isset($_SESSION['userposition']) && strcasecmp($_SESSION['userposition'], 'Captain') === 0) : ?>
    <div class="overflow-x-auto">
        <table class="w-full border border-[#106EBE] rounded-lg shadow-lg">
            <thead>
                <tr class="bg-[#106EBE] text-white uppercase text-sm tracking-wider">
                    <th class="border border-[#106EBE] px-6 py-3 text-left">User ID</th>
                    <th class="border border-[#106EBE] px-6 py-3 text-left">Name</th>
                    <th class="border border-[#106EBE] px-6 py-3 text-left">Email</th>
                    <th class="border border-[#106EBE] px-6 py-3 text-left">Position</th>
                    <th class="border border-[#106EBE] px-6 py-3 text-left">Status</th>
                    <th class="border border-[#106EBE] px-6 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user) : ?>
                <tr class="bg-white hover:bg-blue-50 transition duration-200">
                    <td class="border border-gray-300 px-6 py-3"><?= htmlspecialchars($user['userid']) ?></td>
                    <td class="border border-gray-300 px-6 py-3"><?= htmlspecialchars($user['username']) ?></td>
                    <td class="border border-gray-300 px-6 py-3"><?= htmlspecialchars($user['useremail']) ?></td>
                    <td class="border border-gray-300 px-6 py-3"><?= htmlspecialchars($user['userposition']) ?: '<span class="text-gray-400 italic">None</span>' ?></td>
                    <td class="border border-gray-300 px-6 py-3">
                        <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $user['userstatus'] == 'Active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                            <?= htmlspecialchars($user['userstatus']) ?>
                        </span>
                    </td>
                    <td class="border border-gray-300 px-6 py-3 text-center">
                        <button class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-md shadow-md transition duration-300 delete-user"
                                data-id="<?= $user['userid'] ?>">
                            Delete
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php else : ?>
<div class="flex flex-col items-center justify-center p-6 bg-red-100 border-l-4 border-red-500 text-red-700 rounded-lg shadow-md">
    <svg class="w-12 h-12 mb-3 text-red-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636A9 9 0 115.636 18.364M12 9v4m0 4h.01"></path>
    </svg>
    <h3 class="text-xl font-bold">Access Denied</h3>
    <p class="text-sm text-gray-700 mt-2">You do not have permission to manage users.</p>
</div>
<?php endif; ?>

</div>

</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    $(".delete-user").click(function() {
        var userId = $(this).data("id");
        if (confirm("Are you sure you want to delete this user?")) {
            $.post("delete_user.php", { userid: userId }, function(response) {
                var result = JSON.parse(response);
                alert(result.message);
                if (result.success) {
                    location.reload();
                }
            });
        }
    });
});
</script>
    <script>;
    function generateCalendar() {
        const today = new Date();
        const monthNames = [
            "January", "February", "March", "April", "May", "June",
            "July", "August", "September", "October", "November", "December"
        ];

        let currentYear = today.getFullYear();
        let currentMonth = today.getMonth();
        let firstDay = new Date(currentYear, currentMonth, 1).getDay();
        let daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

        let calendarHTML = `<h3 class="text-lg font-semibold text-center text-blue-700">${monthNames[currentMonth]} ${currentYear}</h3>`;
        calendarHTML += `<div class="grid grid-cols-7 gap-1 mt-2 text-center text-gray-700">
                            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>`;

        for (let i = 0; i < firstDay; i++) {
            calendarHTML += `<div></div>`; // 
        }

        for (let day = 1; day <= daysInMonth; day++) {
            let isToday = day === today.getDate() && currentMonth === today.getMonth();
            calendarHTML += `<div class="p-2 ${isToday ? 'bg-blue-500 text-white font-bold rounded' : ''}">${day}</div>`;
        }

        document.getElementById("calendar").innerHTML = calendarHTML + "</div>";
    }

    generateCalendar();
        // Chart Data
        const budgetLabels = <?php echo json_encode($budgetLabels); ?>;
        const budgetValues = <?php echo json_encode($budgetValues); ?>;
        const projectLabels = ["Completed", "Pending"];
        const projectValues = [<?php echo $completedProjects; ?>, <?php echo $pendingProjects; ?>];
        const concernLabels = <?php echo json_encode($concernLabels); ?>;
        const concernValues = <?php echo json_encode($concernValues); ?>;

	function createChart(ctx, type, labels, data, colors, title, yMax = null, isHorizontal = false) {
    return new Chart(ctx, {
        type: type,
        data: {
            labels: labels,
            datasets: [{
                label: title,
                data: data,
                backgroundColor: colors,
                borderColor: colors,
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: isHorizontal ? 'y' : 'x', 
            scales: {
                y: {
                    beginAtZero: true,
                    max: yMax,
                    title: {
                        display: true,
                        text: title
                    },
                    grid: { display: true }
                }
            },
            plugins: {
                legend: { display: true },
                tooltip: {
                    callbacks: {
                        label: function (tooltipItem) {
                            return `✔ ${tooltipItem.raw.toLocaleString()}`;
                        }
                    }
                }
            }
        }
    });
}


createChart(document.getElementById('budgetChart'), 'bar', budgetLabels, budgetValues, 'rgba(54, 162, 235, 0.6)', "Budget (₱)", 100000, 'y'); 
createChart(document.getElementById('projectChart'), 'pie', projectLabels, projectValues, ['#ff6384', '#36a2eb'], "Projects Status");
createChart(document.getElementById('concernChart'), 'line', concernLabels, concernValues, '#36a2eb', "Concerns Reported");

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

window.onload = loadNavBar;
</script>
<script>
document.addEventListener("contextmenu", event => event.preventDefault()); 
document.addEventListener("keydown", event => {
    if (event.key === "F12" || (event.ctrlKey && event.shiftKey && event.key === "I")) {
        event.preventDefault();
    }
});
</script>


</body>
</html>
