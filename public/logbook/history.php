<?php
// public/logbook/history.php

define('REQUIRE_AUTH', false);

require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/TechLogbookRepository.php';

$services = TechLogbookRepository::getServices();
$allPosts = TechLogbookRepository::getAllPosts();

$filterLocation = trim((string) ($_GET['location'] ?? ''));
$filterRole = trim((string) ($_GET['role'] ?? $_GET['area'] ?? ''));
$filterOutcome = trim((string) ($_GET['outcome'] ?? ''));
$filterOnlyIssues = !empty($_GET['issues']);
$filterSearch = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 30;

$filters = [
  'service_key' => $filterLocation,
  'tech_post' => $filterRole,
  'outcome' => $filterOutcome,
  'only_issues' => $filterOnlyIssues,
  'issue_status' => 'all',
  'search' => $filterSearch,
];

$entries = [];
$totalEntries = 0;
$totalPages = 1;
$loadError = false;

try {
  $totalEntries = TechLogbookRepository::countPublicLogs($pdo, $filters);
  $totalPages = max(1, (int) ceil($totalEntries / $perPage));
  $page = min($page, $totalPages);

  if ($totalEntries > 0) {
    $entries = TechLogbookRepository::getPublicLogs($pdo, $filters, $perPage, ($page - 1) * $perPage);
  }
} catch (Throwable $e) {
  error_log('Public Logbook History Error: ' . $e->getMessage());
  $loadError = true;
}

$baseQuery = [
  'location' => $filterLocation,
  'role' => $filterRole,
  'outcome' => $filterOutcome,
  'issues' => $filterOnlyIssues ? '1' : null,
  'q' => $filterSearch,
];

$buildPageUrl = static fn(int $targetPage): string => buildUrl('./history.php', $baseQuery + [
  'page' => $targetPage > 1 ? $targetPage : null,
]);

$logbookPageTitle = 'Logbook History — FPCA Tech';
$logbookHeading = 'Tech Team Logbook History';
$logbookSubheading = 'Read-only archive of service & rehearsal notes';
$logbookLogoLinksHome = true;
$logbookMainClasses = 'space-y-6';
$logbookHeaderActionHtml = '<a href="/logbook/" class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3.5 py-1.5 rounded-lg transition"><span>+ New Log Entry</span></a>';

