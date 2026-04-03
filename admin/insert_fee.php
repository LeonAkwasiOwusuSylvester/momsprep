<?php
session_start();
require_once("../config/db.php");

// Only process the form if it was submitted via POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Grab the data from the form
    $student_id = $_POST['student_id'];
    $amount = $_POST['amount'];
    $payment_status = $_POST['payment_status'];
    $payment_date = $_POST['payment_date'];

    // Prepare the SQL statement to insert the data safely
    $stmt = $conn->prepare("INSERT INTO fees (student_id, amount, payment_status, payment_date) VALUES (?, ?, ?, ?)");
    
    // 'i' for integer (student_id), 'd' for double/decimal (amount), 's' for strings (status and date)
    $stmt->bind_param("idss", $student_id, $amount, $payment_status, $payment_date);
    
    if ($stmt->execute()) {
        // Success: send them back to the fees page
        header("Location: fees.php");
        exit();
    } else {
        // Fail: send them back to the form
        header("Location: add_fee.php?error=failed");
        exit();
    }
    
} else {
    // If someone tries to load this file directly, send them away
    header("Location: fees.php");
    exit();
}
?>