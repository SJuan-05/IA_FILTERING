<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;

class PdfController extends Controller
{
    public function upload(Request $request)
    {
        // Validación robusta: aumentamos un poco el margen de error
        $request->validate([
            'pdf' => 'required|file|mimes:pdf|max:51200'
        ]);

        try {
            $path = $request->file('pdf')->store('pdfs', 'public');
            $parser = new Parser();
            $pdf = $parser->parseFile(storage_path("app/public/$path"));
            $text = $pdf->getText();
            // Sanear texto para evitar 'Malformed UTF-8 characters'
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

            // Guardar documento
            $docId = DB::table('pdf_documents')->insertGetId([
                'filename' => $request->file('pdf')->getClientOriginalName(),
                'file_path' => $path,
                'created_at' => now()
            ]);

            // Usamos mb_str_split para no cortar caracteres multibyte por la mitad
            $chunks = mb_str_split($text, 1500, 'UTF-8');
            $apiKey = env('OPENROUTER_API_KEY');

            foreach ($chunks as $content) {
                if (strlen(trim($content)) < 15) continue;
                $res = Http::withHeaders(['Authorization' => "Bearer $apiKey"])
                    ->post('https://openrouter.ai/api/v1/embeddings', [
                        'model' => 'nvidia/llama-nemotron-embed-vl-1b-v2:free',
                        'input' => $content
                    ]);

                if ($res->successful()) {
                    $vector = $res->json('data.0.embedding');
                    while (count($vector) < 3072) {
                        $vector[] = 0.0;
                    }
                    DB::table('pdf_chunks')->insert([
                        'pdf_document_id' => $docId,
                        'content' => $content,
                        'embedding' => '[' . implode(',', $vector) . ']',
                        'created_at' => now()
                    ]);
                }
            }
            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            Log::error("ERROR UPLOAD PDF: " . $e->getMessage());
            return response()->json(['error' => 'Error al procesar el archivo'], 500);
        }
    }

    public function search(Request $request)
    {
        $query = $request->input('query');
        $apiKey = env('OPENROUTER_API_KEY');

        $resEmbed = Http::withHeaders(['Authorization' => "Bearer $apiKey"])
            ->post('https://openrouter.ai/api/v1/embeddings', [
                'model' => 'nvidia/llama-nemotron-embed-vl-1b-v2:free',
                'input' => $query
            ]);

        $vector = $resEmbed->json('data.0.embedding');
        while (count($vector) < 3072) {
            $vector[] = 0.0;
        }
        $vectorStr = '[' . implode(',', $vector) . ']';

        $results = DB::table('pdf_chunks')
            ->join('pdf_documents', 'pdf_chunks.pdf_document_id', '=', 'pdf_documents.id')
            ->select('pdf_documents.id', 'pdf_documents.filename', 'pdf_documents.file_path', 'pdf_chunks.content as preview')
            ->selectRaw('embedding <=> ?::vector AS distance', [$vectorStr])
            ->whereRaw('embedding <=> ?::vector < 0.75', [$vectorStr])
            ->orderBy('distance')
            ->get();

        return response()->json($results->unique('id')->take(6)->values());
    }

    public function track(Request $request)
    {
        try {
            $user = auth('api')->user();
            $pdfId = $request->input('pdf_id');
            $type = $request->input('type');

            if (!$user || !$pdfId) return response()->json(['error' => 'Missing data'], 400);

            DB::table('pdf_interactions')->insert([
                // Guardamos el ID del usuario directamente
                'user_id' => $user->id,
                'pdf_document_id' => $pdfId,
                'interaction_type' => $type,
                'weight' => ($type == 'download') ? 3.0 : 1.0,
                'created_at' => now()
            ]);
            return response()->json(['status' => 'tracked']);
        } catch (\Exception $e) {
            Log::error("TRACK ERROR: " . $e->getMessage());
            return response()->json(['error' => 'Server Error'], 500);
        }
    }

    public function recommendations(Request $request)
    {
        $user = auth('api')->user();
        if (!$user) return response()->json([]);

        $userId = $user->id;
        $myPdfs = DB::table('pdf_interactions')->where('user_id', $userId)->pluck('pdf_document_id');

        $recs = collect();
        if ($myPdfs->isNotEmpty()) {
            $similarUsers = DB::table('pdf_interactions')
                ->whereIn('pdf_document_id', $myPdfs)
                ->where('user_id', '!=', $userId)
                ->pluck('user_id');

            $recs = DB::table('pdf_interactions')
                ->join('pdf_documents', 'pdf_interactions.pdf_document_id', '=', 'pdf_documents.id')
                ->select('pdf_documents.id', 'pdf_documents.filename', 'pdf_documents.file_path')
                ->whereIn('pdf_interactions.user_id', $similarUsers)
                ->whereNotIn('pdf_interactions.pdf_document_id', $myPdfs)
                ->selectRaw('SUM(weight) as score')
                ->groupBy('pdf_documents.id', 'pdf_documents.filename', 'pdf_documents.file_path')
                ->orderByDesc('score')->limit(7)->get();
        }

        if ($recs->isEmpty()) {
            $recs = DB::table('pdf_documents')
                ->leftJoin('pdf_interactions', 'pdf_documents.id', '=', 'pdf_interactions.pdf_document_id')
                ->select('pdf_documents.id', 'pdf_documents.filename', 'pdf_documents.file_path')
                ->selectRaw('COALESCE(SUM(pdf_interactions.weight), 0) as score')
                ->groupBy('pdf_documents.id', 'pdf_documents.filename', 'pdf_documents.file_path')
                ->orderByDesc('score')->limit(7)->get();
        }
        return response()->json($recs);
    }
}
