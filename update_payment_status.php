<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 19-July-2025
 * 
 * Update payment status for user-uploaded files.
 */

header("Access-Control-Allow-Origin: *");
session_start();
include "config.php";

$username = $_SESSION['username'] ?? '';
if (!$username) {
    die("Unauthorized access");
}

// Get POST parameters
$targetFile = $_POST['file'] ?? '';
$newStatus = $_POST['status'] ?? '';

echo "Something here";

if (empty($targetFile) || empty($newStatus)) {
    die("Missing 'file' or 'status' POST parameters.");
}

// Check if file exists
if (!file_exists("$UPLOAD_LOG_DIR/$username.csv")) {
    die("CSV file not found.");
}

// Read all rows into memory
$rows = [];
$updated = false;

$handle = fopen("$UPLOAD_LOG_DIR/$username.csv", 'r');
if (!$handle) {
    die("Unable to open CSV file.");
}

while (($row = fgetcsv($handle,null,",", "\"", "\\")) !== false) {
    // Skip malformed rows (less than 6 columns)
    if (count($row) < 6) {
        $rows[] = $row;
        continue;
    }

    // Match by filename (index 2), using trim to avoid hidden whitespace issues
    if (isset($row[1]) && trim($row[1]) === trim($targetFile)) {
        $row[5] = trim($newStatus); // Update payment status (index 5)
        $updated = true;
    }
    $rows[] = $row;
}

fclose($handle);

// If no row was updated, exit with message
if (!$updated) {
    die("No matching record found for file: $targetFile");
}

// Write updated content back to the same CSV
$handle = fopen("$UPLOAD_LOG_DIR/$username.csv", 'w');
if (!$handle) {
    die("Unable to open file for writing.");
}

foreach ($rows as $row) {
    fputcsv($handle, $row, ',', '"', '\\');
}
fclose($handle);

echo "Payment status updated for file: $targetFile";
?>
