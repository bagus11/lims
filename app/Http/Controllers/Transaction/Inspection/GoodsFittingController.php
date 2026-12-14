<?php

namespace App\Http\Controllers\Transaction\Inspection;

use App\Helper\BetsSpec;
use App\Helper\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Transaction\Inspection\Concerns\HandlesInspectionShift;
use App\Http\Requests\Transaction\Inspection\Fitting\StoreFittingEntryRequest;
use App\Http\Requests\Transaction\Inspection\Fitting\UpdateFittingEntryRequest;
use App\Models\Master\MasterFitting;
use App\Models\Master\MasterFittingSize;
use App\Models\Master\MasterFittingSpec;
use App\Models\Master\MasterFittingSymbol;
use App\Models\Transaction\Inspection\Fitting\FittingAttachment;
use App\Models\Transaction\Inspection\Fitting\InspectionGoodsFitting;
use App\Models\Transaction\Inspection\Fitting\InspectionGoodsFittingLog;
use App\Models\Transaction\Inspection\Fitting\InspectionGoodsFittingValue;
use App\Models\Setting\Approval\ApprovalDetail;
use App\Models\Setting\Approval\ApprovalHeader;
use App\Models\Transaction\Inspection\ApprovalHistory;
use App\Models\Transaction\Inspection\InspectionGoodsDetail;
use App\Models\Transaction\Insspection\InspectionGood;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use \Mpdf\Mpdf as PDF;

/**
 * Inspeksi Fitting — tipe inspeksi ke-4 di modul Inspection Goods.
 *
 * Kolom pengukuran mengikuti simbol dimensi jenis fitting di master
 * (D, L, Z, t, ...). Spesifikasi master BOLEH kosong: data QC masih berupa
 * PDF, jadi entry tetap bisa dicatat dan nilainya hanya dinilai otomatis
 * untuk simbol yang spec-nya sudah diisi.
 *
 * Dipisah dari GoodsController yang sudah 50 KB lebih.
 */
class GoodsFittingController extends Controller
{
    use HandlesInspectionShift;

    const MAX_ATTACHMENT_BYTES = 5 * 1024 * 1024;

    /**
     * Pilihan untuk form entry: jenis aktif beserta simbol & ukurannya.
     * Ukuran TIDAK disaring berdasarkan kelengkapan spec.
     */
    function getFittingFormOptions()
    {
        $fittings = MasterFitting::with([
            'symbolsRelation' => function ($query) {
                $query->where('status', 1)->orderBy('order');
            },
            'sizesRelation' => function ($query) {
                $query->where('status', 1)->orderByRaw('CAST(size AS UNSIGNED) ASC, size ASC');
            },
        ])->where('status', 1)->orderBy('name')->get();

        return response()->json(['data' => $fittings]);
    }

