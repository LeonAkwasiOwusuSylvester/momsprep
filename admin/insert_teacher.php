<?php
session_start();
require_once("../config/db.php");

// Security check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize basic inputs
    $name          = trim($_POST['name']);
    $email         = trim($_POST['email']);
    $phone         = trim($_POST['phone']);
    
    // Sanitize new fields
    $gender        = trim($_POST['gender']);
    $qualification = trim($_POST['qualification']);
    $address       = trim($_POST['address']);
    $hire_date     = trim($_POST['hire_date']);

    // 1. Set up the login credentials
    $default_password = "Teacher123"; 
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    $role = "teacher";

    // 2. Insert the login account into the users table
    $stmt1 = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt1->bind_param("ssss", $name, $email, $hashed_password, $role);
    
    if ($stmt1->execute()) {
        
        // 3. Insert the full profile into the teachers table
        $stmt2 = $conn->prepare("INSERT INTO teachers (name, email, phone, gender, qualification, address, hire_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        // "sssssss" means 7 strings
        $stmt2->bind_param("sssssss", $name, $email, $phone, $gender, $qualification, $address, $hire_date);
        
        if ($stmt2->execute()) {
            // Success! Send admin back to the teachers directory
            header("Location: teachers.php");
            exit();
        } else {
            header("Location: add_teacher.php?error=profile_failed");
            exit();
        }

    } else {
        header("Location: add_teacher.php?error=email_taken");
        exit();
    }
    
} else {
    header("Location: teachers.php");
    exit();
}
?>