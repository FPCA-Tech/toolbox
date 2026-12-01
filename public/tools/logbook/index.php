<?php
// public/tools/logbook/index.php

define('REQUIRE_AUTH', true);

require_once __DIR__ . '/../../../config/bootstrap.php';
require_once __DIR__ . '/../../../includes/TechLogbookRepository.php';
require_once __DIR__ . '/../../../includes/Mailer.php';

$db = Database::getConnection();
$services = TechLogbookRepository::getServices();
$allPosts = TechLogbookRepository::getAllPosts();
$severities = TechLogbookRepository::getSeverities();
$issueStatuses = TechLogbookRepository::getIssueStatuses();

if (empty($_SESSION['admin_logbook_csrf'])) {
  $_SESSION['admin_logbook_csrf'] = bin2hex(random_bytes(24));
}
$csrfToken = $_SESSION['admin_logbook_csrf'];

// Preserve current tab & filter query params on POST redirects
$tab = ($_GET['tab'] ?? 'issues') === 'logs' ? 'logs' : 'issues';
$filterStatus = $_GET['status'] ?? 'active';
$filterService = $_GET['service'] ?? '';
$filterPost = $_GET['post'] ?? '';
$filterOutcome = $_GET['outcome'] ?? '';
$filterSearch = trim((string) ($_GET['q'] ?? ''));
$highlightId = isset($_GET['highlight']) ? (int) $_GET['highlight'] : 0;

$buildRedirectUrl = static function (array $extra = []) use ($tab, $filterStatus, $filterService, $filterPost, $filterOutcome, $filterSearch): string {
  $params = array_filter([
    'tab' => $tab,
    'status' => $tab === 'issues' ? $filterStatus : null,
    'service' => $filterService !== '' ? $filterService : null,
    'post' => $filterPost !== '' ? $filterPost : null,
    'outcome' => $tab === 'logs' && $filterOutcome !== '' ? $filterOutcome : null,
    'q' => $filterSearch !== '' ? $filterSearch : null,
  ], static fn($v) => $v !== null && $v !== '');
  $params = array_merge($params, $extra);
  return './index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
};

$flashError = '';
$flashSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $submittedCsrf = (string) ($_POST['csrf_token'] ?? '');
  if (!hash_equals($csrfToken, $submittedCsrf)) {
    $flashError = 'Security token expired. Please refresh and try again.';
  } else {
    $action = $_POST['action'] ?? '';
    $adminUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

    try {
      if ($action === 'update_issue') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
          TechLogbookRepository::updateIssue($db, $id, [
            'issue_status' => $_POST['issue_status'] ?? 'open',
            'severity' => $_POST['severity'] ?? 'normal',
            'issue_summary' => $_POST['issue_summary'] ?? '',
            'admin_notes' => $_POST['admin_notes'] ?? '',
            'show_admin_notes_public' => !empty($_POST['show_admin_notes_public']),
          ], $adminUserId);
          header('Location: ' . $buildRedirectUrl(['msg' => 'updated', 'highlight' => $id]));
          exit;
        }
      } elseif ($action === 'quick_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = (string) ($_POST['new_status'] ?? '');
        $existing = $id > 0 ? TechLogbookRepository::findById($db, $id) : null;
        if ($existing && array_key_exists($newStatus, $issueStatuses)) {
          TechLogbookRepository::updateIssue($db, $id, [
            'issue_status' => $newStatus,
            'severity' => $existing['severity'] ?? 'normal',
            'issue_summary' => $existing['issue_summary'] ?? '',
            'admin_notes' => $existing['admin_notes'] ?? '',
            'show_admin_notes_public' => !empty($existing['show_admin_notes_public']),
          ], $adminUserId);
          header('Location: ' . $buildRedirectUrl(['msg' => 'updated', 'highlight' => $id]));
          exit;
        }
      } elseif ($action === 'promote_to_issue') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
          TechLogbookRepository::promoteToIssue($db, $id, 'normal');
          header('Location: ./index.php?tab=issues&status=active&msg=promoted&highlight=' . $id);
          exit;
        }
      } elseif ($action === 'delete_log') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
          TechLogbookRepository::deleteLog($db, $id);
          header('Location: ' . $buildRedirectUrl(['msg' => 'deleted']));
          exit;
        }
      } elseif ($action === 'test_email') {
        $baseUrl = defined('APP_URL') && APP_URL !== ''
          ? APP_URL
          : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
            . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $res = Mailer::sendTestEmail($baseUrl . '/tools/logbook/');
        if ($res['sent']) {
          header('Location: ' . $buildRedirectUrl(['msg' => 'test_sent']));
          exit;
        }
        $flashError = 'Test email failed: ' . ($res['error'] ?? 'Unknown error');
      }
    } catch (Throwable $e) {
      error_log('Admin Logbook Action Error: ' . $e->getMessage());
      $flashError = 'Database error: ' . $e->getMessage();
    }
  }
}

