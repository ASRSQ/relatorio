<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CalendarioController;
use App\Http\Controllers\EstagioController;
use App\Http\Controllers\GestaoController;
use App\Http\Middleware\PrivateResponse;
use App\Http\Middleware\Professor;
use Illuminate\Support\Facades\Route;

Route::middleware(PrivateResponse::class)->group(function () {
    Route::get('/calendario', [CalendarioController::class, 'form'])->name('calendario.login');
    Route::post('/calendario/entrar', [CalendarioController::class, 'entrar'])->middleware('throttle:5,1')->name('calendario.entrar');
    Route::get('/calendario/consulta', [CalendarioController::class, 'mostrar'])->name('calendario.mostrar');
    Route::post('/calendario/sair', [CalendarioController::class, 'sair'])->name('calendario.sair');
    Route::get('/', [EstagioController::class, 'loginForm'])->name('estagio.login');
    Route::post('/entrar', [EstagioController::class, 'login'])->middleware('throttle:5,1')->name('estagio.entrar');
    Route::post('/sair', [EstagioController::class, 'logout'])->name('estagio.sair');
    Route::get('/relatorio', [EstagioController::class, 'edit'])->name('estagio.editar');
    Route::get('/correcoes/{correcao}', [EstagioController::class, 'baixarCorrecao'])->name('estagio.correcao');
    Route::get('/correcoes/{correcao}/visualizar', [EstagioController::class, 'visualizarCorrecao'])->name('estagio.correcao.visualizar');
    Route::post('/relatorios/novo', [EstagioController::class, 'novo'])->name('estagio.novo');
    Route::post('/relatorio', [EstagioController::class, 'save'])->middleware('throttle:60,1')->name('estagio.salvar');
    Route::get('/relatorio/pdf', [EstagioController::class, 'pdf'])->middleware('throttle:10,1')->name('estagio.pdf');
    Route::get('/relatorio/visualizar', [EstagioController::class, 'preview'])->middleware('throttle:10,1')->name('estagio.preview');
    Route::get('/minha-concedente', [GestaoController::class, 'minhaEmpresa'])->name('estagio.concedente');
    Route::post('/minha-concedente', [GestaoController::class, 'solicitar'])->name('estagio.concedente.solicitar');
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/entrar', [AdminController::class, 'loginForm'])->name('login');
        Route::post('/entrar', [AdminController::class, 'login'])->middleware('throttle:5,1')->name('entrar');
        Route::middleware(Professor::class)->group(function () {
            Route::get('/', [AdminController::class, 'index'])->name('index');
            Route::post('/sair', [AdminController::class, 'logout'])->name('sair');
            Route::post('/importar', [AdminController::class, 'importar'])->middleware('throttle:5,1')->name('importar');
            Route::get('/alunos/{aluno}', [AdminController::class, 'show'])->name('show');
            Route::post('/alunos/{aluno}/relatorios/{relatorio}/correcoes', [AdminController::class, 'enviarCorrecao'])->name('correcoes.enviar');
            Route::get('/alunos/{aluno}/correcoes/{correcao}', [AdminController::class, 'baixarCorrecao'])->name('correcoes.baixar');
            Route::get('/alunos/{aluno}/pdf', [AdminController::class, 'pdf'])->middleware('throttle:20,1')->name('pdf');
            Route::post('/alunos/{aluno}/concedente', [GestaoController::class, 'vincular'])->name('aluno.concedente');
            Route::get('/cadastro-aluno/{aluno?}', [GestaoController::class, 'alunoForm'])->name('aluno.editar');
            Route::post('/cadastro-aluno/{aluno?}', [GestaoController::class, 'salvarAluno'])->name('aluno.salvar');
            Route::get('/professores', [GestaoController::class, 'professores'])->name('professores');
            Route::post('/professores/{professor?}', [GestaoController::class, 'salvarProfessor'])->name('professores.salvar');
            Route::get('/turmas', [GestaoController::class, 'turmas'])->name('turmas');
            Route::post('/turmas/{turma}/carga-horaria', [GestaoController::class, 'salvarCargaHoraria'])->name('turmas.carga');
            Route::post('/turmas/{turma}/professores', [GestaoController::class, 'vincularProfessor'])->name('turmas.professores');
            Route::post('/turmas/{turma?}', [GestaoController::class, 'salvarTurma'])->name('turmas.salvar');
            Route::get('/concedentes', [GestaoController::class, 'empresas'])->name('concedentes');
            Route::post('/concedentes/{empresa?}', [GestaoController::class, 'salvarEmpresa'])->name('concedentes.salvar');
            Route::delete('/concedentes/{empresa}', [GestaoController::class, 'excluirEmpresa'])->name('concedentes.excluir');
            Route::get('/pendencias', [GestaoController::class, 'pendencias'])->name('pendencias');
            Route::post('/pendencias/{solicitacao}', [GestaoController::class, 'decidir'])->name('pendencias.decidir');
        });
    });
});


