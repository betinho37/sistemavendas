<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_registros', function (Blueprint $table) {
            $table->id();

            $table->uuid('origem_uuid');
            $table->string('tabela', 64);
            $table->unsignedBigInteger('id_origem');
            $table->unsignedBigInteger('id_destino')->nullable();

            $table->string('resultado', 30)->default('importado');
            $table->text('observacao')->nullable();

            $table->timestamps();

            $table->unique(
                ['origem_uuid', 'tabela', 'id_origem'],
                'backup_registros_origem_unique'
            );

            $table->index('tabela');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_registros');
    }
};
