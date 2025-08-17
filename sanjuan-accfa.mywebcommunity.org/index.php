<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>San Juan Accfa Community Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel ="icon" href="images/logo.png" type="image">
    <style>
        @keyframes circleReveal {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }
        .nav-animation {
            animation: circleReveal 0.6s ease-out;
            transform-origin: center bottom;
        }
        .fade-in {
            opacity: 0;
            transform: scale(0.8);
            transition: opacity 0.8s ease-out, transform 0.8s ease-out;
        }
        .fade-in.show {
            opacity: 1;
            transform: scale(1);
        }
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="bg-white text-[#023047] font-inter">
<nav class="fixed top-0 left-0 w-full bg-[#106EBE] text-white backdrop-blur-lg border-b border-[#0F5EA0] 
    shadow-[0_10px_20px_rgba(0,0,0,0.3)] z-50 flex items-center justify-between px-8 py-2 rounded-b-2xl">       
        <img src="images/logo.png" alt="Logo" class="h-12 transition-transform duration-500 hover:rotate-[360deg] drop-shadow-lg">

        <div class="hidden md:flex items-center bg-white px-3 py-1 rounded-full shadow-md ml-6">
            <input type="text" placeholder="Search..." class="outline-none bg-transparent px-2 text-[#023047] placeholder-gray-500">
            <button class="text-[#106EBE]">🔍</button>
        </div>

        <div class="flex gap-5 ml-auto">
            <a href="index.php" class="px-4 py-2 rounded-md transition duration-300 hover:bg-[#0F5EA0] active:scale-90 text-white font-bold">Home</a>
            <a href="project.php" class="px-4 py-2 rounded-md transition duration-300 hover:bg-[#0F5EA0] active:scale-90 text-white font-bold">Projects</a>
            <a href="budget.php" class="px-4 py-2 rounded-md transition duration-300 hover:bg-[#0F5EA0] active:scale-90 text-white font-bold">Budgets</a>
            <a href="news.php" class="px-4 py-2 rounded-md transition duration-300 hover:bg-[#0F5EA0] active:scale-90 text-white font-bold">News</a>
            <a href="concern.php" class="px-4 py-2 rounded-md transition duration-300 hover:bg-[#0F5EA0] active:scale-90 text-white font-bold">Concerns</a>
        </div>
    </nav>

    <div class="flex flex-col items-center justify-center text-center min-h-screen px-6 pt-20">
        <div class="mb-6 fade-in" id="logo">
            <img src="images/logo.png" alt="Logo" class="h-60 drop-shadow-[4px_4px_8px_rgba(0,0,0,0.4)]">
        </div>
        <p class="max-w-5xl text-lg leading-relaxed text-[#023047] fade-in" id="content">
            San Juan Accfa Community Tracker is a transparent platform where residents can view ongoing projects, community news, and budget allocations. Designed to keep barangay officials accountable, it ensures that all 8,772 residents of San Juan Accfa in Cabanatuan City stay informed and engaged with community developments.
        </p>

	<div class="mt-6 space-x-4 fade-in" id="buttons">
		<button onclick="window.location.href='#recent-projects'" 
    	class="px-6 py-3 bg-[#106EBE] text-white font-semibold rounded-lg 
    	shadow-[0_8px_16px_rgba(0,0,0,0.3)] transition duration-300 
    	hover:bg-[#0F5EA0] active:scale-95">
    	Learn More
	</button>
    <button onclick="window.location.href='project.php'" 
        class="px-6 py-3 bg-white text-[#106EBE] font-semibold rounded-lg 
        shadow-[0_8px_16px_rgba(0,0,0,0.3)] border border-[#106EBE] 
        transition duration-300 hover:bg-[#106EBE] hover:text-white active:scale-95">
        View Projects
    </button>
	</div>
    </div>

<style>
@keyframes fadeIn {
    0% {
        opacity: 0;
        transform: translateY(20px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}

.fade-in {
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.6s ease-out, transform 0.6s ease-out;
}

.fade-in.show {
    opacity: 1;
    transform: translateY(0);
}
</style>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const elements = document.querySelectorAll('.fade-in');

        function checkScroll() {
            elements.forEach(element => {
                const elementTop = element.getBoundingClientRect().top;
                const elementVisible = window.innerHeight * 0.85;

                if (elementTop < elementVisible) {
                    element.classList.add('show');
                } else {
                    element.classList.remove('show');
                }
            });
        }

        window.addEventListener("scroll", checkScroll);
        checkScroll();
    });
</script>

<section class="my-10 text-center fade-in" id="recent-projects">
<h2 class="text-4xl font-bold text-[#106EBE] mb-10 tracking-wide drop-shadow-lg">Recent Projects</h2>
    
    <div class="w-11/12 mx-auto flex overflow-x-auto hide-scrollbar py-6 space-x-8 justify-start">
        <?php
        include('connect.php');
		$projectsQuery = "SELECT project_title, proj_img, project_desc, uploaded_at 
                  FROM project_dp 
                  WHERE project_approve = 1 
                  ORDER BY uploaded_at DESC 
                  LIMIT 7";
        $projectsStmt = $conn->prepare($projectsQuery);
        $projectsStmt->execute();
        $projectsData = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($projectsData as $project) {
            echo '
            <div class="relative flex-shrink-0 w-80 bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 ease-in-out transform hover:scale-105 hover:shadow-2xl border border-[#106EBE]">
                <div class="relative">
                    <img src="uploads/' . htmlspecialchars($project['proj_img']) . '" 
                        alt="' . htmlspecialchars($project['project_title']) . '" 
                        class="w-full h-48 object-cover rounded-t-xl shadow-md">
                    
                    <!-- Stylish Badge -->
                    <span class="absolute top-2 left-2 bg-[#106EBE] text-white text-xs font-bold px-3 py-1 rounded-full shadow-md">
                        NEW
                    </span>
                </div>
                
                <div class="p-5">
                    <h3 class="text-2xl font-bold text-[#023047]">' . htmlspecialchars($project['project_title']) . '</h3>
                    <p class="text-[#106EBE] text-sm mt-2 leading-relaxed">' . htmlspecialchars($project['project_desc']) . '</p>
                    <p class="text-gray-500 text-xs mt-3 italic">📅 ' . date("F j, Y", strtotime($project['uploaded_at'])) . '</p>
                </div>
                
                <div class="absolute bottom-0 left-0 w-full h-2 bg-[#106EBE] rounded-b-xl"></div>
            </div>';
        }
        ?>
    </div>
</section>


<style>
.fade-in {
    opacity: 0;
    transform: translateY(30px); 
    transition: opacity 0.6s ease-out, transform 0.6s ease-out;
}

.fade-in.show {
    opacity: 1;
    transform: translateY(0);
}

.hover:scale-105 {
    transition: transform 0.3s ease-in-out;
}

.hover:shadow-2xl {
    transition: box-shadow 0.3s ease-in-out;
}

.hide-scrollbar::-webkit-scrollbar {
    display: none;
}
.hide-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const section = document.getElementById('recent-projects');

        function checkScroll() {
            const sectionTop = section.getBoundingClientRect().top;
            const sectionVisible = window.innerHeight * 0.85; 

            if (sectionTop < sectionVisible) {
                section.classList.add('show');
            } else {
                section.classList.remove('show');
            }
        }

        window.addEventListener("scroll", checkScroll);
        checkScroll(); 
    });
</script>



<section class="my-16 text-center fade-in px-6" id="recent-news">
    <h2 class="text-4xl font-bold text-[#106EBE] mb-8 drop-shadow-lg">Recent News</h2>
    <div class="flex flex-wrap justify-center gap-8 mt-6">
        <?php
        $newsQuery = "SELECT title, content, timestamp FROM news_db ORDER BY timestamp DESC LIMIT 3";
        $newsStmt = $conn->prepare($newsQuery);
        $newsStmt->execute();
        $newsData = $newsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($newsData as $news) {
            $trimmedContent = substr($news['content'], 0, 200);
            if (strlen($news['content']) > 200) {
                $trimmedContent .= "...";
            }

            echo '
            <div class="w-96 bg-white rounded-lg shadow-xl overflow-hidden transform transition-all duration-300 hover:scale-105 hover:shadow-2xl">
                <div class="bg-gradient-to-r from-[#0F5EA0] to-[#106EBE] p-4">
                    <h3 class="text-xl font-semibold text-white">' . htmlspecialchars($news['title']) . '</h3>
                </div>
                <div class="p-6">
                    <p class="text-[#023047] text-sm leading-relaxed">' . nl2br(htmlspecialchars($trimmedContent)) . '</p>
                    <p class="text-xs text-gray-500 mt-4">Published on ' . date("F j, Y", strtotime($news['timestamp'])) . '</p>
                </div>
            </div>';
        }
        ?>
    </div>
</section>




<style>
    .fade-in {
        opacity: 0;
        transform: translateY(30px);
        transition: opacity 0.6s ease-out, transform 0.6s ease-out;
    }

    .fade-in.show {
        opacity: 1;
        transform: translateY(0); 
    }

    .news-card:hover {
        transform: scale(1.05);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease-in-out;
    }

    .hide-scrollbar::-webkit-scrollbar {
        display: none;
    }

    .hide-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const section = document.getElementById('recent-news');
        
        function checkScroll() {
            const sectionTop = section.getBoundingClientRect().top;
            const sectionVisible = window.innerHeight * 0.85; 

            if (sectionTop < sectionVisible) {
                section.classList.add('show');
            } else {
                section.classList.remove('show');
            }
        }

        window.addEventListener("scroll", checkScroll);
        checkScroll(); 
    });
