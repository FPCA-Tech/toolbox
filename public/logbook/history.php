<?php
// public/logbook/history.php

define('REQUIRE_AUTH', false);

require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/TechLogbookRepository.php';

$db = Database::getConnection();
$services = TechLogbookRepository::getServices();
$allPosts = TechLogbookRepository::getAllPosts();
$issueStatuses = TechLogbookRepository::getIssueStatuses();

$isAdminLoggedIn = isset($auth) && $auth->isLoggedIn();

$filterLocation = trim((string) ($_GET['location'] ?? ''));
$filterArea = trim((string) ($_GET['area'] ?? ''));
$filterOutcome = trim((string) ($_GET['outcome'] ?? ''));
$filterOnlyIssues = !empty($_GET['issues']);
$filterSearch = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 30;
$offset = ($page - 1) * $perPage;

$filters = [
  'service_key' => $filterLocation,
  'tech_post' => $filterArea,
  'outcome' => $filterOutcome,
  'only_issues' => $filterOnlyIssues,
  'issue_status' => 'all',
  'search' => $filterSearch,
];

$entries = [];
$totalEntries = 0;
$loadError = false;

try {
  $totalEntries = TechLogbookRepository::countPublicLogs($db, $filters);
  $totalPages = max(1, (int) ceil($totalEntries / $perPage));
  if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
  }
  $entries = TechLogbookRepository::getPublicLogs($db, $filters, $perPage, $offset);
} catch (Throwable $e) {
  error_log('Public Logbook History Error: ' . $e->getMessage());
  $loadError = true;
  $totalPages = 1;
}

$buildPageUrl = static function (int $targetPage) use ($filterLocation, $filterArea, $filterOutcome, $filterOnlyIssues, $filterSearch): string {
  $params = array_filter([
    'location' => $filterLocation !== '' ? $filterLocation : null,
    'area' => $filterArea !== '' ? $filterArea : null,
    'outcome' => $filterOutcome !== '' ? $filterOutcome : null,
    'issues' => $filterOnlyIssues ? '1' : null,
    'q' => $filterSearch !== '' ? $filterSearch : null,
    'page' => $targetPage > 1 ? $targetPage : null,
  ], static fn($v) => $v !== null && $v !== '');
  return './history.php' . (!empty($params) ? '?' . http_build_query($params) : '');
};
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logbook History — FPCA Tech</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📋</text></svg>">
</head>

