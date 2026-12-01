<?php
// templates/dashboard/header.php

global $tools, $currentPath, $currentToolKey;

$isHomeActive = ($currentPath === '' || $currentPath === '/index.php');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(getPageTitle()); ?></title>
  <meta name="description" content="<?= e(getPageDescription()); ?>">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="/assets/js/dashboard.js" defer></script>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22><?= e(getPageIcon()); ?></text></svg>">
</head>

<body class="bg-gray-100 flex min-h-screen">

  <aside id="sidebar" class="w-64 h-screen bg-gray-900 text-white fixed hidden md:flex flex-col transition-all duration-300 z-20">
    <div class="p-6 flex justify-between items-center">
      <a href="/" class="block" id="sidebar-logo">
        <img src="/assets/images/logo.png" alt="FPCA Tech Tools" class="w-40 h-auto">
      </a>
      <button type="button" onclick="toggleSidebar()" class="text-gray-400 focus:outline-none cursor-pointer" aria-label="Toggle sidebar">☰</button>
    </div>
    <nav class="mt-6 flex-grow overflow-y-auto">
      <a href="/" class="flex items-center py-2.5 px-4 <?= $isHomeActive ? 'bg-gray-700 border-l-4 border-blue-500' : 'hover:bg-gray-700'; ?> transition-colors">
        <span class="text-xl mr-4 shrink-0">🏠</span>
        <span class="sidebar-text transition-opacity duration-300 opacity-100 whitespace-nowrap overflow-hidden">Home</span>
      </a>

      <?php foreach ($tools ?? [] as $toolKey => $tool):
        $activeClass = ($currentToolKey === $toolKey) ? 'bg-gray-700 border-l-4 border-blue-500' : 'hover:bg-gray-700';
      ?>
        <a href="<?= e($tool['path']); ?>"
          target="<?= e($tool['target'] ?? '_self'); ?>"
          class="flex items-center py-2.5 px-4 <?= $activeClass; ?> whitespace-nowrap overflow-hidden transition-colors">
          <span class="text-xl mr-4 shrink-0"><?= $tool['icon'] ?? '⚡'; ?></span>
          <span class="sidebar-text transition-opacity duration-300 opacity-100 whitespace-nowrap overflow-hidden truncate">
            <?= e($tool['name']); ?>
          </span>
        </a>
      <?php endforeach; ?>

      <a href="/logout.php" class="flex items-center py-2.5 px-4 hover:bg-gray-700 border-t border-gray-800 mt-4 transition-colors">
        <span class="text-xl mr-4 shrink-0">🚪</span>
        <span class="sidebar-text transition-opacity duration-300 opacity-100 whitespace-nowrap overflow-hidden">Logout</span>
      </a>
    </nav>
    <div class="p-4 text-xs text-gray-400 border-t border-gray-800">
      Version: <?= e(getVersion()); ?>
    </div>
  </aside>

  <div id="main-content" class="flex-1 md:ml-64 flex flex-col transition-all duration-300">

    <header class="sticky top-0 bg-white shadow-sm p-4 z-10 flex justify-between items-center">
      <span class="font-semibold text-lg flex items-center gap-2">
        <span><?= e(getPageIcon()); ?></span>
        <?= e(getPageTitle()); ?>
      </span>
      <button type="button" class="md:hidden text-gray-600 hover:text-gray-900 font-medium text-sm border border-gray-200 px-3 py-1.5 rounded-lg bg-gray-50 focus:outline-none"
        onclick="document.getElementById('mobile-menu').classList.toggle('hidden')">
        Menu
      </button>
    </header>

    <nav id="mobile-menu" class="hidden md:hidden bg-gray-900 text-white p-4 shadow-inner">
      <a href="/" class="flex items-center px-4 py-2.5 <?= $isHomeActive ? 'bg-gray-700' : 'hover:bg-gray-700'; ?> transition-colors rounded-md text-sm">
        <span class="mr-3">🏠</span>
        <span>Home</span>
      </a>
      <?php foreach ($tools ?? [] as $toolKey => $tool): ?>
        <a href="<?= e($tool['path']); ?>"
          target="<?= e($tool['target'] ?? '_self'); ?>"
          class="flex items-center px-4 py-2.5 <?= $currentToolKey === $toolKey ? 'bg-gray-700' : 'hover:bg-gray-700'; ?> transition-colors rounded-md text-sm">
          <span class="mr-3 shrink-0"><?= $tool['icon'] ?? '⚡'; ?></span>
          <span class="truncate"><?= e($tool['name']); ?></span>
        </a>
      <?php endforeach; ?>
      <a href="/logout.php" class="flex items-center px-4 py-2.5 hover:bg-red-600 transition-colors border-t border-gray-800 mt-2 rounded-md text-sm text-red-300 hover:text-white">
        <span class="mr-3">🚪</span>
        <span>Logout</span>
      </a>
    </nav>

    <main class="p-8 flex-grow">
