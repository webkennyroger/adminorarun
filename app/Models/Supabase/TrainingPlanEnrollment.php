<?php

namespace App\Models\Supabase;

/**
 * Inscrição de um usuário num plano (public.training_plan_enrollments), só leitura no painel.
 * Chave composta (user_id, training_plan_id): não use find/save neste modelo.
 */
class TrainingPlanEnrollment extends SupabaseModel
{
    protected $table = 'training_plan_enrollments';

    protected $primaryKey = 'training_plan_id';
}