    function addInspectionGoodsFitting(Request $request, StoreFittingEntryRequest $storeRequest)
    {
        $storeRequest->validated();

        $detail = InspectionGoodsDetail::where('detail_inspection_code', $request->detail_inspection_code_id)->first();
        if (!$detail) {
            return ResponseFormatter::error(null, 'Inspection shift transaction not found', 404);
        }
        if ($guard = $this->rejectIfShiftLocked($detail->detail_inspection_code)) {
            return $guard;
        }

        $fitting = MasterFitting::findOrFail($request->fitting_id);
        $size = $request->size_id ? MasterFittingSize::find($request->size_id) : null;
        if ($size && (int) $size->fitting_id !== (int) $fitting->id) {
            return ResponseFormatter::error(null, 'Ukuran tidak cocok dengan jenis fitting yang dipilih', 400);
        }

        $symbols = MasterFittingSymbol::where('fitting_id', $fitting->id)->where('status', 1)->get()->keyBy('id');
        $specs = $size
            ? MasterFittingSpec::where('size_id', $size->id)->get()->keyBy('symbol_id')
            : collect();

        $entry = null;
        DB::transaction(function () use (&$entry, $request, $detail, $fitting, $size, $symbols, $specs) {
            $last = InspectionGoodsFitting::orderBy('id', 'desc')->lockForUpdate()->first();

            $entry = InspectionGoodsFitting::create([
                'inspection_header' => $detail->inspection_code,
                'inspection_detail' => $detail->detail_inspection_code,
                'inspection_sub_detail' => $this->nextSequentialCode($last ? $last->inspection_sub_detail : null, 'FTG'),
                'shift' => $detail->shift,
                'fitting_id' => $fitting->id,
                'size_id' => $size ? $size->id : null,
                'jenis_snapshot' => $fitting->name,
                'size_snapshot' => $size ? $size->size : ($request->size_text ? strtoupper(trim($request->size_text)) : null),
                'qty' => $request->qty,
                'standard' => $request->standard,
                'no_pp' => $request->no_pp,
                'customer' => $request->customer,
                'inspector' => $request->inspector,
                'time' => $request->time,
                'machine_id' => $request->machine_id,
                'remark' => $request->remark,
                'status' => 0,
                'user_id' => auth()->user()->id,
            ]);

            $this->writeValues($entry, $request->values, $symbols, $specs);

            InspectionGoodsFittingLog::create([
                'inspection_sub_detail' => $entry->inspection_sub_detail,
                'inspection_detail' => $entry->inspection_detail,
                'jenis_snapshot' => $entry->jenis_snapshot,
                'size_snapshot' => $entry->size_snapshot,
                'payload' => json_encode($this->entryPayload($entry)),
                'reason' => 'created by system',
                'creator' => auth()->user()->id,
            ]);

            InspectionGood::where('inspection_code', $detail->inspection_code)
                ->where('status', '<', 1)->update(['status' => 1]);
            InspectionGoodsDetail::where('detail_inspection_code', $detail->detail_inspection_code)
                ->update(['length' => 1]);
        });

        return ResponseFormatter::success(
            ['inspection_sub_detail' => $entry->inspection_sub_detail],
            'Entry inspeksi fitting tersimpan'
        );
    }

    function getInspectionGoodsFittings(Request $request)
    {
        if (!$this->canViewShift($request->inspection_detail)) {
            return $this->forbiddenResponse();
        }

        $entries = InspectionGoodsFitting::with(['valuesRelation', 'inspectorRelation', 'userRelation'])
            ->where('inspection_detail', $request->inspection_detail)
            ->orderBy('id')
            ->get();

        $attachments = FittingAttachment::withoutContent()
            ->where('owner_type', 'entry')
            ->whereIn('owner_key', $entries->pluck('inspection_sub_detail'))
            ->get()
            ->groupBy('owner_key');

        $logs = InspectionGoodsFittingLog::with('creatorRelation')
            ->whereIn('inspection_sub_detail', $entries->pluck('inspection_sub_detail'))
            ->orderBy('id', 'desc')
            ->get()
            ->groupBy('inspection_sub_detail');

        return response()->json([
            'data' => $entries->map(function ($entry) use ($attachments) {
                return $this->entryPayload($entry) + [
                    'attachments' => $attachments->get($entry->inspection_sub_detail, collect())->values(),
                ];
            }),
            'logs' => $logs,
        ]);
    }

    function updateInspectionGoodsFitting(Request $request, UpdateFittingEntryRequest $updateRequest)
    {
        $updateRequest->validated();

        $entry = InspectionGoodsFitting::where('inspection_sub_detail', $request->inspection_sub_detail)->first();
        if (!$entry) {
            return ResponseFormatter::error(null, 'Entry fitting tidak ditemukan', 404);
        }
        if ($guard = $this->rejectIfShiftLocked($entry->inspection_detail)) {
            return $guard;
        }

        $symbols = MasterFittingSymbol::where('fitting_id', $entry->fitting_id)->get()->keyBy('id');
        $specs = $entry->size_id
            ? MasterFittingSpec::where('size_id', $entry->size_id)->get()->keyBy('symbol_id')
            : collect();

        DB::transaction(function () use ($entry, $request, $symbols, $specs) {
            // log menyimpan kondisi SEBELUM diubah, beserta alasannya
            InspectionGoodsFittingLog::create([
                'inspection_sub_detail' => $entry->inspection_sub_detail,
                'inspection_detail' => $entry->inspection_detail,
                'jenis_snapshot' => $entry->jenis_snapshot,
                'size_snapshot' => $entry->size_snapshot,
                'payload' => json_encode($this->entryPayload($entry->fresh('valuesRelation'))),
                'reason' => trim($request->reason),
                'creator' => auth()->user()->id,
            ]);

            $entry->update([
                'qty' => $request->qty,
                'standard' => $request->standard,
                'no_pp' => $request->no_pp,
                'customer' => $request->customer,
                'inspector' => $request->inspector,
                'time' => $request->time,
                'remark' => $request->remark,
            ]);

            InspectionGoodsFittingValue::where('fitting_entry_id', $entry->id)->delete();
            $this->writeValues($entry, $request->values, $symbols, $specs);
        });

        return ResponseFormatter::success(
            ['inspection_sub_detail' => $entry->inspection_sub_detail],
            'Entry inspeksi fitting diperbarui'
        );
    }

