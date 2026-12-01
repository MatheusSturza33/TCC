@extends('layouts.app')
@section('title', $title)
@section('topbar_title', 'Desmame')
@section('content')
<div class="page-head"><div><h1>{{ $title }}</h1><div class="muted">Preencha os dados do cadastro.</div></div><a class="btn btn-secondary" href="{{ route('desmames.index') }}">Voltar</a></div>

@php($manual = isset($item) || ($modoManual ?? false))

@if($manual)

<div class="card"><form method="POST" action="{{ $action }}">@csrf @if($method === 'PUT') @method('PUT') @endif<div class="form-grid"><div class="field"><label for="matriz_id">Matriz</label><select id="matriz_id" name="matriz_id" required><option value="">Selecione</option>@foreach($matrizes as $option)<option value="{{ $option->id }}" @selected((string) old('matriz_id', $item->matriz_id ?? request('matriz_id', '')) === (string) $option->id)>#{{ $option->id }} — {{ $option->tatuagem }}</option>@endforeach</select>@error('matriz_id')<span class="error">{{ $message }}</span>@enderror</div><div class="field"><label for="data_realizacao">Data de realização</label><input id="data_realizacao" type="date" name="data_realizacao" value="{{ old('data_realizacao', isset($item) ? $item->data_realizacao?->format('Y-m-d') : '') }}" required>@error('data_realizacao')<span class="error">{{ $message }}</span>@enderror</div><div class="field"><label for="total_leitoes_desmamados">Total de leitões desmamados</label><input id="total_leitoes_desmamados" type="number" name="total_leitoes_desmamados" value="{{ old('total_leitoes_desmamados', $item->total_leitoes_desmamados ?? '') }}" required>@error('total_leitoes_desmamados')<span class="error">{{ $message }}</span>@enderror</div><div class="field"><label for="peso_medio_desmame_kg">Peso médio no desmame (kg)</label><input id="peso_medio_desmame_kg" type="number" step="0.01" name="peso_medio_desmame_kg" value="{{ old('peso_medio_desmame_kg', $item->peso_medio_desmame_kg ?? '') }}">@error('peso_medio_desmame_kg')<span class="error">{{ $message }}</span>@enderror</div></div><div class="form-actions"><button class="btn btn-primary" type="submit">Salvar</button><a class="btn btn-secondary" href="{{ route('desmames.index') }}">Cancelar</a></div></form></div>
@else

<div class="card"><form method="GET" action="{{ route('desmames.create') }}"><div class="form-grid"><div class="field"><label for="matriz_id">Matriz</label><select id="matriz_id" name="matriz_id" required onchange="this.form.submit()"><option value="">Selecione</option>@foreach($matrizes as $option)<option value="{{ $option->id }}" @selected(($matriz->id ?? null) === $option->id)>#{{ $option->id }} — {{ $option->tatuagem }}</option>@endforeach</select></div></div><div class="form-actions"><button class="btn btn-secondary" type="submit">Carregar leitões</button></div></form></div>

@if($matriz && ! $parto)
<div class="card"><div class="card-body">Esta matriz não possui parto registrado, então não há leitões para listar. <a class="link" href="{{ route('desmames.create', ['manual' => 1, 'matriz_id' => $matriz->id]) }}">Registrar desmame manualmente</a>.</div></div>
@endif

@if($matriz && $parto && $desmameExistente)
<div class="card"><div class="card-body">Já existe desmame registrado para o último parto desta matriz ({{ $parto->dt_inicio->format('d/m/Y') }}). Consulte a lista de desmames.</div></div>
@endif

@if($matriz && $parto && ! $desmameExistente)

<div class="card"><div class="card-header"><div class="card-icon">+</div><span class="card-title">Leitões vivos da matriz {{ $matriz->tatuagem ?: '#'.$matriz->id }}</span></div>
<div class="card-body"><div class="muted">Parto em {{ $parto->dt_inicio->format('d/m/Y') }}. Natimortos e mumificados não são listados. Data sugerida pelo período de lactação: <strong>{{ $dataSugerida->format('d/m/Y') }}</strong>@if($diaPreferencial) ({{ $diaPreferencial }}, dia preferencial)@endif.</div></div>
@if($leitoes->isEmpty())
<div class="card-body">Nenhum leitão vivo e ativo encontrado para este parto. <a class="link" href="{{ route('desmames.create', ['manual' => 1, 'matriz_id' => $matriz->id]) }}">Registrar desmame manualmente</a>.</div>
@else
<form method="POST" action="{{ $action }}">@csrf
<input type="hidden" name="matriz_id" value="{{ $matriz->id }}">
<div class="card-body"><div class="form-grid"><div class="field"><label for="data_realizacao">Data de realização</label><input id="data_realizacao" type="date" name="data_realizacao" value="{{ old('data_realizacao', $dataSugerida->format('Y-m-d')) }}" required>@error('data_realizacao')<span class="error">{{ $message }}</span>@enderror</div></div>
@error('pesos')<span class="error">{{ $message }}</span>@enderror
@error('matriz_id')<span class="error">{{ $message }}</span>@enderror</div>
<div class="table-wrap"><table class="table"><thead><tr><th>Leitão</th><th>Sexo</th><th>Peso no desmame (kg)</th></tr></thead><tbody>
@foreach($leitoes as $leitao)
<tr><td>#{{ $leitao->id }} — {{ $leitao->tatuagem }}</td><td>{{ $leitao->sexo }}</td><td><input type="number" step="0.001" min="0.001" max="100" name="pesos[{{ $leitao->id }}]" value="{{ old('pesos.'.$leitao->id) }}" required>@error('pesos.'.$leitao->id)<span class="error">{{ $message }}</span>@enderror</td></tr>
@endforeach
</tbody></table></div>
<div class="card-body"><div class="form-actions"><button class="btn btn-primary" type="submit">Registrar desmame</button><a class="btn btn-secondary" href="{{ route('desmames.index') }}">Cancelar</a></div></div>
</form>
@endif
</div>
@endif
@endif
@endsection
