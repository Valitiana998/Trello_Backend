<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Comment extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'comments';

    protected $fillable = ['ticket_id', 'author_id', 'body'];
}
