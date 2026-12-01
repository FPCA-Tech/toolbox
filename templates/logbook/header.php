<?php
// templates/logbook/header.php
//
// Expects: $logbookPageTitle, $logbookHeading, $logbookSubheading,
//          $logbookHeaderActionHtml, and optional $logbookLogoLinksHome, $logbookMainClasses.
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($logbookPageTitle ?? 'Tech Team Logbook — FPCA Tech'); ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📋</text></svg>">
</head>

<body class="min-h-screen flex flex-col bg-slate-100/80 text-slate-800 antialiased">

  <header class="bg-gray-900 text-white shadow-sm">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <?php if (!empty($logbookLogoLinksHome)): ?>
          <a href="/logbook/">
            <img src="/assets/images/logo.png" alt="FPCA Tech" class="h-10 w-auto">
          </a>
        <?php else: ?>
          <img src="/assets/images/logo.png" alt="FPCA Tech" class="h-10 w-auto">
        <?php endif; ?>
        <div class="border-l border-gray-700 pl-3.5">
          <h1 class="text-base sm:text-lg font-bold tracking-tight leading-tight"><?= e($logbookHeading ?? 'Tech Team Logbook'); ?></h1>
          <p class="text-xs text-slate-400"><?= e($logbookSubheading ?? 'Service & Rehearsal Notes'); ?></p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3 text-xs">
        <?= $logbookHeaderActionHtml ?? ''; ?>
      </div>
    </div>
  </header>

  <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8<?= !empty($logbookMainClasses) ? ' ' . e($logbookMainClasses) : ''; ?>">
