<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Http, DB, Log};

class SearchController extends Controller
{

    public function search(Request $request)
    {
        $query = $request->input('query');
        $apiKey = env('OPENROUTER_API_KEY');

        $res = Http::withHeaders(['Authorization' => "Bearer $apiKey"])
            ->post('https://openrouter.ai/api/v1/embeddings', [
                'model' => 'nvidia/llama-nemotron-embed-vl-1b-v2:free',
                'input' => $query
            ]);

        $vector = $res->json('data.0.embedding');
        if (!$vector) return response()->json([]);
        while (count($vector) < 3072) {
            $vector[] = 0.0;
        }
        $vectorStr = '[' . implode(',', $vector) . ']';

        return DB::table('products')
            ->select('prod_id', 'prod_name', 'prod_unit_price', 'prod_brand', 'prod_name_long')
            ->selectRaw('embedding <=> ?::vector AS distance', [$vectorStr])
            ->whereRaw('embedding <=> ?::vector < 0.85', [$vectorStr])
            ->orderBy('distance')->limit(12)->get();
    }

    public function track(Request $request)
    {
        // Esto escribirá en storage/logs/laravel.log
        Log::info('Petición de track recibida', [
            'user_id' => $request->user()?->id,
            'prod_id' => $request->prod_id
        ]);

        if (!$request->prod_id) {
            return response()->json(['error' => 'Falta el ID del producto'], 400);
        }

        try {
            DB::table('user_interactions')->insert([
                'user_id' => $request->user()->id,
                'prod_id' => $request->prod_id,
                'interaction_type' => 'click',
                'weight' => 1.0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            Log::error('Error al insertar en DB: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function recommendations(Request $request)
    {
        $user = auth('api')->user();
        $data = collect();

        if ($user) {
            // Qué productos ha tocado el usuario
            $myIds = DB::table('user_interactions')->where('user_id', $user->id)->pluck('prod_id');

            if ($myIds->isNotEmpty()) {
                // Usuarios similares
                $similarUsers = DB::table('user_interactions')
                    ->whereIn('prod_id', $myIds)->where('user_id', '!=', $user->id)->pluck('user_id');

                // Recomendaciones con SUMA DE PUNTOS REALES
                $data = DB::table('products')
                    ->join('user_interactions', 'products.prod_id', '=', 'user_interactions.prod_id')
                    ->select('products.prod_id', 'products.prod_name', 'products.prod_name_long', 'products.prod_unit_price')
                    ->selectRaw('SUM(user_interactions.weight) as total_points')
                    ->whereIn('user_interactions.user_id', $similarUsers)
                    ->whereNotIn('products.prod_id', $myIds)
                    ->groupBy('products.prod_id', 'products.prod_name', 'products.prod_name_long', 'products.prod_unit_price')
                    ->orderByDesc('total_points')->limit(8)->get();
            }
        }

        // Fallback: si no hay puntos, mostramos aleatorios con 0 puntos
        if ($data->isEmpty()) {
            $data = DB::table('products')->inRandomOrder()->limit(8)->get()->map(function ($p) {
                $p->total_points = 0;
                return $p;
            });
        }

        return response()->json(['data' => $data]);
    }
}
