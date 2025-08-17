<?php
include 'connect.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['concern-title'])) {
    $title = $_POST['concern-title'];
    $description = $_POST['concern-description'];
    $category = $_POST['concern-category'];
    $reported_by = isset($_POST['anonymous']) && $_POST['anonymous'] === "true" ? "Anonymous" : "User";

    try {
        $sql = "INSERT INTO concern_db (concern_title, concern_description, concern_category, concern_status, reported_by, reported_at, like_count, love_count, sad_count) 
        VALUES (:title, :description, :category, 'Pending', :reported_by, NOW(), 0, 0, 0)";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':category' => $category,
            ':reported_by' => $reported_by
        ]);
        echo json_encode(["status" => "success", "concern_id" => $conn->lastInsertId()]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['id'], $_POST['reaction'])) {
    $id = $_POST['id']; 
    $reaction = $_POST['reaction'];

    $allowed_reactions = ['like_count', 'love_count', 'sad_count'];
    if (!in_array($reaction, $allowed_reactions)) {
        echo json_encode(["status" => "error", "message" => "Invalid reaction"]);
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE concern_db SET $reaction = COALESCE($reaction, 0) + 1 WHERE concern_id = :id");
        $stmt->execute([':id' => $id]);

        $stmt = $conn->prepare("SELECT COALESCE($reaction, 0) AS count FROM concern_db WHERE concern_id = :id");
        $stmt->execute([':id' => $id]);
        $updatedCount = $stmt->fetchColumn();

        echo json_encode(["status" => "success", "count" => $updatedCount]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['concern-title'])) {
    $title = $_POST['concern-title'];
    $description = $_POST['concern-description'];
    $category = $_POST['concern-category'];
    $reported_by = isset($_POST['anonymous']) && $_POST['anonymous'] === "true" ? "Anonymous" : "User";

    try {
        $sql = "INSERT INTO concern_db (concern_title, concern_description, concern_category, concern_status, reported_by, reported_at, like_count, love_count, sad_count)
                VALUES (:title, :description, :category, 'Pending', :reported_by, NOW(), 0, 0, 0)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':category' => $category,
            ':reported_by' => $reported_by
        ]);

        echo json_encode(["status" => "success", "concern_id" => $conn->lastInsertId()]);
    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage()); // Log error
        echo json_encode(["status" => "error", "message" => "Database error. Check logs."]);
    }
    exit;
}



