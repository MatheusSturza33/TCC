<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\AplicacaoVacina;
use App\Models\Configuracao;
use App\Models\Desmame;
use App\Models\Parto;
use App\Models\Reproducao;
use Carbon\Carbon;

/**
 * Geração automática e encerramento dos alertas do sistema (RF 06).
 * Os alertas são persistentes: ficam pendentes (e visíveis no painel) até serem resolvidos.
 */
class AlertaService
{
    private const DIAS_SEMANA = [
        'domingo' => 0,
        'segunda' => 1,
        'terca' => 2,
        'quarta' => 3,
        'quinta' => 4,
        'sexta' => 5,
        'sabado' => 6,
    ];

    /**
     * Executa todas as rotinas e devolve a quantidade de alertas novos por tipo.
     *
     * @return array{parto:int, desmame:int, vacina:int, encerrados:int}
     */
    public function gerarTodos(): array
    {
        return [
            'parto' => $this->gerarAlertasParto(),
            'desmame' => $this->gerarAlertasDesmame(),
            'vacina' => $this->gerarAlertasVacina(),
            'encerrados' => $this->encerrarResolvidos(),
        ];
    }

    /**
     * Parto previsto: reproduções com gestação confirmada e parto previsto
     * dentro da janela configurada (padrão: 90 dias). Partos atrasados continuam pendentes.
     */
    public function gerarAlertasParto(): int
    {
        $janela = (int) Configuracao::valor('dias_alerta_parto', 90);
        $limite = today()->addDays($janela)->toDateString();

        $reproducoes = Reproducao::query()
            ->where('situacao', 'confirmada')
            ->whereNotNull('previsao_parto')
            ->whereDate('previsao_parto', '<=', $limite)
            ->get();

        $novos = 0;

        foreach ($reproducoes as $reproducao) {
            $novos += $this->registrar('parto', $reproducao->id, $reproducao->previsao_parto);
        }

        return $novos;
    }

    /**
     * Desmame previsto: com antecedência (padrão: 2 dias) em relação à data sugerida,
     * e reemitido diariamente (permanece pendente) até o desmame ser registrado.
     */
    public function gerarAlertasDesmame(): int
    {
        $antecedencia = (int) Configuracao::valor('dias_antecedencia_desmame', 2);

        $partos = Parto::query()
            ->with('matriz')
            ->where('situacao', 'realizado')
            ->where('tipo', '!=', 'aborto')
            ->where('total_vivos', '>', 0)
            ->get();

        $novos = 0;

        foreach ($partos as $parto) {
            if (! $parto->matriz || $parto->matriz->situacao !== 'ativo') {
                continue;
            }

            if ($this->desmameRegistrado($parto)) {
                continue;
            }

            $data = self::dataSugeridaDesmame($parto->dt_inicio);

            if (today()->lt($data->copy()->subDays($antecedencia))) {
                continue;
            }

            $novos += $this->registrar('desmame', $parto->id, $data);
        }

        return $novos;
    }

    /**
     * Vacinação pendente: reforço com data próxima (padrão: 7 dias) ou vencido,
     * sem uma aplicação posterior da mesma vacina no mesmo animal.
     */
    public function gerarAlertasVacina(): int
    {
        $antecedencia = (int) Configuracao::valor('dias_antecedencia_vacina', 7);
        $limite = today()->addDays($antecedencia)->toDateString();

        $aplicacoes = AplicacaoVacina::query()
            ->with(['animal', 'vacina'])
            ->whereNotNull('proxima_dose')
            ->whereDate('proxima_dose', '<=', $limite)
            ->get();

        $novos = 0;

        foreach ($aplicacoes as $aplicacao) {
            if (! $aplicacao->animal || $aplicacao->animal->situacao !== 'ativo') {
                continue;
            }

            if ($aplicacao->vacina && ! $aplicacao->vacina->ativa) {
                continue;
            }

            if ($this->reforcoAplicado($aplicacao)) {
                continue;
            }

            $novos += $this->registrar('vacina', $aplicacao->id, $aplicacao->proxima_dose);
        }

        return $novos;
    }

