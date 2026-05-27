<?php
$apiKey = env('OPENROUTER_API_KEY');
$query = "Limpia tapicería";

$res = Illuminate\Support\Facades\Http::withHeaders(['Authorization' => "Bearer $apiKey"])
    ->post('https://openrouter.ai/api/v1/embeddings', [
        'model' => 'nvidia/llama-nemotron-embed-vl-1b-v2:free',
        'input' => $query
    ]);

echo "OpenRouter Response Status: " . $res->status() . "\n";
if (!$res->successful()) {
    echo "Body: " . $res->body() . "\n";
    exit;
}

$vector = $res->json('data.0.embedding');
if (!$vector) {
    echo "No embedding returned!\n";
    print_r($res->json());
    exit;
}

echo "Vector size: " . count($vector) . "\n";
while (count($vector) < 3072) {
    $vector[] = 0.0;
}
$vectorStr = '[' . implode(',', $vector) . ']';

$results = Illuminate\Support\Facades\DB::table('products')
    ->select('prod_id', 'prod_name')
    ->selectRaw('embedding <=> ?::vector AS distance', [$vectorStr])
    ->orderBy('distance')->limit(5)->get();

echo "Results count without distance filter: " . $results->count() . "\n";
foreach ($results as $r) {
    echo "ID: $r->prod_id, Distance: $r->distance\n";
}

$resultsFiltered = Illuminate\Support\Facades\DB::table('products')
    ->select('prod_id', 'prod_name')
    ->selectRaw('embedding <=> ?::vector AS distance', [$vectorStr])
    ->whereRaw('embedding <=> ?::vector < 0.85', [$vectorStr])
    ->orderBy('distance')->limit(5)->get();

echo "Results count with < 0.85 filter: " . $resultsFiltered->count() . "\n";
