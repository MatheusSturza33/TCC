@extends('layouts.app')
@section('title', 'Composições raciais')
@section('topbar_title', 'Composições raciais')
@section('content')
<div class="page-head"><div><h1>Composições raciais</h1><div class="muted">Detalhes do registro.</div></div><div class="actions"><a class="btn btn-secondary" href="{{ route('animal-racas.index') }}">Voltar</a><a class="btn btn-primary" href="{{ route('animal-racas.edit', $item) }}">Editar</a></div></div>
<div class="card"><div class="detail-grid"><div class="detail"><strong>Animal</strong><span>{{ data_get($item, "animal_id") instanceof \Carbon\CarbonInterface ? data_get($item, "animal_id")->format("d/m/Y") : (data_get($item, "animal_id") ?? "—") }}</span></div><div class="detail"><strong>Raça</strong><span>{{ data_get($item, "raca_id") instanceof \Carbon\CarbonInterface ? data_get($item, "raca_id")->format("d/m/Y") : (data_get($item, "raca_id") ?? "—") }}</span></div><div class="detail"><strong>Percentual</strong><span>{{ data_get($item, "percentual") instanceof \Carbon\CarbonInterface ? data_get($item, "percentual")->format("d/m/Y") : (data_get($item, "percentual") ?? "—") }}</span></div></div></div>
@endsection