    /**
     * Encerra os alertas pendentes cuja causa já foi resolvida.
     */
    public function encerrarResolvidos(): int
    {
        $encerrados = 0;

        $pendentes = Alerta::query()
            ->where('situacao', 'pendente')
            ->whereIn('tipo', ['parto', 'desmame', 'vacina'])
            ->get();

        foreach ($pendentes as $alerta) {
            $novaSituacao = match ($alerta->tipo) {
                'parto' => $this->situacaoAlertaParto($alerta),
                'desmame' => $this->situacaoAlertaDesmame($alerta),
                'vacina' => $this->situacaoAlertaVacina($alerta),
                default => null,
            };

            if ($novaSituacao !== null) {
                $alerta->update(['situacao' => $novaSituacao]);
                $encerrados++;
            }
        }

        return $encerrados;
    }

    /**
     * Texto legível do alerta, para listagens e painel.
     */
    public function descricao(Alerta $alerta): string
    {
        $data = $alerta->data_prevista?->format('d/m/Y');

        switch ($alerta->tipo) {
            case 'parto':
                $reproducao = Reproducao::with(['femea', 'grupoMonta'])->find($alerta->referencia_id);
                if (! $reproducao) {
                    return 'Parto previsto (registro de reprodução removido).';
                }
                $grupo = $reproducao->grupoMonta?->identificacao;

                return sprintf(
                    'Parto previsto da matriz %s%s em %s (%s).',
                    $this->rotulo($reproducao->femea),
                    $grupo ? " — grupo {$grupo}" : '',
                    $data,
                    $this->prazo($alerta->data_prevista)
                );

            case 'desmame':
                $parto = Parto::with('matriz')->find($alerta->referencia_id);
                if (! $parto) {
                    return 'Desmame previsto (registro de parto removido).';
                }

                return sprintf(
                    'Desmame previsto da matriz %s (parto em %s), sugerido para %s (%s).',
                    $this->rotulo($parto->matriz),
                    $parto->dt_inicio->format('d/m/Y'),
                    $data,
                    $this->prazo($alerta->data_prevista)
                );

            case 'vacina':
                $aplicacao = AplicacaoVacina::with(['animal', 'vacina'])->find($alerta->referencia_id);
                if (! $aplicacao) {
                    return 'Vacinação pendente (aplicação removida).';
                }

                return sprintf(
                    'Reforço de %s pendente para o animal %s em %s (%s).',
                    $aplicacao->vacina?->nome ?? 'vacina',
                    $this->rotulo($aplicacao->animal),
                    $data,
                    $this->prazo($alerta->data_prevista)
                );

            case 'consanguinidade':
                $reproducao = Reproducao::with(['femea', 'reprodutor'])->find($alerta->referencia_id);
                if (! $reproducao) {
                    return 'Possível consanguinidade (registro removido).';
                }

                return sprintf(
                    'Possível consanguinidade entre a matriz %s e o reprodutor %s.',
                    $this->rotulo($reproducao->femea),
                    $this->rotulo($reproducao->reprodutor)
                );

            default:
                return 'Alerta cadastrado manualmente.';
        }
    }

    /**
     * Indica se o alerta é urgente (parto ou desmame em até 7 dias, ou atrasado).
     */
    public function urgente(Alerta $alerta): bool
    {
        if ($alerta->situacao !== 'pendente' || ! $alerta->data_prevista) {
            return false;
        }

        return today()->diffInDays($alerta->data_prevista, false) <= 7;
    }

    /**
     * Data sugerida do desmame: data do parto + dias de lactação (padrão 28),
     * avançada até o dia da semana preferencial configurado (padrão: quinta-feira).
     */
    public static function dataSugeridaDesmame(Carbon|string $dataParto): Carbon
    {
        $lactacao = (int) Configuracao::valor('dias_lactacao', 28);
        $data = Carbon::parse($dataParto)->startOfDay()->addDays($lactacao);

        $diaSemana = self::diaSemanaPreferencial();

        if ($diaSemana !== null) {
            while ($data->dayOfWeek !== $diaSemana) {
                $data = $data->addDay();
            }
        }

        return $data;
    }

