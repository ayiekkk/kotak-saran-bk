<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecapDivision extends Model
{

    protected $fillable = [
        'recap_id',
        'division_id',
        'file_path',
    ];

    public function recap(): BelongsTo
    {
        return $this->belongsTo(Recap::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function recapReports(): HasMany
    {
        return $this->hasMany(RecapReport::class);
    }
}
