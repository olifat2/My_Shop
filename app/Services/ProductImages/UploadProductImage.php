<?php

namespace App\Services\ProductImages;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File as FileRule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UploadProductImage
{
    public function __construct(private readonly ProductImageManagerGuard $guard)
    {
    }

    /**
     * Store one private image for a product or one of its variants.
     *
     * @param  array{alt_text?: string|null, sort_order?: int, is_primary?: bool}  $options
     */
    public function handle(
        User $manager,
        Product $product,
        UploadedFile $file,
        ?ProductVariant $variant = null,
        array $options = []
    ): ProductImage {
        Gate::forUser($manager)->authorize('create', [ProductImage::class, $product]);

        $validated = Validator::make([
            'file' => $file,
            'alt_text' => $options['alt_text'] ?? null,
            'sort_order' => $options['sort_order'] ?? null,
            'is_primary' => $options['is_primary'] ?? null,
        ], [
            'file' => ['required', FileRule::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(10240)],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_primary' => ['nullable', 'boolean'],
        ])->validate();

        $mimeType = $file->getMimeType();
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        if ($extension === null || ! in_array($mimeType, ProductImage::MIME_TYPES, true)) {
            throw ValidationException::withMessages([
                'file' => 'Seules les images JPEG, PNG et WebP sont autorisées.',
            ]);
        }

        if ($variant !== null && (int) $variant->product_id !== (int) $product->getKey()) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'La variante doit appartenir au produit auquel l’image est associée.',
            ]);
        }

        $directory = sprintf('stores/%d/products/%d', $product->store_id, $product->getKey());
        $filename = (string) Str::uuid().'.'.$extension;
        $disk = ProductImage::DISK_LOCAL;
        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $filename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Le fichier image n’a pas pu être écrit sur le disque privé.');
        }

        $originalFilename = basename((string) $file->getClientOriginalName());
        $originalFilename = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalFilename) ?? '';
        $originalFilename = mb_substr($originalFilename, 0, 255);

        $realPath = $file->getRealPath();
        $dimensions = is_string($realPath) ? @getimagesize($realPath) : false;
        $width = is_array($dimensions) ? (int) ($dimensions[0] ?? 0) : 0;
        $height = is_array($dimensions) ? (int) ($dimensions[1] ?? 0) : 0;

        try {
            return DB::transaction(function () use (
                $manager,
                $product,
                $variant,
                $validated,
                $mimeType,
                $disk,
                $storedPath,
                $originalFilename,
                $file,
                $width,
                $height
            ): ProductImage {
                $lockedProduct = $this->guard->lockManageableProduct($manager, (int) $product->getKey());
                $variantId = null;

                if ($variant !== null) {
                    $lockedVariant = ProductVariant::query()
                        ->whereKey($variant->getKey())
                        ->where('product_id', $lockedProduct->id)
                        ->where('store_id', $lockedProduct->store_id)
                        ->where('business_domain_version_id', $lockedProduct->business_domain_version_id)
                        ->lockForUpdate()
                        ->first();

                    if ($lockedVariant === null) {
                        throw ValidationException::withMessages([
                            'product_variant_id' => 'La variante ne correspond pas au produit et à la boutique.',
                        ]);
                    }

                    $variantId = (int) $lockedVariant->id;
                }

                $scope = ProductImage::query()
                    ->where('product_id', $lockedProduct->id)
                    ->where('product_variant_id', $variantId);

                $hasPrimary = (clone $scope)->where('is_primary', true)->exists();
                $makePrimary = (bool) ($validated['is_primary'] ?? false) || ! $hasPrimary;

                if ($makePrimary) {
                    (clone $scope)->where('is_primary', true)->update(['is_primary' => false]);
                }

                $sortOrder = $validated['sort_order']
                    ?? (((clone $scope)->max('sort_order') ?? -1) + 1);

                return ProductImage::query()->create([
                    'product_id' => $lockedProduct->id,
                    'product_variant_id' => $variantId,
                    'store_id' => $lockedProduct->store_id,
                    'business_domain_version_id' => $lockedProduct->business_domain_version_id,
                    'disk' => $disk,
                    'path' => $storedPath,
                    'original_filename' => $originalFilename !== '' ? $originalFilename : null,
                    'mime_type' => $mimeType,
                    'size_bytes' => (int) $file->getSize(),
                    'width' => $width > 0 && $height > 0 ? $width : null,
                    'height' => $width > 0 && $height > 0 ? $height : null,
                    'alt_text' => $validated['alt_text'] ?? null,
                    'sort_order' => $sortOrder,
                    'is_primary' => $makePrimary,
                ]);
            }, 3);
        } catch (Throwable $exception) {
            if (! Storage::disk($disk)->delete($storedPath)) {
                Log::warning('Failed to clean up an uploaded product image after database failure.', [
                    'disk' => $disk,
                    'path' => $storedPath,
                    'product_id' => $product->getKey(),
                    'exception' => $exception->getMessage(),
                ]);
            }

            throw $exception;
        }
    }
}
