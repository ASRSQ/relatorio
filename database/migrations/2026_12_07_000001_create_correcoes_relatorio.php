<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('correcoes_relatorio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('relatorio_id')->constrained('estagio_relatorios')->cascadeOnDelete();
            $table->string('caminho');
            $table->string('nome_original');
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('correcoes_relatorio'); }
};
