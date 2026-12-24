<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecapReport extends Model
{

    protected $fillable = [
        'recap_division_id',
        'report_id',
    ];

    public function recapDivision(): BelongsTo
    {
        return $this->belongsTo(RecapDivision::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
