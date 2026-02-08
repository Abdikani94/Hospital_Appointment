<?php
require_once 'config/db.php';

// Check if admin
if (!isLoggedIn() || $_SESSION['role'] !== 'admin') {
    redirect('index.php');
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Prevent deleting self
    if ($id == $_SESSION['user_id']) {
        die("You cannot delete yourself.");
    }

    try {
        $pdo->beginTransaction();

        // 1. Cleanup Appointments (Doctor side)
        // Get doctor_id if exists
        $stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();
        if ($doc) {
            $stmt = $pdo->prepare("DELETE FROM appointments WHERE doctor_id = ?");
            $stmt->execute([$doc['id']]);
        }

        // 2. Cleanup Appointments (Patient side)
        // Delete appointments where patient_id matches user_id (New Fix)
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE patient_id = ?");
        $stmt->execute([$id]);

        // Delete appointments where patient_id matches patients.id (Old Data/Architecture)
        $stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
        $stmt->execute([$id]);
        $pat = $stmt->fetch();
        if ($pat) {
            $stmt = $pdo->prepare("DELETE FROM appointments WHERE patient_id = ?");
            $stmt->execute([$pat['id']]);
        }

        // 3. Delete User
        // Cascading deletes in DB should handle patients/doctors tables if set up, 
        // but appointments didn't have cascade.
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();
        redirect('admin_users.php');

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error deleting user: " . $e->getMessage());
    }
} else {
    redirect('admin_users.php');
}
