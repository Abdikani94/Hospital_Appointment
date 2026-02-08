<?php
require_once 'config/db.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('index.php');
}

$error = '';
$success = '';

// Fetch Specialties for Doctor role
$specialties = $pdo->query("SELECT * FROM specialties")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Use extract() as requested
    extract($_POST);
    // Variables available: $full_name, $email, $password, $role, $specialty_id (if doctor)

    // Basic validation
    $errors_arr = [];
    if (empty($full_name) || empty($email) || empty($password)) {
        $errors_arr[] = "All fields are required";
    }

    // Use explode() to check if full name is valid (at least two words)
    $name_parts = explode(' ', trim($full_name));
    if (count($name_parts) < 2) {
        $errors_arr[] = "Please enter a valid full name (First Last).";
    }

    if (empty($errors_arr)) {
        // Check email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already exists";
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Insert User
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$full_name, $email, $hashed, $role]);
                $user_id = $pdo->lastInsertId();

                // 2. If Doctor, insert into doctors table
                if ($role === 'doctor') {
                    // Check if specialty_id is set
                    if (isset($specialty_id)) {
                        $stmt = $pdo->prepare("INSERT INTO doctors (user_id, specialty_id) VALUES (?, ?)");
                        $stmt->execute([$user_id, $specialty_id]);
                    }
                }

                $pdo->commit();
                $success = "User created successfully!";

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        }
    } else {
        // Use implode() to join error messages
        $error = implode('<br>', $errors_arr);
    }
}

$pageTitle = 'Add New User';
include 'includes/header.php';
?>

<div class="max-w-2xl mx-auto bg-white p-6 rounded-lg shadow-md">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-2xl font-bold text-gray-800">Create New User</h3>
        <a href="admin_users.php"
            class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition">Back</a>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
            <input type="text" name="full_name"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                required placeholder="Full Name">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email" name="email"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                required placeholder="email@example.com">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
            <input type="password" name="password"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                required placeholder="Default Password">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
            <select name="role"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                id="roleSelect" onchange="toggleSpecialty()">
                <option value="patient">Patient</option>
                <option value="doctor">Doctor</option>
                <option value="admin">Admin</option>
            </select>
        </div>

        <!-- Specialty Dropdown (Only for Doctor) -->
        <div id="specialtyGroup" style="display: none;">
            <label class="block text-sm font-medium text-gray-700 mb-1">Specialty (For Doctors)</label>
            <select name="specialty_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none">
                <?php foreach ($specialties as $s): ?>
                    <option value="<?php echo $s['id']; ?>">
                        <?php echo htmlspecialchars($s['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="text-gray-500 text-xs">* Required for doctors</small>
        </div>

        <button type="submit"
            class="w-full bg-primary text-white font-bold py-2 rounded-lg hover:opacity-90 transition">Create
            User</button>
    </form>
</div>

<script>
    function toggleSpecialty() {
        var role = document.getElementById('roleSelect').value;
        var group = document.getElementById('specialtyGroup');
        if (role === 'doctor') {
            group.style.display = 'block';
        } else {
            group.style.display = 'none';
        }
    }
</script>

<?php include 'includes/footer.php'; ?>