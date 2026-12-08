<?php

namespace App\Http\Controllers\Master;

use App\Exports\FittingSpecTemplateExport;
use App\Helper\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\Fitting\SaveFittingRequest;
use App\Http\Requests\Master\Fitting\SaveFittingSizeRequest;
use App\Http\Requests\Master\Fitting\SaveFittingSpecsRequest;
use App\Http\Requests\Master\Fitting\SaveFittingSymbolRequest;
use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingLog;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use App\Services\FittingMasterWriter;
use App\Services\FittingSpecImportParser;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Validation\ValidationException;

class FittingController extends Controller
{
    function index()
    {
        return view('master.fitting.fitting-index');
    }

    function getFittings(Request $request)
    {
        $query = MasterFitting::withCount([
            'symbolsRelation as symbol_count' => function ($q) {
                $q->where('status', 1);
            },
            'sizesRelation as size_count' => function ($q) {
                $q->where('status', 1);
            },
        ]);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        return response()->json(['data' => $query->orderBy('name')->get()]);
    }

    function getFittingDetail(Request $request)
    {
        $fitting = MasterFitting::with([
            'symbolsRelation' => function ($q) {
                $q->orderBy('order');
            },
            'sizesRelation' => function ($q) {
                // "63" harus muncul sebelum "110": urut angka depannya dulu,
                // baru alfabet untuk ukuran gabungan seperti "8 X 6"
                $q->orderByRaw('CAST(size AS UNSIGNED) ASC, size ASC');
            },
        ])->findOrFail($request->id);

        $specs = MasterFittingSpec::whereIn('size_id', $fitting->sizesRelation->pluck('id'))->get();

        return response()->json(['data' => $fitting, 'specs' => $specs]);
    }

    function saveFitting(Request $request, SaveFittingRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $attributes = [
            'code' => strtoupper(trim($request->code)),
            'name' => trim($request->name),
            'measurement_count' => (int) $request->measurement_count,
            'status' => (int) $request->status,
        ];

        $writer = new FittingMasterWriter();
        if ($request->id) {
            $fitting = MasterFitting::findOrFail($request->id);
            $writer->update($fitting, $attributes, [
                'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => $fitting->name,
            ]);
        } else {
            $fitting = new MasterFitting();
            // id jenis belum ada saat log pertama ditulis; dirapikan setelah tersimpan
            $writer->create($fitting, $attributes, [
                'fitting_id' => 0, 'target_type' => 'fitting', 'label' => $attributes['name'],
            ]);
            MasterFittingLog::where('fitting_id', 0)
                ->where('target_type', 'fitting')
                ->where('target_id', $fitting->id)
                ->update(['fitting_id' => $fitting->id]);
        }

        return ResponseFormatter::success(['id' => $fitting->id], 'Jenis fitting tersimpan');
    }

    function saveFittingSymbol(Request $request, SaveFittingSymbolRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $fitting = MasterFitting::findOrFail($request->fitting_id);
        $attributes = [
            'fitting_id' => $fitting->id,
            'symbol' => trim($request->symbol),
            'order' => (int) $request->order,
            'uom' => $request->uom ? trim($request->uom) : 'mm',
            'status' => (int) $request->status,
        ];
        $context = [
            'fitting_id' => $fitting->id,
            'target_type' => 'symbol',
            'label' => $fitting->name . ' > ' . $attributes['symbol'],
        ];

        $writer = new FittingMasterWriter();
        $symbol = $request->id ? MasterFittingSymbol::findOrFail($request->id) : new MasterFittingSymbol();
        $request->id ? $writer->update($symbol, $attributes, $context) : $writer->create($symbol, $attributes, $context);

        // simbol baru: siapkan baris spec kosong untuk semua ukuran jenis ini
        foreach ($fitting->sizesRelation as $size) {
            MasterFittingSpec::firstOrCreate(
                ['size_id' => $size->id, 'symbol_id' => $symbol->id],
                ['min' => null, 'toleransi' => null, 'max' => null, 'user_id' => auth()->user()->id]
            );
        }

        return ResponseFormatter::success(['id' => $symbol->id], 'Simbol tersimpan');
    }

