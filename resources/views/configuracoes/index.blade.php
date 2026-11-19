@extends('layouts.app')
@section('title', 'Configurações')
@section('topbar_title', 'Configurações')
@section('content')
<div class="page-head"><div><h1>Configurações</h1><div class="muted">Gerencie os registros de configurações.</div></div><a class="btn btn-primary" href="{{ route('configuracoes.create') }}">Novo registro</a></div>
<div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Chave</th><th>Valor</th><th>Ações</th></tr></thead><tbody>@forelse($items as $item)<tr><td>{{ data_get($item, 'chave') instanceof \Carbon\CarbonInterface ? data_get($item, 'chave')->format('d/m/Y') : (data_get($item, 'chave') ?? '—') }}</td><td>{{ data_get($item, 'valor') instanceof \Carbon\CarbonInterface ? data_get($item, 'valor')->format('d/m/Y') : (data_get($item, 'valor') ?? '—') }}</td><td><div class="actions"><a class="btn btn-secondary" href="{{ route('configuracoes.show', $item) }}">Ver</a><a class="btn btn-secondary" href="{{ route('configuracoes.edit', $item) }}">Editar</a><form method="POST" action="{{ route('configuracoes.destroy', $item) }}" onsubmit="return confirm('Excluir este registro?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">Excluir</button></form></div></td></tr>@empty<tr><td colspan="3" class="muted">Nenhum registro encontrado.</td></tr>@endforelse</tbody></table></div></div>
@endsection
