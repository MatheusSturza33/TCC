<?php

namespace App\Http\Controllers;

use App\Models\Animal;
use App\Models\Desmame;
use App\Models\Enxerto;
use App\Models\Parto;
use App\Services\AlertaService;
use App\Services\PesagemService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DesmameController extends Controller
{
    public function index()
    {
        $items = Desmame::with(['matriz', 'usuario'])->orderByDesc('data_realizacao')->get();

        return view('desmames.index', ['items' => $items, 'title' => 'Desmames']);
    }


    public function create(Request $request)
    {
        $matrizes = $this->matrizes();
        $matriz = null;
        $parto = null;
        $leitoes = collect();
        $dataSugerida = null;
        $desmameExistente = false;

        if ($request->filled('matriz_id')) {
            $matriz = $matrizes->firstWhere('id', (int) $request->query('matriz_id'));

            if ($matriz) {
                [$parto, $leitoes] = $this->leitoesParaDesmame($matriz);

                if ($parto) {
                    $dataSugerida = AlertaService::dataSugeridaDesmame($parto->dt_inicio);
                    $desmameExistente = $this->desmameRegistrado($matriz, $parto);
                }
            }
        }

        $diaPreferencial = AlertaService::diaSemanaPreferencial();

        return view('desmames.form', [
            'matrizes' => $matrizes,
            'matriz' => $matriz,
            'parto' => $parto,
            'leitoes' => $leitoes,
            'dataSugerida' => $dataSugerida,
            'desmameExistente' => $desmameExistente,
            'diaPreferencial' => $diaPreferencial !== null ? AlertaService::nomeDiaSemana($diaPreferencial) : null,
            'modoManual' => $request->boolean('manual'),
            'title' => 'Novo desmame',
            'action' => route('desmames.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request)
    {
        if ($request->has('pesos')) {
            return $this->storeComLeitoes($request);
        }

        $data = $request->validate($this->rules());
        $data['usuario_id'] = auth()->id();
        Desmame::create($data);

        return redirect()->route('desmames.index')
            ->with('success', 'Desmame registrado com sucesso.')
            ->with('warning', $this->avisoDiaDaSemana($data['data_realizacao']));
    }

    public function show(Desmame $desmame)
    {
        $desmame->load(['matriz', 'usuario']);

        return view('desmames.show', ['item' => $desmame, 'title' => 'Detalhes do desmame']);
    }

    public function edit(Desmame $desmame)
    {
        return view('desmames.form', [
            'item' => $desmame,
            'matrizes' => Animal::where('sexo', 'F')->where('tipo', 'matriz')->orderBy('tatuagem')->get(),
            'title' => 'Editar desmame',
            'action' => route('desmames.update', $desmame),
            'method' => 'PUT',
        ]);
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

    // ---------------------------------------------------------------- internos

    private function storeComLeitoes(Request $request)
    {
        $request->validate([
            'matriz_id' => 'required|integer|exists:animais,id',
            'data_realizacao' => 'required|date',
            'pesos' => 'required|array|min:1',
            'pesos.*' => 'required|numeric|min:0.001|max:100',
        ]);

        $matriz = $this->matrizes()->firstWhere('id', (int) $request->input('matriz_id'));

        if (! $matriz) {
            throw ValidationException::withMessages(['matriz_id' => 'Selecione uma matriz ativa.']);
        }

        [$parto, $leitoes] = $this->leitoesParaDesmame($matriz);

        if (! $parto) {
            throw ValidationException::withMessages(['matriz_id' => 'Esta matriz não possui parto registrado.']);
        }

        if ($this->desmameRegistrado($matriz, $parto)) {
            throw ValidationException::withMessages(['matriz_id' => 'Já existe desmame registrado para o último parto desta matriz.']);
        }

        $dataDesmame = $request->input('data_realizacao');

        if ($dataDesmame < $parto->dt_inicio->toDateString()) {
            throw ValidationException::withMessages(['data_realizacao' => 'A data do desmame não pode ser anterior à data do parto.']);
        }

        $esperados = $leitoes->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $recebidos = collect(array_keys($request->input('pesos')))->map(fn ($id) => (int) $id)->sort()->values()->all();

        if ($esperados !== $recebidos) {
            throw ValidationException::withMessages(['pesos' => 'A lista de leitões mudou. Recarregue a página e informe o peso de todos os leitões vivos.']);
        }

        $pesos = collect($request->input('pesos'))->mapWithKeys(fn ($peso, $id) => [(int) $id => (float) $peso]);

        DB::transaction(function () use ($matriz, $leitoes, $pesos, $dataDesmame): void {
            Desmame::create([
                'matriz_id' => $matriz->id,
                'data_realizacao' => $dataDesmame,
                'total_leitoes_desmamados' => $pesos->count(),
                'peso_medio_desmame_kg' => round($pesos->avg(), 2),
                'usuario_id' => auth()->id(),
            ]);

            $pesagens = app(PesagemService::class);

            foreach ($leitoes as $leitao) {
                $pesagens->registrar($leitao, 'maternidade', $dataDesmame, $pesos[$leitao->id], auth()->id());
            }

            $matriz->update(['estado_reprodutivo' => 'desmamada']);
        });

        return redirect()->route('desmames.index')
            ->with('success', "Desmame registrado: {$pesos->count()} leitão(ões) pesado(s) individualmente.")
            ->with('warning', $this->avisoDiaDaSemana($dataDesmame));
    }

    private function matrizes(): Collection
    {
        return Animal::where('sexo', 'F')
            ->where('tipo', 'matriz')
            ->where('situacao', 'ativo')
            ->orderBy('tatuagem')
            ->get();
    }

    /**
     * 
     *
     * @return array{0: ?Parto, 1: Collection}
     */
    private function leitoesParaDesmame(Animal $matriz): array
    {
        $parto = Parto::query()
            ->where('matriz_id', $matriz->id)
            ->where('situacao', 'realizado')
            ->orderByDesc('dt_inicio')
            ->first();

        if (! $parto) {
            return [null, collect()];
        }

        $leitoes = $parto->animais()
            ->wherePivot('situacao_ao_nascer', 'vivo')
            ->where('animais.situacao', 'ativo')
            ->get();

        $recebidos = Enxerto::where('mae_adotiva_id', $matriz->id)->pluck('animal_id');
        $cedidos = Enxerto::where('mae_origem_id', $matriz->id)->pluck('animal_id');

        $adotados = Animal::query()
            ->whereIn('id', $recebidos)
            ->where('situacao', 'ativo')
            ->get();

        $leitoes = $leitoes->merge($adotados)
            ->reject(fn (Animal $leitao) => $cedidos->contains($leitao->id))
            ->unique('id')
            ->sortBy('tatuagem')
            ->values();

        return [$parto, $leitoes];
    }

    private function desmameRegistrado(Animal $matriz, Parto $parto): bool
    {
        return Desmame::query()
            ->where('matriz_id', $matriz->id)
            ->whereDate('data_realizacao', '>=', $parto->dt_inicio->toDateString())
            ->exists();
    }

  
    private function avisoDiaDaSemana(string $data): ?string
    {
        $preferencial = AlertaService::diaSemanaPreferencial();

        if ($preferencial === null) {
            return null;
        }

        $dia = (int) \Carbon\Carbon::parse($data)->dayOfWeek;

        if ($dia === $preferencial) {
            return null;
        }

        return sprintf(
            'O desmame foi registrado em %s, mas o dia preferencial configurado é %s.',
            AlertaService::nomeDiaSemana($dia),
            AlertaService::nomeDiaSemana($preferencial)
        );
    }

    private function rules(): array
    {
        return [
            'matriz_id' => 'required|integer|exists:animais,id',
            'data_realizacao' => 'required|date',
            'total_leitoes_desmamados' => 'required|integer|min:0|max:10000',
            'peso_medio_desmame_kg' => 'nullable|numeric|min:0.001|max:100',
        ];
    }
}
