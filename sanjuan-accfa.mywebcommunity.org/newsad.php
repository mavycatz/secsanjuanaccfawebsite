<?php
session_start();

if (!isset($_SESSION['userid'])) {
    header("Location: login.html");
    exit();
}

require 'connect.php';

$action = $_POST['action'] ?? '';

if ($action === "add") {
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $uploaded_by = "Admin";

    $imagePath = "";
    if (!empty($_FILES["image"]["name"])) {
        $targetDir = "uploads/";
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true); 
        }
        $imageName = time() . "_" . basename($_FILES["image"]["name"]);
        $imagePath = $targetDir . $imageName;

        if (!move_uploaded_file($_FILES["image"]["tmp_name"], $imagePath)) {
            echo "Error uploading image.";
            exit();
        }
    }

    $stmt = $conn->prepare("INSERT INTO news_db (title, content, uploaded_by, image) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$title, $content, $uploaded_by, $imagePath])) {
        echo "success";
    } else {
        echo "Error: " . $stmt->errorInfo()[2];
    }
    exit();
}

    
elseif ($action === "edit") {
    $news_id = $_POST['news_id'];
    $title = $_POST['title'];
    $content = $_POST['content'];

    if (!empty($_FILES["image"]["name"])) {
        $targetDir = "uploads/";
        $imageName = time() . "_" . basename($_FILES["image"]["name"]);
        $imagePath = $targetDir . $imageName;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $imagePath)) {
            $stmt = $conn->prepare("UPDATE news_db SET title = ?, content = ?, image = ? WHERE id = ?");
            $stmt->execute([$title, $content, $imagePath, $news_id]);
        }
    } else {
        $stmt = $conn->prepare("UPDATE news_db SET title = ?, content = ? WHERE id = ?");
        $stmt->execute([$title, $content, $news_id]);
    }
    
    header("Location: newsad.php");
    exit();
} 

elseif ($action === "delete") {
    $news_id = $_POST['news_id'];

    $stmt = $conn->prepare("SELECT image FROM news_db WHERE id = ?");
    $stmt->execute([$news_id]);
    $news = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($news && file_exists($news['image'])) {
        unlink($news['image']);
    }

    $stmt = $conn->prepare("DELETE FROM news_db WHERE id = ?");
    $stmt->execute([$news_id]);

    header("Location: newsad.php");
    exit();
}


$allNews = $conn->query("SELECT * FROM news_db ORDER BY timestamp DESC")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query("SELECT * FROM news_db ORDER BY timestamp DESC LIMIT 1");
$recentNews = $stmt->fetch(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>San Juan ACCFA - News</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
         <link rel ="icon" href="images/logo.png" type="image">
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              primary: '#87CEEB', 
              dark: '#1e293b'
            }
          }
        }
      }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
    <div id="navbar-container"></div>

    <div class="container mt-[70px] ml-[210px] w-[90%] max-w-screen-lg">
        <div class="d-flex align-items-center mb-4">
            <img src="images/logo.png" alt="ACCFA Logo" class="me-3" style="max-height: 50px;">
            <h1 class="h3 text-dark">ACCFA News</h1>
        </div>

        <button class="btn btn-primary btn-sm mb-4 d-block mx-auto" data-bs-toggle="modal" data-bs-target="#uploadNewsModal" style="width:80%;">
            Upload News
        </button>

<div class="all-projects-container">
    <h2 class="all-projects-title text-dark mb-3" style="border-bottom: 2px solid #87CEEB; display: inline-block; padding-bottom: 5px;">Recent News</h2>
    <div class="card mb-4">
        <div class="row g-0">
            <?php if (!empty($recentNews)): ?>
                <div class="col-md-4">
                    <?php if (!empty($recentNews['image'])): ?>
                        <img src="<?= htmlspecialchars($recentNews['image']); ?>" alt="News Image" class="img-fluid rounded-start">
                    <?php else: ?>
                        <p>No image available.</p>
                    <?php endif; ?>
                </div>
                <div class="col-md-8">
                    <div class="card-body">
                        <h3 class="card-title text-dark"><strong><?= htmlspecialchars($recentNews['title'] ?? 'No Title'); ?></strong></h3>
                        <p class="card-text"><?= nl2br(htmlspecialchars($recentNews['content'] ?? 'No Content')); ?></p>
                        <small class="text-muted">
                            Uploaded by: <?= htmlspecialchars($recentNews['uploaded_by'] ?? 'Unknown'); ?> | <?= $recentNews['timestamp'] ?? 'No Date'; ?>
                        </small>
                    </div>
                </div>
            <?php else: ?>
                <p>No recent news available.</p>
            <?php endif; ?>
        </div>
    </div>
