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
        return view('admin.settings.edit', ['s' => array_merge(Setting::DEFAULTS, Setting::all_())]);
    }

    public function update(SettingsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $d = $request->validated();
        $values = [
            'org_name' => $d['org_name'],
            'support_email' => $d['support_email'] ?? '',
            'allow_registration' => $request->boolean('allow_registration') ? '1' : '0',
            'allowed_email_domain' => ltrim(strtolower($d['allowed_email_domain'] ?? ''), '@'),
            'default_locale' => $d['default_locale'],
        ];
        foreach ($values as $k => $v) {
            Setting::put($k, $v);
        }
        $audit->log('settings.updated', $request->user(), null, $values);

        return back()->with('success', __('messages.settings.updated'));
    }
}
