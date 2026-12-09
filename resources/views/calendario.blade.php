<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Meu calendário de estágio</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f2f7f4;color:#193329;font:16px system-ui,sans-serif}main{max-width:1050px;margin:32px auto;background:#fff;border-radius:20px;padding:clamp(18px,5vw,40px)}.top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}h1{margin-bottom:4px}.sub{color:#586b61}.cards{display:flex;gap:12px;flex-wrap:wrap;margin:24px 0}.card{background:#edf7f0;border-radius:12px;padding:16px;flex:1;min-width:145px}.card strong{display:block;font-size:1.4rem}.aviso{background:#fff3d8;border-left:5px solid #ce8c0a;padding:16px;border-radius:8px;line-height:1.5}.calendarios{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:20px}.mes{border:1px solid #d9e5dc;border-radius:14px;overflow:hidden}.mes h3{margin:0;padding:14px;background:#eaf5ed;text-transform:capitalize}.grade{display:grid;grid-template-columns:repeat(7,minmax(0,1fr))}.semana{font-size:.75rem;font-weight:700;text-align:center;padding:9px 0;color:#536b5b}.dia{border-top:1px solid #e4ede7;border-right:1px solid #e4ede7;min-height:76px;padding:5px;font-size:.78rem;overflow-wrap:anywhere}.dia.vazio{background:#fafcfb}.dia.previsto{background:#e6f6eb}.dia.evento{background:#fff1d8}.dia.conclusao{box-shadow:inset 0 0 0 2px #12633b}.numero{font-size:.9rem;font-weight:750;display:block}.etiqueta{display:block;margin-top:4px;line-height:1.2}.legenda{display:flex;gap:16px;flex-wrap:wrap;margin:18px 0;font-size:.9rem}.legenda span:before{content:'';display:inline-block;width:12px;height:12px;border-radius:3px;margin-right:6px}.legenda .l-previsto:before{background:#a8dfb8}.legenda .l-evento:before{background:#f1c873}button{padding:10px 18px;border:0;border-radius:8px;background:#12633b;color:white;cursor:pointer}a{color:#12633b}@media(max-width:500px){.dia{min-height:65px;font-size:.68rem;padding:3px}.semana{font-size:.68rem}}
</style></head>
<body><main>
<div class="top"><div><h1>Meu calendário de estágio</h1>@if($dados)<p class="sub">{{ $dados['nome'] }}</p>@endif</div><form method="post" action="{{ route('calendario.sair') }}">@csrf<button>Sair da consulta</button></form></div>
@if($erro)
<p class="aviso" role="alert">{{ $erro }}</p>
@else
<div class="cards"><div class="card">Carga total<strong>{{ number_format($dados['total'], 2, ',', '.') }} h</strong></div><div class="card">Horas registradas<strong>{{ number_format($dados['cumpridas'], 2, ',', '.') }} h</strong></div><div class="card">Horas restantes<strong>{{ number_format($dados['faltam'], 2, ',', '.') }} h</strong></div></div>
<h2>{{ $dados['status'] }}</h2>
<p>@if($dados['previsao']) Data de referência para conclusão: <strong>{{ $dados['previsao']->format('d/m/Y') }}</strong>@if($dados['turno_conclusao']), no turno da <strong>{{ mb_strtolower($dados['turno_conclusao']) }}</strong>@endif . @else Nenhuma data de conclusão disponível no calendário autorizado. @endif</p>
<p class="aviso"><strong>Atenção:</strong> esta previsão só será cumprida se você comparecer a todos os dias previstos e cumprir as jornadas indicadas. Faltas ou alterações nas horas e nos dias autorizados podem mudar a data de conclusão.</p>
<p class="sub">Projeção a partir de {{ $dados['referencia']->format('d/m/Y') }}. @if($dados['turno']) Turno cadastrado: {{ $dados['turno'] }}. @else Nos dias comuns, o cálculo considera estágio à tarde; nos dias integrais, considera quatro horas pela manhã e as demais à tarde. @endif</p>
@php
    $eventos = [sprintf('%04d-12-22', $dados['ano_calendario']) => 'Mediação', sprintf('%04d-01-06', $dados['ano_calendario'] + 1) => 'Apresentação do projeto social'];
    $previstos = [];
    foreach ($dados['dias'] as $dia) { $previstos[$dia['data']->format('Y-m-d')] = $dia; }
    $meses = [];
    foreach (array_merge(array_keys($previstos), array_keys($eventos)) as $data) { $meses[substr($data, 0, 7)] = true; }
    ksort($meses);
    $nomesMeses = [1=>'Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
@endphp
<h2>Calendário</h2><div class="legenda"><span class="l-previsto">Dia previsto de estágio</span><span class="l-evento">Data importante</span></div>
<div class="calendarios">
@foreach(array_keys($meses) as $mes)
@php $primeiro = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $mes.'-01'); @endphp
<section class="mes" aria-label="{{ $nomesMeses[$primeiro->month] }} de {{ $primeiro->year }}">
<h3>{{ $nomesMeses[$primeiro->month] }} {{ $primeiro->year }}</h3>
<div class="grade">
@foreach(['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'] as $semana)<div class="semana">{{ $semana }}</div>@endforeach
@for($i = 0; $i < $primeiro->dayOfWeek; $i++)<div class="dia vazio" aria-hidden="true"></div>@endfor
@for($numero = 1; $numero <= $primeiro->daysInMonth; $numero++)
@php $data = $primeiro->day($numero)->format('Y-m-d'); $previsto = $previstos[$data] ?? null; $evento = $eventos[$data] ?? null; $conclusao = $dados['previsao'] && $dados['previsao']->format('Y-m-d') === $data; @endphp
<div class="dia {{ $previsto ? 'previsto' : '' }} {{ $evento ? 'evento' : '' }} {{ $conclusao ? 'conclusao' : '' }}"><span class="numero">{{ $numero }}</span>@if($previsto)<span class="etiqueta">Estágio · {{ number_format($previsto['horas'], 2, ',', '.') }} h</span>@endif @if($conclusao)<span class="etiqueta">Conclusão prevista @if($dados['turno_conclusao']) · {{ $dados['turno_conclusao'] }}@endif</span>@endif @if($evento)<span class="etiqueta">{{ $evento }}</span>@endif</div>
@endfor
</div></section>
@endforeach
</div>
@endif
<p><a href="{{ route('estagio.login') }}">Acessar relatórios</a></p>
</main></body></html>
