<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutExercise extends Model
{
    public $timestamps = false;

    protected $fillable = ['exercise_id', 'position', 'sets', 'reps_min', 'reps_max', 'seconds', 'rest_seconds'];

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
