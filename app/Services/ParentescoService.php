<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Animal;
use App\Models\Reproducao;

/**
 * Verifica parentesco de 1º e 2º grau entre a fêmea e o reprodutor (RF 13).
 *  - 1º grau: pai e filha; mãe e filho.
 *  - 2º grau: irmãos (mesmo pai ou mesma mãe) e avô e neta.
 */
class ParentescoService
{
    /**
     * Retorna a descrição do parentesco encontrado ou null se não houver.
     */
    public function grau(?Animal $femea, ?Animal $macho): ?string
    {
        if (! $femea || ! $macho || $femea->id === $macho->id) {
            return null;
        }

        $femeaPai = $femea->id_pai ? (int) $femea->id_pai : null;
        $femeaMae = $femea->id_mae ? (int) $femea->id_mae : null;
        $machoPai = $macho->id_pai ? (int) $macho->id_pai : null;
        $machoMae = $macho->id_mae ? (int) $macho->id_mae : null;

        if ($femeaPai === (int) $macho->id) {
            return 'pai e filha (1º grau)';
        }

        if ($machoMae === (int) $femea->id) {
            return 'mãe e filho (1º grau)';
        }

        if (($femeaPai !== null && $femeaPai === $machoPai) || ($femeaMae !== null && $femeaMae === $machoMae)) {
            return 'irmãos (2º grau)';
        }

        $avosPaternos = [
            $femea->pai?->id_pai,
            $femea->mae?->id_pai,
        ];

        if (in_array((int) $macho->id, array_map('intval', array_filter($avosPaternos)), true)) {
            return 'avô e neta (2º grau)';
        }

        return null;
    }

    /**
     * Avalia o par, registra um alerta de consanguinidade (uma vez por reprodução)
     * e devolve a mensagem de aviso, ou null se não houver parentesco.
     */
    public function alertar(Reproducao $reproducao, ?Animal $femea, ?Animal $macho): ?string
    {
        $grau = $this->grau($femea, $macho);

        if ($grau === null) {
            return null;
        }

        Alerta::firstOrCreate(
            ['tipo' => 'consanguinidade', 'referencia_id' => $reproducao->id],
            [
                'data_prevista' => today()->toDateString(),
                'situacao' => 'pendente',
                'usuario_id' => auth()->id(),
            ]
        );

        return sprintf(
            'Atenção: possível consanguinidade entre a matriz %s e o reprodutor %s (%s). O registro foi salvo; confirme se o cruzamento deve ser mantido.',
            $femea->tatuagem ?: '#'.$femea->id,
            $macho->tatuagem ?: '#'.$macho->id,
            $grau
        );
    }
}
