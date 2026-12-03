{{-- Baris Kelola Akun. Dipakai halaman awal dan potongan infinite scroll. Butuh: $users --}}
@foreach ($users as $u)
    <tr class="{{ $u->is_active ? '' : 'row-off' }}">
        <td class="col-check">
            @if ($u->is(auth()->user()))
                <input type="checkbox" disabled title="Akun Anda sendiri tidak bisa dihapus" aria-label="Akun Anda sendiri">
            @else
                <input type="checkbox" class="row-check" form="bulkUsers" name="ids[]" value="{{ $u->id }}"
                       data-name="{{ $u->name }} ({{ $u->username }})" aria-label="Pilih {{ $u->username }}">
            @endif
        </td>
        <td><strong>{{ $u->name }}</strong></td>
        <td>{{ $u->username }}</td>
        <td>@include('partials.role-badge', ['user' => $u])</td>
        <td>
            @if ($u->is_active)
                <span class="pill ok">Aktif</span>
            @else
                <span class="pill off">Nonaktif</span>
            @endif
        </td>
        <td class="num actions">
            <a class="icon-btn btn-warning" href="{{ route('manage.users.edit', $u) }}" title="Edit akun" aria-label="Edit akun {{ $u->username }}">
                @include('partials.icon', ['name' => 'pencil'])
            </a>
            @unless ($u->is(auth()->user()))
                <form method="POST" action="{{ route('manage.users.toggle', $u) }}"
                      data-confirm="{{ $u->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}"
                      data-confirm-text="{{ $u->is_active
                          ? 'Akun ' . $u->username . ' tidak dapat digunakan untuk login sampai diaktifkan kembali. Jika sedang login, sesinya akan langsung diakhiri.'
                          : 'Akun ' . $u->username . ' dapat kembali digunakan untuk login.' }}"
                      data-confirm-ok="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" data-confirm-tone="{{ $u->is_active ? 'danger' : 'primary' }}">
                    @csrf @method('PATCH')
                    @if ($u->is_active)
                        <button class="icon-btn btn-ghost" title="Nonaktifkan akun" aria-label="Nonaktifkan akun {{ $u->username }}">
                            @include('partials.icon', ['name' => 'ban'])
                        </button>
                    @else
                        <button class="icon-btn btn-success" title="Aktifkan akun" aria-label="Aktifkan akun {{ $u->username }}">
                            @include('partials.icon', ['name' => 'circle-check'])
                        </button>
                    @endif
                </form>
                <form method="POST" action="{{ route('manage.users.destroy', $u) }}"
                      data-confirm="Hapus akun"
                      data-confirm-text="Akun {{ $u->username }} akan dihapus secara permanen. Dokumen yang pernah diunggah akun ini tetap tersimpan. Untuk memblokir sementara, gunakan Nonaktifkan."
                      data-confirm-ok="Hapus akun">
                    @csrf @method('DELETE')
                    <button class="icon-btn btn-danger" title="Hapus akun" aria-label="Hapus akun {{ $u->username }}">
                        @include('partials.icon', ['name' => 'trash-2'])
                    </button>
                </form>
            @endunless
        </td>
    </tr>
@endforeach
