
<!-- Sidebar -->
<aside id="sidebar" class="fixed top-0 left-0 h-full w-64 bg-transparent text-white shadow-lg transform -translate-x-full transition-transform duration-300 z-40">
    <div class="p-6 text-center border-b border-gray-700">
        <h1 class="text-2xl font-bold">Routine Master</h1>
    </div>
    <nav class="flex flex-col p-4 space-y-4">
        <a href="index.php" class="hover:bg-gray-800 px-4 py-2 rounded transition">Home</a>
        <a href="assign_teacher.php" class="hover:bg-gray-800 px-4 py-2 rounded transition">Assign Teacher</a>
        <a href="generate_schedule.php" class="hover:bg-gray-800 px-4 py-2 rounded transition">Generate Schedule</a>
        <a href="view_schedule.php" class="hover:bg-gray-800 px-4 py-2 rounded transition">View Schedule</a>
    </nav>
</aside>

<!-- Overlay -->
<div id="overlay" class="fixed inset-0 bg-black bg-opacity-50 z-30 hidden"></div>

<!-- Main Content -->
<div class="flex-1 bg-black text-white">
    <header class="bg-transparent px-6 py-4 shadow-md flex items-center justify-between">
        <button id="toggleSidebar" class="text-white focus:outline-none hover:text-gray-300">
            <!-- Hamburger Icon -->
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>
        
    </header>
</div>
