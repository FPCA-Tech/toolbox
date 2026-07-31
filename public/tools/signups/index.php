<?php
// public/tools/signups/index.php

// Public page — no REQUIRE_AUTH defined
require_once __DIR__ . '/../../../config/bootstrap.php';
require_once __DIR__ . '/../../../includes/SignupRepository.php';

$pdo = Database::getConnection();
$type = $_GET['type'] ?? 'liturgist'; // Default sheet type

$sheet = SignupRepository::getSheetData($pdo, $type);

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $serviceId = (int)($_POST['service_id'] ?? 0);
  $name      = trim($_POST['volunteer_name'] ?? '');
  $email     = trim($_POST['volunteer_email'] ?? '');

  if ($serviceId && $name && $email && $sheet) {
    if (SignupRepository::registerVolunteer($pdo, $sheet['id'], $serviceId, $name, $email)) {
      header("Location: index.php?type=" . urlencode($type) . "&success=1");
      exit;
    } else {
      $msg = "Sorry, that spot is already taken or unavailable.";
      $msgType = "error";
    }
  }
}

require_once __DIR__ . '/../../../templates/dashboard/header.php';
?>

<div class="max-w-4xl mx-auto space-y-6">
  <div class="flex space-x-4 border-b border-gray-700 pb-2">
    <a href="index.php?type=liturgist"
      class="px-4 py-2 rounded-lg font-medium text-sm <?= $type === 'liturgist' ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white bg-gray-800' ?>">
      📋 Liturgists
    </a>
    <a href="index.php?type=stephen-minister"
      class="px-4 py-2 rounded-lg font-medium text-sm <?= $type === 'stephen-minister' ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white bg-gray-800' ?>">
      🤝 Stephen Ministers
    </a>
  </div>

  <?php if (isset($_GET['success'])): ?>
    <div class="p-4 bg-green-900/50 text-green-200 border border-green-700 rounded-lg">
      Thank you! Your signup has been confirmed.
    </div>
  <?php endif; ?>

  <?php if ($msg): ?>
    <div class="p-4 bg-red-900/50 text-red-200 border border-red-700 rounded-lg"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <?php if ($sheet): ?>
    <div class="bg-gray-800 p-6 rounded-xl border border-gray-700">
      <h1 class="text-2xl font-bold text-white"><?= htmlspecialchars($sheet['title']) ?></h1>
      <p class="text-gray-400 mt-1"><?= htmlspecialchars($sheet['description']) ?></p>

      <div class="mt-6 space-y-4">
        <?php foreach ($sheet['services'] as $svc): ?>
          <?php
          $dateFormatted = date('F j, Y', strtotime($svc['service_date']));
          $timeFormatted = date('g:i A', strtotime($svc['service_time']));
          $isFull = count($svc['volunteers']) >= $sheet['max_spots_per_service'];
          ?>
          <div class="p-4 bg-gray-900 rounded-lg border border-gray-700 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
              <div class="text-lg font-semibold text-white">
                <?= $dateFormatted ?> — <?= $timeFormatted ?>
              </div>
              <?php if (!empty($svc['notes'])): ?>
                <span class="inline-block mt-1 text-xs bg-yellow-900/60 text-yellow-300 px-2 py-0.5 rounded">
                  <?= htmlspecialchars($svc['notes']) ?>
                </span>
              <?php endif; ?>

              <div class="text-sm text-gray-400 mt-1">
                Signed Up:
                <?php if (empty($svc['volunteers'])): ?>
                  <span class="text-gray-500 italic">None yet</span>
                <?php else: ?>
                  <span class="text-green-400 font-medium">
                    <?= htmlspecialchars(implode(', ', array_column($svc['volunteers'], 'name'))) ?>
                  </span>
                <?php endif; ?>
              </div>
            </div>

            <div>
              <?php if ($isFull): ?>
                <span class="px-4 py-2 bg-gray-800 text-gray-500 rounded-lg text-sm font-medium border border-gray-700">
                  Filled
                </span>
              <?php else: ?>
                <button onclick="openModal(<?= $svc['id'] ?>, '<?= $dateFormatted ?> at <?= $timeFormatted ?>')"
                  class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg text-sm transition-colors">
                  Sign Up
                </button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<div id="signupModal" class="fixed inset-0 bg-black/70 flex items-center justify-center hidden p-4">
  <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 max-w-md w-full space-y-4">
    <h3 class="text-lg font-bold text-white" id="modalTitle">Confirm Sign Up</h3>
    <form method="POST" class="space-y-4">
      <input type="hidden" name="service_id" id="modalServiceId">
      <div>
        <label class="block text-sm text-gray-300">Your Name</label>
        <input type="text" name="volunteer_name" required class="w-full mt-1 bg-gray-900 border border-gray-700 rounded-lg p-2.5 text-white">
      </div>
      <div>
        <label class="block text-sm text-gray-300">Your Email</label>
        <input type="email" name="volunteer_email" required class="w-full mt-1 bg-gray-900 border border-gray-700 rounded-lg p-2.5 text-white">
      </div>
      <div class="flex justify-end space-x-3 pt-2">
        <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-700 text-gray-300 rounded-lg text-sm">Cancel</button>
        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg text-sm">Submit</button>
      </div>
    </form>
  </div>
</div>

<script>
  function openModal(serviceId, serviceText) {
    document.getElementById('modalServiceId').value = serviceId;
    document.getElementById('modalTitle').innerText = 'Sign up for ' + serviceText;
    document.getElementById('signupModal').classList.remove('hidden');
  }

  function closeModal() {
    document.getElementById('signupModal').classList.add('hidden');
  }
</script>

<?php require_once __DIR__ . '/../../../templates/dashboard/footer.php'; ?>