<?php
session_start();
require_once("../config/db.php");

// Security check: Only allow admins
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Sanitize and collect inputs
    $teacher_id    = intval($_POST['teacher_id']);
    $old_email     = trim($_POST['old_email']);
    
    $name          = trim($_POST['name']);
    $email         = trim($_POST['email']);
    $phone         = trim($_POST['phone']);
    $gender        = trim($_POST['gender']);
    $qualification = trim($_POST['qualification']);
    $address       = trim($_POST['address']);
    $hire_date     = trim($_POST['hire_date']);

    // 2. Check if the admin is changing the email to one that already exists
    if ($email !== $old_email) {
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            // Email is already taken by another user
            header("Location: edit_teacher.php?id=" . $teacher_id . "&error=email_taken");
            exit();
        }
    }

    // 3. Begin Database Transaction (to ensure both tables update safely)
    $conn->begin_transaction();

    try {
        // Update the login credentials in the `users` table
        $stmt1 = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE email = ? AND role = 'teacher'");
        $stmt1->bind_param("sss", $name, $email, $old_email);
        $stmt1->execute();

        // Update the full profile in the `teachers` table
        $stmt2 = $conn->prepare("UPDATE teachers SET name = ?, email = ?, phone = ?, gender = ?, qualification = ?, address = ?, hire_date = ? WHERE id = ?");
        $stmt2->bind_param("sssssssi", $name, $email, $phone, $gender, $qualification, $address, $hire_date, $teacher_id);
        $stmt2->execute();

        // Commit the changes
        $conn->commit();

        // Success! Send admin back to the directory
        header("Location: teachers.php?msg=updated");
        exit();

    } catch (Exception $e) {
        // If anything fails, roll back the changes
        $conn->rollback();
        header("Location: edit_teacher.php?id=" . $teacher_id . "&error=update_failed");
        exit();
    }
    
} else {
    // If someone tries to access this file directly without submitting the form
    header("Location: teachers.php");
    exit();
}
?>