    function saveFittingSize(Request $request, SaveFittingSizeRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $fitting = MasterFitting::findOrFail($request->fitting_id);
        $attributes = [
            'fitting_id' => $fitting->id,
            'size' => strtoupper(trim($request->size)),
            'status' => (int) $request->status,
        ];
        $context = [
            'fitting_id' => $fitting->id,
            'target_type' => 'size',
            'label' => $fitting->name . ' > ' . $attributes['size'],
        ];

        $writer = new FittingMasterWriter();
        $size = $request->id ? MasterFittingSize::findOrFail($request->id) : new MasterFittingSize();
        $request->id ? $writer->update($size, $attributes, $context) : $writer->create($size, $attributes, $context);

        foreach ($fitting->symbolsRelation as $symbol) {
            MasterFittingSpec::firstOrCreate(
                ['size_id' => $size->id, 'symbol_id' => $symbol->id],
                ['min' => null, 'toleransi' => null, 'max' => null, 'user_id' => auth()->user()->id]
            );
        }

        return ResponseFormatter::success(['id' => $size->id], 'Ukuran tersimpan');
    }

    function saveFittingSpecs(Request $request, SaveFittingSpecsRequest $saveRequest)
    {
        $this->guard();
        $saveRequest->validated();

        $size = MasterFittingSize::findOrFail($request->size_id);
        $fitting = MasterFitting::findOrFail($size->fitting_id);
        $writer = new FittingMasterWriter();

        foreach ($request->specs as $index => $row) {
            $symbol = MasterFittingSymbol::findOrFail($row['symbol_id']);
            $values = [
                'min' => FittingMasterWriter::normalizeDecimal($row['min'] ?? null, 'specs.' . $index . '.min'),
                'toleransi' => FittingMasterWriter::normalizeDecimal($row['toleransi'] ?? null, 'specs.' . $index . '.toleransi'),
                'max' => FittingMasterWriter::normalizeDecimal($row['max'] ?? null, 'specs.' . $index . '.max'),
            ];

            if ($values['min'] !== null && $values['max'] !== null && (float) $values['min'] > (float) $values['max']) {
                throw ValidationException::withMessages([
                    'specs.' . $index . '.min' => [$symbol->symbol . ': Min tidak boleh lebih besar dari Max.'],
                ]);
            }

            $spec = MasterFittingSpec::firstOrNew(['size_id' => $size->id, 'symbol_id' => $symbol->id]);
            $context = [
                'fitting_id' => $fitting->id,
                'target_type' => 'spec',
                'label' => $fitting->name . ' > ' . $size->size . ' > ' . $symbol->symbol,
            ];

            $spec->exists
                ? $writer->update($spec, $values, $context)
                : $writer->create($spec, $values + ['size_id' => $size->id, 'symbol_id' => $symbol->id], $context);
        }

        return ResponseFormatter::success(['size_id' => $size->id], 'Spesifikasi tersimpan');
    }

    function deleteFittingRecord(Request $request)
    {
        $this->guard();
        $request->validate([
            'target_type' => 'required|in:fitting,symbol,size',
            'id' => 'required|integer',
        ]);

        $writer = new FittingMasterWriter();

        if ($request->target_type === 'size') {
            $size = MasterFittingSize::findOrFail($request->id);
            $this->refuseWhenSpecFilled(MasterFittingSpec::where('size_id', $size->id));
            $fitting = MasterFitting::findOrFail($size->fitting_id);
            MasterFittingSpec::where('size_id', $size->id)->delete();
            $writer->delete($size, [
                'fitting_id' => $fitting->id, 'target_type' => 'size',
                'label' => $fitting->name . ' > ' . $size->size,
            ]);
        } elseif ($request->target_type === 'symbol') {
            $symbol = MasterFittingSymbol::findOrFail($request->id);
            $this->refuseWhenSpecFilled(MasterFittingSpec::where('symbol_id', $symbol->id));
            $fitting = MasterFitting::findOrFail($symbol->fitting_id);
            MasterFittingSpec::where('symbol_id', $symbol->id)->delete();
            $writer->delete($symbol, [
                'fitting_id' => $fitting->id, 'target_type' => 'symbol',
                'label' => $fitting->name . ' > ' . $symbol->symbol,
            ]);
        } else {
            $fitting = MasterFitting::findOrFail($request->id);
            $sizeIds = MasterFittingSize::where('fitting_id', $fitting->id)->pluck('id');
            $this->refuseWhenSpecFilled(MasterFittingSpec::whereIn('size_id', $sizeIds));
            MasterFittingSpec::whereIn('size_id', $sizeIds)->delete();
            MasterFittingSize::where('fitting_id', $fitting->id)->delete();
            MasterFittingSymbol::where('fitting_id', $fitting->id)->delete();
            $writer->delete($fitting, [
                'fitting_id' => $fitting->id, 'target_type' => 'fitting', 'label' => $fitting->name,
            ]);
        }

        return ResponseFormatter::success(null, 'Data dihapus');
    }

