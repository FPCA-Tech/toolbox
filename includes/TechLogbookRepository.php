<?php
// includes/TechLogbookRepository.php

class TechLogbookRepository
{
  private const SERVICES = [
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
        'general' => 'General / Overall Worship',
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
        'general' => 'General / Overall Worship',
      ],
    ],
    'chapel' => [
      'label' => 'Chapel',
      'short_label' => 'Chapel',
      'description' => 'Arabic, Chin/Burmese & Small Services',
      'badge_classes' => 'bg-teal-50 text-teal-700 border-teal-200',
      'posts' => [
        'audio' => 'Audio',
        'livestream' => 'Livestream',
        'general' => 'General / Overall Worship',
      ],
    ],
  ];

  private const SERVICE_ALIASES = [
    'fellowship_sunday' => 'fellowship_hall',
    'fellowship_thursday' => 'fellowship_hall',
    'sanctuary_sunday' => 'sanctuary',
  ];

  private const SERVICE_GROUPS = [
    'fellowship_hall' => ['fellowship_hall', 'fellowship_sunday', 'fellowship_thursday'],
    'sanctuary' => ['sanctuary', 'sanctuary_sunday'],
  ];

  private const ALL_POSTS = [
    'audio' => 'Audio',
    'lighting' => 'Lighting',
    'slides' => 'Slides',
    'livestream' => 'Livestream',
    'general' => 'General / Overall Worship',
  ];

  private const SEVERITIES = [
    'low' => 'Low',
    'normal' => 'Normal',
    'urgent' => 'Urgent',
  ];

  private const ISSUE_STATUSES = [
    'open' => 'Open',
    'in_progress' => 'In Progress',
    'resolved' => 'Resolved',
    'dismissed' => 'Dismissed',
  ];

  private const STATUS_BADGES = [
    'open' => 'bg-amber-100 text-amber-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'resolved' => 'bg-emerald-100 text-emerald-800',
    'dismissed' => 'bg-slate-200 text-slate-600',
  ];

  private const SEVERITY_BADGES = [
    'urgent' => 'bg-red-100 text-red-800',
    'low' => 'bg-slate-100 text-slate-600',
    'normal' => 'bg-orange-50 text-orange-700',
  ];

  private const OUTCOMES = [
    'good' => [
      'label' => '👍 Went Well',
      'plain_label' => 'Went Well',
      'badge_classes' => 'bg-emerald-100 text-emerald-800',
      'text_class' => 'text-emerald-600',
    ],
    'bad' => [
      'label' => '⚠️ Had Issues',
      'plain_label' => 'Had Issues',
      'badge_classes' => 'bg-rose-100 text-rose-800',
      'text_class' => 'text-rose-600',
    ],
  ];

  private const PUBLIC_COLUMNS = "
    id, service_key, service_date, tech_post, volunteer_name,
    outcome, notes, is_issue, issue_summary, severity, issue_status,
    CASE WHEN show_admin_notes_public = 1 THEN admin_notes ELSE NULL END AS public_admin_notes,
    resolved_at, created_at, updated_at
  ";

  private static bool $schemaEnsured = false;

  public static function getServices(): array
  {
    return self::SERVICES;
  }

  /**
   * Maps legacy service/rehearsal keys onto the simplified location keys
   * so existing database records display and filter seamlessly.
   */
  public static function normalizeServiceKey(string $serviceKey): string
  {
    return self::SERVICE_ALIASES[$serviceKey] ?? $serviceKey;
  }

  public static function getServiceKeyGroup(string $serviceKey): array
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    return self::SERVICE_GROUPS[$normalized] ?? [$serviceKey];
  }

  public static function getAllPosts(): array
  {
    return self::ALL_POSTS;
  }

  public static function getSeverities(): array
  {
    return self::SEVERITIES;
  }

  public static function getIssueStatuses(): array
  {
    return self::ISSUE_STATUSES;
  }

  public static function isValidService(string $serviceKey): bool
  {
    return isset(self::SERVICES[$serviceKey]);
  }

  public static function isValidServicePost(string $serviceKey, string $techPost): bool
  {
    return isset(self::SERVICES[$serviceKey]['posts'][$techPost]);
  }

  public static function getServiceLabel(string $serviceKey, bool $short = false): string
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    if (!isset(self::SERVICES[$normalized])) {
      return $serviceKey;
    }
    return $short ? self::SERVICES[$normalized]['short_label'] : self::SERVICES[$normalized]['label'];
  }

  public static function getServiceBadgeClasses(string $serviceKey): string
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    return self::SERVICES[$normalized]['badge_classes'] ?? 'bg-slate-100 text-slate-700 border-slate-200';
  }

  public static function getPostLabel(string $serviceKey, string $techPost): string
  {
    $normalized = self::normalizeServiceKey($serviceKey);
    return self::SERVICES[$normalized]['posts'][$techPost]
      ?? self::ALL_POSTS[$techPost]
      ?? $techPost;
  }

  public static function getStatusLabel(string $status): string
  {
    return self::ISSUE_STATUSES[$status] ?? $status;
  }

  public static function getStatusBadgeClasses(string $status): string
  {
    return self::STATUS_BADGES[$status] ?? self::STATUS_BADGES['open'];
  }

  public static function getSeverityLabel(string $severity): string
  {
    return self::SEVERITIES[$severity] ?? $severity;
  }

  public static function getSeverityBadgeClasses(string $severity): string
  {
    return self::SEVERITY_BADGES[$severity] ?? self::SEVERITY_BADGES['normal'];
  }

  public static function getOutcomeMeta(string $outcome): array
  {
    return self::OUTCOMES[$outcome] ?? self::OUTCOMES['good'];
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
        INDEX idx_service_date_created (service_date, created_at),
        INDEX idx_issue_status (is_issue, issue_status),
        INDEX idx_service_post (service_key, tech_post),
        INDEX idx_created_at (created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    self::$schemaEnsured = true;
  }

  /**
   * Executes a DB operation without running DDL on every request, lazily creating
   * the table only if MySQL reports that tech_logs does not exist yet (SQLSTATE 42S02).
   */
  private static function withSchemaRetry(PDO $pdo, callable $operation): mixed
  {
    try {
      return $operation();
    } catch (PDOException $e) {
      $isMissingTable = $e->getCode() === '42S02'
        || str_contains($e->getMessage(), '1146')
        || str_contains($e->getMessage(), 'no such table');

      if (!$isMissingTable || self::$schemaEnsured) {
        throw $e;
      }

      self::ensureSchema($pdo);
      return $operation();
    }
  }

  /**
   * Validates and creates a logbook entry.
   * Returns ['id' => int, 'log' => ?array, 'errors' => string[]].
   */
  public static function createLog(PDO $pdo, array $input): array
  {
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
      $errors[] = 'Please select a valid role for the chosen location.';
    }

    if (!self::isValidDate($serviceDate)) {
      $errors[] = 'Please provide a valid service/rehearsal date.';
    }

    if ($volunteerName === '') {
      $errors[] = 'Please enter your name.';
    } elseif (mb_strlen($volunteerName) > 120) {
      $volunteerName = mb_substr($volunteerName, 0, 120);
    }

    if (!isset(self::OUTCOMES[$outcome])) {
      $errors[] = 'Please select how the service went (Good or Bad).';
    }

    if ($notes === '') {
      $errors[] = 'Please enter a brief note about the service or issue.';
    }

    if (!isset(self::SEVERITIES[$severity])) {
      $severity = 'normal';
    }

    if ($isIssue) {
      if ($issueSummary === '') {
        $issueSummary = self::summarizeNotes($notes);
      } elseif (mb_strlen($issueSummary) > 255) {
        $issueSummary = mb_substr($issueSummary, 0, 255);
      }
    } else {
      $issueSummary = null;
      $severity = 'normal';
    }

    if ($errors !== []) {
      return ['id' => 0, 'log' => null, 'errors' => $errors];
    }

    $issueStatus = $isIssue ? 'open' : null;
    $id = self::withSchemaRetry($pdo, static function () use (
      $pdo,
      $serviceKey,
      $serviceDate,
      $techPost,
      $volunteerName,
      $outcome,
      $notes,
      $isIssue,
      $issueSummary,
      $severity,
      $issueStatus
    ): int {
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

      return (int) $pdo->lastInsertId();
    });

    return [
      'id' => $id,
      'log' => [
        'id' => $id,
        'service_key' => $serviceKey,
        'service_date' => $serviceDate,
        'tech_post' => $techPost,
        'volunteer_name' => $volunteerName,
        'outcome' => $outcome,
        'notes' => $notes,
        'is_issue' => $isIssue ? 1 : 0,
        'issue_summary' => $issueSummary,
        'severity' => $severity,
        'issue_status' => $issueStatus,
      ],
      'errors' => [],
    ];
  }

  public static function findById(PDO $pdo, int $id): ?array
  {
    return self::withSchemaRetry($pdo, static function () use ($pdo, $id): ?array {
      $stmt = $pdo->prepare('SELECT * FROM tech_logs WHERE id = ?');
      $stmt->execute([$id]);
      $row = $stmt->fetch();
      return $row ?: null;
    });
  }

  /**
   * Finds a single logbook entry with only publicly safe columns.
   */
  public static function findPublicById(PDO $pdo, int $id): ?array
  {
    if ($id <= 0) {
      return null;
    }

    return self::withSchemaRetry($pdo, static function () use ($pdo, $id): ?array {
      $stmt = $pdo->prepare('SELECT ' . self::PUBLIC_COLUMNS . ' FROM tech_logs WHERE id = ?');
      $stmt->execute([$id]);
      $row = $stmt->fetch();
      return $row ?: null;
    });
  }

  /**
   * Publicly visible active issues (open + in_progress) so volunteers see known issues.
   */
  public static function getPublicActiveIssues(PDO $pdo, int $limit = 25): array
  {
    $limit = max(1, min(100, $limit));

    return self::withSchemaRetry($pdo, static function () use ($pdo, $limit): array {
      $stmt = $pdo->prepare('
        SELECT ' . self::PUBLIC_COLUMNS . "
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
    });
  }

  public static function getAdminStats(PDO $pdo): array
  {
    return self::withSchemaRetry($pdo, static function () use ($pdo): array {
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
    });
  }

  /**
   * Publicly visible logbook entries (safe fields only; private admin notes hidden).
   */
  public static function getPublicLogs(PDO $pdo, array $filters = [], int $limit = 25, int $offset = 0): array
  {
    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);
    [$whereSql, $params] = self::buildFilterClauses($filters, false);

    return self::withSchemaRetry($pdo, static function () use ($pdo, $whereSql, $params, $limit, $offset): array {
      $stmt = $pdo->prepare('
        SELECT ' . self::PUBLIC_COLUMNS . "
        FROM tech_logs
        {$whereSql}
        ORDER BY service_date DESC, created_at DESC
        LIMIT ? OFFSET ?
      ");

      $idx = 1;
      foreach ($params as $param) {
        $stmt->bindValue($idx++, $param);
      }
      $stmt->bindValue($idx++, $limit, PDO::PARAM_INT);
      $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
      $stmt->execute();

      return $stmt->fetchAll();
    });
  }

  public static function countPublicLogs(PDO $pdo, array $filters = []): int
  {
    [$whereSql, $params] = self::buildFilterClauses($filters, false);

    return self::withSchemaRetry($pdo, static function () use ($pdo, $whereSql, $params): int {
      $stmt = $pdo->prepare("SELECT COUNT(*) FROM tech_logs {$whereSql}");
      $stmt->execute($params);
      return (int) $stmt->fetchColumn();
    });
  }

  public static function queryLogs(PDO $pdo, array $filters = [], int $limit = 150): array
  {
    $limit = max(1, min(500, $limit));
    [$whereSql, $params] = self::buildFilterClauses($filters, true);

    $orderSql = !empty($filters['only_issues'])
      ? "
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
      "
      : 'ORDER BY service_date DESC, created_at DESC';

    return self::withSchemaRetry($pdo, static function () use ($pdo, $whereSql, $orderSql, $params, $limit): array {
      $stmt = $pdo->prepare("SELECT * FROM tech_logs {$whereSql} {$orderSql} LIMIT ?");
      $idx = 1;
      foreach ($params as $param) {
        $stmt->bindValue($idx++, $param);
      }
      $stmt->bindValue($idx, $limit, PDO::PARAM_INT);
      $stmt->execute();

      return $stmt->fetchAll();
    });
  }

  public static function updateIssue(PDO $pdo, int $id, array $data, ?int $adminUserId = null): bool
  {
    $status = trim((string) ($data['issue_status'] ?? 'open'));
    if (!isset(self::ISSUE_STATUSES[$status])) {
      $status = 'open';
    }

    $severity = trim((string) ($data['severity'] ?? 'normal'));
    if (!isset(self::SEVERITIES[$severity])) {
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

    return self::withSchemaRetry($pdo, static function () use (
      $pdo,
      $status,
      $severity,
      $issueSummary,
      $adminNotes,
      $showPublic,
      $resolvedAt,
      $resolvedBy,
      $id
    ): bool {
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
    });
  }

  /**
   * Updates only the issue status (and resolution metadata) in a single atomic query.
   */
  public static function updateIssueStatus(PDO $pdo, int $id, string $status, ?int $adminUserId = null): bool
  {
    if (!isset(self::ISSUE_STATUSES[$status])) {
      return false;
    }

    $isClosedState = in_array($status, ['resolved', 'dismissed'], true);
    $resolvedAt = $isClosedState ? date('Y-m-d H:i:s') : null;
    $resolvedBy = $isClosedState ? $adminUserId : null;

    return self::withSchemaRetry($pdo, static function () use ($pdo, $status, $resolvedAt, $resolvedBy, $id): bool {
      $stmt = $pdo->prepare("
        UPDATE tech_logs
        SET is_issue = 1,
            issue_status = ?,
            resolved_at = ?,
            resolved_by = ?
        WHERE id = ?
      ");

      return $stmt->execute([$status, $resolvedAt, $resolvedBy, $id]);
    });
  }

  public static function promoteToIssue(PDO $pdo, int $id, string $severity = 'normal'): bool
  {
    if (!isset(self::SEVERITIES[$severity])) {
      $severity = 'normal';
    }

    return self::withSchemaRetry($pdo, static function () use ($pdo, $severity, $id): bool {
      $stmt = $pdo->prepare("
        UPDATE tech_logs
        SET is_issue = 1,
            issue_status = COALESCE(issue_status, 'open'),
            severity = ?,
            issue_summary = COALESCE(
              NULLIF(issue_summary, ''),
              IF(
                CHAR_LENGTH(SUBSTRING_INDEX(REPLACE(notes, '\r', ''), '\n', 1)) > 120,
                CONCAT(LEFT(SUBSTRING_INDEX(REPLACE(notes, '\r', ''), '\n', 1), 117), '...'),
                SUBSTRING_INDEX(REPLACE(notes, '\r', ''), '\n', 1)
              )
            )
        WHERE id = ?
      ");

      return $stmt->execute([$severity, $id]);
    });
  }

  public static function recordNotificationResult(PDO $pdo, int $id, bool $sent, ?string $error = null): void
  {
    self::withSchemaRetry($pdo, static function () use ($pdo, $id, $sent, $error): void {
      if ($sent) {
        $stmt = $pdo->prepare('UPDATE tech_logs SET notified_at = ?, notification_error = NULL WHERE id = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $id]);
      } else {
        $trimmedError = $error !== null ? mb_substr($error, 0, 255) : 'Unknown mail error';
        $stmt = $pdo->prepare('UPDATE tech_logs SET notification_error = ? WHERE id = ?');
        $stmt->execute([$trimmedError, $id]);
      }
    });
  }

  public static function deleteLog(PDO $pdo, int $id): bool
  {
    return self::withSchemaRetry($pdo, static function () use ($pdo, $id): bool {
      $stmt = $pdo->prepare('DELETE FROM tech_logs WHERE id = ?');
      return $stmt->execute([$id]);
    });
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
      } elseif (isset(self::ISSUE_STATUSES[$statusFilter])) {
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

    if (!empty($filters['tech_post']) && isset(self::ALL_POSTS[$filters['tech_post']])) {
      $where[] = 'tech_post = ?';
      $params[] = $filters['tech_post'];
    }

    if (!empty($filters['outcome']) && isset(self::OUTCOMES[$filters['outcome']])) {
      $where[] = 'outcome = ?';
      $params[] = $filters['outcome'];
    }

    if (!empty($filters['severity']) && isset(self::SEVERITIES[$filters['severity']])) {
      $where[] = 'severity = ?';
      $params[] = $filters['severity'];
    }

    if (!empty($filters['since_date']) && self::isValidDate((string) $filters['since_date'])) {
      $where[] = 'service_date >= ?';
      $params[] = $filters['since_date'];
    }

    if (!empty($filters['search'])) {
      $term = '%' . trim((string) $filters['search']) . '%';
      $where[] = $includePrivateSearch
        ? '(volunteer_name LIKE ? OR notes LIKE ? OR issue_summary LIKE ? OR admin_notes LIKE ?)'
        : '(volunteer_name LIKE ? OR notes LIKE ? OR issue_summary LIKE ? OR (show_admin_notes_public = 1 AND admin_notes LIKE ?))';
      array_push($params, $term, $term, $term, $term);
    }

    $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
    return [$whereSql, $params];
  }

  private static function isValidDate(string $date): bool
  {
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
  }

  private static function summarizeNotes(string $notes): string
  {
    $firstLine = preg_split('/\r\n|\r|\n/', $notes, 2)[0] ?? $notes;
    return mb_strlen($firstLine) > 120 ? mb_substr($firstLine, 0, 117) . '...' : $firstLine;
  }
}
