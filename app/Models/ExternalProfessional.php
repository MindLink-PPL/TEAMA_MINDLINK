<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExternalProfessional extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'specialization',
        'email',
        'phone',
        'clinic_address',
        'notes',
    ];

    public function referrals()
    {
        return $this->hasMany(Referral::class);
    }
}
