<?php
// public/tools/logbook/view.php

define('REQUIRE_AUTH', true);

require_once __DIR__ . '/../../../config/bootstrap.php';
require_once __DIR__ . '/../../../includes/TechLogbookRepository.php';

$id = max(0, (int) ($_GET['id'] ?? $_POST['id'] ?? 0));
$fromParam = $_GET['from'] ?? $_POST['from'] ?? '';
$from = in_array($fromParam, ['issues', 'logs'], true) ? $fromParam : '';

$flashError = '';
$flashMessages = [
  'updated' => 'Issue updated successfully.',
  'promoted' => 'Log entry flagged as an open issue.',
];
$flashSuccess = $flashMessages[$_GET['msg'] ?? ''] ?? '';

$buildSelfUrl = static fn(array $extra = []): string => buildUrl('./view.php', array_merge([
  'id' => $id > 0 ? $id : null,
  'from' => $from !== '' ? $from : null,
], $extra));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
  if (!verifyCsrf('admin_logbook', $_POST['csrf_token'] ?? null)) {
    $flashError = 'Security token expired. Please refresh and try again.';
  } else {
    $action = (string) ($_POST['action'] ?? '');
    $adminUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

    try {
      switch ($action) {
        case 'update_issue':
          TechLogbookRepository::updateIssue($pdo, $id, [
            'issue_status' => $_POST['issue_status'] ?? 'open',
            'severity' => $_POST['severity'] ?? 'normal',
            'issue_summary' => $_POST['issue_summary'] ?? '',
            'admin_notes' => $_POST['admin_notes'] ?? '',
            'show_admin_notes_public' => !empty($_POST['show_admin_notes_public']),
          ], $adminUserId);
          redirect($buildSelfUrl(['msg' => 'updated']));

        case 'quick_status':
          $newStatus = (string) ($_POST['new_status'] ?? '');
          if (TechLogbookRepository::updateIssueStatus($pdo, $id, $newStatus, $adminUserId)) {
            redirect($buildSelfUrl(['msg' => 'updated']));
          }
          break;

        case 'promote_to_issue':
          $severity = (string) ($_POST['severity'] ?? 'normal');
          TechLogbookRepository::promoteToIssue($pdo, $id, $severity);
          redirect($buildSelfUrl(['msg' => 'promoted']));

        case 'delete_log':
          TechLogbookRepository::deleteLog($pdo, $id);
          $returnTab = $from !== '' ? $from : 'logs';
          redirect('./index.php?tab=' . $returnTab . '&msg=deleted');
      }
    } catch (Throwable $e) {
      error_log('Admin Logbook View Action Error: ' . $e->getMessage());
      $flashError = 'Database error: ' . $e->getMessage();
    }
  }
}

$entry = null;
$dbLoadError = '';
if ($id > 0) {
  try {
    $entry = TechLogbookRepository::findById($pdo, $id);
  } catch (Throwable $e) {
    error_log('Admin Logbook View Load Error: ' . $e->getMessage());
    $dbLoadError = 'Could not load logbook entry: ' . $e->getMessage();
  }
}

if ($entry === null && $dbLoadError === '') {
  http_response_code(404);
}

$backTab = $from !== '' ? $from : ($entry && !empty($entry['is_issue']) ? 'issues' : 'logs');
$backUrl = $backTab === 'issues' ? './index.php?tab=issues&status=active' : './index.php?tab=logs';
$backLabel = $backTab === 'issues' ? 'Back to Issue Tracker' : 'Back to All Logs';

$csrfInput = csrfField('admin_logbook');
$actionUrl = e($buildSelfUrl());
$severities = TechLogbookRepository::getSeverities();
$issueStatuses = TechLogbookRepository::getIssueStatuses();

require_once __DIR__ . '/../../../templates/dashboard/header.php';
?>

