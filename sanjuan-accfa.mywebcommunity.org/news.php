<?php
include('connect.php');

$searchQuery = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $searchQuery = $_GET['search'];
    $sql = "SELECT id, title, content, image, uploaded_by, timestamp FROM news_db WHERE title LIKE :searchQuery ORDER BY timestamp DESC";
} else {
    $sql = "SELECT id, title, content, image, uploaded_by, timestamp FROM news_db ORDER BY timestamp DESC";
}

$stmt = $conn->prepare($sql);
if ($searchQuery) {
    $stmt->bindValue(':searchQuery', "%$searchQuery%", PDO::PARAM_STR);
}
$stmt->execute();
$allNews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$topNews = !empty($allNews) ? $allNews[0] : null;
$remainingNews = array_slice($allNews, 1);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>San Juan ACCFA - News</title>
    <script src="https://cdn.tailwindcss.com"></script>
         <link rel ="icon" href="images/logo.png" type="image">
    <style>
        @keyframes backgroundAnimation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        body {
            background-color: #f8f8f8;
        }
            @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .fade-in {
        animation: fadeIn 0.8s ease-out;
    }

    .news-card:hover {
        transform: scale(1.03);
        transition: transform 0.3s ease-in-out;
    }

    img {
        transition: opacity 0.5s ease-in-out;
    }

    img.loading {
        opacity: 0;
    }
    </style>
</head>
<body class="font-sans bg-gray-100 text-gray-900">

    <div id="navbar-container"></div>

    <div class="flex flex-col items-center p-5 w-[93%] bg-white/50 ml-8 mt-5 rounded-lg shadow-md">
        
        <div class="w-[90%] flex justify-between items-center bg-white/20 p-4 rounded-xl backdrop-blur-md fade-in">
            <div class="flex items-center gap-2">
                <img src="images/logo.png" alt="ACCFA Logo" class="h-12">
                <h1 class="text-lg font-bold text-blue-600 whitespace-nowrap">ACCFA News</h1>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" id="searchInput" placeholder="Search..." class="p-2 rounded-full border outline-none w-[250px]">
                <button onclick="searchNews()" class="px-4 py-2 bg-blue-600 text-white font-bold rounded-full">Search</button>
            </div>
        </div>

        <?php if ($topNews): ?>
            <div class="relative w-full max-w-4xl mt-6">
                <div class="relative w-full h-[400px] border-4 border-blue-600 rounded-lg overflow-hidden shadow-lg">
                    <img src="<?= htmlspecialchars($topNews['image']); ?>" 
                         alt="News Image" class="w-full h-full object-cover">
                </div>

                <div class="absolute top-4 left-4 bg-blue-600 text-white px-4 py-2 rounded-lg text-xl font-bold">
                    Latest News
                </div>

                <div class="bg-white p-6 rounded-lg shadow-md mt-4">
                    <h3 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($topNews['title']); ?></h3>
                    <p class="text-gray-500 text-sm mt-2">Posted on <?= date('F j, Y, g:i A', strtotime($topNews['timestamp'])); ?></p>
                    <p class="text-gray-700 mt-4"><?= nl2br(htmlspecialchars($topNews['content'])); ?></p>
                    <p class="text-gray-500 mt-2">By: <?= htmlspecialchars($topNews['uploaded_by']); ?></p>
                </div>
            </div>
        <?php else: ?>
            <p class="text-center text-gray-600 mt-6">No recent news available.</p>
        <?php endif; ?>

        <h2 class="text-2xl font-semibold mt-8">More News</h2>
        <div id="newsContainer" class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 mt-4">
            <?php if (count($remainingNews) > 0): ?>
                <?php foreach ($remainingNews as $news): ?>
                    <div class="news-card bg-white p-6 rounded-lg shadow-lg hover:shadow-xl transition-all duration-300">
                        <?php if (!empty($news['image'])): ?>
                            <img src="/sanjuan-accfa.mywebcommunity.org/uploads/<?= htmlspecialchars($news['image']); ?>" 
     						alt="News Image" class="rounded-lg mb-4 w-full h-[180px] object-cover">
                        <?php endif; ?>
                        <h3 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($news['title']); ?></h3>
                        <p class="text-gray-500 text-sm mt-2">Posted on <?= date('F j, Y, g:i A', strtotime($news['timestamp'])); ?></p>
                        <p class="text-gray-700 mt-4 line-clamp-3"><?= nl2br(htmlspecialchars($news['content'])); ?></p>
                        <p class="text-gray-500 mt-2">By: <?= htmlspecialchars($news['uploaded_by']); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-center text-gray-600">No previous news available.</p>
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

        function searchNews() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const newsCards = document.querySelectorAll('.news-card');

            newsCards.forEach(card => {
                const titleElement = card.querySelector('h3');
                if (titleElement) {
                    const title = titleElement.textContent.toLowerCase();
                    card.style.display = title.includes(query) ? "block" : "none";
                }
            });
        }

        window.onload = function () {
            loadNavBar();
            document.getElementById('searchInput').addEventListener('keyup', searchNews);
        };
            
    </script>
</body>
</html>
