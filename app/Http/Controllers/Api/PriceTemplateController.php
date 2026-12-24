<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\PriceTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Shabllonet e kostove dhe çmimet e tyre sipas madhësisë dhe zonës. */
class PriceTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(PriceTemplate::with('items', 'clients:id,business_name,price_template_id')->withCount('clients')->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->save(new PriceTemplate, $this->validated($request)), 201);
    }

    public function update(Request $request, PriceTemplate $priceTemplate): JsonResponse
    {
        return response()->json($this->save($priceTemplate, $this->validated($request, $priceTemplate)));
    }

    /** Kalon klientët e zgjedhur në këtë shabllon; porositë e tyre të vjetra nuk ndryshojnë. */
    public function assignClients(Request $request, PriceTemplate $priceTemplate): JsonResponse
    {
        $data = $request->validate([
            'client_ids' => ['required', 'array', 'min:1'],
            'client_ids.*' => ['integer', 'distinct', 'exists:clients,id'],
        ]);

        DB::transaction(fn () => Client::findMany($data['client_ids'])->each->update(['price_template_id' => $priceTemplate->id]));

        return response()->json(['message' => count($data['client_ids']) === 1
            ? "Klienti kaloi në shabllonin {$priceTemplate->name}."
            : count($data['client_ids'])." klientë kaluan në shabllonin {$priceTemplate->name}."]);
    }

    public function destroy(PriceTemplate $priceTemplate): Response
    {
        abort_if($priceTemplate->is_default, 422, 'Shablloni standard nuk fshihet.');
        abort_if($priceTemplate->clients()->exists(), 422, 'Ky shabllon u është caktuar klientëve. Caktoju një tjetër së pari.');

        DB::transaction(function () use ($priceTemplate) {
            $priceTemplate->items->each->delete(); // një nga një, që çmimet të ruhen në historik
            $priceTemplate->delete();
        });

        return response()->noContent();
    }

    private function save(PriceTemplate $template, array $data): PriceTemplate
    {
        return DB::transaction(function () use ($template, $data) {
            $template->fill(['name' => $data['name'], 'description' => $data['description'] ?? null])->save();

            foreach ($data['items'] as $item) {
                $template->items()->updateOrCreate(
                    ['package_size_id' => $item['package_size_id'], 'zone_id' => $item['zone_id']],
                    ['delivery_price' => $item['delivery_price'], 'return_price' => $item['return_price']],
                );
            }

            return $template->load('items');
        });
    }

    private function validated(Request $request, ?PriceTemplate $template = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('price_templates')->ignore($template)],
            'description' => ['nullable', 'string', 'max:200'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.package_size_id' => ['required', 'exists:package_sizes,id'],
            'items.*.zone_id' => ['required', 'exists:zones,id'],
            'items.*.delivery_price' => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'items.*.return_price' => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
        ]);
    }
}
