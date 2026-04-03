<?php
session_start();
require_once("../config/db.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_SESSION['role'] === 'admin') {
    $date = $_POST['date'];
    $statuses = $_POST['status']; // Array of teacher_id => status

    foreach ($statuses as $teacher_id => $status) {
        // Check if record exists
        $check = $conn->prepare("SELECT id FROM teacher_attendance WHERE teacher_id = ? AND date = ?");
        $check->bind_param("is", $teacher_id, $date);
        $check->execute();
        $res = $check->get_result();

        if ($res->num_rows > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE teacher_attendance SET status = ? WHERE teacher_id = ? AND date = ?");
            $stmt->bind_param("sis", $status, $teacher_id, $date);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO teacher_attendance (teacher_id, status, date) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $teacher_id, $status, $date);
        }
        $stmt->execute();
    }

    header("Location: attendance.php?date=$date&success=1");
    exit();
}