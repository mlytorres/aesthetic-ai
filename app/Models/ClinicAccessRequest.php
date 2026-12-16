<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicAccessRequest extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_PROVISIONED = 'provisioned';

    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'name',
        'clinic_name',
        'email',
        'website_url',
        'status',
    ];
}
