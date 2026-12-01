<?php
// public/logbook/index.php

define('REQUIRE_AUTH', false);

require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../includes/TechLogbookRepository.php';
require_once __DIR__ . '/../../includes/Mailer.php';

$db = Database::getConnection();
$services = TechLogbookRepository::getServices();

if (empty($_SESSION['logbook_csrf'])) {
  $_SESSION['logbook_csrf'] = bin2hex(random_bytes(24));
}
$csrfToken = $_SESSION['logbook_csrf'];

$errors = [];
$formData = [
  'service_key' => TechLogbookRepository::getDefaultServiceForTime(),
  'tech_post' => '',
  'service_date' => date('Y-m-d'),
  'volunteer_name' => '',
  'outcome' => 'good',
  'notes' => '',
  'is_issue' => false,
  'issue_summary' => '',
  'severity' => 'normal',
];

$isAdminLoggedIn = isset($auth) && $auth->isLoggedIn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Honeypot spam trap
  if (!empty($_POST['website'])) {
    header('Location: ./index.php?submitted=1');
    exit;
  }

  $submittedToken = (string) ($_POST['csrf_token'] ?? '');
  if (!hash_equals($csrfToken, $submittedToken)) {
    $errors[] = 'Your session expired. Please refresh and try submitting again.';
  }

  $formData = [
    'service_key' => trim((string) ($_POST['service_key'] ?? '')),
    'tech_post' => trim((string) ($_POST['tech_post'] ?? '')),
    'service_date' => trim((string) ($_POST['service_date'] ?? '')),
    'volunteer_name' => trim((string) ($_POST['volunteer_name'] ?? '')),
    'outcome' => trim((string) ($_POST['outcome'] ?? '')),
    'notes' => trim((string) ($_POST['notes'] ?? '')),
    'is_issue' => !empty($_POST['is_issue']),
    'issue_summary' => trim((string) ($_POST['issue_summary'] ?? '')),
    'severity' => trim((string) ($_POST['severity'] ?? 'normal')),
  ];

  if (empty($errors)) {
    try {
      $result = TechLogbookRepository::createLog($db, $formData);
      if (!empty($result['errors'])) {
        $errors = $result['errors'];
      } else {
        $newId = $result['id'];
        $flaggedParam = $formData['is_issue'] ? '1' : '0';

        if ($formData['is_issue'] && $newId > 0) {
          $createdLog = TechLogbookRepository::findById($db, $newId);
          if ($createdLog) {
            $baseUrl = defined('APP_URL') && APP_URL !== ''
              ? APP_URL
              : (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
                . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $trackerUrl = $baseUrl . '/tools/logbook/?highlight=' . $newId;

            $mailResult = Mailer::sendIssueAlert($createdLog, $trackerUrl);
            TechLogbookRepository::recordNotificationResult($db, $newId, $mailResult['sent'], $mailResult['error']);
          }
        }

        // Rotate CSRF token after successful submission
        $_SESSION['logbook_csrf'] = bin2hex(random_bytes(24));
        header('Location: ./index.php?submitted=1&flagged=' . $flaggedParam);
        exit;
      }
    } catch (Throwable $e) {
      error_log('Public Logbook Submit Error: ' . $e->getMessage());
      $errors[] = 'Unable to save your logbook entry right now. Please try again.';
    }
  }
}

$activeIssues = [];
$recentLogs = [];
$loadIssuesError = false;
$loadRecentError = false;
try {
  $activeIssues = TechLogbookRepository::getPublicActiveIssues($db, 25);
} catch (Throwable $e) {
  error_log('Public Logbook Active Issues Error: ' . $e->getMessage());
  $loadIssuesError = true;
}
try {
  $recentLogs = TechLogbookRepository::getPublicLogs($db, [], 25, 0);
} catch (Throwable $e) {
  error_log('Public Logbook Recent Logs Error: ' . $e->getMessage());
  $loadRecentError = true;
}

