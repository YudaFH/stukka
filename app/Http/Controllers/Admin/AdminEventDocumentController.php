<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EventDocument;
use App\Models\EventDocumentItem;
use App\Models\ScheduledEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminEventDocumentController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type');
        $status = $request->query('status');
        $eventId = $request->query('event_id');
        $search = $request->query('search');

        $query = EventDocument::with(['scheduledEvent'])
            ->withCount('items')
            ->orderBy('document_date', 'desc')
            ->orderBy('id', 'desc');

        if ($type && in_array($type, ['quotation', 'invoice'])) {
            $query->where('type', $type);
        }

        if ($status && in_array($status, ['draft', 'sent', 'approved', 'paid', 'cancelled'])) {
            $query->where('status', $status);
        }

        if ($eventId) {
            $query->where('scheduled_event_id', $eventId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('document_number', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('event_name', 'like', "%{$search}%")
                    ->orWhere('pic_name', 'like', "%{$search}%");
            });
        }

        $documents = $query->paginate(12)->withQueryString();

        $aggregates = EventDocument::query()
            ->selectRaw('type, COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_sum')
            ->groupBy('type')
            ->get()
            ->keyBy('type');

        $totalQuotations = (int) ($aggregates->get('quotation')->total_count ?? 0);
        $totalInvoices = (int) ($aggregates->get('invoice')->total_count ?? 0);
        $totalQuotationValue = (float) ($aggregates->get('quotation')->total_sum ?? 0);
        $totalInvoiceValue = (float) ($aggregates->get('invoice')->total_sum ?? 0);

        $events = ScheduledEvent::orderBy('start_date', 'desc')->take(100)->get(['id', 'title', 'client_name', 'start_date']);

        return view('admin.documents.index', compact(
            'documents',
            'type',
            'status',
            'eventId',
            'search',
            'totalQuotations',
            'totalInvoices',
            'totalQuotationValue',
            'totalInvoiceValue',
            'events'
        ));
    }

    public function create(Request $request)
    {
        $type = $request->query('type', 'quotation');
        if (!in_array($type, ['quotation', 'invoice'])) {
            $type = 'quotation';
        }

        $selectedEvent = null;
        if ($request->filled('event_id')) {
            $selectedEvent = ScheduledEvent::find($request->query('event_id'));
        }

        $events = ScheduledEvent::orderBy('start_date', 'desc')->get();
        $nextNumber = EventDocument::generateNextNumber($type);
        $nextQuotationNumber = EventDocument::generateNextNumber('quotation');
        $nextInvoiceNumber = EventDocument::generateNextNumber('invoice');
        $defaultTerms = EventDocument::defaultTermsText($type);
        $defaultQuotationTerms = EventDocument::defaultTermsText('quotation');
        $defaultInvoiceTerms = EventDocument::defaultTermsText('invoice');

        return view('admin.documents.create', compact(
            'type',
            'selectedEvent',
            'events',
            'nextNumber',
            'nextQuotationNumber',
            'nextInvoiceNumber',
            'defaultTerms',
            'defaultQuotationTerms',
            'defaultInvoiceTerms'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateDocument($request);

        $document = DB::transaction(function () use ($validated) {
            $calc = $this->calculateItemsAndTotals(
                $validated['items'],
                (float) ($validated['discount_amount'] ?? 0),
                (float) ($validated['ppn_percent'] ?? 0)
            );

            $doc = EventDocument::create([
                'scheduled_event_id' => ($validated['scheduled_event_id'] ?? null) ?: null,
                'type' => $validated['type'],
                'document_number' => $validated['document_number'],
                'document_date' => $validated['document_date'],
                'company_name' => $validated['company_name'],
                'pic_name' => $validated['pic_name'] ?? null,
                'event_name' => $validated['event_name'],
                'loading_date_gr' => $validated['loading_date_gr'] ?? null,
                'show_day' => $validated['show_day'] ?? null,
                'location' => $validated['location'] ?? null,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'ppn_percent' => $calc['ppn_percent'],
                'ppn_amount' => $calc['ppn_amount'],
                'total_amount' => $calc['total_amount'],
                'dp_amount' => min($calc['total_amount'], (float) ($validated['dp_amount'] ?? 0)),
                'status' => $validated['status'],
                'notes_terms' => $validated['notes_terms'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_name' => $validated['bank_account_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'city' => $validated['city'] ?? 'Jakarta',
                'signer_name' => $validated['signer_name'] ?? 'Sultan Syarief',
                'signer_role' => $validated['signer_role'] ?? 'Project Manager',
                'created_by' => Auth::id(),
            ]);

            foreach ($calc['items'] as $idx => $item) {
                $doc->items()->create(array_merge($item, ['sort_order' => $idx + 1]));
            }

            return $doc;
        });

        return redirect()
            ->route('admin.documents.show', $document->id)
            ->with('success', ($document->type === 'invoice' ? 'Invoice' : 'Quotation') . " {$document->document_number} berhasil dibuat!");
    }

    public function show($id)
    {
        $document = EventDocument::with(['items', 'scheduledEvent', 'creator'])->findOrFail($id);
        return view('admin.documents.show', compact('document'));
    }

    public function edit($id)
    {
        $document = EventDocument::with('items')->findOrFail($id);
        $events = ScheduledEvent::orderBy('start_date', 'desc')->get();

        return view('admin.documents.edit', compact('document', 'events'));
    }

    public function update(Request $request, $id)
    {
        $document = EventDocument::findOrFail($id);
        $validated = $this->validateDocument($request, $document->id);

        DB::transaction(function () use ($document, $validated) {
            $calc = $this->calculateItemsAndTotals(
                $validated['items'],
                (float) ($validated['discount_amount'] ?? 0),
                (float) ($validated['ppn_percent'] ?? 0)
            );

            $document->update([
                'scheduled_event_id' => ($validated['scheduled_event_id'] ?? null) ?: null,
                'type' => $validated['type'],
                'document_number' => $validated['document_number'],
                'document_date' => $validated['document_date'],
                'company_name' => $validated['company_name'],
                'pic_name' => $validated['pic_name'] ?? null,
                'event_name' => $validated['event_name'],
                'loading_date_gr' => $validated['loading_date_gr'] ?? null,
                'show_day' => $validated['show_day'] ?? null,
                'location' => $validated['location'] ?? null,
                'subtotal' => $calc['subtotal'],
                'discount_amount' => $calc['discount_amount'],
                'ppn_percent' => $calc['ppn_percent'],
                'ppn_amount' => $calc['ppn_amount'],
                'total_amount' => $calc['total_amount'],
                'dp_amount' => min($calc['total_amount'], (float) ($validated['dp_amount'] ?? 0)),
                'status' => $validated['status'],
                'notes_terms' => $validated['notes_terms'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
                'bank_account_name' => $validated['bank_account_name'] ?? null,
                'bank_account_number' => $validated['bank_account_number'] ?? null,
                'city' => $validated['city'] ?? 'Jakarta',
                'signer_name' => $validated['signer_name'] ?? 'Sultan Syarief',
                'signer_role' => $validated['signer_role'] ?? 'Project Manager',
            ]);

            $document->items()->delete();
            foreach ($calc['items'] as $idx => $item) {
                $document->items()->create(array_merge($item, ['sort_order' => $idx + 1]));
            }
        });

        return redirect()
            ->route('admin.documents.show', $document->id)
            ->with('success', 'Dokumen berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $document = EventDocument::findOrFail($id);
        $num = $document->document_number;
        $document->delete();

        return redirect()
            ->route('admin.documents.index')
            ->with('success', "Dokumen {$num} berhasil dihapus.");
    }

    /**
     * Konversi Quotation menjadi Invoice baru (salin semua item & info)
     */
    public function convertToInvoice($id)
    {
        $quotation = EventDocument::with('items')->findOrFail($id);

        if ($quotation->type !== 'quotation') {
            return back()->with('error', 'Hanya dokumen bertipe Quotation yang dapat dikonversi menjadi Invoice.');
        }

        $invoice = DB::transaction(function () use ($quotation) {
            $newNumber = EventDocument::generateNextNumber('invoice');

            $inv = $quotation->replicate(['document_number', 'type', 'status', 'created_by']);
            $inv->type = 'invoice';
            $inv->document_number = $newNumber;
            $inv->document_date = now()->toDateString();
            $inv->status = 'draft';
            $inv->notes_terms = EventDocument::defaultTermsText('invoice');
            $inv->created_by = Auth::id();
            $inv->save();

            foreach ($quotation->items as $item) {
                $newItem = $item->replicate(['event_document_id']);
                $newItem->event_document_id = $inv->id;
                $newItem->save();
            }

            return $inv;
        });

        return redirect()
            ->route('admin.documents.edit', $invoice->id)
            ->with('success', "Quotation {$quotation->document_number} berhasil dikonversi menjadi Invoice {$invoice->document_number}!");
    }

    /**
     * Update status dokumen secara cepat
     */
    public function updateStatus(Request $request, $id)
    {
        $document = EventDocument::findOrFail($id);
        $validated = $request->validate([
            'status' => 'required|in:draft,sent,approved,paid,cancelled',
        ]);

        $document->update(['status' => $validated['status']]);

        return back()->with('success', 'Status dokumen diperbarui.');
    }

    /**
     * Halaman Cetak / Simpan PDF (Format 108_BMI / Stukka)
     */
    public function printPdf($id)
    {
        $document = EventDocument::with(['items', 'scheduledEvent'])->findOrFail($id);
        return view('admin.documents.print', compact('document'));
    }

    /**
     * Unduh Dokumen dalam Format Excel (.xls) sesuai struktur 108_BMI
     */
    public function exportExcel($id)
    {
        $document = EventDocument::with(['items', 'scheduledEvent'])->findOrFail($id);
        $prefix = $document->type === 'invoice' ? 'INV' : 'QUO';
        $safeNum = preg_replace('/[^A-Za-z0-9\-_]/', '_', $document->document_number);
        $filename = "{$prefix}_{$safeNum}.xls";

        $content = view('admin.documents.export_excel', compact('document'))->render();

        return response($content, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ]);
    }

    private function validateDocument(Request $request, ?int $ignoreId = null): array
    {
        $uniqueRule = 'unique:event_documents,document_number';
        if ($ignoreId) {
            $uniqueRule .= ',' . $ignoreId;
        }

        return $request->validate([
            'scheduled_event_id' => 'nullable|exists:scheduled_events,id',
            'type' => 'required|in:quotation,invoice',
            'document_number' => ['required', 'string', 'max:100', $uniqueRule],
            'document_date' => 'required|date',
            'company_name' => 'required|string|max:255',
            'pic_name' => 'nullable|string|max:255',
            'event_name' => 'required|string|max:255',
            'loading_date_gr' => 'nullable|string|max:255',
            'show_day' => 'nullable|string|max:255',
            'location' => 'nullable|string|max:255',
            'discount_amount' => 'nullable|numeric|min:0|max:9999999999999',
            'ppn_percent' => 'nullable|numeric|min:0|max:100',
            'dp_amount' => 'nullable|numeric|min:0|max:9999999999999',
            'status' => 'required|in:draft,sent,approved,paid,cancelled',
            'notes_terms' => 'nullable|string',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'signer_name' => 'nullable|string|max:255',
            'signer_role' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.row_type' => 'required|in:category,item,subitem',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'nullable|numeric|min:0|max:99999999',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.duration' => 'nullable|numeric|min:0|max:99999999',
            'items.*.duration_unit' => 'nullable|string|max:50',
            'items.*.unit_price' => 'nullable|numeric|min:0|max:9999999999999',
            'items.*.is_included' => 'nullable|boolean',
        ]);
    }

    private function calculateItemsAndTotals(array $rawItems, float $discountAmount, float $ppnPercent): array
    {
        $processed = [];
        $subtotal = 0;

        foreach ($rawItems as $raw) {
            $rowType = $raw['row_type'] ?? 'item';
            $qty = (float) ($raw['quantity'] ?? 1);
            $duration = (float) ($raw['duration'] ?? 1);
            $unitPrice = (float) ($raw['unit_price'] ?? 0);
            $isIncluded = !empty($raw['is_included']);

            if ($rowType === 'category') {
                $qty = 0;
                $duration = 0;
                $unitPrice = 0;
                $isIncluded = false;
                $rowSubtotal = 0;
            } elseif ($isIncluded) {
                $unitPrice = 0;
                $rowSubtotal = 0;
            } else {
                $rowSubtotal = round($qty * $duration * $unitPrice, 2);
                $subtotal += $rowSubtotal;
            }

            $processed[] = [
                'row_type' => $rowType,
                'description' => $raw['description'],
                'quantity' => $qty,
                'unit' => $raw['unit'] ?? ($rowType === 'category' ? null : 'Paket'),
                'duration' => $duration,
                'duration_unit' => $raw['duration_unit'] ?? ($rowType === 'category' ? null : 'Hari'),
                'unit_price' => $unitPrice,
                'is_included' => $isIncluded,
                'subtotal' => $rowSubtotal,
            ];
        }

        $effectiveDiscount = min($subtotal, max(0, $discountAmount));
        $afterDiscount = max(0, $subtotal - $effectiveDiscount);
        $ppnAmount = round($afterDiscount * ($ppnPercent / 100), 2);
        $totalAmount = round($afterDiscount + $ppnAmount, 2);

        return [
            'items' => $processed,
            'subtotal' => $subtotal,
            'discount_amount' => $effectiveDiscount,
            'ppn_percent' => $ppnPercent,
            'ppn_amount' => $ppnAmount,
            'total_amount' => $totalAmount,
        ];
    }
}
