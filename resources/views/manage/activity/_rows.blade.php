{{-- Baris riwayat. Dipakai halaman awal dan potongan infinite scroll. Butuh: $logs, $existing --}}
@foreach ($logs as $log)
    <tr>
        <td class="nowrap">{{ $log->created_at->format('d/m/Y') }}<br><small class="muted">{{ $log->created_at->format('H:i') }}</small></td>
        <td>{{ $log->user->name ?? 'akun terhapus' }}</td>
        <td><span class="pill act-{{ $log->action }}">{{ \App\Models\ActivityLog::ACTIONS[$log->action] ?? $log->action }}</span></td>
        <td>
            @if ($log->action !== 'hapus' && isset($existing[$log->document_id]))
                <a class="link fill" href="{{ route('documents.show', $log->document_id) }}"><span class="fit-text">{{ $log->description }}</span></a>
            @else
                <span class="fit-text">{{ $log->description }}</span>
            @endif
        </td>
    </tr>
@endforeach
