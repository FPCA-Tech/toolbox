<?php
// includes/SignupRepository.php

class SignupRepository
{
  /**
   * Get a sheet by slug along with upcoming services and existing signups
   */
  public static function getSheetData(PDO $pdo, string $slug): ?array
  {
    $stmt = $pdo->prepare("SELECT * FROM signup_sheets WHERE slug = ?");
    $stmt->execute([$slug]);
    $sheet = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sheet) return null;

    // Fetch upcoming services (today or later)
    $servicesStmt = $pdo->prepare("
            SELECT s.id AS service_id, s.service_date, s.service_time, s.notes,
                   e.id AS entry_id, e.volunteer_name, e.volunteer_email
            FROM services s
            LEFT JOIN signup_entries e 
                   ON s.id = e.service_id AND e.sheet_id = ?
            WHERE s.service_date >= CURDATE()
            ORDER BY s.service_date ASC, s.service_time ASC
        ");
    $servicesStmt->execute([$sheet['id']]);

    // Group signups by service
    $services = [];
    while ($row = $servicesStmt->fetch(PDO::FETCH_ASSOC)) {
      $sId = $row['service_id'];
      if (!isset($services[$sId])) {
        $services[$sId] = [
          'id'           => $row['service_id'],
          'service_date' => $row['service_date'],
          'service_time' => $row['service_time'],
          'notes'        => $row['notes'],
          'volunteers'   => []
        ];
      }
      if ($row['entry_id']) {
        $services[$sId]['volunteers'][] = [
          'id'    => $row['entry_id'],
          'name'  => $row['volunteer_name'],
          'email' => $row['volunteer_email']
        ];
      }
    }

    $sheet['services'] = array_values($services);
    return $sheet;
  }

  /**
   * Register a volunteer for a specific service
   */
  public static function registerVolunteer(PDO $pdo, int $sheetId, int $serviceId, string $name, string $email): bool
  {
    // Check current capacity
    $checkStmt = $pdo->prepare("
            SELECT s.max_spots_per_service, COUNT(e.id) AS filled
            FROM signup_sheets s
            LEFT JOIN signup_entries e ON s.id = e.sheet_id AND e.service_id = ?
            WHERE s.id = ?
            GROUP BY s.id
        ");
    $checkStmt->execute([$serviceId, $sheetId]);
    $cap = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$cap || $cap['filled'] >= $cap['max_spots_per_service']) {
      return false; // Full or invalid
    }

    $insert = $pdo->prepare("INSERT INTO signup_entries (sheet_id, service_id, volunteer_name, volunteer_email) VALUES (?, ?, ?, ?)");
    return $insert->execute([$sheetId, $serviceId, $name, $email]);
  }

  /**
   * Admin: Create new Sunday service times
   */
  public static function createService(PDO $pdo, string $date, string $time, ?string $notes = null): bool
  {
    $stmt = $pdo->prepare("INSERT IGNORE INTO services (service_date, service_time, notes) VALUES (?, ?, ?)");
    return $stmt->execute([$date, $time, $notes]);
  }
}
