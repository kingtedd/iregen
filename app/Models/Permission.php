<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Permission extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'description',
        'resource',
    ];

    // Relationships
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_has_permissions');
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class);
    }
}
