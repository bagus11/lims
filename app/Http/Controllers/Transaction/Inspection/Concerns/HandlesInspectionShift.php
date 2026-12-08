<?php

namespace App\Http\Controllers\Transaction\Inspection\Concerns;

use App\Helper\ResponseFormatter;
use App\Models\Transaction\Inspection\ApprovalHistory;
use App\Models\Transaction\Inspection\InspectionGoodsDetail;
use App\Models\Transaction\Insspection\InspectionGood;
use NumConvert;

/**
 * Pemeriksaan akses & penguncian shift Inspection Goods, dipakai bersama oleh
 * modul pipa/BE-TS (GoodsController) dan fitting (GoodsFittingController).
 * Sebelumnya metode-metode ini disalin di tiap controller.
 */
trait HandlesInspectionShift
{
    /**
     * Akses lokasi menurut scope role: all=semua, location=lokasinya sendiri,
     * own=tidak berbasis lokasi (akses lewat kepemilikan record, lihat canView*).
     */
    protected function canAccessLocation($locationId): bool
    {
        $scope = auth()->user()->transactionScope();
        if ($scope === 'all') {
            return true;
        }
        if ($scope === 'location') {
            return (string) $locationId === (string) auth()->user()->kode_kantor;
        }

        return false;
    }

    /**
     * Akses baca per-shift: lokasi sendiri/GM, pembuat record (own), atau
     * approver yang pernah ditugaskan pada shift tersebut.
     */
    protected function canViewShift($detailInspectionCode): bool
    {
        $detail = InspectionGoodsDetail::where('detail_inspection_code', $detailInspectionCode)->first();
        if (!$detail) {
            return true; // biarkan handler menangani not-found sendiri
        }
        $header = InspectionGood::where('inspection_code', $detail->inspection_code)->first();
        if ($header && ($this->canAccessLocation($header->location_id) || (int) $header->user_id === (int) auth()->user()->id)) {
            return true;
        }

        return ApprovalHistory::where('transaction_code', $detailInspectionCode)
            ->where('inspection_type', 3)
            ->where('user_id', auth()->user()->id)
            ->exists();
    }

    protected function forbiddenResponse()
    {
        return ResponseFormatter::error(null, 'You are not allowed to access this transaction', 403);
    }

    /**
     * Kode berjalan {seq}/{PREFIX}/{bulan romawi}/{tahun 2 digit}; reset tiap
     * bulan/tahun; parsing format lama diguard supaya tidak meledak.
     */
    protected function nextSequentialCode($lastCode, string $prefix): string
    {
        $month = NumConvert::roman((int) date('m'));
        $year = date('y');
        $sequence = 1;
        if ($lastCode) {
            $parts = explode('/', $lastCode);
            if (count($parts) >= 4 && is_numeric($parts[0]) && $parts[2] === $month && $parts[3] === (string) $year) {
                $sequence = ((int) $parts[0]) + 1;
            }
        }

        return $sequence . '/' . $prefix . '/' . $month . '/' . $year;
    }

    protected function rejectIfShiftLocked($detailInspectionCode)
    {
        $shift = InspectionGoodsDetail::where('detail_inspection_code', $detailInspectionCode)->first();
        if (!$shift) {
            return null;
        }
        $header = InspectionGood::where('inspection_code', $shift->inspection_code)->first();
        if ($header && !$this->canAccessLocation($header->location_id)) {
            return $this->forbiddenResponse();
        }
        if ((int) $shift->lock === 1) {
            return ResponseFormatter::error(null, 'This shift is locked and cannot be modified', 400);
        }
        if ((int) $shift->status === 2) {
            return ResponseFormatter::error(null, 'This shift is completed and cannot be modified', 400);
        }

        return null;
    }
}
