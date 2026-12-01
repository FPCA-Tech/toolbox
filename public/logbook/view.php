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
        <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 sm:p-8 space-y-6">
          <div class="border-b border-slate-100 pb-4 space-y-1">
            <div class="text-xs font-mono font-bold text-slate-400">Entry #<?= $entryId; ?></div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 leading-snug">
              <?= e($isIssue ? ($entry['issue_summary'] ?: 'Reported Tech Issue') : "{$locationLabel} — {$areaLabel}"); ?>
            </h2>
          </div>

          <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Notes</div>
            <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50/80 rounded-xl p-4 sm:p-5 border border-slate-200/70"><?= e($entry['notes']); ?></div>
          </div>

          <?php if (!empty($entry['public_admin_notes'])): ?>
            <div class="p-4 rounded-xl bg-blue-50 border border-blue-100 text-xs sm:text-sm text-blue-900">
              <div class="font-bold mb-1">Tech Director Note</div>
              <div class="leading-relaxed"><?= nl2br(e($entry['public_admin_notes'])); ?></div>
            </div>
          <?php endif; ?>

          <!-- Structured Meta Information Box -->
          <dl class="bg-slate-50/70 rounded-xl p-4 sm:p-5 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3.5 text-xs">
            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Location</dt>
              <dd class="sm:mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border <?= TechLogbookRepository::getServiceBadgeClasses($entry['service_key']); ?>">
                  <?= e($locationLabel); ?>
                </span>
              </dd>
            </div>

            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Area</dt>
              <dd class="sm:mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-white border border-slate-200 text-slate-700">
                  <?= e($areaLabel); ?>
                </span>
              </dd>
            </div>

            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Outcome</dt>
              <dd class="sm:mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border border-transparent <?= $outcomeMeta['badge_classes']; ?>">
                  <?= $outcomeMeta['label']; ?>
                </span>
              </dd>
            </div>

            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Service / Rehearsal Date</dt>
              <dd class="sm:mt-1.5 font-semibold text-slate-800">
                <?= e(date('D, M j, Y', strtotime($entry['service_date']))); ?>
              </dd>
            </div>

            <?php if ($isIssue): ?>
              <div class="flex items-center justify-between sm:block gap-2">
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Issue Status</dt>
                <dd class="sm:mt-1.5">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= TechLogbookRepository::getStatusBadgeClasses($status); ?>">
                    <?= e(TechLogbookRepository::getStatusLabel($status)); ?>
                  </span>
                </dd>
              </div>

              <div class="flex items-center justify-between sm:block gap-2">
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Priority</dt>
                <dd class="sm:mt-1.5">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= TechLogbookRepository::getSeverityBadgeClasses($entry['severity'] ?? 'normal'); ?>">
                    <?= e(TechLogbookRepository::getSeverityLabel($entry['severity'] ?? 'normal')); ?>
                  </span>
                </dd>
              </div>
            <?php endif; ?>

            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Logged By</dt>
              <dd class="sm:mt-1.5 font-semibold text-slate-800">
                <?= e($entry['volunteer_name']); ?>
              </dd>
            </div>

            <div class="flex items-center justify-between sm:block gap-2">
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Submitted</dt>
              <dd class="sm:mt-1.5 text-slate-700">
                <?= e(date('M j, Y g:i a', strtotime($entry['created_at']))); ?>
              </dd>
            </div>

            <?php if ($isIssue && !empty($entry['resolved_at'])): ?>
              <div class="flex items-center justify-between sm:block gap-2 sm:col-span-2">
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Closed</dt>
                <dd class="sm:mt-1.5 text-emerald-700 font-medium">
                  <?= e(date('M j, Y', strtotime($entry['resolved_at']))); ?>
                </dd>
              </div>
            <?php endif; ?>
          </dl>
        </article>
      <?php endif; ?>
    </div>

<?php
require __DIR__ . '/../../templates/logbook/footer.php';
