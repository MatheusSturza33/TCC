@extends('layouts.app')
@section('title', 'Alerta')
@section('topbar_title', 'Alerta')
@section('content')
<div class="page-head"><div><h1>Alerta</h1><div class="muted">Detalhes do registro.</div></div><div class="actions"><a class="btn btn-secondary" href="{{ route('alertas.index') }}">Voltar</a><a class="btn btn-primary" href="{{ route('alertas.edit', $item) }}">Editar</a></div></div>
<div class="card"><div class="detail-grid"><div class="detail"><strong>Tipo</strong><span>{{ data_get($item, "tipo") instanceof \Carbon\CarbonInterface ? data_get($item, "tipo")->format("d/m/Y") : (data_get($item, "tipo") ?? "—") }}</span></div><div class="detail"><strong>Referência</strong><span>{{ data_get($item, "referencia_id") instanceof \Carbon\CarbonInterface ? data_get($item, "referencia_id")->format("d/m/Y") : (data_get($item, "referencia_id") ?? "—") }}</span></div><div class="detail"><strong>Data prevista</strong><span>{{ data_get($item, "data_prevista") instanceof \Carbon\CarbonInterface ? data_get($item, "data_prevista")->format("d/m/Y") : (data_get($item, "data_prevista") ?? "—") }}</span></div><div class="detail"><strong>Situação</strong><span>{{ data_get($item, "situacao") instanceof \Carbon\CarbonInterface ? data_get($item, "situacao")->format("d/m/Y") : (data_get($item, "situacao") ?? "—") }}</span></div></div></div>
@endsection
