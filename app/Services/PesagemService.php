<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Pesagem;
use Illuminate\Support\Facades\DB;

class PesagemService
{
    /**
     * Registra uma pesagem calculando o ganho de peso (GP) e o ganho médio diário (GMD)
     * em relação à pesagem anterior. Se o animal não tem pesagem anterior, usa o peso
     * ao nascer (tabela animal_parto) e a data de nascimento como referência.
     */
    public function registrar(Animal $animal, string $fase, string $data, float $peso, ?int $usuarioId = null): Pesagem
    {
        $anterior = Pesagem::query()
            ->where('animal_id', $animal->id)
            ->where('data', '<=', $data)
            ->orderByDesc('data')
            ->orderByDesc('id')
            ->first();

        $pesoReferencia = null;
        $dataReferencia = null;

        if ($anterior) {
            $pesoReferencia = (float) $anterior->peso_kg;
            $dataReferencia = $anterior->data;
        } elseif ($animal->data_nascimento) {
            $nascimento = DB::table('animal_parto')->where('animal_id', $animal->id)->value('peso_kg');

            if ($nascimento !== null) {
                $pesoReferencia = (float) $nascimento;
                $dataReferencia = $animal->data_nascimento;
            }
        }

        $gp = null;
        $gmd = null;

        if ($pesoReferencia !== null && $dataReferencia !== null) {
            $ganho = $peso - $pesoReferencia;
            $dias = (int) abs($dataReferencia->diffInDays($data));
            $gp = round($ganho, 3);
            $gmd = $dias > 0 ? round($ganho / $dias, 3) : null;
        }

        return Pesagem::create([
            'animal_id' => $animal->id,
            'fase' => $fase,
            'data' => $data,
            'peso_kg' => $peso,
            'gp_kg' => $gp,
            'gmd_kg' => $gmd,
            'usuario_id' => $usuarioId,
        ]);
    }
}
