<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        $tenant = request()->user()->tenant;
        abort_unless($tenant, 403);

        return view('admin.settings.edit', ['s' => [
            'org_name' => $tenant->name,
            'support_email' => $tenant->support_email ?? '',
            'default_locale' => $tenant->default_locale ?? 'id',
        ]]);
    }

    public function update(SettingsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $d = $request->validated();
        $tenant = $request->user()->tenant;
        abort_unless($tenant, 403);

        $before = ['name' => $tenant->name, 'support_email' => $tenant->support_email, 'default_locale' => $tenant->default_locale];
        $tenant->fill([
            'name' => $d['org_name'],
            'support_email' => $d['support_email'] ?? null,
            'default_locale' => $d['default_locale'],
        ])->save();

        $audit->log('workspace.settings_updated', $request->user(), $tenant, [
            'before' => $before,
            'after' => ['name' => $tenant->name, 'support_email' => $tenant->support_email, 'default_locale' => $tenant->default_locale],
        ]);

        return back()->with('success', __('messages.settings.updated'));
    }
}
