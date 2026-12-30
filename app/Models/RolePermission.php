<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    protected $table = 'role_permissions';

    protected $guarded = [];

    /**
     * The model does not use the updated_at timestamp.
     */
    public $timestamps = false;
}
