<?php
require_once 'config/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$pageTitle = 'Dashboard';
include 'includes/header.php';

// Fetch some dummy stats or real stats
$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Simple Logic to show different stats based on role
$totalAppointments = 0;
$pendingAppointments = 0;

if ($role === 'admin') {
    // Admin: All appointments
    $stmt = $pdo->query("SELECT COUNT(*) FROM appointments");
    $totalAppointments = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'");
    $pendingAppointments = $stmt->fetchColumn();

} elseif ($role === 'doctor') {
    // Doctor: Only their appointments
    // Get Doctor ID first
    $stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
    $stmt->execute([$userId]);
    $doc = $stmt->fetch();

    if ($doc) {
        $docId = $doc['id'];

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ?");
        $stmt->execute([$docId]);
        $totalAppointments = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'pending'");
        $stmt->execute([$docId]);
        $pendingAppointments = $stmt->fetchColumn();
    }

} elseif ($role === 'patient') {
    // Patient: Only their appointments
    // Get Patient ID first
    $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
    $stmt->execute([$userId]);
    $pat = $stmt->fetch();

    if ($pat) {
        $patId = $pat['id'];

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
        $stmt->execute([$patId]);
        $totalAppointments = $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'pending'");
        $stmt->execute([$patId]);
        $pendingAppointments = $stmt->fetchColumn();
    }
}

?>

<div class="p-6">
    <div class="p-8">
        <div class="mb-8">
            <h2 class="text-3xl font-bold bg-gradient-to-r from-gray-800 to-gray-600 bg-clip-text text-transparent">
                Dashboard Overview</h2>
            <p class="text-gray-500 mt-2 text-lg">Welcome back to your medical management center.</p>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-10">
            <!-- Total Appointments Card -->
            <div
                class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] transition p-1 relative overflow-hidden group">
                <div class="absolute top-0 left-0 w-1 h-full bg-gradient-to-b from-primary to-blue-400"></div>
                <div class="p-6">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Total Appointments
                            </p>
                            <h3 class="text-4xl font-extrabold text-gray-800"><?php echo $totalAppointments; ?></h3>
                        </div>
                        <div
                            class="p-3 bg-blue-50 text-primary rounded-xl group-hover:bg-primary group-hover:text-white transition-colors duration-300">
                            <i class="far fa-calendar-alt text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm text-green-500 font-medium">
                        <i class="fas fa-arrow-up mr-1"></i>
                        <span>Updated just now</span>
                    </div>
                </div>
            </div>

            <!-- Pending Requests Card -->
            <div
                class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] transition p-1 relative overflow-hidden group">
                <div class="absolute top-0 left-0 w-1 h-full bg-gradient-to-b from-warning to-yellow-400"></div>
                <div class="p-6">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Pending Requests
                            </p>
                            <h3 class="text-4xl font-extrabold text-gray-800"><?php echo $pendingAppointments; ?></h3>
                        </div>
                        <div
                            class="p-3 bg-yellow-50 text-warning rounded-xl group-hover:bg-warning group-hover:text-white transition-colors duration-300">
                            <i class="far fa-clock text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm text-warning font-medium">
                        <i class="fas fa-exclamation-circle mr-1"></i>
                        <span>Awaiting processing</span>
                    </div>
                </div>
            </div>

            <!-- Role Card -->
            <div
                class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] hover:shadow-[0_8px_30px_rgb(0,0,0,0.08)] transition p-1 relative overflow-hidden group">
                <div class="absolute top-0 left-0 w-1 h-full bg-gradient-to-b from-violet-600 to-purple-400"></div>
                <div class="p-6">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-1">Your Role</p>
                            <h3 class="text-3xl font-extrabold text-gray-800 capitalize"><?php echo ucfirst($role); ?>
                            </h3>
                        </div>
                        <div
                            class="p-3 bg-violet-50 text-violet-600 rounded-xl group-hover:bg-violet-600 group-hover:text-white transition-colors duration-300">
                            <i class="fas fa-user-shield text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center text-sm text-gray-400">
                        <i class="fas fa-check-circle mr-1 text-violet-500"></i>
                        <span>Logged in user</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity Section -->
        <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 p-8">
            <h3 class="text-xl font-bold text-gray-800 mb-6 border-b border-gray-100 pb-4">Recent Activity</h3>
            <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-xl border border-gray-100">
                <div class="w-12 h-12 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                    <i class="fas fa-info-circle text-xl"></i>
                </div>
                <div>
                    <p class="text-gray-800 font-medium">Welcome to the new system!</p>
                    <p class="text-gray-500 text-sm mt-1">
                        Welcome to the <strong>Appointment Management System</strong> using the new Tailwind CSS premium
                        design! Use the sidebar to navigate to your appointments or profile settings.
                        <?php if ($role === 'admin')
                            echo "As an admin, you can manage users and generate reports."; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>