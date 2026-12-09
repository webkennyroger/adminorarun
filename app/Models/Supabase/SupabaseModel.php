<?php

namespace App\Models\Supabase;

use Illuminate\Database\Eloquent\Model;

/**
 * Base dos modelos que leem o banco do app Ora (Supabase/Postgres).
 *
 * O esquema é dono das migrações do Supabase (pasta supabase/ do repositório do app): o painel
 * nunca cria nem altera essas tabelas. Veja docs/SUPABASE.md.
 */
abstract class SupabaseModel extends Model
{
    protected $connection = 'supabase';

    // Os ids do app são uuid (usuários) ou bigint gerado pelo banco (conteúdo): o painel não os gera.
    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    // O banco mantém created_at/updated_at (triggers): o Eloquent não escreve neles.
    public $timestamps = false;
}
