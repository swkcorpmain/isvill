<div class="overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="py-2.5 pr-3">Tanggal / Referensi</th>
                <th class="py-2.5 pr-3">Santri</th>
                <th class="py-2.5 pr-3">Nominal</th>
                <th class="py-2.5 pr-3">Keputusan Pengurus</th>
                <th class="py-2.5 pr-3">Status Eksekusi</th>
                <th class="py-2.5">Catatan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($recentDecisions as $req)
                <tr>
                    <td class="py-3 pr-3">
                        <div class="font-mono text-xs font-semibold">{{ $req->reference_code }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $req->approved_at ? $req->approved_at->format('d/m/Y H:i') : ($req->processed_at ? $req->processed_at->format('d/m/Y H:i') : $req->updated_at->format('d/m/Y H:i')) }}
                        </div>
                    </td>
                    <td class="py-3 pr-3">
                        <div class="font-semibold text-slate-900">{{ $req->santri->full_name }}</div>
                        <div class="text-xs text-slate-500">NIS {{ $req->santri->nis }}</div>
                    </td>
                    <td class="py-3 pr-3 font-bold text-emerald-700">Rp{{ number_format($req->amount, 0, ',', '.') }}</td>
                    <td class="py-3 pr-3">
                        @if($req->status === \App\Models\DisbursementRequest::STATUS_REJECTED)
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Ditolak</span>
                        @elseif($req->approver)
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Disetujui</span>
                            <div class="mt-1 text-xs text-slate-500">{{ $req->approver->name }}</div>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">Diproses</span>
                        @endif
                    </td>
                    <td class="py-3 pr-3">
                        @php
                            $executionClasses = match ($req->status) {
                                \App\Models\DisbursementRequest::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-800',
                                \App\Models\DisbursementRequest::STATUS_REJECTED => 'bg-rose-100 text-rose-700',
                                \App\Models\DisbursementRequest::STATUS_FAILED => 'bg-rose-100 text-rose-700',
                                \App\Models\DisbursementRequest::STATUS_PROCESSING => 'bg-sky-100 text-sky-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                        @endphp
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $executionClasses }}">
                            {{ strtoupper(str_replace('_', ' ', $req->status)) }}
                        </span>
                    </td>
                    <td class="py-3 text-xs text-slate-600">{{ $req->rejection_or_failure_note ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-xs text-slate-400">Belum ada riwayat keputusan ACC pencairan.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
