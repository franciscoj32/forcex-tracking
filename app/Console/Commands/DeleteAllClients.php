<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Document;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\Shipment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Borra TODOS los clientes, prospectos y seguimientos con lo que depende de
 * ellos: embarques (con sus documentos, facturas, provisiones, hitos y
 * contenedores), cotizaciones y correos registrados. Tambien borra los archivos
 * privados de esos documentos, facturas y PDF de cotizaciones.
 *
 * No toca usuarios, configuracion, proveedores, conceptos de tarifa, tareas
 * (pierden el enlace a la RO) ni la pizarra.
 *
 * Pensado para dejar el sistema limpio antes de cargar datos reales.
 *   php artisan forcex:borrar-clientes --si
 */
class DeleteAllClients extends Command
{
    protected $signature = 'forcex:borrar-clientes {--si : Confirmo que quiero borrar todos los clientes y sus embarques}';

    protected $description = 'Borra todos los clientes, prospectos, embarques y cotizaciones (para empezar con datos reales)';

    public function handle(): int
    {
        $counts = [
            'Clientes / prospectos' => Client::count(),
            'Embarques (RO)' => Shipment::count(),
            'Cotizaciones' => Quotation::count(),
            'Documentos' => Document::count(),
            'Facturas' => Invoice::count(),
        ];

        $this->table(['Se borrará', 'Cantidad'], collect($counts)->map(fn ($total, $label) => [$label, $total])->values()->all());

        if (! $this->option('si')) {
            $this->warn('No se borró nada. Haz un respaldo de la base y vuelve a correr el comando con --si.');

            return self::FAILURE;
        }

        $files = Document::query()->pluck('ruta')
            ->merge(Invoice::query()->whereNotNull('archivo_pdf')->pluck('archivo_pdf'))
            ->merge(Quotation::query()->pluck('numero')->map(fn ($numero) => 'cotizaciones/'.$numero.'.pdf'))
            ->filter()
            ->values();

        DB::transaction(function () {
            // Cotizaciones (sus lineas se borran en cascada).
            Quotation::query()->delete();
            // Embarques: en cascada se borran documentos, facturas, provisiones, hitos,
            // contenedores, tarifas, asignaciones, alertas y correos de cada RO.
            Shipment::query()->delete();
            // Fichas: en cascada se borran sus contactos y correos registrados.
            Client::query()->delete();
        });

        $disk = Storage::disk('private');
        $deleted = $files->filter(fn (string $path) => $disk->exists($path) && $disk->delete($path))->count();

        $this->info("Listo. Se borraron {$counts['Clientes / prospectos']} fichas, {$counts['Embarques (RO)']} embarques, {$counts['Cotizaciones']} cotizaciones y {$deleted} archivos.");
        $this->line('Para que no vuelvan los datos de prueba, no corras "php artisan db:seed" en este servidor.');

        return self::SUCCESS;
    }
}
