<?php
namespace App\Services;

use App\Models\EstagioAluno;
use Carbon\CarbonImmutable;
use PDO;
use RuntimeException;

class CalendarioEstagio
{
    public function consultar(EstagioAluno $aluno): ?array
    {
        $path = config('estagio.calendario_banco');
        if (! $path || ! is_file($path) || ! is_readable($path)) throw new RuntimeException('Calendário indisponível no momento.');
        $db = new PDO('sqlite:file:'.str_replace('?', '%3F', str_replace('#', '%23', $path)).'?mode=ro', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->beginTransaction();
        // Um nome duplicado não identifica uma pessoa com segurança.
        $nome = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $aluno->nome)));
        $matches = array_values(array_filter($db->query('SELECT * FROM alunos')->fetchAll(PDO::FETCH_ASSOC), fn ($row) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $row['nome']))) === $nome));
        if (count($matches) !== 1 || EstagioAluno::whereRaw('LOWER(TRIM(nome)) = ?', [mb_strtolower(trim($aluno->nome))])->count() !== 1) return null;
        $s = $matches[0];
        $config = array_merge(['horas_dia'=>'4', 'dias_semana'=>'0,1,2,3,4', 'data_inicio'=>'2026-08-19', 'data_limite'=>'2026-12-22', 'data_referencia_acumuladas'=>'2026-10-31'], $db->query('SELECT chave, valor FROM configuracoes')->fetchAll(PDO::FETCH_KEY_PAIR));
        $query = $db->prepare('SELECT ano, mes, horas FROM horas_mensais WHERE aluno_id = ?'); $query->execute([$s['id']]);
        $monthly = []; $last = null; $today = CarbonImmutable::today();
        foreach ($query as $r) { $key = sprintf('%04d-%02d', $r['ano'], $r['mes']); $monthly[$key] = (float) $r['horas']; $d = CarbonImmutable::createFromFormat('!Y-m-d', $key.'-01')->endOfMonth()->startOfDay(); if ($key === $today->format('Y-m')) $d = $today; if (! $last || $d > $last) $last = $d; }
        $query = $db->prepare('SELECT data, horas FROM horas_diarias WHERE aluno_id = ?'); $query->execute([$s['id']]); $daily = [];
        foreach ($query as $r) { $d = CarbonImmutable::parse($r['data'])->startOfDay(); $key = $d->format('Y-m'); $daily[$key] = ($daily[$key] ?? 0) + $r['horas']; if (! $last || $d > $last) $last = $d; }
        $done = (float) $s['horas_anteriores']; foreach (array_unique(array_merge(array_keys($monthly), array_keys($daily))) as $key) $done += $monthly[$key] ?? $daily[$key];
        $reference = $last ?? ((float) $s['horas_anteriores'] > 0 ? CarbonImmutable::parse($config['data_referencia_acumuladas']) : $today);
        $deadline = CarbonImmutable::parse($config['data_limite']); $start = CarbonImmutable::parse($config['data_inicio']);
        $blocked = $db->query('SELECT data FROM dias_sem_estagio')->fetchAll(PDO::FETCH_COLUMN);
        $exceptions = $db->query('SELECT data, permitido FROM dias_personalizados')->fetchAll(PDO::FETCH_KEY_PAIR);
        $integral = $db->query('SELECT data FROM dias_integrais')->fetchAll(PDO::FETCH_COLUMN);
        $query = $db->prepare('SELECT data FROM dias_integrais_alunos WHERE aluno_id = ?'); $query->execute([$s['id']]); $individual = $query->fetchAll(PDO::FETCH_COLUMN);
        $extra = $db->query('SELECT data, integral FROM datas_adicionais ORDER BY data')->fetchAll(PDO::FETCH_KEY_PAIR);
        $remaining = max(0, (float) $s['carga_total'] - $done); $perDay = (float) ($s['horas_dia'] ?: $config['horas_dia']); $date = null; $completionShift = null; $days = [];
        if ($remaining <= 0.001) { $status = 'Concluído'; if ($reference <= $deadline) $date = $reference; }
        else {
            $status = 'Não conclui até o prazo'; $current = $reference->addDay()->max($start);
            for (; $current <= $deadline; $current = $current->addDay()) {
                $iso = $current->format('Y-m-d'); $allowed = array_key_exists($iso, $exceptions) ? (bool) $exceptions[$iso] : (in_array((string) ($current->dayOfWeekIso - 1), explode(',', $config['dias_semana'])) && ! in_array($iso, $blocked));
                if (! $allowed) continue;
                $full = in_array($iso, $integral) || in_array($iso, $individual); $hours = $full ? 8 : $perDay; $before = $remaining; $days[] = ['data'=>$current, 'horas'=>$hours]; $remaining -= $hours;
                if ($remaining <= 0.001) { $date = $current; $completionShift = $full && $before <= 4.001 ? 'Manhã' : 'Tarde'; $status = 'Previsão dentro do prazo'; break; }
            }
            if (! $date) foreach ($extra as $iso => $full) { $d = CarbonImmutable::parse($iso); if ($d <= $deadline || $d <= $reference) continue; $full = $full || in_array($iso, $individual); $hours = $full ? 8 : $perDay; $before = $remaining; $days[] = ['data'=>$d, 'horas'=>$hours]; $remaining -= $hours; if ($remaining <= 0.001) { $date = $d; $completionShift = $full && $before <= 4.001 ? 'Manhã' : 'Tarde'; $status = 'Previsão após o prazo'; break; } }
        }
        $db->commit();
        return ['nome'=>$s['nome'], 'total'=>(float) $s['carga_total'], 'cumpridas'=>round($done, 2), 'faltam'=>round(max(0, $s['carga_total'] - $done), 2), 'previsao'=>$date, 'turno_conclusao'=>$completionShift, 'status'=>$status, 'referencia'=>$reference, 'dias'=>$days, 'ano_calendario'=>$start->year, 'turno'=>trim($s['turno'] ?? '')];
    }
}
