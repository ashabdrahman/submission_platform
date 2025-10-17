<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    protected $fillable = [
        'bulk_id',
        'partner_id',
        'applicant_name',
        'applicant_email',
        'status',
        'remarks',
        'user_id',
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function bulkSubmission(): BelongsTo
    {
        return $this->belongsTo(BulkSubmission::class, 'bulk_id');
    }
}
