<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Destino;
use App\Models\Saida;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SaidaController extends Controller
{
    public function index()
    {
        $items = Saida::with(['animal', 'destino', 'usuario'])->orderByDesc('data')->get();

        return view('saidas.index', ['items' => $items, 'title' => 'Saídas']);
    }

    public function create()
    {
        return view('saidas.form', ['animais' => Animal::where('situacao', 'ativo')->orderBy('tatuagem')->get(), 'destinos' => Destino::orderBy('nome')->get(), 'title' => 'Nova saída', 'action' => route('saidas.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['usuario_id'] = auth()->id();
        $saida = Saida::create($data);
        Animal::whereKey($data['animal_id'])->update(['situacao' => $data['motivo'] === 'morte' ? 'morto' : 'vendido']);

        return redirect()->route('saidas.show', $saida)->with('success', 'Saída registrada com sucesso.');
    }

    public function show(Saida $saida)
    {
        $saida->load(['animal', 'destino', 'usuario']);

        return view('saidas.show', ['item' => $saida, 'title' => 'Detalhes da saída']);
    }

    public function edit(Saida $saida)
    {
        return view('saidas.form', ['item' => $saida, 'animais' => Animal::orderBy('tatuagem')->get(), 'destinos' => Destino::orderBy('nome')->get(), 'title' => 'Editar saída', 'action' => route('saidas.update', $saida), 'method' => 'PUT']);
    }

    public function update(Request $request, Saida $saida)
    {
        $data = $request->validate($this->rules());
        $saida->update($data);

        return redirect()->route('saidas.show', $saida)->with('success', 'Saída atualizada com sucesso.');
    }

    public function destroy(Saida $saida)
    {
        $saida->delete();

        return redirect()->route('saidas.index')->with('success', 'Saída excluída com sucesso.');
    }

    private function rules(): array
    {
        return ['animal_id' => 'required|integer|exists:animais,id', 'data' => 'required|date', 'motivo' => ['required', Rule::in(['abate', 'venda', 'morte', 'transferencia', 'outro'])], 'peso_saida_kg' => 'nullable|numeric|min:0.001|max:1000', 'destino_id' => 'nullable|integer|exists:destinos,id'];
    }
}
