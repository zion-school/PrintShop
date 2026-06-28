<?php
/* 
 * Copyright (c) 2025 Zion Nursery & Primary School, Kovaipudur
 * SPDX-License-Identifier: MIT
 * Date : 28-May-2025
 * 
 * Login page
 */

session_start();
include 'config.php';
?>
<!DOCTYPE html>
<html>
<head>
  <title>Login</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <h1> <?= $PRINT_SHOP_NAME ?> </h1>
  <h2>Login</h2>
  <form action="login.php" method="post">
    <input type="text" name="username" required placeholder="Username"><br><br>
    <input type="password" name="password" required placeholder="Password"><br><br>
    <input type="submit" value="Login">
  </form>
</body>
</html>
