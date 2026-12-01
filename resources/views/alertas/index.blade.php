@extends('layouts.app')
@section('title', 'Alertas')
@section('topbar_title', 'Alertas')
@section('content')
<div class="page-head"><div><h1>Alertas</h1><div class="muted">Consulte e gerencie os registros de alerta.</div></div><a class="btn btn-primary" href="{{ route('alertas.create') }}">Novo registro</a></div>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Tipo</th><th>Descrição</th><th>Data prevista</th><th>Situação</th><th>Ações</th></tr></thead><tbody>@forelse($items as $item)<tr><td>{{ ucfirst($item->tipo) }}</td><td>{{ $item->descricao() }}@if($item->urgente()) <span class="badge badge-red">Urgente</span>@endif</td><td>{{ $item->data_prevista?->format('d/m/Y') ?? '—' }}</td><td>{{ ucfirst($item->situacao) }}</td><td><div class="actions"><a class="btn btn-secondary" href="{{ route('alertas.show', $item) }}">Ver</a><a class="btn btn-secondary" href="{{ route('alertas.edit', $item) }}">Editar</a><form method="POST" action="{{ route('alertas.destroy', $item) }}" onsubmit="return confirm('Excluir este registro?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Excluir</button></form></div></td></tr>@empty<tr><td colspan="5" class="muted">Nenhum registro encontrado.</td></tr>@endforelse</tbody></table></div></div>
@endsection
