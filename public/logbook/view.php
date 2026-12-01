<?php
// public/logbook/view.php

define('REQUIRE_AUTH', false);

require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/TechLogbookRepository.php';

$id = max(0, (int) ($_GET['id'] ?? 0));
$from = ($_GET['from'] ?? '') === 'history' ? 'history' : 'index';
$backUrl = $from === 'history' ? '/logbook/history.php' : '/logbook/';
$backLabel = $from === 'history' ? 'Back to Logbook History' : 'Back to Logbook';

$entry = null;
$loadError = false;

if ($id > 0) {
  try {
    $entry = TechLogbookRepository::findPublicById($pdo, $id);
  } catch (Throwable $e) {
    error_log('Public Logbook View Error: ' . $e->getMessage());
    $loadError = true;
  }
}

if ($entry === null && !$loadError) {
  http_response_code(404);
}

$logbookPageTitle = $entry !== null
  ? 'Log Entry #' . (int) $entry['id'] . ' — FPCA Tech'
  : 'Entry Not Found — FPCA Tech';
$logbookHeading = 'Tech Team Logbook';
$logbookSubheading = $entry !== null ? 'Log Entry #' . (int) $entry['id'] : 'Service & Rehearsal Notes';
$logbookLogoLinksHome = true;
$logbookMainClasses = 'space-y-6';
$logbookHeaderActionHtml = '<a href="/logbook/history.php" class="inline-flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-100 font-semibold px-3 py-1.5 rounded-lg transition"><span>Logbook History</span></a>'
  . '<a href="/logbook/" class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3.5 py-1.5 rounded-lg transition"><span>+ New Log Entry</span></a>';

require __DIR__ . '/../../templates/logbook/header.php';
?>

    <div class="max-w-3xl mx-auto space-y-5">
      <div>
        <a href="<?= e($backUrl); ?>"
          class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition shadow-sm">
          <span>&larr;</span>
          <span><?= e($backLabel); ?></span>
        </a>
      </div>

      <?php if ($loadError): ?>
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-2xl p-6 text-sm">
          Could not load this logbook entry right now. Please try again shortly.
        </div>
      <?php elseif ($entry === null): ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-10 text-center space-y-3">
          <div class="text-3xl">🔍</div>
          <h2 class="text-lg font-bold text-slate-900">Logbook entry not found</h2>
          <p class="text-xs text-slate-500">This entry may have been removed or the link is invalid.</p>
          <div class="pt-2 flex flex-wrap justify-center gap-2.5">
            <a href="/logbook/" class="px-4 py-2 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold transition">
              Go to Logbook
            </a>
            <a href="/logbook/history.php" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition">
              Browse History
            </a>
          </div>
        </div>
      <?php else:
        $entryId = (int) $entry['id'];
        $isIssue = !empty($entry['is_issue']);
        $status = $entry['issue_status'] ?? 'open';
        $outcomeMeta = TechLogbookRepository::getOutcomeMeta($entry['outcome']);
        $locationLabel = TechLogbookRepository::getServiceLabel($entry['service_key']);
        $areaLabel = TechLogbookRepository::getPostLabel($entry['service_key'], $entry['tech_post']);
      ?>
        <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-xs font-mono text-slate-400">#<?= $entryId; ?></span>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border <?= TechLogbookRepository::getServiceBadgeClasses($entry['service_key']); ?>">
                <?= e($locationLabel); ?>
              </span>
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700">
                <?= e($areaLabel); ?>
              </span>
              <span class="px-2.5 py-0.5 rounded-full text-xs font-bold <?= $outcomeMeta['badge_classes']; ?>">
                <?= $outcomeMeta['label']; ?>
              </span>
              <?php if ($isIssue): ?>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= TechLogbookRepository::getStatusBadgeClasses($status); ?>">
                  Issue: <?= e(TechLogbookRepository::getStatusLabel($status)); ?>
                </span>
                <?php if (($entry['severity'] ?? 'normal') === 'urgent'): ?>
                  <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= TechLogbookRepository::getSeverityBadgeClasses('urgent'); ?>">
                    Urgent
                  </span>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <span class="text-xs font-semibold text-slate-500">
              <?= e(date('D, M j, Y', strtotime($entry['service_date']))); ?>
            </span>
          </div>

          <h2 class="text-lg sm:text-xl font-bold text-slate-900 leading-snug">
            <?= e($isIssue ? ($entry['issue_summary'] ?: 'Reported Tech Issue') : "{$locationLabel} — {$areaLabel}"); ?>
          </h2>

          <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50/80 rounded-xl p-4 sm:p-5 border border-slate-200/70"><?= e($entry['notes']); ?></div>

          <?php if (!empty($entry['public_admin_notes'])): ?>
            <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 text-xs sm:text-sm text-blue-900">
              <div class="font-bold mb-1">Tech Director Note</div>
              <div class="leading-relaxed"><?= nl2br(e($entry['public_admin_notes'])); ?></div>
            </div>
          <?php endif; ?>

          <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400">
            <span>Logged by <strong class="text-slate-600"><?= e($entry['volunteer_name']); ?></strong></span>
            <div class="flex flex-wrap items-center gap-3">
              <?php if ($isIssue && !empty($entry['resolved_at'])): ?>
                <span class="text-emerald-700 font-medium">Closed <?= e(date('M j, Y', strtotime($entry['resolved_at']))); ?></span>
              <?php endif; ?>
              <span>Submitted <?= e(date('M j, Y g:i a', strtotime($entry['created_at']))); ?></span>
            </div>
          </div>
        </article>
      <?php endif; ?>
    </div>

<?php
require __DIR__ . '/../../templates/logbook/footer.php';
