<?php
session_start();

// If the splash screen has been shown in this session, redirect immediately.
if (isset($_SESSION['splash_shown']) && $_SESSION['splash_shown'] === true) {
    header('Location: index.php');
    exit;
}

// Mark that the splash screen is being shown for this session.
$_SESSION['splash_shown'] = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>STAY RAW</title>
    <!-- Redirect to the main app after a delay -->
    <meta http-equiv="refresh" content="3.5;url=index.php">
    <style>
        body {
            background-color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }
        .splash-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .logo-wrapper {
            opacity: 0;
            animation: fadeInScaleUp 1.5s 0.5s ease-out forwards;
        }
        .logo {
            width: 80%;
            max-width: 250px;
            height: auto;
        }
        .spinner {
            margin-top: 2rem;
            opacity: 0;
            border: 3px solid rgba(0, 0, 0, 0.1);
            width: 28px;
            height: 28px;
            border-radius: 50%;
            border-left-color: #333;
            animation: spin 1s ease infinite, fadeInSpinner 1.5s 0.5s ease-out forwards;
        }

        @keyframes fadeInScaleUp {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }
        
        @keyframes fadeInSpinner {
             from { opacity: 0; }
             to { opacity: 1; }
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="splash-container">
        <div class="logo-wrapper">
            <img src="logo.png" alt="STAY RAW Logo" class="logo">
        </div>
        <div class="spinner"></div>
    </div>
</body>
</html>