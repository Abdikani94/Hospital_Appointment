<?php
require_once 'config/db.php';

if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$msg = '';

// Update Profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    // Update logic for users table
    $stmt = $pdo->prepare("UPDATE users SET full_name = ? WHERE id = ?");
    $stmt->execute([$name, $user_id]);
    $_SESSION['user_name'] = $name; // Update session
    $msg = "Profile updated!";
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$pageTitle = 'My Profile';
include 'includes/header.php';
?>

<div class="p-8 flex justify-center items-start min-h-[calc(100vh-80px)]">
    <div class="bg-white rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 max-w-lg w-full overflow-hidden relative">
        <!-- Header Background -->
        <div class="h-32 bg-gradient-to-r from-primary to-violet-600"></div>
        
        <div class="px-8 pb-8 relative">
            <!-- Profile Avatar -->
            <div class="-mt-16 mb-4 flex justify-center">
                <div class="w-32 h-32 rounded-full border-4 border-white bg-white shadow-lg flex items-center justify-center">
                    <div class="w-28 h-28 rounded-full bg-gray-100 flex items-center justify-center text-4xl text-gray-400">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
            </div>

            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($user['full_name']); ?></h2>
                <span class="inline-block bg-primary/10 text-primary px-3 py-1 rounded-full text-sm font-semibold mt-2 capitalize shadow-sm">
                    <?php echo $user['role']; ?> Account
                </span>
            </div>

            <?php if ($msg): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-6 flex items-center shadow-sm">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $msg; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="space-y-1">
                    <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide ml-1">Full Name</label>
                    <div class="relative group">
                        <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-gray-400 group-focus-within:text-primary transition">
                            <i class="fas fa-user-edit"></i>
                        </span>
                        <input type="text" name="name" class="w-full pl-11 pr-4 py-3 bg-gray-50 border border-gray-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all font-medium text-gray-700"
                            value="<?php echo htmlspecialchars($user['full_name']); ?>">
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide ml-1">Email</label>
                        <div class="relative">
                             <input type="email" class="w-full px-4 py-3 bg-gray-50 border border-transparent rounded-xl text-gray-500 text-sm font-medium cursor-not-allowed" 
                                value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wide ml-1">Role</label>
                        <div class="relative">
                            <input type="text" class="w-full px-4 py-3 bg-gray-50 border border-transparent rounded-xl text-gray-500 text-sm font-medium cursor-not-allowed capitalize" 
                                value="<?php echo ucfirst($user['role']); ?>" disabled>
                        </div>
                    </div>
                </div>

                <div class="pt-4">
                    <button type="submit" name="update_profile" class="w-full bg-gray-900 text-white font-bold py-3.5 rounded-xl hover:bg-primary hover:shadow-lg hover:shadow-primary/30 transition-all duration-300 transform hover:-translate-y-0.5">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>