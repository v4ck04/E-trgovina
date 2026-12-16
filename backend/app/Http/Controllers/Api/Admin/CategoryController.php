<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Support\UniqueSlug;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            Category::withCount('products')->orderBy('name')->get()
        );
    }

    public function store(CategoryRequest $request): CategoryResource
    {
        $category = Category::create([
            'name' => $request->validated('name'),
            'slug' => UniqueSlug::for(Category::class, $request->validated('name')),
        ]);

        return new CategoryResource($category);
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update([
            'name' => $request->validated('name'),
            'slug' => UniqueSlug::for(Category::class, $request->validated('name'), $category->id),
        ]);

        return new CategoryResource($category);
    }

    public function destroy(Category $category): Response
    {
        // Proizvodi ostaju, category_id im postaje null (nullOnDelete u migraciji).
        $category->delete();

        return response()->noContent();
    }
}
