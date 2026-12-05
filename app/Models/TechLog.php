<?php

namespace App\Models;

use App\Services\MarkdownRenderer;
use Database\Factories\TechLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class TechLog extends Model
{
    /** @use HasFactory<TechLogFactory> */
    use HasFactory;

    protected $table = 'tech_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'service_key',
        'service_date',
        'tech_post',
        'volunteer_name',
        'outcome',
        'notes',
        'is_issue',
        'issue_summary',
        'severity',
        'issue_status',
        'admin_notes',
        'show_admin_notes_public',
        'resolved_at',
        'resolved_by',
        'notified_at',
        'notification_error',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'is_issue' => 'boolean',
            'show_admin_notes_public' => 'boolean',
            'resolved_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function services(): array
    {
        return config('toolbox.logbook.services', []);
    }

    /**
     * @return array<string, string>
     */
    public static function allPosts(): array
    {
        return config('toolbox.logbook.posts', []);
    }

    /**
     * @return array<string, string>
     */
    public static function severities(): array
    {
        return config('toolbox.logbook.severities', []);
    }

    /**
     * @return array<string, string>
     */
    public static function issueStatuses(): array
    {
        return config('toolbox.logbook.issue_statuses', []);
    }

    public static function normalizeServiceKey(string $serviceKey): string
    {
        $aliases = config('toolbox.logbook.service_aliases', []);

        return $aliases[$serviceKey] ?? $serviceKey;
    }

    /**
     * @return list<string>
     */
    public static function serviceKeyGroup(string $serviceKey): array
    {
        $normalized = self::normalizeServiceKey($serviceKey);
        $groups = config('toolbox.logbook.service_groups', []);

        return $groups[$normalized] ?? [$serviceKey];
    }

    public static function isValidService(string $serviceKey): bool
    {
        return array_key_exists($serviceKey, self::services());
    }

    public static function isValidServicePost(string $serviceKey, string $techPost): bool
    {
        return array_key_exists($techPost, self::services()[$serviceKey]['posts'] ?? []);
    }

    public static function serviceSlugFor(string $serviceKey): string
    {
        $normalized = self::normalizeServiceKey($serviceKey);
        $service = self::services()[$normalized] ?? null;

        if (is_array($service) && ! empty($service['slug'])) {
            return (string) $service['slug'];
        }

        return str_replace('_', '-', $normalized);
    }

    public static function resolveServiceKey(?string $input): ?string
    {
        $raw = strtolower(trim((string) $input));
        if ($raw === '') {
            return null;
        }

        foreach (self::services() as $key => $service) {
            if (self::serviceSlugFor($key) === $raw || $key === $raw) {
                return $key;
            }
        }

        $normalized = self::normalizeServiceKey(str_replace('-', '_', $raw));

        return self::isValidService($normalized) ? $normalized : null;
    }

    public static function resolvePostKey(string $serviceKey, ?string $input): ?string
    {
        $resolvedService = self::resolveServiceKey($serviceKey);
        if ($resolvedService === null) {
            return null;
        }

        $raw = strtolower(trim((string) $input));
        if ($raw === '') {
            return null;
        }

        $candidate = str_replace('-', '_', $raw);

        return self::isValidServicePost($resolvedService, $candidate) ? $candidate : null;
    }

    public static function deepLinkUrl(string $serviceKey, ?string $techPost = null, ?string $pin = null): string
    {
        $resolvedService = self::resolveServiceKey($serviceKey);
        $cleanPin = $pin !== null ? trim($pin) : '';

        if ($resolvedService === null) {
            return $cleanPin !== ''
                ? route('logbook.index', ['pin' => $cleanPin])
                : route('logbook.index');
        }

        $params = ['location' => self::serviceSlugFor($resolvedService)];
        $resolvedPost = self::resolvePostKey($resolvedService, $techPost);
        if ($resolvedPost !== null) {
            $params['role'] = $resolvedPost;
        }
        if ($cleanPin !== '') {
            $params['pin'] = $cleanPin;
        }

        return route('logbook.deep-link', $params);
    }

    public static function serviceLabelFor(string $serviceKey, bool $short = false): string
    {
        $normalized = self::normalizeServiceKey($serviceKey);
        $service = self::services()[$normalized] ?? null;

        if ($service === null) {
            return $serviceKey;
        }

        return $short ? $service['short_label'] : $service['label'];
    }

    public static function serviceBadgeClassesFor(string $serviceKey): string
    {
        $normalized = self::normalizeServiceKey($serviceKey);

        return self::services()[$normalized]['badge_classes'] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    }

    public static function postLabelFor(string $serviceKey, string $techPost): string
    {
        $normalized = self::normalizeServiceKey($serviceKey);

        return self::services()[$normalized]['posts'][$techPost]
            ?? self::allPosts()[$techPost]
            ?? $techPost;
    }

    public static function statusLabelFor(?string $status): string
    {
        $key = $status ?: 'open';

        return self::issueStatuses()[$key] ?? $key;
    }

    public static function statusBadgeClassesFor(?string $status): string
    {
        $key = $status ?: 'open';
        $badges = config('toolbox.logbook.status_badges', []);

        return $badges[$key] ?? ($badges['open'] ?? 'bg-amber-100 text-amber-800');
    }

    public static function severityLabelFor(?string $severity): string
    {
        $key = $severity ?: 'normal';

        return self::severities()[$key] ?? $key;
    }

    public static function severityBadgeClassesFor(?string $severity): string
    {
        $key = $severity ?: 'normal';
        $badges = config('toolbox.logbook.severity_badges', []);

        return $badges[$key] ?? ($badges['normal'] ?? 'bg-orange-50 text-orange-700');
    }

    /**
     * @return array{label: string, plain_label: string, badge_classes: string, text_class: string}
     */
    public static function outcomeMetaFor(?string $outcome): array
    {
        $outcomes = config('toolbox.logbook.outcomes', []);

        return $outcomes[$outcome ?? 'good'] ?? $outcomes['good'];
    }

    public static function summarizeNotes(string $notes): string
    {
        $firstLine = preg_split('/\r\n|\r|\n/', trim($notes), 2)[0] ?? trim($notes);

        return mb_strlen($firstLine) > 120 ? mb_substr($firstLine, 0, 117).'...' : $firstLine;
    }

    public function getServiceLabelAttribute(): string
    {
        return self::serviceLabelFor($this->service_key);
    }

    public function getServiceShortLabelAttribute(): string
    {
        return self::serviceLabelFor($this->service_key, true);
    }

    public function getServiceBadgeClassesAttribute(): string
    {
        return self::serviceBadgeClassesFor($this->service_key);
    }

    public function getPostLabelAttribute(): string
    {
        return self::postLabelFor($this->service_key, $this->tech_post);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabelFor($this->issue_status);
    }

    public function getStatusBadgeClassesAttribute(): string
    {
        return self::statusBadgeClassesFor($this->issue_status);
    }

    public function getSeverityLabelAttribute(): string
    {
        return self::severityLabelFor($this->severity);
    }

    public function getSeverityBadgeClassesAttribute(): string
    {
        return self::severityBadgeClassesFor($this->severity);
    }

    /**
     * @return array{label: string, plain_label: string, badge_classes: string, text_class: string}
     */
    public function getOutcomeMetaAttribute(): array
    {
        return self::outcomeMetaFor($this->outcome);
    }

    public function getPublicAdminNotesAttribute(): ?string
    {
        return $this->show_admin_notes_public ? $this->admin_notes : null;
    }

    public function getRenderedAdminNotesAttribute(): ?HtmlString
    {
        return app(MarkdownRenderer::class)->toHtml($this->admin_notes);
    }

    public function getRenderedPublicAdminNotesAttribute(): ?HtmlString
    {
        return app(MarkdownRenderer::class)->toHtml($this->public_admin_notes);
    }

    public function getDisplayTitleAttribute(): string
    {
        if ($this->is_issue) {
            return $this->issue_summary ?: 'Reported Tech Issue';
        }

        return "{$this->service_label} — {$this->post_label}";
    }

    /**
     * @param  Builder<TechLog>  $query
     * @return Builder<TechLog>
     */
    public function scopeActiveIssues(Builder $query): Builder
    {
        return $query
            ->where('is_issue', true)
            ->whereIn('issue_status', ['open', 'in_progress'])
            ->orderByRaw("CASE severity WHEN 'urgent' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE issue_status WHEN 'open' THEN 0 ELSE 1 END")
            ->orderByDesc('service_date')
            ->orderByDesc('created_at');
    }

    /**
     * @param  Builder<TechLog>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<TechLog>
     */
    public function scopeApplyFilters(Builder $query, array $filters, bool $includePrivateSearch = false): Builder
    {
        if (! empty($filters['only_issues'])) {
            $query->where('is_issue', true);

            $statusFilter = (string) ($filters['issue_status'] ?? 'active');
            if ($statusFilter === 'active') {
                $query->whereIn('issue_status', ['open', 'in_progress']);
            } elseif (array_key_exists($statusFilter, self::issueStatuses())) {
                $query->where('issue_status', $statusFilter);
            }
        }

        if (! empty($filters['service_key']) && self::isValidService((string) $filters['service_key'])) {
            $query->whereIn('service_key', self::serviceKeyGroup((string) $filters['service_key']));
        }

        if (! empty($filters['tech_post']) && array_key_exists((string) $filters['tech_post'], self::allPosts())) {
            $query->where('tech_post', (string) $filters['tech_post']);
        }

        if (! empty($filters['outcome']) && array_key_exists((string) $filters['outcome'], config('toolbox.logbook.outcomes', []))) {
            $query->where('outcome', (string) $filters['outcome']);
        }

        if (! empty($filters['severity']) && array_key_exists((string) $filters['severity'], self::severities())) {
            $query->where('severity', (string) $filters['severity']);
        }

        if (! empty($filters['since_date'])) {
            $query->whereDate('service_date', '>=', (string) $filters['since_date']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function (Builder $sub) use ($term, $includePrivateSearch): void {
                $sub->where('volunteer_name', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhere('issue_summary', 'like', $term);

                if ($includePrivateSearch) {
                    $sub->orWhere('admin_notes', 'like', $term);
                } else {
                    $sub->orWhere(function (Builder $pubNote) use ($term): void {
                        $pubNote->where('show_admin_notes_public', true)
                            ->where('admin_notes', 'like', $term);
                    });
                }
            });
        }

        return $query;
    }

    /**
     * @param  Builder<TechLog>  $query
     * @return Builder<TechLog>
     */
    public function scopeOrderForAdmin(Builder $query, bool $onlyIssues = false): Builder
    {
        if ($onlyIssues) {
            return $query
                ->orderByRaw("CASE issue_status WHEN 'open' THEN 0 WHEN 'in_progress' THEN 1 WHEN 'resolved' THEN 2 WHEN 'dismissed' THEN 3 ELSE 4 END")
                ->orderByRaw("CASE severity WHEN 'urgent' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END")
                ->orderByDesc('service_date')
                ->orderByDesc('created_at');
        }

        return $query
            ->orderByDesc('service_date')
            ->orderByDesc('created_at');
    }

    /**
     * @return array<string, int>
     */
    public static function adminStats(): array
    {
        $cutoffDate = Carbon::today()->subDays(30)->toDateString();

        $row = self::query()
            ->selectRaw("
                SUM(CASE WHEN is_issue = 1 AND issue_status = 'open' THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN is_issue = 1 AND issue_status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_count,
                SUM(CASE WHEN is_issue = 1 AND issue_status = 'resolved' THEN 1 ELSE 0 END) AS resolved_count,
                SUM(CASE WHEN is_issue = 1 AND issue_status IN ('open', 'in_progress') AND severity = 'urgent' THEN 1 ELSE 0 END) AS urgent_active_count,
                COUNT(*) AS total_logs,
                SUM(CASE WHEN service_date >= ? AND outcome = 'good' THEN 1 ELSE 0 END) AS good_last_30,
                SUM(CASE WHEN service_date >= ? AND outcome = 'bad' THEN 1 ELSE 0 END) AS bad_last_30
            ", [$cutoffDate, $cutoffDate])
            ->first();

        return [
            'open_count' => (int) ($row->open_count ?? 0),
            'in_progress_count' => (int) ($row->in_progress_count ?? 0),
            'resolved_count' => (int) ($row->resolved_count ?? 0),
            'urgent_active_count' => (int) ($row->urgent_active_count ?? 0),
            'total_logs' => (int) ($row->total_logs ?? 0),
            'good_last_30' => (int) ($row->good_last_30 ?? 0),
            'bad_last_30' => (int) ($row->bad_last_30 ?? 0),
        ];
    }

    public function promoteToIssue(string $severity = 'normal'): bool
    {
        if (! array_key_exists($severity, self::severities())) {
            $severity = 'normal';
        }

        $this->is_issue = true;
        $this->issue_status = $this->issue_status ?: 'open';
        $this->severity = $severity;
        if (blank($this->issue_summary)) {
            $this->issue_summary = self::summarizeNotes($this->notes);
        }

        return $this->save();
    }

    public function updateIssueStatus(string $status, ?int $adminUserId = null): bool
    {
        if (! array_key_exists($status, self::issueStatuses())) {
            return false;
        }

        $isClosed = in_array($status, ['resolved', 'dismissed'], true);

        $this->is_issue = true;
        $this->issue_status = $status;
        $this->resolved_at = $isClosed ? now() : null;
        $this->resolved_by = $isClosed ? $adminUserId : null;

        return $this->save();
    }

    public function recordNotificationResult(bool $sent, ?string $error = null): void
    {
        if ($sent) {
            $this->forceFill([
                'notified_at' => now(),
                'notification_error' => null,
            ])->save();

            return;
        }

        $this->forceFill([
            'notification_error' => mb_substr($error ?? 'Unknown mail error', 0, 255),
        ])->save();
    }
}