</script>


<section class="my-10 p-8 flex flex-col md:flex-row items-center space-y-6 md:space-y-0 md:space-x-10">
    <img src="images/project-aboutus.png" 
         alt="Community Image" 
         class="w-full md:w-1/3 h-auto rounded-lg shadow-xl border-4 border-[#106EBE] opacity-0 transform scale-90 transition-transform duration-700 ease-out" 
         data-animate="fadeInUp">

    <div class="w-full md:w-2/3 text-center md:text-left opacity-0 transition-transform duration-700 ease-out" data-animate="fadeInRight">
        <h2 class="text-4xl font-bold text-[#106EBE] drop-shadow-md">About Us</h2>
        <p class="text-lg text-[#023047] mt-4 leading-relaxed">
            The <span class="font-semibold">San Juan ACCFA Tracker</span> is a dedicated platform designed to provide residents with real-time access to project developments in their barangay. Our goal is to promote <span class="font-semibold">transparency</span> by allowing the community to monitor government-funded initiatives, track budget allocations, and stay informed about ongoing and completed projects. 
        </p>
        <p class="text-lg text-[#023047] mt-4 leading-relaxed">
            By making this information easily accessible, we empower residents to engage with local governance and ensure <span class="font-semibold">accountability</span> in public service.
        </p>
    </div>
