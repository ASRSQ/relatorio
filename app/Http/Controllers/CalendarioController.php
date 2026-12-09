<?php
namespace App\Http\Controllers;

use App\Models\EstagioAluno;
use App\Services\CalendarioEstagio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class CalendarioController extends Controller
{
    public function form() { return view('calendario-login'); }
    public function entrar(Request $request) {
        $dados = $request->validate(['cpf'=>['required','string','max:20'], 'nascimento'=>['required','date_format:Y-m-d']]);
        $cpf = preg_replace('/\D/', '', $dados['cpf']); $hash = hash_hmac('sha256', $cpf, config('app.key')); $key = 'calendario:'.$hash;
        if (RateLimiter::tooManyAttempts($key, 5)) throw ValidationException::withMessages(['cpf'=>'Aguarde alguns minutos antes de tentar novamente.']);
        RateLimiter::hit($key, 300);
        $aluno = EstagioController::cpfValido($cpf) ? EstagioAluno::where('cpf_hash', $hash)->where('ativo', true)->first() : null;
        if (! $aluno || ! $aluno->nascimento || $aluno->nascimento->format('Y-m-d') !== $dados['nascimento']) throw ValidationException::withMessages(['cpf'=>'Dados de acesso não encontrados.']);
        RateLimiter::clear($key); $request->session()->regenerate(); $request->session()->put('calendario_aluno_id', $aluno->id);
        return redirect()->route('calendario.mostrar');
    }
    public function mostrar(Request $request, CalendarioEstagio $calendario) {
        $aluno = EstagioAluno::where('ativo', true)->find($request->session()->get('calendario_aluno_id'));
        if (! $aluno) return redirect()->route('calendario.login');
        try { $dados = $calendario->consultar($aluno); $erro = $dados ? null : 'Não foi possível identificar seu calendário com segurança. Procure a escola para conferir seu cadastro.'; }
        catch (Throwable $e) { report($e); $dados = null; $erro = 'Calendário indisponível no momento. Procure a escola.'; }
        return view('calendario', compact('dados', 'erro'));
    }
    public function sair(Request $request) { $request->session()->forget('calendario_aluno_id'); $request->session()->regenerateToken(); return redirect()->route('calendario.login'); }
}
