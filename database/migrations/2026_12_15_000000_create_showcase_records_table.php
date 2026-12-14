<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Registro de tudo o que o seeder de demonstração (`showcase:seed`) criou, para o `showcase:purge` desfazer
        // só isso. `table_name` é a tabela do registro (ou `@files` para arquivos do disco `public`, com o caminho
        // em `record_id`); não há chave estrangeira porque os registros podem estar em qualquer tabela.
        Schema::create('showcase_records', function (Blueprint $table) {
            $table->id();
            $table->string('module', 64);
            $table->string('table_name', 64);
            $table->string('record_id', 191);
            $table->json('extra')->nullable();
            $table->timestamps();

            $table->unique(['table_name', 'record_id']);
            $table->index('module');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('showcase_records');
    }
};
