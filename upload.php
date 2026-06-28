<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 28-May-2025
 * 
 * File upload handler
 */
include 'config.php';
session_start();
if (!isset($_SESSION['username'])) die("Unauthorized");

$username = $_SESSION['username'];
$original_name = basename($_FILES["printfile"]["name"]);
$ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
$allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

if (!in_array($ext, $allowed)) {
    die("File type not supported.");
}

date_default_timezone_set('Asia/Kolkata');
$date = new DateTime();
$year = $date->format("Y");
$month = $date->format("m");
$day = $date->format("d");
$full_date = $date->format("Ymd_His");
$dayname = $date->format("l");

$target_dir = "$UPLOAD_DIR/$year/$month/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

$clean_name = preg_replace('/[^A-Za-z0-9_.-]/', '_', $original_name);
$dated_filename = "{$username}_{$full_date}_{$dayname}_$clean_name";
$target_file = $target_dir . $dated_filename;

if (move_uploaded_file($_FILES["printfile"]["tmp_name"], $target_file)) {
    header("Location: estimate_ink.php?file=" . urlencode($target_file));
    exit;
} else {
    echo "Upload failed.";
}