</section>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const elements = document.querySelectorAll("[data-animate]");

        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const animationType = entry.target.dataset.animate;
                    if (animationType === "fadeInUp") {
                        entry.target.classList.add("opacity-100", "scale-100", "translate-y-0");
                    } else if (animationType === "fadeInRight") {
                        entry.target.classList.add("opacity-100", "translate-x-0");
                    }
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.3 });

        elements.forEach(el => {
            observer.observe(el);
        });
    });
</script>

<style>
    [data-animate="fadeInUp"] {
        transform: translateY(30px);
    }

    [data-animate="fadeInRight"] {
        transform: translateX(30px);
    }

    .opacity-100 {
        opacity: 1 !important;
    }

    .translate-y-0 {
        transform: translateY(0) !important;
    }

    .translate-x-0 {
        transform: translateX(0) !important;
    }

    .scale-100 {
        transform: scale(1) !important;
    }
</style>



<section class="my-10 p-8 rounded-lg">
    <h3 class="text-3xl font-bold text-[#106EBE] text-center mb-8 drop-shadow-lg">System Engineers</h3>

    <div class="scroll-container flex gap-10 overflow-x-auto no-scrollbar px-6 py-4">
        <div class="bg-[#F0F9FF] p-10 rounded-xl shadow-[0_5px_15px_#003366] text-center h-[400px] flex flex-col justify-center w-[300px] flex-shrink-0 m-4 border-t-4 border-[#106EBE] opacity-0 transform scale-90 animate-fadeIn delay-200">
		<img src="images/jeromee.png" alt="Integration Architect" class="mx-auto w-32 h-32 rounded-full mb-2 border-4 border-[#106EBE] shadow-lg">
			<h3 class="text-2xl font-bold text-[#023047] mb-2 tracking-wide drop-shadow-lg transition duration-300 hover:text-[#0F5EA0]">
    			Jerome Macky Espiritu
			</h3>
            <h4 class="text-xl font-semibold text-[#023047] mb-2">Integration Architect</h4>
            <p class="text-gray-700 italic">"Bridging systems for seamless performance."</p>
        </div>

        <div class="bg-[#F0F9FF] p-10 rounded-xl shadow-[0_5px_15px_#003366] text-center h-[400px] flex flex-col justify-center w-[300px] flex-shrink-0 m-4 border-t-4 border-[#106EBE] opacity-0 transform scale-90 animate-fadeIn delay-400">
		<img src="images/reymond.jpeg" alt="Database Designer" class="mx-auto w-32 h-32 rounded-full mb-2 border-4 border-[#106EBE] shadow-lg">
            <h3 class="text-2xl font-bold text-[#023047] mb-2 tracking-wide drop-shadow-lg transition duration-300 hover:text-[#0F5EA0]">
    			Reymond Blancha
			</h3>
            <h4 class="text-xl font-semibold text-[#023047] mb-2">Database Designer</h4>
            <p class="text-gray-700 italic">"Structuring data for efficiency and security."</p>
        </div>

        <div class="bg-[#F0F9FF] p-10 rounded-xl shadow-[0_5px_15px_#003366] text-center h-[400px] flex flex-col justify-center w-[300px] flex-shrink-0 m-4 border-t-4 border-[#106EBE] opacity-0 transform scale-90 animate-fadeIn delay-600">
		<img src="images/brandon.jpeg" alt="Project Manager" class="mx-auto w-32 h-32 rounded-full mb-2 border-4 border-[#106EBE] shadow-lg">
            <h3 class="text-2xl font-bold text-[#023047] mb-2 tracking-wide drop-shadow-lg transition duration-300 hover:text-[#0F5EA0]">
    			Brandon Ando
			</h3>
            <h4 class="text-xl font-semibold text-[#023047] mb-2">Project Manager</h4>
            <p class="text-gray-700 italic">"Leading teams to success, one step at a time."</p>
        </div>

        <div class="bg-[#F0F9FF] p-10 rounded-xl shadow-[0_5px_15px_#003366] text-center h-[400px] flex flex-col justify-center w-[300px] flex-shrink-0 m-4 border-t-4 border-[#106EBE] opacity-0 transform scale-90 animate-fadeIn delay-800">
		<img src="images/lheii.png" alt="UI/UX Designer" class="mx-auto w-32 h-32 rounded-full mb-2 border-4 border-[#106EBE] shadow-lg">
            <h3 class="text-2xl font-bold text-[#023047] mb-2 tracking-wide drop-shadow-lg transition duration-300 hover:text-[#0F5EA0]">
    			Jhon Lhei Agustin
			</h3>
            <h4 class="text-xl font-semibold text-[#023047] mb-2">UI/UX Designer</h4>
            <p class="text-gray-700 italic">"Crafting intuitive experiences with design."</p>
        </div>

        <div class="bg-[#F0F9FF] p-10 rounded-xl shadow-[0_5px_15px_#003366] text-center h-[400px] flex flex-col justify-center w-[300px] flex-shrink-0 m-4 border-t-4 border-[#106EBE] opacity-0 transform scale-90 animate-fadeIn delay-1000">
		<img src="images/marvhil.jpeg" alt="Website Architect" class="mx-auto w-32 h-32 rounded-full mb-2 border-4 border-[#106EBE] shadow-lg">
            <h3 class="text-2xl font-bold text-[#023047] mb-2 tracking-wide drop-shadow-lg transition duration-300 hover:text-[#0F5EA0]">
    			Marvhil Abrenica
			</h3>
            <h4 class="text-xl font-semibold text-[#023047] mb-2">Website Architect</h4>
            <p class="text-gray-700 italic">"Building digital foundations that last."</p>
        </div>
    </div>
