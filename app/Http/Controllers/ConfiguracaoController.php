<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConfiguracaoController extends Controller
{
    public function index()
    {
        $items = Configuracao::orderBy('chave')->get();

        return view('configuracoes.index', ['items' => $items, 'title' => 'Configurações']);
    }

    public function create()
    {
        return view('configuracoes.form', ['title' => 'Nova configuração', 'action' => route('configuracoes.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        Configuracao::create($request->validate($this->rules()));

        return redirect()->route('configuracoes.index')->with('success', 'Configuração criada com sucesso.');
    }

    public function show(Configuracao $configuracao)
    {
        return view('configuracoes.show', ['item' => $configuracao, 'title' => 'Configuração']);
    }

    public function edit(Configuracao $configuracao)
    {
        return view('configuracoes.form', ['item' => $configuracao, 'title' => 'Editar configuração', 'action' => route('configuracoes.update', $configuracao), 'method' => 'PUT']);
    }

    public function update(Request $request, Configuracao $configuracao)
    {
        $configuracao->update($request->validate($this->rules($configuracao)));

        return redirect()->route('configuracoes.show', $configuracao)->with('success', 'Configuração atualizada com sucesso.');
    }

    public function destroy(Configuracao $configuracao)
    {
        $configuracao->delete();

        return redirect()->route('configuracoes.index')->with('success', 'Configuração excluída com sucesso.');
    }

    private function rules(?Configuracao $item = null): array
    {
        return ['chave' => ['required', 'string', 'max:255', Rule::unique('configuracoes', 'chave')->ignore($item)], 'valor' => 'required|string|max:1000'];
    }
}
