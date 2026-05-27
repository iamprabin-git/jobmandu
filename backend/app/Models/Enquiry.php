<?php

namespace App\Models;

use App\Enums\EnquiryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'name',
    'email',
    'phone',
    'subject',
    'message',
    'status',
    'admin_notes',
])]
class Enquiry extends Model
{
    protected function casts(): array
    {
        return [
            'status' => EnquiryStatus::class,
        ];
    }
}
