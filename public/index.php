<?php
// public/index.php

require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../templates/dashboard/header.php';
?>

<h1 class="text-3xl font-bold mb-8 text-slate-800 tracking-tight">Available Tools</h1>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <?php foreach ($tools as $tool):
    $target = $tool['target'] ?? '_self';
    $icon = $tool['icon'] ?? '⚡';
  ?>
    <a href="<?= e($tool['path']); ?>" target="<?= e($target); ?>" rel="noopener noreferrer"
      class="p-5 bg-white rounded-xl border border-slate-200/80 shadow-sm hover:shadow-md hover:border-slate-300/80 transition-all active:scale-[0.99] flex flex-col justify-between">
      <div>
        <div class="flex items-center space-x-3 mb-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 border border-slate-100 text-lg shadow-sm text-slate-700 shrink-0">
            <?= $icon; ?>
          </div>
          <h5 class="text-base font-bold tracking-tight text-slate-900 leading-snug">
            <?= e($tool['name']); ?>
          </h5>
        </div>

        <p class="font-normal text-xs text-slate-500 leading-relaxed line-clamp-3">
          <?= e($tool['desc']); ?>
        </p>
      </div>
    </a>
  <?php endforeach; ?>
</div>

<?php
require_once __DIR__ . '/../templates/dashboard/footer.php';