$msgKey = $_GET['msg'] ?? '';
if ($msgKey === 'updated') $flashSuccess = 'Issue updated successfully.';
if ($msgKey === 'promoted') $flashSuccess = 'Log entry flagged as an open issue.';
if ($msgKey === 'deleted') $flashSuccess = 'Entry deleted.';
if ($msgKey === 'test_sent') $flashSuccess = 'Test notification email sent!';

$stats = [
  'open_count' => 0,
  'in_progress_count' => 0,
  'resolved_count' => 0,
  'urgent_active_count' => 0,
  'total_logs' => 0,
  'good_last_30' => 0,
  'bad_last_30' => 0,
];
$rows = [];
$dbLoadError = '';

try {
  $stats = TechLogbookRepository::getAdminStats($db);
  $rows = TechLogbookRepository::queryLogs($db, [
    'only_issues' => ($tab === 'issues'),
    'issue_status' => $filterStatus,
    'service_key' => $filterService,
    'tech_post' => $filterPost,
    'outcome' => $filterOutcome,
    'search' => $filterSearch,
  ], 150);
} catch (Throwable $e) {
  error_log('Admin Logbook Load Error: ' . $e->getMessage());
  $dbLoadError = 'Could not load tech logbook records: ' . $e->getMessage();
}

$publicLogbookUrl = (defined('APP_URL') && APP_URL !== ''
  ? APP_URL
  : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'))) . '/logbook/';

require_once __DIR__ . '/../../../templates/dashboard/header.php';
?>

<div class="max-w-6xl mx-auto space-y-6">

  <!-- Public Link & Notification Bar -->
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div class="space-y-1">
      <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Public Volunteer Form:</span>
        <code id="publicUrlText" class="text-xs bg-slate-100 text-slate-800 px-2.5 py-1 rounded-md border border-slate-200 font-mono">
          <?= htmlspecialchars($publicLogbookUrl); ?>
        </code>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
        <span class="font-semibold text-slate-600">Issue Alerts:</span>
        <span class="<?= Mailer::isConfigured() ? 'text-emerald-700 font-medium' : 'text-amber-700 font-medium'; ?>">
          <?= htmlspecialchars(Mailer::getTransportSummary()); ?>
        </span>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
      <button type="button" onclick="copyPublicUrl(this)"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition cursor-pointer">
        <span>Copy Volunteer Link</span>
      </button>
      <a href="/logbook/" target="_blank" rel="noopener noreferrer"
        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-xs font-semibold text-white transition">
        <span>Open Public Logbook</span>
        <span>&nearr;</span>
      </a>
      <?php if (Mailer::isConfigured()): ?>
        <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>" class="inline">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
          <input type="hidden" name="action" value="test_email">
          <button type="submit"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-blue-200 bg-blue-50 hover:bg-blue-100 text-xs font-semibold text-blue-700 transition cursor-pointer">
            <span>Send Test Email</span>
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($flashSuccess !== ''): ?>
    <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 p-4 rounded-r-xl shadow-sm flex items-center justify-between text-sm">
      <span><?= htmlspecialchars($flashSuccess); ?></span>
      <a href="<?= htmlspecialchars($buildRedirectUrl()); ?>" class="font-bold text-emerald-700 hover:text-emerald-900 px-2">&times;</a>
    </div>
  <?php endif; ?>

  <?php if ($flashError !== '' || $dbLoadError !== ''): ?>
    <div class="bg-red-50 border-l-4 border-red-500 text-red-900 p-4 rounded-r-xl shadow-sm text-sm">
      <?= htmlspecialchars($flashError !== '' ? $flashError : $dbLoadError); ?>
    </div>
  <?php endif; ?>

  <!-- Summary KPI Cards -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <a href="?tab=issues&status=open" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-amber-300 transition block">
      <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Open Issues</div>
      <div class="mt-2 flex items-baseline gap-2">
        <span class="text-2xl font-extrabold text-amber-600"><?= $stats['open_count']; ?></span>
        <?php if ($stats['urgent_active_count'] > 0): ?>
          <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">
            <?= $stats['urgent_active_count']; ?> Urgent
          </span>
        <?php endif; ?>
      </div>
    </a>

    <a href="?tab=issues&status=in_progress" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-blue-300 transition block">
      <div class="text-xs font-bold uppercase tracking-wider text-slate-400">In Progress</div>
      <div class="mt-2 text-2xl font-extrabold text-blue-600"><?= $stats['in_progress_count']; ?></div>
    </a>

    <a href="?tab=issues&status=resolved" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-emerald-300 transition block">
      <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Resolved</div>
      <div class="mt-2 text-2xl font-extrabold text-emerald-600"><?= $stats['resolved_count']; ?></div>
    </a>

    <a href="?tab=logs" class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm hover:border-slate-300 transition block">
      <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Last 30 Days</div>
      <div class="mt-2 flex items-baseline gap-2">
        <span class="text-2xl font-extrabold text-slate-800"><?= $stats['good_last_30'] + $stats['bad_last_30']; ?></span>
        <span class="text-xs text-slate-500">
          (<?= $stats['good_last_30']; ?> good / <?= $stats['bad_last_30']; ?> rough)
        </span>
      </div>
    </a>
  </div>

  <!-- Tabs & Filters -->
  <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="border-b border-slate-200 px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4 bg-slate-50/60">
      <div class="flex space-x-6">
        <a href="?tab=issues&status=active"
          class="py-3.5 text-sm font-bold border-b-2 transition <?= $tab === 'issues' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
          Issue Tracker
          <?php $activeTotal = $stats['open_count'] + $stats['in_progress_count']; ?>
          <span class="ml-1.5 px-2 py-0.5 rounded-full text-[11px] <?= $activeTotal > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600'; ?>">
            <?= $activeTotal; ?>
          </span>
        </a>
        <a href="?tab=logs"
          class="py-3.5 text-sm font-bold border-b-2 transition <?= $tab === 'logs' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-800'; ?>">
          All Service Logs
          <span class="ml-1.5 px-2 py-0.5 rounded-full text-[11px] bg-slate-200 text-slate-600">
            <?= $stats['total_logs']; ?>
          </span>
        </a>
      </div>
    </div>

    <form method="GET" action="./index.php" class="p-4 sm:p-5 border-b border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 bg-white">
      <input type="hidden" name="tab" value="<?= htmlspecialchars($tab); ?>">

      <?php if ($tab === 'issues'): ?>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Issue Status</label>
          <select name="status" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
            <option value="active" <?= $filterStatus === 'active' ? 'selected' : ''; ?>>Active (Open &amp; In Progress)</option>
            <option value="open" <?= $filterStatus === 'open' ? 'selected' : ''; ?>>Open Only</option>
            <option value="in_progress" <?= $filterStatus === 'in_progress' ? 'selected' : ''; ?>>In Progress Only</option>
            <option value="resolved" <?= $filterStatus === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
            <option value="dismissed" <?= $filterStatus === 'dismissed' ? 'selected' : ''; ?>>Dismissed</option>
            <option value="all" <?= $filterStatus === 'all' ? 'selected' : ''; ?>>All Issues</option>
          </select>
        </div>
      <?php else: ?>
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Service Outcome</label>
          <select name="outcome" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
            <option value="">All Outcomes</option>
            <option value="good" <?= $filterOutcome === 'good' ? 'selected' : ''; ?>>Went Well</option>
            <option value="bad" <?= $filterOutcome === 'bad' ? 'selected' : ''; ?>>Had Issues</option>
          </select>
        </div>
      <?php endif; ?>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Service / Event</label>
        <select name="service" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Services</option>
          <?php foreach ($services as $sKey => $svc): ?>
            <option value="<?= htmlspecialchars($sKey); ?>" <?= $filterService === $sKey ? 'selected' : ''; ?>>
              <?= htmlspecialchars($svc['short_label']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Tech Post</label>
        <select name="post" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
          <option value="">All Posts</option>
          <?php foreach ($allPosts as $pKey => $pLabel): ?>
            <option value="<?= htmlspecialchars($pKey); ?>" <?= $filterPost === $pKey ? 'selected' : ''; ?>>
              <?= htmlspecialchars($pLabel); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Search</label>
        <input type="text" name="q" value="<?= htmlspecialchars($filterSearch); ?>" placeholder="Name, note, keyword..."
          class="w-full border border-slate-300 rounded-lg px-3 py-2 text-xs font-medium bg-white">
      </div>

      <div class="flex items-end gap-2">
        <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs py-2 px-3 rounded-lg transition cursor-pointer">
          Filter
        </button>
        <a href="?tab=<?= htmlspecialchars($tab); ?>" class="px-3 py-2 border border-slate-300 rounded-lg text-xs font-semibold text-slate-600 hover:bg-slate-50 transition">
          Reset
        </a>
      </div>
    </form>

    <!-- Results -->
    <div class="p-4 sm:p-6">
      <?php if (empty($rows)): ?>
        <div class="text-center py-12 text-slate-500">
          <p class="text-sm font-semibold text-slate-700">No matching <?= $tab === 'issues' ? 'issues' : 'log entries'; ?> found.</p>
          <p class="text-xs text-slate-400 mt-1">Try adjusting your filters or check the other tab.</p>
        </div>
      <?php elseif ($tab === 'issues'): ?>
        <div class="space-y-4">
          <?php foreach ($rows as $row):
            $id = (int) $row['id'];
            $status = $row['issue_status'] ?? 'open';
            $severity = $row['severity'] ?? 'normal';
            $isHighlighted = ($highlightId === $id);
            $svcLabel = TechLogbookRepository::getServiceLabel($row['service_key']);
            $postLabel = TechLogbookRepository::getPostLabel($row['service_key'], $row['tech_post']);
            $svcBadge = $services[$row['service_key']]['badge_classes'] ?? 'bg-slate-100 text-slate-700 border-slate-200';

            $statusClasses = match ($status) {
              'in_progress' => 'bg-blue-100 text-blue-800',
              'resolved' => 'bg-emerald-100 text-emerald-800',
              'dismissed' => 'bg-slate-200 text-slate-600',
              default => 'bg-amber-100 text-amber-800',
            };
            $severityClasses = match ($severity) {
              'urgent' => 'bg-red-100 text-red-800',
              'low' => 'bg-slate-100 text-slate-600',
              default => 'bg-orange-50 text-orange-700',
            };
          ?>
            <div class="rounded-xl border <?= $isHighlighted ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200'; ?> bg-white p-4 sm:p-5 shadow-sm">
              <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div class="space-y-2 flex-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-mono text-slate-400">#<?= $id; ?></span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= $statusClasses; ?>">
                      <?= htmlspecialchars($issueStatuses[$status] ?? $status); ?>
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide <?= $severityClasses; ?>">
                      <?= htmlspecialchars($severities[$severity] ?? $severity); ?>
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold border <?= $svcBadge; ?>">
                      <?= htmlspecialchars($svcLabel); ?>
                    </span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700">
                      <?= htmlspecialchars($postLabel); ?>
                    </span>
                  </div>

                  <h3 class="text-base font-bold text-slate-900">
                    <?= htmlspecialchars($row['issue_summary'] ?: 'Reported Issue'); ?>
                  </h3>

                  <p class="text-sm text-slate-700 whitespace-pre-line bg-slate-50 rounded-lg p-3 border border-slate-100"><?= htmlspecialchars($row['notes']); ?></p>

                  <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                    <span>Service Date: <strong class="text-slate-700"><?= htmlspecialchars(date('D, M j, Y', strtotime($row['service_date']))); ?></strong></span>
                    <span>Reported by: <strong class="text-slate-700"><?= htmlspecialchars($row['volunteer_name']); ?></strong></span>
                    <span>Outcome: <strong class="<?= $row['outcome'] === 'bad' ? 'text-rose-600' : 'text-emerald-600'; ?>"><?= $row['outcome'] === 'bad' ? 'Had Issues' : 'Went Well'; ?></strong></span>
                    <?php if (!empty($row['notified_at'])): ?>
                      <span class="text-emerald-700">Alert emailed <?= htmlspecialchars(date('M j, g:i a', strtotime($row['notified_at']))); ?></span>
                    <?php elseif (!empty($row['notification_error'])): ?>
                      <span class="text-rose-600" title="<?= htmlspecialchars($row['notification_error']); ?>">Email failed: <?= htmlspecialchars($row['notification_error']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($row['resolved_at'])): ?>
                      <span class="text-emerald-700">Closed <?= htmlspecialchars(date('M j, Y g:i a', strtotime($row['resolved_at']))); ?></span>
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Quick Status Actions -->
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                  <?php if ($status !== 'in_progress'): ?>
                    <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
                      <input type="hidden" name="action" value="quick_status">
                      <input type="hidden" name="id" value="<?= $id; ?>">
                      <input type="hidden" name="new_status" value="in_progress">
                      <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition cursor-pointer">
                        Mark In Progress
                      </button>
                    </form>
                  <?php endif; ?>

                  <?php if ($status !== 'resolved'): ?>
                    <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
                      <input type="hidden" name="action" value="quick_status">
                      <input type="hidden" name="id" value="<?= $id; ?>">
                      <input type="hidden" name="new_status" value="resolved">
                      <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-bold transition cursor-pointer">
                        Mark Resolved
                      </button>
                    </form>
                  <?php else: ?>
                    <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
                      <input type="hidden" name="action" value="quick_status">
                      <input type="hidden" name="id" value="<?= $id; ?>">
                      <input type="hidden" name="new_status" value="open">
                      <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-bold transition cursor-pointer">
                        Reopen
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Detailed Management Form -->
              <details class="mt-4 pt-3 border-t border-slate-100" <?= $isHighlighted ? 'open' : ''; ?>>
                <summary class="text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer select-none">
                  Edit Status, Priority &amp; Resolution Notes
                </summary>

                <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>" class="mt-3 grid grid-cols-1 md:grid-cols-4 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200/70">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
                  <input type="hidden" name="action" value="update_issue">
                  <input type="hidden" name="id" value="<?= $id; ?>">

                  <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                    <select name="issue_status" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                      <?php foreach ($issueStatuses as $stKey => $stLabel): ?>
                        <option value="<?= htmlspecialchars($stKey); ?>" <?= $status === $stKey ? 'selected' : ''; ?>>
                          <?= htmlspecialchars($stLabel); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Priority</label>
                    <select name="severity" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                      <?php foreach ($severities as $svKey => $svLabel): ?>
                        <option value="<?= htmlspecialchars($svKey); ?>" <?= $severity === $svKey ? 'selected' : ''; ?>>
                          <?= htmlspecialchars($svLabel); ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="md:col-span-2">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Issue Summary</label>
                    <input type="text" name="issue_summary" maxlength="255" value="<?= htmlspecialchars((string) ($row['issue_summary'] ?? '')); ?>"
                      class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white">
                  </div>

                  <div class="md:col-span-4">
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tech Director Notes / Resolution</label>
                    <textarea name="admin_notes" rows="2" placeholder="Troubleshooting steps, parts ordered, fix applied..."
                      class="w-full border border-slate-300 rounded-lg px-2.5 py-2 text-xs bg-white"><?= htmlspecialchars((string) ($row['admin_notes'] ?? '')); ?></textarea>
                  </div>

                  <div class="md:col-span-4 flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                      <input type="checkbox" name="show_admin_notes_public" value="1"
                        <?= !empty($row['show_admin_notes_public']) ? 'checked' : ''; ?>
                        class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                      <span>Show this note to volunteers on the public logbook while issue is active</span>
                    </label>

                    <div class="flex items-center gap-2">
                      <button type="submit" class="px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold transition cursor-pointer">
                        Save Changes
                      </button>
                    </div>
                  </div>
                </form>

                <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>" onsubmit="return confirm('Permanently delete this entry?');" class="mt-2 text-right">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
                  <input type="hidden" name="action" value="delete_log">
                  <input type="hidden" name="id" value="<?= $id; ?>">
                  <button type="submit" class="text-[11px] font-semibold text-slate-400 hover:text-red-600 transition cursor-pointer">
                    Delete Entry
                  </button>
                </form>
              </details>
            </div>
          <?php endforeach; ?>
        </div>

      <?php else: ?>
        <!-- All Service Logs Tab -->
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-slate-200 text-sm text-left">
            <thead class="bg-slate-50 text-slate-400 font-bold text-[10px] uppercase tracking-widest">
              <tr>
                <th class="px-4 py-3">Date / Service</th>
                <th class="px-4 py-3">Post / Volunteer</th>
                <th class="px-4 py-3">Outcome</th>
                <th class="px-4 py-3">Notes</th>
                <th class="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
              <?php foreach ($rows as $row):
                $id = (int) $row['id'];
                $svcLabel = TechLogbookRepository::getServiceLabel($row['service_key'], true);
                $postLabel = TechLogbookRepository::getPostLabel($row['service_key'], $row['tech_post']);
              ?>
                <tr class="hover:bg-slate-50/70 transition-colors align-top">
                  <td class="px-4 py-3.5 whitespace-nowrap">
                    <div class="font-bold text-slate-900 text-xs"><?= htmlspecialchars(date('M j, Y', strtotime($row['service_date']))); ?></div>
                    <div class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($svcLabel); ?></div>
                  </td>
                  <td class="px-4 py-3.5 whitespace-nowrap">
                    <div class="font-semibold text-slate-800 text-xs"><?= htmlspecialchars($postLabel); ?></div>
                    <div class="text-[11px] text-slate-500 mt-0.5"><?= htmlspecialchars($row['volunteer_name']); ?></div>
                  </td>
                  <td class="px-4 py-3.5 whitespace-nowrap">
                    <?php if ($row['outcome'] === 'good'): ?>
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800">👍 Went Well</span>
                    <?php else: ?>
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800">⚠️ Had Issues</span>
                    <?php endif; ?>

                    <?php if (!empty($row['is_issue'])): ?>
                      <div class="mt-1">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800">
                          Issue: <?= htmlspecialchars($issueStatuses[$row['issue_status']] ?? $row['issue_status']); ?>
                        </span>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td class="px-4 py-3.5 text-xs text-slate-700 max-w-md whitespace-pre-line"><?= htmlspecialchars($row['notes']); ?></td>
                  <td class="px-4 py-3.5 whitespace-nowrap text-right space-x-2">
                    <?php if (!empty($row['is_issue'])): ?>
                      <a href="?tab=issues&status=all&highlight=<?= $id; ?>"
                        class="inline-block px-2.5 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-semibold">
                        View Issue
                      </a>
                    <?php else: ?>
                      <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
                        <input type="hidden" name="action" value="promote_to_issue">
                        <input type="hidden" name="id" value="<?= $id; ?>">
                        <button type="submit" class="px-2.5 py-1 rounded bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 text-xs font-semibold cursor-pointer">
                          Flag as Issue
                        </button>
                      </form>
                    <?php endif; ?>

                    <form method="POST" action="<?= htmlspecialchars($buildRedirectUrl()); ?>" class="inline" onsubmit="return confirm('Delete this log entry?');">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
                      <input type="hidden" name="action" value="delete_log">
                      <input type="hidden" name="id" value="<?= $id; ?>">
                      <button type="submit" class="px-2 py-1 text-slate-400 hover:text-red-600 text-xs font-semibold cursor-pointer">
                        Delete
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  function copyPublicUrl(buttonEl) {
    const urlText = document.getElementById('publicUrlText').textContent.trim();
    navigator.clipboard.writeText(urlText).then(() => {
      const span = buttonEl.querySelector('span');
      const original = span.textContent;
      span.textContent = 'Copied!';
      buttonEl.classList.add('border-emerald-400', 'text-emerald-700', 'bg-emerald-50');
      setTimeout(() => {
        span.textContent = original;
        buttonEl.classList.remove('border-emerald-400', 'text-emerald-700', 'bg-emerald-50');
      }, 2000);
    }).catch((err) => {
      console.error('Copy failed:', err);
    });
  }
</script>

<?php
require_once __DIR__ . '/../../../templates/dashboard/footer.php';
?>
