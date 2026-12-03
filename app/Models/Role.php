<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Role extends Model
{
    use Audited;

    /** Roles cuyos permisos no se pueden cambiar. */
    public const FIXED = ['admin', 'caficultor', 'cliente'];

    protected $fillable = ['key', 'name', 'permissions'];

    protected $casts = ['permissions' => 'array'];

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance('microlotes.roles'));
        static::deleted(fn () => app()->forgetInstance('microlotes.roles'));
    }

    /** Todos los roles por clave (una sola consulta por petición). */
    public static function byKey(): Collection
    {
        if (! app()->bound('microlotes.roles')) {
            app()->instance('microlotes.roles', self::orderBy('id')->get()->keyBy('key'));
        }

        return app('microlotes.roles');
    }

    /** @return array<string, string> clave => nombre */
    public static function names(): array
    {
        return self::byKey()->map->name->all();
    }

    /** Todos los permisos que se pueden conceder a un rol. */
    public static function abilities(): array
    {
        return collect(config('microlotes.modules'))->flatMap(fn ($m) => [$m['view'], ...array_keys($m['actions'])])->all();
    }

    /** Agrega los permisos implícitos: quien puede actuar en un módulo también puede verlo. */
    public static function expand(array $permissions): array
    {
        $all = $permissions;
        foreach (config('microlotes.modules') as $module) {
            if (array_intersect(array_keys($module['actions']), $permissions)) {
                $all[] = $module['view'];
            }
        }
        foreach (config('microlotes.requires') as $ability => $needed) {
            if (in_array($ability, $permissions)) {
                $all = array_merge($all, $needed);
            }
        }

        return array_values(array_intersect(self::abilities(), $all));
    }

    /** Permisos efectivos de la clave de un rol. */
    public static function grants(string $key): array
    {
        if ($key === 'admin') {
            return self::abilities();
        }
        // El caficultor es fijo: nunca recibe acceso a información de otros productores.
        if ($key === 'caficultor') {
            return ['entregas.ver', 'announce'];
        }

        // El cliente solo consulta: el calendario de embarques y, desde él, las fichas de sus lotes.
        if ($key === 'cliente') {
            return ['embarques.ver'];
        }

        return self::expand(self::byKey()->get($key)?->permissions ?? []);
    }

    /** Resumen legible de lo que permite el rol, por módulo. */
    public function summary(): array
    {
        $granted = self::grants($this->key);
        $rows = [];
        foreach (config('microlotes.modules') as $module) {
            if (in_array($module['view'], $granted)) {
                $actions = array_values(array_intersect_key($module['actions'], array_flip($granted)));
                $rows[$module['label']] = $actions;
            }
        }

        return $rows;
    }

    public function users()
    {
        return $this->hasMany(User::class, 'role', 'key');
    }
}
