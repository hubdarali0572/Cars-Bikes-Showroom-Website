<?php

namespace App\Support;

use App\Models\NotFoundLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NotFoundRequestLogger
{
    /**
     * Persist a failed request without ever breaking the error response.
     */
    public static function record(Request $request, int $statusCode = 404): ?NotFoundLog
    {
        try {
            $user = $request->user();

            return NotFoundLog::create([
                'user_id' => $user?->getKey(),
                'requested_url' => self::limit($request->fullUrl()),
                'request_method' => strtoupper($request->method()),
                'ip_address' => $request->ip(),
                'user_agent' => self::limit($request->userAgent()),
                'referrer_url' => self::limit($request->headers->get('referer')),
                'status_code' => $statusCode,
            ]);
        } catch (\Throwable $exception) {
            try {
                Log::warning('Unable to record failed request log.', [
                    'message' => $exception->getMessage(),
                    'url' => $request->fullUrl(),
                    'status_code' => $statusCode,
                ]);
            } catch (\Throwable) {
                // Never let logging failures affect the visitor's response.
            }

            return null;
        }
    }

    private static function limit(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Keep values safely within the MySQL TEXT column limit (65535 bytes).
        return mb_strcut($value, 0, 60000, 'UTF-8');
    }
}