$submittedSuccess = isset($_GET['submitted']) && $_GET['submitted'] === '1';
$submittedFlagged = isset($_GET['flagged']) && $_GET['flagged'] === '1';

// Ensure initial tech_post falls back cleanly if invalid for selected location
if (!TechLogbookRepository::isValidService($formData['service_key'])) {
  $formData['service_key'] = 'fellowship_hall';
}
$selectedPosts = $services[$formData['service_key']]['posts'];
if (!isset($selectedPosts[$formData['tech_post']])) {
  $formData['tech_post'] = '';
}

// Build lightweight JS map of service -> posts
$servicesForJs = [];
foreach ($services as $key => $svc) {
  $servicesForJs[$key] = [
    'label' => $svc['label'],
    'posts' => $svc['posts'],
  ];
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tech Team Logbook — FPCA Tech</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>📋</text></svg>">
</head>

<body class="min-h-screen flex flex-col bg-slate-100/80 text-slate-800 antialiased">

  <header class="bg-gray-900 text-white shadow-sm">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <img src="/assets/images/logo.png" alt="FPCA Tech" class="h-10 w-auto">
        <div class="border-l border-gray-700 pl-3.5">
          <h1 class="text-base sm:text-lg font-bold tracking-tight leading-tight">Tech Team Logbook</h1>
          <p class="text-xs text-slate-400">Service &amp; Rehearsal Notes</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-3 text-xs">
        <a href="/logbook/history.php" class="inline-flex items-center gap-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-100 font-semibold px-3 py-1.5 rounded-lg transition">
          <span>Logbook History</span>
        </a>
        <?php if ($isAdminLoggedIn): ?>
          <a href="/tools/logbook/?tab=logs" class="inline-flex items-center gap-1.5 bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3 py-1.5 rounded-lg transition">
            <span>Logbook Entries</span>
            <span>&rarr;</span>
          </a>
        <?php else: ?>
          <a href="/tools/logbook/?tab=logs" class="text-slate-400 hover:text-white transition font-medium">
            Tech Director Login &rarr;
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">

    <?php if ($submittedSuccess): ?>
      <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-900 p-4 rounded-r-xl shadow-sm flex items-start justify-between gap-4">
        <div class="flex items-start gap-3">
          <span class="text-xl leading-none">✅</span>
          <div>
            <p class="font-bold text-sm">Thanks! Your logbook entry has been recorded.</p>
            <?php if ($submittedFlagged): ?>
              <p class="text-xs text-emerald-800 mt-1">
                Your flagged issue was added to the active issue list and sent to the Tech Director.
              </p>
            <?php else: ?>
              <p class="text-xs text-emerald-800 mt-1">
                Thank you for serving on the FPCA Tech Team!
              </p>
            <?php endif; ?>
          </div>
        </div>
        <a href="./index.php" class="text-emerald-700 hover:text-emerald-900 font-bold text-lg leading-none px-1">&times;</a>
      </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-900 p-4 rounded-r-xl shadow-sm">
        <p class="font-bold text-sm mb-1">Please fix the following before submitting:</p>
        <ul class="list-disc list-inside text-xs space-y-0.5 text-red-800">
          <?php foreach ($errors as $err): ?>
            <li><?= htmlspecialchars($err); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- Submission Form -->
      <section class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-slate-200/90 p-5 sm:p-7">
        <div class="border-b border-slate-100 pb-4 mb-5">
          <h2 class="text-lg font-bold text-slate-900">Log a Service or Rehearsal</h2>
          <p class="text-xs text-slate-500 mt-1">No login needed. Pick your location, area, and let us know how everything ran.</p>
        </div>

        <form method="POST" action="./index.php" id="logbookForm" class="space-y-6">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken); ?>">
          <!-- Honeypot field -->
          <div class="hidden" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
          </div>

          <!-- 1. Location -->
          <div>
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2.5">
              1. Location <span class="text-red-500">*</span>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <?php foreach ($services as $key => $svc):
                $checked = ($formData['service_key'] === $key);
              ?>
                <label class="cursor-pointer group">
                  <input type="radio" name="service_key" value="<?= htmlspecialchars($key); ?>"
                    class="peer sr-only service-radio"
                    <?= $checked ? 'checked' : ''; ?> required>
                  <div class="h-full p-4 rounded-xl border-2 border-slate-200 bg-white peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-slate-300 transition-all">
                    <div class="text-sm font-bold text-slate-900 leading-snug">
                      <?= htmlspecialchars($svc['label']); ?>
                    </div>
                    <div class="text-xs text-slate-500 mt-1">
                      <?= htmlspecialchars($svc['description']); ?>
                    </div>
                  </div>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- 2. Serving Area -->
          <div>
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2.5">
              2. What area were you serving in? <span class="text-red-500">*</span>
            </label>
            <div id="techPostContainer" class="flex flex-wrap gap-2.5">
              <?php foreach ($selectedPosts as $postKey => $postLabel):
                $isPostChecked = ($formData['tech_post'] === $postKey);
              ?>
                <label class="cursor-pointer">
                  <input type="radio" name="tech_post" value="<?= htmlspecialchars($postKey); ?>"
                    class="peer sr-only" <?= $isPostChecked ? 'checked' : ''; ?> required>
                  <span class="inline-flex items-center px-4 py-2.5 rounded-xl border-2 border-slate-200 bg-white text-sm font-semibold text-slate-700 peer-checked:border-gray-900 peer-checked:bg-gray-900 peer-checked:text-white hover:border-slate-300 transition-all">
                    <?= htmlspecialchars($postLabel); ?>
                  </span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- 3. Date & Name -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="service_date" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                3. Date <span class="text-red-500">*</span>
              </label>
              <input type="date" name="service_date" id="service_date" required
                value="<?= htmlspecialchars($formData['service_date']); ?>"
                class="block w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
            </div>

            <div>
              <label for="volunteer_name" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                4. Your Name <span class="text-red-500">*</span>
              </label>
              <input type="text" name="volunteer_name" id="volunteer_name" required maxlength="120"
                placeholder="e.g. Alex M."
                value="<?= htmlspecialchars($formData['volunteer_name']); ?>"
                class="block w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-800 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition">
            </div>
          </div>

          <!-- 4. Outcome -->
          <div>
            <label class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-2.5">
              5. How did it go? <span class="text-red-500">*</span>
            </label>
            <div class="grid grid-cols-2 gap-3">
              <label class="cursor-pointer">
                <input type="radio" name="outcome" value="good" class="peer sr-only outcome-radio"
                  <?= $formData['outcome'] === 'good' ? 'checked' : ''; ?> required>
                <div class="p-3.5 rounded-xl border-2 border-slate-200 bg-white peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70 hover:border-slate-300 transition-all flex items-center gap-3">
                  <span class="text-2xl">👍</span>
                  <div>
                    <div class="text-sm font-bold text-slate-900">Went Well</div>
                    <div class="text-[11px] text-slate-500">Smooth service / rehearsal</div>
                  </div>
                </div>
              </label>

              <label class="cursor-pointer">
                <input type="radio" name="outcome" value="bad" class="peer sr-only outcome-radio"
                  <?= $formData['outcome'] === 'bad' ? 'checked' : ''; ?> required>
                <div class="p-3.5 rounded-xl border-2 border-slate-200 bg-white peer-checked:border-rose-600 peer-checked:bg-rose-50/70 hover:border-slate-300 transition-all flex items-center gap-3">
                  <span class="text-2xl">⚠️</span>
                  <div>
                    <div class="text-sm font-bold text-slate-900">Had Issues</div>
                    <div class="text-[11px] text-slate-500">Problems or rough spots</div>
                  </div>
                </div>
              </label>
            </div>
          </div>

          <!-- 5. Notes -->
          <div>
            <label for="notes" class="block text-xs font-bold text-slate-500 uppercase tracking-wider mb-1.5">
              6. Notes <span class="text-red-500">*</span>
            </label>
            <textarea name="notes" id="notes" rows="4" required
              placeholder="Share what worked well, anything odd you noticed, mic/ProPresenter/stream notes, or details about an issue..."
              class="block w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm text-slate-800 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"><?= htmlspecialchars($formData['notes']); ?></textarea>
          </div>

          <!-- 6. Flag Issue -->
          <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
            <label class="flex items-start gap-3 cursor-pointer">
              <input type="checkbox" name="is_issue" id="isIssueCheckbox" value="1"
                <?= $formData['is_issue'] ? 'checked' : ''; ?>
                class="mt-0.5 h-4 w-4 rounded border-amber-400 text-amber-600 focus:ring-amber-500">
              <div>
                <span class="text-sm font-bold text-slate-900">🚩 Flag an issue &amp; notify the Tech Director</span>
                <p class="text-xs text-slate-600 mt-0.5">
                  Automatically sends an email alert and adds this to the issue tracker for follow-up.
                </p>
              </div>
            </label>

            <div id="issueDetailsGroup" class="mt-4 pt-4 border-t border-amber-200/80 space-y-3 <?= $formData['is_issue'] ? '' : 'hidden'; ?>">
              <div>
                <label for="issue_summary" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                  Short Issue Title <span class="font-normal text-slate-400">(optional)</span>
                </label>
                <input type="text" name="issue_summary" id="issue_summary" maxlength="255"
                  placeholder="e.g. Handheld Mic 2 cutting out during sermon"
                  value="<?= htmlspecialchars($formData['issue_summary']); ?>"
                  class="block w-full border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-amber-500 outline-none">
              </div>

              <div>
                <label for="severity" class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                  Priority
                </label>
                <select name="severity" id="severity"
                  class="block w-full sm:w-80 border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white focus:ring-2 focus:ring-amber-500 outline-none">
                  <option value="low" <?= $formData['severity'] === 'low' ? 'selected' : ''; ?>>Low (Minor / FYI)</option>
                  <option value="normal" <?= $formData['severity'] === 'normal' ? 'selected' : ''; ?>>Normal (Needs Attention)</option>
                  <option value="urgent" <?= $formData['severity'] === 'urgent' ? 'selected' : ''; ?>>Urgent (Broken / Blocking)</option>
                </select>
              </div>
            </div>
          </div>

          <button type="submit" id="submitBtn"
            class="w-full bg-gray-900 hover:bg-gray-800 text-white font-bold py-3.5 px-5 rounded-xl shadow-sm active:scale-[0.99] transition-all text-sm tracking-wide cursor-pointer">
            <?= $formData['is_issue'] ? 'Submit Log &amp; Flag Issue' : 'Submit Logbook Entry'; ?>
          </button>
        </form>
      </section>

      <!-- Known Active Issues & Recent Entries -->
      <aside class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-slate-200/90 overflow-hidden">
        <!-- Aside Tabs -->
        <div class="flex border-b border-slate-200 bg-slate-50/70 px-4 sm:px-5 pt-3 gap-4" role="tablist">
          <button type="button" id="tabActiveIssues" role="tab" aria-selected="true"
            onclick="switchAsideTab('issues')"
            class="pb-3 text-xs sm:text-sm font-bold border-b-2 border-blue-600 text-blue-700 flex items-center gap-1.5 cursor-pointer transition">
            <span>Active Issues</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] <?= count($activeIssues) > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'; ?>">
              <?= count($activeIssues); ?>
            </span>
          </button>

          <button type="button" id="tabRecentEntries" role="tab" aria-selected="false"
            onclick="switchAsideTab('recent')"
            class="pb-3 text-xs sm:text-sm font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-1.5 cursor-pointer transition">
            <span>Recent Entries</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] bg-slate-200 text-slate-700">
              <?= count($recentLogs); ?>
            </span>
          </button>
        </div>

        <div class="p-5 sm:p-6">
          <!-- Panel 1: Active Issues -->
          <div id="panelActiveIssues">
            <p class="text-xs text-slate-500 mb-4">Check here before flagging something already reported.</p>

            <?php if ($loadIssuesError): ?>
              <div class="bg-red-50 text-red-800 text-xs p-3.5 rounded-xl border border-red-200">
                Could not load current issues right now. You can still submit a new log entry.
              </div>
            <?php elseif (empty($activeIssues)): ?>
              <div class="text-center py-10 px-4 bg-emerald-50/50 border border-emerald-100 rounded-xl">
                <div class="text-3xl mb-2">✨</div>
                <p class="text-sm font-bold text-emerald-900">All clear!</p>
                <p class="text-xs text-emerald-700 mt-1">There are no open or in-progress tech issues right now.</p>
              </div>
            <?php else: ?>
              <div class="space-y-3 max-h-[620px] overflow-y-auto pr-1">
                <?php foreach ($activeIssues as $issue):
                  $status = $issue['issue_status'];
                  $severity = $issue['severity'];
                  $svcLabel = TechLogbookRepository::getServiceLabel($issue['service_key'], true);
                  $postLabel = TechLogbookRepository::getPostLabel($issue['service_key'], $issue['tech_post']);
                  $svcBadge = TechLogbookRepository::getServiceBadgeClasses($issue['service_key']);
                ?>
                  <article class="rounded-xl border border-slate-200 p-4 bg-slate-50/40">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                      <div class="flex flex-wrap items-center gap-1.5">
                        <?php if ($status === 'in_progress'): ?>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-blue-100 text-blue-800">
                            In Progress
                          </span>
                        <?php else: ?>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-amber-100 text-amber-800">
                            Open
                          </span>
                        <?php endif; ?>

                        <?php if ($severity === 'urgent'): ?>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-red-100 text-red-800">
                            Urgent
                          </span>
                        <?php endif; ?>
                      </div>

                      <span class="text-[11px] font-mono text-slate-400">
                        <?= htmlspecialchars(date('M j, Y', strtotime($issue['service_date']))); ?>
                      </span>
                    </div>

                    <h3 class="text-sm font-bold text-slate-900 leading-snug">
                      <?= htmlspecialchars($issue['issue_summary'] ?: 'Reported Tech Issue'); ?>
                    </h3>

                    <div class="flex flex-wrap items-center gap-1.5 mt-2">
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border <?= $svcBadge; ?>">
                        <?= htmlspecialchars($svcLabel); ?>
                      </span>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white border border-slate-200 text-slate-700">
                        <?= htmlspecialchars($postLabel); ?>
                      </span>
                    </div>

                    <p class="text-xs text-slate-600 mt-2.5 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($issue['notes']); ?></p>

                    <?php if (!empty($issue['public_admin_notes'])): ?>
                      <div class="mt-2.5 p-2.5 rounded-lg bg-blue-50 border border-blue-100 text-xs text-blue-900">
                        <span class="font-bold">Tech Director Note:</span>
                        <?= nl2br(htmlspecialchars($issue['public_admin_notes'])); ?>
                      </div>
                    <?php endif; ?>

                    <div class="mt-2.5 text-[11px] text-slate-400">
                      Logged by <span class="font-semibold text-slate-600"><?= htmlspecialchars($issue['volunteer_name']); ?></span>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <!-- Panel 2: Most Recent 25 Entries -->
          <div id="panelRecentEntries" class="hidden">
            <p class="text-xs text-slate-500 mb-4">Showing the 25 most recent notes from the tech team.</p>

            <?php if ($loadRecentError): ?>
              <div class="bg-red-50 text-red-800 text-xs p-3.5 rounded-xl border border-red-200">
                Could not load recent logbook entries right now.
              </div>
            <?php elseif (empty($recentLogs)): ?>
              <div class="text-center py-10 px-4 bg-slate-50 border border-slate-200 rounded-xl">
                <p class="text-sm font-bold text-slate-700">No entries yet</p>
                <p class="text-xs text-slate-500 mt-1">Submitted notes will appear here.</p>
              </div>
            <?php else: ?>
              <div class="space-y-3 max-h-[620px] overflow-y-auto pr-1">
                <?php foreach ($recentLogs as $entry):
                  $svcLabel = TechLogbookRepository::getServiceLabel($entry['service_key'], true);
                  $postLabel = TechLogbookRepository::getPostLabel($entry['service_key'], $entry['tech_post']);
                  $svcBadge = TechLogbookRepository::getServiceBadgeClasses($entry['service_key']);
                ?>
                  <article class="rounded-xl border border-slate-200 p-4 bg-slate-50/40">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                      <div class="flex flex-wrap items-center gap-1.5">
                        <?php if ($entry['outcome'] === 'good'): ?>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                            👍 Went Well
                          </span>
                        <?php else: ?>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                            ⚠️ Had Issues
                          </span>
                        <?php endif; ?>

                        <?php if (!empty($entry['is_issue'])):
                          $st = $entry['issue_status'] ?? 'open';
                          $stBadge = match ($st) {
                            'in_progress' => 'bg-blue-100 text-blue-800',
                            'resolved' => 'bg-emerald-100 text-emerald-800',
                            'dismissed' => 'bg-slate-200 text-slate-600',
                            default => 'bg-amber-100 text-amber-800',
                          };
                          $stText = match ($st) {
                            'in_progress' => 'In Progress',
                            'resolved' => 'Resolved',
                            'dismissed' => 'Dismissed',
                            default => 'Open',
                          };
                        ?>
                          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide <?= $stBadge; ?>">
                            <?= $stText; ?>
                          </span>
                        <?php endif; ?>
                      </div>

                      <span class="text-[11px] font-mono text-slate-400">
                        <?= htmlspecialchars(date('M j, Y', strtotime($entry['service_date']))); ?>
                      </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold border <?= $svcBadge; ?>">
                        <?= htmlspecialchars($svcLabel); ?>
                      </span>
                      <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-white border border-slate-200 text-slate-700">
                        <?= htmlspecialchars($postLabel); ?>
                      </span>
                    </div>

                    <p class="text-xs text-slate-700 mt-2.5 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($entry['notes']); ?></p>

                    <?php if (!empty($entry['public_admin_notes'])): ?>
                      <div class="mt-2.5 p-2.5 rounded-lg bg-blue-50 border border-blue-100 text-xs text-blue-900">
                        <span class="font-bold">Tech Director Note:</span>
                        <?= nl2br(htmlspecialchars($entry['public_admin_notes'])); ?>
                      </div>
                    <?php endif; ?>

                    <div class="mt-2.5 text-[11px] text-slate-400">
                      Logged by <span class="font-semibold text-slate-600"><?= htmlspecialchars($entry['volunteer_name']); ?></span>
                    </div>
                  </article>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="mt-4 pt-3.5 border-t border-slate-100 flex items-center justify-between text-xs">
            <span class="text-slate-400">Looking for older notes?</span>
            <a href="/logbook/history.php" class="font-semibold text-blue-600 hover:text-blue-800 transition">
              View Full Logbook History &rarr;
            </a>
          </div>
        </div>
      </aside>

    </div>
  </main>

  <footer class="bg-white border-t border-slate-200 py-4 px-6 text-xs text-slate-400">
    <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
      <span>&copy; <?= date('Y'); ?> First Presbyterian Church Allentown — Tech Team</span>
      <a href="/tools/logbook/" class="text-slate-500 hover:text-slate-800 font-medium transition">
        Manage Issues (Admin)
      </a>
    </div>
  </footer>

  <script>
    const SERVICES_CONFIG = <?= json_encode($servicesForJs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    let selectedPostValue = <?= json_encode($formData['tech_post'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    let userTouchedIssueCheckbox = <?= $formData['is_issue'] ? 'true' : 'false'; ?>;

    const techPostContainer = document.getElementById('techPostContainer');
    const isIssueCheckbox = document.getElementById('isIssueCheckbox');
    const issueDetailsGroup = document.getElementById('issueDetailsGroup');
    const submitBtn = document.getElementById('submitBtn');

    function renderPostsForService(serviceKey) {
      const svc = SERVICES_CONFIG[serviceKey];
      if (!svc) return;

      const currentChecked = document.querySelector('input[name="tech_post"]:checked');
      if (currentChecked) {
        selectedPostValue = currentChecked.value;
      }

      techPostContainer.innerHTML = '';
      const entries = Object.entries(svc.posts);

      entries.forEach(([postKey, postLabel]) => {
        const label = document.createElement('label');
        label.className = 'cursor-pointer';

        const input = document.createElement('input');
        input.type = 'radio';
        input.name = 'tech_post';
        input.value = postKey;
        input.className = 'peer sr-only';
        input.required = true;
        if (postKey === selectedPostValue) {
          input.checked = true;
        }
        input.addEventListener('change', () => {
          selectedPostValue = postKey;
        });

        const span = document.createElement('span');
        span.className = 'inline-flex items-center px-4 py-2.5 rounded-xl border-2 border-slate-200 bg-white text-sm font-semibold text-slate-700 peer-checked:border-gray-900 peer-checked:bg-gray-900 peer-checked:text-white hover:border-slate-300 transition-all';
        span.textContent = postLabel;

        label.appendChild(input);
        label.appendChild(span);
        techPostContainer.appendChild(label);
      });
    }

    function syncIssueUi() {
      const flagged = isIssueCheckbox.checked;
      issueDetailsGroup.classList.toggle('hidden', !flagged);
      submitBtn.textContent = flagged ? 'Submit Log & Flag Issue' : 'Submit Logbook Entry';
    }

    document.querySelectorAll('.service-radio').forEach((radio) => {
      radio.addEventListener('change', (e) => {
        renderPostsForService(e.target.value);
      });
    });

    document.querySelectorAll('.outcome-radio').forEach((radio) => {
      radio.addEventListener('change', (e) => {
        if (!userTouchedIssueCheckbox) {
          isIssueCheckbox.checked = (e.target.value === 'bad');
          syncIssueUi();
        }
      });
    });

    isIssueCheckbox.addEventListener('change', () => {
      userTouchedIssueCheckbox = true;
      syncIssueUi();
    });

    syncIssueUi();

    function switchAsideTab(which) {
      const isIssues = (which === 'issues');
      const tabIssues = document.getElementById('tabActiveIssues');
      const tabRecent = document.getElementById('tabRecentEntries');
      const panelIssues = document.getElementById('panelActiveIssues');
      const panelRecent = document.getElementById('panelRecentEntries');

      panelIssues.classList.toggle('hidden', !isIssues);
      panelRecent.classList.toggle('hidden', isIssues);

      tabIssues.setAttribute('aria-selected', isIssues ? 'true' : 'false');
      tabRecent.setAttribute('aria-selected', isIssues ? 'false' : 'true');

      if (isIssues) {
        tabIssues.classList.add('border-blue-600', 'text-blue-700');
        tabIssues.classList.remove('border-transparent', 'text-slate-500');
        tabRecent.classList.remove('border-blue-600', 'text-blue-700');
        tabRecent.classList.add('border-transparent', 'text-slate-500');
      } else {
        tabRecent.classList.add('border-blue-600', 'text-blue-700');
        tabRecent.classList.remove('border-transparent', 'text-slate-500');
        tabIssues.classList.remove('border-blue-600', 'text-blue-700');
        tabIssues.classList.add('border-transparent', 'text-slate-500');
      }
    }
  </script>

</body>
</html>