    function getFittingLogs(Request $request)
    {
        $query = MasterFittingLog::with('userRelation')->orderBy('id', 'desc');

        if ($request->fitting_id) {
            $query->where('fitting_id', $request->fitting_id);
        }
        if ($request->from && $request->to) {
            $query->whereBetween('created_at', [$request->from . ' 00:00:00', $request->to . ' 23:59:59']);
        }

        return response()->json(['data' => $query->limit(500)->get()]);
    }

    function previewFittingSpecImport(Request $request, FittingSpecImportParser $parser)
    {
        $this->guard();
        $request->validate(['upload_file' => 'required|mimes:xlsx,xls,csv,txt']);

        $parsed = $parser->parse($request->file('upload_file'));
        $changed = collect($parsed['rows'])->where('changed', true)->count();

        return ResponseFormatter::success([
            'valid' => count($parsed['rows']),
            'changed' => $changed,
            'unchanged' => count($parsed['rows']) - $changed,
            'issues' => $parsed['issues'],
            'preview' => collect($parsed['rows'])->take(50)->values(),
        ], 'Pratinjau import siap. Belum ada data yang disimpan.');
    }

    function importFittingSpec(Request $request, FittingSpecImportParser $parser)
    {
        $this->guard();
        $request->validate(['upload_file' => 'required|mimes:xlsx,xls,csv,txt']);

        $parsed = $parser->parse($request->file('upload_file'));
        $writer = new FittingMasterWriter();
        $applied = 0;

        foreach ($parsed['rows'] as $row) {
            if (!$row['changed']) {
                continue;
            }

            $values = ['min' => $row['min'], 'toleransi' => $row['toleransi'], 'max' => $row['max']];
            $context = [
                'fitting_id' => $row['fitting_id'],
                'target_type' => 'spec',
                'label' => $row['label'],
                'action' => 'import',
            ];

            $spec = MasterFittingSpec::firstOrNew([
                'size_id' => $row['size_id'], 'symbol_id' => $row['symbol_id'],
            ]);

            $spec->exists
                ? $writer->update($spec, $values, $context)
                : $writer->create($spec, $values + ['size_id' => $row['size_id'], 'symbol_id' => $row['symbol_id']], $context);

            $applied++;
        }

        return ResponseFormatter::success([
            'applied' => $applied,
            'skipped' => count($parsed['rows']) - $applied,
            'issues' => $parsed['issues'],
        ], $applied . ' baris spesifikasi diperbarui');
    }

    function downloadFittingSpecTemplate()
    {
        $this->guard();

        return Excel::download(new FittingSpecTemplateExport, 'template_spesifikasi_fitting_' . date('YmdHis') . '.xlsx');
    }

    function downloadFittingSpecTemplateCsv()
    {
        $this->guard();
        $fileName = 'template_spesifikasi_fitting_' . date('YmdHis') . '.csv';

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fputcsv($output, FittingSpecTemplateExport::formatHeadings());
            foreach (FittingSpecTemplateExport::formatRows() as $row) {
                fputcsv($output, $row);
            }
            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /**
     * Baris spec yang SUDAH berisi angka tidak boleh ikut terhapus diam-diam;
     * yang seperti itu cukup dinonaktifkan. Saat modul transaksi fitting ada
     * (Tahap 2), tambahkan juga pengecekan pemakaian di transaksi.
     */
    private function refuseWhenSpecFilled($specQuery): void
    {
        $filled = (clone $specQuery)->where(function ($q) {
            $q->whereNotNull('min')->orWhereNotNull('toleransi')->orWhereNotNull('max');
        })->exists();

        if ($filled) {
            throw ValidationException::withMessages([
                'id' => ['Spesifikasinya sudah terisi. Nonaktifkan saja, jangan dihapus.'],
            ]);
        }
    }

    private function guard(): void
    {
        if (!auth()->user()->canManageModule('view-master_fitting')) {
            abort(403, 'You are not allowed to manage this master data');
        }
    }
}
