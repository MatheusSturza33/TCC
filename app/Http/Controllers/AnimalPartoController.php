<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\AnimalParto;
use App\Models\Parto;
use Illuminate\Http\Request;

class AnimalPartoController extends Controller
{
    public function index()
    {
        $items = AnimalParto::with(['animal', 'parto'])->orderByDesc('id')->get();

        return view('animal-partos.index', ['items' => $items, 'title' => 'Vínculos de partos']);
    }

    public function create()
    {
        return view('animal-partos.form', ['animais' => Animal::orderBy('tatuagem')->get(), 'partos' => Parto::with('matriz')->orderByDesc('dt_inicio')->get(), 'title' => 'Novo vínculo de parto', 'action' => route('animal-partos.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        AnimalParto::create($data);

        return redirect()->route('animal-partos.index')->with('success', 'Vínculo criado com sucesso.');
    }

    public function show(AnimalParto $animalParto)
    {
        $animalParto->load(['animal', 'parto.matriz']);

        return view('animal-partos.show', ['item' => $animalParto, 'title' => 'Vínculo de parto']);
    }

    public function edit(AnimalParto $animalParto)
    {
        return view('animal-partos.form', ['item' => $animalParto, 'animais' => Animal::orderBy('tatuagem')->get(), 'partos' => Parto::with('matriz')->orderByDesc('dt_inicio')->get(), 'title' => 'Editar vínculo', 'action' => route('animal-partos.update', $animalParto), 'method' => 'PUT']);
    }

    public function update(Request $request, AnimalParto $animalParto)
    {
        $animalParto->update($request->validate($this->rules($animalParto)));

        return redirect()->route('animal-partos.show', $animalParto)->with('success', 'Vínculo atualizado com sucesso.');
    }

    public function destroy(AnimalParto $animalParto)
    {
        $animalParto->delete();

        return redirect()->route('animal-partos.index')->with('success', 'Vínculo excluído com sucesso.');
    }

    private function rules(?AnimalParto $item = null): array
    {
        return ['animal_id' => 'required|integer|exists:animais,id', 'parto_id' => 'required|integer|exists:partos,id', 'hora_nascimento' => 'nullable|date_format:H:i', 'peso_kg' => 'nullable|numeric|min:0.001|max:10', 'situacao_ao_nascer' => 'required|in:vivo,natimorto,mumificado'];
    }
}
