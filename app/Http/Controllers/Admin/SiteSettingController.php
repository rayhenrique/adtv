<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Models\SiteSetting;
use App\Services\AuditLogService;
use App\Support\PortalCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SiteSettingController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(): View
    {
        Gate::authorize('viewAny', SiteSetting::class);

        $settings = SiteSetting::query()
            ->orderBy('group')
            ->orderBy('id')
            ->get();

        if (! $settings->contains('key', 'youtube_api_key')) {
            $settings->push(new SiteSetting([
                'group' => 'youtube',
                'key' => 'youtube_api_key',
                'value' => '',
                'type' => 'string',
            ]));
        }

        $settingsByGroup = $settings->groupBy('group');

        return view('admin.settings.edit', [
            'settingsByGroup' => $settingsByGroup,
        ]);
    }

    public function update(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        Gate::authorize('update', SiteSetting::class);

        /** @var array<string, string|null> $incoming */
        $incoming = $request->validated('settings');

        foreach ($incoming as $key => $value) {
            if ($key === 'youtube_api_key') {
                SiteSetting::query()->updateOrCreate(
                    ['key' => 'youtube_api_key'],
                    [
                        'group' => 'youtube',
                        'value' => trim((string) ($value ?? '')),
                        'type' => 'string',
                    ],
                );

                continue;
            }

            SiteSetting::query()
                ->where('key', $key)
                ->update(['value' => $value ?? '']);
        }

        PortalCache::forgetAll();

        $this->auditLogService->record($request->user(), 'settings.updated', 'Atualizou configurações gerais do portal.');

        return redirect()->route('admin.settings.edit')->with('status', 'Configurações atualizadas com sucesso.');
    }
}
