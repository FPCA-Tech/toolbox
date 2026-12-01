<?php
// includes/TechLogbookRepository.php

class TechLogbookRepository
{
  private static bool $schemaEnsured = false;

  /**
   * Canonical location definitions and their allowed serving areas.
   */
  public static function getServices(): array
  {
    return [
      'fellowship_hall' => [
        'label' => 'Fellowship Hall',
        'short_label' => 'Fellowship Hall',
        'description' => 'Contemporary Service & Rehearsal',
        'badge_classes' => 'bg-blue-50 text-blue-700 border-blue-200',
        'posts' => [
          'audio' => 'Audio',
          'lighting' => 'Lighting',
          'slides' => 'Slides',
          'livestream' => 'Livestream',
        ],
      ],
      'sanctuary' => [
        'label' => 'Sanctuary',
        'short_label' => 'Sanctuary',
        'description' => 'Traditional Service',
        'badge_classes' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'posts' => [
          'audio' => 'Audio',
          'slides' => 'Slides',
          'livestream' => 'Livestream',
        ],
      ],
    ];
  }

  /**
   * Maps legacy service/rehearsal keys onto the simplified location keys
   * so existing database records display and filter seamlessly.
   */
  public static function normalizeServiceKey(string $serviceKey): string
  {
    return match ($serviceKey) {
      'fellowship_sunday', 'fellowship_thursday' => 'fellowship_hall',
      'sanctuary_sunday' => 'sanctuary',
      default => $serviceKey,
    };
  }

