<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Support\UniqueSlug;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Admin CRUD za proizvode. Admin vidi i neaktivne (sakrivene) proizvode.
 */
class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $products = Product::query()
            ->with('category')
            ->search($request->query('search'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request): ProductResource
    {
        $data = $request->safe()->except('image');
        $data['slug'] = UniqueSlug::for(Product::class, $data['name']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request->file('image'));
        }

        $product = Product::create($data);

        return new ProductResource($product->load('category'));
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('category'));
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $data = $request->safe()->except(['image', 'remove_image']);

        if ($data['name'] !== $product->name) {
            $data['slug'] = UniqueSlug::for(Product::class, $data['name'], $product->id);
        }

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            $this->deleteImage($product);
            $data['image_path'] = $request->hasFile('image')
                ? $this->storeImage($request->file('image'))
                : null;
        }

        $product->update($data);

        return new ProductResource($product->load('category'));
    }

    public function destroy(Product $product): Response
    {
        $this->deleteImage($product);
        $product->delete();

        return response()->noContent();
    }

    private function storeImage(UploadedFile $image): string
    {
        return $image->store('products', config('store.images_disk'));
    }

    private function deleteImage(Product $product): void
    {
        if ($product->image_path) {
            Storage::disk(config('store.images_disk'))->delete($product->image_path);
        }
    }
}