    /* ---------- lampiran gambar ---------- */

    function uploadFittingAttachment(Request $request)
    {
        $request->validate([
            'owner_type' => 'required|in:entry,fitting',
            'owner_key' => 'required|string|max:100',
            'kind' => 'required|in:drawing,photo',
            'attachment' => 'required|file|mimes:png,jpg,jpeg,gif,webp|max:5120',
        ]);

        $file = $request->file('attachment');
        // mimes: menilai dari ekstensi; tipe asli dicek supaya berkas yang
        // sekadar diganti ekstensinya tidak lolos
        if (!in_array($file->getMimeType(), $this->allowedMimes(), true)) {
            return ResponseFormatter::error(null, 'Lampiran harus berupa gambar (png, jpg, gif, webp)', 422);
        }
        if ($file->getSize() > self::MAX_ATTACHMENT_BYTES) {
            return ResponseFormatter::error(null, 'Ukuran lampiran melebihi 5 MB', 422);
        }

        if ($request->owner_type === 'entry') {
            $entry = InspectionGoodsFitting::where('inspection_sub_detail', $request->owner_key)->first();
            if (!$entry) {
                return ResponseFormatter::error(null, 'Entry fitting tidak ditemukan', 404);
            }
            if ($guard = $this->rejectIfShiftLocked($entry->inspection_detail)) {
                return $guard;
            }
        }

        $attachment = FittingAttachment::create([
            'owner_type' => $request->owner_type,
            'owner_key' => $request->owner_key,
            'kind' => $request->kind,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'content' => base64_encode(file_get_contents($file->getRealPath())),
            'created_by' => auth()->user()->id,
        ]);

        return ResponseFormatter::success(
            ['id' => $attachment->id, 'file_name' => $attachment->file_name],
            'Lampiran tersimpan'
        );
    }

    function getFittingAttachments(Request $request)
    {
        $request->validate([
            'owner_type' => 'required|in:entry,fitting',
            'owner_key' => 'required|string|max:100',
        ]);

        return response()->json([
            'data' => FittingAttachment::withoutContent()
                ->where('owner_type', $request->owner_type)
                ->where('owner_key', $request->owner_key)
                ->orderBy('id')
                ->get(),
        ]);
    }

