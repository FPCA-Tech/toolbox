<?php
// public/tools/links/index.php

define('REQUIRE_AUTH', true);

require_once __DIR__ . '/../../../config/bootstrap.php';

$allowedSlugs = [
  'livestream' => 'English Livestream',
  'arabic-livestream' => 'Arabic Livestream',
  'announcements' => 'Announcements',
];
$livestreamSlugs = ['livestream', 'arabic-livestream'];

$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!verifyCsrf('admin_links', $_POST['csrf_token'] ?? null)) {
    $flashError = 'Security token expired. Please refresh and try again.';
  } else {
    $action = (string) ($_POST['action'] ?? 'schedule');

    if ($action === 'delete') {
      $id = (int) ($_POST['id'] ?? 0);
      if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM redirect_links WHERE id = ?');
        $stmt->execute([$id]);
        redirect('./index.php?msg=deleted');
      }
    } else {
      $slug = trim((string) ($_POST['slug'] ?? ''));
      $activeTimestamp = strtotime((string) ($_POST['active_at'] ?? ''));
      $targetUrl = trim((string) ($_POST['target_url'] ?? ''));

      if (!isset($allowedSlugs[$slug])) {
        $flashError = 'Please select a valid slug.';
      } elseif ($activeTimestamp === false) {
        $flashError = 'Please provide a valid Go Live date and time.';
      } else {
        $activeAt = date('Y-m-d H:i:s', $activeTimestamp);

        if (in_array($slug, $livestreamSlugs, true) && !empty($_POST['youtube_id'])) {
          $videoId = trim((string) $_POST['youtube_id']);
          $targetUrl = 'https://www.youtube.com/embed/' . rawurlencode($videoId) . '?autoplay=1';
        } elseif (!empty($_FILES['pdf']['name']) && ($_FILES['pdf']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
          $rawName = basename((string) $_FILES['pdf']['name']);
          $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $rawName) ?: 'upload.pdf';
          if (strtolower(pathinfo($safeName, PATHINFO_EXTENSION)) !== 'pdf') {
            $flashError = 'Only PDF files can be uploaded.';
          } else {
            $uploadDir = __DIR__ . '/../../uploads/';
            if (!is_dir($uploadDir)) {
              mkdir($uploadDir, 0755, true);
            }
            $fileName = time() . '_' . $safeName;
            if (move_uploaded_file($_FILES['pdf']['tmp_name'], $uploadDir . $fileName)) {
              $targetUrl = getAppUrl('/uploads/' . $fileName);
            } else {
              $flashError = 'Failed to save uploaded PDF file.';
            }
          }
        }

        if ($flashError === '' && $targetUrl !== '') {
          $stmt = $pdo->prepare('INSERT INTO redirect_links (slug, target_url, active_at) VALUES (?, ?, ?)');
          $stmt->execute([$slug, $targetUrl, $activeAt]);
          redirect('./index.php?msg=scheduled');
        } elseif ($flashError === '') {
          $flashError = 'Please provide a YouTube ID, destination URL, or PDF file.';
        }
      }
    }
  }
}

$flashMessages = [
  'scheduled' => 'Redirect scheduled successfully.',
  'deleted' => 'Link removed from database.',
];
$displayMsg = $flashMessages[$_GET['msg'] ?? ''] ?? '';

$nowTs = time();
$links = $pdo->query('SELECT id, slug, target_url, active_at FROM redirect_links ORDER BY active_at DESC LIMIT 100')->fetchAll();
$csrfInput = csrfField('admin_links');
$redirectBaseUrl = getAppUrl('/redirect/');

require_once __DIR__ . '/../../../templates/dashboard/header.php';
?>

