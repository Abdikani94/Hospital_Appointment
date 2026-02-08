<?php
require_once 'config/db.php';

// Access Control
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('index.php'); // Not authorized
}

// Logic for CSV Export
if (isset($_POST['export_csv'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="appointments_report.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Doctor', 'Patient ID', 'Date', 'Status', 'Reason'));

    $rows = $pdo->query("SELECT a.id, u.full_name as doctor_name, a.patient_id, a.appointment_date, a.status, a.reason 
                         FROM appointments a JOIN doctors d ON a.doctor_id = d.id JOIN users u ON d.user_id = u.id");

    while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

$pageTitle = 'Reports';
include 'includes/header.php';
?>

<div class="p-8">
    <div class="max-w-5xl mx-auto">
        <div class="mb-10 text-center">
            <h2 class="text-3xl font-extrabold text-gray-800">System Reports</h2>
            <p class="text-gray-500 mt-2">Generate and download detailed reports of hospital activities.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- CSV Export Card -->
            <div
                class="bg-white p-8 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 hover:shadow-[0_20px_40px_rgb(0,0,0,0.08)] transition duration-300 relative overflow-hidden group">
                <div
                    class="absolute top-0 right-0 p-8 w-32 h-32 bg-green-50 rounded-bl-[100px] -mr-4 -mt-4 transition group-hover:bg-green-100">
                </div>

                <div class="relative z-10">
                    <div
                        class="w-14 h-14 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-green-200 mb-6">
                        <i class="fas fa-file-csv text-2xl"></i>
                    </div>

                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Appointments Data</h3>
                    <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                        Export all appointment records into a CSV format. Includes doctor details, patient info,
                        statuses, and logs.
                    </p>

                    <form method="POST">
                        <button type="submit" name="export_csv"
                            class="w-full bg-gray-900 text-white font-semibold py-3.5 rounded-xl hover:bg-green-600 hover:shadow-lg hover:shadow-green-200 transition-all duration-300 flex items-center justify-center group-hover:translate-y-[-2px]">
                            <i class="fas fa-download mr-2"></i> Download CSV Report
                        </button>
                    </form>
                </div>
            </div>

            <!-- Future Report Placeholder -->
            <div
                class="bg-white p-8 rounded-3xl shadow-sm border border-gray-100 transition opacity-70 hover:opacity-100 relative overflow-hidden">
                <div class="absolute top-0 right-0 p-8 w-32 h-32 bg-gray-50 rounded-bl-[100px] -mr-4 -mt-4"></div>

                <div class="relative z-10 grayscale hover:grayscale-0 transition duration-500">
                    <div
                        class="w-14 h-14 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-blue-200 mb-6">
                        <i class="fas fa-chart-pie text-2xl"></i>
                    </div>

                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Usage Analytics</h3>
                    <p class="text-gray-500 text-sm mb-6 leading-relaxed">
                        Visual analytics showing growth, appointment trends, and doctor performance metrics over time.
                    </p>

                    <button disabled
                        class="w-full bg-gray-100 text-gray-400 font-semibold py-3.5 rounded-xl cursor-not-allowed flex items-center justify-center border border-gray-200">
                        <i class="fas fa-lock mr-2"></i> Feature Coming Soon
                    </button>
                </div>
            </div>
        </div>

        <!-- Report Data Table -->
        <div
            class="mt-12 bg-white rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-gray-100 overflow-hidden">
            <div class="px-8 py-6 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-xl font-bold text-gray-800">Detailed Appointment Report</h3>
                <span class="text-sm text-gray-500">Showing all records</span>
            </div>

            <?php
            // Fetch data for display
            $report_data = $pdo->query("SELECT a.id, u_doc.full_name as doctor_name, u_pat.full_name as patient_name, a.appointment_date, a.status, a.reason 
                                      FROM appointments a 
                                      JOIN doctors d ON a.doctor_id = d.id 
                                      JOIN users u_doc ON d.user_id = u_doc.id 
                                      JOIN users u_pat ON a.patient_id = u_pat.id
                                      ORDER BY a.appointment_date DESC")->fetchAll();
            ?>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr
                            class="bg-gray-50/50 border-b border-gray-100 text-gray-500 text-xs font-bold uppercase tracking-wider">
                            <th class="px-6 py-5 font-bold text-gray-400">ID</th>
                            <th class="px-6 py-5 font-bold text-gray-400">Date</th>
                            <th class="px-6 py-5 font-bold text-gray-400">Doctor</th>
                            <th class="px-6 py-5 font-bold text-gray-400">Patient</th>
                            <th class="px-6 py-5 font-bold text-gray-400">Reason</th>
                            <th class="px-6 py-5 font-bold text-gray-400">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php if (count($report_data) > 0): ?>
                            <?php foreach ($report_data as $row): ?>
                                <tr class="hover:bg-gray-50/80 transition duration-150">
                                    <td class="px-6 py-4 text-gray-400 font-mono text-xs">#<?php echo $row['id']; ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo date('M d, Y H:i', strtotime($row['appointment_date'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-800">
                                        <?php echo htmlspecialchars($row['doctor_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($row['patient_name']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate"
                                        title="<?php echo htmlspecialchars($row['reason']); ?>">
                                        <?php echo htmlspecialchars($row['reason']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php
                                        $statusClass = 'bg-gray-100 text-gray-600';
                                        if (strtolower($row['status']) == 'pending')
                                            $statusClass = 'bg-amber-100 text-amber-700';
                                        if (strtolower($row['status']) == 'confirmed')
                                            $statusClass = 'bg-emerald-100 text-emerald-700';
                                        if (strtolower($row['status']) == 'cancelled')
                                            $statusClass = 'bg-red-100 text-red-700';
                                        if (strtolower($row['status']) == 'completed')
                                            $statusClass = 'bg-blue-100 text-blue-700';
                                        ?>
                                        <span
                                            class="<?php echo $statusClass; ?> px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wide">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-400">No records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>