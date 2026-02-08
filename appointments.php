<?php
require_once 'config/db.php';

// Check auth
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];
$msg = '';

// Handle Update Appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_appointment'])) {
    $appt_id = $_POST['appointment_id'];
    $new_date = $_POST['date'];
    $new_reason = trim($_POST['reason']);
    $new_status = $_POST['status'];

    if ($appt_id && $new_date && $new_reason && $new_status) {
        $sql = "UPDATE appointments SET appointment_date = ?, reason = ?, status = ?";
        $params = [$new_date, $new_reason, $new_status];

        if ($role === 'admin' && isset($_POST['doctor_id'])) {
            $sql .= ", doctor_id = ?";
            $params[] = $_POST['doctor_id'];
        }

        $sql .= " WHERE id = ?";
        $params[] = $appt_id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $msg = "Appointment updated successfully!";
    } else {
        $msg = "Error: Missing required fields for update.";
    }
}

// Fetch necessary data for Booking Form
$doctors = $pdo->query("SELECT d.id, u.full_name, s.name as specialty 
                        FROM doctors d 
                        JOIN users u ON d.user_id = u.id 
                        JOIN specialties s ON d.specialty_id = s.id")->fetchAll();

$patients_list = [];
if ($role === 'admin') {
    // Admin needs to select a patient
    $patients_list = $pdo->query("SELECT id, full_name FROM users WHERE role = 'patient'")->fetchAll();
}

// Handle New Booking (Create)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    // Use extract()
    extract($_POST);
    // Variables: $doctor_id, $date, $reason, $patient_user_id (if admin)

    $reason = trim($reason);

    // Demonstration of explode(): Split date and time just to show usage
    // Input format from datetime-local is usually "YYYY-MM-DDTHH:MM"
    if (isset($date)) {
        $date_parts = explode('T', $date);
        // We could use $date_parts[0] (date) and $date_parts[1] (time) if needed separately
    }

    // Determine Patient ID
    $target_patient_id = null;

    if ($role === 'admin') {
        $target_user_id = $patient_user_id;

        // Ensure patient entry exists (optional if we just use users table, but keeping for consistency if needed later)
        $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$target_user_id]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO patients (user_id) VALUES (?)")->execute([$target_user_id]);
        }
        // Use USER ID for the appointment record to match schema expectation
        $target_patient_id = $target_user_id;

    } else {
        // Logged in as Patient
        // Ensure patient entry exists
        $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$userId]);
        if (!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO patients (user_id) VALUES (?)")->execute([$userId]);
        }
        // Use USER ID for the appointment record to match schema expectation
        $target_patient_id = $userId;
    }

    // Simple validation
    if ($doctor_id && $date && $reason && $target_patient_id) {
        $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, reason) VALUES (:pid, :did, :date, :reason)");
        $stmt->execute(['pid' => $target_patient_id, 'did' => $doctor_id, 'date' => $date, 'reason' => $reason]);
        $msg = "Appointment booked successfully!";
    } else {
        $msg = "Error: Missing required fields.";
    }
}

// Handle Status Updates (Cancel, Confirm, Complete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = $_GET['id'];
    $newStatus = '';

    if ($action === 'cancel') {
        $newStatus = 'cancelled';
    }
    // Delete Action (Admin Only)
    elseif ($role === 'admin' && $action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$id]);
        $msg = "Appointment deleted successfully!";
        // Skip status update if deleted
        $newStatus = null;
    }
    // restrict Confirm/Complete to Doctors only
    elseif ($role === 'doctor') {
        if ($action === 'confirm')
            $newStatus = 'confirmed';
        if ($action === 'complete')
            $newStatus = 'completed';
    }

    if ($newStatus) {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);
        $msg = "Appointment status updated to " . ucfirst($newStatus);
    }
}

// Fetch Appointments (Read)
$sql = "SELECT a.*, u_doc.full_name as doctor_name, s.name as specialty, u_pat.full_name as patient_name 
        FROM appointments a 
        JOIN doctors d ON a.doctor_id = d.id 
        JOIN users u_doc ON d.user_id = u_doc.id 
        JOIN specialties s ON d.specialty_id = s.id
        JOIN users u_pat ON a.patient_id = u_pat.id";

// If patient, only show theirs. If doctor, only theirs.
if ($role == 'patient') {
    $sql .= " WHERE a.patient_id = $userId";
} elseif ($role == 'doctor') {
    $sql .= " WHERE u_doc.id = $userId";
}
// Admin sees all.

$sql .= " ORDER BY a.appointment_date DESC";
$appointments = $pdo->query($sql)->fetchAll();