    /**
     * Dia da semana configurado (0 = domingo ... 6 = sábado) ou null se inválido.
     */
    public static function diaSemanaPreferencial(): ?int
    {
        $valor = (string) Configuracao::valor('dia_desmame', 'quinta');
        $valor = mb_strtolower(trim($valor));
        $valor = str_replace(['-feira', 'ç', 'á', 'ã'], ['', 'c', 'a', 'a'], $valor);

        if (ctype_digit($valor) && (int) $valor >= 0 && (int) $valor <= 6) {
            return (int) $valor;
        }

        return self::DIAS_SEMANA[$valor] ?? null;
    }

    public static function nomeDiaSemana(int $dia): string
    {
        return ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'][$dia] ?? '';
    }

    // ---------------------------------------------------------------- internos

    /**
     * Cria o alerta (ou atualiza a data de um alerta ainda pendente). Retorna 1 se criou.
     */
    private function registrar(string $tipo, int $referenciaId, Carbon|string $data): int
    {
        $alerta = Alerta::firstOrNew(['tipo' => $tipo, 'referencia_id' => $referenciaId]);

        if ($alerta->exists) {
            if ($alerta->situacao === 'pendente') {
                $alerta->data_prevista = Carbon::parse($data)->toDateString();
                $alerta->save();
            }

            return 0;
        }

        $alerta->data_prevista = Carbon::parse($data)->toDateString();
        $alerta->situacao = 'pendente';
        $alerta->save();

        return 1;
    }

    private function desmameRegistrado(Parto $parto): bool
    {
        return Desmame::query()
            ->where('matriz_id', $parto->matriz_id)
            ->whereDate('data_realizacao', '>=', $parto->dt_inicio->toDateString())
            ->exists();
    }

    private function reforcoAplicado(AplicacaoVacina $aplicacao): bool
    {
        return AplicacaoVacina::query()
            ->where('animal_id', $aplicacao->animal_id)
            ->where('vacina_id', $aplicacao->vacina_id)
            ->whereDate('data_aplicacao', '>', $aplicacao->data_aplicacao->toDateString())
            ->exists();
    }

    private function situacaoAlertaParto(Alerta $alerta): ?string
    {
        $reproducao = Reproducao::find($alerta->referencia_id);

        if (! $reproducao) {
            return 'cancelado';
        }

        return match ($reproducao->situacao) {
            'parto' => 'concluido',
            'cancelada' => 'cancelado',
            default => null,
        };
    }

    private function situacaoAlertaDesmame(Alerta $alerta): ?string
    {
        $parto = Parto::with('matriz')->find($alerta->referencia_id);

        if (! $parto || ! $parto->matriz || $parto->matriz->situacao !== 'ativo') {
            return 'cancelado';
        }

        return $this->desmameRegistrado($parto) ? 'concluido' : null;
    }

    private function situacaoAlertaVacina(Alerta $alerta): ?string
    {
        $aplicacao = AplicacaoVacina::with('animal')->find($alerta->referencia_id);

        if (! $aplicacao || ! $aplicacao->animal || $aplicacao->animal->situacao !== 'ativo') {
            return 'cancelado';
        }

        return $this->reforcoAplicado($aplicacao) ? 'concluido' : null;
    }

    private function rotulo(mixed $animal): string
    {
        if (! $animal) {
            return '(não informado)';
        }

        return $animal->tatuagem ?: '#'.$animal->id;
    }

    private function prazo(?Carbon $data): string
    {
        if (! $data) {
            return '';
        }

        $dias = (int) today()->diffInDays($data, false);

        return match (true) {
            $dias === 0 => 'hoje',
            $dias === 1 => 'amanhã',
            $dias > 1 => "em {$dias} dias",
            $dias === -1 => 'atrasado 1 dia',
            default => 'atrasado '.abs($dias).' dias',
        };
    }
}
