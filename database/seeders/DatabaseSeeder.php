<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Lot;
use App\Models\Period;
use App\Models\PriceTable;
use App\Models\Producer;
use App\Models\User;
use App\Models\Variety;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Datos iniciales tomados de los documentos entregados. Se puede ejecutar más de una vez. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->admin();
        $this->varieties();
        PriceTable::firstOrCreate(['name' => 'Borrador inicial (pendiente de Gerencia)'], [
            'values' => PriceTable::emptyValues(), 'active' => true, 'official' => false,
            'notes' => 'Todos los reconocimientos están en cero. Gerencia debe diligenciarlos y marcar la tabla como oficial.',
        ]);
        // Los productores, compromisos y el lote de ejemplo salen del plan Mare Terra: sin ese archivo la instalación queda limpia.
        if (Producer::count() === 0 && is_file(database_path('data/mare_terra.json'))) {
            $this->mareTerra();
            $this->sampleLot();
        }
        // Los compromisos necesitan un periodo: si no hay ninguno, se crea uno que se puede editar.
        if (Period::count() === 0) {
            Period::create(['name' => 'Periodo '.today()->year, 'starts_at' => today()->startOfYear(), 'ends_at' => today()->addYear()->endOfYear()]);
        }
    }

    private function admin(): void
    {
        if (User::exists()) {
            return;
        }
        $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        User::create(['name' => 'Administrador', 'email' => 'admin@microlotes.local', 'password' => $password, 'role' => 'admin']);
        $this->command?->warn("Usuario: admin@microlotes.local   Contraseña: $password");
    }

    private function varieties(): void
    {
        $levels = ['V1' => ['Castillo', 'Colombia', 'Caturra', 'Cenicafé 1', 'Tabi'], 'V2' => ['Bourbon', 'Pacamara', 'SL28'], 'V3' => ['Geisha', 'Sidra', 'Ombligón', 'Chiroso', 'Wush-Wush']];
        foreach ($levels as $genetics => $names) {
            foreach ($names as $name) {
                Variety::firstOrCreate(['name' => $name], ['genetics' => $genetics]);
            }
        }
    }

    /** Cliente, productores y volúmenes del plan Mare Terra × Coocentral 2026-2027. */
    private function mareTerra(): void
    {
        $data = json_decode(file_get_contents(database_path('data/mare_terra.json')), true);
        $customer = Customer::firstOrCreate(['name' => 'Mare Terra (MTC)'], [
            'type' => 'internacional', 'min_score' => 86,
            'specifications' => 'Plan R&D Colombia 2026-2027. Bandas de puntaje desde 86; gama Delux 90+. Verificar requisitos con Comercial.',
        ]);
        $recipes = collect($data['procs'])->keyBy('ab');
        $period = Period::firstOrCreate(['name' => 'Plan Mare Terra 2026-2027'], ['starts_at' => '2026-01-01', 'ends_at' => '2027-12-31']);
        foreach ($data['lots'] as $row) {
            if (Str::startsWith($row['prod'], 'Nuevo productor')) {
                continue;
            }
            $producer = Producer::firstOrCreate(['name' => $row['prod']], [
                'status' => 'vinculado', 'notes' => 'Importado del plan Mare Terra 2026-2027. Completar cédula, finca y fecha de vinculación.',
            ]);
            $recipe = $recipes[$row['proc']];
            $producer->commitments()->create([
                'period_id' => $period->id, 'customer_id' => $customer->id, 'kg' => $row['kg'], 'genetics' => $row['gen'], 'process' => Str::lower($recipe['fam']),
                'recipe' => $recipe['name'], 'notes' => 'Plan Mare Terra: '.(int) $row['lots'].' lote(s). Sin fecha: el plan no asigna lotes a embarques.',
            ]);
        }
    }

    /** Lote de ejemplo: certificado A-Catar, muestra 13512. */
    private function sampleLot(): void
    {
        $producer = Producer::firstOrCreate(['name' => 'Luis Antonio Contreras'], ['status' => 'vinculado']);
        $producer->update(['municipality' => 'Guadalupe', 'village' => 'Filo de Salazar']);
        $farm = $producer->farms()->firstOrCreate(['name' => 'El Descanso'], ['municipality' => 'Guadalupe', 'village' => 'Filo de Salazar', 'varieties' => 'Caturra']);

        $lot = Lot::create([
            'code' => Lot::nextCode(), 'producer_id' => $producer->id, 'farm_id' => $farm->id, 'variety_id' => Variety::where('name', 'Caturra')->value('id'),
            'received_at' => '2026-11-21', 'parchment_kg' => 473,
            'notes' => 'Datos tomados del certificado A-Catar #13512. Confirmar fecha de recepción y proceso (el certificado no los indica).',
        ]);
        $lot->physicals()->create([
            'analyzed_at' => '2026-11-21', 'analyst' => 'Por confirmar', 'humidity' => 11, 'sample_g' => 250, 'exportable_g' => 192.71,
            'notes' => 'El certificado informa factor 90,81. Los gramos (250 / 192,71) se calcularon a partir de ese factor: reemplazar con el formato de laboratorio.',
        ]);
        $path = null;
        if (is_file($source = database_path('data/certificado_13512.pdf'))) {
            $path = "certificados/{$lot->id}/acatar-13512.pdf";
            Storage::put($path, file_get_contents($source));
        }
        $lot->sensories()->create([
            'source' => 'a-catar', 'sample_number' => '13512', 'cupped_at' => '2026-11-21 11:44', 'cupper' => 'Sofia Zambrano Cadena',
            'fragrance' => 8.25, 'flavor' => 8.25, 'aftertaste' => 8.25, 'acidity' => 8.25, 'body' => 8, 'uniformity' => 10,
            'balance' => 8, 'clean_cup' => 10, 'sweetness' => 10, 'overall' => 8, 'defects' => 0, 'score' => 87,
            'profile' => 'Melcocha, miel, frutos amarillos, durazno, melocotón, mango, notas a curuba, cuerpo medio, acidez media alta y brillante, cremoso, delicado',
            'certificate_url' => 'https://api.a-catar.com/api/certificado/catacion/13512/2/catador/77', 'certificate_path' => $path,
        ]);
        $lot->refreshStatus();
    }
}
