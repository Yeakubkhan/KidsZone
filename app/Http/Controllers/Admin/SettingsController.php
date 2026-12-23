<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BkashService;
use App\Support\ShopSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    /** Text settings: key => validation rules */
    private const TEXT_FIELDS = [
        'shop_name' => ['required', 'string', 'max:100'],
        'shop_tagline' => ['nullable', 'string', 'max:150'],
        'footer_about' => ['nullable', 'string', 'max:500'],
        'hotline' => ['nullable', 'string', 'max:30'],
        'contact_email' => ['nullable', 'email', 'max:150'],
        'contact_address' => ['nullable', 'string', 'max:255'],
        'facebook_url' => ['nullable', 'url', 'max:1000'],
        'instagram_url' => ['nullable', 'url', 'max:1000'],
        'tiktok_url' => ['nullable', 'url', 'max:1000'],
        'youtube_url' => ['nullable', 'url', 'max:1000'],
        'bkash_number' => ['nullable', 'string', 'max:30'],
        'nagad_number' => ['nullable', 'string', 'max:30'],
    ];

    /** Image settings (upload file "{key}_file" or URL "{key}_url") */
    private const IMAGE_FIELDS = [
        'shop_logo',
        'hero_slide_1_image', 'hero_slide_2_image', 'hero_slide_3_image',
        'promo_image',
    ];

    public function edit(BkashService $bkash)
    {
        return view('admin.settings.edit', [
            'settings' => ShopSettings::all(),
            'bkash' => [
                'enabled' => $bkash->isEnabled(),
                'sandbox' => $bkash->isSandbox(),
                'configured' => $bkash->isConfigured(),
                'using_demo_credentials' => $bkash->usingDemoCredentials(),
                'mode' => $bkash->modeLabel(),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $rules = self::TEXT_FIELDS;

        foreach (['hero_slide_1', 'hero_slide_2', 'hero_slide_3', 'promo'] as $prefix) {
            $rules["{$prefix}_badge"] = ['nullable', 'string', 'max:60'];
            $rules["{$prefix}_title"] = ['nullable', 'string', 'max:150'];
            $rules["{$prefix}_accent"] = ['nullable', 'string', 'max:100'];
            $rules["{$prefix}_title_suffix"] = ['nullable', 'string', 'max:150'];
            $rules["{$prefix}_subtitle"] = ['nullable', 'string', 'max:500'];
            $rules["{$prefix}_button_text"] = ['nullable', 'string', 'max:80'];
            // Relative path (/shop) or full URL
            $rules["{$prefix}_button_link"] = ['nullable', 'string', 'max:1000'];
            $rules["{$prefix}_script"] = ['nullable', 'string', 'max:80'];
        }
        foreach (self::IMAGE_FIELDS as $key) {
            $rules["{$key}_file"] = ['nullable', 'image', 'max:4096'];
            $rules["{$key}_url"] = ['nullable', 'url', 'max:1000'];
        }
        $rules['remove_logo'] = ['nullable', 'boolean'];
        $rules['bkash_enabled'] = ['nullable', 'boolean'];
        $rules['bkash_sandbox'] = ['nullable', 'boolean'];

        $data = $request->validate($rules);

        $values = [];
        foreach (array_keys($rules) as $key) {
            $isImageInput = collect(self::IMAGE_FIELDS)
                ->contains(fn ($imageKey) => $key === "{$imageKey}_file" || $key === "{$imageKey}_url");
            if ($isImageInput || $key === 'remove_logo'
                || $key === 'bkash_enabled' || $key === 'bkash_sandbox') {
                continue;
            }
            $value = $data[$key] ?? '';
            // Social links: empty means "not set" -> placeholder '#'
            if (str_ends_with($key, '_url') && ($value === '' || $value === null)) {
                $value = '#';
            }
            $values[$key] = $value ?? '';
        }

        foreach (self::IMAGE_FIELDS as $key) {
            if ($request->hasFile("{$key}_file")) {
                $this->deleteLocalImage(ShopSettings::get($key));
                $values[$key] = $request->file("{$key}_file")->store('settings', 'public');
            } elseif (! empty($data["{$key}_url"])) {
                $values[$key] = $data["{$key}_url"];
            }
            // Neither provided: keep the existing image untouched.
        }

        if ($request->boolean('remove_logo')) {
            $this->deleteLocalImage(ShopSettings::get('shop_logo'));
            $values['shop_logo'] = '';
        }

        // bKash gateway toggles (checkbox + hidden 0 field)
        $values['bkash_enabled'] = $request->boolean('bkash_enabled') ? '1' : '0';
        $values['bkash_sandbox'] = $request->boolean('bkash_sandbox') ? '1' : '0';

        ShopSettings::update($values);

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Settings saved. The storefront has been updated.');
    }

    private function deleteLocalImage(?string $image): void
    {
        if ($image && ! Str::startsWith($image, ['http://', 'https://', '//'])) {
            Storage::disk('public')->delete($image);
        }
    }
}
