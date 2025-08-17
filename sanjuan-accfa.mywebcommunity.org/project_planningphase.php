<?php
require 'connect.php';

if (!isset($_GET['dp_id']) || !is_numeric($_GET['dp_id'])) {
    die("Error: Invalid or missing project ID.");
}
$dp_id = intval($_GET['dp_id']);

$stmt = $conn->prepare("SELECT * FROM project_dp WHERE dp_id = ?");
$stmt->execute([$dp_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$project) {
    die("Error: Project not found.");
}

$stmtBudget = $conn->prepare("SELECT * FROM budget_db WHERE dp_id = ?");
$stmtBudget->execute([$dp_id]);
$budget = $stmtBudget->fetch(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update_budget') {
    $engineer_id    = trim($_POST['engineer_id'] ?? '');
    $estimated_cost = trim($_POST['estimated_cost'] ?? '');
    $material_cost  = trim($_POST['material_cost'] ?? '');
    $service_cost   = trim($_POST['service_cost'] ?? '');
    $budget_status  = trim($_POST['budget_status'] ?? '');
    $approved_by    = trim($_POST['approved_by'] ?? '');
    
    $material_names = $_POST['material_names'] ?? [];
    $material_costs = $_POST['material_costs'] ?? [];
    $service_names  = $_POST['service_names'] ?? [];
    $service_costs  = $_POST['service_costs'] ?? [];
    
    if ($estimated_cost === "" || $material_cost === "" || $service_cost === "" || $budget_status === "" || $approved_by === "") {
        $errorBudget = "All budget fields, including 'Approved By', are required.";
    } else {
        $materials = [];
        foreach ($material_names as $i => $name) {
            if (trim($name) !== "") {
                $materials[] = ["name" => $name, "cost" => floatval($material_costs[$i])];
            }
        }
        $services = [];
        foreach ($service_names as $i => $name) {
            if (trim($name) !== "") {
                $services[] = ["name" => $name, "cost" => floatval($service_costs[$i])];
            }
        }
        
        $material_details = json_encode($materials);
        $service_details  = json_encode($services);
        
        if ($budget) {
            $updateBudgetStmt = $conn->prepare("UPDATE budget_db 
                SET engineer_id = ?, estimated_cost = ?, material_cost = ?, service_cost = ?, status = ?, material_details = ?, service_details = ?, approve_budget_by = ? 
                WHERE dp_id = ?");
            $updateBudgetStmt->execute([$engineer_id, $estimated_cost, $material_cost, $service_cost, $budget_status, $material_details, $service_details, $approved_by, $dp_id]);
            $successBudget = "Budget estimation updated successfully.";
        } else {
            $insertBudgetStmt = $conn->prepare("INSERT INTO budget_db 
                (dp_id, engineer_id, estimated_cost, material_cost, service_cost, status, material_details, service_details, approve_budget_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insertBudgetStmt->execute([$dp_id, $engineer_id, $estimated_cost, $material_cost, $service_cost, $budget_status, $material_details, $service_details, $approved_by]);
            $successBudget = "Budget estimation added successfully.";
        }
        
        $updateProjectApproveStmt = $conn->prepare("UPDATE project_dp SET project_approve = ? WHERE dp_id = ?");
        $updateProjectApproveStmt->execute([$approved_by, $dp_id]);
        
        $stmtBudget->execute([$dp_id]);
        $budget = $stmtBudget->fetch(PDO::FETCH_ASSOC);
        
        $totalCost = floatval($material_cost) + floatval($service_cost);
        $updateProjectCostStmt = $conn->prepare("UPDATE project_dp SET project_cost = ? WHERE dp_id = ?");
        $updateProjectCostStmt->execute([$totalCost, $dp_id]);
        
        $stmt->execute([$dp_id]);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
$estimated_cost = trim($_POST['estimated_cost'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Project Planning Phase</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <!-- Google Font: Roboto -->
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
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
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: 'Roboto', sans-serif;
    }
    .excel-container {
      border: 1px solid #ccc;
      background-color: #f9f9f9;
      padding: 20px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .excel-row {
      display: flex;
      border-bottom: 1px solid #ccc;
      padding: 8px 0;
    }
    .excel-row:last-child {
      border-bottom: none;
    }
    .excel-cell {
      flex: 1;
      padding: 0 8px;
    }
    .excel-header {
      background-color: #e0e0e0;
      font-weight: bold;
    }
    #materialsTable th, #materialsTable td,
    #servicesTable th, #servicesTable td {
      vertical-align: middle;
    }
    @media print {
      .no-print {
        display: none;
      }
    }
  </style>
</head>
<body class="bg-gray-100">
  <div id="navbar-container"></div>
  <div class="container mt-[70px] ml-[210px] w-[85%]">
    <h1 class="text-3xl font-bold text-dark mb-4">Project Planning Phase</h1>
    
    <!-- Excel-like container displaying initial project data -->
    <div class="excel-container">
      <div class="excel-row excel-header">
        <div class="excel-cell">Project Title</div>
        <div class="excel-cell">Project Cost</div>
        <div class="excel-cell">Approval Status</div>
      </div>
      <div class="excel-row">
        <div class="excel-cell"><?= htmlspecialchars($project['project_title']) ?></div>
        <div class="excel-cell">₱<?= number_format($project['project_cost'], 2) ?></div>
		<div class="excel-cell">
    	<?= ($project['project_approve'] == 1) ? 'Approved by Captain' : 'Not Approved' ?>
		</div>
      </div>
    </div>
    
    <div class="card mb-4 no-print">
      <div class="card-header bg-primary text-white">
        Update Project Details
      </div>
      <div class="card-body">
        <?php if (isset($errorProject)): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($errorProject) ?></div>
        <?php endif; ?>
        <?php if (isset($successProject)): ?>
          <div class="alert alert-success"><?= htmlspecialchars($successProject) ?></div>
        <?php endif; ?>
        <form action="project_planningphase.php?dp_id=<?= $dp_id ?>" method="POST">
          <input type="hidden" name="action" value="update_project">
          <div class="mb-3">
            <label for="project_cost" class="form-label">Project Cost</label>
            <input type="number" step="0.01" class="form-control" id="project_cost" name="project_cost" value="<?= htmlspecialchars($project['project_cost']) ?>" required>
          </div>
          <div class="mb-3">
    		<label for="project_approve" class="form-label">Approval Status</label>
    		<input type="text" class="form-control" id="project_approve" 
           name="project_approve" value="<?= htmlspecialchars($project['project_approve']) ?>" readonly>
		</div>
          <button type="submit" class="btn btn-success">Update Project</button>
        </form>
      </div>
    </div>
    
    <div id="printableArea">
      <div class="card mb-4">
        <div class="card-header bg-primary text-white">
          Budget Estimation
        </div>
        <div class="card-body">
          <?php if ($budget): ?>
            <table class="table table-bordered">
             <?php if ($project['project_category'] === "Infrastructure"): ?>
          	<tr>
            	<th>Engineer ID</th>
            	<td><?= htmlspecialchars($budget['engineer_id']) ?></td>
          	</tr>
          <?php endif; ?>
            <tr>
            <th>Responsible Person</th>
            <td><?= htmlspecialchars($project['responsible_person'] ?? '') ?></td>
          </tr>
              <tr>
                <th>Estimated Cost</th>
                <td>₱<?= number_format($budget['estimated_cost'], 2) ?></td>
              </tr>
              <tr>
                <th>Total Material Cost</th>
                <td>₱<?= number_format($budget['material_cost'], 2) ?></td>
              </tr>
              <tr>
                <th>Total Service Cost</th>
                <td>₱<?= number_format($budget['service_cost'], 2) ?></td>
              </tr>
              <tr>
                <th>Total Project Cost</th>
                <td>₱<?= number_format(floatval($budget['material_cost']) + floatval($budget['service_cost']), 2) ?></td>
              </tr>
			  <tr>
  				<th>Approved By</th>
  				<td><?= htmlspecialchars($budget['approve_budget_by']) ?></td>
			  </tr>
              <tr>
                <th>Status</th>
                <td><?= htmlspecialchars($budget['status']) ?></td>
              </tr>
              <tr>
                <th>Submitted At</th>
                <td><?= htmlspecialchars($budget['submitted_at']) ?></td>
              </tr>
            </table>
            
            <?php if (!empty($budget['material_details'])): 
              $materials = json_decode($budget['material_details'], true);
              if ($materials):
            ?>
            <h5>Material Details</h5>
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Material Name</th>
                  <th>Cost</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($materials as $mat): ?>
                <tr>
                  <td><?= htmlspecialchars($mat['name']) ?></td>
                  <td>₱<?= number_format($mat['cost'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php endif; endif; ?>
            
            <?php if (!empty($budget['service_details'])): 
              $services = json_decode($budget['service_details'], true);
              if ($services):
            ?>
            <h5>Service Details</h5>
            <table class="table table-bordered">
              <thead>
                <tr>
                  <th>Service Name</th>
                  <th>Cost</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($services as $ser): ?>
                <tr>
                  <td><?= htmlspecialchars($ser['name']) ?></td>
                  <td>₱<?= number_format($ser['cost'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <?php endif; endif; ?>
            
          <?php else: ?>
            <p>No budget estimation available.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
    
    <div class="mb-4 no-print">
      <button onclick="printBudget()" class="btn btn-info">Print Budget Estimation</button>
    </div>
    
<div class="card mb-4 no-print">
    <div class="card-header bg-primary text-white">Update Budget Estimation</div>
    <div class="card-body">
        <?php if (isset($errorBudget)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($errorBudget) ?></div>
        <?php endif; ?>
        <?php if (isset($successBudget)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($successBudget) ?></div>
        <?php endif; ?>

        <form action="project_planningphase.php?dp_id=<?= $dp_id ?>" method="POST" id="budgetForm">
            <input type="hidden" name="action" value="update_budget">
                
			<div class="mb-3">
    			<label for="responsible_person" class="form-label">Responsible Person</label>
    			<input type="text" class="form-control" id="responsible_person" name="responsible_person" value="<?= htmlspecialchars($project['responsible_person'] ?? '') ?>" readonly>
			</div>
                
			<?php if ($project['project_category'] === "Infrastructure"): ?>
				<div class="mb-3"> 
    			<label for="engineer_id" class="form-label">Engineer ID</label>
    			<input type="number" class="form-control" id="engineer_id" name="engineer_id" value="<?= htmlspecialchars($budget['engineer_id'] ?? '') ?>" required>
				</div>
			<?php endif; ?>
                
            <div class="mb-3">
                <label for="estimated_cost" class="form-label">Estimated Cost</label>
                <input type="number" step="0.01" class="form-control" id="estimated_cost" name="estimated_cost" value="<?= htmlspecialchars($budget['estimated_cost'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label for="budget_status" class="form-label">Budget Status</label>
                <input type="text" class="form-control" id="budget_status" name="budget_status" value="<?= htmlspecialchars($budget['status'] ?? 'Pending') ?>" required>
            </div>

            <div class="mb-3">
                <label for="approved_by" class="form-label">Approved By</label>
                <input type="text" class="form-control" id="approved_by" name="approved_by" value="<?= htmlspecialchars($budget['approve_budget_by'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Materials</label>
                <table class="table table-bordered" id="materialsTable">
                    <thead>
                        <tr>
                            <th>Material Name</th>
                            <th>Cost</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="materialsBody"></tbody>
                </table>
                <button type="button" class="btn btn-warning btn-sm" id="addMaterialBtn">Add Material</button>
                <div class="mt-2"><strong>Total Material Cost: ₱<span id="totalMaterialCost">0.00</span></strong></div>
                <input type="hidden" name="material_cost" id="material_cost" value="0">
            </div>

            <div class="mb-3">
                <label class="form-label">Services</label>
                <table class="table table-bordered" id="servicesTable">
                    <thead>
                        <tr>
                            <th>Service Name</th>
                            <th>Cost</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="servicesBody"></tbody>
                </table>
                <button type="button" class="btn btn-warning btn-sm" id="addServiceBtn">Add Service</button>
                <div class="mt-2"><strong>Total Service Cost: ₱<span id="totalServiceCost">0.00</span></strong></div>
                <input type="hidden" name="service_cost" id="service_cost_total" value="0">
            </div>

            <div class="mb-3">
                <label class="form-label">Calculated Total Project Cost: ₱<span id="calculatedProjectCost">0.00</span></label>
            </div>

            <button type="submit" class="btn btn-success w-100">Update Budget Estimation</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function updateTotalCosts() {
        let totalMaterialCost = 0;
        document.querySelectorAll('.material-cost').forEach(input => {
            totalMaterialCost += parseFloat(input.value) || 0;
        });
        document.getElementById('totalMaterialCost').innerText = totalMaterialCost.toFixed(2);
        document.getElementById('material_cost').value = totalMaterialCost;

        let totalServiceCost = 0;
        document.querySelectorAll('.service-cost').forEach(input => {
            totalServiceCost += parseFloat(input.value) || 0;
        });
        document.getElementById('totalServiceCost').innerText = totalServiceCost.toFixed(2);
        document.getElementById('service_cost_total').value = totalServiceCost;

        let totalProjectCost = totalMaterialCost + totalServiceCost;
        document.getElementById('calculatedProjectCost').innerText = totalProjectCost.toFixed(2);
    }

    document.getElementById('addMaterialBtn').addEventListener('click', function () {
        let row = `<tr>
            <td><input type="text" name="material_names[]" class="form-control" required></td>
            <td><input type="number" name="material_costs[]" class="form-control material-cost" step="0.01" required></td>
            <td><button type="button" class="btn btn-danger btn-sm removeMaterial">Remove</button></td>
        </tr>`;
        document.getElementById('materialsBody').insertAdjacentHTML('beforeend', row);
    });

    document.getElementById('addServiceBtn').addEventListener('click', function () {
        let row = `<tr>
            <td><input type="text" name="service_names[]" class="form-control" required></td>
            <td><input type="number" name="service_costs[]" class="form-control service-cost" step="0.01" required></td>
            <td><button type="button" class="btn btn-danger btn-sm removeService">Remove</button></td>
        </tr>`;
        document.getElementById('servicesBody').insertAdjacentHTML('beforeend', row);
    });

    document.addEventListener('input', updateTotalCosts);
    document.addEventListener('click', function (event) {
        if (event.target.classList.contains('removeMaterial')) event.target.closest('tr').remove();
        if (event.target.classList.contains('removeService')) event.target.closest('tr').remove();
        updateTotalCosts();
    });

    updateTotalCosts();
});
</script>

    <a href="budgetsad.php" class="btn btn-primary no-print" style="margin-bottom:25px;">Back to Project Budget List</a>
  </div>
  
  <script>
    document.getElementById('addMaterialBtn').addEventListener('click', function(){
      var tbody = document.getElementById('materialsBody');
      var tr = document.createElement('tr');
      tr.innerHTML = `
        <td><input type="text" name="material_names[]" class="form-control" required></td>
        <td><input type="number" name="material_costs[]" class="form-control material-cost" step="0.01" required></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-material">Remove</button></td>
      `;
      tbody.appendChild(tr);
      updateTotals();
    });

    document.getElementById('materialsBody').addEventListener('input', function(e) {
      if(e.target.classList.contains('material-cost')) {
        updateTotals();
      }
    });

    document.getElementById('materialsBody').addEventListener('click', function(e) {
      if(e.target && e.target.classList.contains('remove-material')) {
        e.target.closest('tr').remove();
        updateTotals();
      }
    });

    document.getElementById('addServiceBtn').addEventListener('click', function(){
      var tbody = document.getElementById('servicesBody');
      var tr = document.createElement('tr');
      tr.innerHTML = `
        <td><input type="text" name="service_names[]" class="form-control" required></td>
        <td><input type="number" name="service_costs[]" class="form-control service-cost" step="0.01" required></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-service">Remove</button></td>
      `;
      tbody.appendChild(tr);
      updateTotals();
    });

    document.getElementById('servicesBody').addEventListener('input', function(e) {
      if(e.target.classList.contains('service-cost')) {
        updateTotals();
      }
    });

    document.getElementById('servicesBody').addEventListener('click', function(e) {
      if(e.target && e.target.classList.contains('remove-service')) {
        e.target.closest('tr').remove();
        updateTotals();
      }
    });

    function updateTotals() {
      var totalMaterial = 0;
      document.querySelectorAll('.material-cost').forEach(function(input) {
        var val = parseFloat(input.value) || 0;
        totalMaterial += val;
      });
      document.getElementById('totalMaterialCost').innerText = totalMaterial.toFixed(2);
      document.getElementById('material_cost').value = totalMaterial.toFixed(2);
      
      var totalService = 0;
      document.querySelectorAll('.service-cost').forEach(function(input) {
        var val = parseFloat(input.value) || 0;
        totalService += val;
      });
      document.getElementById('totalServiceCost').innerText = totalService.toFixed(2);
      document.getElementById('service_cost_total').value = totalService.toFixed(2);
      
      var projectTotal = totalMaterial + totalService;
      document.getElementById('calculatedProjectCost').innerText = projectTotal.toFixed(2);
    }

    window.onload = updateTotals;

    function printBudget() {
      window.print();
    }
  </script>
  
<script>
            function loadNavBar() {
    fetch('navad.php')
        .then(response => response.text())
        .then(data => {
            document.getElementById('navbar-container').innerHTML = data;

            var currentPage = window.location.pathname.split('/').pop(); 

            var links = document.querySelectorAll('#navbar-container a');
            links.forEach(link => link.classList.remove('active'));

            if (currentPage === 'budgetsad.php') {
                document.querySelector('a[href="budgetsad.php"]').classList.add('active');
            }
        })
        .catch(error => console.error('Error loading the navigation bar:', error));
}

window.onload = loadNavBar;


    </script>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
