@extends('layouts.app')
@section('title', 'Plano alimentar')
@section('topbar_title', 'Plano alimentar')
@section('content')
<div class="page-head"><div><h1>Plano alimentar</h1><div class="muted">Detalhes do registro.</div></div><div class="actions"><a class="btn btn-secondary" href="{{ route('planos-alimentares.index') }}">Voltar</a><a class="btn btn-primary" href="{{ route('planos-alimentares.edit', $item) }}">Editar</a></div></div>
<div class="card"><div class="detail-grid"><div class="detail"><strong>Nome</strong><span>{{ data_get($item, "nome") instanceof \Carbon\CarbonInterface ? data_get($item, "nome")->format("d/m/Y") : (data_get($item, "nome") ?? "—") }}</span></div><div class="detail"><strong>Ativo</strong><span>{{ data_get($item, "ativo") instanceof \Carbon\CarbonInterface ? data_get($item, "ativo")->format("d/m/Y") : (data_get($item, "ativo") ?? "—") }}</span></div><div class="detail"><strong>Observações</strong><span>{{ data_get($item, "observacoes") instanceof \Carbon\CarbonInterface ? data_get($item, "observacoes")->format("d/m/Y") : (data_get($item, "observacoes") ?? "—") }}</span></div></div></div>
@endsection
