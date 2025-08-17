<?php
session_start(); 

if (!isset($_SESSION['userid'])) {
    header("Location: login.html");
    exit();
}
require 'connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_reply') {
        $concern_id = $_POST['concern_id'];
        $reply_text = $_POST['reply_text'];
        $replied_by = 'Admin';

        $stmt = $conn->prepare("INSERT INTO replies (concern_id, reply_text, replied_by) VALUES (:concern_id, :reply_text, :replied_by)");
        $stmt->execute(['concern_id' => $concern_id, 'reply_text' => $reply_text, 'replied_by' => $replied_by]);
        exit;
    }
    if ($_POST['action'] === 'delete_concern') {
        $concern_id = $_POST['concern_id'];
        $stmt = $conn->prepare("DELETE FROM concern_db WHERE concern_id = :concern_id");
        $stmt->execute(['concern_id' => $concern_id]);
        exit;
    }
    if ($_POST['action'] === 'delete_reply') {
        $reply_id = $_POST['reply_id'];
        $stmt = $conn->prepare("DELETE FROM replies WHERE id = :reply_id");
        $stmt->execute(['reply_id' => $reply_id]);
        exit;
    }
    if ($_POST['action'] === 'react') {
        $concern_id = $_POST['concern_id'];
        $reaction = $_POST['reaction'];
        $stmt = $conn->prepare("UPDATE concern_db SET {$reaction}_count = {$reaction}_count + 1 WHERE concern_id = :concern_id");
        $stmt->execute(['concern_id' => $concern_id]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay Concern Feed</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel ="icon" href="images/logo.png" type="image">
</head>
        
<body class="bg-gray-100 p-10 min-h-screen w-[87%]" style="margin-top: 10px; margin-left: 170px;">
    <div id="navbar-container" class="mb-6"></div>
    <div class="max-w-7xl mx-auto bg-white p-6 shadow-lg rounded-lg">
		<div class="bg-blue-600 shadow-md rounded-lg p-4 mb-4">
    		<h2 class="text-2xl font-semibold text-white text-center">ConcernFeed</h2>
		</div>


			<div class="grid grid-cols-2 gap-6">
            <div class="bg-gray-50 p-5 shadow-md rounded-lg">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">Concerns with Replies</h3>
                <?php
                $query = "SELECT * FROM concern_db WHERE concern_id IN (SELECT DISTINCT concern_id FROM replies)";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $concerns = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($concerns as $row) {
                    echo "<div class='bg-white p-4 rounded-lg shadow mb-4'>
                            <h4 class='text-lg font-bold text-gray-900'>{$row['concern_title']}</h4>
                            <p class='text-gray-700'>{$row['concern_description']}</p>
                            <div class='flex space-x-3 mt-3'>
                                <button onclick=\"react({$row['concern_id']}, 'like')\" class=\"text-blue-600\">👍 {$row['like_count']}</button>
                                <button onclick=\"react({$row['concern_id']}, 'love')\" class=\"text-red-600\">❤️ {$row['love_count']}</button>
                                <button onclick=\"react({$row['concern_id']}, 'sad')\" class=\"text-yellow-600\">😢 {$row['sad_count']}</button>
                            </div>
                            <button onclick='deleteConcern({$row["concern_id"]})' class='mt-2 px-3 py-1 bg-red-500 text-white rounded-md hover:bg-red-600 transition'>Delete</button>
                            <div class='mt-3 border-t pt-3'>";

                    $replyQuery = "SELECT * FROM replies WHERE concern_id = :concern_id";
                    $replyStmt = $conn->prepare($replyQuery);
                    $replyStmt->execute(['concern_id' => $row['concern_id']]);
                    $replies = $replyStmt->fetchAll(PDO::FETCH_ASSOC);

                    foreach ($replies as $reply) {
                        echo "<div class='p-3 bg-gray-100 rounded-lg shadow mt-2'>
                                <p class='text-gray-800'><strong>{$reply['replied_by']}:</strong> {$reply['reply_text']}</p>
                                <button onclick='deleteReply({$reply["id"]})' class='mt-2 px-3 py-1 bg-red-500 text-white rounded-md hover:bg-red-600 transition'>Delete</button>
                              </div>";
                    }
                    echo "</div></div>";
                }
                ?>
            </div>

            <div class="bg-gray-50 p-5 shadow-md rounded-lg">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">Concerns without Replies</h3>
                <?php
                $query = "SELECT * FROM concern_db WHERE concern_id NOT IN (SELECT DISTINCT concern_id FROM replies)";
                $stmt = $conn->prepare($query);
                $stmt->execute();
                $concerns = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($concerns as $row) {
                    echo "<div class='bg-white p-4 rounded-lg shadow mb-4'>
                            <h4 class='text-lg font-bold text-gray-900'>{$row['concern_title']}</h4>
                            <p class='text-gray-700'>{$row['concern_description']}</p>
                            <button onclick='deleteConcern({$row["concern_id"]})' class='mt-2 px-3 py-1 bg-red-500 text-white rounded-md hover:bg-red-600 transition'>Delete</button>
                            <div class='flex space-x-3 mt-3'>
                                <button onclick=\"react({$row['concern_id']}, 'like')\" class=\"text-blue-600\">👍 {$row['like_count']}</button>
                                <button onclick=\"react({$row['concern_id']}, 'love')\" class=\"text-red-600\">❤️ {$row['love_count']}</button>
                                <button onclick=\"react({$row['concern_id']}, 'sad')\" class=\"text-yellow-600\">😢 {$row['sad_count']}</button>
                            </div>
                            <div class='mt-3'>
                                <input type='text' id='reply_text_{$row['concern_id']}' class='border p-2 w-full rounded-lg' placeholder='Write a reply...'>
                                <button onclick='addReply({$row['concern_id']})' class='mt-3 bg-blue-600 text-white p-2 rounded-lg hover:bg-blue-700 transition'>Reply</button>
                            </div>
                          </div>";
                }
                ?>
            </div>
        </div>
    </div>
    
    <script>
        function addReply(concernId) {
            let replyText = document.getElementById('reply_text_' + concernId).value;
            if (replyText.trim() === '') {
                alert('Reply cannot be empty');
                return;
            }
            $.post('concernsad.php', { action: 'add_reply', concern_id: concernId, reply_text: replyText }, function(response) {
                location.reload();
            });
        }

        function deleteConcern(concernId) {
            if (confirm('Are you sure you want to delete this concern?')) {
                $.post('concernsad.php', { action: 'delete_concern', concern_id: concernId }, function(response) {
                    location.reload();
                });
            }
        }

        function deleteReply(replyId) {
            if (confirm('Are you sure you want to delete this reply?')) {
                $.post('concernsad.php', { action: 'delete_reply', reply_id: replyId }, function(response) {
                    location.reload();
                });
            }
        }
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
