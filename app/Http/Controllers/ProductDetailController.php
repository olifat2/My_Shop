<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductDetailController extends Controller
{
    public function show(Request $request, int $product): View
    {
        $store = $request->attributes->get('activeStore');

        $product = Product::query()
            ->whereKey($product)
            ->where('store_id', $store->id)
            ->with([
                'category:id,name',
                'attributeValues.attributeTemplate',
                'images' => static fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'variants.attributeValues.attributeTemplate',
                'variants.images' => static fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            ])
            ->firstOrFail();

        Gate::forUser($request->user())->authorize('view', $product);

        $productAttributes = $this->presentAttributeValues($product->attributeValues);
        $variantAttributes = $product->variants->mapWithKeys(
            fn ($variant): array => [$variant->id => $this->presentAttributeValues($variant->attributeValues)]
        );

        return view('products.show', [
            'store' => $store,
            'product' => $product,
            'productAttributes' => $productAttributes,
            'variantAttributes' => $variantAttributes,
            'generalImages' => $product->images->whereNull('product_variant_id')->values(),
        ]);
    }

    /**
     * @param  EloquentCollection<int, \App\Models\ProductAttributeValue|\App\Models\VariantAttributeValue>  $values
     * @return array<int, array{name: string, value: string, unit: string|null}>
     */
    private function presentAttributeValues(EloquentCollection $values): array
    {
        return $values->map(function ($record): ?array {
            $attribute = $record->attributeTemplate;

            if ($attribute === null) {
                return null;
            }

            $value = $record->getTypedValue();

            if ($value === null || $value === '') {
                return null;
            }

            $unit = null;

            $display = match ($attribute->data_type) {
                'boolean' => $value ? 'Oui' : 'Non',
                'single_select' => $this->choiceLabel($attribute->options ?? [], (string) $value),
                'multi_select' => $this->multipleChoiceLabels($attribute->options ?? [], is_array($value) ? $value : []),
                'measurement' => $this->formatDecimal($value),
                'decimal' => $this->formatDecimal($value),
                default => is_array($value) ? implode(', ', array_map('strval', $value)) : (string) $value,
            };

            if ($attribute->data_type === 'measurement' && $attribute->unit_code !== null) {
                $unit = (string) $attribute->unit_code;
            }

            return [
                'name' => (string) $attribute->name,
                'value' => $display,
                'unit' => $unit,
            ];
        })->filter()->values()->all();
    }

    /** @param array<int, array<string, mixed>> $options */
    private function choiceLabel(array $options, string $selected): string
    {
        foreach ($options as $option) {
            if (isset($option['value'], $option['label']) && (string) $option['value'] === $selected) {
                return (string) $option['label'];
            }
        }

        return $selected;
    }

    /** @param array<int, array<string, mixed>> $options
     *  @param array<int, mixed> $selectedValues
     */
    private function multipleChoiceLabels(array $options, array $selectedValues): string
    {
        $labels = array_map(
            fn ($selected): string => $this->choiceLabel($options, (string) $selected),
            $selectedValues
        );

        return implode(', ', $labels);
    }

    private function formatDecimal(mixed $value): string
    {
        if (! is_numeric($value)) {
            return (string) $value;
        }

        return rtrim(rtrim(number_format((float) $value, 4, ',', ' '), '0'), ',');
    }
}
