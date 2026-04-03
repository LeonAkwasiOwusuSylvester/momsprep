<?php
session_start();
require_once("../config/db.php");

// Only process if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Grab the IDs from the dropdown menus
    $teacher_id = $_POST['teacher_id'];
    $class_id = $_POST['class_id'];
    $subject_id = $_POST['subject_id'];

    // Make sure nothing was left blank
    if (empty($teacher_id) || empty($class_id) || empty($subject_id)) {
        header("Location: assign_teacher.php?error=empty");
        exit();
    }

    // Check if this assignment already exists
    $check_stmt = $conn->prepare("SELECT id FROM teacher_assignments WHERE teacher_id = ? AND class_id = ? AND subject_id = ?");
    $check_stmt->bind_param("iii", $teacher_id, $class_id, $subject_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows > 0) {
        // It already exists, send them back with an error
        header("Location: assign_teacher.php?error=duplicate");
        exit();
    }

    // If it is a new assignment, save it
    $stmt = $conn->prepare("INSERT INTO teacher_assignments (teacher_id, class_id, subject_id) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $teacher_id, $class_id, $subject_id);
    
    if ($stmt->execute()) {
        header("Location: assign_teacher.php?success=1");
        exit();
    } else {
        header("Location: assign_teacher.php?error=failed");
        exit();
    }
    
} else {
    // Kick out anyone trying to load this file directly
    header("Location: assign_teacher.php");
    exit();
}
?>