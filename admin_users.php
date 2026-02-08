<?php
require_once 'config/db.php';

if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('index.php');
}

$pageTitle = 'User Management';
include 'includes/header.php';

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $id = $_POST['user_id'];
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];

    if ($full_name && $email && $role) {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, role = ? WHERE id = ?");
        $stmt->execute([$full_name, $email, $role, $id]);
        $msg = "User updated successfully!";
        // Refresh users list
        $users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
    } else {
        $msg = "Error: All fields are required.";
    }
}
?>

<div class="p-8">
    <?php if ($msg): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>
    <div class="flex justify-between items-center mb-8">
        <div>
            <h3 class="text-2xl font-bold text-gray-800">User Management</h3>
            <p class="text-gray-500 text-sm mt-1">Manage all registered users and their roles.</p>
        </div>
        <a href="admin_add_user.php"
            class="bg-primary hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl transition shadow-lg shadow-primary/30 flex items-center font-medium">
            <i class="fas fa-plus mr-2"></i> Add New User
        </a>
    </div>

    <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="bg-gray-50/50 border-b border-gray-100 text-gray-500 text-xs font-bold uppercase tracking-wider">
                        <th class="px-6 py-5 font-bold text-gray-400">ID</th>
                        <th class="px-6 py-5 font-bold text-gray-400">Name</th>
                        <th class="px-6 py-5 font-bold text-gray-400">Email</th>
                        <th class="px-6 py-5 font-bold text-gray-400">Role</th>
                        <th class="px-6 py-5 font-bold text-gray-400">Joined</th>
                        <th class="px-6 py-5 font-bold text-gray-400 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50/80 transition duration-150 group">
                            <td class="px-6 py-4 text-gray-400 font-mono text-xs">
                                #<?php echo $u['id']; ?>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="text-gray-700 font-semibold group-hover:text-primary transition"><?php echo htmlspecialchars($u['full_name']); ?></span>
                            </td>
                            <td class="px-6 py-4 text-gray-500 text-sm">
                                <?php echo htmlspecialchars($u['email']); ?>
                            </td>
                            <td class="px-6 py-4">
                                <?php
                                $roleClass = match ($u['role']) {
                                    'admin' => 'bg-purple-100 text-purple-700',
                                    'doctor' => 'bg-blue-100 text-blue-700',
                                    'patient' => 'bg-green-100 text-green-700',
                                    default => 'bg-gray-100 text-gray-700'
                                };
                                ?>
                                <span
                                    class="<?php echo $roleClass; ?> px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider shadow-sm">
                                    <?php echo $u['role']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-400 text-xs">
                                <?php echo date('M d, Y', strtotime($u['created_at'])); ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <button onclick='openEditModal(<?php echo json_encode($u); ?>)'
                                        class="text-blue-500 hover:text-blue-700 transition mr-3" title="Edit User">
                                        <i class="fas fa-edit text-lg"></i>
                                    </button>
                                    <a href="admin_delete_user.php?id=<?php echo $u['id']; ?>"
                                        onclick="return confirm('Are you sure? This will delete all user data permanently.');"
                                        class="text-gray-400 hover:text-red-500 transition tooltip" title="Delete User">
                                        <i class="fas fa-trash-alt text-lg"></i>
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editUserModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Edit User</h3>
            <form method="POST" class="mt-2 text-left">
                <input type="hidden" name="user_id" id="edit_user_id">

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Full Name</label>
                    <input type="text" name="full_name" id="edit_full_name"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                        required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Email</label>
                    <input type="email" name="email" id="edit_email"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                        required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Role</label>
                    <select name="role" id="edit_role"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <option value="patient">Patient</option>
                        <option value="doctor">Doctor</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="items-center px-4 py-3">
                    <button type="submit" name="update_user"
                        class="px-4 py-2 bg-blue-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">
                        Update User
                    </button>
                    <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')"
                        class="mt-3 px-4 py-2 bg-gray-300 text-gray-700 text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditModal(user) {
        document.getElementById('edit_user_id').value = user.id;
        document.getElementById('edit_full_name').value = user.full_name;
        document.getElementById('edit_email').value = user.email;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('editUserModal').classList.remove('hidden');
    }
</script>

<?php include 'includes/footer.php'; ?>