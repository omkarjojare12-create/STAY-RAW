<?php
require_once '../common/config.php';
if (!is_admin_logged_in()) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - Admin' : 'Admin Panel'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans">
<div class="flex h-screen bg-gray-100">
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="flex justify-between items-center p-4 bg-white border-b-2 border-gray-200">
            <button id="sidebar-toggle" class="text-gray-600 focus:outline-none lg:hidden">
                <i class="fas fa-bars fa-lg"></i>
            </button>
            <h1 class="text-xl font-semibold"><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h1>
            <a href="setting.php?action=logout" class="text-gray-600 hover:text-red-500">
                <i class="fas fa-sign-out-alt fa-lg"></i>
            </a>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-4">