</section>
<style>
    .scroll-container::-webkit-scrollbar {
        display: none;
    }

    .scroll-container {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: scale(0.9);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    .animate-fadeIn {
        animation: fadeIn 0.8s ease-out forwards;
    }

    .delay-200 { animation-delay: 0.2s; }
    .delay-400 { animation-delay: 0.4s; }
    .delay-600 { animation-delay: 0.6s; }
    .delay-800 { animation-delay: 0.8s; }
    .delay-1000 { animation-delay: 1s; }
</style>

<script>
  document.addEventListener("DOMContentLoaded", function () {
      const scrollContainer = document.querySelector(".scroll-container");

      let scrollSpeed = 0.5; 
      let scrollAmount = 0;

      function autoScroll() {
          if (scrollContainer) {
              scrollAmount += scrollSpeed;
              scrollContainer.scrollLeft = scrollAmount;

              if (scrollAmount >= scrollContainer.scrollWidth - scrollContainer.clientWidth) {
                  scrollAmount = 0; 
              }
          }
          requestAnimationFrame(autoScroll);
      }

      autoScroll();
  });
</script>


<section class="my-10 p-8">
    <h3 class="text-3xl font-bold text-[#023047] mb-8 text-center drop-shadow-lg">
        Barangay Officials
    </h3>

    <div class="flex flex-wrap justify-center gap-6 mb-10">
        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/razon.png" alt="Juan Dela Cruz" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">Fernando C. Razon</h4>
            <p class="text-gray-600 text-sm">Punong Barangay (Barangay Captain)</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/nida.png" alt="Maria Clara" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">Nida P. Dejesus</h4>
            <p class="text-gray-600 text-sm">Barangay Secretary</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/treasurer.png" alt="Pedro Santos" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">Pedro Santos</h4>
            <p class="text-gray-600 text-sm">Barangay Treasurer</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 place-items-center">
        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/elcabrera.png" alt="Jose Reyes" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">E.L Cabrera</h4>
            <p class="text-gray-600 text-sm">Barangay Kagawad</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/opcenteno.png" alt="Anna Mendoza" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">O.P Centeno</h4>
            <p class="text-gray-600 text-sm">Barangay Kagawad</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/pcmariano.png" alt="Luis Santiago" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">P.C Mariano</h4>
            <p class="text-gray-600 text-sm">Barangay Kagawad</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/asuncion.png" alt="Ricardo Flores" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">J.C A. Asuncion</h4>
            <p class="text-gray-600 text-sm">Barangay Kagawad</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/bautista.png" alt="Emilia Gonzales" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">E.P Bautista</h4>
            <p class="text-gray-600 text-sm">Barangay Kagawad</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/reyes.png" alt="Carlos Villanueva" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">R.O Reyes</h4>
            <p class="text-gray-600 text-sm">Barangay Kagawad</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/sdcenteno.png" alt="Sophia Hernandez" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">S. S.D Centeno</h4>
            <p class="text-gray-600 text-sm">Barangay Kagawad</p>
        </div>

        <div class="bg-white shadow-lg rounded-lg p-6 w-72 text-center flex flex-col items-center justify-center transform transition duration-300 hover:scale-105">
            <img src="images/rivera.png" alt="Mark David" class="w-24 h-24 rounded-full border-4 border-[#023047] mb-4">
            <h4 class="text-xl font-bold text-[#023047]">E. Rivera</h4>
            <p class="text-gray-600 text-sm">Sangguniang Kabataan Chairman</p>
        </div>
    </div>
</section>






<style>
    section {
        transition: transform 0.3s ease-in-out, opacity 0.3s ease-in-out;
    }

    section:hover {
        transform: translateY(-5px);
        opacity: 0.9;
    }

    h2, h3 {
        text-align: center;
    }
</style>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const sections = document.querySelectorAll('section');

        function checkScroll() {
            sections.forEach((section) => {
                const sectionTop = section.getBoundingClientRect().top;
                const sectionVisible = window.innerHeight * 0.85; 

                if (sectionTop < sectionVisible) {
                    section.classList.add('show');
                } else {
                    section.classList.remove('show');
                }
            });
        }

        window.addEventListener("scroll", checkScroll);
        checkScroll(); 
    });
