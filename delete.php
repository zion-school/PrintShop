<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 20-July-2025
 * 
 * File deletion handler for user-uploaded files.
 * Only allows deletion of files with 'Pending' payment status.
 */

session_start();
include 'config.php';

if (!isset($_SESSION['username']) || !isset($_GET['file'])) {
    header("Location: dashboard.php");
    exit;
}

$username = $_SESSION['username'];
$fileToDelete = $_GET['file'];
$log_file = "$UPLOAD_LOG_DIR/$username.csv";
$found = false;
$new_entries = [];

// Read and filter entries
if (file_exists($log_file) && ($f = fopen($log_file, 'r')) !== false) {
    $header = fgetcsv($f,null,",", "\"", "\\");
    while (($row = fgetcsv($f,null,",", "\"", "\\")) !== false) {
        if ($row[1] === $fileToDelete && $row[5] === 'Pending') {
            // Try to delete the file
            $filePath = glob("$UPLOAD_DIR/*/*/" . $fileToDelete)[0] ?? null;
            if ($filePath && file_exists($filePath)) {
                unlink($filePath);
            }
            $found = true;
            continue; // skip this row (delete it)
        }
        $new_entries[] = $row;
    }
    fclose($f);

    // Write updated data back to the same file
    if (($f = fopen($log_file, 'w')) !== false) {
        fputcsv($f, $header, ',', '"', '\\');
        foreach ($new_entries as $entry) {
            fputcsv($f, $entry, ',', '"', '\\'); // Fix
        }
        fclose($f);
    }
}

header("Location: dashboard.php?deleted=" . ($found ? "1" : "0"));
exit;
