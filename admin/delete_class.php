<?php

require_once("../config/db.php");

$id = $_GET['id'];

$stmt = $conn->prepare("DELETE FROM classes WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();

header("Location: classes.php");