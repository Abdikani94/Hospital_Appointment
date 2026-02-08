<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: auth/login.php");
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query with search condition
$query = "
    SELECT u.id, u.full_name, u.email, s.name as specialty_name 
    FROM users u 
    JOIN doctors d ON u.id = d.user_id
    JOIN specialties s ON d.specialty_id = s.id 
    WHERE u.role = 'doctor'
";

$params = [];

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :search OR s.name LIKE :search)";
    $params['search'] = "%$search%";
}

$query .= " ORDER BY u.full_name ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Find a Doctor';
include 'includes/header.php';
?>

<div class="p-8">
    <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4">
        <div>
            <h2 class="text-3xl font-extrabold text-gray-800">Find a Doctor</h2>
            <p class="text-gray-500 mt-1">Browse our specialists and book your appointment.</p>
        </div>

        <!-- Search Bar -->
        <form method="GET" class="w-full md:w-auto relative">
            <div class="relative group">
                <span
                    class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-400 group-focus-within:text-primary transition">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Search by name or specialty..."
                    class="w-full md:w-96 pl-11 pr-4 py-3 bg-white border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition shadow-sm font-medium text-gray-600 placeholder-gray-400">
                <?php if (!empty($search)): ?>
                    <a href="patient_find_doctor.php"
                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600 transition">
                        <i class="fas fa-times-circle"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (count($doctors) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($doctors as $d): ?>
                <div
                    class="bg-white rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 p-1 relative overflow-hidden group hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition duration-300">
                    <div
                        class="absolute top-0 right-0 p-8 w-24 h-24 bg-primary/5 rounded-bl-[80px] -mr-4 -mt-4 transition group-hover:bg-primary/10">
                    </div>

                    <div class="p-6 relative z-10">
                        <div class="flex items-center space-x-4 mb-6">
                            <div
                                class="w-16 h-16 rounded-full bg-gradient-to-br from-primary to-violet-600 flex items-center justify-center text-white text-2xl shadow-lg shadow-primary/30">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-800 leading-tight">
                                    <?php echo htmlspecialchars($d['full_name']); ?>
                                </h3>
                                <span class="inline-block bg-blue-50 text-primary text-xs font-bold px-2 py-1 rounded-md mt-1">
                                    <?php echo htmlspecialchars($d['specialty_name'] ?? 'General Practitioner'); ?>
                                </span>
                            </div>
                        </div>

                        <div class="space-y-3 mb-6">
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-envelope w-6 text-gray-400"></i>
                                <?php echo htmlspecialchars($d['email']); ?>
                            </div>
                            <!-- Mock rating -->
                            <div class="flex items-center text-sm text-gray-500">
                                <i class="fas fa-star w-6 text-yellow-400"></i>
                                <span class="font-bold text-gray-800 mr-1">4.9</span> (120+ Reviews)
                            </div>
                        </div>

                        <a href="appointments.php"
                            class="block w-full text-center bg-gray-900 text-white font-bold py-3.5 rounded-xl hover:bg-primary hover:shadow-lg hover:shadow-primary/30 transition-all duration-300 transform group-hover:-translate-y-1">
                            Book Appointment
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="flex flex-col items-center justify-center py-20 bg-white rounded-3xl shadow-sm border border-gray-100">
            <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center text-gray-300 mb-6">
                <i class="fas fa-user-md text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">No Doctors Found</h3>
            <?php if (!empty($search)): ?>
                <p class="text-gray-500 mt-2">No results matching "<strong><?php echo htmlspecialchars($search); ?></strong>".
                </p>
                <a href="patient_find_doctor.php" class="mt-4 text-primary font-bold hover:underline">Clear Search</a>
            <?php else: ?>
                <p class="text-gray-500 mt-2">There are currently no doctors registered in the system.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>