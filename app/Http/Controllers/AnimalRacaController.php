<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\AnimalRaca;
use App\Models\Raca;
use Illuminate\Http\Request;

class AnimalRacaController extends Controller
{
    public function index()
    {
        $items = AnimalRaca::with(['animal', 'raca'])->orderByDesc('id')->get();

        return view('animal-racas.index', ['items' => $items, 'title' => 'Composições raciais']);
    }

    public function create()
    {
        return view('animal-racas.form', ['animais' => Animal::orderBy('tatuagem')->get(), 'racas' => Raca::orderBy('nome')->get(), 'title' => 'Nova composição racial', 'action' => route('animal-racas.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        AnimalRaca::updateOrCreate(['animal_id' => $data['animal_id'], 'raca_id' => $data['raca_id']], $data);

        return redirect()->route('animal-racas.index')->with('success', 'Composição racial salva com sucesso.');
    }

    public function show(AnimalRaca $animalRaca)
    {
        $animalRaca->load(['animal', 'raca']);

        return view('animal-racas.show', ['item' => $animalRaca, 'title' => 'Composição racial']);
    }

    public function edit(AnimalRaca $animalRaca)
    {
        $animalRaca->load(['animal', 'raca']);

        return view('animal-racas.form', ['item' => $animalRaca, 'animais' => Animal::orderBy('tatuagem')->get(), 'racas' => Raca::orderBy('nome')->get(), 'title' => 'Editar composição racial', 'action' => route('animal-racas.update', $animalRaca), 'method' => 'PUT']);
    }

    public function update(Request $request, AnimalRaca $animalRaca)
    {
        $animalRaca->update($request->validate($this->rules()));

        return redirect()->route('animal-racas.show', $animalRaca)->with('success', 'Composição atualizada com sucesso.');
    }

    public function destroy(AnimalRaca $animalRaca)
    {
        $animalRaca->delete();

        return redirect()->route('animal-racas.index')->with('success', 'Composição excluída com sucesso.');
    }

    private function rules(): array
    {
        return ['animal_id' => 'required|integer|exists:animais,id', 'raca_id' => 'required|integer|exists:racas,id', 'percentual' => 'required|numeric|min:0.01|max:100'];
    }
}
