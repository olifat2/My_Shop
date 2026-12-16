<?php

namespace App\Services\ProductImages;

use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteProductImage
{
    public function __construct(private readonly ProductImageManagerGuard $guard)
    {
    }

    public function handle(User $manager, ProductImage $image): void
    {
        Gate::forUser($manager)->authorize('delete', $image);

        $file = DB::transaction(function () use ($manager, $image): array {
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

            $file = [
                'disk' => $lockedImage->disk,
                'path' => $lockedImage->path,
            ];
            $wasPrimary = $lockedImage->is_primary;
            $variantId = $lockedImage->product_variant_id;
            $lockedImage->delete();

            if ($wasPrimary) {
                $nextImage = ProductImage::query()
                    ->where('product_id', $product->id)
                    ->where('product_variant_id', $variantId)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($nextImage !== null) {
                    $nextImage->is_primary = true;
                    $nextImage->save();
                }
            }

            return $file;
        }, 3);

        if (! Storage::disk($file['disk'])->delete($file['path'])) {
            Log::warning('A product image database record was deleted but its file could not be removed.', [
                'disk' => $file['disk'],
                'path' => $file['path'],
                'product_image_id' => $image->getKey(),
            ]);
        }
    }
}
