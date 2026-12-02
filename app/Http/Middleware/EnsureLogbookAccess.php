<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;
use Symfony\Component\HttpFoundation\Response;

class EnsureLogbookAccess
{
    public const COOKIE_NAME = 'logbook_access';

    public static function configuredCode(): string
    {
        return trim((string) config('toolbox.logbook.access_code', ''));
    }

    public static function cookieValueFor(string $code): string
    {
        return hash_hmac('sha256', "logbook-access:{$code}", (string) config('app.key'));
    }

    public static function matchesCode(?string $candidate, string $expected): bool
    {
        if ($candidate === null) {
            return false;
        }

        return hash_equals($expected, trim($candidate));
    }

    public static function makeAccessCookie(Request $request, string $code): SymfonyCookie
    {
        $days = max(1, (int) config('toolbox.logbook.access_cookie_days', 180));

        return Cookie::make(
            name: self::COOKIE_NAME,
            value: self::cookieValueFor($code),
            minutes: $days * 24 * 60,
            path: '/',
            domain: null,
            secure: $request->isSecure(),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    public static function sanitizeRedirectTarget(?string $target): string
    {
        $fallback = route('logbook.index', [], false);

        if ($target === null) {
            return $fallback;
        }

        $trimmed = trim($target);
        if ($trimmed === '' || str_starts_with($trimmed, '//') || ! str_starts_with($trimmed, '/logbook')) {
            return $fallback;
        }

        return $trimmed;
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedCode = self::configuredCode();
        if ($expectedCode === '' || $request->user() !== null) {
            return $next($request);
        }

        $hasQueryCode = $request->isMethod('GET')
            && ($request->query->has('pin') || $request->query->has('code'));

        if ($this->hasValidCookie($request, $expectedCode)) {
            if ($hasQueryCode) {
                return redirect()->to($this->cleanCurrentUrl($request));
            }

            return $next($request);
        }

        if ($hasQueryCode) {
            $rateKey = 'logbook-unlock:'.$request->ip();
            if (RateLimiter::tooManyAttempts($rateKey, 10)) {
                return response('Too many PIN attempts. Please wait a minute and try again.', Response::HTTP_TOO_MANY_REQUESTS);
            }

            $candidate = $request->query->has('pin')
                ? (string) $request->query('pin')
                : (string) $request->query('code');

            if (self::matchesCode($candidate, $expectedCode)) {
                RateLimiter::clear($rateKey);

                return redirect()
                    ->to($this->cleanCurrentUrl($request))
                    ->withCookie(self::makeAccessCookie($request, $expectedCode));
            }

            RateLimiter::hit($rateKey, 60);

            return response()->view('logbook.unlock', [
                'redirectTo' => $this->cleanCurrentUrl($request),
                'invalidPin' => true,
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $request->isMethod('GET')) {
            return response('Team PIN verification is required to submit to the logbook.', Response::HTTP_FORBIDDEN);
        }

        return response()->view('logbook.unlock', [
            'redirectTo' => $this->cleanCurrentUrl($request),
            'invalidPin' => false,
        ], Response::HTTP_OK);
    }

    private function hasValidCookie(Request $request, string $expectedCode): bool
    {
        $cookieValue = $request->cookie(self::COOKIE_NAME);
        if (! is_string($cookieValue) || $cookieValue === '') {
            return false;
        }

        return hash_equals(self::cookieValueFor($expectedCode), $cookieValue);
    }

    private function cleanCurrentUrl(Request $request): string
    {
        $path = '/'.ltrim($request->path(), '/');
        $query = $request->query();
        unset($query['pin'], $query['code']);

        $url = $query === [] ? $path : $path.'?'.http_build_query($query);

        return self::sanitizeRedirectTarget($url);
    }
}
