<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BulkSubmission extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'submission_ref',
        'payload',
    ];
}
