<?php
session_start();
require_once("../config/db.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $class_id = $_POST['class_id'];
    $date = $_POST['date'];
    $statuses = $_POST['status'];
    
    // Determine where to redirect (default to teacher page if not specified)
    $redirect = $_POST['redirect_to'] ?? 'attendance.php';

    foreach ($statuses as $student_id => $status) {
        $check = $conn->prepare("SELECT id FROM student_attendance WHERE student_id = ? AND date = ?");
        $check->bind_param("is", $student_id, $date);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE student_attendance SET status = ? WHERE student_id = ? AND date = ?");
            $stmt->bind_param("sis", $status, $student_id, $date);
        } else {
            $stmt = $conn->prepare("INSERT INTO student_attendance (student_id, class_id, status, date) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiss", $student_id, $class_id, $status, $date);
        }
        $stmt->execute();
    }

    // Redirect back to the source page with success message
    header("Location: $redirect?class_id=$class_id&date=$date&success=1");
    exit();
}