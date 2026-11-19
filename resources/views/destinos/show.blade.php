@extends('layouts.app')
@section('title', 'Destinos')
@section('topbar_title', 'Destinos')
@section('content')
<div class="page-head"><div><h1>Destinos</h1><div class="muted">Detalhes do registro.</div></div><div class="actions"><a class="btn btn-secondary" href="{{ route('destinos.index') }}">Voltar</a><a class="btn btn-primary" href="{{ route('destinos.edit', $item) }}">Editar</a></div></div>
<div class="card"><div class="detail-grid"><div class="detail"><strong>Nome</strong><span>{{ data_get($item, "nome") instanceof \Carbon\CarbonInterface ? data_get($item, "nome")->format("d/m/Y") : (data_get($item, "nome") ?? "—") }}</span></div><div class="detail"><strong>Tipo</strong><span>{{ data_get($item, "tipo") instanceof \Carbon\CarbonInterface ? data_get($item, "tipo")->format("d/m/Y") : (data_get($item, "tipo") ?? "—") }}</span></div><div class="detail"><strong>Saídas</strong><span>{{ data_get($item, "saidas_count") instanceof \Carbon\CarbonInterface ? data_get($item, "saidas_count")->format("d/m/Y") : (data_get($item, "saidas_count") ?? "—") }}</span></div></div></div>
@endsection
