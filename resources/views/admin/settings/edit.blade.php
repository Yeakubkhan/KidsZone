@extends('layouts.admin')
@section('title', 'Settings')
@section('panel')
    <div class="panel-head"><h1><i class="fa-solid fa-gear" style="color:var(--orange)"></i> Shop Settings</h1>
        <a href="{{ route('home') }}" class="btn btn-outline btn-sm" target="_blank" rel="noopener">View storefront</a></div>

    @if($errors->any())
        <div class="form-errors"><ul>
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul></div>
    @endif

    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf

        {{-- Shop identity --}}
        <div class="card settings-card">
            <h3 class="settings-title"><i class="fa-solid fa-store"></i> Shop Identity</h3>
            <div class="form-row">
                <div class="form-group"><label for="shop_name">Shop name *</label>
                    <input class="form-control" id="shop_name" name="shop_name" value="{{ old('shop_name', $settings['shop_name']) }}" required></div>
                <div class="form-group"><label for="shop_tagline">Tagline</label>
                    <input class="form-control" id="shop_tagline" name="shop_tagline" value="{{ old('shop_tagline', $settings['shop_tagline']) }}"></div>
            </div>
            <div class="form-group"><label for="footer_about">Footer about text</label>
                <textarea class="form-control" id="footer_about" name="footer_about" style="min-height:70px">{{ old('footer_about', $settings['footer_about']) }}</textarea></div>
            <div class="form-group">
                <label>Shop logo (optional - replaces the letter mark)</label>
                @if(\App\Support\ShopSettings::logoUrl())
                    <img class="img-preview" src="{{ \App\Support\ShopSettings::logoUrl() }}" alt="Current logo">
                    <label class="checkbox-row" style="margin-bottom:10px">
                        <input type="checkbox" name="remove_logo" value="1"> Remove logo
                    </label>
                @endif
                <label for="shop_logo_file" style="font-weight:500">Upload logo</label>
                <input class="form-control" type="file" id="shop_logo_file" name="shop_logo_file" accept="image/*">
                <label for="shop_logo_url" style="font-weight:500;margin-top:10px">Or logo image URL</label>
                <input class="form-control" type="url" id="shop_logo_url" name="shop_logo_url"
                       value="{{ old('shop_logo_url', str_starts_with((string) $settings['shop_logo'], 'http') ? $settings['shop_logo'] : '') }}"
                       placeholder="https://...">
            </div>
        </div>

        {{-- Contact details --}}
        <div class="card settings-card">
            <h3 class="settings-title"><i class="fa-solid fa-address-book"></i> Contact Details</h3>
            <div class="form-row">
                <div class="form-group"><label for="hotline">Hotline</label>
                    <input class="form-control" id="hotline" name="hotline" value="{{ old('hotline', $settings['hotline']) }}"></div>
                <div class="form-group"><label for="contact_email">Contact email</label>
                    <input class="form-control" type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings['contact_email']) }}"></div>
            </div>
            <div class="form-group"><label for="contact_address">Address</label>
                <input class="form-control" id="contact_address" name="contact_address" value="{{ old('contact_address', $settings['contact_address']) }}"></div>
            <div class="form-row">
                <div class="form-group"><label for="bkash_number">bKash number (shown at checkout)</label>
                    <input class="form-control" id="bkash_number" name="bkash_number" value="{{ old('bkash_number', $settings['bkash_number']) }}"></div>
                <div class="form-group"><label for="nagad_number">Nagad number (shown at checkout)</label>
                    <input class="form-control" id="nagad_number" name="nagad_number" value="{{ old('nagad_number', $settings['nagad_number']) }}"></div>
            </div>
            <div class="form-row">
                @foreach(['facebook_url' => 'Facebook URL', 'instagram_url' => 'Instagram URL', 'tiktok_url' => 'TikTok URL', 'youtube_url' => 'YouTube URL'] as $key => $label)
                    <div class="form-group"><label for="{{ $key }}">{{ $label }}</label>
                        <input class="form-control" type="url" id="{{ $key }}" name="{{ $key }}"
                               value="{{ old($key, $settings[$key] !== '#' ? $settings[$key] : '') }}"
                               placeholder="https://..."></div>
                @endforeach
            </div>
        </div>

        {{-- Hero banner slides --}}
        @foreach([1, 2, 3] as $i)
            @php $p = "hero_slide_{$i}"; @endphp
            <div class="card settings-card">
                <h3 class="settings-title"><i class="fa-solid fa-image"></i> Hero Banner - Slide {{ $i }}</h3>
                <div class="form-row">
                    <div class="form-group"><label for="{{ $p }}_badge">Badge</label>
                        <input class="form-control" id="{{ $p }}_badge" name="{{ $p }}_badge" value="{{ old("{$p}_badge", $settings["{$p}_badge"]) }}"></div>
                    <div class="form-group"><label for="{{ $p }}_script">Script text (one line per row)</label>
                        <textarea class="form-control" id="{{ $p }}_script" name="{{ $p }}_script" style="min-height:56px">{{ old("{$p}_script", $settings["{$p}_script"]) }}</textarea></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="{{ $p }}_title">Banner title</label>
                        <input class="form-control" id="{{ $p }}_title" name="{{ $p }}_title" value="{{ old("{$p}_title", $settings["{$p}_title"]) }}"></div>
                    <div class="form-group"><label for="{{ $p }}_accent">Highlighted words (orange)</label>
                        <input class="form-control" id="{{ $p }}_accent" name="{{ $p }}_accent" value="{{ old("{$p}_accent", $settings["{$p}_accent"]) }}"></div>
                </div>
                <div class="form-group"><label for="{{ $p }}_title_suffix">Title after highlighted words</label>
                    <input class="form-control" id="{{ $p }}_title_suffix" name="{{ $p }}_title_suffix" value="{{ old("{$p}_title_suffix", $settings["{$p}_title_suffix"]) }}"></div>
                <div class="form-group"><label for="{{ $p }}_subtitle">Subtitle</label>
                    <textarea class="form-control" id="{{ $p }}_subtitle" name="{{ $p }}_subtitle" style="min-height:70px">{{ old("{$p}_subtitle", $settings["{$p}_subtitle"]) }}</textarea></div>
                <div class="form-row">
                    <div class="form-group"><label for="{{ $p }}_button_text">Button text</label>
                        <input class="form-control" id="{{ $p }}_button_text" name="{{ $p }}_button_text" value="{{ old("{$p}_button_text", $settings["{$p}_button_text"]) }}"></div>
                    <div class="form-group"><label for="{{ $p }}_button_link">Button link</label>
                        <input class="form-control" id="{{ $p }}_button_link" name="{{ $p }}_button_link" value="{{ old("{$p}_button_link", $settings["{$p}_button_link"]) }}" placeholder="/shop"></div>
                </div>
                <div class="form-group">
                    <label>Banner image</label>
                    @if(\App\Support\ShopSettings::imageUrl($settings["{$p}_image"]))
                        <img class="img-preview" src="{{ \App\Support\ShopSettings::imageUrl($settings["{$p}_image"]) }}" alt="Slide {{ $i }} banner preview">
                    @endif
                    <label for="{{ $p }}_image_file" style="font-weight:500">Upload banner image</label>
                    <input class="form-control" type="file" id="{{ $p }}_image_file" name="{{ $p }}_image_file" accept="image/*">
                    <label for="{{ $p }}_image_url" style="font-weight:500;margin-top:10px">Or banner image URL</label>
                    <input class="form-control" type="url" id="{{ $p }}_image_url" name="{{ $p }}_image_url"
                           value="{{ old("{$p}_image_url", str_starts_with((string) $settings["{$p}_image"], 'http') ? $settings["{$p}_image"] : '') }}"
                           placeholder="https://...">
                </div>
            </div>
        @endforeach

        {{-- Promo banner --}}
        <div class="card settings-card">
            <h3 class="settings-title"><i class="fa-solid fa-bullhorn"></i> Promo Banner</h3>
            <div class="form-row">
                <div class="form-group"><label for="promo_badge">Badge</label>
                    <input class="form-control" id="promo_badge" name="promo_badge" value="{{ old('promo_badge', $settings['promo_badge']) }}"></div>
                <div class="form-group"><label for="promo_script">Script text (one line per row)</label>
                    <textarea class="form-control" id="promo_script" name="promo_script" style="min-height:56px">{{ old('promo_script', $settings['promo_script']) }}</textarea></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="promo_title">Title</label>
                    <input class="form-control" id="promo_title" name="promo_title" value="{{ old('promo_title', $settings['promo_title']) }}"></div>
                <div class="form-group"><label for="promo_accent">Highlighted words (orange)</label>
                    <input class="form-control" id="promo_accent" name="promo_accent" value="{{ old('promo_accent', $settings['promo_accent']) }}"></div>
            </div>
            <div class="form-group"><label for="promo_title_suffix">Title second line</label>
                <input class="form-control" id="promo_title_suffix" name="promo_title_suffix" value="{{ old('promo_title_suffix', $settings['promo_title_suffix']) }}"></div>
            <div class="form-group"><label for="promo_subtitle">Subtitle</label>
                <textarea class="form-control" id="promo_subtitle" name="promo_subtitle" style="min-height:70px">{{ old('promo_subtitle', $settings['promo_subtitle']) }}</textarea></div>
            <div class="form-row">
                <div class="form-group"><label for="promo_button_text">Button text</label>
                    <input class="form-control" id="promo_button_text" name="promo_button_text" value="{{ old('promo_button_text', $settings['promo_button_text']) }}"></div>
                <div class="form-group"><label for="promo_button_link">Button link</label>
                    <input class="form-control" id="promo_button_link" name="promo_button_link" value="{{ old('promo_button_link', $settings['promo_button_link']) }}" placeholder="/shop"></div>
            </div>
            <div class="form-group">
                <label>Promo banner image</label>
                @if(\App\Support\ShopSettings::imageUrl($settings['promo_image']))
                    <img class="img-preview" src="{{ \App\Support\ShopSettings::imageUrl($settings['promo_image']) }}" alt="Promo banner preview">
                @endif
                <label for="promo_image_file" style="font-weight:500">Upload promo image</label>
                <input class="form-control" type="file" id="promo_image_file" name="promo_image_file" accept="image/*">
                <label for="promo_image_url" style="font-weight:500;margin-top:10px">Or promo image URL</label>
                <input class="form-control" type="url" id="promo_image_url" name="promo_image_url"
                       value="{{ old('promo_image_url', str_starts_with((string) $settings['promo_image'], 'http') ? $settings['promo_image'] : '') }}"
                       placeholder="https://...">
            </div>
        </div>


        {{-- bKash payment gateway --}}
        <div class="card settings-card">
            <h3 class="settings-title"><i class="fa-solid fa-mobile-screen"></i> bKash Payment Gateway</h3>
            <p style="color:var(--muted);font-size:13.5px;margin-top:0">
                Current mode: <b>{{ $bkash['mode'] }}</b> &middot;
                Credentials: <b>{{ $bkash['configured'] ? ($bkash['using_demo_credentials'] ? 'Public sandbox demo credentials' : 'Configured in .env') : 'Not configured' }}</b>
            </p>
            <label class="checkbox-row" style="margin-bottom:10px">
                <input type="hidden" name="bkash_enabled" value="0">
                <input type="checkbox" name="bkash_enabled" value="1" @checked(old('bkash_enabled', $bkash['enabled']))>
                Enable bKash Online Payment at checkout
            </label>
            <label class="checkbox-row" style="margin-bottom:10px">
                <input type="hidden" name="bkash_sandbox" value="0">
                <input type="checkbox" name="bkash_sandbox" value="1" @checked(old('bkash_sandbox', $bkash['sandbox']))>
                Demo / Sandbox mode (test payments, no real money)
            </label>
            @if($bkash['sandbox'])
                <p style="color:var(--muted);font-size:13.5px">
                    Test checkout with wallet <b>01770618575</b>, OTP <b>123456</b>, PIN <b>12121</b>.
                </p>
            @endif
            <p style="color:var(--muted);font-size:13.5px;margin-bottom:0">
                For live payments you need a bKash Merchant account. Put the merchant credentials in
                <code>.env</code> (<code>BKASH_APP_KEY</code>, <code>BKASH_APP_SECRET</code>,
                <code>BKASH_USERNAME</code>, <code>BKASH_PASSWORD</code>), turn sandbox mode off,
                and serve the site over HTTPS. Secrets are never stored in the database or shown here.
            </p>
        </div>

        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save settings</button>
    </form>
@endsection
