<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $items = User::orderBy('name')->get();

        return view('users.index', ['items' => $items, 'title' => 'Usuários']);
    }

    public function create()
    {
        return view('users.form', ['title' => 'Novo usuário', 'action' => route('users.store'), 'method' => 'POST']);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return redirect()->route('users.index')->with('success', 'Usuário criado com sucesso.');
    }

    public function show(User $user)
    {
        return view('users.show', ['item' => $user, 'title' => 'Usuário']);
    }

    public function edit(User $user)
    {
        return view('users.form', ['item' => $user, 'title' => 'Editar usuário', 'action' => route('users.update', $user), 'method' => 'PUT']);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user));
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        } $user->update($data);

        return redirect()->route('users.show', $user)->with('success', 'Usuário atualizado com sucesso.');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()->route('users.index')->with('error', 'Não é possível excluir o usuário autenticado.');
        } $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuário excluído com sucesso.');
    }

    private function rules(?User $user = null): array
    {
        return ['name' => 'required|string|max:255', 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)], 'cpf' => 'nullable|string|max:30', 'matricula' => 'required|string|max:50', 'perfil' => ['required', Rule::in(['administrador', 'tecnico'])], 'situacao' => ['required', Rule::in(['ativo', 'inativo'])], 'password' => $user ? 'nullable|string|min:6|max:255' : 'required|string|min:6|max:255'];
    }
}
