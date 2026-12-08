<?php

namespace App\Models\Transaction\Inspection\Fitting;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FittingAttachment extends Model
{
    use HasFactory;

    protected $table = 'fitting_attachments';
    protected $guarded = [];

    /**
     * Daftar lampiran hampir selalu dibaca tanpa isinya; kolom content yang
     * base64 bisa megabyte-an, jadi jangan ikut ditarik kecuali diminta.
     */
    public function scopeWithoutContent(Builder $query): Builder
    {
        return $query->select([
            'id', 'owner_type', 'owner_key', 'kind', 'file_name',
            'mime_type', 'file_size', 'created_by', 'created_at', 'updated_at',
        ]);
    }
}