    function showFittingAttachment($id)
    {
        $attachment = FittingAttachment::find($id);
        if (!$attachment) {
            abort(404, 'Lampiran tidak ditemukan');
        }

        $binary = base64_decode($attachment->content, true);
        if ($binary === false) {
            abort(500, 'Isi lampiran rusak');
        }

        return response($binary, 200, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="' . $attachment->file_name . '"',
        ]);
    }

    function deleteFittingAttachment(Request $request)
    {
        $attachment = FittingAttachment::find($request->id);
        if (!$attachment) {
            return ResponseFormatter::error(null, 'Lampiran tidak ditemukan', 404);
        }

        if ($attachment->owner_type === 'entry') {
            $entry = InspectionGoodsFitting::where('inspection_sub_detail', $attachment->owner_key)->first();
            if ($entry && ($guard = $this->rejectIfShiftLocked($entry->inspection_detail))) {
                return $guard;
            }
        }

        $attachment->delete();

        return ResponseFormatter::success(null, 'Lampiran dihapus');
    }

    /**
     * Lembar inspeksi fitting per shift (PDF), meniru form QC IR MATERIAL.
     * Lampiran gambar ikut dicetak sebagai data URI supaya tidak perlu
     * berkas di disk.
     */
    function exportInspectionGoodFitting($x)
    {
        [$detailCode, $detail, $headers, $rows, $entries, $approval, $setApproval] = $this->shiftReportData($x);

        $firstInspector = optional($rows->first())->inspectorRelation;

        $cetak = view('report.inspection.report_inspection_goods_fitting', [
            'headers' => $headers,
            'detail' => $detail,
            'entries' => $entries,
            'approval' => $approval,
            'set_approval' => $setApproval,
            'inspectorName' => $firstInspector->name ?? '',
            'inspectorSignature' => $firstInspector->signature ?? '',
        ])->render();

        $logo = '<img src="' . public_path('icon.png') . '" width="70px" style="float: right;"/>';
        $pdfHeader = '<table width="100%"><tr><td style="padding-left:10px;">
            <span style="font-size: 16px; font-weight: bold;"> PT PRALON</span><br>
            <span style="font-size:9px;">Synergy Building #08-08 Tangerang 15143 - Indonesia +62 21 304 38808</span>
            </td><td style="width:33%"></td><td style="width: 50px; text-align:right;">' . $logo . '</td></tr></table><hr>';
        $pdfFooter = '<hr><table width="100%" style="font-size: 8px;margin-top:-5px"><tr>
            <td width="60%" align="left"><b>Disclaimer</b><br>this document is strictly private, confidential and personal to recipients and should not be copied, distributed or reproduced in whole or in part, not passed to any third party.</td>
            <td width="30%" align="center">01/QC/12.1999 Rev.00</td>
            <td width="10%" style="text-align: right;"> {PAGENO}</td></tr></table>';

        // tempDir wajib ke storage: vendor/ milik root di container
        $mpdf = new PDF(['tempDir' => storage_path('app/mpdf')]);
        $mpdf->SetHTMLHeader($pdfHeader);
        $mpdf->SetHTMLFooter($pdfFooter);
        $mpdf->AddPage('P', '', '', '', '', 8, 8, 18, 18, 2, 0);
        $mpdf->WriteHTML($cetak);

        // Endpoint lama menulis PDF langsung ke output lalu membersihkan
        // seluruh buffer; di sini PDF dikembalikan sebagai respons biasa —
        // lebih bersih dan bisa diuji tanpa isi bocor ke keluaran test.
        $fileName = 'LIMS_Inspection_Fitting_' . str_replace('/', '_', $detailCode) . '_' . date('Ymd_Hi') . '.pdf';

        return response($mpdf->Output($fileName, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Lembar inspeksi fitting per shift (Excel) — padanan dari report PDF,
     * dibangun cell-per-cell lewat NativeReportExport. Dipakai tombol "Excel"
     * di modal report saat isi shift seluruhnya fitting.
     */
    function exportInspectionGoodFittingExcel($x)
    {
        [$detailCode, $detail, $headers, , $entries, $approval, $setApproval] = $this->shiftReportData($x);

        $fileName = 'LIMS_Inspection_Fitting_' . str_replace('/', '_', $detailCode) . '_' . date('Ymd_Hi') . '.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\Transaction\Inspection\InspectionGoodsFittingSheetExport(
                $entries, $detail, $headers, $approval, $setApproval
            ),
            $fileName
        );
    }

    /* ---------- internal ---------- */

    /**
     * Satu pintu pengambilan data report per shift, dipakai bersama oleh
     * endpoint PDF dan Excel: penjagaan akses, entry beserta nilainya,
     * lampiran gambar, dan chain approval untuk baris tanda tangan.
     *
     * @return array{0:string,1:mixed,2:mixed,3:mixed,4:mixed,5:mixed,6:mixed}
     */
    private function shiftReportData($x): array
    {
        $detailCode = str_replace('_', '/', $x);
        $detail = InspectionGoodsDetail::where('detail_inspection_code', $detailCode)->first();
        if (!$detail) {
            abort(404, 'Inspection shift transaction not found');
        }
        if (!$this->canViewShift($detailCode)) {
            abort(403, 'You are not allowed to access this transaction');
        }

        $headers = InspectionGood::with(['locationRelation'])->where('inspection_code', $detail->inspection_code)->first();
        $rows = InspectionGoodsFitting::with(['valuesRelation', 'inspectorRelation', 'userRelation'])
            ->where('inspection_detail', $detailCode)->orderBy('id')->get();
        if ($rows->isEmpty()) {
            abort(404, 'Tidak ada entry fitting pada shift ini');
        }

        $images = FittingAttachment::where('owner_type', 'entry')
            ->whereIn('owner_key', $rows->pluck('inspection_sub_detail'))
            ->get()
            ->groupBy('owner_key');

        // PDF memakai 'src' (data URI), Excel memakai 'content' mentah karena
        // Drawing butuh berkas nyata — keduanya dibawa sekaligus.
        $entries = $rows->map(function ($row) use ($images) {
            return $this->entryPayload($row) + [
                'images' => $images->get($row->inspection_sub_detail, collect())->map(function ($file) {
                    return [
                        'src' => 'data:' . $file->mime_type . ';base64,' . $file->content,
                        'file_name' => $file->file_name,
                        'mime_type' => $file->mime_type,
                        'content' => $file->content,
                    ];
                })->values()->all(),
            ];
        })->values();

        $checkApproval = ApprovalHistory::where('transaction_code', $detailCode)->first();
        $setApproval = ApprovalHistory::where('transaction_code', $detailCode)->get();
        $approval = '';
        if ($checkApproval !== null) {
            $approvalHeader = ApprovalHeader::where([
                'inspection_type' => 3, 'type' => 1,
                'shift' => $detail->shift, 'location' => $headers->location_id,
            ])->first();
            if ($approvalHeader) {
                $approval = ApprovalDetail::with(['userRelation'])->where('approval_code', $approvalHeader->approval_code)->get();
            }
        }

        return [$detailCode, $detail, $headers, $rows, $entries, $approval, $setApproval];
    }

    private function allowedMimes(): array
    {
        return ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
    }

    /**
     * Tulis nilai pengukuran beserta snapshot simbol & spec-nya. Spec yang
     * belum diisi di master disimpan null — entry tetap sah, hanya tidak
     * dinilai otomatis.
     */
    private function writeValues(InspectionGoodsFitting $entry, array $values, $symbols, $specs): void
    {
        foreach ($values as $row) {
            $symbol = $symbols->get((int) $row['symbol_id']);
            if (!$symbol) {
                continue;
            }
            $spec = $specs->get($symbol->id);

            InspectionGoodsFittingValue::create([
                'fitting_entry_id' => $entry->id,
                'symbol_id' => $symbol->id,
                'symbol_snapshot' => $symbol->symbol,
                'order_snapshot' => $symbol->order,
                'uom_snapshot' => $symbol->uom,
                'min_snapshot' => $spec ? $spec->min : null,
                'toleransi_snapshot' => $spec ? $spec->toleransi : null,
                'max_snapshot' => $spec ? $spec->max : null,
                'sample_no' => (int) $row['sample_no'],
                'value' => $row['value'] === '' ? null : $row['value'],
            ]);
        }
    }

    /**
     * Bentuk entry untuk JSON & log: nilai dikelompokkan per simbol, lengkap
     * dengan penanda di luar spesifikasi (null bila spec belum diisi).
     */
    private function entryPayload(InspectionGoodsFitting $entry): array
    {
        $values = $entry->relationLoaded('valuesRelation')
            ? $entry->valuesRelation
            : $entry->valuesRelation()->get();

        $grouped = $values->sortBy('order_snapshot')->groupBy('symbol_id')->map(function ($rows) {
            $first = $rows->first();

            return [
                'symbol_id' => $first->symbol_id,
                'symbol' => $first->symbol_snapshot,
                'order' => $first->order_snapshot,
                'uom' => $first->uom_snapshot,
                'min' => $first->min_snapshot,
                'toleransi' => $first->toleransi_snapshot,
                'max' => $first->max_snapshot,
                'samples' => $rows->sortBy('sample_no')->values()->map(function ($row) {
                    return [
                        'sample_no' => $row->sample_no,
                        'value' => $row->value,
                        'out_of_spec' => BetsSpec::isOutOfSpec($row->min_snapshot, $row->max_snapshot, $row->value),
                    ];
                })->all(),
            ];
        })->sortBy('order')->values();

        return [
            'id' => $entry->id,
            'inspection_sub_detail' => $entry->inspection_sub_detail,
            'inspection_detail' => $entry->inspection_detail,
            'shift' => $entry->shift,
            'fitting_id' => $entry->fitting_id,
            'jenis' => $entry->jenis_snapshot,
            'size' => $entry->size_snapshot,
            'qty' => $entry->qty,
            'standard' => $entry->standard,
            'no_pp' => $entry->no_pp,
            'customer' => $entry->customer,
            'inspector' => optional($entry->inspectorRelation)->name,
            'inspector_id' => $entry->inspector,
            'time' => $entry->time,
            'remark' => $entry->remark,
            'created_by' => optional($entry->userRelation)->name,
            'created_at' => (string) $entry->created_at,
            'symbols' => $grouped,
        ];
    }
}
