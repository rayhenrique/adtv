<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Congregation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CongregationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $neighborhood = trim((string) $request->query('bairro', ''));

        $congregations = Congregation::query()
            ->active()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('neighborhood', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($neighborhood !== '', fn ($q) => $q->where('neighborhood', $neighborhood))
            ->ordered()
            ->paginate(18)
            ->withQueryString();

        $neighborhoods = Congregation::query()
            ->active()
            ->select('neighborhood')
            ->distinct()
            ->orderBy('neighborhood')
            ->pluck('neighborhood');

        return view('portal.congregations.index', [
            'congregations' => $congregations,
            'neighborhoods' => $neighborhoods,
            'search' => $search,
            'selectedNeighborhood' => $neighborhood,
        ]);
    }

    public function show(string $slug): View
    {
        $congregation = Congregation::query()
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();

        $latestPosts = $congregation->posts()
            ->with(['category:id,name,slug'])
            ->published()
            ->orderByDesc('published_at')
            ->limit(6)
            ->get();

        $upcomingEvents = $congregation->events()
            ->upcoming()
            ->limit(6)
            ->get();

        return view('portal.congregations.show', [
            'congregation' => $congregation,
            'latestPosts' => $latestPosts,
            'upcomingEvents' => $upcomingEvents,
        ]);
    }
}
