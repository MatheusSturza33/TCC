@extends('layouts.app')
@section('title', 'Dashboard | Granja Suíno')
@section('topbar_title', 'Dashboard')
@section('content')
<div class="breadcrumb">Principal</div>
<div class="page-head"><div><div class="page-title">Dashboard</div><div class="muted">Visão geral da operação da granja</div></div><div class="actions"><a class="btn btn-primary" href="{{ route('animais.create') }}">+ Cadastrar animal</a></div></div>
<div class="metrics" style="grid-template-columns:repeat(3,1fr)"><div class="metric"><div class="metric-val verde">{{ $matrizesAtivas }}</div><div class="metric-lbl">Matrizes ativas</div></div><div class="metric"><div class="metric-val">{{ $reprodutoresAtivos }}</div><div class="metric-lbl">Reprodutores</div></div><div class="metric"><div class="metric-val">{{ $leitoesAtivos }}</div><div class="metric-lbl">Leitões ativos</div></div></div>

<div class="card"><div class="card-header"><div class="card-icon">!</div><span class="card-title">Alertas pendentes
@if($totalAlertasPendentes > 0)
    ({{ $totalAlertasPendentes }})
@endif
</span></div>
@if($alertasPendentes->isEmpty())
<div class="card-body" style="text-align:center;padding:24px;color:var(--secondary);font-size:12px"><div style="font-size:28px;color:var(--green);opacity:.45;margin-bottom:6px">✓</div>Nenhum alerta pendente<a class="link" href="{{ route('alertas.index') }}" style="display:block;margin-top:9px">Acessar alertas</a></div>
@else
<div class="table-wrap"><table class="table"><thead><tr><th>Tipo</th><th>Descrição</th><th>Data prevista</th><th></th></tr></thead><tbody>
@foreach($alertasPendentes as $alerta)
<tr><td>{{ ucfirst($alerta->tipo) }}</td><td>{{ $alerta->descricao() }}</td><td>{{ $alerta->data_prevista?->format('d/m/Y') }}</td><td>@if($alerta->urgente())<span class="badge badge-red">Urgente</span>@endif</td></tr>
@endforeach
</tbody></table></div>
<div class="card-body" style="padding-top:0"><a class="link" href="{{ route('alertas.index') }}">Ver todos os alertas</a></div>
@endif
</div>

<div class="card"><div class="card-header"><div class="card-icon">▣</div><span class="card-title">Próximos partos previstos</span></div>
@if($proximosPartos->isEmpty())
<div class="card-body" style="text-align:center;padding:24px;color:var(--secondary);font-size:12px"><div style="font-size:28px;color:var(--green);opacity:.45;margin-bottom:6px">◷</div>Nenhum parto previsto nos próximos {{ $janela }} dias<a class="link" href="{{ route('reproducoes.index') }}" style="display:block;margin-top:9px">Consultar reproduções</a></div>
@else
<div class="table-wrap"><table class="table"><thead><tr><th>Matriz</th><th>Grupo de monta</th><th>Data prevista</th><th>Tempo restante</th><th></th></tr></thead><tbody>
@foreach($proximosPartos as $reproducao)
@php($dias = (int) today()->diffInDays($reproducao->previsao_parto, false))
<tr>
<td>{{ $reproducao->femea?->tatuagem ?: '#'.$reproducao->femea_id }}</td>
<td>{{ $reproducao->grupoMonta?->identificacao ?? '—' }}</td>
<td>{{ $reproducao->previsao_parto->format('d/m/Y') }}</td>
<td>@if($dias < 0)atrasado {{ abs($dias) }} dia(s)@elseif($dias === 0)hoje@else{{ $dias }} dia(s)@endif</td>
<td>@if($dias <= 7)<span class="badge badge-red">Urgente</span>@endif</td>
</tr>
@endforeach
</tbody></table></div>
@endif
</div>

<div class="card"><div class="card-header"><div class="card-icon">+</div><span class="card-title">Acesso rápido</span></div><div class="card-body"><div class="actions"><a class="btn btn-secondary" href="{{ route('pesagens.create') }}">Nova pesagem</a><a class="btn btn-secondary" href="{{ route('movimentacoes.create') }}">Registrar movimentação</a><a class="btn btn-secondary" href="{{ route('enxertos.create') }}">Registrar enxerto</a><a class="btn btn-secondary" href="{{ route('vacinas.create') }}">Cadastrar vacina</a></div></div></div>
@endsection
