<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Índices das consultas do feed, do chat, dos comentários e das notificações.
     * Cada um só é criado se a tabela existir e ainda não houver um índice com
     * as mesmas colunas (o MySQL já cria um para cada chave estrangeira).
     *
     * @var array<string, list<list<string>>>
     */
    private array $indexes = [
        'messages' => [
            ['sender_id', 'receiver_id', 'created_at'],
            ['receiver_id', 'sender_id', 'created_at'],
        ],
        'activities' => [
            ['user_id', 'start_time'],
            ['feed_type', 'privacy', 'start_time'],
        ],
        'posts' => [
            ['user_id', 'created_at'],
            ['feed_type', 'privacy', 'created_at'],
        ],
        'comments' => [
            ['parent_id'],
            ['user_id'],
        ],
        'followers' => [
            ['following_id'],
        ],
        'blocked_users' => [
            ['blocked_user_id'],
        ],
        'poll_options' => [
            ['post_id'],
        ],
        'poll_votes' => [
            ['post_id'],
            ['poll_option_id'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $columns) {
                if (Schema::hasIndex($table, $columns)) {
                    continue;
                }

                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $this->name($table, $columns)));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $columns) {
                $name = $this->name($table, $columns);

                // Só remove os criados aqui: os do MySQL para chaves estrangeiras têm outro nome.
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
                }
            }
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function name(string $table, array $columns): string
    {
        return 'perf_'.$table.'_'.implode('_', $columns).'_index';
    }
};
