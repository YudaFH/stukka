@php
    $isEdit = isset($document);
    $selectedEvent = $selectedEvent ?? null;
    $docType = old('type', $isEdit ? $document->type : ($type ?? 'quotation'));
    $defaultEventId = old('scheduled_event_id', $isEdit ? $document->scheduled_event_id : ($selectedEvent?->id ?? ''));

    $rawOldItems = old('items');
    if (is_array($rawOldItems)) {
        $initialItems = collect($rawOldItems)->map(function ($it) {
            return [
                'row_type' => $it['row_type'] ?? 'item',
                'description' => $it['description'] ?? '',
                'quantity' => (float) ($it['quantity'] ?? 1),
                'unit' => $it['unit'] ?? 'Paket',
                'duration' => (float) ($it['duration'] ?? 1),
                'duration_unit' => $it['duration_unit'] ?? 'Hari',
                'unit_price' => (float) ($it['unit_price'] ?? 0),
                'is_included' => !empty($it['is_included']),
            ];
        })->values()->toArray();
    } else {
        if ($isEdit && $document->items->count() > 0) {
            $initialItems = $document->items->map(function ($it) {
                return [
                    'row_type' => $it->row_type,
                    'description' => $it->description,
                    'quantity' => (float) $it->quantity,
                    'unit' => $it->unit ?? 'Paket',
                    'duration' => (float) $it->duration,
                    'duration_unit' => $it->duration_unit ?? 'Hari',
                    'unit_price' => (float) $it->unit_price,
                    'is_included' => (bool) $it->is_included,
                ];
            })->values()->toArray();
        } else {
            $initialItems = [
                [
                    'row_type' => 'category',
                    'description' => 'PERALATAN',
                    'quantity' => 0,
                    'unit' => '',
                    'duration' => 0,
                    'duration_unit' => '',
                    'unit_price' => 0,
                    'is_included' => false,
                ],
                [
                    'row_type' => 'item',
                    'description' => 'Sound System / Paket Produksi',
                    'quantity' => 1,
                    'unit' => 'Paket',
                    'duration' => 1,
                    'duration_unit' => 'Hari',
                    'unit_price' => 0,
                    'is_included' => false,
                ],
            ];
        }
    }

    $selectedShowDay = '';
    if ($selectedEvent?->start_date) {
        $selectedShowDay = $selectedEvent->start_date->translatedFormat('d F Y');
        if ($selectedEvent->end_date && $selectedEvent->end_date->ne($selectedEvent->start_date)) {
            $selectedShowDay .= ' - ' . $selectedEvent->end_date->translatedFormat('d F Y');
        }
    }

    $eventsJson = $events->mapWithKeys(function ($ev) {
        $showDay = $ev->start_date ? $ev->start_date->translatedFormat('d F Y') : '';
        if ($ev->end_date && $ev->end_date->ne($ev->start_date)) {
            $showDay .= ' - ' . $ev->end_date->translatedFormat('d F Y');
        }
        $loc = trim(($ev->venue_detail ? $ev->venue_detail . ', ' : '') . ($ev->location ?? ''));
        return [
            $ev->id => [
                'company_name' => $ev->client_name ?? '',
                'event_name' => $ev->title ?? '',
                'location' => $loc,
                'show_day' => $showDay,
                'loading_date_gr' => $ev->start_date ? 'H-1 (' . $ev->start_date->copy()->subDay()->translatedFormat('d F Y') . ')' : '',
            ],
        ];
    });
@endphp

