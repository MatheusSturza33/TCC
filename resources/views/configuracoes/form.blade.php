@extends('layouts.app')
@section('title', $title)
@section('topbar_title', 'Configuração')
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><div class="muted">Preencha os dados do cadastro.</div></div><a class="btn btn-secondary" href="{{ route('configuracoes.index') }}">Voltar</a></div>
<div class="card"><form method="POST" action="{{ $action }}">@csrf @if($method === 'PUT') @method('PUT') @endif<div class="form-grid"><div class="field"><label for="chave">Chave</label><input id="chave" type="text" name="chave" value="{{ old('chave', $item->chave ?? '') }}" required>@error('chave')<span class="error">{{ $message }}</span>@enderror</div><div class="field"><label for="valor">Valor</label><input id="valor" type="text" name="valor" value="{{ old('valor', $item->valor ?? '') }}" required>@error('valor')<span class="error">{{ $message }}</span>@enderror</div></div><div class="form-actions"><button class="btn btn-primary" type="submit">Salvar</button><a class="btn btn-secondary" href="{{ route('configuracoes.index') }}">Cancelar</a></div></form></div>
@endsection
