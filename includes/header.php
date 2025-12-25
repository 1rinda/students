<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
</head>
<body>
    <div class="navbar">
        <a href="<?php echo APP_URL; ?>/dashboard.php"><h2><?php echo APP_NAME; ?></h2></a>
        <div class="user-info">
            <span><?php echo $_SESSION['full_name']; ?> (<?php echo ucfirst(str_replace('_', ' ', $_SESSION['role'])); ?>)</span>
            <a href="<?php echo APP_URL; ?>/logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
