<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PurchasePoint;
use App\Models\User;
use App\Models\Variety;
use App\Support\Form;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    private function userFields(?User $u = null): array
    {
        return [
            Form::field('name', 'Nombre', 'text', 'required'),
            Form::field('email', 'Correo (usuario)', 'email', ['required', 'email', 'unique:users,email,'.($u?->id ?? 'NULL')]),
            Form::field('role', 'Perfil', 'select', 'required', ['options' => \App\Models\Role::names()]),
            Form::field('producer_id', 'Productor (obligatorio si el perfil es Caficultor)', 'select', 'nullable|required_if:role,caficultor', ['options' => \App\Models\Producer::orderBy('name')->pluck('name', 'id')->all()]),
            Form::field('purchase_point_id', 'Ubicación de compra (fiel)', 'select', 'nullable', ['options' => PurchasePoint::options($u?->purchase_point_id), 'help' => 'El fiel solo ve y recibe las entregas de su ubicación. Vacío: ve todas.']),
            Form::field('password', $u ? 'Nueva contraseña (vacío = no cambiar)' : 'Contraseña', 'password', [$u ? 'nullable' : 'required', \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()], ['help' => 'Mínimo 8 caracteres, con letras y números.']),
            Form::field('active', 'Usuario activo', 'checkbox'),
        ];
    }

    /** Solo el caficultor queda ligado a un productor. */
    private function linkProducer(array $data): array
    {
        if ($data['role'] !== 'caficultor') {
            $data['producer_id'] = null;
        } else {
            $data['purchase_point_id'] = null;
        }

        return $data;
    }

    public function users()
    {
        return view('admin.users', ['users' => User::with('purchasePoint')->orderBy('name')->get()]);
    }

    public function userCreate()
    {
        return Form::view('Nuevo usuario', $this->userFields(), new User(['active' => true, 'role' => 'consulta']), route('users.store'), 'POST', route('users.index'));
    }

    public function userStore(Request $request)
    {
        User::create($this->linkProducer(Form::validate($request, $this->userFields())));

        return redirect()->route('users.index')->with('ok', 'Usuario creado.');
    }

    public function userEdit(User $user)
    {
        return Form::view('Editar usuario', $this->userFields($user), $user, route('users.update', $user), 'PUT', route('users.index'));
    }

    public function userUpdate(Request $request, User $user)
    {
        $data = $this->linkProducer(Form::validate($request, $this->userFields($user)));
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || ! $data['active'])) {
            throw ValidationException::withMessages(['role' => 'No puede quitarse a sí mismo el acceso de administrador.']);
        }
        $user->update($data);

        return redirect()->route('users.index')->with('ok', 'Usuario actualizado.');
    }

    public function settings()
    {
        return view('admin.settings', ['values' => Settings::all(), 'varieties' => Variety::orderBy('genetics')->orderBy('name')->get()]);
    }

    public function saveSettings(Request $request)
    {
        $rules = array_fill_keys(array_keys(config('microlotes.settings')), 'required|numeric|min:0');
        $rules['yellow_days'] .= '|gte:green_days';
        $rules['max_humidity'] .= '|gte:min_humidity';
        $rules['box_kg'] = 'required|numeric|gt:0';
        Settings::save($request->validate($rules, [], array_map(fn ($s) => mb_strtolower($s['label']), config('microlotes.settings'))));

        return back()->with('ok', 'Parámetros guardados.');
    }

    public function saveVariety(Request $request)
    {
        $data = $request->validate(['name' => 'required|max:100', 'genetics' => 'required|in:V1,V2,V3'], [], ['name' => 'variedad']);
        $v = Variety::firstOrNew(['name' => $data['name']]);
        $v->fill($data)->save();

        return back()->with('ok', 'Variedad guardada.');
    }

    public function audit(Request $request)
    {
        $logs = AuditLog::with('user')->when($request->model, fn ($q, $v) => $q->where('model', $v))
            ->when($request->model_id, fn ($q, $v) => $q->where('model_id', $v))
            ->orderByDesc('id')->paginate(50)->withQueryString();
        $models = AuditLog::distinct()->orderBy('model')->pluck('model');

        return view('admin.audit', compact('logs', 'models'));
    }
}
