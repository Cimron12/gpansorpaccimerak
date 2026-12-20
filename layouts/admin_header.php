<?php
require_login();

$base_url  = app_base_url();
$role      = $_SESSION['role'] ?? '';
$nama_user = $_SESSION['nama_lengkap'] ?? '';
$nama_desa = $_SESSION['nama_desa'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? e($page_title) . ' - ' : '' ?>GP Ansor PAC Cimerak</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800 font-sans">
    <div class="min-h-screen flex flex-col md:flex-row">
