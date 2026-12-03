<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles', ['roles' => Role::withCount('users')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.role', ['role' => new Role(['permissions' => []])]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        // Clave interna única a partir del nombre (máximo 20 caracteres).
        $base = Str::limit(Str::slug($data['name'], '_') ?: 'rol', 17, '');
        $key = $base;
        for ($i = 2; Role::where('key', $key)->exists() || array_key_exists($key, config('microlotes.default_roles')); $i++) {
            $key = $base.'_'.$i;
        }
        Role::create($data + ['key' => $key]);

        return redirect()->route('roles.index')->with('ok', "Rol «{$data['name']}» creado. Asígnelo en Usuarios.");
    }

    public function edit(Role $role)
    {
        abort_if(in_array($role->key, Role::FIXED), 403, 'Este rol es fijo y no se puede modificar.');

        return view('admin.role', compact('role'));
    }

    public function update(Request $request, Role $role)
    {
        abort_if(in_array($role->key, Role::FIXED), 403, 'Este rol es fijo y no se puede modificar.');
        $role->update($this->data($request, $role));

        return redirect()->route('roles.index')->with('ok', "Rol «{$role->name}» actualizado.");
    }

    public function destroy(Role $role)
    {
        if (array_key_exists($role->key, config('microlotes.default_roles'))) {
            return back()->withErrors('Los roles iniciales del sistema no se eliminan; puede cambiar sus permisos.');
        }
        if ($role->users()->exists()) {
            return back()->withErrors('Hay usuarios con este rol. Asígneles otro antes de eliminarlo.');
        }
        $role->delete();

        return redirect()->route('roles.index')->with('ok', 'Rol eliminado.');
    }

    private function data(Request $request, ?Role $role = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role?->id)],
            'permissions' => 'required|array',
            'permissions.*' => [Rule::in(Role::abilities())],
        ], ['permissions.required' => 'Seleccione al menos un módulo.'], ['name' => 'nombre del rol', 'permissions' => 'permisos']);
        $data['permissions'] = Role::expand($data['permissions']);

        return $data;
    }
}