$pageTitle = 'Appointments';
include 'includes/header.php';
?>

<div class="p-6">
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-2xl font-bold text-gray-800">Appointments Management</h3>
        <?php if ($role == 'patient' || $role === 'admin'): ?>
            <button onclick="document.getElementById('bookingForm').style.display='block'"
                class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition shadow-sm flex items-center">
                <i class="fas fa-plus mr-2"></i> <?php echo ($role === 'admin') ? 'Book for Patient' : 'New Appointment'; ?>
            </button>
        <?php endif; ?>
    </div>

    <?php if ($msg): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm">
            <?php echo $msg; ?>
        </div>
    <?php endif; ?>

    <!-- Booking Form (Hidden by default or shown) -->
    <div id="bookingForm" class="bg-white rounded-xl shadow-lg p-6 mb-8 border border-gray-100 hidden">
        <h3 class="text-xl font-bold text-gray-800 mb-4 pb-2 border-b">
            <?php echo ($role === 'admin') ? 'Admin Booking Portal' : 'Book New Appointment'; ?>
        </h3>
        <form method="POST" class="space-y-4">

            <?php if ($role === 'admin'): ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Patient</label>
                    <select name="patient_user_id"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                        required>
                        <option value="">-- Choose Patient --</option>
                        <?php foreach ($patients_list as $pat): ?>
                            <option value="<?php echo $pat['id']; ?>">
                                <?php echo htmlspecialchars($pat['full_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Doctor</label>
                    <select name="doctor_id"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                        required>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?php echo $d['id']; ?>">
                                <?php echo htmlspecialchars($d['full_name'] . ' (' . $d['specialty'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Date & Time</label>
                    <input type="datetime-local" name="date"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                        required>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Reason</label>
                <textarea name="reason"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-primary outline-none"
                    rows="3" placeholder="Describe symptoms..."></textarea>
            </div>

            <div class="flex items-center space-x-3 pt-2">
                <button type="submit" name="book_appointment"
                    class="bg-primary text-white font-semibold px-6 py-2 rounded-lg hover:bg-indigo-700 transition shadow-sm">Confirm
                    Booking</button>
                <button type="button"
                    class="bg-gray-100 text-gray-700 font-semibold px-6 py-2 rounded-lg hover:bg-gray-200 transition"
                    onclick="document.getElementById('bookingForm').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>

    <!-- List -->
    <div class="bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr
                        class="bg-gray-50/50 border-b border-gray-100 text-gray-400 text-xs font-bold uppercase tracking-wider">
                        <th class="px-6 py-5 font-bold">Patient</th>
                        <th class="px-6 py-5 font-bold">Doctor</th>
                        <th class="px-6 py-5 font-bold">Specialty</th>
                        <th class="px-6 py-5 font-bold">Date</th>
                        <th class="px-6 py-5 font-bold">Reason</th>
                        <th class="px-6 py-5 font-bold">Status</th>
                        <th class="px-6 py-5 font-bold text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (count($appointments) > 0): ?>
                        <?php foreach ($appointments as $app): ?>
                            <tr class="hover:bg-gray-50/80 transition duration-150 group">
                                <td class="px-6 py-4">
                                    <span
                                        class="text-gray-700 font-semibold group-hover:text-primary transition"><?php echo htmlspecialchars($app['patient_name']); ?></span>
                                </td>
                                <td class="px-6 py-4 text-gray-600 font-medium">
                                    <?php echo htmlspecialchars($app['doctor_name']); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="bg-blue-50 text-blue-600 px-2.5 py-1 rounded-md text-xs font-semibold border border-blue-100">
                                        <?php echo htmlspecialchars($app['specialty']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-gray-500 text-xs font-mono tracking-tight">
                                    <?php echo date('M d, Y H:i', strtotime($app['appointment_date'])); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-gray-500 text-sm block max-w-xs truncate"
                                        title="<?php echo htmlspecialchars($app['reason']); ?>">
                                        <?php echo htmlspecialchars($app['reason']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <?php
                                    $statusClass = 'bg-gray-100 text-gray-600';
                                    if (strtolower($app['status']) == 'pending')
                                        $statusClass = 'bg-amber-100 text-amber-700';
                                    if (strtolower($app['status']) == 'confirmed')
                                        $statusClass = 'bg-emerald-100 text-emerald-700';
                                    if (strtolower($app['status']) == 'cancelled')
                                        $statusClass = 'bg-red-100 text-red-700';
                                    if (strtolower($app['status']) == 'completed')
                                        $statusClass = 'bg-blue-100 text-blue-700';
                                    ?>
                                    <span
                                        class="<?php echo $statusClass; ?> px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wide shadow-sm">
                                        <?php echo ucfirst($app['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end space-x-3">
                                        <?php if ($role === 'admin'): ?>
                                            <button onclick='openEditAPModal(<?php echo json_encode($app); ?>)'
                                                class="text-blue-500 hover:text-blue-700 transition" title="Edit Appointment">
                                                <i class="fas fa-edit text-lg"></i>
                                            </button>
                                            <a href="?action=delete&id=<?php echo $app['id']; ?>"
                                                onclick="return confirm('Are you sure you want to delete this appointment permanently?');"
                                                class="text-gray-400 hover:text-red-500 transition tooltip ml-2"
                                                title="Delete Appointment">
                                                <i class="fas fa-trash-alt text-lg"></i>
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($app['status'] == 'pending'): ?>
                                            <!-- Cancel Action -->
                                            <a href="?action=cancel&id=<?php echo $app['id']; ?>"
                                                class="text-gray-400 hover:text-red-500 transition tooltip"
                                                title="Cancel Appointment">
                                                <i class="fas fa-times-circle text-lg"></i>
                                            </a>

                                            <!-- Confirm Action (Doctors ONLY) -->
                                            <?php if ($role === 'doctor'): ?>
                                                <a href="?action=confirm&id=<?php echo $app['id']; ?>"
                                                    class="text-gray-400 hover:text-green-500 transition tooltip"
                                                    title="Confirm Appointment">
                                                    <i class="fas fa-check-circle text-lg"></i>
                                                </a>
                                            <?php endif; ?>

                                        <?php elseif ($app['status'] == 'confirmed'): ?>
                                            <!-- Complete Action (Doctors ONLY) -->
                                            <?php if ($role === 'doctor'): ?>
                                                <a href="?action=complete&id=<?php echo $app['id']; ?>"
                                                    class="text-blue-500 hover:text-blue-700 text-xs font-bold uppercase border border-blue-200 hover:border-blue-500 px-3 py-1 rounded-full transition">
                                                    Complete
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-300 text-xs"><i class="fas fa-minus"></i></span>
                                            <?php endif; ?>

                                        <?php else: ?>
                                            <span class="text-gray-300 text-xs"><i class="fas fa-minus"></i></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="px-6 py-16 text-center text-gray-400">
                                <div
                                    class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4">
                                    <i class="far fa-calendar text-2xl text-gray-300"></i>
                                </div>
                                <p class="text-lg font-medium text-gray-500">No appointments found</p>
                                <p class="text-sm mt-1">Get started by booking a new appointment above.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Appointment Modal -->
<div id="editAPModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Edit Appointment</h3>
            <form method="POST" class="mt-2 text-left">
                <input type="hidden" name="appointment_id" id="edit_appt_id">

                <?php if ($role === 'admin'): ?>
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Doctor</label>
                        <select name="doctor_id" id="edit_doctor_id"
                            class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            <?php foreach ($doctors as $d): ?>
                                <option value="<?php echo $d['id']; ?>">
                                    <?php echo htmlspecialchars($d['full_name'] . ' (' . $d['specialty'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Date & Time</label>
                    <input type="datetime-local" name="date" id="edit_date"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                        required>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Reason</label>
                    <textarea name="reason" id="edit_reason" rows="3"
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                        required></textarea>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                    <select name="status" id="edit_status"
                        class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="items-center px-4 py-3">
                    <button type="submit" name="update_appointment"
                        class="px-4 py-2 bg-blue-500 text-white text-base font-medium rounded-md w-full shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">
                        Update Appointment
                    </button>
                    <button type="button" onclick="document.getElementById('editAPModal').classList.add('hidden')"
                        class="mt-3 px-4 py-2 bg-gray-300 text-gray-700 text-base font-medium rounded-md w-full shadow-sm hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-300">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openEditAPModal(appt) {
        document.getElementById('edit_appt_id').value = appt.id;
        document.getElementById('edit_reason').value = appt.reason;
        document.getElementById('edit_status').value = appt.status;

        // Format date for datetime-local (YYYY-MM-DDTHH:MM)
        // appt.appointment_date is "YYYY-MM-DD HH:MM:SS"
        let dt = appt.appointment_date.replace(' ', 'T').substring(0, 16);
        document.getElementById('edit_date').value = dt;

        <?php if ($role === 'admin'): ?>
            if (document.getElementById('edit_doctor_id')) {
                document.getElementById('edit_doctor_id').value = appt.doctor_id;
            }
        <?php endif; ?>

        document.getElementById('editAPModal').classList.remove('hidden');
    }
</script>

<?php include 'includes/footer.php'; ?>