<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Congregation;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $congregationSlug = trim((string) $request->query('congregacao', ''));

        $selectedCongregation = $congregationSlug !== ''
            ? Congregation::query()->active()->where('slug', $congregationSlug)->first()
            : null;

        $upcomingEvents = Event::query()
            ->with(['congregation:id,name,slug'])
            ->upcoming()
            ->when($selectedCongregation !== null, fn ($q) => $q->where('congregation_id', $selectedCongregation->getKey()))
            ->paginate(12, ['*'], 'proximos_page')
            ->withQueryString();

        $pastEvents = Event::query()
            ->with(['congregation:id,name,slug'])
            ->past()
            ->when($selectedCongregation !== null, fn ($q) => $q->where('congregation_id', $selectedCongregation->getKey()))
            ->paginate(12, ['*'], 'realizados_page')
            ->withQueryString();

        $congregations = Congregation::query()
            ->active()
            ->select(['id', 'name', 'slug'])
            ->ordered()
            ->get();

        return view('portal.events.index', [
            'upcomingEvents' => $upcomingEvents,
            'pastEvents' => $pastEvents,
            'congregations' => $congregations,
            'selectedCongregation' => $selectedCongregation,
        ]);
    }

    public function show(string $slug): View
    {
        $event = Event::query()
            ->with(['congregation:id,name,slug,address,maps_url'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('portal.events.show', [
            'event' => $event,
        ]);
    }
}
