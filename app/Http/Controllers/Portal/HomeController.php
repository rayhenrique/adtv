<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\HomeDataService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(HomeDataService $homeDataService): View
    {
        return view('portal.home', $homeDataService->getHomeData());
    }
}
