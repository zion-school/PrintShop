<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 28-May-2025
 * 
 * Login handler for user authentication.
 * Redirect to dashboard.php for regular users and 
 * admin.php for admin users on successful login.
 */

session_start();
include 'config.php';
$username = $_POST['username'];
$password = $_POST['password'];
$valid = false;

if (($handle = fopen($USER_INFO_DB, "r")) !== FALSE) {
    $header = fgetcsv($handle,null,",", "\"", "\\"); // read header
    
    // Map column names to indices for future-proofing
    $col_map = array_flip($header);
    $username_col = $col_map['username'] ?? 1;
    $password_col = $col_map['password'] ?? 2;
    
    while (($data = fgetcsv($handle,null,",", "\"", "\\")) !== FALSE) {
        // Skip rows with insufficient data
        if (count($data) <= max($username_col, $password_col)) continue;
        
        if ($data[$username_col] == $username && $data[$password_col] == $password) {
            $valid = true;
            break;
        }
    }
    fclose($handle);
}

if ($valid) {
    $_SESSION['username'] = $username;
    $_SESSION['is_admin'] = ($username === 'admin');
    header("Location: " . ($_SESSION['is_admin'] ? "admin.php" : "dashboard.php"));
} else {
    echo "Invalid login.";
}
