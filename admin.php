<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 28-May-2025
 * 
 * Admin console for managing all uploaded files, viewing costs & payment statuses.
 */

include 'config.php';
session_start();
if (!isset($_SESSION['username']) || !$_SESSION['is_admin']) {
    die("Unauthorized");
}

function get_uploaded_files($filter, $username_filter = null) {
    global $UPLOAD_DIR;
    $base = "$UPLOAD_DIR";
    $files = [];
    $now = new DateTimeImmutable();
    $today = $now->format("Y-m-d");
    $week_start = $now->modify('monday this week')->setTime(0, 0, 0);
    $week_end = $week_start->modify('+6 days')->setTime(23, 59, 59);
    $month_start = $now->modify('first day of this month')->setTime(0, 0, 0);
    $month_end = $now->modify('last day of this month')->setTime(23, 59, 59);

    $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base));
    foreach ($rii as $file) {
        if ($file->isDir()) continue;

        $rel_path = $file->getPathname();
        $meta = parse_file_metadata($rel_path);
        if (!$meta) continue;

        $date = $meta['datetime'];
        $include = match ($filter) {
            "today" => $date->format("Y-m-d") === $today,
            "week"  => $date >= $week_start && $date <= $week_end,
            "month" => $date >= $month_start && $date <= $month_end,
            default => true
        };

        // Apply username filter if provided
        if ($username_filter && $meta['username'] !== $username_filter) {
            $include = false;
        }

        if ($include) {
            $files[] = array_merge($meta, ['path' => $rel_path]);
        }
    }

    return $files;
}

function parse_file_metadata($path) {
    // Match: /YYYY/MM/(username)_(YYYYMMDD)_(HHMMSS)_(Day)_(filename.ext)
    if (preg_match('#/\d{4}/\d{2}/(.+?)_(\d{8})_(\d{6})_([a-zA-Z]+)_(.+)$#', $path, $m)) {
        $username = $m[1];
        $date_str = $m[2];
        $time_str = $m[3];
        $filename = $m[5];
        $datetime = DateTime::createFromFormat("YmdHis", $date_str . $time_str);
        return [
            'datetime' => $datetime,
            'date_str' => $datetime->format("d-m-Y, h:i:s A"),
            'username' => $username,
            'filename' => $filename,
            'log_key' => $username . '_' . $date_str . '_' . $time_str . '_' . $filename
        ];
    }
    return null;
}

function load_cost_map($username) {
    $map = [];
    global $UPLOAD_LOG_DIR;
    if (!file_exists("$UPLOAD_LOG_DIR/$username.csv")) return $map;

    $f = fopen("$UPLOAD_LOG_DIR/$username.csv", 'r');
    fgetcsv($f,null,",", "\"", "\\"); // skip header
    while (($row = fgetcsv($f,null,",", "\"", "\\")) !== false) {
        if (count($row) < 6) continue; // Make sure we have enough columns
        [$date, $storedFilename, $size, $notes, $cost, $payment_status] = $row;
        // Use the stored filename as the key, ensure it's unique
        $map[$storedFilename] = [
            'cost' => floatval($cost), // Convert cost to float
            'payment_status' => $payment_status, // Store payment status
            'notes' => $notes
        ];
    }
    fclose($f);
    return $map;
}

function get_all_usernames() {
    $usernames = [];
    global $UPLOAD_LOG_DIR;

    $files = glob("$UPLOAD_LOG_DIR/*.csv");
    foreach ($files as $file) {
        $username = basename($file, '.csv');
        $usernames[] = $username;
    }
    return array_unique($usernames);
}

$filter = $_GET['filter'] ?? 'all';
$username_filter = $_GET['user'] ?? null;

$usernames = get_all_usernames();
sort($usernames);
$files = get_uploaded_files($filter, $username_filter);
$cost_map = load_cost_map($username_filter ?: $_SESSION['username']);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Console</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<p><a href="logout.php">Logout</a></p>
<h1> <?= $PRINT_SHOP_NAME ?> </h1>
<h2>📂 Uploaded Files <?= $username_filter ? " by " . htmlspecialchars($username_filter) : "" ?> (<?= ucfirst($filter) ?>)</h2>

<?php
// Generate filter links that keep the username if selected
$baseLink = function($f) use ($username_filter) {
    $query = ['filter' => $f];
    if ($username_filter) $query['user'] = $username_filter;
    return '?' . http_build_query($query);
};
?>

<a href="<?= $baseLink('today') ?>">Today</a> |
<a href="<?= $baseLink('week') ?>">This Week</a> |
<a href="<?= $baseLink('month') ?>">This Month</a> |
<a href="<?= $baseLink('all') ?>">All</a> |
<a href="dashboard.php">User Dashboard</a>
<br><br>

<!-- Username filter dropdown -->
<form method="get" id="userFilterForm">
    <label for="user">Filter by Username:</label>
    <select name="user" id="user" onchange="document.getElementById('userFilterForm').submit();">
        <option value="">-- All Users --</option>
        <?php foreach ($usernames as $u): ?>
            <option value="<?= htmlspecialchars($u) ?>" <?= ($username_filter === $u) ? 'selected' : '' ?>>
                <?= htmlspecialchars($u) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
</form>
<br>

<table border="1" cellpadding="5">
<tr>
    <th>Date & Time</th>
    <th>User</th>
    <th>File Name</th>
    <th>Notes</th>
    <th>Cost (<?php echo $CURRENCY_SYMBOL ?>)</th>
    <th>Payment Status</th> <!-- New column for payment status -->
</tr>
<?php foreach ($files as $f):
    $storedName = basename($f['path']); // e.g., "john_20250528_161928_Wednesday_image1.jpeg"
    $cost_info = $cost_map[$storedName] ?? ['cost' => 'N/A', 'payment_status' => 'N/A', 'notes' => ''];
    $cost = $cost_info['cost'];
    $payment_status = $cost_info['payment_status'];
    $notes = $cost_info['notes'];
?>
<tr>
    <td><?= htmlspecialchars($f['date_str']) ?></td>
    <td><?= htmlspecialchars($f['username']) ?></td>
    <td>
        <a href="<?= htmlspecialchars($f['path']) ?>" target="_blank">
        <?= htmlspecialchars($f['filename']) /* original filename */ ?>
        </a>
    </td>
    <td><?= htmlspecialchars($notes) ?></td>
    <td><?= is_numeric($cost) ? number_format($cost, 2) : $cost ?></td>
    <td><?= htmlspecialchars($payment_status) ?></td>
</tr>
<?php endforeach; ?>
</table>
</body>
</html>
