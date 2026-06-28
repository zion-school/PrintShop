<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 28-May-2025
 * 
 * Show user dashboard with list of uploaded files, costs, and payment statuses.
 */

session_start();
include 'config.php';
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit;
}
$username = $_SESSION['username'];
$log_file = "$UPLOAD_LOG_DIR/$username.csv";
$entries = [];

// Load only this user's entries
if (file_exists($log_file)) {
    if (($f = fopen($log_file, "r")) !== false) {
        fgetcsv($f,null,",", "\"", "\\"); // skip header
        while (($row = fgetcsv($f,null,",", "\"", "\\")) !== false) {
            // row: [ time, storedFilename, size, cost, payment_status ]
            $entries[] = [
                'time'           => $row[0],
                'storedFilename' => $row[1],
                'size'           => $row[2],
                'notes'          => $row[3],
                'cost'           => $row[4],
                'payment_status' => $row[5],  // Add payment_status
            ];
        }
        fclose($f);
    }
} else {
    // If no log file exists, create an empty one
    file_put_contents($log_file, "time,storedFilename,size,notes,cost,payment_status\n");
}

// Helper to strip prefix and get original filename
function originalFilename($stored) {
    if (preg_match('/^[^_]+_\d{8}_\d{6}_[A-Za-z]+_(.+)$/', $stored, $m)) {
        return $m[1];
    }
    return $stored;
}

// Helper to find the uploaded file's path
function findFilePath($stored) {
    // uploads/YYYY/MM/{stored}
    $parts = glob("uploads/*/*/" . $stored, GLOB_NOSORT);
    return $parts[0] ?? '#';
}

function get_fullname($username)
{
    $fullname = "";
    global $USER_INFO_DB;
    if (($handle = fopen($USER_INFO_DB, "r")) !== false) {
        $header = fgetcsv($handle,null,",", "\"", "\\"); // read header
        
        // Map column names to indices for future-proofing
        $col_map = array_flip($header);
        $name_col = $col_map['name'] ?? 0;
        $username_col = $col_map['username'] ?? 1;
        
        while (($data = fgetcsv($handle,null,",", "\"", "\\")) !== false) {
            // Skip rows with insufficient data
            if (count($data) <= max($name_col, $username_col)) continue;
            
            if ($data[$username_col] == $username) {
                $fullname = $data[$name_col];
                break;
            }
        }
        fclose($handle);
    }
    return $fullname;
}

?>
<!DOCTYPE html>
<html>
<head>
  <title>User Dashboard</title>
  <link rel="stylesheet" href="styles.css">
    <style>
        .file-name-wrapper {
          position: relative;
          display: inline-block;
        }

        .delete-icon {
          position: absolute;
          top: 0;
          right: -20px;
          display: none;
          color: red;
          cursor: pointer;
          font-weight: bold;
          display: inline;
        }
    </style>
</head>
<body>
  <h1> <?= $PRINT_SHOP_NAME ?> <h1>
  <h2>Welcome, <?= get_fullname($username); ?> !</h2>
  <p><a href="logout.php">Logout</a></p>
  <form action="upload.php" method="post" enctype="multipart/form-data">
    <input type="file" name="printfile" accept=".pdf,.jpeg,.jpg,.png,.webp" required>
    <input type="submit" value="Upload & Pay">
  </form>

  <h3>Your Uploads</h3>
  <table>
    <tr>
      <th>Date & Time</th>
      <th>File Name</th>
      <th>Size (kB)</th>
      <th>Notes</th>
      <th>Cost (<?php echo $CURRENCY_SYMBOL ?>)</th>
      <th>Payment Status</th> <!-- New column for payment status -->
    </tr>
    <?php
    $entries = array_reverse($entries);
    foreach ($entries as $e): 
        $path = findFilePath($e['storedFilename']);
        $orig = originalFilename($e['storedFilename']);
        $sizeKB = round($e['size']/1024, 2);
        $notes = htmlspecialchars($e['notes']);
        $cost   = htmlspecialchars($e['cost']);
        $payment_status = htmlspecialchars($e['payment_status']); // Fetch payment status
        $time   = DateTime::createFromFormat('d-m-Y, h:i:s A', $e['time'])->format('d-F-Y, h:i:s A');
    ?>
    <tr>
      <td><?= $time ?></td>
      <td>
      <div class="file-name-wrapper">
        <?php if ($path !== '#'): ?>
          <a href="<?= htmlspecialchars($path) ?>" target="_blank">
            <?= htmlspecialchars($orig) ?>
          </a>
        <?php else: ?>
          <?= htmlspecialchars($orig) ?>
        <?php endif; ?>
        <?php if ($payment_status === 'Pending'): ?>
            <span class="delete-icon" onclick="confirmDelete('<?= htmlspecialchars($e['storedFilename']) ?>')">&times;</span>
        <?php endif; ?>
      </div>
      </td>
      <td><?= $sizeKB ?></td>
      <td><?= $notes ?></td>
      <td><?= number_format(floatval($cost), 2) ?></td>
      <td>
        <?php if ($payment_status === 'Pending'): ?>
          <a href="estimate_ink.php?file=<?= htmlspecialchars($path)?>">Pay</a>
        <?php else: ?>
          Complete
        <?php endif; ?>
      </td> <!-- Display payment status -->
    </tr>
    <?php endforeach; ?>
  </table>

    <script>
         function confirmDelete(filename) {
            // Extract the short name: everything after the 4th underscore
            const match = filename.match(/^([^_]+_){4}(.*)$/);
            const shortName = match ? match[2] : filename;

            if (confirm("Are you sure you want to delete this file - " + shortName + " ?")) {
                window.location.href = "delete.php?file=" + encodeURIComponent(filename);
            }
        }
    </script>
</body>
</html>
