<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;

class TwoFactorCredential extends Model
{
    protected $fillable = ['user_id', 'secret', 'recovery_codes', 'confirmed_at', 'last_step'];

    protected $hidden = ['secret', 'recovery_codes'];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'recovery_codes' => 'encrypted:array',
            'confirmed_at' => 'datetime',
        ];
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }
}
