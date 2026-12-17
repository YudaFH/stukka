@extends('layouts.admin')

@section('title', 'Quotation & Invoice Event')
@section('header_title', 'Quotation & Invoice')

@section('content')
<div class="space-y-6">

    {{-- Header Banner --}}
    <div class="bg-white rounded-3xl border-2 border-slate-300 p-6 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-black text-[#001D5E]">Quotation & Invoice per Event</h2>
            <p class="text-sm text-slate-600 mt-1">Kelola surat penawaran harga (Quotation) dan tagihan resmi (Invoice) per event lengkap dengan rincian peralatan, kru, cetak PDF, dan ekspor Excel.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.documents.create', ['type' => 'quotation']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#001D5E] hover:bg-blue-900 text-white font-bold text-xs sm:text-sm transition-colors shadow-sm">
                <i data-lucide="file-plus-2" class="w-4 h-4 text-[#F7941D]"></i>
                <span>Buat Quotation</span>
            </a>
            <a href="{{ route('admin.documents.create', ['type' => 'invoice']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#F7941D] hover:bg-orange-600 text-white font-bold text-xs sm:text-sm transition-colors shadow-sm">
                <i data-lucide="receipt" class="w-4 h-4"></i>
                <span>Buat Invoice</span>
            </a>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border-2 border-slate-300 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Quotation</span>
                <div class="w-9 h-9 rounded-xl bg-blue-50 text-[#001D5E] flex items-center justify-center">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-black text-[#001D5E] mt-2">{{ $totalQuotations }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Dokumen penawaran</p>
        </div>

        <div class="bg-white rounded-2xl border-2 border-slate-300 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Nilai Quotation</span>
                <div class="w-9 h-9 rounded-xl bg-orange-50 text-[#F7941D] flex items-center justify-center">
                    <i data-lucide="trending-up" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-xl font-black text-[#001D5E] mt-2">Rp {{ number_format($totalQuotationValue, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Akumulasi penawaran</p>
        </div>

        <div class="bg-white rounded-2xl border-2 border-slate-300 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Invoice</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-black text-emerald-700 mt-2">{{ $totalInvoices }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Dokumen tagihan</p>
        </div>

        <div class="bg-white rounded-2xl border-2 border-slate-300 p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Nilai Invoice</span>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <i data-lucide="banknote" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-xl font-black text-emerald-700 mt-2">Rp {{ number_format($totalInvoiceValue, 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Akumulasi tagihan</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border-2 border-slate-300 p-4 shadow-xs">
        <form action="{{ route('admin.documents.index') }}" method="GET" class="flex flex-col lg:flex-row gap-3 items-stretch lg:items-center justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $tabs = [
                        '' => 'Semua',
                        'quotation' => 'Quotation',
                        'invoice' => 'Invoice',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route('admin.documents.index', array_merge(request()->except('page', 'type'), $key ? ['type' => $key] : [])) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold transition-colors {{ ($type ?? '') === $key ? 'bg-[#001D5E] text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select name="event_id" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 bg-white focus:border-[#001D5E] focus:ring-0">
                    <option value="">-- Semua Event --</option>
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}" {{ (string) $eventId === (string) $ev->id ? 'selected' : '' }}>
                            {{ $ev->title }} ({{ $ev->start_date?->format('d M Y') }})
                        </option>
                    @endforeach
                </select>

                <select name="status" class="px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 bg-white focus:border-[#001D5E] focus:ring-0">
                    <option value="">-- Semua Status --</option>
                    <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="sent" {{ $status === 'sent' ? 'selected' : '' }}>Terkirim (Sent)</option>
                    <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Disetujui (Approved)</option>
                    <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Lunas (Paid)</option>
                    <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                </select>

                @if(in_array($type, ['quotation', 'invoice']))
                    <input type="hidden" name="type" value="{{ $type }}">
                @endif

                <div class="relative flex-1 sm:w-56">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Cari nomor, klien, atau event..."
                           class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 text-xs font-medium text-slate-800 focus:border-[#001D5E] focus:ring-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                </div>

                <button type="submit" class="px-4 py-2 rounded-xl bg-[#001D5E] text-white text-xs font-bold hover:bg-blue-900 transition-colors">
                    Filter
                </button>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-3xl border-2 border-slate-300 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#001D5E] text-white text-xs uppercase tracking-wider">
                        <th class="py-3.5 px-4 font-bold">No Dokumen & Tanggal</th>
                        <th class="py-3.5 px-4 font-bold">Tipe</th>
                        <th class="py-3.5 px-4 font-bold">Klien & Event</th>
                        <th class="py-3.5 px-4 font-bold text-right">Total Nominal</th>
                        <th class="py-3.5 px-4 font-bold text-center">Status</th>
                        <th class="py-3.5 px-4 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-sm">
                    @forelse($documents as $doc)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('admin.documents.show', $doc->id) }}" class="font-black text-[#001D5E] hover:text-[#F7941D] transition-colors">
                                    {{ $doc->document_number }}
                                </a>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $doc->document_date->translatedFormat('d M Y') }} • {{ $doc->items_count }} baris item
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($doc->type === 'invoice')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-black uppercase">
                                        Invoice
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-100 text-[#001D5E] text-xs font-black uppercase">
                                        Quotation
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $doc->event_name }}</div>
                                <div class="text-xs text-slate-600 mt-0.5">
                                    {{ $doc->company_name }}
                                    @if($doc->pic_name) • PIC: {{ $doc->pic_name }} @endif
                                </div>
                                @if($doc->scheduledEvent)
                                    <a href="{{ route('admin.scheduled-events.show', $doc->scheduledEvent->id) }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-[#F7941D] hover:underline mt-0.5">
                                        <i data-lucide="link" class="w-3 h-3"></i>
                                        Event: {{ $doc->scheduledEvent->title }}
                                    </a>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-black text-[#001D5E]">
                                Rp {{ number_format($doc->total_amount, 0, ',', '.') }}
                                @if($doc->ppn_percent > 0)
                                    <div class="text-[10px] font-semibold text-slate-500">Termasuk PPN {{ rtrim(rtrim((string)$doc->ppn_percent, '0'), '.') }}%</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @php
                                    $statusBadges = [
                                        'draft' => 'bg-slate-100 text-slate-700',
                                        'sent' => 'bg-sky-100 text-sky-800',
                                        'approved' => 'bg-indigo-100 text-indigo-800',
                                        'paid' => 'bg-emerald-100 text-emerald-800',
                                        'cancelled' => 'bg-rose-100 text-rose-800',
                                    ];
                                    $statusLabels = [
                                        'draft' => 'Draft',
                                        'sent' => 'Terkirim',
                                        'approved' => 'Disetujui',
                                        'paid' => 'Lunas',
                                        'cancelled' => 'Batal',
                                    ];
                                @endphp
                                <span class="inline-flex px-2.5 py-1 rounded-lg text-xs font-bold {{ $statusBadges[$doc->status] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $statusLabels[$doc->status] ?? $doc->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.documents.show', $doc->id) }}" title="Lihat Detail"
                                       class="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                    <a href="{{ route('admin.documents.print', $doc->id) }}" target="_blank" title="Cetak / PDF"
                                       class="p-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-[#001D5E] transition-colors">
                                        <i data-lucide="printer" class="w-4 h-4"></i>
                                    </a>
                                    <a href="{{ route('admin.documents.export-excel', $doc->id) }}" title="Unduh Excel (.xls)"
                                       class="p-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 transition-colors">
                                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                                    </a>
                                    <a href="{{ route('admin.documents.edit', $doc->id) }}" title="Edit"
                                       class="p-2 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-700 transition-colors">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </a>
                                    <form action="{{ route('admin.documents.destroy', $doc->id) }}" method="POST"
                                          onsubmit="return confirm('Hapus dokumen ' + {{ Js::from($doc->document_number) }} + '?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus"
                                                class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center">
                                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i data-lucide="file-spreadsheet" class="w-7 h-7"></i>
                                </div>
                                <p class="font-bold text-slate-700">Belum ada Quotation atau Invoice</p>
                                <p class="text-xs text-slate-500 mt-1">Klik tombol "Buat Quotation" atau "Buat Invoice" di atas untuk mulai membuat dokumen.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($documents->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50">
                {{ $documents->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
