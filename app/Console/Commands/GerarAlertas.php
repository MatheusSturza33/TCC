<?php

namespace App\Console\Commands;

use App\Services\AlertaService;
use Illuminate\Console\Command;

class GerarAlertas extends Command
{
    protected $signature = 'alertas:gerar';

    protected $description = 'Gera os alertas automáticos de parto, desmame e vacina e encerra os que já foram resolvidos';

    public function handle(AlertaService $alertas): int
    {
        $resultado = $alertas->gerarTodos();

        $this->info("Alertas de parto: {$resultado['parto']} novo(s).");
        $this->info("Alertas de desmame: {$resultado['desmame']} novo(s).");
        $this->info("Alertas de vacina: {$resultado['vacina']} novo(s).");
        $this->info("Alertas encerrados: {$resultado['encerrados']}.");

        return self::SUCCESS;
    }
}
