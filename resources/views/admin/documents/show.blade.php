@extends('layouts.admin')

@section('title', ($document->type === 'invoice' ? 'Invoice ' : 'Quotation ') . $document->document_number)
@section('header_title', ($document->type === 'invoice' ? 'Invoice: ' : 'Quotation: ') . $document->document_number)

@section('content')
<div class="space-y-6">

    {{-- Top Actions --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <a href="{{ route('admin.documents.index') }}"
           class="inline-flex items-center gap-2 text-sm font-bold text-slate-600 hover:text-[#001D5E] transition-colors">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            <span>Kembali ke Daftar Quotation & Invoice</span>
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.documents.print', $document->id) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#001D5E] hover:bg-blue-900 text-white font-bold text-xs transition-colors shadow-xs">
                <i data-lucide="printer" class="w-4 h-4 text-[#F7941D]"></i>
                <span>Cetak / Simpan PDF</span>
            </a>

            <a href="{{ route('admin.documents.export-excel', $document->id) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors shadow-xs">
                <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                <span>Unduh Excel (.xls)</span>
            </a>

            @if($document->type === 'quotation')
                <form action="{{ route('admin.documents.convert-invoice', $document->id) }}" method="POST"
                      onsubmit="return confirm('Salin Quotation ini menjadi dokumen Invoice baru?')">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#F7941D] hover:bg-orange-600 text-white font-bold text-xs transition-colors shadow-xs">
                        <i data-lucide="arrow-right-circle" class="w-4 h-4"></i>
                        <span>Jadikan Invoice</span>
                    </button>
                </form>
            @endif

            <a href="{{ route('admin.documents.edit', $document->id) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border-2 border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-xs transition-colors">
                <i data-lucide="edit-3" class="w-4 h-4"></i>
                <span>Edit</span>
            </a>
        </div>
    </div>

    {{-- Status & Quick Update Bar --}}
    <div class="bg-white rounded-2xl border-2 border-slate-300 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="px-3 py-1 rounded-xl text-xs font-black uppercase {{ $document->type === 'invoice' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-[#001D5E]' }}">
                {{ strtoupper($document->type) }}
            </span>
            <span class="text-sm font-black text-slate-900">{{ $document->document_number }}</span>
            @if($document->scheduledEvent)
                <a href="{{ route('admin.scheduled-events.show', $document->scheduledEvent->id) }}"
                   class="text-xs font-bold text-[#F7941D] hover:underline inline-flex items-center gap-1">
                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    Event: {{ $document->scheduledEvent->title }}
                </a>
            @endif
        </div>

        <form action="{{ route('admin.documents.update-status', $document->id) }}" method="POST" class="flex items-center gap-2">
            @csrf
            @method('PATCH')
            <label class="text-xs font-bold text-slate-500">Status:</label>
            <select name="status" onchange="this.form.submit()"
                    class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800 bg-white">
                <option value="draft" {{ $document->status === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="sent" {{ $document->status === 'sent' ? 'selected' : '' }}>Terkirim (Sent)</option>
                <option value="approved" {{ $document->status === 'approved' ? 'selected' : '' }}>Disetujui (Approved)</option>
                <option value="paid" {{ $document->status === 'paid' ? 'selected' : '' }}>Lunas (Paid)</option>
                <option value="cancelled" {{ $document->status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
        </form>
    </div>

    {{-- Document Preview Card (Format 108_BMI.xlsx) --}}
    <div class="bg-white rounded-3xl border-2 border-slate-300 p-6 sm:p-10 shadow-sm space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b-2 border-[#001D5E]">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/Stukka1.png') }}" alt="Stukka Logo" class="h-14 w-auto object-contain">
                <div>
                    <h2 class="text-xl font-black text-[#001D5E] tracking-tight">STUKKA DIGITAL CREATIVE</h2>
                    <p class="text-xs text-slate-500 font-semibold">Event Production, Multimedia, Sound, Lighting & Broadcasting</p>
                </div>
            </div>
            <div class="sm:text-right">
                <div class="text-2xl font-black tracking-wider text-[#001D5E]">
                    {{ $document->type === 'invoice' ? 'INVOICE' : 'QUOTATION' }}
                </div>
                <div class="text-xs font-bold text-[#F7941D] mt-0.5">{{ $document->document_number }}</div>
            </div>
        </div>

        {{-- Metadata Table --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-2 text-sm bg-slate-50 p-4 rounded-2xl border border-slate-200">
            <div class="flex gap-2">
                <span class="w-36 font-bold text-slate-500 shrink-0">{{ $document->type === 'invoice' ? 'Invoice No' : 'Quotation No' }}</span>
                <span class="font-black text-slate-900">: {{ $document->document_number }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-36 font-bold text-slate-500 shrink-0">Loading Date & GR</span>
                <span class="font-semibold text-slate-800">: {{ $document->loading_date_gr ?: '-' }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-36 font-bold text-slate-500 shrink-0">Company Name</span>
                <span class="font-bold text-slate-900">: {{ $document->company_name }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-36 font-bold text-slate-500 shrink-0">Show Day</span>
                <span class="font-semibold text-slate-800">: {{ $document->show_day ?: '-' }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-36 font-bold text-slate-500 shrink-0">PIC</span>
                <span class="font-semibold text-slate-800">: {{ $document->pic_name ?: '-' }}</span>
            </div>
            <div class="flex gap-2">
                <span class="w-36 font-bold text-slate-500 shrink-0">Location</span>
                <span class="font-semibold text-slate-800">: {{ $document->location ?: '-' }}</span>
            </div>
            <div class="flex gap-2 md:col-span-2">
                <span class="w-36 font-bold text-slate-500 shrink-0">Event Name</span>
                <span class="font-black text-[#001D5E]">: {{ $document->event_name }}</span>
            </div>
        </div>

        {{-- Items Table --}}
        @php
            $items = $document->items;
            $catTotals = [];
            $currentCatIdx = null;
            foreach ($items as $idx => $it) {
                if ($it->row_type === 'category') {
                    $currentCatIdx = $idx;
                    $catTotals[$idx] = 0;
                } elseif ($currentCatIdx !== null && !$it->is_included) {
                    $catTotals[$currentCatIdx] += (float) $it->subtotal;
                }
            }
            $itemNo = 0;
        @endphp

        <div class="overflow-x-auto border border-slate-300 rounded-xl">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-[#001D5E] text-white text-xs uppercase">
                        <th class="py-2.5 px-3 text-center w-12">NO</th>
                        <th class="py-2.5 px-3">SPESIFIKASI</th>
                        <th class="py-2.5 px-2 text-center">Jumlah</th>
                        <th class="py-2.5 px-2 text-center">Unit</th>
                        <th class="py-2.5 px-2 text-center">Durasi</th>
                        <th class="py-2.5 px-2 text-center">Hari</th>
                        <th class="py-2.5 px-3 text-right">Harga Satuan</th>
                        <th class="py-2.5 px-3 text-right">Subtotal</th>
                        <th class="py-2.5 px-3 text-right">TOTAL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($items as $idx => $item)
                        @if($item->row_type === 'category')
                            <tr class="bg-blue-50 font-black text-[#001D5E]">
                                <td colspan="8" class="py-2.5 px-3 uppercase">{{ $item->description }}</td>
                                <td class="py-2.5 px-3 text-right">
                                    Rp {{ number_format($catTotals[$idx] ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @else
                            @php
                                if ($item->row_type === 'item') $itemNo++;
                                $qtyStr = rtrim(rtrim(number_format((float)$item->quantity, 2, '.', ''), '0'), '.');
                                $durStr = rtrim(rtrim(number_format((float)$item->duration, 2, '.', ''), '0'), '.');
                            @endphp
                            <tr class="{{ $item->row_type === 'subitem' ? 'text-slate-600 bg-slate-50/40' : 'text-slate-900 font-semibold' }}">
                                <td class="py-2 px-3 text-center font-bold">{{ $item->row_type === 'item' ? $itemNo : '' }}</td>
                                <td class="py-2 px-3 {{ $item->row_type === 'subitem' ? 'pl-6' : '' }}">{{ $item->description }}</td>
                                <td class="py-2 px-2 text-center">{{ $qtyStr }}</td>
                                <td class="py-2 px-2 text-center">{{ $item->unit }}</td>
                                <td class="py-2 px-2 text-center">{{ $durStr }}</td>
                                <td class="py-2 px-2 text-center">{{ $item->duration_unit }}</td>
                                <td class="py-2 px-3 text-right">
                                    {{ $item->is_included ? 'INCLD' : 'Rp ' . number_format((float)$item->unit_price, 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-3 text-right">
                                    {{ $item->is_included ? 'INCLD' : 'Rp ' . number_format((float)$item->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="py-2 px-3 text-right"></td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-slate-400 bg-slate-50 font-bold text-sm">
                    <tr>
                        <td colspan="7" class="py-2 px-3"></td>
                        <td class="py-2 px-3 text-right text-slate-600">Sub Total</td>
                        <td class="py-2 px-3 text-right text-slate-900">Rp {{ number_format((float)$document->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($document->discount_amount > 0)
                        <tr>
                            <td colspan="7"></td>
                            <td class="py-1.5 px-3 text-right text-slate-600">Diskon</td>
                            <td class="py-1.5 px-3 text-right text-rose-600">- Rp {{ number_format((float)$document->discount_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    @if($document->ppn_percent > 0)
                        <tr>
                            <td colspan="7"></td>
                            <td class="py-1.5 px-3 text-right text-slate-600">PPN {{ rtrim(rtrim((string)$document->ppn_percent, '0'), '.') }}%</td>
                            <td class="py-1.5 px-3 text-right text-slate-900">Rp {{ number_format((float)$document->ppn_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr class="bg-[#001D5E] text-white text-base">
                        <td colspan="7"></td>
                        <td class="py-2.5 px-3 text-right font-black">TOTAL</td>
                        <td class="py-2.5 px-3 text-right font-black">Rp {{ number_format((float)$document->total_amount, 0, ',', '.') }}</td>
                    </tr>
                    @if($document->dp_amount > 0)
                        <tr>
                            <td colspan="7"></td>
                            <td class="py-2 px-3 text-right text-emerald-700">DP / Sudah Dibayar</td>
                            <td class="py-2 px-3 text-right text-emerald-700">Rp {{ number_format((float)$document->dp_amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="7"></td>
                            <td class="py-2 px-3 text-right text-[#F7941D] font-black">Sisa Tagihan</td>
                            <td class="py-2 px-3 text-right text-[#F7941D] font-black">Rp {{ number_format((float)$document->remaining_balance, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </tfoot>
            </table>
        </div>

        {{-- Notes & Bank Info + Signatures --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-slate-200 text-xs sm:text-sm">
            <div class="space-y-3">
                @if($document->notes_terms)
                    <div>
                        <p class="font-black text-[#001D5E] mb-1">Keterangan:</p>
                        <div class="whitespace-pre-line text-slate-700 leading-relaxed">{{ $document->notes_terms }}</div>
                    </div>
                @endif

                @if($document->bank_account_number)
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                        <p class="font-bold text-slate-700 mb-1">Pembayaran dilakukan melalui:</p>
                        <p class="font-black text-[#001D5E]">{{ $document->bank_name }}</p>
                        <p class="text-slate-700">a/n {{ $document->bank_account_name }}</p>
                        <p class="font-bold text-slate-900">a/c. {{ $document->bank_account_number }}</p>
                    </div>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-8 pt-4 md:pt-0">
                <div class="w-full sm:w-48 text-center space-y-12">
                    <div>
                        <p class="font-bold text-[#001D5E]">Best Regard,</p>
                    </div>
                    <div>
                        <p class="font-black text-[#001D5E] border-b border-slate-400 pb-1">{{ $document->signer_name }}</p>
                        <p class="text-xs font-semibold text-slate-500 mt-1">{{ $document->signer_role }}</p>
                    </div>
                </div>

                <div class="w-full sm:w-52 text-center space-y-10">
                    <div>
                        <p class="font-semibold text-slate-600">{{ $document->city }}, {{ $document->document_date->translatedFormat('d F Y') }}</p>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">Disetujui Oleh :</p>
                    </div>
                    <div>
                        <p class="font-bold text-slate-700 border-b border-slate-400 pb-1">(........................................)</p>
                        <p class="text-xs font-semibold text-slate-500 mt-1">Nama Jelas &amp; Cap Perusahaan</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
