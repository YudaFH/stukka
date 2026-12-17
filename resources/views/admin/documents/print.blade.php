<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ strtoupper($document->type) }} - {{ $document->document_number }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            color: #0f172a;
            background: #f1f5f9;
            font-size: 11px;
            line-height: 1.38;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #ffffff;
            border-bottom: 2px solid #e2e8f0;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 12.5px;
            cursor: pointer;
            text-decoration: none;
            border: none;
        }
        .btn-primary { background: #001D5E; color: #fff; }
        .btn-outline { background: #fff; color: #334155; border: 1.5px solid #cbd5e1; }
        .paper {
            max-width: 900px;
            margin: 20px auto;
            background: #ffffff;
            padding: 34px 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.08);
        }
        .kop {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px solid #001D5E;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .kop-left { display: flex; align-items: center; gap: 12px; }
        .kop-left img { height: 48px; width: auto; object-fit: contain; }
        .brand { font-size: 17px; font-weight: 900; color: #001D5E; letter-spacing: -0.02em; }
        .brand-sub { font-size: 10px; color: #64748b; font-weight: 600; }
        .doc-heading {
            text-align: center;
            font-size: 18px;
            font-weight: 900;
            letter-spacing: 0.14em;
            color: #001D5E;
            background: #f1f5f9;
            padding: 7px 12px;
            border: 1px solid #cbd5e1;
            margin-bottom: 12px;
        }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 11px; }
        .meta-table td { padding: 3px 6px; vertical-align: top; }
        .meta-label { width: 145px; font-weight: 700; color: #334155; }
        .meta-colon { width: 12px; text-align: center; font-weight: 700; }
        .meta-val { font-weight: 700; color: #0f172a; }

        .items-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .items-table th {
            background: #001D5E;
            color: #ffffff;
            font-weight: 800;
            padding: 7px 6px;
            border: 1px solid #001D5E;
            text-transform: uppercase;
            font-size: 10px;
        }
        .items-table td {
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        .row-cat td {
            background: #e2e8f0;
            font-weight: 900;
            color: #001D5E;
            text-transform: uppercase;
            padding: 6px;
        }
        .row-sub td { color: #475569; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .font-black { font-weight: 900; }

        .summary-row td {
            background: #f8fafc;
            font-weight: 800;
            padding: 6px;
            border: 1px solid #cbd5e1;
        }
        .summary-grand td {
            background: #001D5E;
            color: #ffffff;
            font-weight: 900;
            font-size: 11.5px;
            padding: 7px 6px;
            border: 1px solid #001D5E;
        }

        .footer-grid {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .notes-box { flex: 1.2; font-size: 10.5px; }
        .notes-title { font-weight: 800; color: #001D5E; margin-bottom: 4px; }
        .notes-body { white-space: pre-line; color: #334155; line-height: 1.45; }
        .bank-box {
            margin-top: 10px;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 6px;
            display: inline-block;
            min-width: 240px;
        }
        .sig-grid {
            display: flex;
            justify-content: space-between;
            gap: 32px;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .sig-col { width: 220px; text-align: center; }
        .sig-space { height: 58px; }
        .sig-line { border-bottom: 1.5px solid #0f172a; padding-bottom: 2px; font-weight: 800; }

        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .paper { margin: 0 !important; padding: 0 !important; box-shadow: none !important; max-width: 100% !important; }
            @page { size: A4 portrait; margin: 10mm; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ route('admin.documents.show', $document->id) }}" class="btn btn-outline">
            ← Kembali ke Detail
        </a>
        <button onclick="window.print()" class="btn btn-primary">
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="paper">
        <div class="kop">
            <div class="kop-left">
                <img src="{{ asset('images/Stukka1.png') }}" alt="Logo Stukka">
                <div>
                    <div class="brand">STUKKA DIGITAL CREATIVE</div>
                    <div class="brand-sub">Professional Multimedia, Event Production & Technology</div>
                    <div style="font-size: 9.5px; color: #64748b; margin-top: 2px;">
                        Jakarta • info@stukkadigital.com • www.stukkadigital.com
                    </div>
                </div>
            </div>
            <div style="text-align: right; font-size: 10px; color: #475569;">
                <div><strong>Tanggal:</strong> {{ $document->document_date->translatedFormat('d F Y') }}</div>
                <div><strong>Status:</strong> {{ strtoupper($document->status) }}</div>
            </div>
        </div>

        <div class="doc-heading">
            {{ $document->type === 'invoice' ? 'INVOICE' : 'QUOTATION' }}
        </div>

        <table class="meta-table">
            <tr>
                <td class="meta-label">{{ $document->type === 'invoice' ? 'Invoice No' : 'Quotation No' }}</td>
                <td class="meta-colon">:</td>
                <td class="meta-val">{{ $document->document_number }}</td>
            </tr>
            <tr>
                <td class="meta-label">Company Name</td>
                <td class="meta-colon">:</td>
                <td class="meta-val">{{ $document->company_name }}</td>
            </tr>
            <tr>
                <td class="meta-label">PIC</td>
                <td class="meta-colon">:</td>
                <td class="meta-val">{{ $document->pic_name ?: '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Event Name</td>
                <td class="meta-colon">:</td>
                <td class="meta-val">{{ $document->event_name }}</td>
            </tr>
            <tr>
                <td class="meta-label">Loading Date & GR</td>
                <td class="meta-colon">:</td>
                <td class="meta-val">{{ $document->loading_date_gr ?: '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Show Day</td>
                <td class="meta-colon">:</td>
                <td class="meta-val">{{ $document->show_day ?: '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Location</td>
                <td class="meta-colon">:</td>
                <td class="meta-val">{{ $document->location ?: '-' }}</td>
            </tr>
        </table>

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

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 32px;" class="text-center">NO</th>
                    <th>SPESIFIKASI</th>
                    <th style="width: 48px;" class="text-center">Jumlah</th>
                    <th style="width: 52px;" class="text-center">Unit</th>
                    <th style="width: 46px;" class="text-center">Durasi</th>
                    <th style="width: 50px;" class="text-center">Hari</th>
                    <th style="width: 92px;" class="text-right">Harga Satuan</th>
                    <th style="width: 92px;" class="text-right">Subtotal</th>
                    <th style="width: 98px;" class="text-right">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $idx => $item)
                    @if($item->row_type === 'category')
                        <tr class="row-cat">
                            <td colspan="8">{{ $item->description }}</td>
                            <td class="text-right">Rp{{ number_format($catTotals[$idx] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @else
                        @php
                            if ($item->row_type === 'item') $itemNo++;
                            $qtyStr = rtrim(rtrim(number_format((float)$item->quantity, 2, '.', ''), '0'), '.');
                            $durStr = rtrim(rtrim(number_format((float)$item->duration, 2, '.', ''), '0'), '.');
                        @endphp
                        <tr class="{{ $item->row_type === 'subitem' ? 'row-sub' : 'font-bold' }}">
                            <td class="text-center">{{ $item->row_type === 'item' ? $itemNo : '' }}</td>
                            <td style="{{ $item->row_type === 'subitem' ? 'padding-left: 16px;' : '' }}">{{ $item->description }}</td>
                            <td class="text-center">{{ $qtyStr }}</td>
                            <td class="text-center">{{ $item->unit }}</td>
                            <td class="text-center">{{ $durStr }}</td>
                            <td class="text-center">{{ $item->duration_unit }}</td>
                            <td class="text-right">{{ $item->is_included ? 'INCLD' : 'Rp' . number_format((float)$item->unit_price, 0, ',', '.') }}</td>
                            <td class="text-right">{{ $item->is_included ? 'INCLD' : 'Rp' . number_format((float)$item->subtotal, 0, ',', '.') }}</td>
                            <td class="text-right"></td>
                        </tr>
                    @endif
                @endforeach

                <tr class="summary-row">
                    <td colspan="7" style="border-left: none; border-bottom: none; background: #fff;"></td>
                    <td class="text-right">Sub Total</td>
                    <td class="text-right">Rp{{ number_format((float)$document->subtotal, 0, ',', '.') }}</td>
                </tr>
                @if($document->discount_amount > 0)
                    <tr class="summary-row">
                        <td colspan="7" style="border-left: none; border-bottom: none; background: #fff;"></td>
                        <td class="text-right">Diskon</td>
                        <td class="text-right">-Rp{{ number_format((float)$document->discount_amount, 0, ',', '.') }}</td>
                    </tr>
                @endif
                @if($document->ppn_percent > 0)
                    <tr class="summary-row">
                        <td colspan="7" style="border-left: none; border-bottom: none; background: #fff;"></td>
                        <td class="text-right">PPN {{ rtrim(rtrim((string)$document->ppn_percent, '0'), '.') }}%</td>
                        <td class="text-right">Rp{{ number_format((float)$document->ppn_amount, 0, ',', '.') }}</td>
                    </tr>
                @endif
                <tr class="summary-grand">
                    <td colspan="7" style="border-left: none; border-bottom: none; background: #fff;"></td>
                    <td class="text-right">TOTAL</td>
                    <td class="text-right">Rp{{ number_format((float)$document->total_amount, 0, ',', '.') }}</td>
                </tr>
                @if($document->dp_amount > 0)
                    <tr class="summary-row">
                        <td colspan="7" style="border-left: none; border-bottom: none; background: #fff;"></td>
                        <td class="text-right">DP / Dibayar</td>
                        <td class="text-right">Rp{{ number_format((float)$document->dp_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="summary-row">
                        <td colspan="7" style="border-left: none; border-bottom: none; background: #fff;"></td>
                        <td class="text-right">Sisa Pelunasan</td>
                        <td class="text-right">Rp{{ number_format((float)$document->remaining_balance, 0, ',', '.') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="footer-grid">
            <div class="notes-box">
                @if($document->notes_terms)
                    <div class="notes-title">Keterangan:</div>
                    <div class="notes-body">{{ $document->notes_terms }}</div>
                @endif

                @if($document->bank_account_number)
                    <div class="bank-box">
                        <div style="font-weight: 700; margin-bottom: 2px;">Pembayaran dilakukan melalui :</div>
                        <div style="font-weight: 900; color: #001D5E;">{{ $document->bank_name }}</div>
                        <div>a/n {{ $document->bank_account_name }}</div>
                        <div style="font-weight: 700;">a/c. {{ $document->bank_account_number }}</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="sig-grid">
            <div class="sig-col">
                <div style="font-weight: 700;">Best Regard,</div>
                <div class="sig-space"></div>
                <div class="sig-line">{{ $document->signer_name }}</div>
                <div style="font-size: 10px; color: #475569; margin-top: 2px;">{{ $document->signer_role }}</div>
            </div>

            <div class="sig-col">
                <div style="font-weight: 700;">{{ $document->city }}, {{ $document->document_date->translatedFormat('d F Y') }}</div>
                <div style="font-size: 10px; color: #475569;">Disetujui Oleh :</div>
                <div class="sig-space" style="height: 44px;"></div>
                <div class="sig-line">(........................................)</div>
                <div style="font-size: 10px; color: #475569; margin-top: 2px;">Nama Jelas &amp; Cap Perusahaan</div>
            </div>
        </div>
    </div>
</body>
</html>
