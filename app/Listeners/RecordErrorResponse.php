<?php

namespace App\Listeners;

use App\Support\NotFoundRequestLogger;
use Illuminate\Foundation\Http\Events\RequestHandled;

class RecordErrorResponse
{
    /**
     * Persist every failed HTTP response using its real status code.
     *
     * This listener is registered automatically through Laravel's event
     * discovery (app/Listeners). It runs after the kernel has rendered both
     * normal responses and exception responses (403, 404, 419, 500, ...), so
     * the stored status always matches what the visitor actually received.
     */
    public function handle(RequestHandled $event): void
    {
        $response = $event->response;
        $statusCode = $response->getStatusCode();

        if ($statusCode < 400) {
            return;
        }

        // Inertia asks the client for a full-page visit through a 409 response
        // carrying X-Inertia-Location. That handshake is not a real error; the
        // follow-up request is logged with the actual status instead.
        if ($statusCode === 409 && $response->headers->has('X-Inertia-Location')) {
            return;
        }

        NotFoundRequestLogger::record($event->request, $statusCode);
    }
}
