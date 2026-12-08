<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Project extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'projects';

    protected $fillable = ['name', 'description', 'status', 'owner_id', 'members'];

    protected $casts = ['members' => 'array'];
}