</script>

<footer class="p-8 bg-[#0F5EA0] text-white rounded-t-lg shadow-lg">
    <div class="container mx-auto grid grid-cols-1 md:grid-cols-2 gap-10">
        <div class="space-y-4">
            <h3 class="text-2xl font-semibold text-white">Barangay Office</h3>
            <p class="text-lg flex items-center">📍 Barangay San Juan Accfa, Cabanatuan City</p>
            <p class="text-lg flex items-center">📞 Phone: +63 915 444 0455</p>
            <p class="text-lg flex items-center">✉ Email: sanjuanaccfaconcerns@gmail.com</p>

            <a href="mailto:contact@sanjuanaccfa.ph" class="mt-4 inline-block px-6 py-3 bg-white text-[#0F5EA0] font-semibold rounded-lg transition duration-300 hover:bg-gray-200 shadow-md">
                Send an Email
            </a>
        </div>

        <div class="overflow-hidden rounded-lg shadow-lg">
            <iframe class="w-full h-72 rounded-lg" src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3845.237009773122!2d120.95482777378288!3d15.471678455160285!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33972900237d32c7%3A0x93b09350a96cde53!2sSan%20Juan%20Accfa%20(Acofa)%20Barangay%20Hall!5e0!3m2!1sen!2sph!4v1742037090810!5m2!1sen!2sph" allowfullscreen loading="lazy"></iframe>
        </div>
    </div>

    <div class="text-center text-sm mt-8 border-t border-white pt-4">
        &copy; 2025 Barangay San Juan Accfa. All Rights Reserved.
    </div>
</footer>





    <script>
        function initMap() {
            var officeLocation = { lat: 15.4783, lng: 120.9537 };  
            var map = new google.maps.Map(document.getElementById("map"), {
                zoom: 15,
                center: officeLocation,
            });
            var marker = new google.maps.Marker({
                position: officeLocation,
                map: map,
                title: "Barangay San Juan Accfa",
            });
        }
    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&callback=initMap" async defer></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const logo = document.getElementById("logo");

            function checkScroll() {
                const triggerBottom = window.innerHeight * 0.85;
                const logoTop = logo.getBoundingClientRect().top;

                if (logoTop < triggerBottom) {
                    logo.classList.add("show");
                }
            }

            window.addEventListener("scroll", checkScroll);
            checkScroll(); 
        });
    </script>

</body>
</html>