<div class="space-y-6"
     x-data="documentBuilder({
         isEdit: {{ $isEdit ? 'true' : 'false' }},
         docType: {{ Js::from($docType) }},
         documentNumber: {{ Js::from(old('document_number', $isEdit ? $document->document_number : ($nextNumber ?? ''))) }},
         nextQuotationNumber: {{ Js::from($nextQuotationNumber ?? ($isEdit ? $document->document_number : '')) }},
         nextInvoiceNumber: {{ Js::from($nextInvoiceNumber ?? ($isEdit ? $document->document_number : '')) }},
         notesTerms: {{ Js::from(old('notes_terms', $isEdit ? $document->notes_terms : ($defaultTerms ?? ''))) }},
         defaultQuotationTerms: {{ Js::from($defaultQuotationTerms ?? '') }},
         defaultInvoiceTerms: {{ Js::from($defaultInvoiceTerms ?? '') }},
         items: {{ Js::from($initialItems) }},
         discount: {{ (float) old('discount_amount', $isEdit ? $document->discount_amount : 0) }},
         ppnPercent: {{ (float) old('ppn_percent', $isEdit ? $document->ppn_percent : 0) }},
         dpAmount: {{ (float) old('dp_amount', $isEdit ? $document->dp_amount : 0) }},
         eventsMap: {{ Js::from($eventsJson) }},
         selectedEventId: '{{ $defaultEventId }}',
         companyName: {{ Js::from(old('company_name', $isEdit ? $document->company_name : ($selectedEvent?->client_name ?? ''))) }},
         eventName: {{ Js::from(old('event_name', $isEdit ? $document->event_name : ($selectedEvent?->title ?? ''))) }},
         loadingDateGr: {{ Js::from(old('loading_date_gr', $isEdit ? $document->loading_date_gr : ($selectedEvent?->start_date ? 'H-1 (' . $selectedEvent->start_date->copy()->subDay()->translatedFormat('d F Y') . ')' : ''))) }},
         showDay: {{ Js::from(old('show_day', $isEdit ? $document->show_day : $selectedShowDay)) }},
         location: {{ Js::from(old('location', $isEdit ? $document->location : ($selectedEvent ? trim(($selectedEvent->venue_detail ? $selectedEvent->venue_detail . ', ' : '') . ($selectedEvent->location ?? '')) : ''))) }},
     })">

    {{-- 1. Link ke Event & Informasi Dokumen --}}
    <div class="bg-white rounded-3xl border-2 border-slate-300 p-6 shadow-sm space-y-5">
        <div class="flex items-center gap-3 pb-3 border-b border-slate-200">
            <div class="w-10 h-10 rounded-xl bg-[#001D5E] text-white flex items-center justify-center">
                <i data-lucide="file-text" class="w-5 h-5 text-[#F7941D]"></i>
            </div>
            <div>
                <h3 class="text-base font-black text-[#001D5E]">Informasi Dokumen & Event</h3>
                <p class="text-xs text-slate-500">Pilih event terkait agar data acara otomatis terisi, lalu sesuaikan nomor & tanggal dokumen.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tautkan ke Event Terjadwal (Opsional)</label>
                <div class="flex gap-2">
                    <select name="scheduled_event_id" x-model="selectedEventId" @change="fillFromEvent()"
                            class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
                        <option value="">-- Tidak Ditautkan / Input Manual --</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}">
                                {{ $ev->title }} — {{ $ev->client_name }} ({{ $ev->start_date?->format('d/m/Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Jenis Dokumen <span class="text-rose-500">*</span></label>
                <select name="type" x-model="docType" @change="onDocTypeChange()" class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-bold text-[#001D5E] focus:border-[#001D5E] focus:ring-0">
                    <option value="quotation">QUOTATION (Penawaran)</option>
                    <option value="invoice">INVOICE (Tagihan)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Status Dokumen <span class="text-rose-500">*</span></label>
                @php $currStatus = old('status', $isEdit ? $document->status : 'draft'); @endphp
                <select name="status" class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
                    <option value="draft" {{ $currStatus === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="sent" {{ $currStatus === 'sent' ? 'selected' : '' }}>Terkirim (Sent)</option>
                    <option value="approved" {{ $currStatus === 'approved' ? 'selected' : '' }}>Disetujui (Approved)</option>
                    <option value="paid" {{ $currStatus === 'paid' ? 'selected' : '' }}>Lunas (Paid)</option>
                    <option value="cancelled" {{ $currStatus === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Nomor Dokumen (Quotation / Invoice No) <span class="text-rose-500">*</span></label>
                <input type="text" name="document_number" x-model="documentNumber" required
                       placeholder="Contoh: 001/STK/Q/XII/2026"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-bold text-slate-900 focus:border-[#001D5E] focus:ring-0">
                @error('document_number') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Tanggal Dokumen <span class="text-rose-500">*</span></label>
                <input type="date" name="document_date" required
                       value="{{ old('document_date', $isEdit ? $document->document_date->format('Y-m-d') : date('Y-m-d')) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kota (Tanda Tangan)</label>
                <input type="text" name="city"
                       value="{{ old('city', $isEdit ? $document->city : 'Jakarta') }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>
        </div>

        {{-- Identitas Klien & Acara sesuai 108_BMI.xlsx --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pt-2 border-t border-slate-200">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Company Name / Klien <span class="text-rose-500">*</span></label>
                <input type="text" name="company_name" x-model="companyName" required
                       placeholder="Nama perusahaan atau instansi klien"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">PIC (Nama Kontak)</label>
                <input type="text" name="pic_name"
                       value="{{ old('pic_name', $isEdit ? $document->pic_name : '') }}"
                       placeholder="Contoh: Ibu Maulita / Pak Andi"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Event Name <span class="text-rose-500">*</span></label>
                <input type="text" name="event_name" x-model="eventName" required
                       placeholder="Nama acara / project"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Loading Date & GR</label>
                <input type="text" name="loading_date_gr" x-model="loadingDateGr"
                       placeholder="Contoh: H-1 Event / 22 Nov 2026"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Show Day</label>
                <input type="text" name="show_day" x-model="showDay"
                       placeholder="Contoh: 23 November 2026 (1 Day)"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Location</label>
                <input type="text" name="location" x-model="location"
                       placeholder="Lokasi / gedung pelaksanaan"
                       class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-sm font-semibold text-slate-800 focus:border-[#001D5E] focus:ring-0">
            </div>
        </div>
    </div>

    {{-- 2. Rincian Item & Spesifikasi (Format 108_BMI.xlsx) --}}
    <div class="bg-white rounded-3xl border-2 border-slate-300 p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-200">
            <div>
                <h3 class="text-base font-black text-[#001D5E]">Rincian Spesifikasi & Harga</h3>
                <p class="text-xs text-slate-500">Gunakan <strong>Kategori</strong> untuk judul bagian (mis. PERALATAN), <strong>Item Utama</strong> untuk baris berharga, dan <strong>Sub-Item</strong> untuk detail INCLD.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="addRow('category')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-colors">
                    <i data-lucide="folder-plus" class="w-3.5 h-3.5 text-[#F7941D]"></i>
                    <span>+ Kategori</span>
                </button>
                <button type="button" @click="addRow('item')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#001D5E] hover:bg-blue-900 text-white text-xs font-bold transition-colors">
                    <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-[#F7941D]"></i>
                    <span>+ Item Utama</span>
                </button>
                <button type="button" @click="addRow('subitem')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors">
                    <i data-lucide="corner-down-right" class="w-3.5 h-3.5"></i>
                    <span>+ Sub-Item (INCLD)</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-2xl">
            <table class="w-full text-left border-collapse min-w-[920px]">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 text-[11px] uppercase tracking-wider border-b border-slate-200">
                        <th class="py-2.5 px-3 w-14 text-center">No</th>
                        <th class="py-2.5 px-3 w-28">Tipe</th>
                        <th class="py-2.5 px-3">Spesifikasi / Nama Item</th>
                        <th class="py-2.5 px-2 w-20 text-center">Jumlah</th>
                        <th class="py-2.5 px-2 w-24 text-center">Unit</th>
                        <th class="py-2.5 px-2 w-20 text-center">Durasi</th>
                        <th class="py-2.5 px-2 w-24 text-center">Hari/Event</th>
                        <th class="py-2.5 px-2 w-36 text-right">Harga Satuan</th>
                        <th class="py-2.5 px-2 w-20 text-center">INCLD</th>
                        <th class="py-2.5 px-3 w-36 text-right">Subtotal</th>
                        <th class="py-2.5 px-2 w-24 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-xs">
                    <template x-for="(item, index) in items" :key="index">
                        <tr :class="{
                            'bg-blue-50/80 font-bold': item.row_type === 'category',
                            'bg-slate-50/60': item.row_type === 'subitem',
                            'bg-white': item.row_type === 'item'
                        }">
                            <td class="py-2 px-3 text-center font-bold text-slate-600" x-text="getItemNumber(index)"></td>
                            <td class="py-2 px-2">
                                <select :name="`items[${index}][row_type]`" x-model="item.row_type" @change="onTypeChange(item)"
                                        class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold bg-white">
                                    <option value="category">Kategori</option>
                                    <option value="item">Item Utama</option>
                                    <option value="subitem">Sub-Item</option>
                                </select>
                            </td>
                            <td class="py-2 px-2">
                                <input type="text" :name="`items[${index}][description]`" x-model="item.description" required
                                       :placeholder="item.row_type === 'category' ? 'Nama Kategori (mis: PERALATAN)' : (item.row_type === 'subitem' ? 'Sub-spesifikasi (mis: - Mixer Audio 32 Ch)' : 'Nama Item / Paket')"
                                       :class="item.row_type === 'category' ? 'font-black uppercase text-[#001D5E]' : (item.row_type === 'subitem' ? 'pl-4 text-slate-600' : 'font-bold text-slate-900')"
                                       class="w-full px-2.5 py-1.5 rounded-lg border border-slate-300 text-xs">
                            </td>
                            <td class="py-2 px-1.5">
                                <template x-if="item.row_type !== 'category'">
                                    <input type="number" step="0.01" min="0" :name="`items[${index}][quantity]`" x-model.number="item.quantity"
                                           class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs text-center">
                                </template>
                                <template x-if="item.row_type === 'category'">
                                    <input type="hidden" :name="`items[${index}][quantity]`" value="0">
                                </template>
                            </td>
                            <td class="py-2 px-1.5">
                                <template x-if="item.row_type !== 'category'">
                                    <input type="text" :name="`items[${index}][unit]`" x-model="item.unit" placeholder="Paket/Unit"
                                           class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs text-center">
                                </template>
                            </td>
                            <td class="py-2 px-1.5">
                                <template x-if="item.row_type !== 'category'">
                                    <input type="number" step="0.01" min="0" :name="`items[${index}][duration]`" x-model.number="item.duration"
                                           class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs text-center">
                                </template>
                                <template x-if="item.row_type === 'category'">
                                    <input type="hidden" :name="`items[${index}][duration]`" value="0">
                                </template>
                            </td>
                            <td class="py-2 px-1.5">
                                <template x-if="item.row_type !== 'category'">
                                    <input type="text" :name="`items[${index}][duration_unit]`" x-model="item.duration_unit" placeholder="Hari/Event"
                                           class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs text-center">
                                </template>
                            </td>
                            <td class="py-2 px-1.5">
                                <template x-if="item.row_type !== 'category'">
                                    <div>
                                        <input type="number" step="any" min="0" :name="`items[${index}][unit_price]`"
                                               x-model.number="item.unit_price" :readonly="item.is_included"
                                               :class="item.is_included ? 'bg-slate-100 text-slate-400 pointer-events-none' : 'bg-white text-slate-900 font-semibold'"
                                               class="w-full px-2 py-1.5 rounded-lg border border-slate-300 text-xs text-right">
                                    </div>
                                </template>
                            </td>
                            <td class="py-2 px-1.5 text-center">
                                <template x-if="item.row_type !== 'category'">
                                    <input type="checkbox" :name="`items[${index}][is_included]`" value="1" x-model="item.is_included"
                                           class="w-4 h-4 rounded border-slate-300 text-[#001D5E] focus:ring-0 cursor-pointer">
                                </template>
                            </td>
                            <td class="py-2 px-3 text-right font-bold">
                                <template x-if="item.row_type === 'category'">
                                    <span class="text-[#001D5E]" x-text="formatRp(getCategoryTotal(index))"></span>
                                </template>
                                <template x-if="item.row_type !== 'category' && item.is_included">
                                    <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-black">INCLD</span>
                                </template>
                                <template x-if="item.row_type !== 'category' && !item.is_included">
                                    <span class="text-slate-900" x-text="formatRp(getRowSubtotal(item))"></span>
                                </template>
                            </td>
                            <td class="py-2 px-2 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" @click="moveRow(index, -1)" :disabled="index === 0"
                                            class="p-1 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-slate-600" title="Naik">
                                        ▲
                                    </button>
                                    <button type="button" @click="moveRow(index, 1)" :disabled="index === items.length - 1"
                                            class="p-1 rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-slate-600" title="Turun">
                                        ▼
                                    </button>
                                    <button type="button" @click="removeRow(index)" :disabled="items.length <= 1"
                                            class="p-1 rounded bg-rose-50 hover:bg-rose-100 disabled:opacity-30 text-rose-600 font-bold" title="Hapus">
                                        ✕
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Summary Total --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 pt-4">
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Keterangan & Tata Cara Pembayaran</label>
                    <textarea name="notes_terms" rows="5" x-model="notesTerms"
                              class="w-full px-3.5 py-2.5 rounded-xl border-2 border-slate-300 text-xs sm:text-sm font-medium text-slate-800 focus:border-[#001D5E] focus:ring-0"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Bank</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $isEdit ? $document->bank_name : 'BCA') }}"
                               class="w-full px-3 py-2 rounded-xl border-2 border-slate-300 text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Atas Nama (a/n)</label>
                        <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $isEdit ? $document->bank_account_name : 'Sultan Syarief') }}"
                               class="w-full px-3 py-2 rounded-xl border-2 border-slate-300 text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No Rekening (a/c)</label>
                        <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $isEdit ? $document->bank_account_number : '4910469326') }}"
                               class="w-full px-3 py-2 rounded-xl border-2 border-slate-300 text-xs font-bold text-slate-800">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Penanda Tangan</label>
                        <input type="text" name="signer_name" value="{{ old('signer_name', $isEdit ? $document->signer_name : 'Sultan Syarief') }}"
                               class="w-full px-3 py-2 rounded-xl border-2 border-slate-300 text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jabatan Penanda Tangan</label>
                        <input type="text" name="signer_role" value="{{ old('signer_role', $isEdit ? $document->signer_role : 'Project Manager') }}"
                               class="w-full px-3 py-2 rounded-xl border-2 border-slate-300 text-xs font-bold text-slate-800">
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 rounded-2xl border-2 border-slate-200 p-5 space-y-3 h-fit">
                <div class="flex justify-between items-center text-sm">
                    <span class="font-bold text-slate-600">Sub Total</span>
                    <span class="font-black text-slate-900" x-text="formatRp(subtotal)"></span>
                </div>

                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 text-sm">
                    <label class="font-bold text-slate-600">Diskon (Rp)</label>
                    <input type="number" step="any" min="0" name="discount_amount" x-model.number="discount"
                           class="w-full sm:w-44 px-3 py-1.5 rounded-xl border border-slate-300 text-right font-bold text-slate-900 bg-white">
                </div>

                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 text-sm">
                    <label class="font-bold text-slate-600">PPN (%)</label>
                    <div class="flex items-center justify-end gap-2">
                        <input type="number" step="any" min="0" max="100" name="ppn_percent" x-model.number="ppnPercent"
                               class="w-20 px-2.5 py-1.5 rounded-xl border border-slate-300 text-right font-bold text-slate-900 bg-white">
                        <span class="font-bold text-slate-700 sm:w-32 text-right" x-text="formatRp(ppnAmount)"></span>
                    </div>
                </div>

                <div class="pt-3 border-t-2 border-slate-300 flex justify-between items-center">
                    <span class="text-base font-black text-[#001D5E]">GRAND TOTAL</span>
                    <span class="text-xl font-black text-[#001D5E]" x-text="formatRp(grandTotal)"></span>
                </div>

                <div class="pt-2 border-t border-slate-200 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 text-sm">
                    <label class="font-bold text-slate-600">DP / Sudah Dibayar (Rp)</label>
                    <input type="number" step="any" min="0" name="dp_amount" x-model.number="dpAmount"
                           class="w-full sm:w-44 px-3 py-1.5 rounded-xl border border-slate-300 text-right font-bold text-emerald-700 bg-white">
                </div>

                <div class="flex justify-between items-center text-sm" x-show="dpAmount > 0">
                    <span class="font-bold text-slate-600">Sisa Pelunasan</span>
                    <span class="font-black text-[#F7941D]" x-text="formatRp(Math.max(0, grandTotal - (Number(dpAmount) || 0)))"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Submit Actions --}}
    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('admin.documents.index') }}"
           class="px-5 py-2.5 rounded-xl border-2 border-slate-300 text-slate-700 hover:bg-slate-100 font-bold text-sm transition-colors">
            Batal
        </a>
        <button type="submit"
                class="px-6 py-2.5 rounded-xl bg-[#001D5E] hover:bg-blue-900 text-white font-black text-sm shadow-md transition-colors inline-flex items-center gap-2">
            <i data-lucide="save" class="w-4 h-4 text-[#F7941D]"></i>
            <span>{{ $isEdit ? 'Simpan Perubahan Dokumen' : 'Simpan & Terbitkan Dokumen' }}</span>
        </button>
    </div>

