<?php
require_once 'config/db.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('index.php');
}

$error = '';
$success = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);

    if (empty($name)) {
        $error = "Specialty name is required.";
    } else {
        try {
            // Check if exists
            $stmt = $pdo->prepare("SELECT id FROM specialties WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->rowCount() > 0) {
                $error = "Specialty already exists.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO specialties (name, description) VALUES (?, ?)");
                $stmt->execute([$name, $description]);
                $success = "Specialty added successfully!";
            }
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Fetch Specialties
$specialties = $pdo->query("SELECT * FROM specialties ORDER BY name ASC")->fetchAll();

$pageTitle = 'Manage Specialties';
include 'includes/header.php';
?>

<div class="p-8">
    <div class="flex justify-between items-start mb-8 gap-8">

        <!-- List Section -->
        <div class="flex-1">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="text-2xl font-bold text-gray-800">Specialties</h3>
                    <p class="text-gray-500 text-sm mt-1">Manage doctor medical specialties.</p>
                </div>
            </div>

            <div
                class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="bg-gray-50/50 border-b border-gray-100 text-gray-500 text-xs font-bold uppercase tracking-wider">
                                <th class="px-6 py-5 font-bold text-gray-400">ID</th>
                                <th class="px-6 py-5 font-bold text-gray-400">Name</th>
                                <th class="px-6 py-5 font-bold text-gray-400">Description</th>
                                <th class="px-6 py-5 font-bold text-gray-400">Doctors</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (count($specialties) > 0): ?>
                                <?php foreach ($specialties as $s): ?>
                                    <?php
                                    // Count doctors in this specialty
                                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM doctors WHERE specialty_id = ?");
                                    $stmt->execute([$s['id']]);
                                    $count = $stmt->fetchColumn();
                                    ?>
                                    <tr class="hover:bg-gray-50/80 transition duration-150 group">
                                        <td class="px-6 py-4 text-gray-400 font-mono text-xs">#
                                            <?php echo $s['id']; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="text-gray-700 font-semibold group-hover:text-primary transition">
                                                <?php echo htmlspecialchars($s['name']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-gray-500 text-sm">
                                            <?php echo htmlspecialchars($s['description']); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider shadow-sm">
                                                <?php echo $count; ?> Doctors
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-gray-400">No specialties found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Add Form Section -->
        <div
            class="w-96 bg-white p-6 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 sticky top-24">
            <h4 class="text-lg font-bold text-gray-800 mb-4">Add New Specialty</h4>

            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 mb-4 rounded text-sm">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-3 mb-4 rounded text-sm">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Specialty Name</label>
                    <input type="text" name="name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none transition"
                        placeholder="e.g. Dermatology" required>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none transition"
                        placeholder="Brief description..."></textarea>
                </div>

                <button type="submit"
                    class="w-full bg-primary text-white font-bold py-2.5 rounded-xl hover:bg-indigo-700 transition shadow-lg shadow-primary/30 flex justify-center items-center">
                    <i class="fas fa-plus-circle mr-2"></i> Add Specialty
                </button>
            </form>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>