<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<style>
    body, table { font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
    .title { font-size: 16pt; font-weight: bold; text-align: center; background-color: #001D5E; color: #ffffff; }
    .hdr { background-color: #001D5E; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000; }
    .cat { background-color: #D9E1F2; font-weight: bold; color: #001D5E; border: 1px solid #000000; }
    .cell { border: 1px solid #999999; }
    .num { mso-number-format:"\#\,\#\#0"; border: 1px solid #999999; text-align: right; }
    .rp { mso-number-format:"\"Rp\"\#\,\#\#0"; border: 1px solid #999999; text-align: right; }
    .bold { font-weight: bold; }
</style>
</head>
<body>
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

<table>
    <tr>
        <td colspan="9" class="bold" style="font-size: 14pt; color: #001D5E;">STUKKA DIGITAL CREATIVE</td>
    </tr>
    <tr>
        <td colspan="9">Professional Multimedia, Event Production &amp; Technology</td>
    </tr>
    <tr><td colspan="9"></td></tr>
    <tr>
        <td colspan="9" class="title">{{ $document->type === 'invoice' ? 'INVOICE' : 'QUOTATION' }}</td>
    </tr>
    <tr>
        <td></td>
        <td class="bold">{{ $document->type === 'invoice' ? 'Invoice No' : 'Quotation No' }}</td>
        <td colspan="7">{{ $document->document_number }}</td>
    </tr>
    <tr>
        <td></td>
        <td class="bold">Company Name</td>
        <td colspan="7">{{ $document->company_name }}</td>
    </tr>
    <tr>
        <td></td>
        <td class="bold">PIC</td>
        <td colspan="7">{{ $document->pic_name ?: '-' }}</td>
    </tr>
    <tr>
        <td></td>
        <td class="bold">Event Name</td>
        <td colspan="7">{{ $document->event_name }}</td>
    </tr>
    <tr>
        <td></td>
        <td class="bold">Loading Date &amp; GR</td>
        <td colspan="7">{{ $document->loading_date_gr ?: '-' }}</td>
    </tr>
    <tr>
        <td></td>
        <td class="bold">Show Day</td>
        <td colspan="7">{{ $document->show_day ?: '-' }}</td>
    </tr>
    <tr>
        <td></td>
        <td class="bold">Location</td>
        <td colspan="7">{{ $document->location ?: '-' }}</td>
    </tr>
    <tr><td colspan="9"></td></tr>
    <tr>
        <th class="hdr">NO</th>
        <th class="hdr">SPESIFIKASI</th>
        <th class="hdr">Jumlah</th>
        <th class="hdr">Unit</th>
        <th class="hdr">Durasi</th>
        <th class="hdr">Hari</th>
        <th class="hdr">Harga Satuan</th>
        <th class="hdr">Subtotal</th>
        <th class="hdr">TOTAL</th>
    </tr>
    @foreach($items as $idx => $item)
        @if($item->row_type === 'category')
            <tr>
                <td colspan="8" class="cat">{{ strtoupper($item->description) }}</td>
                <td class="cat rp">{{ (float)($catTotals[$idx] ?? 0) }}</td>
            </tr>
        @else
            @php if ($item->row_type === 'item') $itemNo++; @endphp
            <tr>
                <td class="cell" style="text-align: center;">{{ $item->row_type === 'item' ? $itemNo : '' }}</td>
                <td class="cell {{ $item->row_type === 'item' ? 'bold' : '' }}">{{ $item->description }}</td>
                <td class="cell" style="text-align: center;">{{ (float)$item->quantity }}</td>
                <td class="cell" style="text-align: center;">{{ $item->unit }}</td>
                <td class="cell" style="text-align: center;">{{ (float)$item->duration }}</td>
                <td class="cell" style="text-align: center;">{{ $item->duration_unit }}</td>
                @if($item->is_included)
                    <td class="cell" style="text-align: center;">INCLD</td>
                    <td class="cell" style="text-align: center;">INCLD</td>
                @else
                    <td class="rp">{{ (float)$item->unit_price }}</td>
                    <td class="rp">{{ (float)$item->subtotal }}</td>
                @endif
                <td class="cell"></td>
            </tr>
        @endif
    @endforeach
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">Sub Total</td>
        <td class="rp bold">{{ (float)$document->subtotal }}</td>
    </tr>
    @if($document->discount_amount > 0)
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">Diskon</td>
        <td class="rp bold">-{{ (float)$document->discount_amount }}</td>
    </tr>
    @endif
    @if($document->ppn_percent > 0)
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">PPN {{ rtrim(rtrim((string)$document->ppn_percent, '0'), '.') }}%</td>
        <td class="rp bold">{{ (float)$document->ppn_amount }}</td>
    </tr>
    @endif
    <tr>
        <td colspan="7"></td>
        <td class="hdr" style="text-align: right;">TOTAL</td>
        <td class="hdr rp" style="color: #ffffff;">{{ (float)$document->total_amount }}</td>
    </tr>
    @if($document->dp_amount > 0)
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">DP / Dibayar</td>
        <td class="rp bold">{{ (float)$document->dp_amount }}</td>
    </tr>
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">Sisa Tagihan</td>
        <td class="rp bold">{{ (float)$document->remaining_balance }}</td>
    </tr>
    @endif
    <tr><td colspan="9"></td></tr>
    <tr>
        <td colspan="9" class="bold">Keterangan:</td>
    </tr>
    @foreach(explode("\n", (string)$document->notes_terms) as $line)
        <tr><td colspan="9">{{ $line }}</td></tr>
    @endforeach
    @if($document->bank_account_number)
        <tr><td colspan="9" class="bold">Pembayaran dilakukan melalui :</td></tr>
        <tr><td colspan="9" class="bold">{{ $document->bank_name }}</td></tr>
        <tr><td colspan="9">a/n {{ $document->bank_account_name }}</td></tr>
        <tr><td colspan="9">a/c. {{ $document->bank_account_number }}</td></tr>
    @endif
    <tr><td colspan="9"></td></tr>
    <tr>
        <td></td>
        <td class="bold">Best Regard,</td>
        <td colspan="5"></td>
        <td colspan="2" class="bold" style="text-align: center;">{{ $document->city }}, {{ $document->document_date->translatedFormat('d F Y') }}</td>
    </tr>
    <tr><td colspan="9"></td></tr>
    <tr><td colspan="9"></td></tr>
    <tr>
        <td></td>
        <td class="bold">{{ $document->signer_name }}</td>
        <td colspan="5"></td>
        <td colspan="2" style="text-align: center;">(........................................)</td>
    </tr>
    <tr>
        <td></td>
        <td>{{ $document->signer_role }}</td>
        <td colspan="5"></td>
        <td colspan="2" style="text-align: center;">Nama Jelas &amp; Cap Perusahaan</td>
    </tr>
</table>
</body>
</html>
