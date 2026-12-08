<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Ticket extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'tickets';

    protected $fillable = ['project_id', 'creator_id', 'title', 'description', 'status', 'estimate_date', 'assignee_ids'];

    protected $casts = ['assignee_ids' => 'array', 'estimate_date' => 'date:Y-m-d'];
}
