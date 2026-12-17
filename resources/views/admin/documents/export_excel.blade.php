<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<style>
    body, table { font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
    .title { font-size: 16pt; font-weight: bold; text-align: center; background-color: #001D5E; color: #ffffff; }
    .hdr { background-color: #001D5E; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #000000; }
    .cat { background-color: #D9E1F2; font-weight: bold; color: #001D5E; border: 1px solid #000000; }
    .cell { border: 1px solid #999999; }
    .rp { mso-number-format:"\"Rp\"\#\,\#\#0\;\"-Rp\"\#\,\#\#0\;\"Rp\"0"; border: 1px solid #999999; text-align: right; }
    .bold { font-weight: bold; }
</style>
</head>
<body>
@php
    $safeCell = function ($val) {
        $str = (string) ($val ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    };

    $items = $document->items;
    $firstItemExcelRow = 14;
    $catRanges = [];
    $currentCatIdx = null;
    $firstCategoryExcelRow = null;
    foreach ($items as $idx => $it) {
        $excelRow = $firstItemExcelRow + $idx;
        if ($it->row_type === 'category') {
            if ($firstCategoryExcelRow === null) {
                $firstCategoryExcelRow = $excelRow;
            }
            $currentCatIdx = $idx;
            $catRanges[$idx] = ['start' => null, 'end' => null];
        } elseif ($currentCatIdx !== null) {
            if ($catRanges[$currentCatIdx]['start'] === null) {
                $catRanges[$currentCatIdx]['start'] = $excelRow;
            }
            $catRanges[$currentCatIdx]['end'] = $excelRow;
        }
    }

    $lastItemExcelRow = $firstItemExcelRow + max(0, $items->count() - 1);
    $itemNo = 0;

    if ($firstCategoryExcelRow === null) {
        $subtotalFormula = '=SUM(H' . $firstItemExcelRow . ':H' . $lastItemExcelRow . ')';
    } elseif ($firstCategoryExcelRow > $firstItemExcelRow) {
        $orphanEndRow = $firstCategoryExcelRow - 1;
        $subtotalFormula = '=SUM(H' . $firstItemExcelRow . ':H' . $orphanEndRow . ')+SUM(I' . $firstCategoryExcelRow . ':I' . $lastItemExcelRow . ')';
    } else {
        $subtotalFormula = '=SUM(I' . $firstItemExcelRow . ':I' . $lastItemExcelRow . ')';
    }

    $currentRow = $lastItemExcelRow + 1;
    $subtotalRow = $currentRow++;
    $discountRow = $document->discount_amount > 0 ? $currentRow++ : null;
    $ppnRow = $document->ppn_percent > 0 ? $currentRow++ : null;
    $grandTotalRow = $currentRow++;
    $dpRow = $document->dp_amount > 0 ? $currentRow++ : null;
@endphp

<table>
    <col width="45" />
    <col width="300" />
    <col width="65" />
    <col width="75" />
    <col width="65" />
    <col width="75" />
    <col width="120" />
    <col width="120" />
    <col width="130" />
    {{-- Row 1 --}}
    <tr>
        <td colspan="9" class="bold" style="font-size: 14pt; color: #001D5E;">STUKKA DIGITAL CREATIVE</td>
    </tr>
    {{-- Row 2 --}}
    <tr>
        <td colspan="9">Professional Multimedia, Event Production &amp; Technology</td>
    </tr>
    {{-- Row 3 --}}
    <tr><td colspan="9"></td></tr>
    {{-- Row 4 --}}
    <tr>
        <td colspan="9" class="title">{{ $document->type === 'invoice' ? 'INVOICE' : 'QUOTATION' }}</td>
    </tr>
    {{-- Row 5 --}}
    <tr>
        <td></td>
        <td class="bold">{{ $document->type === 'invoice' ? 'Invoice No' : 'Quotation No' }}</td>
        <td colspan="7">{{ $safeCell($document->document_number) }}</td>
    </tr>
    {{-- Row 6 --}}
    <tr>
        <td></td>
        <td class="bold">Company Name</td>
        <td colspan="7">{{ $safeCell($document->company_name) }}</td>
    </tr>
    {{-- Row 7 --}}
    <tr>
        <td></td>
        <td class="bold">PIC</td>
        <td colspan="7">{{ $safeCell($document->pic_name ?: '-') }}</td>
    </tr>
    {{-- Row 8 --}}
    <tr>
        <td></td>
        <td class="bold">Event Name</td>
        <td colspan="7">{{ $safeCell($document->event_name) }}</td>
    </tr>
    {{-- Row 9 --}}
    <tr>
        <td></td>
        <td class="bold">Loading Date &amp; GR</td>
        <td colspan="7">{{ $safeCell($document->loading_date_gr ?: '-') }}</td>
    </tr>
    {{-- Row 10 --}}
    <tr>
        <td></td>
        <td class="bold">Show Day</td>
        <td colspan="7">{{ $safeCell($document->show_day ?: '-') }}</td>
    </tr>
    {{-- Row 11 --}}
    <tr>
        <td></td>
        <td class="bold">Location</td>
        <td colspan="7">{{ $safeCell($document->location ?: '-') }}</td>
    </tr>
    {{-- Row 12 --}}
    <tr><td colspan="9"></td></tr>
    {{-- Row 13 --}}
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
    {{-- Row 14+ --}}
    @foreach($items as $idx => $item)
        @php $excelRow = $firstItemExcelRow + $idx; @endphp
        @if($item->row_type === 'category')
            @php
                $rStart = $catRanges[$idx]['start'] ?? null;
                $rEnd = $catRanges[$idx]['end'] ?? null;
                $catFormula = ($rStart && $rEnd) ? "=SUM(H{$rStart}:H{$rEnd})" : '0';
            @endphp
            <tr>
                <td colspan="8" class="cat">{{ $safeCell(strtoupper($item->description)) }}</td>
                <td class="cat rp">{{ $catFormula }}</td>
            </tr>
        @else
            @php
                if ($item->row_type === 'item') $itemNo++;
                $descText = $item->row_type === 'subitem'
                    ? '   ' . $safeCell($item->description)
                    : $safeCell($item->description);
            @endphp
            <tr>
                <td class="cell" style="text-align: center;">{{ $item->row_type === 'item' ? $itemNo : '' }}</td>
                <td class="cell {{ $item->row_type === 'item' ? 'bold' : '' }}" style="{{ $item->row_type === 'subitem' ? 'padding-left: 18px; color: #475569;' : '' }}">{{ $descText }}</td>
                <td class="cell" style="text-align: center;">{{ (float)$item->quantity }}</td>
                <td class="cell" style="text-align: center;">{{ $safeCell($item->unit) }}</td>
                <td class="cell" style="text-align: center;">{{ (float)$item->duration }}</td>
                <td class="cell" style="text-align: center;">{{ $safeCell($item->duration_unit) }}</td>
                @if($item->is_included)
                    <td class="cell" style="text-align: center;">INCLD</td>
                    <td class="cell" style="text-align: center;">INCLD</td>
                @else
                    <td class="rp">{{ (float)$item->unit_price }}</td>
                    <td class="rp">=C{{ $excelRow }}*E{{ $excelRow }}*G{{ $excelRow }}</td>
                @endif
                <td class="cell"></td>
            </tr>
        @endif
    @endforeach
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">Sub Total</td>
        <td class="rp bold">{{ $subtotalFormula }}</td>
    </tr>
    @if($document->discount_amount > 0)
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">Diskon</td>
        <td class="rp bold">-{{ (float)$document->discount_amount }}</td>
    </tr>
    @endif
    @if($document->ppn_percent > 0)
    @php
        $baseTaxRef = $discountRow ? "(I{$subtotalRow}+I{$discountRow})" : "I{$subtotalRow}";
    @endphp
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">PPN {{ rtrim(rtrim((string)$document->ppn_percent, '0'), '.') }}%</td>
        <td class="rp bold">={{ $baseTaxRef }}*{{ (float)$document->ppn_percent }}/100</td>
    </tr>
    @endif
    @php
        $grandTotalParts = ["I{$subtotalRow}"];
        if ($discountRow) $grandTotalParts[] = "I{$discountRow}";
        if ($ppnRow) $grandTotalParts[] = "I{$ppnRow}";
    @endphp
    <tr>
        <td colspan="7"></td>
        <td class="hdr" style="text-align: right;">TOTAL</td>
        <td class="hdr rp" style="color: #ffffff;">={{ implode('+', $grandTotalParts) }}</td>
    </tr>
    @if($document->dp_amount > 0)
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">DP / Sudah Dibayar</td>
        <td class="rp bold">{{ (float)$document->dp_amount }}</td>
    </tr>
    <tr>
        <td colspan="7"></td>
        <td class="cell bold" style="text-align: right;">Sisa Tagihan</td>
        <td class="rp bold">=MAX(0,I{{ $grandTotalRow }}-I{{ $dpRow }})</td>
    </tr>
    @endif
    <tr><td colspan="9"></td></tr>
    <tr>
        <td colspan="9" class="bold">Keterangan:</td>
    </tr>
    @foreach(explode("\n", (string)$document->notes_terms) as $line)
        <tr><td colspan="9">{{ $safeCell($line) }}</td></tr>
    @endforeach
    @if($document->bank_account_number)
        <tr><td colspan="9" class="bold">Pembayaran dilakukan melalui :</td></tr>
        <tr><td colspan="9" class="bold">{{ $safeCell($document->bank_name) }}</td></tr>
        <tr><td colspan="9">a/n {{ $safeCell($document->bank_account_name) }}</td></tr>
        <tr><td colspan="9">a/c. {{ $safeCell($document->bank_account_number) }}</td></tr>
    @endif
    <tr><td colspan="9"></td></tr>
    <tr>
        <td></td>
        <td class="bold">Best Regard,</td>
        <td colspan="5"></td>
        <td colspan="2" class="bold" style="text-align: center;">{{ $safeCell($document->city) }}, {{ $document->document_date->translatedFormat('d F Y') }}</td>
    </tr>
    <tr><td colspan="9"></td></tr>
    <tr><td colspan="9"></td></tr>
    <tr>
        <td></td>
        <td class="bold">{{ $safeCell($document->signer_name) }}</td>
        <td colspan="5"></td>
        <td colspan="2" style="text-align: center;">(........................................)</td>
    </tr>
    <tr>
        <td></td>
        <td>{{ $safeCell($document->signer_role) }}</td>
        <td colspan="5"></td>
        <td colspan="2" style="text-align: center;">Nama Jelas &amp; Cap Perusahaan</td>
    </tr>
</table>
</body>
</html>
