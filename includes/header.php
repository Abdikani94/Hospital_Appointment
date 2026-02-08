<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Management System</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#4f46e5',   /* Indigo-600 */
                        secondary: '#64748b', /* Slate-500 */
                        success: '#10b981',   /* Emerald-500 */
                        danger: '#ef4444',    /* Red-500 */
                        warning: '#f59e0b',   /* Amber-500 */
                        info: '#3b82f6',      /* Blue-500 */
                        light: '#f8fafc',     /* Slate-50 */
                        dark: '#1e293b',      /* Slate-800 */
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>

<body class="bg-gray-50 text-gray-800 font-sans antialiased selection:bg-primary selection:text-white">

    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="ml-64 min-h-screen flex flex-col transition-all duration-300">
        <!-- Top Header -->
        <header
            class="bg-white/80 backdrop-blur-md border-b border-gray-100 h-16 flex items-center justify-between px-8 sticky top-0 z-20">
            <div class="text-xl font-bold bg-gradient-to-r from-primary to-violet-600 bg-clip-text text-transparent">
                <?php echo isset($pageTitle) ? $pageTitle : 'Dashboard'; ?>
            </div>
            <div class="flex items-center space-x-6">
                <!-- User Profile Dropdown Simulator -->
                <div class="flex items-center space-x-3 group cursor-pointer">
                    <div
                        class="w-8 h-8 rounded-full bg-gradient-to-tr from-primary to-violet-500 text-white flex items-center justify-center text-sm font-bold shadow-md ring-2 ring-white">
                        <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'G', 0, 1)); ?>
                    </div>
                    <div class="text-sm">
                        <p class="font-semibold text-gray-700 group-hover:text-primary transition">
                            <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : 'Guest'; ?>
                        </p>
                        <p class="text-xs text-gray-400 capitalize"><?php echo $_SESSION['role'] ?? 'Visitor'; ?></p>
                    </div>
                </div>

                <div class="h-6 w-px bg-gray-200"></div>

                <a href="auth/logout.php"
                    class="text-gray-400 hover:text-danger hover:bg-red-50 p-2 rounded-full transition duration-200"
                    title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </header>

        <!-- Content Structure for pages -->
        <div class="flex-1">