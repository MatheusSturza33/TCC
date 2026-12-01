<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Parâmetros padrão do sistema (tabela configuracoes).
     */
    private array $padroes = [
        'dia_desmame' => 'quinta',
        'dias_lactacao' => '28',
        'dias_antecedencia_desmame' => '2',
        'dias_alerta_parto' => '90',
        'dias_antecedencia_vacina' => '7',
    ];

    public function up(): void
    {
        Schema::table('planos_alimentares', function (Blueprint $table): void {
            $table->enum('tipo', ['geral', 'gestacao'])->default('geral')->after('nome');
        });

        // Fichas já cadastradas com "gestação" no nome passam a exigir cobertura de 0 a 114 dias.
        DB::table('planos_alimentares')
            ->where(function ($query): void {
                $query->where('nome', 'like', '%gestação%')
                    ->orWhere('nome', 'like', '%gestacao%');
            })
            ->update(['tipo' => 'gestacao']);

        foreach ($this->padroes as $chave => $valor) {
            if (! DB::table('configuracoes')->where('chave', $chave)->exists()) {
                DB::table('configuracoes')->insert(['chave' => $chave, 'valor' => $valor]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('planos_alimentares', function (Blueprint $table): void {
            $table->dropColumn('tipo');
        });

        DB::table('configuracoes')->whereIn('chave', array_keys($this->padroes))->delete();
    }
};
