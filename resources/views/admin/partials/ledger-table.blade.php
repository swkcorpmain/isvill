<form data-ledger-filters>
    <div class="overflow-x-auto">
        <table class="w-full text-xs sm:text-sm text-left">
            <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2 pr-3 align-top">
                        <label for="ledger-date" class="block mb-1">Waktu</label>
                        <input id="ledger-date" type="date" name="date" value="{{ $ledgerFilters['date'] ?? '' }}" data-ledger-filter
                            class="w-36 rounded-md border border-slate-300 px-2 py-1 text-[11px] font-normal normal-case text-slate-700" aria-label="Filter tanggal">
                    </th>
                    <th class="py-2 pr-3 align-top">
                        <label for="ledger-scope" class="block mb-1">Cakupan</label>
                        <select id="ledger-scope" name="scope" data-ledger-filter
                            class="w-32 rounded-md border border-slate-300 px-2 py-1 text-[11px] font-normal normal-case text-slate-700">
                            <option value="">Semua</option>
                            <option value="santri" @selected(($ledgerFilters['scope'] ?? '') === 'santri')>Dompet Santri</option>
                            <option value="common_pool" @selected(($ledgerFilters['scope'] ?? '') === 'common_pool')>Kas Umum</option>
                        </select>
                    </th>
                    <th class="py-2 pr-3 align-top">
                        <label for="ledger-santri" class="block mb-1">Santri</label>
                        <input id="ledger-santri" type="search" name="santri" value="{{ $ledgerFilters['santri'] ?? '' }}" data-ledger-filter
                            placeholder="Nama / NIS" class="w-32 rounded-md border border-slate-300 px-2 py-1 text-[11px] font-normal normal-case" aria-label="Filter santri">
                    </th>
                    <th class="py-2 pr-3 align-top">
                        <label for="ledger-description" class="block mb-1">Keterangan</label>
                        <input id="ledger-description" type="search" name="description" value="{{ $ledgerFilters['description'] ?? '' }}" data-ledger-filter
                            placeholder="Cari keterangan" class="w-40 rounded-md border border-slate-300 px-2 py-1 text-[11px] font-normal normal-case" aria-label="Filter keterangan">
                    </th>
                    <th class="py-2 pr-3 align-top">
                        <label class="block mb-1">Nominal</label>
                        <div class="flex gap-1">
                            <select name="direction" data-ledger-filter aria-label="Filter arah mutasi"
                                class="w-20 rounded-md border border-slate-300 px-1 py-1 text-[11px] font-normal normal-case">
                                <option value="">Arah</option>
                                <option value="credit" @selected(($ledgerFilters['direction'] ?? '') === 'credit')>Masuk</option>
                                <option value="debit" @selected(($ledgerFilters['direction'] ?? '') === 'debit')>Keluar</option>
                            </select>
                            <input type="number" name="amount_min" value="{{ $ledgerFilters['amount_min'] ?? '' }}" min="0" placeholder="Min" data-ledger-filter
                                class="w-20 rounded-md border border-slate-300 px-1 py-1 text-[11px] font-normal normal-case" aria-label="Nominal minimal">
                            <input type="number" name="amount_max" value="{{ $ledgerFilters['amount_max'] ?? '' }}" min="0" placeholder="Maks" data-ledger-filter
                                class="w-20 rounded-md border border-slate-300 px-1 py-1 text-[11px] font-normal normal-case" aria-label="Nominal maksimal">
                        </div>
                    </th>
                    <th class="py-2 text-right align-top">
                        <label class="block mb-1">Saldo Akhir</label>
                        <div class="flex justify-end gap-1">
                            <input type="number" name="balance_min" value="{{ $ledgerFilters['balance_min'] ?? '' }}" min="0" placeholder="Min" data-ledger-filter
                                class="w-20 rounded-md border border-slate-300 px-1 py-1 text-[11px] font-normal normal-case" aria-label="Saldo akhir minimal">
                            <input type="number" name="balance_max" value="{{ $ledgerFilters['balance_max'] ?? '' }}" min="0" placeholder="Maks" data-ledger-filter
                                class="w-20 rounded-md border border-slate-300 px-1 py-1 text-[11px] font-normal normal-case" aria-label="Saldo akhir maksimal">
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($recentLedgers as $l)
                    <tr>
                        <td class="py-2 pr-3 text-xs text-slate-500">{{ $l->created_at->format('d/m H:i') }}</td>
                        <td class="py-2 pr-3 text-xs font-semibold">{{ $l->ledger_scope === 'common_pool' ? 'Kas Umum' : 'Dompet Santri' }}</td>
                        <td class="py-2 pr-3 text-xs">{{ $l->santri?->full_name ?? '-' }}</td>
                        <td class="py-2 pr-3 text-xs text-slate-700">{{ $l->description }}</td>
                        <td class="py-2 pr-3 font-semibold {{ $l->direction === 'credit' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $l->direction === 'credit' ? '+' : '-' }}Rp{{ number_format($l->amount, 0, ',', '.') }}
                        </td>
                        <td class="py-2 text-right font-semibold">Rp{{ number_format($l->balance_after, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-5 text-center text-xs text-slate-400">Tidak ada mutasi yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</form>
