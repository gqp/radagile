<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** AI "what to work on next" for one closed assessment, shared by the team. */
class AiFeedback extends Model
{
    protected $table = 'ai_feedback';

    protected $fillable = ['assessment_id', 'content', 'model'];

    protected $casts = ['content' => 'array'];
}
