<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlanoAlimentar extends Model
{
    use HasFactory;

    protected $table = 'planos_alimentares';

    public $timestamps = false;

    protected $fillable = [
        'nome',
        'tipo',
        'observacoes',
        'ativo',
        'usuario_id',
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];

  
    public const GESTACAO_DIA_INICIAL = 0;
    public const GESTACAO_DIA_FINAL = 114;

    public function exigeCoberturaGestacao(): bool
    {
        return $this->tipo === 'gestacao';
    }

    /**
     * 
     *
     * @return array<int, array{0:int, 1:int}>
     */
    public function lacunasDeCobertura(): array
    {
        $inicio = self::GESTACAO_DIA_INICIAL;
        $fim = self::GESTACAO_DIA_FINAL;

        $periodos = $this->periodos()
            ->orderBy('dia_inicio')
            ->orderBy('dia_fim')
            ->get(['dia_inicio', 'dia_fim']);

        $lacunas = [];
        $proximo = $inicio;

        foreach ($periodos as $periodo) {
            if ($periodo->dia_fim < $proximo) {
                continue;
            }

            if ($periodo->dia_inicio > $proximo) {
                $lacunas[] = [$proximo, min($periodo->dia_inicio - 1, $fim)];
            }

            $proximo = max($proximo, $periodo->dia_fim + 1);

            if ($proximo > $fim) {
                break;
            }
        }

        if ($proximo <= $fim) {
            $lacunas[] = [$proximo, $fim];
        }

        return $lacunas;
    }

    public function coberturaGestacaoCompleta(): bool
    {
        return $this->lacunasDeCobertura() === [];
    }

   
    public function mensagemCobertura(): ?string
    {
        $lacunas = $this->lacunasDeCobertura();

        if ($lacunas === []) {
            return null;
        }

        $faixas = collect($lacunas)
            ->map(fn (array $l) => $l[0] === $l[1] ? (string) $l[0] : "{$l[0]} a {$l[1]}")
            ->implode(', ');

        return sprintf(
            'A ficha "%s" não cobre continuamente os dias %d a %d da gestação. Dias sem cobertura: %s.',
            $this->nome,
            self::GESTACAO_DIA_INICIAL,
            self::GESTACAO_DIA_FINAL,
            $faixas
        );
    }

    public function periodos()
    {
        return $this->hasMany(
            PeriodoPlano::class,
            'plano_alimentar_id'
        );
    }

    public function matrizes()
    {
        return $this->hasMany(
            MatrizPlano::class,
            'plano_alimentar_id'
        );
    }

    public function usuario()
    {
        return $this->belongsTo(
            User::class,
            'usuario_id'
        );
    }
}