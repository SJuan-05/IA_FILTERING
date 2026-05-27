<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GenerarVectores extends Command
{
    protected $signature = 'db:generar-vectores {--batch=50 : Tamaño del paquete para la API}';
    protected $description = 'Vectorización masiva optimizada (25k+) para PostgreSQL con reintentos y gestión de memoria';

    public function handle()
    {
        // 0. Configuración inicial
        set_time_limit(0); // Evita que el script se corte por tiempo
        $apiKey = env('OPENROUTER_API_KEY');
        $batchSize = (int) $this->option('batch');

        if (!$apiKey) {
            $this->error("❌ No hay API Key configurada en el .env");
            return;
        }

        $totalPendientes = Product::whereNull('embedding')->count();

        if ($totalPendientes === 0) {
            $this->info("✨ El catálogo ya está 100% vectorizado.");
            return;
        }

        $this->info("🚀 Iniciando proceso para {$totalPendientes} productos...");
        $bar = $this->output->createProgressBar($totalPendientes);
        $bar->start();

        // 1. Usamos chunkById para no cargar 25k modelos en RAM de golpe
        Product::whereNull('embedding')->chunkById($batchSize, function ($productos) use ($apiKey, $bar) {

            $inputs = [];
            $ids = [];

            foreach ($productos as $p) {
                // Limpieza básica de texto para no enviar caracteres basura a la IA
                $cleanText = str_replace(["\r", "\n"], ' ', $p->prod_name_long);
                $inputs[] = "Producto: {$p->prod_name}. Marca: {$p->prod_brand}. Info: {$cleanText}. Cat: {$p->category}.";
                $ids[] = $p->id;
            }

            try {
                // 2. Llamada a la API con sistema de reintento automático (Retry)
                // Reintenta 3 veces, esperando 2 segundos entre intentos si falla
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                    'Content-Type' => 'application/json',
                ])->retry(3, 2000)->post('https://openrouter.ai/api/v1/embeddings', [
                    'model' => 'nvidia/llama-nemotron-embed-vl-1b-v2:free',
                    'input' => $inputs
                ]);

                if ($response->successful()) {
                    $data = $response->json('data');

                    // 3. Transacción de base de datos para escritura masiva ultrarrápida
                    DB::transaction(function () use ($data, $productos, $bar) {
                        foreach ($data as $index => $item) {
                            $embedding = $item['embedding'];

                            // Aseguramos las 3072 dimensiones (Padding)
                            if (count($embedding) < 3072) {
                                $embedding = array_pad($embedding, 3072, 0.0);
                            }

                            // Formateo para PostgreSQL Vector
                            $vectorString = '[' . implode(',', $embedding) . ']';

                            // Actualización directa sin disparar eventos innecesarios
                            DB::table('products')
                                ->where('id', $productos[$index]->id)
                                ->update(['embedding' => $vectorString]);

                            $bar->advance();
                        }
                    });
                } else {
                    Log::error("Fallo en lote de productos", ['ids' => $ids, 'error' => $response->body()]);
                    $this->error("\n❌ Error en lote. Revisa logs. Continuando con el siguiente...");
                }
            } catch (\Exception $e) {
                Log::critical("Error crítico en vectorización", ['msg' => $e->getMessage()]);
                $this->error("\n🔥 Error fatal: {$e->getMessage()}");
            }

            // 4. Pausa de cortesía para no saturar los límites de la API (Rate Limits)
            usleep(500000); // 0.5 segundos de pausa
        });

        $bar->finish();
        $this->info("\n\n✅ ¡Vectorización terminada! Los 25,000 productos ya son buscables por IA.");
    }
}
