<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Routine Master</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="css/theme.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<?php include('sidebar.php'); ?>
</head>
<body class="bg-black text-white min-h-screen overflow-x-hidden relative">

 <!-- This is always in the body, under everything -->
<div id="stars" class="fixed inset-0 pointer-events-none -z-10"></div>

<!-- Welcome Screen -->
<div id="welcome-screen" class="fixed inset-0 flex items-center justify-center bg-black z-50 overflow-hidden transition-opacity duration-1000">
    <!-- Stars only for welcome screen -->
    <div id="welcome-stars" class="absolute inset-0 pointer-events-none -z-10"></div>

    <div class="text-center space-y-6 animate-fadeIn relative z-10">
        <h1 class="text-4xl md:text-6xl font-bold text-white drop-shadow-md">Welcome to Routine Master</h1>
        <button onclick="startApp()" class="mt-6 bg-transparent border border-white text-white font-bold px-6 py-2 rounded hover:border-gray-400 transition">
            Proceed to Generate Routine
        </button>
    </div>
</div>



<!-- 🚀 Main Menu -->
<div id="main-content" class="hidden fixed top-1/4 left-1/2 transform -translate-x-1/2 -translate-y-1/4 z-10">
  <div class="text-center space-y-8">
    <h2 class="text-3xl md:text-5xl font-bold mb-10">Main Menu</h2>
    <div class="space-y-6">
  <a href="view_schedule.php" class="block text-xl bg-transparent border border-white text-white font-bold px-8 py-4 rounded hover:border-gray-400 transition">
    View Routine
  </a>
  <a href="generate_schedule.php" class="block text-xl bg-transparent border border-white text-white font-bold px-8 py-4 rounded hover:border-gray-400 transition">
    Generate Routine
  </a>
  <a href="assign_teacher.php" class="block text-xl bg-transparent border border-white text-white font-bold px-8 py-4 rounded hover:border-gray-400 transition">
    Manage Teachers
  </a>
</div>

  </div>
</div>


<script>
  function createStars(targetId = 'stars', count = 200) {
    const starContainer = document.getElementById(targetId);
    if (!starContainer) return;

    // Clear any existing stars first
    starContainer.innerHTML = '';

    for (let i = 0; i < count; i++) {
        const star = document.createElement('div');
        star.className = 'star';
        star.style.position = 'absolute';
        star.style.top = `${Math.random() * 100}%`;
        star.style.left = `${Math.random() * 100}%`;
        star.style.width = '2px';
        star.style.height = '2px';
        star.style.background = 'white';
        star.style.borderRadius = '50%';
        star.style.opacity = Math.random();
        starContainer.appendChild(star);
    }
}

// Call this immediately for welcome screen
createStars('welcome-stars');

function startApp() {
    const welcome = document.getElementById('welcome-screen');
    welcome.classList.add('opacity-0');

    setTimeout(() => {
        welcome.style.display = 'none';
        document.getElementById('main-content').classList.remove('hidden');

        // Only now create the main background stars
        createStars('stars');
    }, 1000);
}

  </script>
<script src="js/sidebar.js"></script>
</body>
</html>
