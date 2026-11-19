<?php

namespace App\Http\Controllers;

use App\Models\GrupoMonta;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GrupoMontaController extends Controller
{
    public function index()
    {
        $items = GrupoMonta::withCount('femeas')->orderByDesc('id')->get();

        return view('grupos-monta.index', ['items' => $items, 'title' => 'Grupos de monta']);
    }

    public function create()
    {
        return view('grupos-monta.form', ['title' => 'Novo grupo de monta', 'action' => route('grupos-monta.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['usuario_id'] = auth()->id();
        GrupoMonta::create($data);

        return redirect()->route('grupos-monta.index')->with('success', 'Grupo de monta criado com sucesso.');
    }

    public function show(GrupoMonta $grupoMonta)
    {
        $grupoMonta->loadCount('femeas');

        return view('grupos-monta.show', ['item' => $grupoMonta, 'title' => 'Grupo de monta']);
    }

    public function edit(GrupoMonta $grupoMonta)
    {
        return view('grupos-monta.form', ['item' => $grupoMonta, 'title' => 'Editar grupo de monta', 'action' => route('grupos-monta.update', $grupoMonta), 'method' => 'PUT']);
    }

    public function update(Request $request, GrupoMonta $grupoMonta)
    {
        $grupoMonta->update($request->validate($this->rules()));

        return redirect()->route('grupos-monta.show', $grupoMonta)->with('success', 'Grupo atualizado com sucesso.');
    }

    public function destroy(GrupoMonta $grupoMonta)
    {
        if ($grupoMonta->femeas()->exists()) {
            return redirect()->route('grupos-monta.index')->with('error', 'Não é possível excluir um grupo com reproduções vinculadas.');
        } $grupoMonta->delete();

        return redirect()->route('grupos-monta.index')->with('success', 'Grupo excluído com sucesso.');
    }

    private function rules(): array
    {
        return ['identificacao' => 'required|string|max:255', 'semana_referencia' => 'required|string|max:255', 'situacao' => ['required', Rule::in(['programado', 'em_servico', 'encerrado', 'cancelado'])], 'data_fim' => 'nullable|date'];
    }
}
