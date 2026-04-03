<?php
session_start();
require_once("../config/db.php");

// Ensure only admins can perform this action
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Retrieve text inputs
    $student_id   = $_POST['student_id'] ?? '';
    $class_id     = $_POST['class_id'] ?? 0;
    $first_name   = $_POST['first_name'] ?? '';
    $last_name    = $_POST['last_name'] ?? '';
    $gender       = $_POST['gender'] ?? '';
    $dob          = $_POST['dob'] ?? '';
    $parent_name  = $_POST['parent_name'] ?? '';
    $parent_phone = $_POST['parent_phone'] ?? '';
    $address      = $_POST['address'] ?? '';

    // 2. Handle Profile Picture Upload
    $profile_pic = 'default_student.png'; // Default fallback

    if (isset($_FILES['student_image']) && $_FILES['student_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/student_pics/';
        
        // Create the directory if it doesn't exist yet
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_info = pathinfo($_FILES['student_image']['name']);
        $file_ext  = strtolower($file_info['extension']);
        
        // Validate file type
        $allowed_exts = ['jpg', 'jpeg', 'png'];
        if (in_array($file_ext, $allowed_exts)) {
            // Generate a unique filename (e.g. mp_std_1712345678_4821.jpg)
            $new_filename = 'mp_std_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
            $target_file  = $upload_dir . $new_filename;

            // Move the file from temp storage to our uploads folder
            if (move_uploaded_file($_FILES['student_image']['tmp_name'], $target_file)) {
                $profile_pic = $new_filename;
            }
        }
    }

    // 3. Insert into Database
    $sql = "INSERT INTO students 
            (student_id, first_name, last_name, gender, date_of_birth, class_id, parent_name, parent_phone, address, profile_pic)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    // Bind parameters (s = string, i = integer)
    // Order: 9 strings, 1 integer for class_id, 4 strings -> sssssissss
    $stmt->bind_param("sssssissss",
        $student_id,
        $first_name,
        $last_name,
        $gender,
        $dob,
        $class_id,
        $parent_name,
        $parent_phone,
        $address,
        $profile_pic
    );

    if ($stmt->execute()) {
        // Redirect back to the directory on success
        header("Location: students.php");
        exit();
    } else {
        // Handle error gracefully
        echo "Error inserting record: " . $conn->error;
    }
    
    $stmt->close();
}
$conn->close();
?>