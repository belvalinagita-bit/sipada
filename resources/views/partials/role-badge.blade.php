{{-- Badge role: "Superadmin" atau nama bidang (Sekretariat / AJT / MRLL / PPJ). Butuh: $user --}}
<span class="role-badge role-{{ $user->roleOption() ?? 'none' }}">{{ $user->roleLabel() }}</span>
