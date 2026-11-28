<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['recipient', 'subject', 'notification', 'status'];
}
