<?php

namespace App\Models\Supabase;

/**
 * Treino de um plano numa semana e dia (public.training_plan_workouts). steps é um array JSON de passos.
 */
class TrainingPlanWorkout extends SupabaseModel
{
    public const STEP_TYPES = [
        'warmup' => 'Aquecimento',
        'work' => 'Esforço',
        'rest' => 'Descanso',
        'cooldown' => 'Desaquecimento',
    ];

    protected $table = 'training_plan_workouts';

    public $incrementing = true;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return ['steps' => 'array'];
    }
}
