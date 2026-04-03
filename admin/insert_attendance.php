<?php
require_once("../config/db.php");

$class_id = $_POST['class_id'];
$date = $_POST['date'];
$statuses = $_POST['status']; // array: student_id => Present/Absent

foreach($statuses as $student_id => $status){
    // Check if record exists
    $stmt = $conn->prepare("SELECT id FROM attendance WHERE student_id=? AND date=?");
    $stmt->bind_param("is",$student_id,$date);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    
    if($res){
        $stmt = $conn->prepare("UPDATE attendance SET status=? WHERE id=?");
        $stmt->bind_param("si",$status,$res['id']);
        $stmt->execute();
    }else{
        $stmt = $conn->prepare("INSERT INTO attendance (student_id,class_id,date,status) VALUES (?,?,?,?)");
        $stmt->bind_param("iiss",$student_id,$class_id,$date,$status);
        $stmt->execute();
    }
}

header("Location: attendance.php?class_id=$class_id&date=$date");