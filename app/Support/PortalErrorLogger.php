<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PortalErrorLogger
{
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'psw', 'otp', 'token', 'secret'];

    public static function capture(\Throwable $e, string $context = '', ?Request $request = null): string
    {
        $errorCode = 'ERR-' . now()->format('Ymd-His') . '-' . strtoupper(Str::random(4));
        $req       = $request ?? request();
        $actor     = Auth::check() ? (Auth::user()->Usr ?? 'auth_user') : 'guest';
        $fileLine  = $e->getFile() . ':' . $e->getLine();

        $payload = [];
        if ($req) {
            $payload = $req->except(self::REDACTED_KEYS);
        }

        Log::error("[{$errorCode}] {$context}: {$e->getMessage()}", [
            'actor'     => $actor,
            'method'    => $req?->method(),
            'url'       => $req?->fullUrl(),
            'file_line' => $fileLine,
            'trace'     => substr($e->getTraceAsString(), 0, 4000),
        ]);

        try {
            DB::table('cld_portal_error_log')->insert([
                'error_code'      => $errorCode,
                'context'         => substr($context ?: 'UnhandledException', 0, 100),
                'actor_usr'       => substr((string) $actor, 0, 30),
                'http_method'     => substr((string) ($req?->method() ?? ''), 0, 10),
                'url'             => substr((string) ($req?->fullUrl() ?? ''), 0, 255),
                'exception_class' => substr(get_class($e), 0, 120),
                'message'         => substr($e->getMessage(), 0, 500),
                'file_line'       => substr($fileLine, 0, 255),
                'stack_trace'     => substr($e->getTraceAsString(), 0, 8000),
                'request_payload' => empty($payload) ? null : substr((string) json_encode($payload), 0, 4000),
                'ip_address'      => $req?->ip(),
                'created_at'      => now(),
            ]);
        } catch (\Throwable) {
            // Do not allow secondary failure if DB is unavailable
        }

        return $errorCode;
    }
}