  public static function getServiceKeyGroup(string $serviceKey): array
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    return match ($normalized) {
      'fellowship_hall' => ['fellowship_hall', 'fellowship_sunday', 'fellowship_thursday'],
      'sanctuary' => ['sanctuary', 'sanctuary_sunday'],
      default => [$serviceKey],
    };
  }

  public static function getAllPosts(): array
  {
    return [
      'audio' => 'Audio',
      'lighting' => 'Lighting',
      'slides' => 'Slides',
      'livestream' => 'Livestream',
    ];
  }

  public static function getSeverities(): array
  {
    return [
      'low' => 'Low',
      'normal' => 'Normal',
      'urgent' => 'Urgent',
    ];
  }

  public static function getIssueStatuses(): array
  {
    return [
      'open' => 'Open',
      'in_progress' => 'In Progress',
      'resolved' => 'Resolved',
      'dismissed' => 'Dismissed',
    ];
  }

  public static function isValidService(string $serviceKey): bool
  {
    $services = self::getServices();
    return isset($services[$serviceKey]);
  }

  public static function isValidServicePost(string $serviceKey, string $techPost): bool
  {
    $services = self::getServices();
    return isset($services[$serviceKey]['posts'][$techPost]);
  }

  public static function getServiceLabel(string $serviceKey, bool $short = false): string
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    $services = self::getServices();
    if (!isset($services[$normalized])) {
      return $serviceKey;
    }
    return $short ? $services[$normalized]['short_label'] : $services[$normalized]['label'];
  }

  public static function getServiceBadgeClasses(string $serviceKey): string
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    $services = self::getServices();
    return $services[$normalized]['badge_classes'] ?? 'bg-slate-100 text-slate-700 border-slate-200';
  }

  public static function getPostLabel(string $serviceKey, string $techPost): string
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    $services = self::getServices();
    if (isset($services[$normalized]['posts'][$techPost])) {
      return $services[$normalized]['posts'][$techPost];
    }
    $all = self::getAllPosts();
    return $all[$techPost] ?? $techPost;
  }

  public static function getDefaultServiceForTime(?DateTimeInterface $now = null): string
  {
    return 'fellowship_hall';
  }

  public static function ensureSchema(PDO $pdo): void
  {
    if (self::$schemaEnsured) {
      return;
    }

    $pdo->exec("
      CREATE TABLE IF NOT EXISTS tech_logs (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        service_key VARCHAR(50) NOT NULL,
        service_date DATE NOT NULL,
        tech_post VARCHAR(50) NOT NULL,
        volunteer_name VARCHAR(120) NOT NULL,
        outcome ENUM('good', 'bad') NOT NULL DEFAULT 'good',
        notes TEXT NOT NULL,
        is_issue TINYINT(1) NOT NULL DEFAULT 0,
        issue_summary VARCHAR(255) NULL DEFAULT NULL,
        severity ENUM('low', 'normal', 'urgent') NOT NULL DEFAULT 'normal',
        issue_status ENUM('open', 'in_progress', 'resolved', 'dismissed') NULL DEFAULT NULL,
        admin_notes TEXT NULL DEFAULT NULL,
        show_admin_notes_public TINYINT(1) NOT NULL DEFAULT 0,
        resolved_at DATETIME NULL DEFAULT NULL,
        resolved_by INT NULL DEFAULT NULL,
        notified_at DATETIME NULL DEFAULT NULL,
        notification_error VARCHAR(255) NULL DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_service_date (service_date),
        INDEX idx_issue_status (is_issue, issue_status),
        INDEX idx_service_post (service_key, tech_post),
        INDEX idx_created_at (created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    self::$schemaEnsured = true;
  }

  /**
   * Validates and creates a logbook entry. Returns ['id' => int, 'errors' => string[]].
   */
  public static function createLog(PDO $pdo, array $input): array
  {
    self::ensureSchema($pdo);

    $serviceKey = trim((string) ($input['service_key'] ?? ''));
    $techPost = trim((string) ($input['tech_post'] ?? ''));
    $serviceDate = trim((string) ($input['service_date'] ?? ''));
    $volunteerName = trim((string) ($input['volunteer_name'] ?? ''));
    $outcome = trim((string) ($input['outcome'] ?? ''));
    $notes = trim((string) ($input['notes'] ?? ''));
    $isIssue = !empty($input['is_issue']);
    $issueSummary = trim((string) ($input['issue_summary'] ?? ''));
    $severity = trim((string) ($input['severity'] ?? 'normal'));

    $errors = [];

    if (!self::isValidService($serviceKey)) {
      $errors[] = 'Please select a valid location.';
    } elseif (!self::isValidServicePost($serviceKey, $techPost)) {
      $errors[] = 'Please select a valid area for the chosen location.';
    }

    $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $serviceDate);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $serviceDate) {
      $errors[] = 'Please provide a valid service/rehearsal date.';
    }

    if ($volunteerName === '') {
      $errors[] = 'Please enter your name.';
    } elseif (mb_strlen($volunteerName) > 120) {
      $volunteerName = mb_substr($volunteerName, 0, 120);
    }

    if (!in_array($outcome, ['good', 'bad'], true)) {
      $errors[] = 'Please select how the service went (Good or Bad).';
    }

    if ($notes === '') {
      $errors[] = 'Please enter a brief note about the service or issue.';
    }

    if (!array_key_exists($severity, self::getSeverities())) {
      $severity = 'normal';
    }

    if ($isIssue) {
      if ($issueSummary === '') {
        // Auto-generate a concise summary from the first line/sentence of notes
        $firstLine = preg_split('/\r\n|\r|\n/', $notes)[0] ?? $notes;
        $issueSummary = mb_strlen($firstLine) > 120 ? mb_substr($firstLine, 0, 117) . '...' : $firstLine;
      } elseif (mb_strlen($issueSummary) > 255) {
        $issueSummary = mb_substr($issueSummary, 0, 255);
      }
    } else {
      $issueSummary = null;
      $severity = 'normal';
    }

    if (!empty($errors)) {
      return ['id' => 0, 'errors' => $errors];
    }

    $issueStatus = $isIssue ? 'open' : null;

    $stmt = $pdo->prepare("
      INSERT INTO tech_logs (
        service_key, service_date, tech_post, volunteer_name,
        outcome, notes, is_issue, issue_summary, severity, issue_status
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
      $serviceKey,
      $serviceDate,
      $techPost,
      $volunteerName,
      $outcome,
      $notes,
      $isIssue ? 1 : 0,
      $issueSummary,
      $severity,
      $issueStatus,
    ]);

    return ['id' => (int) $pdo->lastInsertId(), 'errors' => []];
  }

  public static function findById(PDO $pdo, int $id): ?array
  {
    self::ensureSchema($pdo);
    $stmt = $pdo->prepare("SELECT * FROM tech_logs WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
  }

  /**
   * Publicly visible active issues (open + in_progress) so volunteers see known issues.
   */
  public static function getPublicActiveIssues(PDO $pdo, int $limit = 25): array
  {
    self::ensureSchema($pdo);
    $limit = max(1, min(100, $limit));

    $stmt = $pdo->prepare("
      SELECT id, service_key, service_date, tech_post, volunteer_name,
             issue_summary, notes, severity, issue_status,
             CASE WHEN show_admin_notes_public = 1 THEN admin_notes ELSE NULL END AS public_admin_notes,
             created_at, updated_at
      FROM tech_logs
      WHERE is_issue = 1
        AND issue_status IN ('open', 'in_progress')
      ORDER BY
        CASE severity
          WHEN 'urgent' THEN 0
          WHEN 'normal' THEN 1
          ELSE 2
        END,
        CASE issue_status
          WHEN 'open' THEN 0
          ELSE 1
        END,
        service_date DESC,
        created_at DESC
      LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
  }

  public static function getAdminStats(PDO $pdo): array
  {
    self::ensureSchema($pdo);

    $row = $pdo->query("
      SELECT
        SUM(CASE WHEN is_issue = 1 AND issue_status = 'open' THEN 1 ELSE 0 END) AS open_count,
        SUM(CASE WHEN is_issue = 1 AND issue_status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_count,
        SUM(CASE WHEN is_issue = 1 AND issue_status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count,
        SUM(CASE WHEN is_issue = 1 AND issue_status IN ('open', 'in_progress') AND severity = 'urgent' THEN 1 ELSE 0 END) AS urgent_active_count,
        COUNT(*) AS total_logs,
        SUM(CASE WHEN service_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND outcome = 'good' THEN 1 ELSE 0 END) AS good_last_30,
        SUM(CASE WHEN service_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND outcome = 'bad' THEN 1 ELSE 0 END) AS bad_last_30
      FROM tech_logs
    ")->fetch();

    return [
      'open_count' => (int) ($row['open_count'] ?? 0),
      'in_progress_count' => (int) ($row['in_progress_count'] ?? 0),
      'resolved_count' => (int) ($row['resolved_count'] ?? 0),
      'urgent_active_count' => (int) ($row['urgent_active_count'] ?? 0),
      'total_logs' => (int) ($row['total_logs'] ?? 0),
      'good_last_30' => (int) ($row['good_last_30'] ?? 0),
      'bad_last_30' => (int) ($row['bad_last_30'] ?? 0),
    ];
  }

  /**
   * Publicly visible logbook entries (safe fields only; private admin notes hidden).
   */
  public static function getPublicLogs(PDO $pdo, array $filters = [], int $limit = 25, int $offset = 0): array
  {
    self::ensureSchema($pdo);
    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);

    [$whereSql, $params] = self::buildFilterClauses($filters, false);

    $sql = "
      SELECT id, service_key, service_date, tech_post, volunteer_name,
             outcome, notes, is_issue, issue_summary, severity, issue_status,
             CASE WHEN show_admin_notes_public = 1 THEN admin_notes ELSE NULL END AS public_admin_notes,
             resolved_at, created_at
      FROM tech_logs
      {$whereSql}
      ORDER BY service_date DESC, created_at DESC
      LIMIT ? OFFSET ?
    ";

    $stmt = $pdo->prepare($sql);
    $idx = 1;
    foreach ($params as $param) {
      $stmt->bindValue($idx++, $param);
    }
    $stmt->bindValue($idx++, $limit, PDO::PARAM_INT);
    $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
  }

  public static function countPublicLogs(PDO $pdo, array $filters = []): int
  {
    self::ensureSchema($pdo);
    [$whereSql, $params] = self::buildFilterClauses($filters, false);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tech_logs {$whereSql}");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
  }

  public static function queryLogs(PDO $pdo, array $filters = [], int $limit = 150): array
  {
    self::ensureSchema($pdo);
    $limit = max(1, min(500, $limit));

    [$whereSql, $params] = self::buildFilterClauses($filters, true);

    $sql = "SELECT * FROM tech_logs {$whereSql}";

    if (!empty($filters['only_issues'])) {
      $sql .= "
        ORDER BY
          CASE issue_status
            WHEN 'open' THEN 0
            WHEN 'in_progress' THEN 1
            WHEN 'resolved' THEN 2
            WHEN 'dismissed' THEN 3
            ELSE 4
          END,
          CASE severity
            WHEN 'urgent' THEN 0
            WHEN 'normal' THEN 1
            ELSE 2
          END,
          service_date DESC,
          created_at DESC
      ";
    } else {
      $sql .= ' ORDER BY service_date DESC, created_at DESC';
    }

    $sql .= ' LIMIT ?';
    $stmt = $pdo->prepare($sql);
    $idx = 1;
    foreach ($params as $param) {
      $stmt->bindValue($idx++, $param);
    }
    $stmt->bindValue($idx, $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
  }

  /**
   * Builds shared WHERE clauses and bound parameters for public and admin queries.
   */
  private static function buildFilterClauses(array $filters, bool $includePrivateSearch): array
  {
    $where = [];
    $params = [];

    if (!empty($filters['only_issues'])) {
      $where[] = 'is_issue = 1';
      $statusFilter = $filters['issue_status'] ?? 'active';
      if ($statusFilter === 'active') {
        $where[] = "issue_status IN ('open', 'in_progress')";
      } elseif (array_key_exists($statusFilter, self::getIssueStatuses())) {
        $where[] = 'issue_status = ?';
        $params[] = $statusFilter;
      }
    }

    if (!empty($filters['service_key']) && self::isValidService($filters['service_key'])) {
      $keys = self::getServiceKeyGroup($filters['service_key']);
      $placeholders = implode(', ', array_fill(0, count($keys), '?'));
      $where[] = "service_key IN ({$placeholders})";
      array_push($params, ...$keys);
    }

    if (!empty($filters['tech_post']) && array_key_exists($filters['tech_post'], self::getAllPosts())) {
      $where[] = 'tech_post = ?';
      $params[] = $filters['tech_post'];
    }

    if (!empty($filters['outcome']) && in_array($filters['outcome'], ['good', 'bad'], true)) {
      $where[] = 'outcome = ?';
      $params[] = $filters['outcome'];
    }

    if (!empty($filters['severity']) && array_key_exists($filters['severity'], self::getSeverities())) {
      $where[] = 'severity = ?';
      $params[] = $filters['severity'];
    }

    if (!empty($filters['since_date'])) {
      $parsedSince = DateTimeImmutable::createFromFormat('Y-m-d', (string) $filters['since_date']);
      if ($parsedSince && $parsedSince->format('Y-m-d') === $filters['since_date']) {
        $where[] = 'service_date >= ?';
        $params[] = $filters['since_date'];
      }
    }

    if (!empty($filters['search'])) {
      $term = '%' . trim((string) $filters['search']) . '%';
      if ($includePrivateSearch) {
        $where[] = '(volunteer_name LIKE ? OR notes LIKE ? OR issue_summary LIKE ? OR admin_notes LIKE ?)';
        array_push($params, $term, $term, $term, $term);
      } else {
        $where[] = '(volunteer_name LIKE ? OR notes LIKE ? OR issue_summary LIKE ? OR (show_admin_notes_public = 1 AND admin_notes LIKE ?))';
        array_push($params, $term, $term, $term, $term);
      }
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    return [$whereSql, $params];
  }

  public static function updateIssue(PDO $pdo, int $id, array $data, ?int $adminUserId = null): bool
  {
    self::ensureSchema($pdo);

    $status = trim((string) ($data['issue_status'] ?? 'open'));
    if (!array_key_exists($status, self::getIssueStatuses())) {
      $status = 'open';
    }

    $severity = trim((string) ($data['severity'] ?? 'normal'));
    if (!array_key_exists($severity, self::getSeverities())) {
      $severity = 'normal';
    }

    $issueSummary = trim((string) ($data['issue_summary'] ?? ''));
    if (mb_strlen($issueSummary) > 255) {
      $issueSummary = mb_substr($issueSummary, 0, 255);
    }

    $adminNotes = trim((string) ($data['admin_notes'] ?? ''));
    $showPublic = !empty($data['show_admin_notes_public']) ? 1 : 0;

    $isClosedState = in_array($status, ['resolved', 'dismissed'], true);
    $resolvedAt = $isClosedState ? date('Y-m-d H:i:s') : null;
    $resolvedBy = $isClosedState ? $adminUserId : null;

    $stmt = $pdo->prepare("
      UPDATE tech_logs
      SET is_issue = 1,
          issue_status = ?,
          severity = ?,
          issue_summary = NULLIF(?, ''),
          admin_notes = NULLIF(?, ''),
          show_admin_notes_public = ?,
          resolved_at = ?,
          resolved_by = ?
      WHERE id = ?
    ");

    return $stmt->execute([
      $status,
      $severity,
      $issueSummary,
      $adminNotes,
      $showPublic,
      $resolvedAt,
      $resolvedBy,
      $id,
    ]);
  }

  public static function promoteToIssue(PDO $pdo, int $id, string $severity = 'normal'): bool
  {
    self::ensureSchema($pdo);
    $log = self::findById($pdo, $id);
    if (!$log) {
      return false;
    }
    if (!array_key_exists($severity, self::getSeverities())) {
      $severity = 'normal';
    }

    $summary = $log['issue_summary'];
    if (empty($summary)) {
      $firstLine = preg_split('/\r\n|\r|\n/', (string) $log['notes'])[0] ?? (string) $log['notes'];
      $summary = mb_strlen($firstLine) > 120 ? mb_substr($firstLine, 0, 117) . '...' : $firstLine;
    }

    $stmt = $pdo->prepare("
      UPDATE tech_logs
      SET is_issue = 1,
          issue_status = COALESCE(issue_status, 'open'),
          severity = ?,
          issue_summary = ?
      WHERE id = ?
    ");

    return $stmt->execute([$severity, $summary, $id]);
  }

  public static function recordNotificationResult(PDO $pdo, int $id, bool $sent, ?string $error = null): void
  {
    self::ensureSchema($pdo);
    if ($sent) {
      $stmt = $pdo->prepare("UPDATE tech_logs SET notified_at = ?, notification_error = NULL WHERE id = ?");
      $stmt->execute([date('Y-m-d H:i:s'), $id]);
    } else {
      $trimmedError = $error !== null ? mb_substr($error, 0, 255) : 'Unknown mail error';
      $stmt = $pdo->prepare("UPDATE tech_logs SET notification_error = ? WHERE id = ?");
      $stmt->execute([$trimmedError, $id]);
    }
  }

  public static function deleteLog(PDO $pdo, int $id): bool
  {
    self::ensureSchema($pdo);
    $stmt = $pdo->prepare("DELETE FROM tech_logs WHERE id = ?");
    return $stmt->execute([$id]);
  }
}
