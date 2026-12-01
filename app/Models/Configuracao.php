<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Configuracao extends Model
{
    use HasFactory;

    protected $table = 'configuracoes';

    public $timestamps = false;

    protected $fillable = [
        'chave',
        'valor',
    ];

    public static function valor(string $chave, mixed $padrao = null): mixed
    {
        $registro = static::query()->where('chave', $chave)->first();

        return $registro?->valor ?? $padrao;
    }
}
