<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImageDeliveryController extends Controller
{
    public function show(Request $request, int $product, int $image): StreamedResponse
    {
        $store = $request->attributes->get('activeStore');

        $productModel = Product::query()
            ->whereKey($product)
            ->where('store_id', $store->id)
            ->firstOrFail();

        $imageModel = ProductImage::query()
            ->whereKey($image)
            ->where('product_id', $productModel->id)
            ->where('store_id', $store->id)
            ->firstOrFail();

        Gate::forUser($request->user())->authorize('view', $imageModel);

        $extension = match ($imageModel->mime_type) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        abort_if($extension === null, 404);

        $disk = Storage::disk($imageModel->disk);
        abort_unless($disk->exists($imageModel->path), 404);

        $stream = $disk->readStream($imageModel->path);
        abort_unless(is_resource($stream), 404);

        return response()->stream(
            static function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            },
            200,
            [
                'Content-Type' => $imageModel->mime_type,
                'Content-Length' => (string) $imageModel->size_bytes,
                'Content-Disposition' => 'inline; filename="product-image.'.$extension.'"',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}
