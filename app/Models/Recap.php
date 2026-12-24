<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recap extends Model
{
    protected $fillable = [
        'user_id',
        'period_start',
        'period_end',
        'exported_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'exported_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recapDivisions(): HasMany
    {
        return $this->hasMany(RecapDivision::class);
    }
}
