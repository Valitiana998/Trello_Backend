<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class ProjectMember extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'project_members';

    protected $fillable = ['project_id', 'user_id', 'role'];
}