if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search_query'])) {
    $search_query = "%" . $_POST['search_query'] . "%";

    try {
        $stmt = $conn->prepare("SELECT concern_id, concern_title, concern_description, concern_category, reported_by 
                                FROM concern_db 
                                WHERE concern_title LIKE :search OR concern_description LIKE :search");
        $stmt->execute([':search' => $search_query]);
        
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>San Juan ACCFA - Concerns</title>
    <script src="https://cdn.tailwindcss.com"></script>
     <link rel ="icon" href="images/logo.png" type="image">
</head>
<body class="bg-gray-100 flex justify-center items-start min-h-screen">
    <div id="navbar-container"></div>

    <div class="w-[95%] max-w-[1200px] bg-white bg-opacity-80 p-8 rounded-lg shadow-lg mt-[30px]">
        <div class="w-full flex justify-between items-center bg-white/20 p-4 rounded-xl backdrop-blur-md">
            <div class="flex items-center gap-2">
                <img src="images/logo.png" alt="ACCFA Logo" class="h-12">
                <h1 class="text-lg font-bold text-blue-600">ACCFA Concerns</h1>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" id="searchInput" placeholder="Search..." class="p-2 rounded-full border outline-none w-[200px]">
                <button onclick="search()" class="px-4 py-2 bg-blue-600 text-white font-bold rounded-full">Search</button>
            </div>
        </div>
    
	<div class="w-full flex flex-col md:flex-row gap-6 mt-6">
    	<div class="bg-blue-200 p-8 rounded-lg shadow-md w-full md:w-1/2">
        	<h2 class="text-white text-xl font-bold mb-4">Submit Your Concern</h2>
        	<form id="concernForm" class="space-y-4">
            	<input type="text" id="concern-title" placeholder="Concern Title" class="w-full p-2 border rounded" required>
            	<textarea id="concern-description" placeholder="Describe your concern..." class="w-full p-2 border rounded" required></textarea>
            	<select id="concern-category" class="w-full p-2 border rounded" required>
                	<option value="general">General</option>
                	<option value="budget">Budget</option>
                	<option value="project">Project</option>
                	<option value="other">Other</option>
            	</select>
            	<label class="flex items-center space-x-2">
                	<input type="checkbox" id="anonymous">
                	<span class="text-white">Submit anonymously</span>
            	</label>
            	<button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">Submit</button>
        	</form>
    	</div>

    	<div class="w-full md:w-1/2 flex justify-center">
        	<iframe 
				src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3845.237009773122!2d120.95482777378288!3d15.471678455160285!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33972900237d32c7%3A0x93b09350a96cde53!2sSan%20Juan%20Accfa%20(Acofa)%20Barangay%20Hall!5e0!3m2!1sen!2sph!4v1741927375125!5m2!1sen!2sph" 
            	width="100%" height="350" 
            	style="border:0; border-radius: 10px;" 
            	allowfullscreen="" 
            	loading="lazy" 
            	referrerpolicy="no-referrer-when-downgrade">
        	</iframe>
    	</div>
		</div>

    	<div id="concernContainer" class="space-y-4 mt-6">
       	 <?php
        	$stmt = $conn->query("SELECT * FROM concern_db ORDER BY reported_at DESC");
				while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
   	 			echo '<div class="bg-white p-4 rounded-lg shadow-md concern-item" data-id="' . $row['concern_id'] . '">
            		<h3 class="text-lg font-semibold">' . htmlspecialchars($row['concern_title']) . '</h3>
            		<p class="text-gray-700">' . nl2br(htmlspecialchars($row['concern_description'])) . '</p>
            			<div class="text-sm text-gray-600">Category: ' . htmlspecialchars($row['concern_category']) . ' | Reported by: ' . htmlspecialchars($row['reported_by']) . '</div>
            				<div class="reactions mt-2 flex space-x-2">
                				<button class="reaction-btn" data-reaction="like_count" data-id="' . $row['concern_id'] . '">👍 <span>' . $row['like_count'] . '</span></button>
                				<button class="reaction-btn" data-reaction="love_count" data-id="' . $row['concern_id'] . '">❤️ <span>' . $row['love_count'] . '</span></button>
                				<button class="reaction-btn" data-reaction="sad_count" data-id="' . $row['concern_id'] . '">😢 <span>' . $row['sad_count'] . '</span></button>
            				</div>';

    $concern_id = $row['concern_id'];
    $reply_stmt = $conn->prepare("SELECT * FROM replies WHERE concern_id = :concern_id ORDER BY replied_at ASC");
    $reply_stmt->execute([':concern_id' => $concern_id]);
    $replies = $reply_stmt->fetchAll(PDO::FETCH_ASSOC);

    echo '<div class="mt-4 p-4 bg-gray-100 rounded">';
    echo '<h4 class="text-md font-bold text-gray-700">Replies:</h4>';
    
    if (!empty($replies)) {
        foreach ($replies as $reply) {
            echo '<div class="bg-white p-3 rounded shadow-sm mt-2">
                    <p class="text-gray-800">' . htmlspecialchars($reply['reply_text']) . '</p>
                    <small class="text-gray-500">Replied by: ' . htmlspecialchars($reply['replied_by']) . ' | ' . $reply['replied_at'] . '</small>
                  </div>';
        }
    } else {
        echo '<p class="text-gray-500">No replies yet.</p>';
    }

      echo '</div></div>';
} 
?>
    	</div> 
   	</div>
    <script>
        document.getElementById("concernForm").addEventListener("submit", function (e) {
    e.preventDefault();

    let formData = new FormData();
    formData.append("concern-title", document.getElementById("concern-title").value);
    formData.append("concern-description", document.getElementById("concern-description").value);
    formData.append("concern-category", document.getElementById("concern-category").value);
    formData.append("anonymous", document.getElementById("anonymous").checked ? "true" : "false");

    fetch("", { 
        method: "POST",
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log("Server Response:", data); 
        if (data.status === "success") {
            alert("Concern added successfully!");
            location.reload();
        } else {
            alert("Error: " + data.message);
        }
    })
    .catch(error => console.error("Fetch error:", error));
});

        document.addEventListener("click", function (e) {
            let button = e.target.closest(".reaction-btn");
            if (!button) return;

            let concernId = button.dataset.id; 
            let reaction = button.dataset.reaction;

            fetch("", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded" },
                body: new URLSearchParams({ id: concernId, reaction: reaction })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === "success") {
                    button.querySelector("span").textContent = data.count;
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(error => console.error("Fetch error:", error));
        });
            
         function search() {
    let query = document.getElementById('searchInput').value.trim();

    if (query.length > 0) {
        fetch('concern_handler.php', { 
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ search_query: query })
        })
        .then(response => response.json())
        .then(data => {
            let resultsContainer = document.getElementById('concernResults');
            resultsContainer.innerHTML = "";

            if (data.length > 0) {
                data.forEach(concern => {
                    resultsContainer.innerHTML += `
                        <div class="bg-white shadow-md p-4 rounded-lg border border-gray-200">
                            <h3 class="font-bold text-lg text-blue-700">${concern.concern_title}</h3>
                            <p class="text-gray-600">${concern.concern_description}</p>
                            <p class="text-sm text-gray-400">Category: ${concern.concern_category} | Reported by: ${concern.reported_by}</p>
                        </div>
                    `;
                });
            } else {
                resultsContainer.innerHTML = `<p class="text-gray-500">No concerns found.</p>`;
            }
        })
        .catch(error => console.error('Error:', error));
    } else {
        document.getElementById('concernResults').innerHTML = "";
    }
}

</script>
 <script>
document.addEventListener("DOMContentLoaded", function () {
    loadNavBar();

    if (window.jQuery) {
        $(".modal-content").hide().fadeIn(500);
    }
});

function loadNavBar() {
    fetch("nav.html")
        .then(response => response.text())
        .then(data => {
            document.getElementById("navbar-container").innerHTML = data;

            if (!document.querySelector('link[href="nav.css"]')) {
                let link = document.createElement("link");
                link.rel = "stylesheet";
                link.href = "nav.css";
                document.head.appendChild(link);
            }
        })
        .catch(error => console.error("Error loading the navigation bar:", error));
}

function search() {
    const query = document.getElementById("searchInput").value.toLowerCase();
    const projectCards = document.querySelectorAll(".project-card");

    projectCards.forEach(card => {
        const title = card.querySelector(".project-title").textContent.toLowerCase();
        card.style.display = title.includes(query) ? "block" : "none";
    });
}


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
