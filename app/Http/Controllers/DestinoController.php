<?php

namespace App\Http\Controllers;

use App\Models\Destino;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DestinoController extends Controller
{
    public function index()
    {
        $items = Destino::withCount('saidas')->orderBy('nome')->get();

        return view('destinos.index', ['items' => $items, 'title' => 'Destinos']);
    }

    public function create()
    {
        return view('destinos.form', ['title' => 'Novo destino', 'action' => route('destinos.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        Destino::create($request->validate($this->rules()));

        return redirect()->route('destinos.index')->with('success', 'Destino criado com sucesso.');
    }

    public function show(Destino $destino)
    {
        $destino->loadCount('saidas');

        return view('destinos.show', ['item' => $destino, 'title' => 'Destino']);
    }

    public function edit(Destino $destino)
    {
        return view('destinos.form', ['item' => $destino, 'title' => 'Editar destino', 'action' => route('destinos.update', $destino), 'method' => 'PUT']);
    }

    public function update(Request $request, Destino $destino)
    {
        $destino->update($request->validate($this->rules()));

        return redirect()->route('destinos.show', $destino)->with('success', 'Destino atualizado com sucesso.');
    }

    public function destroy(Destino $destino)
    {
        if ($destino->saidas()->exists()) {
            return redirect()->route('destinos.index')->with('error', 'Não é possível excluir um destino utilizado em saídas.');
        } $destino->delete();

        return redirect()->route('destinos.index')->with('success', 'Destino excluído com sucesso.');
    }

    private function rules(): array
    {
        return ['nome' => 'required|string|max:255', 'tipo' => ['required', Rule::in(['abate', 'venda', 'morte', 'transferencia', 'outro'])]];
    }
}
