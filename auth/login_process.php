<?php
session_start();
require_once "../config/db.php";

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $sql = "SELECT * FROM users WHERE email=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            
            // Core login session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            // Route the user and fetch specific profile data
            if ($user['role'] === 'teacher') {
                
                // Fetch the teacher's real name from the teachers table
                $t_stmt = $conn->prepare("SELECT name FROM teachers WHERE email = ?");
                $t_stmt->bind_param("s", $email);
                $t_stmt->execute();
                $t_res = $t_stmt->get_result()->fetch_assoc();
                
                // Set session name safely
                $_SESSION['teacher_name'] = $t_res['name'] ?? 'Teacher';
                
                header("Location: ../teacher/dashboard.php");
                
            } else {
                // Set a default Admin name (or fetch from DB if you have an admins table)
                $_SESSION['admin_name'] = 'Administrator';
                
                // Fixed the route to point to the admin folder
                header("Location: ../dashboard/dashboard.php");
            }
            exit();

        } else {
            // Wrong password
            header("Location: ../login.php?error=invalid");
            exit();
        }

    } else {
        // User not found
        header("Location: ../login.php?error=invalid");
        exit();
    }
    
} else {
    // If someone tries to access this file directly
    header("Location: ../login.php");
    exit();
}
?>