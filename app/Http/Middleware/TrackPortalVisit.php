<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\VisitTrackerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackPortalVisit
{
    public function __construct(
        private readonly VisitTrackerService $visitTracker,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $this->visitTracker->recordPageVisit($request);
        }

        return $response;
    }
}
