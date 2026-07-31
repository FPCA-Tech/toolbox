<?php
// public/tools/signups/admin.php

define('REQUIRE_AUTH', true); // Central session guard enforced by bootstrap
require_once __DIR__ . '/../../../config/bootstrap.php';
require_once __DIR__ . '/../../../includes/SignupRepository.php';

$pdo = Database::getConnection();

// --- Handle Add Service Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  if ($_POST['action'] === 'add_single') {
    $date  = $_POST['service_date'];
    $time  = $_POST['service_time'];
    $notes = trim($_POST['notes'] ?? '');
    SignupRepository::createService($pdo, $date, $time, $notes ?: null);
  } elseif ($_POST['action'] === 'add_standard_sunday') {
    $date = $_POST['sunday_date'];
    SignupRepository::createService($pdo, $date, '08:45:00');
    SignupRepository::createService($pdo, $date, '11:00:00');
  }
  header("Location: admin.php?msg=added");
  exit;
}

// Fetch all services & registrations for admin view
$services = $pdo->query("
    SELECT s.*, 
           (SELECT COUNT(*) FROM signup_entries e WHERE e.service_id = s.id AND e.sheet_id = 1) as liturgist_count,
           (SELECT COUNT(*) FROM signup_entries e WHERE e.service_id = s.id AND e.sheet_id = 2) as stephen_count
    FROM services s
    WHERE s.service_date >= CURDATE()
    ORDER BY s.service_date ASC, s.service_time ASC
")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../../../templates/dashboard/header.php';
?>

<div class="max-w-5xl mx-auto space-y-8">
  <div class="flex justify-between items-center">
    <h1 class="text-2xl font-bold text-white">Manage Service Schedules</h1>
    <div class="flex gap-2">
      <a href="index.php?type=liturgist" target="_blank" class="text-xs bg-gray-700 hover:bg-gray-600 text-white px-3 py-2 rounded-lg">
        View Liturgists Public ↗
      </a>
      <a href="index.php?type=stephen-minister" target="_blank" class="text-xs bg-gray-700 hover:bg-gray-600 text-white px-3 py-2 rounded-lg">
        View Stephen Ministers Public ↗
      </a>
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-gray-800 p-5 rounded-xl border border-gray-700 space-y-4">
      <h2 class="font-semibold text-white">Add Standard Sunday Services</h2>
      <form method="POST" class="space-y-3">
        <input type="hidden" name="action" value="add_standard_sunday">
        <div>
          <label class="block text-xs text-gray-300">Sunday Date</label>
          <input type="date" name="sunday_date" required class="w-full mt-1 bg-gray-900 border border-gray-700 rounded-lg p-2 text-white">
        </div>
        <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white text-sm font-medium py-2 rounded-lg">
          Add 8:45 AM & 11:00 AM Services
        </button>
      </form>
    </div>

    <div class="bg-gray-800 p-5 rounded-xl border border-gray-700 space-y-4">
      <h2 class="font-semibold text-white">Add Custom Service (e.g., 10:00 AM Single Service)</h2>
      <form method="POST" class="space-y-3">
        <input type="hidden" name="action" value="add_single">
        <div class="grid grid-cols-2 gap-2">
          <div>
            <label class="block text-xs text-gray-300">Date</label>
            <input type="date" name="service_date" required class="w-full mt-1 bg-gray-900 border border-gray-700 rounded-lg p-2 text-white">
          </div>
          <div>
            <label class="block text-xs text-gray-300">Time</label>
            <input type="time" name="service_time" value="10:00" required class="w-full mt-1 bg-gray-900 border border-gray-700 rounded-lg p-2 text-white">
          </div>
        </div>
        <div>
          <label class="block text-xs text-gray-300">Optional Note</label>
          <input type="text" name="notes" placeholder="e.g. Easter Single Service" class="w-full mt-1 bg-gray-900 border border-gray-700 rounded-lg p-2 text-white">
        </div>
        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2 rounded-lg">
          Add Single Service
        </button>
      </form>
    </div>
  </div>

  <div class="bg-gray-800 p-6 rounded-xl border border-gray-700">
    <h2 class="text-lg font-semibold text-white mb-4">Upcoming Scheduled Services</h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm text-gray-300">
        <thead class="bg-gray-900 text-gray-400 uppercase text-xs">
          <tr>
            <th class="p-3">Date & Time</th>
            <th class="p-3">Notes</th>
            <th class="p-3">Liturgist</th>
            <th class="p-3">Stephen Minister</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-700">
          <?php foreach ($services as $svc): ?>
            <tr>
              <td class="p-3 text-white font-medium">
                <?= date('M j, Y', strtotime($svc['service_date'])) ?> @ <?= date('g:i A', strtotime($svc['service_time'])) ?>
              </td>
              <td class="p-3 text-gray-400"><?= htmlspecialchars($svc['notes'] ?? '-') ?></td>
              <td class="p-3">
                <span class="px-2 py-1 rounded text-xs <?= $svc['liturgist_count'] > 0 ? 'bg-green-900/80 text-green-200' : 'bg-gray-700 text-gray-400' ?>">
                  <?= $svc['liturgist_count'] > 0 ? 'Filled' : 'Empty' ?>
                </span>
              </td>
              <td class="p-3">
                <span class="px-2 py-1 rounded text-xs <?= $svc['stephen_count'] > 0 ? 'bg-green-900/80 text-green-200' : 'bg-gray-700 text-gray-400' ?>">
                  <?= $svc['stephen_count'] > 0 ? 'Filled' : 'Empty' ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../../templates/dashboard/footer.php'; ?>