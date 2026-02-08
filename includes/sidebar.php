<?php
// Ensure session is started if not already (though usually handled by parent)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Sidebar -->
<aside
    class="w-64 bg-white/90 backdrop-blur-xl border-r border-gray-100 flex flex-col fixed h-full z-30 transition-all duration-300 shadow-[2px_0_24px_-4px_rgba(0,0,0,0.05)]">
    <!-- Brand -->
    <div class="h-20 flex items-center px-8 border-b border-gray-50">
        <div class="flex items-center space-x-3 text-primary">
            <div
                class="w-10 h-10 rounded-xl bg-gradient-to-br from-primary to-violet-600 flex items-center justify-center text-white shadow-lg shadow-primary/30">
                <i class="fas fa-calendar-check text-xl"></i>
            </div>
            <span
                class="text-lg font-bold bg-clip-text text-transparent bg-gradient-to-r from-gray-800 to-gray-600 leading-tight">
                Appointment<br>Management
            </span>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="flex-1 overflow-y-auto py-6 px-4 space-y-1 custom-scrollbar">
        <?php
        $currentPage = basename($_SERVER['PHP_SELF']);
        $menuItems = [
            'admin' => [
                ['name' => 'Dashboard', 'icon' => 'fas fa-th-large', 'link' => 'index.php'],
                ['name' => 'Appointments', 'icon' => 'fas fa-calendar-alt', 'link' => 'appointments.php'],
                ['name' => 'Users', 'icon' => 'fas fa-users-cog', 'link' => 'admin_users.php'],
                ['name' => 'Specialties', 'icon' => 'fas fa-stethoscope', 'link' => 'admin_specialties.php'],
                ['name' => 'Reports', 'icon' => 'fas fa-chart-line', 'link' => 'admin_reports.php'],
            ],
            'doctor' => [
                ['name' => 'Dashboard', 'icon' => 'fas fa-th-large', 'link' => 'index.php'],
                ['name' => 'My Schedule', 'icon' => 'fas fa-calendar-check', 'link' => 'appointments.php'],
                ['name' => 'Patients', 'icon' => 'fas fa-user-injured', 'link' => 'doctor_patients.php'],
            ],
            'patient' => [
                ['name' => 'Dashboard', 'icon' => 'fas fa-th-large', 'link' => 'index.php'],
                ['name' => 'My Appointments', 'icon' => 'fas fa-calendar-day', 'link' => 'appointments.php'],
                ['name' => 'Find Doctor', 'icon' => 'fas fa-user-md', 'link' => 'patient_find_doctor.php'],
            ]
        ];

        // Default to guest items or empty. Handle case-insensitivity for role.
        $role = isset($_SESSION['role']) ? strtolower($_SESSION['role']) : 'guest';
        $items = $menuItems[$role] ?? [];

        foreach ($items as $item):
            $isActive = ($currentPage == $item['link']);
            $activeClass = $isActive
                ? 'bg-primary/10 text-primary font-semibold shadow-sm'
                : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900';
            $iconClass = $isActive ? 'text-primary' : 'text-gray-400 group-hover:text-gray-600';
            ?>
            <a href="<?php echo $item['link']; ?>"
                class="group flex items-center px-4 py-3 rounded-xl transition-all duration-200 <?php echo $activeClass; ?>">
                <i class="<?php echo $item['icon']; ?> w-6 <?php echo $iconClass; ?> text-lg transition-colors"></i>
                <span class="ml-3 text-sm tracking-wide"><?php echo $item['name']; ?></span>
                <?php if ($isActive): ?>
                    <div class="ml-auto w-1.5 h-1.5 rounded-full bg-primary/60"></div>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>

        <div class="pt-6 mt-6 border-t border-gray-50">
            <a href="profile.php"
                class="group flex items-center px-4 py-3 rounded-xl transition-all duration-200 <?php echo ($currentPage == 'profile.php') ? 'bg-primary/10 text-primary font-semibold' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900'; ?>">
                <i
                    class="fas fa-user-circle w-6 <?php echo ($currentPage == 'profile.php') ? 'text-primary' : 'text-gray-400 group-hover:text-gray-600'; ?> text-lg transition-colors"></i>
                <span class="ml-3 text-sm tracking-wide">My Profile</span>
            </a>
        </div>
    </nav>
</aside>