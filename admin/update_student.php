<?php

require_once("../config/db.php");

$id = $_POST['id'];
$first_name = $_POST['first_name'];
$last_name = $_POST['last_name'];

$stmt = $conn->prepare("UPDATE students SET first_name=?, last_name=? WHERE id=?");

$stmt->bind_param("ssi",$first_name,$last_name,$id);

$stmt->execute();

header("Location: students.php");