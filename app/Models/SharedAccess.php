<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SharedAccess extends Model
{
    const UPDATED_AT = null;
    protected $table = 'shared_access';

    protected $fillable = ['owner_id', 'granted_to'];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function grantedTo()
    {
        return $this->belongsTo(User::class, 'granted_to');
    }
}
