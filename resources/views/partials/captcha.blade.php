@if ($mode === 'math')
    <label>Verifikasi keamanan <span class="captcha-question">{{ $a }} + {{ $b }} = ?</span>
        <input name="captcha" inputmode="numeric" autocomplete="off" maxlength="2" placeholder="Hasil penjumlahan" required>
    </label>
@elseif ($ready)
    <div class="captcha-slot" data-turnstile data-sitekey="{{ config('lunasku.turnstile_site_key') }}" aria-label="Verifikasi keamanan"></div>
@else
    <p class="errors" role="alert">CAPTCHA belum dikonfigurasi. Hubungi pengelola aplikasi.</p>
@endif
