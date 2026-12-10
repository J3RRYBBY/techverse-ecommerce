<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Product List
    |--------------------------------------------------------------------------
    */

    public function list()
    {
        $products = Product::with('category')->latest()->get();

        $productCount = $products->count();

        return view('admin.product.list', compact('products', 'productCount'));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Page
    |--------------------------------------------------------------------------
    */

    public function createPage()
    {
        $categories = Category::query()
            ->select(['id', 'name'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.product.create', compact('categories'));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Product
    |--------------------------------------------------------------------------
    */

    public function create(Request $request, CloudinaryService $cloudinary)
    {
        // Validate category first
        $request->validate(
            [
                'categoryId' => ['required', 'exists:categories,id'],
            ],
            [
                'categoryId.required' => 'Please select a category.',
                'categoryId.exists' => 'The selected category is invalid.',
            ],
        );

        // Now find the category
        $category = Category::findOrFail($request->input('categoryId'));

        $validated = $this->validateProduct($request, $category->name, false);

        DB::transaction(function () use ($request, $validated, $category, $cloudinary) {
            // Create product
            $product = Product::create([
                'name' => $validated['title'],
                'description' => $validated['description'],
                'category_id' => $category->id,
            ]);

            // Create variants
            foreach ($validated['variants'] as $index => $variantData) {
                $attributes = $this->prepareVariantData($variantData, $category->name);

                $variant = $product->variants()->create($attributes);

                // Upload variant images
                $images = $request->file("variants.{$index}.images", []);

                $this->storeVariantImages($variant, $images ?? [], $cloudinary);
            }
        });

        return to_route('product#list')->with('success', 'Product created successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Page
    |--------------------------------------------------------------------------
    */

    public function edit(int $id)
    {
        $product = Product::with('variants.images')->findOrFail($id);

        $categories = Category::query()->orderBy('created_at', 'desc')->get();

        return view('admin.product.edit', compact('product', 'categories'));
    }

    /*
    |--------------------------------------------------------------------------
    | Update Product
    |--------------------------------------------------------------------------
    */
    public function update(Request $request, int $id, CloudinaryService $cloudinary)
    {
        $request->validate(
            [
                'categoryId' => ['required', 'exists:categories,id'],
            ],
            [
                'categoryId.required' => 'Please select a category.',
                'categoryId.exists' => 'The selected category is invalid.',
            ],
        );

        $category = Category::findOrFail($request->input('categoryId'));

        $validated = $this->validateProduct($request, $category->name, true);

        $product = Product::with('variants.images')->findOrFail($id);

        $imagesToDelete = [];

        DB::transaction(function () use ($request, $validated, $category, $product, $cloudinary, &$imagesToDelete) {
            $product->update([
                'name' => $validated['title'],
                'description' => $validated['description'],
                'category_id' => $category->id,
            ]);

            $submittedVariantIds = [];

            foreach ($validated['variants'] as $index => $variantData) {
                $attributes = $this->prepareVariantData($variantData, $category->name);

                if (!empty($variantData['id'])) {
                    $variant = $product->variants()->where('id', $variantData['id'])->firstOrFail();

                    $variant->update($attributes);
                } else {
                    $variant = $product->variants()->create($attributes);
                }

                $submittedVariantIds[] = $variant->id;

                // Delete selected existing images
                foreach ($variantData['deleteImages'] ?? [] as $imageId) {
                    $image = $variant->images()->where('id', $imageId)->first();

                    if (!$image) {
                        throw ValidationException::withMessages([
                            "variants.{$index}.deleteImages" => 'Invalid image selected for deletion.',
                        ]);
                    }

                    if ($image->image_public_id) {
                        $imagesToDelete[] = $image->image_public_id;
                    }

                    $image->delete();
                }

                // Upload new images to the correct variant
                $files = $request->file("variants.{$index}.images", []);

                foreach ($files ?? [] as $file) {
                    if (!$file->isValid()) {
                        continue;
                    }

                    $uploaded = $cloudinary->upload($file, 'techverse/products');

                    $variant->images()->create([
                        'image' => $uploaded['url'],
                        'image_public_id' => $uploaded['public_id'],
                    ]);
                }
            }

            // Delete variants removed from the form
            $removedVariants = $product->variants()->whereNotIn('id', $submittedVariantIds)->with('images')->get();

            foreach ($removedVariants as $removedVariant) {
                foreach ($removedVariant->images as $image) {
                    if ($image->image_public_id) {
                        $imagesToDelete[] = $image->image_public_id;
                    }

                    $image->delete();
                }

                $removedVariant->delete();
            }
        });

        // Delete Cloudinary files after successful database transaction
        foreach (array_unique($imagesToDelete) as $publicId) {
            $cloudinary->delete($publicId);
        }

        return to_route('product#list')->with('success', 'Product updated successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Product
    |--------------------------------------------------------------------------
    */

    public function delete(int $id, CloudinaryService $cloudinary)
    {
        $product = Product::with('variants.images')->findOrFail($id);

        $imagesToDelete = [];

        DB::transaction(function () use ($product, &$imagesToDelete) {
            foreach ($product->variants as $variant) {
                foreach ($variant->images as $image) {
                    if ($image->image_public_id) {
                        $imagesToDelete[] = $image->image_public_id;
                    }

                    $image->delete();
                }

                $variant->delete();
            }

            $product->delete();
        });

        // Delete Cloudinary images after database deletion.
        foreach (array_unique($imagesToDelete) as $publicId) {
            $cloudinary->delete($publicId);
        }

        return to_route('product#list')->with('success', 'Product deleted successfully!');
    }

    /*
    |--------------------------------------------------------------------------
    | Product Validation
    |--------------------------------------------------------------------------
    */

    private function validateProduct(Request $request, string $categoryName, bool $isUpdate): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],

            'description' => ['required', 'string'],

            'categoryId' => ['required', 'exists:categories,id'],

            'variants' => ['required', 'array', 'min:1'],

            'variants.*.attributes' => ['required', 'array'],

            'variants.*.price' => ['required', 'numeric', 'min:0'],

            'variants.*.stock' => ['required', 'integer', 'min:0'],
        ];

        // Category-specific attributes
        foreach ($this->getCategoryAttributes($categoryName) as $key => $label) {
            $rules["variants.*.attributes.{$key}"] = ['required', 'string', 'max:255'];
        }

        if ($isUpdate) {
            $rules['variants.*.id'] = ['nullable', 'integer', 'exists:product_variants,id'];

            $rules['variants.*.images'] = ['nullable', 'array'];

            $rules['variants.*.images.*'] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:30720'];

            $rules['variants.*.deleteImages'] = ['nullable', 'array'];

            $rules['variants.*.deleteImages.*'] = ['integer', 'exists:product_images,id'];
        } else {
            $rules['variants.*.images'] = ['required', 'array', 'min:2'];

            $rules['variants.*.images.*'] = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:30720'];
        }

        $attributes = [
            'title' => 'product name',
            'description' => 'product description',
            'categoryId' => 'category',

            'variants.*.price' => 'variant price',
            'variants.*.stock' => 'variant stock',

            'variants.*.images' => 'variant images',
            'variants.*.images.*' => 'product image',

            'variants.*.deleteImages.*' => 'existing product image',
        ];

        // Category-specific attribute names
        foreach ($this->getCategoryAttributes($categoryName) as $key => $label) {
            $attributes["variants.*.attributes.{$key}"] = strtolower($label);
        }

        return $request->validate($rules, [], $attributes);
    }

    /*
    |--------------------------------------------------------------------------
    | Get Category Attributes
    |--------------------------------------------------------------------------
    */

    private function getCategoryAttributes(string $categoryName): array
    {
        $name = strtolower(trim($categoryName));

        if (str_contains($name, 'iphone')) {
            return [
                'storage' => 'Storage',
                'color' => 'Color',
            ];
        } elseif (str_contains($name, 'mac')) {
            return [
                'chip' => 'Chip',
                'ram' => 'RAM',
                'storage' => 'Storage',
                'color' => 'Color',
            ];
        } elseif (str_contains($name, 'ipad')) {
            return [
                'storage' => 'Storage',
                'connectivity' => 'Connectivity',
                'color' => 'Color',
            ];
        }

        // Default category
        return [
            'storage' => 'Storage',
            'color' => 'Color',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Prepare Variant Data
    |--------------------------------------------------------------------------
    */

    private function prepareVariantData(array $variantData, string $categoryName): array
    {
        $attributes = [];

        foreach ($this->getCategoryAttributes($categoryName) as $key => $label) {
            $attributes[$key] = $variantData['attributes'][$key];
        }

        return [
            'attributes' => $attributes,

            // Legacy columns for existing storefront compatibility.
            'capacity' => $attributes['storage'] ?? '',

            'color' => $attributes['color'] ?? '',

            'price' => $variantData['price'],

            'stock' => $variantData['stock'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Store Variant Images
    |--------------------------------------------------------------------------
    */

    private function storeVariantImages(ProductVariant $variant, array $images, CloudinaryService $cloudinary): void
    {
        foreach ($images as $image) {
            if (!$image->isValid()) {
                continue;
            }

            $uploaded = $cloudinary->upload($image, 'techverse/products');

            $variant->images()->create([
                'image' => $uploaded['url'],
                'image_public_id' => $uploaded['public_id'],
            ]);
        }
    }
}
