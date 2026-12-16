<?php

namespace App\Services\ProductImages;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReorderProductImages
{
    public function __construct(private readonly ProductImageManagerGuard $guard)
    {
    }

    /**
     * The submitted list must contain every image in the selected group exactly
     * once. Positions are normalized to 0..n-1.
     *
     * @param  array<int, int|string>  $orderedImageIds
     * @return array<int, ProductImage>
     */
    public function handle(
        User $manager,
        Product $product,
        array $orderedImageIds,
        ?ProductVariant $variant = null
    ): array {
        Gate::forUser($manager)->authorize('reorder', [ProductImage::class, $product]);

        $validated = Validator::make([
            'image_ids' => $orderedImageIds,
        ], [
            'image_ids' => ['present', 'array'],
            'image_ids.*' => ['required', 'integer', 'min:1'],
        ])->validate();

        return DB::transaction(function () use ($manager, $product, $variant, $validated): array {
            $lockedProduct = $this->guard->lockManageableProduct($manager, (int) $product->getKey());
            $variantId = null;

            if ($variant !== null) {
                $validVariant = ProductVariant::query()
                    ->whereKey($variant->getKey())
                    ->where('product_id', $lockedProduct->id)
                    ->where('store_id', $lockedProduct->store_id)
                    ->where('business_domain_version_id', $lockedProduct->business_domain_version_id)
                    ->exists();

                if (! $validVariant) {
                    throw ValidationException::withMessages([
                        'product_variant_id' => 'La variante ne correspond pas au produit.',
                    ]);
                }

                $variantId = (int) $variant->getKey();
            }

            $submittedIds = array_map('intval', $validated['image_ids']);
            if (count($submittedIds) !== count(array_unique($submittedIds))) {
                throw ValidationException::withMessages([
                    'image_ids' => 'Une image ne peut pas apparaître plusieurs fois dans l’ordre.',
                ]);
            }

            $scope = ProductImage::query()
                ->where('product_id', $lockedProduct->id)
                ->where('product_variant_id', $variantId);
            $existingIds = (clone $scope)->orderBy('sort_order')->orderBy('id')->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $expected = $existingIds;
            $received = $submittedIds;
            sort($expected);
            sort($received);

            if ($expected !== $received) {
                throw ValidationException::withMessages([
                    'image_ids' => 'La liste doit contenir exactement les images du même groupe, sans en omettre ni en ajouter.',
                ]);
            }

            foreach ($submittedIds as $position => $imageId) {
                (clone $scope)->whereKey($imageId)->update(['sort_order' => $position]);
            }

            return (clone $scope)->orderBy('sort_order')->orderBy('id')->get()->all();
        }, 3);
    }
}
