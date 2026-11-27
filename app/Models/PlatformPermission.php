<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformPermission extends Model
{
    protected $table = 'platform_permissions';

    protected $primaryKey = 'slug';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['slug', 'name', 'description'];
}