</div>

@push('scripts')
<script>
function documentBuilder(initial) {
    return {
        isEdit: Boolean(initial.isEdit),
        docType: initial.docType || 'quotation',
        documentNumber: initial.documentNumber || '',
        nextQuotationNumber: initial.nextQuotationNumber || '',
        nextInvoiceNumber: initial.nextInvoiceNumber || '',
        notesTerms: initial.notesTerms || '',
        defaultQuotationTerms: initial.defaultQuotationTerms || '',
        defaultInvoiceTerms: initial.defaultInvoiceTerms || '',
        items: initial.items || [],
        discount: Number(initial.discount || 0),
        ppnPercent: Number(initial.ppnPercent || 0),
        dpAmount: Number(initial.dpAmount || 0),
        eventsMap: initial.eventsMap || {},
        selectedEventId: initial.selectedEventId || '',
        companyName: initial.companyName || '',
        eventName: initial.eventName || '',
        loadingDateGr: initial.loadingDateGr || '',
        showDay: initial.showDay || '',
        location: initial.location || '',

        onDocTypeChange() {
            if (this.isEdit) return;
            if (this.docType === 'invoice') {
                if (this.documentNumber === this.nextQuotationNumber && this.nextInvoiceNumber) {
                    this.documentNumber = this.nextInvoiceNumber;
                }
                if (this.notesTerms === this.defaultQuotationTerms && this.defaultInvoiceTerms) {
                    this.notesTerms = this.defaultInvoiceTerms;
                }
            } else {
                if (this.documentNumber === this.nextInvoiceNumber && this.nextQuotationNumber) {
                    this.documentNumber = this.nextQuotationNumber;
                }
                if (this.notesTerms === this.defaultInvoiceTerms && this.defaultQuotationTerms) {
                    this.notesTerms = this.defaultQuotationTerms;
                }
            }
        },

        fillFromEvent() {
            if (!this.selectedEventId || !this.eventsMap[this.selectedEventId]) return;
            const ev = this.eventsMap[this.selectedEventId];
            this.companyName = ev.company_name || '';
            this.eventName = ev.event_name || '';
            this.location = ev.location || '';
            this.showDay = ev.show_day || '';
            this.loadingDateGr = ev.loading_date_gr || '';
        },

        addRow(type) {
            if (type === 'category') {
                this.items.push({
                    row_type: 'category',
                    description: '',
                    quantity: 0,
                    unit: '',
                    duration: 0,
                    duration_unit: '',
                    unit_price: 0,
                    is_included: false,
                });
            } else if (type === 'subitem') {
                this.items.push({
                    row_type: 'subitem',
                    description: '- ',
                    quantity: 1,
                    unit: 'Unit',
                    duration: 1,
                    duration_unit: 'Hari',
                    unit_price: 0,
                    is_included: true,
                });
            } else {
                this.items.push({
                    row_type: 'item',
                    description: '',
                    quantity: 1,
                    unit: 'Paket',
                    duration: 1,
                    duration_unit: 'Hari',
                    unit_price: 0,
                    is_included: false,
                });
            }
        },

        onTypeChange(item) {
            if (item.row_type === 'category') {
                item.is_included = false;
                item.unit_price = 0;
            } else if (item.row_type === 'subitem') {
                if (!item.unit) item.unit = 'Unit';
                if (!item.duration_unit) item.duration_unit = 'Hari';
            } else {
                if (!item.unit) item.unit = 'Paket';
                if (!item.duration_unit) item.duration_unit = 'Hari';
            }
        },

        removeRow(index) {
            if (this.items.length <= 1) return;
            this.items.splice(index, 1);
        },

        moveRow(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.items.length) return;
            const moved = this.items.splice(index, 1)[0];
            this.items.splice(target, 0, moved);
        },

        getItemNumber(index) {
            if (this.items[index].row_type !== 'item') return '';
            let num = 0;
            for (let i = 0; i <= index; i++) {
                if (this.items[i].row_type === 'item') num++;
            }
            return num;
        },

        getRowSubtotal(item) {
            if (item.row_type === 'category' || item.is_included) return 0;
            const q = Number(item.quantity) || 0;
            const d = Number(item.duration) || 0;
            const p = Number(item.unit_price) || 0;
            return Math.round(q * d * p);
        },

        getCategoryTotal(catIndex) {
            let sum = 0;
            for (let i = catIndex + 1; i < this.items.length; i++) {
                if (this.items[i].row_type === 'category') break;
                sum += this.getRowSubtotal(this.items[i]);
            }
            return sum;
        },

        get subtotal() {
            return this.items.reduce((acc, it) => acc + this.getRowSubtotal(it), 0);
        },

        get ppnAmount() {
            const afterDisc = Math.max(0, this.subtotal - (Number(this.discount) || 0));
            return Math.round(afterDisc * ((Number(this.ppnPercent) || 0) / 100));
        },

        get grandTotal() {
            const afterDisc = Math.max(0, this.subtotal - (Number(this.discount) || 0));
            return afterDisc + this.ppnAmount;
        },

        formatRp(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val || 0));
        }
    };
}
</script>
@endpush