<div class="max-w-4xl mx-auto space-y-6">

  <!-- Top Navigation & Actions -->
  <div class="flex flex-wrap items-center justify-between gap-3">
    <a href="<?= e($backUrl); ?>"
      class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition shadow-sm">
      <span>&larr;</span>
      <span><?= e($backLabel); ?></span>
    </a>

    <?php if ($entry !== null):
      $publicEntryUrl = getAppUrl('/logbook/view.php?id=' . (int) $entry['id']);
    ?>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-copy-url="<?= e($publicEntryUrl); ?>" onclick="copyPublicEntryUrl(this)"
          class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer">
          <span>Copy Public Link</span>
        </button>
        <a href="<?= e('/logbook/view.php?id=' . (int) $entry['id']); ?>" target="_blank" rel="noopener noreferrer"
          class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-xs font-semibold text-white transition">
          <span>Open Public View</span>
          <span>&nearr;</span>
        </a>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($flashSuccess !== ''): ?>
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 p-4 rounded-r-xl shadow-sm flex items-center justify-between text-sm">
      <span><?= e($flashSuccess); ?></span>
      <a href="<?= $actionUrl; ?>" class="font-bold text-emerald-700 hover:text-emerald-900 px-2">&times;</a>
    </div>
  <?php endif; ?>

  <?php if ($flashError !== '' || $dbLoadError !== ''): ?>
    <div class="bg-red-50 border-l-4 border-red-500 text-red-900 p-4 rounded-r-xl shadow-sm text-sm">
      <?= e($flashError !== '' ? $flashError : $dbLoadError); ?>
    </div>
  <?php endif; ?>

  <?php if ($entry === null): ?>
    <?php if ($dbLoadError === ''): ?>
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center space-y-3">
        <div class="text-3xl">🔍</div>
        <h2 class="text-lg font-bold text-slate-900">Logbook entry not found</h2>
        <p class="text-xs text-slate-500">This entry may have been deleted or the ID is invalid.</p>
        <div class="pt-2">
          <a href="<?= e($backUrl); ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold transition">
            &larr; <?= e($backLabel); ?>
          </a>
        </div>
      </div>
    <?php endif; ?>
  <?php else:
    $entryId = (int) $entry['id'];
    $isIssue = !empty($entry['is_issue']);
    $status = $entry['issue_status'] ?? 'open';
    $severity = $entry['severity'] ?? 'normal';
    $outcomeMeta = TechLogbookRepository::getOutcomeMeta($entry['outcome']);
    $locationLabel = TechLogbookRepository::getServiceLabel($entry['service_key']);
    $areaLabel = TechLogbookRepository::getPostLabel($entry['service_key'], $entry['tech_post']);
  ?>
    <article class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
      <div class="p-5 sm:p-6 space-y-5">

        <!-- Header & Quick Status Actions -->
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 border-b border-slate-100 pb-4">
          <div class="space-y-1">
            <div class="text-xs font-mono font-bold text-slate-400">Entry #<?= $entryId; ?></div>
            <h2 class="text-xl font-bold text-slate-900 leading-snug">
              <?= e($isIssue ? ($entry['issue_summary'] ?: 'Reported Issue') : "{$locationLabel} — {$areaLabel}"); ?>
            </h2>
          </div>

          <?php if ($isIssue): ?>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <?php if ($status !== 'in_progress'): ?>
                <form method="POST" action="<?= $actionUrl; ?>">
                  <?= $csrfInput; ?>
                  <input type="hidden" name="action" value="quick_status">
                  <input type="hidden" name="id" value="<?= $entryId; ?>">
                  <input type="hidden" name="new_status" value="in_progress">
                  <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition cursor-pointer">
                    Mark In Progress
                  </button>
                </form>
              <?php endif; ?>

              <?php if ($status !== 'resolved'): ?>
                <form method="POST" action="<?= $actionUrl; ?>">
                  <?= $csrfInput; ?>
                  <input type="hidden" name="action" value="quick_status">
                  <input type="hidden" name="id" value="<?= $entryId; ?>">
                  <input type="hidden" name="new_status" value="resolved">
                  <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer">
                    Mark Resolved
                  </button>
                </form>
              <?php else: ?>
                <form method="POST" action="<?= $actionUrl; ?>">
                  <?= $csrfInput; ?>
                  <input type="hidden" name="action" value="quick_status">
                  <input type="hidden" name="id" value="<?= $entryId; ?>">
                  <input type="hidden" name="new_status" value="open">
                  <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition cursor-pointer">
                    Reopen
                  </button>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Notes -->
        <div>
          <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Volunteer Notes</div>
          <div class="text-sm text-slate-800 whitespace-pre-line bg-slate-50 rounded-xl p-4 border border-slate-200/70 leading-relaxed"><?= e($entry['notes']); ?></div>
        </div>

        <!-- Metadata Grid -->
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 bg-slate-50/70 rounded-xl p-4 sm:p-5 border border-slate-200/80 text-xs">
          <div>
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Location</dt>
            <dd class="mt-1.5">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold border <?= TechLogbookRepository::getServiceBadgeClasses($entry['service_key']); ?>">
                <?= e($locationLabel); ?>
              </span>
            </dd>
          </div>
          <div>
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Role</dt>
            <dd class="mt-1.5">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-white border border-slate-200 text-slate-700">
                <?= e($areaLabel); ?>
              </span>
            </dd>
          </div>
          <div>
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Outcome</dt>
            <dd class="mt-1.5">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold <?= $outcomeMeta['badge_classes']; ?>">
                <?= $outcomeMeta['label']; ?>
              </span>
            </dd>
          </div>
          <?php if ($isIssue): ?>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Issue Status</dt>
              <dd class="mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= TechLogbookRepository::getStatusBadgeClasses($status); ?>">
                  <?= e(TechLogbookRepository::getStatusLabel($status)); ?>
                </span>
              </dd>
            </div>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Priority</dt>
              <dd class="mt-1.5">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= TechLogbookRepository::getSeverityBadgeClasses($severity); ?>">
                  <?= e(TechLogbookRepository::getSeverityLabel($severity)); ?>
                </span>
              </dd>
            </div>
          <?php endif; ?>
          <div>
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Service / Rehearsal Date</dt>
            <dd class="mt-1.5 font-semibold text-slate-800"><?= e(date('D, M j, Y', strtotime($entry['service_date']))); ?></dd>
          </div>
          <div>
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Reported By</dt>
            <dd class="mt-1.5 font-semibold text-slate-800"><?= e($entry['volunteer_name']); ?></dd>
          </div>
          <div>
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Logged At</dt>
            <dd class="mt-1.5 text-slate-700"><?= e(date('M j, Y g:i a', strtotime($entry['created_at']))); ?></dd>
          </div>
          <div>
            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Last Updated</dt>
            <dd class="mt-1.5 text-slate-700"><?= e(date('M j, Y g:i a', strtotime($entry['updated_at']))); ?></dd>
          </div>
          <?php if ($isIssue): ?>
            <div>
              <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Email Alert</dt>
              <dd class="mt-1.5">
                <?php if (!empty($entry['notified_at'])): ?>
                  <span class="text-emerald-700 font-medium">Emailed <?= e(date('M j, Y g:i a', strtotime($entry['notified_at']))); ?></span>
                <?php elseif (!empty($entry['notification_error'])): ?>
                  <span class="text-rose-600 font-medium">Failed: <?= e($entry['notification_error']); ?></span>
                <?php else: ?>
                  <span class="text-slate-500">Not emailed</span>
                <?php endif; ?>
              </dd>
            </div>
            <?php if (!empty($entry['resolved_at'])): ?>
              <div>
                <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Closed At</dt>
                <dd class="mt-1.5 text-emerald-700 font-medium"><?= e(date('M j, Y g:i a', strtotime($entry['resolved_at']))); ?></dd>
              </div>
            <?php endif; ?>
          <?php endif; ?>
        </dl>

      </div>

      <!-- Management Actions Footer -->
      <div class="bg-slate-50 border-t border-slate-200 p-5 sm:p-6 space-y-4">
        <?php if ($isIssue): ?>
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Issue Management</h3>
          <form method="POST" action="<?= $actionUrl; ?>" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <?= $csrfInput; ?>
            <input type="hidden" name="action" value="update_issue">
            <input type="hidden" name="id" value="<?= $entryId; ?>">

            <div>
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
              <select name="issue_status" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                <?php foreach ($issueStatuses as $stKey => $stLabel): ?>
                  <option value="<?= e($stKey); ?>" <?= $status === $stKey ? 'selected' : ''; ?>><?= e($stLabel); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div>
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Priority</label>
              <select name="severity" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                <?php foreach ($severities as $svKey => $svLabel): ?>
                  <option value="<?= e($svKey); ?>" <?= $severity === $svKey ? 'selected' : ''; ?>><?= e($svLabel); ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="md:col-span-2">
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Issue Summary</label>
              <input type="text" name="issue_summary" maxlength="255" value="<?= e($entry['issue_summary']); ?>"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
            </div>

            <div class="md:col-span-4">
              <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tech Director Notes / Resolution</label>
              <textarea name="admin_notes" rows="3" placeholder="Troubleshooting steps, parts ordered, fix applied..."
                class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white"><?= e($entry['admin_notes']); ?></textarea>
            </div>

            <div class="md:col-span-4 flex flex-wrap items-center justify-between gap-3">
              <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                <input type="checkbox" name="show_admin_notes_public" value="1"
                  <?= !empty($entry['show_admin_notes_public']) ? 'checked' : ''; ?>
                  class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Show this note to volunteers on the public logbook</span>
              </label>

              <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold transition cursor-pointer">
                Save Changes
              </button>
            </div>
          </form>
        <?php else: ?>
          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
              <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Flag This Entry</h3>
              <p class="text-xs text-slate-500 mt-0.5">Promote this logbook note to an open issue if it needs follow-up.</p>
            </div>

            <form method="POST" action="<?= $actionUrl; ?>" class="flex items-center gap-2">
              <?= $csrfInput; ?>
              <input type="hidden" name="action" value="promote_to_issue">
              <input type="hidden" name="id" value="<?= $entryId; ?>">
              <select name="severity" class="border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                <?php foreach ($severities as $svKey => $svLabel): ?>
                  <option value="<?= e($svKey); ?>" <?= $svKey === 'normal' ? 'selected' : ''; ?>><?= e($svLabel); ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="px-3.5 py-2 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition cursor-pointer">
                Flag as Issue
              </button>
            </form>
          </div>
        <?php endif; ?>

        <div class="pt-3 border-t border-slate-200/80 flex justify-end">
          <form method="POST" action="<?= $actionUrl; ?>" onsubmit="return confirm('Permanently delete this entry?');">
            <?= $csrfInput; ?>
            <input type="hidden" name="action" value="delete_log">
            <input type="hidden" name="id" value="<?= $entryId; ?>">
            <button type="submit" class="text-xs font-semibold text-slate-400 hover:text-red-600 transition cursor-pointer">
              Delete Entry
            </button>
          </form>
        </div>
      </div>
    </article>
  <?php endif; ?>

</div>

<script>
  function copyPublicEntryUrl(buttonEl) {
    const urlText = buttonEl.dataset.copyUrl || '';
    copyTextToClipboard(urlText, () => {
      const span = buttonEl.querySelector('span');
      const original = span.textContent;
      span.textContent = 'Copied!';
      buttonEl.classList.add('border-emerald-400', 'text-emerald-700', 'bg-emerald-50');
      setTimeout(() => {
        span.textContent = original;
        buttonEl.classList.remove('border-emerald-400', 'text-emerald-700', 'bg-emerald-50');
      }, 2000);
    });
  }
</script>

<?php
require_once __DIR__ . '/../../../templates/dashboard/footer.php';
