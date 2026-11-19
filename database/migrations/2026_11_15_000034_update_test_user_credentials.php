<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $now = now();
        $usuarioAntigo = DB::table('users')->where('matricula', 'ADMIN001')->first();
        $usuarioNovo = DB::table('users')->where('matricula', '1234')->first();

        if (! $usuarioNovo) {
            DB::table('users')->insert([
                'name' => $usuarioAntigo->name ?? 'Administrador de Teste',
                'email' => $usuarioAntigo->email ?? 'admin.teste@granja.local',
                'email_verified_at' => $now,
                'cpf' => null,
                'matricula' => '1234',
                'perfil' => 'administrador',
                'situacao' => 'ativo',
                'password' => Hash::make('admin'),
                'remember_token' => null,
                'created_at' => $usuarioAntigo->created_at ?? $now,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('users')->where('id', $usuarioNovo->id)->update([
                'password' => Hash::make('admin'),
                'perfil' => 'administrador',
                'situacao' => 'ativo',
                'updated_at' => $now,
            ]);
        }

        if ($usuarioAntigo) {
            DB::table('users')->where('id', $usuarioAntigo->id)->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->where('matricula', '1234')->delete();
        }
    }
};
