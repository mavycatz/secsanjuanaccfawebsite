<?php
require 'connect.php';

if (!isset($_GET['dp_id']) || !is_numeric($_GET['dp_id'])) {
    die("Invalid or missing project identifier.");
}
$dp_id = intval($_GET['dp_id']);

$stmt = $conn->prepare("SELECT * FROM project_dp WHERE dp_id = ?");
$stmt->execute([$dp_id]);
$project = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$project) {
    die("Project not found.");
}

$stmtBudget = $conn->prepare("SELECT * FROM budget_db WHERE dp_id = ?");
$stmtBudget->execute([$dp_id]);
$budget = $stmtBudget->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Official Budget Report - <?= htmlspecialchars($project['project_title']) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
     <link rel ="icon" href="images/logo.png" type="image">
  <style>
    body {
      font-family: 'Open Sans', sans-serif;
      margin: 0;
      padding: 20px;
      background-color: #eef2f7;
      color: #333;
    }
    .report-container {
      background-color: #fff;
      border: 1px solid #ddd;
      border-radius: 10px;
      padding: 40px;
      max-width: 900px;
      margin: 10px auto;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    .letterhead {
      text-align: center;
      padding: 20px;
      margin-bottom: 40px;
      background-color: #dce6f1;
      border-radius: 8px;
    }
    .letterhead h1 {
      font-family: 'Merriweather', serif;
      font-size: 2.8rem;
      margin-bottom: 10px;
      color: #003366;
      text-transform: uppercase;
    }
    .letterhead h2 {
      font-family: 'Merriweather', serif;
      font-size: 1.8rem;
      margin-bottom: 5px;
      color: #003366;
    }
    .letterhead p {
      font-size: 1rem;
      margin: 0;
      color: #555;
    }
    .report-section {
      margin-bottom: 35px;
    }
    .report-section h4 {
      font-family: 'Merriweather', serif;
      font-size: 1.5rem;
      margin-bottom: 20px;
      padding-bottom: 8px;
      border-bottom: 1px solid #ccc;
      color: #003366;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    table, th, td {
      border: 1px solid #ccc;
    }
    th, td {
      padding: 12px;
      text-align: left;
    }
    th {
      background-color: #f1f3f5;
      font-weight: 600;
    }
    .print-footer {
      text-align: center;
      font-size: 0.9rem;
      border-top: 1px solid #ccc;
      padding-top: 10px;
      margin-top: 10px;
      color: #777;
    }
    .no-print {
      text-align: center;
      margin-top: 20px;
    }
    @media print {
      .no-print {
        display: none;
      }
      body {
        background-color: #fff;
      }
      .report-container {
        box-shadow: none;
        border: none;
      }
    }
  </style>
</head>
<body>
  <div class="report-container">
    <div class="letterhead text-center">
    <img src="images/accfa.png" alt="Barangay Logo" class="logo w-20 h-20 mx-auto mb-2"> 
    <p class="text-lg font-semibold">Barangay San Juan, Municipality of Cabanatuan City</p>
    <p class="text-sm mb-4">Nueva Ecija, Philippines</p>

    <h1 class="text-sm font-bold text-black">Official Budget Report</h1>
<h2 class="text-xs font-semibold text-black"><?= htmlspecialchars($project['project_title']) ?></h2>
<p class="text-xs text-black"><strong>Project Cost:</strong> ₱<?= number_format($project['project_cost'], 2) ?></p>

</div>

<style>
    .logo {
        max-width: 100px;
        height: auto;
    }
</style>

    
    <?php if ($budget): ?>
      <div class="report-section">
        <h4>Budget Estimation Details</h4>
        <table>
          <?php if ($project['project_category'] === 'Infrastructure'): ?>
		<tr>
    	<th>Engineer Identifier</th>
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
            <th>Budget Status</th>
            <td><?= htmlspecialchars($budget['status']) ?></td>
          </tr>
          <tr>
            <th>Date Submitted</th>
            <td><?= htmlspecialchars($budget['submitted_at']) ?></td>
          </tr>
        </table>
      </div>
      
      <?php if (!empty($budget['material_details'])): 
              $materials = json_decode($budget['material_details'], true);
              if ($materials):
      ?>
      <div class="report-section">
        <h4>Material Breakdown</h4>
        <table>
          <thead>
            <tr>
              <th>Material Name</th>
              <th>Cost (₱)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($materials as $mat): ?>
            <tr>
              <td><?= htmlspecialchars($mat['name']) ?></td>
              <td><?= number_format($mat['cost'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; endif; ?>
      
      <?php if (!empty($budget['service_details'])): 
              $services = json_decode($budget['service_details'], true);
              if ($services):
      ?>
      <div class="report-section">
        <h4>Service Breakdown</h4>
        <table>
          <thead>
            <tr>
              <th>Service Name</th>
              <th>Cost (₱)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($services as $ser): ?>
            <tr>
              <td><?= htmlspecialchars($ser['name']) ?></td>
              <td><?= number_format($ser['cost'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; endif; ?>
      
    <?php else: ?>
      <div class="report-section">
        <p>No budget estimation data is available for this project.</p>
      </div>
    <?php endif; ?>
    
   <div class="report-section">
  <h4>Approval and Signatures</h4>
  <table>
    <tr>
      <th>Approved by:</th>
      <td><?= isset($budget['approve_budget_by']) ? htmlspecialchars($budget['approve_budget_by']) : 'N/A' ?></td>
    </tr>
    <tr>
      <th>Barangay Captain:</th>
      <td>Brgy Capt. Fernando Razon</td>
    </tr>
  </table>
</div>

<div class="report-section text-center">
  <p>_____________________________</p>
  <p><strong>Brgy Capt. Fernando Razon</strong></p> 
</div>
          
       <div class="no-print">
      <button onclick="window.print()" class="btn btn-primary">Print Report</button>
    </div>


    <div class="print-footer">
      <p>Barangay San Juan ACCFA &copy; <?= date("Y") ?>. All rights reserved.</p>
    </div>
  </div>
  
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
