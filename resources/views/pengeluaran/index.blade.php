@extends('layouts.app')

@section('content')
@php
    $chartMax = max($monthlyExpenses->max('amount') ?? 0, 1);
    $paymentOptions = config('payment_methods');
    $selectedPaymentMethod = old('bentuk', 'Cash');
    if (!array_key_exists($selectedPaymentMethod, $paymentOptions)) {
        $paymentOptions[$selectedPaymentMethod] = $selectedPaymentMethod;
    }
    $hasExpenseErrors = $errors->hasAny(['tanggal', 'jumlah', 'deskripsi', 'bentuk', 'bukti']);
@endphp

<div class="expense-page">
    <section class="expense-heading">
        <div>
            <div class="expense-breadcrumb">Keuangan Umum <span>/</span> <strong>Pengeluaran Kas Kantor</strong></div>
            <h1>Data Pengeluaran</h1>
            <p>Kelola pengeluaran operasional dan pantau catatan kas kantor.</p>
        </div>
        <div class="expense-heading-actions">
            <a class="expense-button secondary" href="{{ route('pengeluaran.export', request()->query()) }}">
                <i class="fa-solid fa-file-excel"></i> Ekspor Excel
            </a>
            <a class="expense-button secondary" href="{{ route('pengeluaran.print', request()->query()) }}" target="_blank" rel="noopener">
                <i class="fa-solid fa-file-pdf"></i> Cetak / Simpan PDF
            </a>
            <button class="expense-button primary" type="button" data-open-expense>
                <i class="fa-solid fa-plus"></i> Tambah Pengeluaran
            </button>
        </div>
    </section>

    @if(session('success'))
        <div class="expense-alert" role="status"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
    @endif

    <section class="expense-metrics" aria-label="Ringkasan pengeluaran">
        <article class="expense-metric">
            <div class="expense-metric-copy">
                <span>Total Pengeluaran</span>
                <strong>@money($totalPengeluaran)</strong>
                <small>Akumulasi seluruh catatan pengeluaran</small>
            </div>
            <span class="expense-metric-icon red"><i class="fa-solid fa-arrow-trend-down"></i></span>
        </article>
        <article class="expense-metric">
            <div class="expense-metric-copy">
                <span>Pengeluaran Bulan Ini</span>
                <strong>@money($pengeluaranBulanIni)</strong>
                <small>{{ now()->locale('id')->translatedFormat('F Y') }}</small>
            </div>
            <span class="expense-metric-icon blue"><i class="fa-regular fa-calendar"></i></span>
        </article>
        <article class="expense-metric">
            <div class="expense-metric-copy">
                <span>Jumlah Transaksi</span>
                <strong>{{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi</strong>
                <small>Seluruh transaksi pengeluaran</small>
            </div>
            <span class="expense-metric-icon slate"><i class="fa-solid fa-receipt"></i></span>
        </article>
        <article class="expense-metric">
            <div class="expense-metric-copy">
                <span>Rata-rata Pengeluaran</span>
                <strong>@money($rataRataPengeluaran)</strong>
                <small>Rata-rata per transaksi</small>
            </div>
            <span class="expense-metric-icon pale-red"><i class="fa-solid fa-chart-pie"></i></span>
        </article>
    </section>

    <section class="expense-insights">
        <article class="expense-panel">
            <div class="expense-panel-heading">
                <div>
                    <h2>Tren Pengeluaran 6 Bulan</h2>
                    <p>Jumlah pengeluaran per bulan berdasarkan transaksi tersimpan</p>
                </div>
                <span class="expense-panel-icon"><i class="fa-solid fa-chart-column"></i></span>
            </div>
            <div class="expense-chart-wrap">
                <svg class="expense-chart" viewBox="0 0 680 240" role="img" aria-label="Grafik pengeluaran enam bulan terakhir">
                    @foreach([36, 92, 148, 204] as $gridY)
                        <line x1="48" x2="660" y1="{{ $gridY }}" y2="{{ $gridY }}" class="expense-grid-line"></line>
                    @endforeach
                    <text x="43" y="33" text-anchor="end" class="expense-axis-label">@money($chartMax)</text>
                    <text x="43" y="117" text-anchor="end" class="expense-axis-label">@money($chartMax / 2)</text>
                    <text x="43" y="208" text-anchor="end" class="expense-axis-label">@money(0)</text>
                    @foreach($monthlyExpenses->values() as $index => $month)
                        @php
                            $barWidth = 48;
                            $x = 70 + (112 * $index);
                            $barHeight = 160 * $month['amount'] / $chartMax;
                            $y = 204 - $barHeight;
                        @endphp
                        <rect x="{{ $x }}" y="{{ $y }}" width="{{ $barWidth }}" height="{{ max($barHeight, 2) }}" rx="7" class="expense-chart-bar"></rect>
                        <text x="{{ $x + ($barWidth / 2) }}" y="228" text-anchor="middle" class="expense-month-label">{{ $month['label'] }}</text>
                        @if($month['amount'] > 0)
                            <title>{{ $month['label'] }}: @money($month['amount'])</title>
                        @endif
                    @endforeach
                </svg>
            </div>
        </article>

        <aside class="expense-panel">
            <div class="expense-panel-heading">
                <div>
                    <h2>Distribusi Metode Pembayaran</h2>
                    <p>Proporsi nilai pengeluaran per metode</p>
                </div>
                <span class="expense-panel-icon red"><i class="fa-solid fa-wallet"></i></span>
            </div>
            @if($paymentMethods->isNotEmpty())
                <div class="expense-method-list">
                    @foreach($paymentMethods as $method)
                        @php $share = $totalPengeluaran > 0 ? round($method->amount / $totalPengeluaran * 100) : 0; @endphp
                        <div class="expense-method">
                            <div class="expense-method-heading">
                                <span>{{ $method->bentuk }}</span>
                                <strong>@money($method->amount)</strong>
                            </div>
                            <div class="expense-progress" aria-label="{{ $method->bentuk }}: {{ $share }} persen">
                                <span style="width: {{ min($share, 100) }}%"></span>
                            </div>
                            <small>{{ number_format($method->total, 0, ',', '.') }} transaksi · {{ $share }}%</small>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="expense-empty">Distribusi akan tampil setelah pengeluaran pertama dicatat.</div>
            @endif
        </aside>
    </section>

    <section class="expense-panel expense-table-panel">
        <div class="expense-panel-heading expense-table-toolbar">
            <div>
                <h2>Daftar Pengeluaran</h2>
                <p>{{ number_format($transaksi->total(), 0, ',', '.') }} transaksi ditemukan</p>
            </div>
        </div>
        <form class="expense-filter" method="GET" action="{{ route('pengeluaran.index') }}">
            <input type="hidden" name="search" value="{{ $search }}">
            <select name="bulan" aria-label="Filter bulan">
                @if($bulan !== 'all' && \Carbon\Carbon::createFromFormat('Y-m', $bulan)->lt(now()->startOfMonth()->subMonths(11)))
                    <option value="{{ $bulan }}" selected>{{ \Carbon\Carbon::createFromFormat('Y-m', $bulan)->locale('id')->translatedFormat('F Y') }}</option>
                @endif
                @foreach(range(0, 11) as $offset)
                    @php $optionMonth = now()->startOfMonth()->subMonths($offset); @endphp
                    <option value="{{ $optionMonth->format('Y-m') }}" {{ $bulan === $optionMonth->format('Y-m') ? 'selected' : '' }}>
                        {{ $optionMonth->locale('id')->translatedFormat('F Y') }}
                    </option>
                @endforeach
                <option value="all" {{ $bulan === 'all' ? 'selected' : '' }}>Semua bulan</option>
            </select>
            <select name="metode" aria-label="Filter metode pembayaran">
                <option value="">Semua metode bayar</option>
                @foreach($expenseMethods as $expenseMethod)
                    <option value="{{ $expenseMethod }}" {{ $metode === $expenseMethod ? 'selected' : '' }}>{{ $expenseMethod }}</option>
                @endforeach
            </select>
            <button class="expense-button primary filter-button" type="submit"><i class="fa-solid fa-filter"></i> Filter</button>
            <a class="expense-button secondary filter-reset" href="{{ route('pengeluaran.index') }}" title="Reset filter" aria-label="Reset filter">
                <i class="fa-solid fa-rotate-left"></i>
            </a>
        </form>

        <div class="expense-table-wrap">
            <table class="expense-table">
                <thead>
                    <tr>
                        <th class="number">No</th>
                        <th>Tanggal</th>
                        <th>Rincian</th>
                        <th>Bank</th>
                        <th class="transfer">Transfer/Tarik</th>
                        <th class="amount">Bayar</th>
                        <th>Bukti</th>
                        <th class="actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($transaksi as $item)
                    @php $isCash = preg_match('/tunai|cash/i', $item->bentuk) === 1; @endphp
                        <tr>
                        <td class="number">{{ $transaksi->firstItem() + $loop->index }}</td>
                        <td class="date">@userDate($item->tanggal)</td>
                        <td class="expense-description">{{ $item->deskripsi }}</td>
                        <td class="bank">{{ $isCash ? 'CASH' : $item->bentuk }}</td>
                        <td class="amount">@if(!$isCash)@moneyvalue($item->jumlah)@endif</td>
                        <td class="amount">@money($item->jumlah)</td>
                            <td>
                                @if($item->bukti)
                                    <a class="expense-receipt-link" href="{{ route('pengeluaran.bukti', $item) }}" title="Unduh nota transaksi">
                                        <i class="fa-solid fa-paperclip"></i> {{ basename($item->bukti) }}
                                    </a>
                                @else
                                    <span class="expense-no-receipt">Tidak ada</span>
                                @endif
                            </td>
                            <td class="actions">
                                <div class="expense-row-actions">
                                    <button class="expense-icon-button view" type="button" title="Lihat detail" aria-label="Lihat detail"
                                        data-view-expense
                                        data-code="TRX-{{ $item->id }}"
                                        data-date="@userDate($item->tanggal)"
                                        data-description="{{ $item->deskripsi }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-amount="@money($item->jumlah)"
                                        data-receipt="{{ $item->bukti ? basename($item->bukti) : 'Tidak ada bukti' }}">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <button class="expense-icon-button edit" type="button" title="Edit data" aria-label="Edit data"
                                        data-edit-expense
                                        data-id="{{ $item->id }}"
                                        data-update-url="{{ route('pengeluaran.update', $item) }}"
                                        data-date="{{ $item->tanggal->format('Y-m-d') }}"
                                        data-description="{{ $item->deskripsi }}"
                                        data-method="{{ $item->bentuk }}"
                                        data-amount="{{ $item->jumlah }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('transaksi.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus catatan pengeluaran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                                        <input type="hidden" name="search" value="{{ $search }}">
                                        <input type="hidden" name="metode" value="{{ $metode }}">
                                        <button class="expense-icon-button delete" type="submit" title="Hapus data" aria-label="Hapus pengeluaran">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="expense-empty-row" colspan="8">Tidak ada pengeluaran yang cocok dengan filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($transaksi->hasPages())
            <div class="expense-pagination">{{ $transaksi->links() }}</div>
        @endif
    </section>
</div>

<dialog class="expense-dialog" id="expenseDialog" aria-labelledby="expenseDialogTitle">
    <div class="expense-dialog-heading">
        <div>
            <h2 id="expenseDialogTitle">Catat Pengeluaran Baru</h2>
            <p>Registrasi transaksi kas keluar kantor.</p>
        </div>
        <button type="button" class="expense-dialog-close" data-close-expense aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <form class="expense-form" id="expenseForm" action="{{ route('transaksi.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_method" id="expenseMethodOverride" value="PUT" disabled>
        <input type="hidden" name="expense_id" id="expenseId" value="{{ old('expense_id') }}" disabled>
        <input type="hidden" name="jenis" value="keluar">
        <input type="hidden" name="return_to" value="pengeluaran">
        <input type="hidden" name="bulan" value="{{ $bulan }}">
        <input type="hidden" name="search" value="{{ $search }}">
        <input type="hidden" name="metode" value="{{ $metode }}">
        <div class="expense-form-grid">
            <label>
                Jumlah (Rp)
                <input type="hidden" name="jumlah" id="expenseAmountRaw" value="{{ old('jumlah') }}">
                <input type="text" id="expenseAmount" data-number-format-input="expenseAmountRaw" inputmode="numeric" autocomplete="off" value="{{ old('jumlah') }}" placeholder="500.000" required>
                @error('jumlah')<small class="expense-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Tanggal transaksi
                <input type="date" name="tanggal" id="expenseDate" value="{{ old('tanggal', now()->toDateString()) }}" required>
                @error('tanggal')<small class="expense-field-error">{{ $message }}</small>@enderror
            </label>
            <label>
                Metode pembayaran
                <select id="expensePaymentMethod" name="bentuk" required>
                    @foreach($paymentOptions as $value => $label)
                        <option value="{{ $value }}" {{ $selectedPaymentMethod === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('bentuk')<small class="expense-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Deskripsi
                <textarea name="deskripsi" id="expenseDescription" rows="3" maxlength="1000" required>{{ old('deskripsi') }}</textarea>
                @error('deskripsi')<small class="expense-field-error">{{ $message }}</small>@enderror
            </label>
            <label class="full">
                Unggah nota / bukti transaksi <span class="expense-optional">(opsional)</span>
                <input type="file" name="bukti" id="expenseReceipt" accept=".pdf,.png,.jpg,.jpeg">
                <small class="expense-file-hint" id="expenseReceiptHint">PDF, PNG, atau JPG; maksimal 5 MB.</small>
                @error('bukti')<small class="expense-field-error">{{ $message }}</small>@enderror
            </label>
        </div>
        <div class="expense-dialog-actions">
            <button type="button" class="expense-button secondary" data-close-expense>Batal</button>
            <button type="submit" class="expense-button primary" id="expenseSubmit">Simpan Pengeluaran</button>
        </div>
    </form>
</dialog>

<dialog class="expense-dialog expense-detail-dialog" id="expenseDetailDialog" aria-labelledby="expenseDetailTitle">
    <div class="expense-dialog-heading">
        <div>
            <h2 id="expenseDetailTitle">Detail Pengeluaran</h2>
            <p id="expenseDetailCode"></p>
        </div>
        <button class="expense-dialog-close" type="button" data-close-detail aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <dl class="expense-detail-list">
        <div><dt>Tanggal</dt><dd id="expenseDetailDate"></dd></div>
        <div><dt>Rincian</dt><dd id="expenseDetailDescription"></dd></div>
        <div><dt>Metode pembayaran</dt><dd id="expenseDetailMethod"></dd></div>
        <div><dt>Nominal</dt><dd id="expenseDetailAmount"></dd></div>
        <div><dt>Bukti transaksi</dt><dd id="expenseDetailReceipt"></dd></div>
    </dl>
</dialog>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pengeluaran.css') }}">
@endpush

@push('scripts')
<script>
    (() => {
        const dialog = document.getElementById('expenseDialog');
        const detailDialog = document.getElementById('expenseDetailDialog');
        const form = document.getElementById('expenseForm');
        const methodOverride = document.getElementById('expenseMethodOverride');
        const expenseId = document.getElementById('expenseId');
        const paymentMethod = document.getElementById('expensePaymentMethod');
        const title = document.getElementById('expenseDialogTitle');
        const submit = document.getElementById('expenseSubmit');
        const createAction = form.action;

        const openCreateDialog = () => {
            form.reset();
            form.action = createAction;
            methodOverride.disabled = true;
            expenseId.disabled = true;
            document.getElementById('expenseAmount').value = '';
            document.getElementById('expenseAmountRaw').value = '';
            document.getElementById('expenseDate').value = '{{ now()->toDateString() }}';
            title.textContent = 'Catat Pengeluaran Baru';
            submit.textContent = 'Simpan Pengeluaran';
            document.getElementById('expenseReceiptHint').textContent = 'PDF, PNG, atau JPG; maksimal 5 MB.';
            dialog.showModal();
        };

        document.querySelectorAll('[data-open-expense]').forEach((button) => {
            button.addEventListener('click', openCreateDialog);
        });
        document.querySelectorAll('[data-close-expense]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });

        document.querySelectorAll('[data-edit-expense]').forEach((button) => {
            button.addEventListener('click', () => {
                form.reset();
                form.action = button.dataset.updateUrl;
                methodOverride.disabled = false;
                expenseId.disabled = false;
                expenseId.value = button.dataset.id;
                document.getElementById('expenseDate').value = button.dataset.date;
                const amountInput = document.getElementById('expenseAmount');
                amountInput.value = button.dataset.amount.replace(/\D/g, '');
                amountInput.dispatchEvent(new Event('input', { bubbles: true }));

                const methodExists = Array.from(paymentMethod.options)
                    .some((option) => option.value === button.dataset.method);
                if (!methodExists) {
                    paymentMethod.add(new Option(button.dataset.method, button.dataset.method));
                }
                paymentMethod.value = button.dataset.method;
                document.getElementById('expenseDescription').value = button.dataset.description;
                document.getElementById('expenseReceiptHint').textContent = 'Pilih file baru hanya jika ingin mengganti bukti yang tersimpan.';
                title.textContent = 'Edit Pengeluaran';
                submit.textContent = 'Simpan Perubahan';
                dialog.showModal();
            });
        });

        document.querySelectorAll('[data-view-expense]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById('expenseDetailCode').textContent = button.dataset.code;
                document.getElementById('expenseDetailDate').textContent = button.dataset.date;
                document.getElementById('expenseDetailDescription').textContent = button.dataset.description;
                document.getElementById('expenseDetailMethod').textContent = button.dataset.method;
                document.getElementById('expenseDetailAmount').textContent = button.dataset.amount;
                document.getElementById('expenseDetailReceipt').textContent = button.dataset.receipt;
                detailDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-detail]').forEach((button) => {
            button.addEventListener('click', () => detailDialog.close());
        });

        if (@json($hasExpenseErrors)) {
            if (@json(old('_method') === 'PUT') && expenseId.value) {
                const editButton = Array.from(document.querySelectorAll('[data-edit-expense]'))
                    .find((button) => button.dataset.id === expenseId.value);

                if (editButton) {
                    form.action = editButton.dataset.updateUrl;
                    methodOverride.disabled = false;
                    expenseId.disabled = false;
                    title.textContent = 'Edit Pengeluaran';
                    submit.textContent = 'Simpan Perubahan';
                }
            }

            dialog.showModal();
        }
    })();
</script>
@endpush
