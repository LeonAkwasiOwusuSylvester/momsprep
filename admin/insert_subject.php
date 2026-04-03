<?php

require_once("../config/db.php");

$subject = $_POST['subject_name'];

$stmt = $conn->prepare("INSERT INTO subjects (subject_name) VALUES (?)");

$stmt->bind_param("s",$subject);

$stmt->execute();

header("Location: subjects.php");