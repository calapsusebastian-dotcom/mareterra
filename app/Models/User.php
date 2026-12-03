<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Audited, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'active', 'producer_id', 'purchase_point_id'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['active' => true, 'role' => 'consulta'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean'];
    }

    public function producer() { return $this->belongsTo(Producer::class); }

    public function purchasePoint() { return $this->belongsTo(PurchasePoint::class); }

    public function isGrower(): bool
    {
        return $this->role === 'caficultor';
    }

    public function allows(string $area): bool
    {
        if ($this->role === 'admin') {
            return true;
        }
        $granted = Role::grants($this->role);

        return match ($area) {
            // Ver valores en dinero: cualquiera de los módulos comerciales.
            'view_money' => (bool) array_intersect(['compras.ver', 'precios.ver', 'ventas.ver'], $granted),
            // Certificados de catación: se abren desde cataciones o desde el lote.
            'certificados' => $this->role === 'cliente' || (bool) array_intersect(['calidad.ver', 'lotes.ver'], $granted),
            // Quien administra ventas también ve el calendario de embarques.
            'embarques.ver' => (bool) array_intersect(['embarques.ver', 'ventas.ver'], $granted),
            default => in_array($area, $granted),
        };
    }

    public function roleName(): string
    {
        return Role::names()[$this->role] ?? 'Sin rol';
    }
}