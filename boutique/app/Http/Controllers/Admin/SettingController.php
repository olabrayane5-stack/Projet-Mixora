<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = Setting::allValues();

        $activePaymentMethods = $settings['payment_methods'] ?? [];

        return view('admin.settings.edit', [
            'settings' => $settings,
            'paymentMethods' => PaymentMethod::cases(),
            'activePaymentMethods' => is_array($activePaymentMethods) ? $activePaymentMethods : [],
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        Setting::setMany($request->settingsData());

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Les réglages ont été enregistrés.');
    }
}
