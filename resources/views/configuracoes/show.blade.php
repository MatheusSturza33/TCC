@extends('layouts.app')
@section('title', 'Configurações')
@section('topbar_title', 'Configurações')
@section('content')
<div class="page-head"><div><h1>Configurações</h1><div class="muted">Detalhes do registro.</div></div><div class="actions"><a class="btn btn-secondary" href="{{ route('configuracoes.index') }}">Voltar</a><a class="btn btn-primary" href="{{ route('configuracoes.edit', $item) }}">Editar</a></div></div>
<div class="card"><div class="detail-grid"><div class="detail"><strong>Chave</strong><span>{{ data_get($item, "chave") instanceof \Carbon\CarbonInterface ? data_get($item, "chave")->format("d/m/Y") : (data_get($item, "chave") ?? "—") }}</span></div><div class="detail"><strong>Valor</strong><span>{{ data_get($item, "valor") instanceof \Carbon\CarbonInterface ? data_get($item, "valor")->format("d/m/Y") : (data_get($item, "valor") ?? "—") }}</span></div></div></div>
@endsection
