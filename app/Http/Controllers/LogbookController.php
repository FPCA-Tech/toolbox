<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureLogbookAccess;
use App\Http\Requests\StorePublicLogbookRequest;
use App\Models\TechLog;
use App\Services\LogbookNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class LogbookController extends Controller
{
    private const MAX_FORM_AGE_SECONDS = 43200; // 12 hours

    public static function generateFormToken(?int $timestamp = null): string
    {
        $ts = $timestamp ?? now()->timestamp;
        $sig = hash_hmac('sha256', "logbook-form:{$ts}", (string) config('app.key'));

        return "{$ts}.{$sig}";
    }

    public function unlock(Request $request): RedirectResponse
    {
        $expectedCode = EnsureLogbookAccess::configuredCode();
        $redirectTo = EnsureLogbookAccess::sanitizeRedirectTarget($request->input('redirect_to'));

        if ($expectedCode === '') {
            return redirect()->to($redirectTo);
        }

        $candidate = (string) $request->input('code', '');

        if (! EnsureLogbookAccess::matchesCode($candidate, $expectedCode)) {
            return redirect()
                ->to($redirectTo)
                ->withErrors(['code' => 'That team PIN was not recognized. Please check the booth card and try again.']);
        }

        return redirect()
            ->to($redirectTo)
            ->withCookie(EnsureLogbookAccess::makeAccessCookie($request, $expectedCode));
    }

    public function index(Request $request, ?string $location = null, ?string $role = null): View
    {
        $services = TechLog::services();

        $deepLinkLocation = null;
        $deepLinkRole = null;

        if ($location !== null) {
            $deepLinkLocation = TechLog::resolveServiceKey($location);
            if ($deepLinkLocation === null) {
                abort(404);
            }

            if ($role !== null) {
                $deepLinkRole = TechLog::resolvePostKey($deepLinkLocation, $role);
                if ($deepLinkRole === null) {
                    abort(404);
                }
            }
        }

        if ($deepLinkLocation === null) {
            $queryLocation = $request->query('location') ?? $request->query('service');
            if (is_string($queryLocation) && $queryLocation !== '') {
                $deepLinkLocation = TechLog::resolveServiceKey($queryLocation);
            }
        }

        if ($deepLinkRole === null) {
            $queryRole = $request->query('role') ?? $request->query('post') ?? $request->query('area');
            if (is_string($queryRole) && $queryRole !== '') {
                $deepLinkRole = TechLog::resolvePostKey($deepLinkLocation ?? 'fellowship_hall', $queryRole);
            }
        }

        $hasOldInput = $request->session()->hasOldInput();
        $defaultService = $hasOldInput
            ? (string) old('service_key', $deepLinkLocation ?? 'fellowship_hall')
            : ($deepLinkLocation ?? 'fellowship_hall');

        if (! TechLog::isValidService($defaultService)) {
            $defaultService = $deepLinkLocation ?? 'fellowship_hall';
        }

        $selectedPosts = $services[$defaultService]['posts'];
        $defaultPost = $hasOldInput
            ? (string) old('tech_post', '')
            : ($deepLinkRole ?? '');

        if (! array_key_exists($defaultPost, $selectedPosts)) {
            $defaultPost = '';
        }

        $deepLinkActive = $deepLinkLocation !== null || $deepLinkRole !== null;
        $resetUrl = match (true) {
            $deepLinkLocation !== null => TechLog::deepLinkUrl($deepLinkLocation, $deepLinkRole),
            $deepLinkRole !== null => route('logbook.index', ['role' => $deepLinkRole]),
            default => route('logbook.index'),
        };

        $activeIssues = collect();
        $recentLogs = collect();
        $loadIssuesError = false;
        $loadRecentError = false;

        try {
            $activeIssues = TechLog::query()
                ->activeIssues()
                ->limit(25)
                ->get();
        } catch (Throwable $e) {
            Log::error('Public Logbook Active Issues Error', ['error' => $e->getMessage()]);
            $loadIssuesError = true;
        }

        try {
            $recentLogs = TechLog::query()
                ->applyFilters(['since_date' => now()->subDays(14)->toDateString()], false)
                ->orderByDesc('service_date')
                ->orderByDesc('created_at')
                ->limit(25)
                ->get();
        } catch (Throwable $e) {
            Log::error('Public Logbook Recent Logs Error', ['error' => $e->getMessage()]);
            $loadRecentError = true;
        }

        $servicesForJs = [];
        foreach ($services as $key => $svc) {
            $servicesForJs[$key] = [
                'label' => $svc['label'],
                'slug' => TechLog::serviceSlugFor($key),
                'posts' => $svc['posts'],
            ];
        }

        return view('logbook.index', [
            'services' => $services,
            'servicesForJs' => $servicesForJs,
            'logbookBasePath' => rtrim((string) parse_url(route('logbook.index'), PHP_URL_PATH), '/'),
            'selectedService' => $defaultService,
            'selectedPosts' => $selectedPosts,
            'selectedPost' => $defaultPost,
            'deepLinkLocation' => $deepLinkLocation,
            'deepLinkRole' => $deepLinkRole,
            'deepLinkActive' => $deepLinkActive,
            'resetUrl' => $resetUrl,
            'activeIssues' => $activeIssues,
            'recentLogs' => $recentLogs,
            'loadIssuesError' => $loadIssuesError,
            'loadRecentError' => $loadRecentError,
            'submittedSuccess' => session('submitted', false) || $request->query('submitted') === '1',
            'submittedFlagged' => session('flagged', false) || $request->query('flagged') === '1',
            'formToken' => self::generateFormToken(),
        ]);
    }

    public function store(Request $request, LogbookNotifier $notifier): RedirectResponse
    {
        // Honeypot spam trap — silently pretend submission succeeded.
        if ($request->filled('website')) {
            return $this->redirectAfterSubmit($request, false);
        }

        // Signed form-load timing check — blocks instant bot POSTs while
        // gracefully refreshing stale tabs left open in the booth.
        $minSeconds = max(0, (int) config('toolbox.logbook.min_submit_seconds', 3));
        if ($minSeconds > 0) {
            $tokenStatus = $this->validateFormToken($request->input('_form_token'), $minSeconds);

            if ($tokenStatus === 'expired') {
                return redirect()
                    ->to($this->resolveSubmitRedirectUrl($request))
                    ->withInput($request->except(['_token', '_form_token', 'website']))
                    ->withErrors(['form' => 'This page was open for a while and has been refreshed. Please click Submit again.']);
            }

            if ($tokenStatus !== 'valid') {
                return $this->redirectAfterSubmit($request, false);
            }
        }

        $validated = app(StorePublicLogbookRequest::class)->validated();

        $isIssue = (bool) ($validated['is_issue'] ?? false);
        $notes = trim((string) $validated['notes']);
        $volunteerName = trim((string) $validated['volunteer_name']);
        $issueSummary = trim((string) ($validated['issue_summary'] ?? ''));
        $severity = (string) ($validated['severity'] ?? 'normal');

        // Prevent accidental double-submissions or rapid replay duplicates.
        $recentDuplicate = TechLog::query()
            ->where('service_key', $validated['service_key'])
            ->whereDate('service_date', $validated['service_date'])
            ->where('tech_post', $validated['tech_post'])
            ->where('volunteer_name', $volunteerName)
            ->where('notes', $notes)
            ->where('created_at', '>=', now()->subMinutes(5))
            ->first();

        if ($recentDuplicate !== null) {
            return $this->redirectAfterSubmit($request, (bool) $recentDuplicate->is_issue);
        }

        if ($isIssue) {
            if ($issueSummary === '') {
                $issueSummary = TechLog::summarizeNotes($notes);
            }
        } else {
            $issueSummary = null;
            $severity = 'normal';
        }

        $log = TechLog::create([
            'service_key' => $validated['service_key'],
            'service_date' => $validated['service_date'],
            'tech_post' => $validated['tech_post'],
            'volunteer_name' => $volunteerName,
            'outcome' => $validated['outcome'],
            'notes' => $notes,
            'is_issue' => $isIssue,
            'issue_summary' => $issueSummary,
            'severity' => $severity,
            'issue_status' => $isIssue ? 'open' : null,
        ]);

        if ($log->is_issue) {
            $mailResult = $notifier->sendIssueAlert($log);
            $log->recordNotificationResult($mailResult['sent'], $mailResult['error']);
        }

        return $this->redirectAfterSubmit($request, $log->is_issue);
    }

    private function resolveSubmitRedirectUrl(Request $request): string
    {
        $presetLocation = TechLog::resolveServiceKey((string) $request->input('deep_link_location', ''));
        $presetRole = $presetLocation !== null
            ? TechLog::resolvePostKey($presetLocation, (string) $request->input('deep_link_role', ''))
            : null;

        return $presetLocation !== null
            ? TechLog::deepLinkUrl($presetLocation, $presetRole)
            : route('logbook.index');
    }

    private function redirectAfterSubmit(Request $request, bool $flagged): RedirectResponse
    {
        return redirect()->to($this->resolveSubmitRedirectUrl($request))->with([
            'submitted' => true,
            'flagged' => $flagged,
        ]);
    }

    private function validateFormToken(mixed $token, int $minSeconds): string
    {
        if (! is_string($token) || ! str_contains($token, '.')) {
            return 'invalid';
        }

        [$timestampStr, $signature] = explode('.', $token, 2);
        if (! ctype_digit($timestampStr) || $signature === '') {
            return 'invalid';
        }

        $expectedSignature = hash_hmac('sha256', "logbook-form:{$timestampStr}", (string) config('app.key'));
        if (! hash_equals($expectedSignature, $signature)) {
            return 'invalid';
        }

        $elapsed = now()->timestamp - (int) $timestampStr;
        if ($elapsed > self::MAX_FORM_AGE_SECONDS) {
            return 'expired';
        }

        if ($elapsed < $minSeconds) {
            return 'invalid';
        }

        return 'valid';
    }

    public function history(Request $request): View
    {
        $filterLocation = trim((string) $request->query('location', ''));
        $filterRole = trim((string) ($request->query('role') ?? $request->query('area', '')));
        $filterOutcome = trim((string) $request->query('outcome', ''));
        $filterOnlyIssues = (bool) $request->query('issues');
        $filterSearch = trim((string) $request->query('q', ''));

        $filters = [
            'service_key' => $filterLocation,
            'tech_post' => $filterRole,
            'outcome' => $filterOutcome,
            'only_issues' => $filterOnlyIssues,
            'issue_status' => 'all',
            'search' => $filterSearch,
        ];

        $entries = null;
        $loadError = false;

        try {
            $entries = TechLog::query()
                ->applyFilters($filters, false)
                ->orderByDesc('service_date')
                ->orderByDesc('created_at')
                ->paginate(30)
                ->withQueryString();
        } catch (Throwable $e) {
            Log::error('Public Logbook History Error', ['error' => $e->getMessage()]);
            $loadError = true;
        }

        return view('logbook.history', [
            'services' => TechLog::services(),
            'allPosts' => TechLog::allPosts(),
            'entries' => $entries,
            'loadError' => $loadError,
            'filterLocation' => $filterLocation,
            'filterRole' => $filterRole,
            'filterOutcome' => $filterOutcome,
            'filterOnlyIssues' => $filterOnlyIssues,
            'filterSearch' => $filterSearch,
        ]);
    }

    public function show(Request $request, int $techLog): Response
    {
        $from = $request->query('from') === 'history' ? 'history' : 'index';
        $backUrl = $from === 'history' ? route('logbook.history') : route('logbook.index');
        $backLabel = $from === 'history' ? 'Back to Logbook History' : 'Back to Logbook';

        $entry = null;
        $loadError = false;

        if ($techLog > 0) {
            try {
                $entry = TechLog::query()->find($techLog);
            } catch (Throwable $e) {
                Log::error('Public Logbook View Error', ['error' => $e->getMessage()]);
                $loadError = true;
            }
        }

        $status = ($entry === null && ! $loadError) ? 404 : 200;

        return response()->view('logbook.show', [
            'entry' => $entry,
            'loadError' => $loadError,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ], $status);
    }
}
