<?php

session_start(); 

if (!isset($_SESSION['userid'])) {
    header("Location: login.html");
    exit();
}
require 'connect.php';

$stmt = $conn->query("SELECT * FROM project_dp ORDER BY uploaded_at DESC");
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Project Budget List</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
 	 <script src="https://cdn.tailwindcss.com"></script>
     <link rel ="icon" href="images/logo.png" type="image">
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: '#1E90FF',   
            secondary: '#FFF9C4', 
            dark: '#1e293b'
          }
        }
      }
    }
  </script>

  <style>
    body {
      font-family: 'Roboto', sans-serif;
      background-color: #f8f9fa; 
    }
    
    .card-custom {
      border: none;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .card-custom:hover {
      transform: translateY(-5px);
      box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
    }

    .card-header-custom {
      background: linear-gradient(135deg, #1E90FF, #0056b3);
      color: white;
      font-weight: bold;
      padding: 12px;
    }

		.details-container {
  	background-color: rgba(187, 222, 251, 0.6); 
	padding: 10px;
  	border-radius: 8px;
	}


    .btn-custom {
      padding: 8px 12px;
      font-size: 14px;
      font-weight: 500;
      border-radius: 6px;
      transition: 0.2s;
    }

    .btn-primary-custom {
      background-color: #1E90FF;
      border: none;
    }

    .btn-primary-custom:hover {
      background-color: #0056b3;
    }

    .btn-warning-custom {
      background-color: #FFD700;
      border: none;
      color: black;
    }

    .btn-warning-custom:hover {
      background-color: #E5C100;
    }
  </style>
</head>

<body class="bg-gray-100">
  <div id="navbar-container"></div>

  <div class="container mt-[70px] ml-[210px] w-[83%]">
    
    <div class="d-flex align-items-center mb-4">
      <img src="images/logo.png" alt="ACCFA Logo" class="me-3" style="max-height: 40px;">
      <h1 class="text-2xl font-bold text-dark">Project Budget List</h1>
    </div>

    <div class="row">
      <?php if (count($projects) > 0): ?>
        <?php foreach ($projects as $project): ?>
          <div class="col-md-4 mb-4">
            <div class="card card-custom h-100">
              
              <?php if (!empty($project['proj_img'])): ?>
                <img src="uploads/<?= htmlspecialchars($project['proj_img']); ?>" 
                     alt="<?= htmlspecialchars($project['project_title']); ?>" 
                     class="card-img-top" 
                     style="height: 160px; object-fit: cover;">
              <?php endif; ?>

              <div class="card-header card-header-custom text-center">
                <?= htmlspecialchars($project['project_title']); ?>
              </div>
              <div class="card-body">
                <div class="details-container mb-2">
                  <p class="card-text mb-1">
                    <strong>Budget:</strong> ₱<?= number_format($project['project_cost'], 2); ?>
                  </p>
                  <p class="card-text mb-0">
    				<strong>Approval:</strong> 
    					<span class="<?= ($project['project_approve'] == 1) ? 'text-success' : 'text-danger'; ?>">
        				<?= ($project['project_approve'] == 1) ? 'Approved by Captain' : 'Not Approved'; ?>
    					</span>
					</p>
                </div>
              </div>

              <div class="card-footer text-center">
                <a href="project_planningphase.php?dp_id=<?= htmlspecialchars($project['dp_id']); ?>" 
                   class="btn btn-primary btn-custom btn-primary-custom mb-2">
                  Go to Planning Phase
                </a>
                
                <a href="print_budget_report.php?dp_id=<?= htmlspecialchars($project['dp_id']); ?>" 
                   class="btn btn-warning btn-custom btn-warning-custom mb-2" 
                   target="_blank">
                  Print Report
                </a>
              </div>

            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-center text-gray-600">No projects found.</p>
      <?php endif; ?>
    </div>

  </div>
   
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
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