</div>


<div class="previous-news-container">
    <h2 class="mb-3 text-dark" style="border-bottom: 2px solid #87CEEB; display: inline-block; padding-bottom: 5px;">
        Previous News
    </h2>
    <div class="row">
        <?php foreach ($allNews as $news): ?>
            <div class="col-md-6 mb-4">
                <div class="card h-100"> 
                    <?php if (!empty($news['image'])): ?>
                        <img src="<?= htmlspecialchars($news['image']); ?>" alt="News Image" class="card-img-top">
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column h-100">
                        <h3 class="card-title text-dark"><?= htmlspecialchars($news['title']); ?></h3>
                        <p class="card-text flex-grow-1"><?= nl2br(htmlspecialchars($news['content'])); ?></p>
                        <small class="text-muted">
                            Uploaded by: <?= htmlspecialchars($news['uploaded_by']); ?> | <?= $news['timestamp']; ?>
                        </small>

                        <div class="mt-auto">
                            <button class="btn btn-warning btn-sm edit-btn mt-2" style="margin-top: 7px;"
                                data-bs-toggle="modal"
                                data-bs-target="#editNewsModal"
                                data-id="<?= $news['id']; ?>"
                                data-title="<?= htmlspecialchars($news['title']); ?>"
                                data-content="<?= htmlspecialchars($news['content']); ?>">
                                <i class="bi bi-pencil"></i> Edit
                            </button>
                            <button class="btn btn-danger btn-sm delete-btn mt-2" style="margin-top: 7px;"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteNewsModal"
                                data-id="<?= $news['id']; ?>">
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">

<div class="modal fade" id="editNewsModal" tabindex="-1" aria-labelledby="editNewsLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white"> 
                <h5 class="modal-title" id="editNewsLabel">Edit News</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="news_id" id="editNewsId">
                    <div class="mb-3">
                        <label for="editTitle" class="form-label">News Title</label>
                        <input type="text" class="form-control" id="editTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="editContent" class="form-label">Content</label>
                        <textarea class="form-control" id="editContent" name="content" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="editImage" class="form-label">Upload New Image</label>
                        <input type="file" class="form-control" id="editImage" name="image">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        Save Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="deleteNewsModal" tabindex="-1" aria-labelledby="deleteNewsLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white"> <!-- Changed to blue -->
                <h5 class="modal-title" id="deleteNewsLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this news item?</p>
            </div>
            <div class="modal-footer">
                <form action="" method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="news_id" id="deleteNewsId">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"> <!-- Changed to blue -->
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

</div>
<div class="modal fade" id="uploadNewsModal" tabindex="-1" aria-labelledby="uploadNewsModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadNewsModalLabel">Upload News</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="newsForm" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label for="newsTitle" class="form-label">News Title</label>
                        <input type="text" class="form-control" id="newsTitle" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="newsContent" class="form-label">Content</label>
                        <textarea class="form-control" id="newsContent" name="content" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="newsImage" class="form-label">Upload Image</label>
                        <input type="file" class="form-control" id="newsImage" name="image">
                    </div>
                    <button type="submit" class="btn btn-success w-100">Submit News</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener("DOMContentLoaded", function() {
    var uploadButton = document.querySelector('[data-bs-target="#uploadNewsModal"]');
    if (uploadButton) {
        uploadButton.addEventListener("click", function() {
            var myModal = new bootstrap.Modal(document.getElementById('uploadNewsModal'));
            myModal.show();
        });
    }
});
</script>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function () {
    $("#newsForm").on("submit", function (e) {
        e.preventDefault();
        var formData = new FormData(this);
        
        $.ajax({
            url: "newsad.php",
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            cache: false,
            success: function (response) {
                if (response.trim() == "success") {
                    alert("News uploaded successfully!");
                    location.reload();
                } else {
                    alert("Error: " + response);
                }
            },
            error: function () {
                alert("Failed to connect to the server.");
            }
        });
    });
});
</script>

</body>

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
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".edit-btn").forEach(button => {
            button.addEventListener("click", function () {
                let id = this.getAttribute("data-id");
                let title = this.getAttribute("data-title");
                let content = this.getAttribute("data-content");

                document.getElementById("editNewsId").value = id;
                document.getElementById("editTitle").value = title;
                document.getElementById("editContent").value = content;
            });
        });

        document.querySelectorAll(".delete-btn").forEach(button => {
            button.addEventListener("click", function () {
                let id = this.getAttribute("data-id");
                document.getElementById("deleteNewsId").value = id;
            });
        });
    });
</script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
