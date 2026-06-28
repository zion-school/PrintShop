<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 28-May-2025
 * 
 * Estimate ink cost for uploaded images and PDFs
 */

session_start();
include 'config.php';
if (!isset($_SESSION['username'])) die("Unauthorized");
$username = $_SESSION['username'];
$file = $_GET['file'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

function image_get_ink_cost_and_resolution($file) {
    global $FULL_BLACK_PAGE_COST, $PAPER_COST;
    $img = imagecreatefromstring(file_get_contents($file));
    if (!$img) return 0;
    $width_px = imagesx($img);
    $height_px = imagesy($img);
    $total_pixels = $width_px * $height_px;
    $sample_rate = 20.0;

    // A4 paper size in inches
    $a4_width_in = 8.27;
    $a4_height_in = 11.69;

    // Fit image inside A4, preserving aspect ratio
    $image_aspect = $width_px / $height_px;
    $a4_aspect = $a4_width_in / $a4_height_in;

    if ($image_aspect > $a4_aspect) {
        // Image is wider than A4 → fit by width
        $scaled_width_in = $a4_width_in;
        $scaled_height_in = $a4_width_in / $image_aspect;
    } else {
        // Image is taller than or equal to A4 → fit by height
        $scaled_height_in = $a4_height_in;
        $scaled_width_in = $a4_height_in * $image_aspect;
    }

    // Calculate effective DPI based on scaled print size
    $dpi_x = $width_px / $scaled_width_in;
    $dpi_y = $height_px / $scaled_height_in;
    $effective_dpi = ($dpi_x + $dpi_y) / 2;

    // Estimate CMYK ink usage
    $ink_sum_c = 0;
    $ink_sum_m = 0;
    $ink_sum_y = 0;
    $ink_sum_k = 0;
    $sample_count = 0;
    for ($x = 0; $x < $width_px; $x += $sample_rate) {
        for ($y = 0; $y < $height_px; $y += $sample_rate) {
            $rgb = imagecolorat($img, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;

            // Convert RGB to normalized values
            $r_norm = $r / 255;
            $g_norm = $g / 255;
            $b_norm = $b / 255;

            // Convert to CMY
            $c = 1 - $r_norm;
            $m = 1 - $g_norm;
            $y_ = 1 - $b_norm;

            // Calculate K (black)
            $k = min($c, $m, $y_);

            // Adjust CMY if K < 1
            if ($k < 1) {
                $c = ($c - $k) / (1 - $k);
                $m = ($m - $k) / (1 - $k);
                $y_ = ($y_ - $k) / (1 - $k);
            } else {
                $c = 0; $m = 0; $y_ = 0;
            }

            $ink_sum_c += $c;
            $ink_sum_m += $m;
            $ink_sum_y += $y_;
            $ink_sum_k += $k;

            $sample_count++;
        }
    }
    imagedestroy($img);

    if ($sample_count === 0) return round($PAPER_COST, 2);

    // Calculate average ink usage per pixel
    $avg_total_ink = ($ink_sum_c + $ink_sum_m + $ink_sum_y + $ink_sum_k) / $sample_count;

    // Total ink from all pixels (original resolution)
    $estimated_full_black_pixels = $avg_total_ink * $total_pixels;

    // Reference full-black page using *scaled image DPI*
    $reference_full_black_pixels = $a4_width_in * $a4_height_in * $effective_dpi * $effective_dpi;

    // Cost relative to full-black page
    $ink_cost = ($estimated_full_black_pixels / $reference_full_black_pixels) * $FULL_BLACK_PAGE_COST;

    return [
        'cost' => round($ink_cost + $PAPER_COST, 2),
        'res' => [
            'x' => $width_px,
            'y' => $height_px
        ]
    ];
}

function convert_pdf_to_images($pdf_path, $output_dir) {
    $base_name = basename($pdf_path, '.pdf');
    $cmd = "pdftoppm -png " . escapeshellarg($pdf_path) . " " . escapeshellarg("$output_dir/$base_name");
    shell_exec($cmd);
    return glob("$output_dir/$base_name-*.png");
}

function pdf_ink_cost_and_pagecount($file)
{
    global $UPLOAD_DIR;
    $tmp_dir = "$UPLOAD_DIR/pdf_images";
    $page_count = 0;
    if (!file_exists($tmp_dir)) mkdir($tmp_dir, 0777, true);
    $images = convert_pdf_to_images($file, $tmp_dir);
    $total_cost = 0;
    foreach ($images as $image_file) {
        $total_cost += image_get_ink_cost_and_resolution($image_file)['cost'];
        $page_count += 1;
        unlink($image_file);
    }
    return [
        'cost'       => round($total_cost, 2),
        'page_count' => $page_count,
    ];
}

$info = ($ext === 'pdf') ? pdf_ink_cost_and_pagecount($file) : image_get_ink_cost_and_resolution($file);
$cost = $info['cost'];
$notes = ($ext === 'pdf') ? $info['page_count'] . " page" . ($info['page_count'] > 1 ? "s" : "") : $info['res']['x'] . " x " . $info['res']['y'];
$size = filesize($file);
date_default_timezone_set('Asia/Kolkata');
$now = (new DateTime())->format("d-m-Y, h:i:s A");

// Capture payment status (default to "Pending")
$payment_status = isset($_GET['status']) ? $_GET['status'] : 'Pending';

// Log to CSV
$log_file = "$UPLOAD_LOG_DIR/$username.csv";
if (!file_exists(dirname($log_file))) {
    mkdir(dirname($log_file), 0755, true); // Ensure directory exists
}

$filename = basename($file);
$log_entry = [$now, $filename, $size, $notes, $cost, $payment_status]; // Includes payment status

if (!file_exists($log_file)) {
    file_put_contents($log_file, "time,filename,size,notes,cost,payment_status\n");
}

$rows = [];
$already_logged = false;
$updated = false;
if (($handle = fopen($log_file, "r")) !== false) {
    while (($data = fgetcsv($handle,null,",", "\"", "\\")) !== false) {
        if (isset($data[1]) && $data[1] === $filename) {
            $already_logged = true;
            // Compare and update if cost has changed
            if (isset($data[4]) && $data[4] != $cost) {
                $data[0] = $now;
                $data[2] = $size;
                $data[4] = $cost;
                $data[5] = $payment_status;
                $updated = true;
            }
        }
        $rows[] = $data;
    }
    fclose($handle);
}

// If already logged and updated, rewrite file with changes
if ($already_logged && $updated) {
    $file_handle = fopen($log_file, 'w');
    foreach ($rows as $row) {
        fputcsv($file_handle, $row, ',', '"', '\\');
    }
    fclose($file_handle);
} elseif (!$already_logged) {
    $file_handle = fopen($log_file, 'a');
    fputcsv($file_handle, $log_entry, ',', '"', '\\');
    fclose($file_handle);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<h1> <?= $PRINT_SHOP_NAME ?> </h1>
<h2>Print Cost :  <?php echo $CURRENCY_SYMBOL . " ". $cost; ?> </h2>
<a href='dashboard.php'>Back</a>

<div id="paymentSection">
  <input type="hidden" name="to" value="printservice">
  <input type="hidden" name="amount" value="<?= $cost ?>">
  <input type="hidden" name="user" value="<?= $username ?>">
  <input type="password" name="password" value="" placeholder="Password">
  <input type="hidden" name="reason" value="Printing <?= htmlspecialchars(basename($file)) ?>"><br>
  <input type="button" id="paynow" value="Pay Now">
</div>

<div id="payment-status"></div> <!-- To display payment status -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById("paynow").addEventListener("click", function(event) {
        event.preventDefault();
        
        // Disable the button immediately to prevent double clicks
        var payButton = document.getElementById("paynow");
        payButton.disabled = true;
        payButton.value = "Processing...";
        
        var container = document.getElementById('paymentSection');
        var inputs = container.querySelectorAll('input');

        var urlEncodedDataPairs = [];

        inputs.forEach(function(input) {
            if (input.name) {
                urlEncodedDataPairs.push(
                    encodeURIComponent(input.name) + '=' + encodeURIComponent(input.value)
                );
            }
        });
        urlEncodedData = urlEncodedDataPairs.join("&");

        var xhr = new XMLHttpRequest();
        var ip = "<?php echo $_SERVER['SERVER_ADDR']; ?>";
        xhr.open("POST", `http://${ip}/Zion_Bank/transfer.php`, true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                var response = xhr.responseText.trim();

                if (response.includes("Transfer successful")) {
                    document.getElementById("payment-status").innerHTML = "<h3>Payment successful! Redirecting...</h3>";

                    var xhr2 = new XMLHttpRequest();
                    xhr2.open("POST", "update_payment_status.php", true);
                    xhr2.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

                    var urlEncodedDataPairs2 = [];
                    urlEncodedDataPairs2.push(encodeURIComponent("file") + '=' + encodeURIComponent("<?= htmlspecialchars(basename($file)) ?>"));
                    urlEncodedDataPairs2.push(encodeURIComponent("status") + '=' + encodeURIComponent("Complete"));
                    var urlEncodedData2 = urlEncodedDataPairs2.join("&");

                    xhr2.onreadystatechange = function() {
                        if (xhr2.readyState === 4 && xhr2.status === 200) {
                            setTimeout(function() {
                                window.location.href = "dashboard.php";
                            }, 1000);
                        }
                    };
                    xhr2.send(urlEncodedData2);

                } else if (response.includes("Transfer failed")) {
                    document.getElementById("payment-status").innerHTML = "<h3>Payment failed. Please try again.</h3>";
                    // Re-enable the button on failure
                    payButton.disabled = false;
                    payButton.value = "Pay Now";
                } else {
                    document.getElementById("payment-status").innerHTML = 
                            `<h3>Please login to <a href="http://${ip}/Zion_Bank" target="_blank">Zion School Bank</a></h3>`;
                    // Re-enable the button if user needs to login
                    payButton.disabled = false;
                    payButton.value = "Pay Now";
                }
            } else if (xhr.readyState === 4) {
                // Handle non-200 status codes
                document.getElementById("payment-status").innerHTML = "<h3>Error processing payment. Please try again.</h3>";
                payButton.disabled = false;
                payButton.value = "Pay Now";
            }
        };

        xhr.onerror = function() {
            // Handle network errors
            document.getElementById("payment-status").innerHTML = "<h3>Network error. Please check your connection.</h3>";
            payButton.disabled = false;
            payButton.value = "Pay Now";
        };

        xhr.send(urlEncodedData);
    });
});
</script>
</body>
</html>