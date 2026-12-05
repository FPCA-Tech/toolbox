<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureLogbookAccess;
use App\Http\Requests\UpdateIssueRequest;
use App\Models\TechLog;
use App\Services\LogbookNotifier;
use App\Services\MarkdownRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class LogbookController extends Controller
{
    public function index(Request $request, LogbookNotifier $notifier): View
    {
        $tab = $request->query('tab') === 'logs' ? 'logs' : 'issues';
        $filterStatus = (string) $request->query('status', 'active');
        $filterService = (string) $request->query('service', '');
        $filterPost = (string) $request->query('post', '');
        $filterOutcome = (string) $request->query('outcome', '');
        $filterSearch = trim((string) $request->query('q', ''));
        $highlightId = (int) ($request->query('highlight') ?? session('highlight', 0));

        $stats = [
            'open_count' => 0,
            'in_progress_count' => 0,
            'resolved_count' => 0,
            'urgent_active_count' => 0,
            'total_logs' => 0,
            'good_last_30' => 0,
            'bad_last_30' => 0,
        ];
        $rows = collect();
        $dbLoadError = '';

        try {
            $stats = TechLog::adminStats();
            $rows = TechLog::query()
                ->applyFilters([
                    'only_issues' => $tab === 'issues',
                    'issue_status' => $filterStatus,
                    'service_key' => $filterService,
                    'tech_post' => $filterPost,
                    'outcome' => $filterOutcome,
                    'search' => $filterSearch,
                ], true)
                ->orderForAdmin($tab === 'issues')
                ->limit(150)
                ->get();
        } catch (Throwable $e) {
            Log::error('Admin Logbook Load Error', ['error' => $e->getMessage()]);
            $dbLoadError = 'Could not load tech logbook records: '.$e->getMessage();
        }

        $filterParams = array_filter([
            'tab' => $tab,
            'status' => $tab === 'issues' ? $filterStatus : null,
            'service' => $filterService !== '' ? $filterService : null,
            'post' => $filterPost !== '' ? $filterPost : null,
            'outcome' => ($tab === 'logs' && $filterOutcome !== '') ? $filterOutcome : null,
            'q' => $filterSearch !== '' ? $filterSearch : null,
        ], static fn ($value): bool => $value !== null && $value !== '');

        $accessCode = EnsureLogbookAccess::configuredCode();
        $publicLogbookUrl = $accessCode !== ''
            ? route('logbook.index', ['pin' => $accessCode])
            : route('logbook.index');

        $services = TechLog::services();
        $deepLinkGroups = [];
        foreach ($services as $serviceKey => $svc) {
            $locationUrl = TechLog::deepLinkUrl($serviceKey, null, $accessCode);
            $locationOpenUrl = TechLog::deepLinkUrl($serviceKey);
            $locationPath = (string) parse_url($locationOpenUrl, PHP_URL_PATH);
            $locationDisplayPath = $accessCode !== ''
                ? $locationPath.'?'.http_build_query(['pin' => $accessCode])
                : $locationPath;

            $roleLinks = [];
            foreach ($svc['posts'] as $postKey => $postLabel) {
                $roleUrl = TechLog::deepLinkUrl($serviceKey, $postKey, $accessCode);
                $roleOpenUrl = TechLog::deepLinkUrl($serviceKey, $postKey);
                $rolePath = (string) parse_url($roleOpenUrl, PHP_URL_PATH);
                $roleDisplayPath = $accessCode !== ''
                    ? $rolePath.'?'.http_build_query(['pin' => $accessCode])
                    : $rolePath;

                $roleLinks[] = [
                    'key' => $postKey,
                    'label' => $postLabel,
                    'url' => $roleUrl,
                    'open_url' => $roleOpenUrl,
                    'path' => $roleDisplayPath,
                ];
            }

            $deepLinkGroups[] = [
                'key' => $serviceKey,
                'label' => $svc['label'],
                'description' => $svc['description'],
                'badge_classes' => $svc['badge_classes'],
                'url' => $locationUrl,
                'open_url' => $locationOpenUrl,
                'path' => $locationDisplayPath,
                'roles' => $roleLinks,
            ];
        }

        return view('admin.logbook.index', [
            'services' => $services,
            'allPosts' => TechLog::allPosts(),
            'severities' => TechLog::severities(),
            'issueStatuses' => TechLog::issueStatuses(),
            'tab' => $tab,
            'filterStatus' => $filterStatus,
            'filterService' => $filterService,
            'filterPost' => $filterPost,
            'filterOutcome' => $filterOutcome,
            'filterSearch' => $filterSearch,
            'filterParams' => $filterParams,
            'highlightId' => $highlightId,
            'stats' => $stats,
            'activeTotal' => $stats['open_count'] + $stats['in_progress_count'],
            'rows' => $rows,
            'dbLoadError' => $dbLoadError,
            'publicLogbookUrl' => $publicLogbookUrl,
            'pinProtectionEnabled' => $accessCode !== '',
            'deepLinkGroups' => $deepLinkGroups,
            'mailerConfigured' => $notifier->isConfigured(),
            'transportSummary' => $notifier->getTransportSummary(),
        ]);
    }

    public function show(Request $request, int $techLog): Response
    {
        $fromParam = (string) $request->query('from', '');
        $from = in_array($fromParam, ['issues', 'logs'], true) ? $fromParam : '';

        $entry = null;
        $dbLoadError = '';

        if ($techLog > 0) {
            try {
                $entry = TechLog::query()->find($techLog);
            } catch (Throwable $e) {
                Log::error('Admin Logbook View Load Error', ['error' => $e->getMessage()]);
                $dbLoadError = 'Could not load logbook entry: '.$e->getMessage();
            }
        }

        $backTab = $from !== '' ? $from : ($entry !== null && $entry->is_issue ? 'issues' : 'logs');
        $backUrl = $backTab === 'issues'
            ? route('admin.logbook.index', ['tab' => 'issues', 'status' => 'active'])
            : route('admin.logbook.index', ['tab' => 'logs']);
        $backLabel = $backTab === 'issues' ? 'Back to Issue Tracker' : 'Back to All Logs';

        $status = ($entry === null && $dbLoadError === '') ? 404 : 200;

        $accessCode = EnsureLogbookAccess::configuredCode();
        $publicEntryUrl = $entry !== null
            ? route('logbook.show', array_filter([
                'techLog' => $entry->id,
                'pin' => $accessCode !== '' ? $accessCode : null,
            ]))
            : null;

        return response()->view('admin.logbook.show', [
            'entry' => $entry,
            'from' => $from,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
            'publicEntryUrl' => $publicEntryUrl,
            'dbLoadError' => $dbLoadError,
            'severities' => TechLog::severities(),
            'issueStatuses' => TechLog::issueStatuses(),
        ], $status);
    }

    public function update(UpdateIssueRequest $request, TechLog $techLog): RedirectResponse
    {
        $validated = $request->validated();
        $status = (string) $validated['issue_status'];
        $isClosed = in_array($status, ['resolved', 'dismissed'], true);

        $issueSummary = trim((string) ($validated['issue_summary'] ?? ''));
        $adminNotes = trim((string) ($validated['admin_notes'] ?? ''));

        $techLog->update([
            'is_issue' => true,
            'issue_status' => $status,
            'severity' => (string) $validated['severity'],
            'issue_summary' => $issueSummary !== '' ? $issueSummary : null,
            'admin_notes' => $adminNotes !== '' ? $adminNotes : null,
            'show_admin_notes_public' => (bool) ($validated['show_admin_notes_public'] ?? false),
            'resolved_at' => $isClosed ? now() : null,
            'resolved_by' => $isClosed ? $request->user()?->id : null,
        ]);

        return $this->redirectAfterMutation($request, $techLog, 'Issue updated successfully.');
    }

    public function updateStatus(Request $request, TechLog $techLog): RedirectResponse
    {
        $validated = $request->validate([
            'new_status' => ['required', 'string', Rule::in(array_keys(TechLog::issueStatuses()))],
        ]);

        $techLog->updateIssueStatus((string) $validated['new_status'], $request->user()?->id);

        return $this->redirectAfterMutation($request, $techLog, 'Issue updated successfully.');
    }

    public function promote(Request $request, TechLog $techLog): RedirectResponse
    {
        $validated = $request->validate([
            'severity' => ['nullable', 'string', Rule::in(array_keys(TechLog::severities()))],
        ]);

        $techLog->promoteToIssue((string) ($validated['severity'] ?? 'normal'));

        if ($request->input('return_to') === 'show') {
            return redirect()
                ->route('admin.logbook.show', array_filter([
                    'techLog' => $techLog->id,
                    'from' => $request->input('from'),
                ]))
                ->with('status', 'Log entry flagged as an open issue.');
        }

        return redirect()
            ->route('admin.logbook.index', [
                'tab' => 'issues',
                'status' => 'active',
                'highlight' => $techLog->id,
            ])
            ->with('status', 'Log entry flagged as an open issue.');
    }

    public function destroy(Request $request, TechLog $techLog): RedirectResponse
    {
        $techLog->delete();

        if ($request->input('return_to') === 'show') {
            $returnTab = in_array($request->input('from'), ['issues', 'logs'], true)
                ? (string) $request->input('from')
                : 'logs';

            return redirect()
                ->route('admin.logbook.index', ['tab' => $returnTab])
                ->with('status', 'Entry deleted.');
        }

        return redirect()
            ->route('admin.logbook.index', $this->extractFilterParams($request))
            ->with('status', 'Entry deleted.');
    }

    public function previewMarkdown(Request $request, MarkdownRenderer $markdown): JsonResponse
    {
        $validated = $request->validate([
            'markdown' => ['nullable', 'string', 'max:65535'],
        ]);

        $rendered = $markdown->toHtml($validated['markdown'] ?? null);

        return response()->json([
            'html' => $rendered?->toHtml() ?? '',
        ]);
    }

    public function sendTestEmail(Request $request, LogbookNotifier $notifier): RedirectResponse
    {
        $result = $notifier->sendTestEmail();

        if ($result['sent']) {
            return redirect()
                ->route('admin.logbook.index', $this->extractFilterParams($request))
                ->with('status', 'Test notification email sent!');
        }

        return redirect()
            ->route('admin.logbook.index', $this->extractFilterParams($request))
            ->with('error', 'Test email failed: '.($result['error'] ?? 'Unknown error'));
    }

    private function redirectAfterMutation(Request $request, TechLog $techLog, string $message): RedirectResponse
    {
        if ($request->input('return_to') === 'show') {
            return redirect()
                ->route('admin.logbook.show', array_filter([
                    'techLog' => $techLog->id,
                    'from' => $request->input('from'),
                ]))
                ->with('status', $message);
        }

        $params = $this->extractFilterParams($request);
        $params['highlight'] = $techLog->id;

        return redirect()
            ->route('admin.logbook.index', $params)
            ->with('status', $message);
    }

    /**
     * @return array<string, string>
     */
    private function extractFilterParams(Request $request): array
    {
        $tab = $request->input('tab') === 'logs' ? 'logs' : 'issues';

        return array_filter([
            'tab' => $tab,
            'status' => $tab === 'issues' ? (string) $request->input('filter_status', 'active') : null,
            'service' => (string) $request->input('filter_service', ''),
            'post' => (string) $request->input('filter_post', ''),
            'outcome' => $tab === 'logs' ? (string) $request->input('filter_outcome', '') : null,
            'q' => trim((string) $request->input('filter_q', '')),
        ], static fn ($value): bool => $value !== null && $value !== '');
    }
}