require __DIR__ . '/../../templates/logbook/header.php';
?>

    <!-- Filter Bar -->
    <form method="GET" action="./history.php" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Location</label>
        <select name="location" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Locations</option>
          <?php foreach ($services as $sKey => $svc): ?>
            <option value="<?= e($sKey); ?>" <?= $filterLocation === $sKey ? 'selected' : ''; ?>>
              <?= e($svc['label']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Role</label>
        <select name="role" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Roles</option>
          <?php foreach ($allPosts as $pKey => $pLabel): ?>
            <option value="<?= e($pKey); ?>" <?= $filterRole === $pKey ? 'selected' : ''; ?>>
              <?= e($pLabel); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Outcome</label>
        <select name="outcome" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Outcomes</option>
          <option value="good" <?= $filterOutcome === 'good' ? 'selected' : ''; ?>>Went Well</option>
          <option value="bad" <?= $filterOutcome === 'bad' ? 'selected' : ''; ?>>Had Issues</option>
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Type</label>
        <select name="issues" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Entries</option>
          <option value="1" <?= $filterOnlyIssues ? 'selected' : ''; ?>>Flagged Issues Only</option>
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Search</label>
        <input type="text" name="q" value="<?= e($filterSearch); ?>" placeholder="Name, note, keyword..."
          class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
      </div>

      <div class="flex items-end gap-2">
        <button type="submit" class="flex-1 bg-gray-900 hover:bg-gray-800 text-white font-semibold text-xs py-2 px-3 rounded-lg transition cursor-pointer">
          Filter
        </button>
        <a href="./history.php" class="px-3 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
          Reset
        </a>
      </div>
    </form>

    <!-- Entries List -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/60">
        <h2 class="text-sm font-bold text-slate-900">
          Logbook Entries
          <span class="ml-1.5 text-xs font-semibold text-slate-500">(<?= $totalEntries; ?> total)</span>
        </h2>
        <?php if ($totalPages > 1): ?>
          <span class="text-xs text-slate-500">Page <?= $page; ?> of <?= $totalPages; ?></span>
        <?php endif; ?>
      </div>

      <?php if ($loadError): ?>
        <div class="p-6 text-sm text-red-700 bg-red-50">
          Could not load logbook history right now. Please try again shortly.
        </div>
      <?php elseif ($entries === []): ?>
        <div class="text-center py-12 px-4 text-slate-500">
          <p class="text-sm font-bold text-slate-700">No logbook entries match your filters.</p>
          <p class="text-xs text-slate-400 mt-1">Try resetting the filters or submit a new entry.</p>
        </div>
      <?php else: ?>
        <div class="divide-y divide-slate-100">
          <?php foreach ($entries as $entry):
            $outcomeMeta = TechLogbookRepository::getOutcomeMeta($entry['outcome']);
          ?>
            <article class="p-5 hover:bg-slate-50/50 transition-colors">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-xs font-bold text-slate-900">
                    <?= e(date('D, M j, Y', strtotime($entry['service_date']))); ?>
                  </span>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border <?= TechLogbookRepository::getServiceBadgeClasses($entry['service_key']); ?>">
                    <?= e(TechLogbookRepository::getServiceLabel($entry['service_key'])); ?>
                  </span>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700">
                    <?= e(TechLogbookRepository::getPostLabel($entry['service_key'], $entry['tech_post'])); ?>
                  </span>
                  <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $outcomeMeta['badge_classes']; ?>">
                    <?= $outcomeMeta['label']; ?>
                  </span>

                  <?php if (!empty($entry['is_issue'])):
                    $st = $entry['issue_status'] ?? 'open';
                  ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide <?= TechLogbookRepository::getStatusBadgeClasses($st); ?>">
                      Issue: <?= e(TechLogbookRepository::getStatusLabel($st)); ?>
                    </span>
                  <?php endif; ?>
                </div>

                <span class="text-xs text-slate-400">
                  Logged by <strong class="text-slate-600"><?= e($entry['volunteer_name']); ?></strong>
                </span>
              </div>

              <?php if (!empty($entry['is_issue']) && !empty($entry['issue_summary'])): ?>
                <h3 class="text-sm font-bold text-slate-900 mb-1"><?= e($entry['issue_summary']); ?></h3>
              <?php endif; ?>

              <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line"><?= e($entry['notes']); ?></p>

              <?php if (!empty($entry['public_admin_notes'])): ?>
                <div class="mt-3 p-3 rounded-lg bg-blue-50 border border-blue-100 text-xs text-blue-900">
                  <span class="font-bold">Tech Director Note:</span>
                  <?= nl2br(e($entry['public_admin_notes'])); ?>
                </div>
              <?php endif; ?>

              <div class="mt-3 flex justify-end">
                <a href="/logbook/view.php?id=<?= (int) $entry['id']; ?>&amp;from=history" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                  View Entry &rarr;
                </a>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between text-xs">
            <?php if ($page > 1): ?>
              <a href="<?= e($buildPageUrl($page - 1)); ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">
                &larr; Newer
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400">&larr; Newer</span>
            <?php endif; ?>

            <span class="text-slate-500 font-medium">Page <?= $page; ?> of <?= $totalPages; ?></span>

            <?php if ($page < $totalPages): ?>
              <a href="<?= e($buildPageUrl($page + 1)); ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">
                Older &rarr;
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400">Older &rarr;</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </section>

<?php
require __DIR__ . '/../../templates/logbook/footer.php';
