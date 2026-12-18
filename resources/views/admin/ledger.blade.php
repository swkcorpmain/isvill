@extends('layouts.app')

@section('title', 'Buku Besar Keuangan')
@section('page_title', 'Buku Besar Keuangan')
@section('page_subtitle', 'Riwayat mutasi keuangan dengan filter asynchronous')

@section('content')
<section class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
        <div>
            <h3 class="text-base font-bold text-slate-900">Mutasi Keuangan</h3>
            <p class="text-xs text-slate-500">Menampilkan hingga 15 mutasi terbaru dari 3 hari terakhir. Gunakan filter pada tiap kolom; hasil diperbarui tanpa memuat ulang halaman.</p>
        </div>
        <div class="flex items-center gap-3">
            <span id="ledger-loading" class="hidden text-xs text-slate-500" aria-live="polite">Memuat data...</span>
            <a id="ledger-export" href="{{ route('admin.ledger.export') }}" data-endpoint="{{ route('admin.ledger.export') }}"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                Export Excel
            </a>
        </div>
    </div>
    <div id="ledger-error" class="hidden mb-3 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700" role="alert"></div>
    <div id="ledger-content" data-endpoint="{{ route('admin.ledger.data') }}">
        @include('admin.partials.ledger-table', ['recentLedgers' => $recentLedgers, 'ledgerFilters' => $ledgerFilters])
    </div>
</section>
@push('scripts')
<script>
    (function () {
        const container = document.getElementById('ledger-content');
        const loading = document.getElementById('ledger-loading');
        const errorBox = document.getElementById('ledger-error');
        const exportButton = document.getElementById('ledger-export');
        let debounceTimer;
        let requestController;

        async function refreshLedger(queryString) {
            updateExportLink(queryString);
            if (requestController) requestController.abort();
            const controller = new AbortController();
            requestController = controller;
            loading.classList.remove('hidden');
            errorBox.classList.add('hidden');

            try {
                const url = new URL(container.dataset.endpoint, window.location.origin);
                url.search = queryString;
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error(response.status === 422 ? 'Filter tidak valid. Periksa nilai yang dimasukkan.' : 'Gagal memuat Buku Besar.');
                }

                const data = await response.json();
                container.innerHTML = data.html;
            } catch (error) {
                if (error.name !== 'AbortError') {
                    errorBox.textContent = error.message || 'Gagal memuat Buku Besar.';
                    errorBox.classList.remove('hidden');
                }
            } finally {
                if (requestController === controller) {
                    loading.classList.add('hidden');
                }
            }
        }

        function currentFilters() {
            const form = container.querySelector('[data-ledger-filters]');
            return new URLSearchParams(new FormData(form));
        }

        function updateExportLink(queryString) {
            const url = new URL(exportButton.dataset.endpoint, window.location.origin);
            url.search = queryString;
            exportButton.href = url.toString();
        }

        container.addEventListener('submit', (event) => {
            if (!event.target.matches('[data-ledger-filters]')) return;
            event.preventDefault();
            clearTimeout(debounceTimer);
            refreshLedger(currentFilters().toString());
        });

        container.addEventListener('input', (event) => {
            if (!event.target.matches('[data-ledger-filter]')) return;
            clearTimeout(debounceTimer);
            const queryString = currentFilters().toString();
            updateExportLink(queryString);
            debounceTimer = setTimeout(() => refreshLedger(queryString), 350);
        });

        container.addEventListener('change', (event) => {
            if (!event.target.matches('[data-ledger-filter]')) return;
            clearTimeout(debounceTimer);
            const queryString = currentFilters().toString();
            updateExportLink(queryString);
            refreshLedger(queryString);
        });

    })();
</script>
@endpush
@endsection
