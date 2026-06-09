<?php

namespace App\Models;

use CodeIgniter\Model;

class RolePermissionModel extends Model
{
    protected $table = 'role_has_permissions';
    protected $primaryKey = 'role_id';
    protected $useAutoIncrement = false;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'role_id',
        'permission_id',
        'created_at',
        'updated_at',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
}
