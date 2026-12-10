<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;

class EstagioRelatorio extends Model
{
    public const MINIMOS_TEXTO = ['introducao' => 800, 'atividades' => 1200, 'conclusao' => 600];
    public const MAXIMOS_TEXTO = ['introducao' => 2500, 'atividades' => 2200, 'conclusao' => 2000];

    protected $table = 'estagio_relatorios';

    protected $guarded = [];

    protected $attributes = ['versao' => 0];

    protected $casts = ['inicio' => 'date', 'termino' => 'date', 'data_relatorio' => 'date', 'concluido_em' => 'datetime', 'versao' => 'integer', 'concedente_snapshot' => 'array'];

    protected static function booted(): void
    {
        static::creating(function (self $relatorio) {
            $aluno = $relatorio->aluno;
            foreach (['concedente_id', 'inicio', 'termino'] as $campo) {
                if (! array_key_exists($campo, $relatorio->getAttributes())) $relatorio->$campo = $aluno?->$campo;
            }
        });
    }
    public function nomeConcedente(?EstagioAluno $aluno = null): ?string
    {
        $nome = ($this->concedente_snapshot['nome'] ?? null) ?: $this->empresa?->nome;
        if ($nome) return $nome;
        // O cadastro antigo do aluno s? representa o primeiro relat?rio legado.
        if ($aluno && (! $this->exists || $aluno->relatorios()->orderBy('id')->value('id') === $this->id)) return $aluno->concedente;
        return null;
    }

    public function aplicarConcedente(EstagioAluno $aluno, bool $finalizando = false): void
    {
        $snapshot = $this->concedente_snapshot ?? [];
        $empresa = $this->empresa;
        $aluno->concedente = $this->nomeConcedente($aluno);
        $dados = $empresa ? $empresa->only(['nome', 'endereco', 'numero', 'bairro', 'cidade', 'estado', 'telefone', 'email']) : [];
        $dados = array_replace($dados, $snapshot);
        $cidade = trim(($dados['cidade'] ?? '').(! empty($dados['estado']) ? ' - '.$dados['estado'] : '')) ?: null;
        foreach (['endereco', 'numero', 'bairro', 'telefone', 'email', 'cidade'] as $campo) {
            $valor = $campo === 'cidade' ? $cidade : ($dados[$campo] ?? null);
            // Campos j? gravados no relat?rio s?o edit?veis e pertencem somente a ele.
            if ($this->{'empresa_'.$campo} === null) $this->{'empresa_'.$campo} = $valor;
        }
        if ($finalizando) {
            $this->concedente_snapshot = [
                'nome' => $aluno->concedente,
                'endereco' => $this->empresa_endereco, 'numero' => $this->empresa_numero,
                'bairro' => $this->empresa_bairro, 'cidade' => $this->empresa_cidade,
                'estado' => null, 'telefone' => $this->empresa_telefone, 'email' => $this->empresa_email,
            ];
        }
    }

    public function correcoes(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(CorrecaoRelatorio::class, 'relatorio_id')->latest(); }

    public function empresa(): BelongsTo { return $this->belongsTo(Concedente::class, 'concedente_id'); }

    public function identificacao(): array
    {
        $dados = ['serie' => $this->serie];
        foreach (['empresa', 'escola'] as $prefixo) {
            foreach (['endereco', 'numero', 'bairro', 'cidade', 'telefone', 'email'] as $campo) {
                $key = $prefixo.'_'.$campo;
                $dados[$key] = $this->$key ?? ($prefixo === 'escola' ? config('estagio.escola.'.$campo) : null);
            }
        }

        return $dados;
    }

    public function validarConclusao(EstagioAluno $aluno): void
    {
        $dados = array_merge($this->identificacao(), $this->only(['introducao', 'atividades', 'conclusao', 'local', 'data_relatorio']), [
            'inicio' => $this->inicio?->format('Y-m-d'), 'termino' => $this->termino?->format('Y-m-d'),
        ]);
        $rules = array_fill_keys([
            'serie', 'empresa_endereco', 'empresa_numero', 'empresa_bairro', 'empresa_cidade',
            'escola_endereco', 'escola_numero', 'escola_bairro', 'escola_cidade',
            'introducao', 'atividades', 'conclusao', 'local',
        ], 'required');
        $rules += ['inicio' => 'required|date', 'termino' => 'required|date|after_or_equal:inicio', 'data_relatorio' => 'required|date'];
        foreach (self::MINIMOS_TEXTO as $campo => $minimo) {
            $maximo = self::MAXIMOS_TEXTO[$campo];
            $rules[$campo] = ['required', function ($attribute, $value, $fail) use ($minimo, $maximo) {
                $normalizado = trim(preg_replace('/[\s\p{Z}]+/u', ' ', $value ?? ''));
                $faltam = $minimo - mb_strlen($normalizado, 'UTF-8');
                $nome = ['introducao' => 'introdução', 'atividades' => 'atividades desenvolvidas', 'conclusao' => 'conclusão'][$attribute];
                if ($faltam > 0) {
                    $fail("Na seção {$nome}, faltam {$faltam} caracteres para atingir o mínimo de {$minimo}.");
                }
                if (mb_strlen(trim($value ?? ''), 'UTF-8') > $maximo) {
                    $fail("A seção {$nome} ultrapassa o máximo de {$maximo} caracteres. Reduza o texto.");
                }
            }];
        }
        Validator::make($dados, $rules)->validate();
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(EstagioAluno::class, 'aluno_id');
    }

    public function getSituacaoAttribute(): string
    {
        return $this->concluido_em ? 'Concluído' : ($this->versao > 0 ? 'Preenchendo' : 'Iniciado');
    }
}
