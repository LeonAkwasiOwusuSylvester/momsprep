<?php
session_start();
require_once("../config/db.php");

// Security check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['score'])) {
    
    $exam_id = $_POST['exam_id'];
    $class_id = $_POST['class_id'];
    $scores = $_POST['score']; // This is an array: [student_id][subject_id] = score

    // Prepare the check statement to see if a record already exists
    $check_stmt = $conn->prepare("SELECT id FROM results WHERE student_id = ? AND subject_id = ? AND exam_id = ?");
    
    // Prepare the Update statement
    $update_stmt = $conn->prepare("UPDATE results SET score = ? WHERE student_id = ? AND subject_id = ? AND exam_id = ?");
    
    // Prepare the Insert statement
    $insert_stmt = $conn->prepare("INSERT INTO results (student_id, subject_id, exam_id, score) VALUES (?, ?, ?, ?)");

    // Loop through each student
    foreach ($scores as $student_id => $subject_scores) {
        
        // Loop through each subject for that student
        foreach ($subject_scores as $subject_id => $score) {
            
            // Skip if the score is empty (don't save blank fields)
            if ($score === '') continue;

            // Check if record exists
            $check_stmt->bind_param("iii", $student_id, $subject_id, $exam_id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();

            if ($result->num_rows > 0) {
                // UPDATE existing record
                $update_stmt->bind_param("diii", $score, $student_id, $subject_id, $exam_id);
                $update_stmt->execute();
            } else {
                // INSERT new record
                $insert_stmt->bind_param("iiid", $student_id, $subject_id, $exam_id, $score);
                $insert_stmt->execute();
            }
        }
    }

    // Redirect back with a success message
    header("Location: results.php?class_id=$class_id&exam_id=$exam_id&success=1");
    exit();

} else {
    header("Location: results.php");
    exit();
}