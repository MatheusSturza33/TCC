<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Desmame;
use Illuminate\Http\Request;

class DesmameController extends Controller
{
    public function index()
    {
        $items = Desmame::with(['matriz', 'usuario'])->orderByDesc('data_realizacao')->get();

        return view('desmames.index', ['items' => $items, 'title' => 'Desmames']);
    }

    public function create()
    {
        return view('desmames.form', ['matrizes' => Animal::where('sexo', 'F')->where('tipo', 'matriz')->where('situacao', 'ativo')->orderBy('tatuagem')->get(), 'title' => 'Novo desmame', 'action' => route('desmames.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['usuario_id'] = auth()->id();
        Desmame::create($data);

        return redirect()->route('desmames.index')->with('success', 'Desmame registrado com sucesso.');
    }

    public function show(Desmame $desmame)
    {
        $desmame->load(['matriz', 'usuario']);

        return view('desmames.show', ['item' => $desmame, 'title' => 'Detalhes do desmame']);
    }

    public function edit(Desmame $desmame)
    {
        return view('desmames.form', ['item' => $desmame, 'matrizes' => Animal::where('sexo', 'F')->where('tipo', 'matriz')->orderBy('tatuagem')->get(), 'title' => 'Editar desmame', 'action' => route('desmames.update', $desmame), 'method' => 'PUT']);
    }

    public function update(Request $request, Desmame $desmame)
    {
        $desmame->update($request->validate($this->rules()));

        return redirect()->route('desmames.show', $desmame)->with('success', 'Desmame atualizado com sucesso.');
    }

    public function destroy(Desmame $desmame)
    {
        $desmame->delete();

        return redirect()->route('desmames.index')->with('success', 'Desmame excluído com sucesso.');
    }

    private function rules(): array
    {
        return ['matriz_id' => 'required|integer|exists:animais,id', 'data_realizacao' => 'required|date', 'total_leitoes_desmamados' => 'required|integer|min:0|max:10000', 'peso_medio_desmame_kg' => 'nullable|numeric|min:0.001|max:100'];
    }
}
