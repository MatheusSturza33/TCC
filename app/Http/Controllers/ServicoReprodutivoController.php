<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Reproducao;
use App\Models\ServicoReprodutivo;
use App\Services\ParentescoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServicoReprodutivoController extends Controller
{
    public function index()
    {
        $items = ServicoReprodutivo::with(['reproducao.femea', 'reprodutor'])->orderByDesc('data')->get();

        return view('servicos-reprodutivos.index', ['items' => $items, 'title' => 'Serviços reprodutivos']);
    }

    public function create()
    {
        return view('servicos-reprodutivos.form', ['reproducoes' => Reproducao::with('femea')->orderByDesc('id')->get(), 'reprodutores' => Animal::where('sexo', 'M')->where('tipo', 'reprodutor')->where('situacao', 'ativo')->orderBy('tatuagem')->get(), 'title' => 'Novo serviço reprodutivo', 'action' => route('servicos-reprodutivos.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        $servico = ServicoReprodutivo::create($request->validate($this->rules()));

        return redirect()->route('servicos-reprodutivos.index')
            ->with('success', 'Serviço reprodutivo registrado com sucesso.')
            ->with('warning', $this->avisoParentesco($servico));
    }

    public function show(ServicoReprodutivo $servicoReprodutivo)
    {
        $servicoReprodutivo->load(['reproducao.femea', 'reprodutor']);

        return view('servicos-reprodutivos.show', ['item' => $servicoReprodutivo, 'title' => 'Serviço reprodutivo']);
    }

    public function edit(ServicoReprodutivo $servicoReprodutivo)
    {
        return view('servicos-reprodutivos.form', ['item' => $servicoReprodutivo, 'reproducoes' => Reproducao::with('femea')->orderByDesc('id')->get(), 'reprodutores' => Animal::where('sexo', 'M')->where('tipo', 'reprodutor')->orderBy('tatuagem')->get(), 'title' => 'Editar serviço reprodutivo', 'action' => route('servicos-reprodutivos.update', $servicoReprodutivo), 'method' => 'PUT']);
    }

    public function update(Request $request, ServicoReprodutivo $servicoReprodutivo)
    {
        $servicoReprodutivo->update($request->validate($this->rules()));

        return redirect()->route('servicos-reprodutivos.show', $servicoReprodutivo)
            ->with('success', 'Serviço atualizado com sucesso.')
            ->with('warning', $this->avisoParentesco($servicoReprodutivo->fresh()));
    }

    public function destroy(ServicoReprodutivo $servicoReprodutivo)
    {
        $servicoReprodutivo->delete();

        return redirect()->route('servicos-reprodutivos.index')->with('success', 'Serviço excluído com sucesso.');
    }

    private function avisoParentesco(ServicoReprodutivo $servico): ?string
    {
        $servico->loadMissing(['reproducao.femea', 'reprodutor']);

        if (! $servico->reproducao) {
            return null;
        }

        return app(ParentescoService::class)
            ->alertar($servico->reproducao, $servico->reproducao->femea, $servico->reprodutor);
    }

    private function rules(): array
    {
        return ['reproducao_id' => 'required|integer|exists:reproducoes,id', 'tipo' => ['required', Rule::in(['natural', 'inseminacao_artificial', 'monta'])], 'data' => 'required|date', 'reprodutor_id' => 'nullable|integer|exists:animais,id', 'numero_tentativa' => 'required|integer|min:1'];
    }
}