<div class="max-w-6xl mx-auto">

  <?php if ($displayMsg !== ''): ?>
    <div class="bg-emerald-100 border-l-4 border-emerald-500 text-emerald-800 p-4 mb-6 shadow-sm flex justify-between rounded-r">
      <span><?= e($displayMsg); ?></span>
      <a href="./index.php" class="px-2 font-bold hover:text-emerald-600">&times;</a>
    </div>
  <?php endif; ?>

  <?php if ($flashError !== ''): ?>
    <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 mb-6 shadow-sm rounded-r text-sm">
      <?= e($flashError); ?>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">

    <div class="lg:col-span-1">
      <div class="bg-white p-6 rounded-xl shadow-sm border border-slate-200">
        <h2 class="text-lg font-bold mb-4 text-slate-800 border-b pb-2">Schedule Link</h2>
        <form method="POST" enctype="multipart/form-data" class="space-y-4" id="linkForm">
          <?= $csrfInput; ?>
          <input type="hidden" name="action" value="schedule">

          <div>
            <label for="slugSelect" class="block text-xs font-bold text-slate-500 uppercase">Slug</label>
            <select name="slug" id="slugSelect" required onchange="toggleInputs()" class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none bg-white">
              <?php foreach ($allowedSlugs as $slugKey => $slugLabel): ?>
                <option value="<?= e($slugKey); ?>"><?= e($slugLabel); ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div id="youtubeInputGroup">
            <label for="youtube_id" class="block text-xs font-bold text-slate-500 uppercase">YouTube Video ID</label>
            <input type="text" name="youtube_id" id="youtube_id" placeholder="e.g. dQw4w9WgXcQ" class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none text-sm font-mono">
            <p class="text-[10px] text-slate-400 mt-1 italic">Auto-generates the autoplay embed link.</p>
          </div>

          <div id="urlInputGroup" class="hidden">
            <label for="target_url" class="block text-xs font-bold text-slate-500 uppercase">Destination URL</label>
            <input type="url" name="target_url" id="target_url" placeholder="https://..." class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none text-sm">
          </div>

          <div id="uploadInputGroup" class="hidden bg-slate-50 p-4 rounded-lg border border-dashed border-slate-300 text-center">
            <label for="pdf" class="block text-xs font-bold text-slate-500 uppercase mb-2 italic">— OR — PDF Upload</label>
            <input type="file" name="pdf" id="pdf" accept="application/pdf" class="block w-full text-xs text-slate-500 cursor-pointer">
          </div>

          <div>
            <label for="active_at" class="block text-xs font-bold text-slate-500 uppercase">Go Live (<?= date('T'); ?>)</label>
            <input type="datetime-local" name="active_at" id="active_at" required class="mt-1 block w-full border-slate-300 rounded-lg shadow-sm p-2.5 border focus:ring-2 focus:ring-blue-500 outline-none text-sm">
          </div>

          <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition-all shadow-md active:scale-95 cursor-pointer">
            Update Redirect
          </button>
        </form>
      </div>
    </div>

    <div class="lg:col-span-3">
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <table class="min-w-full divide-y divide-slate-200 text-sm text-left">
          <thead class="bg-slate-50 text-slate-400 font-bold text-[10px] uppercase tracking-widest">
            <tr>
              <th class="px-6 py-4 w-32">Status</th>
              <th class="px-6 py-4">Slug / Time</th>
              <th class="px-6 py-4">Target Destination</th>
              <th class="px-6 py-4 text-center w-24">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">
            <?php
            $activeFound = [];
            foreach ($links as $row):
              $slug = $row['slug'];
              $activeTs = strtotime($row['active_at']);
              if ($activeTs <= $nowTs) {
                if (!isset($activeFound[$slug])) {
                  $status = 'live';
                  $activeFound[$slug] = true;
                } else {
                  $status = 'archived';
                }
              } else {
                $status = 'pending';
              }

              [$rowBg, $badgeClasses, $badgeLabel] = match ($status) {
                'live' => ['bg-emerald-50/40', 'bg-emerald-100 text-emerald-800', 'Live'],
                'pending' => ['bg-blue-50/30', 'bg-amber-100 text-amber-800', 'Future'],
                default => ['bg-white opacity-60', 'bg-slate-100 text-slate-500', 'Past'],
              };
            ?>
              <tr class="<?= $rowBg; ?> transition-colors">
                <td class="px-6 py-4 whitespace-nowrap">
                  <span class="px-3 py-1 text-[10px] font-bold rounded-full <?= $badgeClasses; ?> uppercase italic tracking-tighter">
                    <?= $badgeLabel; ?>
                  </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="font-bold <?= $status === 'live' ? 'text-emerald-900' : 'text-blue-900'; ?>">/<?= e($slug); ?></div>
                  <div class="text-[10px] text-slate-400 font-mono"><?= date('M j — g:i a', $activeTs); ?></div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-[11px] truncate w-48 hover:w-auto hover:whitespace-normal">
                    <a href="<?= e($row['target_url']); ?>" target="_blank" rel="noopener noreferrer" class="hover:underline italic <?= $status === 'live' ? 'text-emerald-600' : 'text-blue-400 opacity-70'; ?>">
                      <?= e($row['target_url']); ?>
                    </a>
                  </div>
                </td>
                <td class="px-6 py-4 text-center whitespace-nowrap">
                  <div class="flex items-center justify-center space-x-3">
                    <button type="button" onclick="copySlug(<?= e(json_encode($slug)); ?>, this)" class="text-slate-400 hover:text-blue-600 cursor-pointer" title="Copy Short Link">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2" />
                      </svg>
                    </button>
                    <form method="POST" action="./index.php" class="inline" onsubmit="return confirm('Delete this record?');">
                      <?= $csrfInput; ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                      <button type="submit" class="text-slate-300 hover:text-red-500 cursor-pointer" title="Delete Record">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
  const REDIRECT_BASE_URL = <?= json_encode($redirectBaseUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;

  function toggleInputs() {
    const isLivestream = ['livestream', 'arabic-livestream'].includes(document.getElementById('slugSelect').value);
    document.getElementById('youtubeInputGroup').classList.toggle('hidden', !isLivestream);
    document.getElementById('urlInputGroup').classList.toggle('hidden', isLivestream);
    document.getElementById('uploadInputGroup').classList.toggle('hidden', isLivestream);
  }

  function copySlug(slug, buttonElement) {
    copyTextToClipboard(`${REDIRECT_BASE_URL}${slug}`, () => {
      const originalSvg = buttonElement.innerHTML;
      buttonElement.classList.remove('text-slate-400', 'hover:text-blue-600');
      buttonElement.classList.add('text-emerald-500');
      buttonElement.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>';
      setTimeout(() => {
        buttonElement.classList.remove('text-emerald-500');
        buttonElement.classList.add('text-slate-400', 'hover:text-blue-600');
        buttonElement.innerHTML = originalSvg;
      }, 2000);
    });
  }

  toggleInputs();
</script>

<?php
require_once __DIR__ . '/../../../templates/dashboard/footer.php';
