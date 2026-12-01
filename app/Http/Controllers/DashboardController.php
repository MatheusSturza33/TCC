<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Animal;
use App\Models\Configuracao;
use App\Models\Reproducao;
use App\Services\AlertaService;
use Illuminate\Support\Facades\Cache;
use Throwable;

class DashboardController extends Controller
{
    public function index(AlertaService $alertas)
    {
        $this->gerarAlertasDoDia($alertas);

        $janela = (int) Configuracao::valor('dias_alerta_parto', 90);

        $matrizesAtivas = Animal::where('tipo', 'matriz')->where('situacao', 'ativo')->count();
        $reprodutoresAtivos = Animal::where('tipo', 'reprodutor')->where('situacao', 'ativo')->count();
        $leitoesAtivos = Animal::where('tipo', 'leitao')->where('situacao', 'ativo')->count();

        $totalAlertasPendentes = Alerta::where('situacao', 'pendente')->count();

        $alertasPendentes = Alerta::query()
            ->where('situacao', 'pendente')
            ->orderBy('data_prevista')
            ->limit(8)
            ->get();

        
        $proximosPartos = Reproducao::query()
            ->with(['femea', 'grupoMonta'])
            ->where('situacao', 'confirmada')
            ->whereNotNull('previsao_parto')
            ->whereDate('previsao_parto', '<=', today()->addDays($janela)->toDateString())
            ->orderBy('previsao_parto')
            ->get();

        return view('dashboard', [
            'matrizesAtivas' => $matrizesAtivas,
            'reprodutoresAtivos' => $reprodutoresAtivos,
            'leitoesAtivos' => $leitoesAtivos,
            'totalAlertasPendentes' => $totalAlertasPendentes,
            'alertasPendentes' => $alertasPendentes,
            'proximosPartos' => $proximosPartos,
            'janela' => $janela,
        ]);
    }

    
    private function gerarAlertasDoDia(AlertaService $alertas): void
    {
        $chave = 'alertas:gerados:'.today()->toDateString();

        if (! Cache::add($chave, true, now()->endOfDay())) {
            return;
        }

        try {
            $alertas->gerarTodos();
        } catch (Throwable $e) {
            Cache::forget($chave);
            report($e);
        }
    }
}
