@php use App\Helper\BetsSpec; @endphp
<!DOCTYPE html>
<html>
<head><title>Bell End / TS End Inspection Sheet</title></head>
<body>
    <h3 style="text-align:center;font-size:13px">BELL END / TS END INSPECTION SHEET</h3>
    <table class="table" style="font-size:10px">
        <tr>
            <td>Date of Inspection : {{ \Carbon\Carbon::parse($detail->created_at)->format('d F Y') }}</td>
            <td>Shift : {{ $detail->shift }}</td>
            <td>No : {{ $detail->detail_inspection_code }}</td>
            <td>Location : {{ $headers->locationRelation->name ?? '' }}</td>
        </tr>
    </table>

    @foreach ([['BELL END', $be], ['TS END', $ts]] as [$blockTitle, $entries])
        @if (count($entries))
            <h4 style="font-size:11px;margin-bottom:2px">{{ $blockTitle }}</h4>
            @foreach ($entries->chunk(4) as $chunk)
                <table class="table-stepper" style="margin-bottom:8px">
                    <tr>
                        <th style="width:16%">{{ $blockTitle }} SIZE PIPE</th>
                        @foreach ($chunk as $entry)
                            <th colspan="3">{{ trim(($entry->productRelation->seri ?? '') . ' Ø ' . ($entry->productRelation->ukuran ?? '')) }}<br>
                                <small>{{ $entry->productRelation->marking ?? '' }}</small></th>
                        @endforeach
                    </tr>
                    <tr>
                        <td>NO MACHINE</td>
                        @foreach ($chunk as $entry)
                            <td colspan="3" style="text-align:center">{{ $entry->machineRelation->no_machine ?? '' }}</td>
                        @endforeach
                    </tr>
                    @foreach (BetsSpec::paramLabels((int) $chunk->first()->type) as $param => $label)
                        <tr>
                            <td rowspan="{{ $param === 'p3' ? 2 : 3 }}">{{ $label }}</td>
                            @foreach ($chunk as $entry)
                                <td colspan="3" style="text-align:center">SPEC:
                                    {{ $entry->{$param . '_min'} !== null ? $entry->{$param . '_min'} . ' - ' . $entry->{$param . '_max'} : '-' }}</td>
                            @endforeach
                        </tr>
                        @foreach ($param === 'p3' ? [['']] : [['_r1_', '1 (mm)'], ['_r2_', '2 (mm)']] as $rowDef)
                            <tr>
                                @foreach ($chunk as $entry)
                                    @for ($i = 1; $i <= 3; $i++)
                                        @php
                                            $field = $param === 'p3' ? 'p3_' . $i : $param . $rowDef[0] . $i;
                                            $value = $entry->{$field};
                                            $out = BetsSpec::isOutOfSpec($entry->{$param . '_min'}, $entry->{$param . '_max'}, $value);
                                        @endphp
                                        <td style="text-align:center;{{ $out ? 'color:#dc3545;font-weight:bold;' : '' }}">{{ $value ?? '-' }}</td>
                                    @endfor
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                    <tr>
                        <td>LENGTH OF PIPE (meter)</td>
                        @foreach ($chunk as $entry)
                            <td colspan="3" style="text-align:center">{{ $entry->length_of_pipe ?? '-' }}</td>
                        @endforeach
                    </tr>
                </table>
            @endforeach
            <b class="remark">Remark :</b>
            <ul class="a">
                @foreach ($entries as $entry)
                    @if ($entry->remark)
                        <li>{{ $entry->machineRelation->no_machine ?? '' }} : {{ $entry->remark }}</li>
                    @endif
                @endforeach
            </ul>
        @endif
    @endforeach

    <table class="table" id="approval_remark">
        <thead>
            <tr>

                @for ($i = 3 - 1; $i >= 0; $i--)
                    @php
                        $title = '';
                        switch ($i) {
                            case 0:
                            $title = "Karu Inspector";
                            break;

                            case 1:
                            $title = "Kabag QC";
                            break;

                            case 2:
                            $title = "Factory Manager";
                            break;

                            default:
                                $title = "Approver " . ($i + 1); // Fallback title for additional columns if needed
                                break;
                        }
                    @endphp
                    <th>{{ $title }}</th>
                    @endfor
                    <th>Inspector</th>

            </tr>
        </thead>
        <tbody>
            <tr>

            @for ($i = 3 - 1; $i >= 0; $i--)
                @php
                    $signature = isset($set_approval[$i]) && $set_approval[$i]->status == 1 && isset($approval[$i]->userRelation->signature)
                        ? $approval[$i]->userRelation->signature
                        : '';
                @endphp
                <td style="text-align: center">
                    @if ($signature)
                        <img style='display:block; width:70px; height:50px;' id='base64image' src='{{$signature}}' />
                    @endif
                    <p>
                        {{$approval[$i]->userRelation->name ?? ''}}
                    </p>
                </td>
            @endfor
            <td style="text-align: center">
                @if (($be->first() ?? $ts->first())->inspectorRelation)
                <img style='display:block; width:70px; height:50px;' id='base64image' src='{{($be->first() ?? $ts->first())->inspectorRelation->signature}}' />
                <p>
                    {{($be->first() ?? $ts->first())->inspectorRelation->name}}
                </p>
                @else
                <img style='display:block; width:70px; height:50px;' id='base64image' src='' />
                @endif
            </td>
            </tr>
        </tbody>
    </table>

</body>
</html>
<style>
    .remark{
        font-size: 10px !important;
    }
    ul.a {
    list-style-type: circle;
    font-size: 9px !important;
    }
    ul.a li{
        margin-bottom: 5px !important;
    }

    .table-stepper{
      font-family: Arial, Helvetica, sans-serif;
      border-collapse: collapse;
      border-spacing: 0;
      font-size: 9px;
      width: 100% !important;
      border: 1px solid #ddd;

}
  .table-stepper tr:nth-child(even){background-color: #f2f2f2;}

  .table-stepper tr:hover {background-color: #ddd;}

  .table-stepper th {
      border: 1px solid #ddd;
      padding-top: 5px;
      padding-bottom: 5px;
      font-size: 9px;
      text-align: center;
      background-color: #26577C;
      color: white;
      overflow-x:auto !important;
  }
  .table-stepper td, .datatable-stepper th {
      border: 1px solid #ddd;
      padding: 4px;

  }
  table tr:last-child {
      font-weight: bold;
  }
  p{
    font-size: 9px !important;
  }

.table {
    font-family: Arial, Helvetica, sans-serif;
    border-collapse: collapse;
    width: 100% !important;
    font-size: 12px;
}

.table th, .table td {
    border: none; /* Remove borders from cells */
    padding: 12px;
}

/* .table tr:nth-child(even) {
    background-color: #f2f2f2;
} */

.table th {
    padding-top: 4px;
    padding-bottom: 4px;
    font-size: 9px !important;
    text-align: left;
    color: black;
}
#approver-remark-wrapper {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background-color: white;
            padding-top: 5px;
        }
        #approval_remark th {
            padding-top: 4px;
            padding-bottom: 4px;
            font-size: 9px !important;
            text-align: center;
            color: black;
            /* border-top: 1px solid #ddd; */
        }

</style>
