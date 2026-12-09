<?php
namespace Tests\Feature;

use App\Models\EstagioAluno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PDO;

class CalendarioTest extends TestCase
{
    use RefreshDatabase;
    public function test_consulta_autenticada_usa_horas_e_nao_cria_relatorio(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cal');
        try {
            $db = new PDO('sqlite:'.$path);
            foreach (['CREATE TABLE alunos (id INTEGER, nome TEXT, carga_total REAL, horas_anteriores REAL, horas_dia REAL)', 'CREATE TABLE configuracoes (chave TEXT, valor TEXT)', 'CREATE TABLE horas_mensais (aluno_id INTEGER, ano INTEGER, mes INTEGER, horas REAL)', 'CREATE TABLE horas_diarias (aluno_id INTEGER, data TEXT, horas REAL)', 'CREATE TABLE dias_sem_estagio (data TEXT)', 'CREATE TABLE dias_personalizados (data TEXT, permitido INTEGER)', 'CREATE TABLE dias_integrais (data TEXT)', 'CREATE TABLE dias_integrais_alunos (aluno_id INTEGER, data TEXT)', 'CREATE TABLE datas_adicionais (data TEXT, integral INTEGER)'] as $sql) $db->exec($sql);
            $db->exec("INSERT INTO alunos VALUES (1, 'Aluno Exemplo', 12, 0, 4)");
            $db->exec("INSERT INTO horas_mensais VALUES (1, 2026, 8, 4)");
            $db->exec("INSERT INTO horas_diarias VALUES (1, '2026-08-20', 3)");
            $db->exec("INSERT INTO configuracoes VALUES ('data_inicio','2026-08-19'), ('data_limite','2026-12-22')");
            config(['estagio.calendario_banco'=>$path]);
            $aluno = EstagioAluno::create(['nome'=>'Aluno Exemplo', 'cpf_hash'=>hash_hmac('sha256', '52998224725', config('app.key')), 'nascimento'=>'2007-02-10', 'escola'=>'Escola', 'curso'=>'Curso', 'ano_letivo'=>'2026', 'concedente'=>'Empresa', 'orientador'=>'Professor']);
            $this->get('/calendario/consulta')->assertRedirect('/calendario');
            $this->post('/calendario/entrar', ['cpf'=>'52998224725', 'nascimento'=>'2007-02-11'])->assertSessionHasErrors();
            $this->post('/calendario/entrar', ['cpf'=>'52998224725', 'nascimento'=>'2007-02-10'])->assertRedirect('/calendario/consulta');
            $this->get('/calendario/consulta')->assertOk()->assertSee('Aluno Exemplo')->assertSee('02/09/2026')->assertSee('4,00 h')->assertSee('Mediação')->assertSee('Apresentação do projeto social')->assertSee('Janeiro 2027')->assertSee('comparecer a todos os dias previstos')->assertSee('no turno da')->assertSee('tarde');
            $db->exec("INSERT INTO dias_integrais VALUES ('2026-09-01')");
            $db->exec('UPDATE alunos SET carga_total = 8 WHERE id = 1');
            $this->get('/calendario/consulta')->assertSee('01/09/2026')->assertSee('no turno da <strong>manhã</strong>', false);
            $db->exec('UPDATE alunos SET carga_total = 12 WHERE id = 1');
            $this->get('/calendario/consulta')->assertSee('01/09/2026')->assertSee('no turno da <strong>tarde</strong>', false);
            $this->assertSame(0, $aluno->relatorios()->count());
            $db->exec("INSERT INTO alunos VALUES (2, 'Aluno Exemplo', 12, 0, 4)");
            $this->get('/calendario/consulta')->assertSee('identificar seu calend');
        } finally { unset($db); @unlink($path); }
    }
}

