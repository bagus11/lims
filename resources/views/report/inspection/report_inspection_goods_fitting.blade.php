@php
    /**
     * Lembar inspeksi Fitting — meniru form QC "IR MATERIAL" (kode form
     * 01/QC/12.1999 Rev.00): identitas contoh, blok HASIL PENGUKURAN
     * bersimbol, keterangan, lampiran gambar, lalu penandatangan.
     *
     * Spesifikasi boleh kosong (data QC masih berupa PDF). Simbol tanpa spec
     * dicetak "-" pada baris SPEC dan nilainya tidak pernah ditandai.
     */
    $fmt = function ($value) {
        if ($value === null || $value === '') {
            return '-';
        }
        return rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
    };
@endphp
<!DOCTYPE html>
<html>
<head><title>Fitting Inspection Report</title></head>
<body>
    <h3 style="text-align:center;font-size:13px;margin-bottom:2px">INSPECTION REPORT</h3>
    <p style="text-align:center;font-size:10px;margin-top:0">FITTING</p>

    <table class="table" style="font-size:10px">
        <tr>
            <td>Tanggal : {{ \Carbon\Carbon::parse($detail->created_at)->format('d F Y') }}</td>
            <td>Shift : {{ $detail->shift }}</td>
            <td>No : {{ $detail->detail_inspection_code }}</td>
            <td>Lokasi : {{ $headers->locationRelation->name ?? '' }}</td>
        </tr>
    </table>

    @foreach ($entries as $entry)
        @php
            $symbols = $entry['symbols'];
            $sampleCount = count($symbols) ? count($symbols[0]['samples']) : 0;
        @endphp

        <table class="table" style="font-size:10px;margin-bottom:0">
            <tr>
                <td><b>{{ $entry['jenis'] }}{{ $entry['size'] ? ' — ' . $entry['size'] : '' }}</b></td>
                <td>Jumlah : {{ $entry['qty'] ?: '-' }}</td>
                <td>Standard : {{ $entry['standard'] ?: '-' }}</td>
                <td>No. PP : {{ $entry['no_pp'] ?: '-' }}</td>
            </tr>
            <tr>
                <td>Customer : {{ $entry['customer'] ?: '-' }}</td>
                <td>Inspector : {{ $entry['inspector'] ?: '-' }}</td>
                <td>Jam : {{ $entry['time'] ?: '-' }}</td>
                <td>Kode : {{ $entry['inspection_sub_detail'] }}</td>
            </tr>
        </table>

        <table class="table-stepper" style="margin-bottom:8px">
            <tr>
                <th style="width:14%">HASIL PENGUKURAN</th>
                @foreach ($symbols as $symbol)
                    <th style="text-align:center">{{ $symbol['symbol'] }}{{ $symbol['uom'] ? ' (' . $symbol['uom'] . ')' : '' }}</th>
                @endforeach
            </tr>
            <tr>
                <td>SPEC</td>
                @foreach ($symbols as $symbol)
                    <td style="text-align:center">
                        {{ $symbol['min'] !== null && $symbol['max'] !== null ? $fmt($symbol['min']) . ' - ' . $fmt($symbol['max']) : '-' }}
                    </td>
                @endforeach
            </tr>
            @for ($i = 0; $i < $sampleCount; $i++)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    @foreach ($symbols as $symbol)
                        @php $sample = $symbol['samples'][$i] ?? null; @endphp
                        <td style="text-align:center;{{ $sample && $sample['out_of_spec'] ? 'background-color:#fde2e2;font-weight:bold;' : '' }}">
                            {{ $sample ? $fmt($sample['value']) : '-' }}
                        </td>
                    @endforeach
                </tr>
            @endfor
        </table>

        @if ($entry['remark'])
            <p style="font-size:9px;margin-top:-4px">Keterangan : {{ $entry['remark'] }}</p>
        @endif

        @if (count($entry['images']))
            <p style="font-size:9px;margin-bottom:2px"><b>Lampiran</b></p>
            @foreach ($entry['images'] as $image)
                <img src="{{ $image['src'] }}" style="max-width:220px;max-height:160px;margin-right:8px;margin-bottom:8px">
            @endforeach
        @endif
    @endforeach

    <table class="table" id="approval_remark">
        <thead>
            <tr>
                @for ($i = 2; $i >= 0; $i--)
                    @php
                        $title = $i === 0 ? 'Karu Inspector' : ($i === 1 ? 'Kabag QC' : 'Factory Manager');
                    @endphp
                    <th>{{ $title }}</th>
                @endfor
                <th>Inspector</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                @for ($i = 2; $i >= 0; $i--)
                    @php
                        $signature = isset($set_approval[$i]) && $set_approval[$i]->status == 1 && isset($approval[$i]->userRelation->signature)
                            ? $approval[$i]->userRelation->signature
                            : '';
                    @endphp
                    <td style="text-align: center">
                        @if ($signature)
                            <img style="display:block; width:70px; height:50px;" src="{{ $signature }}" />
                        @endif
                        <p>{{ $approval[$i]->userRelation->name ?? '' }}</p>
                    </td>
                @endfor
                <td style="text-align: center">
                    @if ($inspectorSignature)
                        <img style="display:block; width:70px; height:50px;" src="{{ $inspectorSignature }}" />
                    @endif
                    <p>{{ $inspectorName ?: '' }}</p>
                </td>
            </tr>
        </tbody>
    </table>

    <p style="font-size:8px">01/QC/12.1999 Rev.00</p>
</body>
</html>

<style>
    .table-stepper {
        font-family: Arial, Helvetica, sans-serif;
        border-collapse: collapse;
        border-spacing: 0;
        font-size: 9px;
        width: 100% !important;
        border: 1px solid #ddd;
    }
    .table-stepper th {
        border: 1px solid #ddd;
        padding-top: 5px;
        padding-bottom: 5px;
        font-size: 9px;
        text-align: center;
        background-color: #26577C;
        color: white;
    }
    .table-stepper td {
        border: 1px solid #ddd;
        padding: 4px;
    }
    p { font-size: 9px !important; }
    .table {
        font-family: Arial, Helvetica, sans-serif;
        border-collapse: collapse;
        width: 100% !important;
        font-size: 12px;
    }
    .table th, .table td { border: none; padding: 6px; }
    .table th {
        padding-top: 4px;
        padding-bottom: 4px;
        font-size: 9px !important;
        text-align: center;
        color: black;
    }
</style>
