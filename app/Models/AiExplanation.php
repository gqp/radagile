<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A shared AI explanation of a question for one framework + domain. */
class AiExplanation extends Model
{
    protected $fillable = ['question_id', 'team_framework_id', 'team_domain_id', 'content', 'model'];

    protected $casts = ['content' => 'array'];
}
