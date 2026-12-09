<?php

namespace App\Models\Supabase;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plano de treino do catálogo (public.training_plans). O app só lê.
 */
class TrainingPlan extends SupabaseModel
{
    public const LEVELS = [
        'beginner' => 'Iniciante',
        'intermediate' => 'Intermediário',
        'advanced' => 'Avançado',
    ];

    protected $table = 'training_plans';

    public $incrementing = true;

    protected $keyType = 'int';

    public function workouts(): HasMany
    {
        return $this->hasMany(TrainingPlanWorkout::class, 'training_plan_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(TrainingPlanEnrollment::class, 'training_plan_id');
    }
}
