<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'shopName' => Setting::getValue('shop_name', ''),
            'shopAddress' => Setting::getValue('shop_address', ''),
            'shopPhones' => Setting::getValue('shop_phones', ''),
            'shopWhatsapp' => Setting::getValue('shop_whatsapp', ''),
            'receiptPrefix' => Setting::getValue('receipt_prefix', 'R-'),
            'defaultPenalty' => Setting::getValue('default_penalty_percent', 20),
            'terms' => Setting::getValue('agreement_terms', ''),
            'whatsappMessage' => Setting::getValue('whatsapp_message', WhatsApp::DEFAULT_MESSAGE),
            'logoPath' => Setting::getValue('shop_logo'),
        ]);
    }

    public function update(UpdateSettingsRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->validated();

        foreach (['shop_name', 'shop_address', 'shop_phones', 'receipt_prefix', 'default_penalty_percent', 'agreement_terms', 'whatsapp_message'] as $key) {
            Setting::setValue($key, $data[$key]);
        }

        if (array_key_exists('shop_whatsapp', $data)) {
            Setting::setValue('shop_whatsapp', $data['shop_whatsapp']);
        }

        if ($request->hasFile('shop_logo')) {
            $old = Setting::getValue('shop_logo');
            if (is_string($old) && $old !== '') {
                Storage::disk('public')->delete($old);
            }

            $path = $request->file('shop_logo')->store('logos', 'public');
            Setting::setValue('shop_logo', $path);
        }

        $activity->record(ActivityLog::SETTINGS_CHANGED, 'Shop settings were saved.');

        return back()->with('success', 'Settings were saved.');
    }

    public function editTerms(): RedirectResponse
    {
        return redirect()->route('settings.edit');
    }

    public function editWhatsApp(): RedirectResponse
    {
        return redirect()->route('settings.edit');
    }
}
