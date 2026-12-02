<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('estagio_relatorios', function (Blueprint $table) { $table->index('aluno_id'); $table->dropUnique(['aluno_id']); $table->foreignId('concedente_id')->nullable()->constrained('concedentes')->nullOnDelete(); $table->date('inicio')->nullable(); $table->date('termino')->nullable(); });
  Schema::table('concedentes', function (Blueprint $table) { $table->index('aluno_proprietario_id'); $table->dropUnique(['aluno_proprietario_id']); });
  DB::table('estagio_relatorios')->orderBy('id')->chunkById(100, function ($rows) { foreach ($rows as $row) { $aluno = DB::table('estagio_alunos')->find($row->aluno_id); DB::table('estagio_relatorios')->where('id', $row->id)->update(['concedente_id'=>$aluno->concedente_id, 'inicio'=>$aluno->inicio, 'termino'=>$aluno->termino]); } });
 }
 public function down(): void {
  if (DB::table('estagio_relatorios')->select('aluno_id')->groupBy('aluno_id')->havingRaw('COUNT(*) > 1')->exists() || DB::table('concedentes')->whereNotNull('aluno_proprietario_id')->select('aluno_proprietario_id')->groupBy('aluno_proprietario_id')->havingRaw('COUNT(*) > 1')->exists()) throw new RuntimeException('Existem múltiplos relatórios ou concedentes pessoais.');
  Schema::table('estagio_relatorios', function (Blueprint $table) { $table->dropConstrainedForeignId('concedente_id'); $table->dropColumn(['inicio','termino']); $table->unique('aluno_id'); });
  Schema::table('concedentes', fn (Blueprint $table) => $table->unique('aluno_proprietario_id'));
 }
};