<body class="min-h-screen flex flex-col bg-slate-100/80 text-slate-800 antialiased">

  <header class="bg-gray-900 text-white shadow-sm">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <a href="/logbook/">
          <img src="/assets/images/logo.png" alt="FPCA Tech" class="h-10 w-auto">
        </a>
        <div class="border-l border-gray-700 pl-3.5">
          <h1 class="text-base sm:text-lg font-bold tracking-tight leading-tight">Tech Team Logbook History</h1>
          <p class="text-xs text-slate-400">Read-only archive of service &amp; rehearsal notes</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3 text-xs">
        <a href="/logbook/" class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3.5 py-1.5 rounded-lg transition">
          <span>+ New Log Entry</span>
        </a>
        <?php if ($isAdminLoggedIn): ?>
          <a href="/tools/logbook/?tab=logs" class="text-slate-300 hover:text-white transition font-medium">
            Manage in Toolbox &rarr;
          </a>
        <?php else: ?>
          <a href="/tools/logbook/?tab=logs" class="text-slate-400 hover:text-white transition font-medium">
            Tech Director Login &rarr;
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

    <!-- Filter Bar -->
    <form method="GET" action="./history.php" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Location</label>
        <select name="location" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Locations</option>
          <?php foreach ($services as $sKey => $svc): ?>
            <option value="<?= htmlspecialchars($sKey); ?>" <?= $filterLocation === $sKey ? 'selected' : ''; ?>>
              <?= htmlspecialchars($svc['label']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Area</label>
        <select name="area" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Areas</option>
          <?php foreach ($allPosts as $pKey => $pLabel): ?>
            <option value="<?= htmlspecialchars($pKey); ?>" <?= $filterArea === $pKey ? 'selected' : ''; ?>>
              <?= htmlspecialchars($pLabel); ?>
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
        <input type="text" name="q" value="<?= htmlspecialchars($filterSearch); ?>" placeholder="Name, note, keyword..."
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
      <?php elseif (empty($entries)): ?>
        <div class="text-center py-12 px-4 text-slate-500">
          <p class="text-sm font-bold text-slate-700">No logbook entries match your filters.</p>
          <p class="text-xs text-slate-400 mt-1">Try resetting the filters or submit a new entry.</p>
        </div>
      <?php else: ?>
        <div class="divide-y divide-slate-100">
          <?php foreach ($entries as $entry):
            $svcLabel = TechLogbookRepository::getServiceLabel($entry['service_key']);
            $postLabel = TechLogbookRepository::getPostLabel($entry['service_key'], $entry['tech_post']);
            $svcBadge = TechLogbookRepository::getServiceBadgeClasses($entry['service_key']);
          ?>
            <article class="p-5 hover:bg-slate-50/50 transition-colors">
              <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-xs font-bold text-slate-900">
                    <?= htmlspecialchars(date('D, M j, Y', strtotime($entry['service_date']))); ?>
                  </span>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border <?= $svcBadge; ?>">
                    <?= htmlspecialchars($svcLabel); ?>
                  </span>
                  <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-700">
                    <?= htmlspecialchars($postLabel); ?>
                  </span>
                  <?php if ($entry['outcome'] === 'good'): ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">👍 Went Well</span>
                  <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">⚠️ Had Issues</span>
                  <?php endif; ?>

                  <?php if (!empty($entry['is_issue'])):
                    $st = $entry['issue_status'] ?? 'open';
                    $stBadge = match ($st) {
                      'in_progress' => 'bg-blue-100 text-blue-800',
                      'resolved' => 'bg-emerald-100 text-emerald-800',
                      'dismissed' => 'bg-slate-200 text-slate-600',
                      default => 'bg-amber-100 text-amber-800',
                    };
                  ?>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide <?= $stBadge; ?>">
                      Issue: <?= htmlspecialchars($issueStatuses[$st] ?? $st); ?>
                    </span>
                  <?php endif; ?>
                </div>

                <span class="text-xs text-slate-400">
                  Logged by <strong class="text-slate-600"><?= htmlspecialchars($entry['volunteer_name']); ?></strong>
                </span>
              </div>

              <?php if (!empty($entry['is_issue']) && !empty($entry['issue_summary'])): ?>
                <h3 class="text-sm font-bold text-slate-900 mb-1">
                  <?= htmlspecialchars($entry['issue_summary']); ?>
                </h3>
              <?php endif; ?>

              <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($entry['notes']); ?></p>

              <?php if (!empty($entry['public_admin_notes'])): ?>
                <div class="mt-3 p-3 rounded-lg bg-blue-50 border border-blue-100 text-xs text-blue-900">
                  <span class="font-bold">Tech Director Note:</span>
                  <?= nl2br(htmlspecialchars($entry['public_admin_notes'])); ?>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
          <div class="px-5 py-4 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between text-xs">
            <?php if ($page > 1): ?>
              <a href="<?= htmlspecialchars($buildPageUrl($page - 1)); ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">
                &larr; Newer
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400">&larr; Newer</span>
            <?php endif; ?>

            <span class="text-slate-500 font-medium">Page <?= $page; ?> of <?= $totalPages; ?></span>

            <?php if ($page < $totalPages): ?>
              <a href="<?= htmlspecialchars($buildPageUrl($page + 1)); ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-semibold text-slate-700">
                Older &rarr;
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-400">Older &rarr;</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </section>

  </main>

  <footer class="bg-white border-t border-slate-200 py-4 px-6 text-xs text-slate-400">
    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; <?= date('Y'); ?> First Presbyterian Church Allentown — Tech Team</span>
      <a href="/tools/logbook/" class="text-slate-500 hover:text-slate-800 font-medium transition">
        Manage Issues (Admin)
      </a>
    </div>
  </footer>

</body>
</html>
