@extends('layouts.app')
@section('title', $title)
@section('topbar_title', 'Destino')
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><div class="muted">Preencha os dados do cadastro.</div></div><a class="btn btn-secondary" href="{{ route('destinos.index') }}">Voltar</a></div>
<div class="card"><form method="POST" action="{{ $action }}">@csrf @if($method === 'PUT') @method('PUT') @endif<div class="form-grid"><div class="field"><label for="nome">Nome</label><input id="nome" type="text" name="nome" value="{{ old('nome', $item->nome ?? '') }}" required>@error('nome')<span class="error">{{ $message }}</span>@enderror</div><div class="field"><label for="tipo">Tipo</label><select id="tipo" name="tipo" required><option value="">Selecione</option><option value="abate">Abate</option><option value="venda">Venda</option><option value="morte">Morte</option><option value="transferencia">Transferência</option><option value="outro">Outro</option></select>@error('tipo')<span class="error">{{ $message }}</span>@enderror</div></div><div class="form-actions"><button class="btn btn-primary" type="submit">Salvar</button><a class="btn btn-secondary" href="{{ route('destinos.index') }}">Cancelar</a></div></form></div>
@endsection
