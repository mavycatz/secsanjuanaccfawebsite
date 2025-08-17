<?php
include 'connect.php';

try {
    $sql = "SELECT 
                p.project_title, p.project_desc, p.project_status, p.proj_img, 
                p.project_startdate, p.project_cost, p.project_approve,
                b.material_cost, b.service_cost, b.status AS budget_status, b.approve_budget_by
            FROM project_dp p
            LEFT JOIN budget_db b ON p.dp_id = b.dp_id
            WHERE p.project_approve = 1"; 
 

    $stmt = $conn->query($sql);
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC); 

} catch (PDOException $e) {
    die("Query failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>San Juan ACCFA Budget</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://kit.fontawesome.com/YOUR-KIT-ID.js" crossorigin="anonymous"></script>
     <link rel ="icon" href="images/logo.png" type="image">

    <style>
        .project-card:hover {
            transform: translateY(-5px);
            transition: transform 0.2s ease-in-out;
        }
    </style>
</head>

<body class="bg-gray-100">

    <div id="navbar-container"></div>

    <div class="flex flex-col items-center min-h-screen p-6">
        
        <div class="bg-white bg-opacity-80 shadow-lg rounded-lg p-6 w-full max-w-6xl">
            
            <div class="flex flex-col md:flex-row md:items-center justify-between border-b pb-4 mb-6">
                <div class="flex items-center space-x-3">
                    <img src="images/logo.png" alt="ACCFA Logo" class="h-12">
                    <h1 class="text-3xl font-bold text-blue-600">ACCFA Budgets</h1>
                </div>
                
                <div class="relative mt-4 md:mt-0 flex items-center border rounded-lg w-64 bg-white">
                    <input type="text" id="searchInput" placeholder="Search..."
                        class="px-4 py-2 w-full focus:ring-2 focus:ring-blue-400 outline-none rounded-lg">
                    <button onclick="search()" class="p-2 text-white bg-blue-600 rounded-r-lg hover:bg-blue-700 transition">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>

            <div id="projectsContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (count($projects) > 0): ?>
                    <?php foreach ($projects as $row): ?>
                        <div class="bg-white shadow-md rounded-lg overflow-hidden project-card">
                            
                            <img src="uploads/<?php echo htmlspecialchars($row['proj_img'] ?? 'default.jpg'); ?>" 
                                alt="<?php echo htmlspecialchars($row['project_title'] ?? 'No Title'); ?>" 
                                class="w-full h-40 object-cover">

                            <div class="p-4">
                                <h2 class="text-lg font-semibold text-blue-600 project-title">
                                    <?php echo htmlspecialchars($row['project_title'] ?? 'No Title'); ?>
                                </h2>

                                <p class="text-gray-600 text-sm">Start Date: <?php echo date("M d, Y", strtotime($row['project_startdate'] ?? '0000-00-00')); ?></p>
                                <p class="text-gray-700"><strong>Status:</strong> <?php echo htmlspecialchars($row['project_status'] ?? 'Unknown'); ?></p>
                                <p class="text-gray-700"><strong>Budget:</strong> ₱<?php echo number_format($row['project_cost'] ?? 0); ?></p>
                                <p class="text-gray-700"><strong>Material Cost:</strong> ₱<?php echo number_format($row['material_cost'] ?? 0); ?></p>
                                <p class="text-gray-700"><strong>Service Cost:</strong> ₱<?php echo number_format($row['service_cost'] ?? 0); ?></p>
                                <p class="text-gray-700"><strong>Budget Approval:</strong> <?php echo htmlspecialchars($row['approve_budget_by'] ?? 'Pending'); ?></p>
                                
                                <h4 class="text-sm font-semibold mt-3">Description:</h4>
                                <p class="text-gray-600 text-sm"><?php echo nl2br(htmlspecialchars($row['project_desc'] ?? 'No description available.')); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center text-gray-500">No projects found.</p>
                <?php endif; ?>
            </div>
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
                const titleElement = card.querySelector('.project-title');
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
