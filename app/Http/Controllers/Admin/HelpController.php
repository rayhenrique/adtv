<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminHelpGuide;
use App\Support\ReleaseNotes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $requestedTab = (string) $request->query('tab', '');
        $validTabs = ['correspondente', 'editor', 'admin', 'novidades'];
        if ($requestedTab === 'changelog') {
            $requestedTab = 'novidades';
        }

        $defaultTab = in_array($requestedTab, $validTabs, true)
            ? $requestedTab
            : $user->role->value;

        return view('admin.help.index', [
            'user' => $user,
            'defaultTab' => $defaultTab,
            'currentVersion' => ReleaseNotes::currentVersion(),
            'currentRelease' => ReleaseNotes::currentRelease(),
            'releases' => ReleaseNotes::all(),
            'guideRoles' => AdminHelpGuide::roles(),
            'permissionMatrix' => AdminHelpGuide::permissionMatrix(),
            'guideModules' => AdminHelpGuide::modules(),
        ]);
    }

    public function dismissRelease(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $version = ReleaseNotes::currentVersion();

        $user->forceFill([
            'last_seen_version' => $version,
        ])->save();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'version' => $version,
            ]);
        }

        return back();
    }
}
