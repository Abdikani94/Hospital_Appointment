<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get the correct doctor_id from the doctors table since appointments link to doctors.id, not users.id
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = :user_id");
$stmt->execute(['user_id' => $user_id]);
$doctor_record = $stmt->fetch();
$doctor_id = $doctor_record ? $doctor_record['id'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query with search condition
$query = "
    SELECT 
        u.id, 
        u.full_name, 
        u.email, 
        COUNT(a.id) as appointment_count,
        MAX(a.appointment_date) as last_visit
    FROM users u
    JOIN appointments a ON u.id = a.patient_id
    WHERE a.doctor_id = :doctor_id
";

$params = ['doctor_id' => $doctor_id];

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE :search OR u.email LIKE :search)";
    $params['search'] = "%$search%";
}

$query .= " GROUP BY u.id ORDER BY last_visit DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Patients';
include 'includes/header.php';
?>

<div class="p-8">
    <div class="flex flex-col md:flex-row justify-between items-center mb-10 gap-4">
        <div>
            <h2 class="text-3xl font-extrabold text-gray-800">My Patients</h2>
            <p class="text-gray-500 mt-1">List of patients who have consulted with you.</p>
        </div>

        <!-- Search Bar -->
        <form method="GET" class="w-full md:w-auto relative">
            <div class="relative group">
                <span
                    class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-gray-400 group-focus-within:text-primary transition">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                    placeholder="Search patients..."
                    class="w-full md:w-80 pl-11 pr-4 py-3 bg-white border border-gray-200 rounded-xl focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition shadow-sm font-medium text-gray-600 placeholder-gray-400">
                <?php if (!empty($search)): ?>
                    <a href="doctor_patients.php"
                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600 transition">
                        <i class="fas fa-times-circle"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (count($patients) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($patients as $p): ?>
                <div
                    class="bg-white rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 p-1 relative overflow-hidden group hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition duration-300">
                    <div
                        class="absolute top-0 right-0 p-8 w-24 h-24 bg-primary/5 rounded-bl-[80px] -mr-4 -mt-4 transition group-hover:bg-primary/10">
                    </div>

                    <div class="p-6 relative z-10">
                        <div class="flex items-center space-x-4 mb-6">
                            <div
                                class="w-16 h-16 rounded-full bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center text-primary text-2xl shadow-sm">
                                <i class="fas fa-user-injured"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-800 leading-tight">
                                    <?php echo htmlspecialchars($p['full_name']); ?>
                                </h3>
                                <p class="text-sm text-gray-500 truncate max-w-[150px]">
                                    <?php echo htmlspecialchars($p['email']); ?>
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-6">
                            <div class="bg-gray-50 rounded-xl p-3 text-center">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Visits</p>
                                <p class="text-xl font-extrabold text-gray-800"><?php echo $p['appointment_count']; ?></p>
                            </div>
                            <div class="bg-gray-50 rounded-xl p-3 text-center">
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-widest">Last Visit</p>
                                <p class="text-sm font-bold text-gray-800 mt-1">
                                    <?php echo date('M d', strtotime($p['last_visit'])); ?>
                                </p>
                            </div>
                        </div>

                        <a href="appointments.php"
                            class="block w-full text-center bg-white border-2 border-primary text-primary font-bold py-3 rounded-xl hover:bg-primary hover:text-white transition-all duration-300">
                            View History
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="flex flex-col items-center justify-center py-20 bg-white rounded-3xl shadow-sm border border-gray-100">
            <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center text-gray-300 mb-6">
                <i class="fas fa-search-minus text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">No Patients Found</h3>
            <?php if (!empty($search)): ?>
                <p class="text-gray-500 mt-2">No results matching "<strong><?php echo htmlspecialchars($search); ?></strong>".
                </p>
                <a href="doctor_patients.php" class="mt-4 text-primary font-bold hover:underline">Clear Search</a>
            <?php else: ?>
                <p class="text-gray-500 mt-2">You haven't seen any patients yet.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>