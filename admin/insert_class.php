<?php

require_once("../config/db.php");

$class = $_POST['class_name'];

$sql = "INSERT INTO classes (class_name) VALUES (?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s",$class);
$stmt->execute();

header("Location: classes.php");