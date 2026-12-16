<?php

namespace App\Services\ProductImages;

use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SetProductImagePrimary
{
    public function __construct(private readonly ProductImageManagerGuard $guard)
    {
    }

    public function handle(User $manager, ProductImage $image): ProductImage
    {
        Gate::forUser($manager)->authorize('update', $image);

        return DB::transaction(function () use ($manager, $image): ProductImage {
            $product = $this->guard->lockManageableProduct($manager, (int) $image->product_id);
            $lockedImage = ProductImage::query()
                ->whereKey($image->getKey())
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            if ($lockedImage === null) {
                throw ValidationException::withMessages([
                    'image' => 'L’image ne fait pas partie de ce produit.',
                ]);
            }

            $scope = ProductImage::query()
                ->where('product_id', $product->id)
                ->where('product_variant_id', $lockedImage->product_variant_id);

            (clone $scope)->where('is_primary', true)->update(['is_primary' => false]);

            $lockedImage->is_primary = true;
            $lockedImage->save();

            return $lockedImage->fresh();
        }, 3);
    }
}
