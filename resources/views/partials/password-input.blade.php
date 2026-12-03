{{--
    Kolom password dengan ikon mata. Satu klik di ikon mana pun = semua kolom password di form yang sama
    ikut tampil / tersembunyi bersamaan.
    Butuh: $name. Opsional: $id, $placeholder, $autocomplete, $required (bool), $minlength
--}}
<div class="input-group">
    <input type="password" name="{{ $name }}" @isset($id) id="{{ $id }}" @endisset data-pw
           placeholder="{{ $placeholder ?? '' }}" autocomplete="{{ $autocomplete ?? 'off' }}"
           @if ($required ?? false) required @endif @isset($minlength) minlength="{{ $minlength }}" @endisset>
    {{-- tabindex -1: tombol mata dilewati saat menekan Tab, langsung ke kolom berikutnya --}}
    <button type="button" class="input-addon pw-toggle" tabindex="-1" aria-label="Tampilkan password" title="Tampilkan password">
        <span class="pw-show">@include('partials.icon', ['name' => 'eye'])</span>
        <span class="pw-hide">@include('partials.icon', ['name' => 'eye-off'])</span>
    </button>
</div>

@once
@push('scripts')
<script>
    // Ikon mata password: klik satu = semua kolom password di form yang sama ikut tampil/tersembunyi
    document.addEventListener('click', e => {
        const btn = e.target.closest('.pw-toggle');
        if (!btn) return;
        const scope = btn.closest('form') || document;
        const show = !btn.classList.contains('is-shown');
        scope.querySelectorAll('input[data-pw]').forEach(i => i.type = show ? 'text' : 'password');
        scope.querySelectorAll('.pw-toggle').forEach(b => {
            b.classList.toggle('is-shown', show);
            b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            b.title = b.getAttribute('aria-label');
        });
    });
</script>
@endpush
@endonce
