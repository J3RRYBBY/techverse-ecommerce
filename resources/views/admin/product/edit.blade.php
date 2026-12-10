@extends ('layouts.admin.app')

@section ('content')
    @php
        $selectedCategoryId = old('categoryId', $product->category_id);
        $selectedCategory = $categories->firstWhere('id', $selectedCategoryId);

        // Restore submitted variants after validation failure.
        // Otherwise, load variants from the database.
        $variantData = old('variants');

        if ($variantData === null) {
            $variantData = $product->variants
                ->map(function ($variant) {
                    return [
                        'id' => $variant->id,
                        'attributes' => $variant->attributes ?? [
                            'storage' => $variant->capacity,
                            'color' => $variant->color,
                        ],
                        'price' => $variant->price,
                        'stock' => $variant->stock,
                    ];
                })
                ->toArray();
        }
    @endphp

    <div class="px-10 py-7">
        <form
            action="{{ route('product#update', $product->id) }}"
            method="POST"
            enctype="multipart/form-data"
            data-loading-form
            data-loading-title="Updating product..."
            data-loading-text="Please wait while we update your product."
            data-loading-button="Updating..."
        >
            @csrf
            @method ('PUT')

            {{-- Header --}}
            <div class="flex items-center gap-4 pb-3">
                <a
                    href="{{ route('product#list') }}"
                    class="flex items-center justify-center w-10 h-10 text-gray-600 transition bg-white border border-gray-200 rounded-lg hover:bg-gray-100"
                >
                    <i class="text-sm fa-solid fa-arrow-left"></i>
                </a>

                <h1 class="text-2xl font-medium text-gray-800">Edit Product</h1>
            </div>

            <div class="flex justify-between gap-7">
                <div class="w-full p-5 overflow-visible bg-white rounded-lg shadow-sm">
                    {{-- Product Information --}}
                    <h2 class="mb-5 text-lg font-medium text-gray-800">Product Information</h2>

                    {{-- Name --}}
                    <p class="mt-4 text-sm">Name</p>

                    <input
                        type="text"
                        name="title"
                        value="{{ old('title', $product->name) }}"
                        placeholder="Enter product name"
                        class="w-full px-4 py-2.5 mt-2 text-sm rounded-lg shadow-sm border focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400 @error('title') outline outline-1 outline-red-500 @enderror"
                    />

                    @error ('title')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    {{-- Description --}}
                    <p class="mt-4 text-sm">Description</p>

                    <textarea
                        name="description"
                        rows="8"
                        placeholder="Enter product description"
                        class="resize-none w-full px-4 py-2.5 mt-2 text-sm rounded-lg shadow-sm border focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400 @error('description') outline outline-1 outline-red-500 @enderror"
                        >{{ old('description', $product->description) }}</textarea
                    >

                    @error ('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    {{-- Category --}}
                    <div class="relative w-full mt-4">
                        <p class="mb-1 text-sm">Category</p>

                        <input type="hidden" name="categoryId" id="category_id" value="{{ $selectedCategoryId }}" />

                        <button
                            type="button"
                            id="categoryButton"
                            aria-expanded="false"
                            class="inline-flex items-center justify-between w-full px-4 py-2.5 mt-2 text-sm rounded-lg shadow-sm border focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                        >
                            <span
                                id="selectedLabel"
                                class="{{ $selectedCategory ? 'text-gray-800' : 'text-gray-400' }}"
                            >
                                {{ $selectedCategory?->name ?? 'Select Category' }}
                            </span>

                            <i class="text-gray-400 fa-solid fa-chevron-down"></i>
                        </button>

                        @error ('categoryId')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror

                        <div
                            id="categoryMenu"
                            class="absolute left-0 z-30 hidden w-full mt-2 overflow-y-auto bg-white border rounded-md shadow-lg top-full max-h-64"
                        >
                            @foreach ($categories as $category)
                                <button
                                    type="button"
                                    class="block w-full px-4 py-2.5 text-sm text-left hover:bg-lime-50 category-item"
                                    data-id="{{ $category->id }}"
                                    data-name="{{ $category->name }}"
                                >
                                    {{ $category->name }}
                                </button>
                            @endforeach

                            <a
                                href="{{ route('category#list') }}"
                                class="flex items-center gap-2 px-4 py-2.5 text-sm border-t hover:bg-lime-50"
                            >
                                <i class="fa-solid fa-plus"></i>
                                Create Category
                            </a>
                        </div>
                    </div>

                    {{-- Variants Header --}}
                    <div class="flex items-center justify-between mt-6">
                        <div>
                            <h2 class="text-lg font-medium text-gray-800">Product Variants</h2>

                            <p class="text-sm text-gray-500">Configure attributes, price, stock and images.</p>
                        </div>

                        <button
                            type="button"
                            id="addVariant"
                            class="flex items-center gap-2 px-5 py-2.5 text-sm font-medium rounded-full bg-lime-400 text-gray-900 transition duration-200 hover:bg-lime-500"
                        >
                            <i class="text-sm fa-solid fa-plus"></i>
                            Add Variant
                        </button>
                    </div>

                    {{--Variant Validation Summary --}}
                    @if ($errors->has('variants') || collect($errors->keys())->contains(fn($key) => str_starts_with($key, 'variants.')))
                        <div class="p-4 mt-4 text-sm text-red-600 border border-red-200 rounded-lg bg-red-50">
                            <p class="mb-2 font-semibold">Product variant validation errors:</p>

                            <ul class="pl-5 space-y-1 list-disc">
                                @foreach ($errors->getMessages() as $field => $messages)
                                    @if (str_starts_with($field, 'variants.'))
                                        @foreach ($messages as $message)
                                            <li>{{ $message }}</li>
                                        @endforeach
                                    @endif
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Variants --}}
                    <div id="variants-container" class="mt-5 space-y-4">
                        @foreach ($variantData as $index => $variant)
                            @php
                                $variantId = $variant['id'] ?? null;

                                $existingVariant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;

                                $attributes = $variant['attributes'] ?? [];

                                // Support older variants that used capacity and color.
                                $attributes['storage'] ??= $variant['capacity'] ?? '';
                                $attributes['color'] ??= $variant['color'] ?? '';
                            @endphp

                            <div
                                class="p-4 bg-white border border-gray-200 rounded-xl variant-row"
                                data-index="{{ $index }}"
                            >
                                {{-- Existing Variant ID --}}
                                @if ($existingVariant)
                                    <input
                                        type="hidden"
                                        name="variants[{{ $index }}][id]"
                                        value="{{ $existingVariant->id }}"
                                    />
                                @endif

                                {{-- Variant Header --}}
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex items-center justify-center w-8 h-8 text-sm font-semibold text-gray-800 rounded-full bg-lime-400 variant-number"
                                        >
                                            {{ $index + 1 }}
                                        </div>

                                        <div>
                                            <p class="text-sm font-medium text-gray-800 variant-title">
                                                Variant {{ $index + 1 }}
                                            </p>

                                            <p class="text-xs text-gray-500">Configure this product variation</p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        class="flex items-center justify-center w-8 h-8 text-red-500 rounded-full remove-variant bg-red-50 hover:bg-red-100"
                                        aria-label="Remove variant"
                                    >
                                        <i class="text-sm fa-solid fa-trash"></i>
                                    </button>
                                </div>

                                {{-- Attributes --}}
                                <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2 variant-attributes">
                                    @foreach ($attributes as $key => $value)
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700">
                                                {{ ucfirst($key) }}
                                            </label>

                                            <input
                                                type="text"
                                                name="variants[{{ $index }}][attributes][{{ $key }}]"
                                                data-attribute-key="{{ $key }}"
                                                value="{{ $value }}"
                                                placeholder="Enter {{ $key }}"
                                                required
                                                class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                                            />
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Price and Stock --}}
                                <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700"> Price </label>

                                        <input
                                            type="text"
                                            name="variants[{{ $index }}][price]"
                                            value="{{ $variant['price'] ?? '' }}"
                                            placeholder="Enter product price"
                                            required
                                            class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                                        />
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700"> Stock </label>

                                        <input
                                            type="text"
                                            name="variants[{{ $index }}][stock]"
                                            value="{{ $variant['stock'] ?? '' }}"
                                            placeholder="Enter stock quantity"
                                            required
                                            class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                                        />
                                    </div>
                                </div>

                                {{-- Images --}}
                                <div class="mt-5">
                                    <p class="text-sm font-medium text-gray-700">Product Images</p>

                                    <div class="flex items-center h-24 gap-3 mt-2 overflow-x-auto thumbnail-container">
                                        {{-- Existing Images --}}
                                        @if ($existingVariant)
                                            @foreach ($existingVariant->images as $image)
                                                <div
                                                    class="relative flex-shrink-0 w-20 h-20 existing-image"
                                                    data-image-id="{{ $image->id }}"
                                                >
                                                    <img
                                                        src="{{ $image->image }}"
                                                        class="object-cover w-20 h-20 border rounded-lg"
                                                        alt="Product image"
                                                    />

                                                    <button
                                                        type="button"
                                                        class="absolute flex items-center justify-center w-5 h-5 rounded-full bg-lime-400 -top-2 -right-2 remove-existing-image"
                                                        data-image-id="{{ $image->id }}"
                                                        aria-label="Remove existing image"
                                                    >
                                                        <i class="text-[8px] fa-solid fa-x"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        @endif

                                        {{-- Upload New Images --}}
                                        <label
                                            class="flex items-center justify-center flex-shrink-0 w-20 h-20 border-2 border-dashed rounded-lg cursor-pointer upload-box hover:bg-gray-50"
                                        >
                                            <i class="text-xl text-black/70 fa-solid fa-plus"></i>

                                            <input
                                                type="file"
                                                name="variants[{{ $index }}][images][]"
                                                multiple
                                                accept="image/*"
                                                class="hidden image-input"
                                            />
                                        </label>
                                    </div>

                                    {{-- Deleted Images --}}
                                    <div class="deleted-images"></div>

                                    {{-- Image Errors --}}
                                    @error ("variants.$index.images")
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror

                                    @error ("variants.$index.images.*")
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror

                                    @error ("variants.$index.deleteImages")
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Submit --}}
                    <div class="flex justify-end pt-5">
                        <button
                            type="submit"
                            class="px-6 py-3 text-sm duration-200 rounded-full bg-lime-400 hover:bg-lime-500"
                        >
                            <i class="pr-3 text-sm fa-solid fa-check"></i>
                            Update Product
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- JavaScript --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('variants-container');
            const addButton = document.getElementById('addVariant');

            const categoryInput = document.getElementById('category_id');
            const categoryButton = document.getElementById('categoryButton');
            const categoryMenu = document.getElementById('categoryMenu');
            const selectedLabel = document.getElementById('selectedLabel');

            let selectedCategoryName = selectedLabel.textContent.trim();

            // Track selected files separately for each input.
            const selectedFiles = new WeakMap();

            // Prevent duplicate asynchronous previews.
            const pendingPreviews = new WeakMap();

            // Category-specific attributes. Keep these consistent with Add Product.
            const categoryAttributes = {
                iphone: [
                    { key: 'storage', label: 'Storage', placeholder: '256GB' },
                    { key: 'color', label: 'Color', placeholder: 'Black' },
                ],

                mac: [
                    { key: 'chip', label: 'Chip', placeholder: 'M5 Pro' },
                    { key: 'ram', label: 'RAM', placeholder: '24GB' },
                    { key: 'storage', label: 'Storage', placeholder: '512GB' },
                    { key: 'color', label: 'Color', placeholder: 'Silver' },
                ],

                ipad: [
                    { key: 'storage', label: 'Storage', placeholder: '256GB' },
                    { key: 'connectivity', label: 'Connectivity', placeholder: 'Wi-Fi + Cellular' },
                    { key: 'color', label: 'Color', placeholder: 'Space Black' },
                ],
            };

            const defaultAttributes = [
                { key: 'storage', label: 'Storage', placeholder: '128GB' },
                { key: 'color', label: 'Color', placeholder: 'Black' },
            ];

            // ------------------------------------------
            // Helpers
            // ------------------------------------------

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, function (character) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;',
                    }[character];
                });
            }

            function getCategoryType() {
                const name = selectedCategoryName.toLowerCase().trim();

                if (name.includes('iphone')) return 'iphone';
                if (name.includes('mac')) return 'mac';
                if (name.includes('ipad')) return 'ipad';

                return 'default';
            }

            function getAttributes() {
                return categoryAttributes[getCategoryType()] || defaultAttributes;
            }

            function getFileKey(file) {
                return `${file.name}-${file.size}-${file.lastModified}`;
            }

            function isSameFile(first, second) {
                return (
                    first.name === second.name &&
                    first.size === second.size &&
                    first.lastModified === second.lastModified
                );
            }

            function getAttributeValues(row) {
                const values = {};

                row.querySelectorAll('[data-attribute-key]').forEach((input) => {
                    values[input.dataset.attributeKey] = input.value;
                });

                return values;
            }

            function createAttributeFields(index, values = {}) {
                return getAttributes()
                    .map((attribute) => {
                        const value = values[attribute.key] ?? '';

                        return `
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                ${escapeHtml(attribute.label)}
                            </label>

                            <input
                                type="text"
                                name="variants[${index}][attributes][${attribute.key}]"
                                data-attribute-key="${attribute.key}"
                                value="${escapeHtml(value)}"
                                placeholder="Enter ${escapeHtml(attribute.placeholder)}"
                                required
                                class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                            />
                        </div>
                    `;
                    })
                    .join('');
            }

            function updateVariantNumbers() {
                const rows = container.querySelectorAll('.variant-row');

                rows.forEach((row, index) => {
                    row.dataset.index = index;

                    row.querySelector('.variant-number').textContent = index + 1;
                    row.querySelector('.variant-title').textContent = `Variant ${index + 1}`;

                    row.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replace(/variants\[\d+\]/, `variants[${index}]`);
                    });
                });
            }

            // ------------------------------------------
            // Add new variant
            // ------------------------------------------

            function createVariant(index) {
                const row = document.createElement('div');

                row.className = 'p-4 bg-white border border-gray-200 rounded-xl variant-row';
                row.dataset.index = index;

                row.innerHTML = `
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex items-center justify-center w-8 h-8 text-sm font-semibold text-gray-800 rounded-full bg-lime-400 variant-number">
                                ${index + 1}
                            </div>

                            <div>
                                <p class="text-sm font-medium text-gray-800 variant-title">
                                    Variant ${index + 1}
                                </p>

                                <p class="text-xs text-gray-500">
                                    Configure this product variation
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="flex items-center justify-center w-8 h-8 text-red-500 rounded-full remove-variant bg-red-50 hover:bg-red-100"
                        >
                            <i class="text-sm fa-solid fa-trash"></i>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2 variant-attributes">
                        ${createAttributeFields(index)}
                    </div>

                    <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                Price
                            </label>

                            <input
                                type="text"
                                name="variants[${index}][price]"
                                placeholder="Enter product price"
                                required
                                class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">
                                Stock
                            </label>

                            <input
                                type="text"
                                name="variants[${index}][stock]"
                                placeholder="Enter stock quantity"
                                required
                                class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                            />
                        </div>
                    </div>

                    <div class="mt-5">
                        <p class="text-sm font-medium text-gray-700">
                            Product Images
                        </p>

                        <div class="flex items-center h-24 gap-3 mt-2 overflow-x-auto thumbnail-container">
                            <label class="flex items-center justify-center flex-shrink-0 w-20 h-20 border-2 border-dashed rounded-lg cursor-pointer upload-box hover:bg-gray-50">
                                <i class="text-xl text-black/70 fa-solid fa-plus"></i>

                                <input
                                    type="file"
                                    name="variants[${index}][images][]"
                                    multiple
                                    accept="image/*"
                                    class="hidden image-input"
                                />
                            </label>
                        </div>

                        <div class="deleted-images"></div>
                    </div>
                `;

                return row;
            }

            addButton.addEventListener('click', function () {
                const index = container.querySelectorAll('.variant-row').length;

                container.appendChild(createVariant(index));
                updateVariantNumbers();
            });

            // ------------------------------------------
            // Remove variant
            // ------------------------------------------

            container.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-variant');

                if (!button) return;

                const rows = container.querySelectorAll('.variant-row');

                if (rows.length <= 1) {
                    alert('You must have at least one product variant.');
                    return;
                }

                button.closest('.variant-row').remove();

                updateVariantNumbers();
            });

            // ------------------------------------------
            // Image preview
            // ------------------------------------------

            function createThumbnail(imageUrl, file, row) {
                const thumbnailContainer = row.querySelector('.thumbnail-container');

                const wrapper = document.createElement('div');

                wrapper.className = 'relative flex-shrink-0 w-20 h-20 image-preview';

                const image = document.createElement('img');

                image.src = imageUrl;
                image.alt = file.name;
                image.dataset.name = file.name;
                image.dataset.size = file.size;
                image.dataset.lastModified = file.lastModified;

                image.className = 'object-cover w-20 h-20 border rounded-lg';

                const deleteButton = document.createElement('button');

                deleteButton.type = 'button';
                deleteButton.className =
                    'absolute flex items-center justify-center w-5 h-5 bg-lime-400 rounded-full -top-2 -right-2 delete-image';

                deleteButton.setAttribute('aria-label', 'Remove image');
                deleteButton.innerHTML = '<i class="text-[8px] fa-solid fa-x"></i>';

                wrapper.appendChild(image);
                wrapper.appendChild(deleteButton);

                const uploadBox = thumbnailContainer.querySelector('.upload-box');

                thumbnailContainer.insertBefore(wrapper, uploadBox);
            }

            container.addEventListener('change', function (event) {
                if (!event.target.matches('.image-input')) return;

                const input = event.target;
                const row = input.closest('.variant-row');

                if (!row) return;

                const previousFiles = selectedFiles.get(input) || [];
                const newFiles = Array.from(input.files);

                const mergedFiles = [...previousFiles];

                newFiles.forEach((file) => {
                    if (!file.type.startsWith('image/')) return;

                    if (!mergedFiles.some((existing) => isSameFile(existing, file))) {
                        mergedFiles.push(file);
                    }
                });

                const dataTransfer = new DataTransfer();

                mergedFiles.forEach((file) => dataTransfer.items.add(file));

                input.files = dataTransfer.files;
                selectedFiles.set(input, mergedFiles);

                if (!pendingPreviews.has(input)) {
                    pendingPreviews.set(input, new Set());
                }

                const pending = pendingPreviews.get(input);

                const existingKeys = new Set(
                    Array.from(row.querySelectorAll('.image-preview img')).map((image) => {
                        return getFileKey({
                            name: image.dataset.name,
                            size: Number(image.dataset.size),
                            lastModified: Number(image.dataset.lastModified),
                        });
                    }),
                );

                mergedFiles.forEach((file) => {
                    const key = getFileKey(file);

                    if (existingKeys.has(key) || pending.has(key)) return;

                    existingKeys.add(key);
                    pending.add(key);

                    const reader = new FileReader();

                    reader.onload = function (readerEvent) {
                        const currentFiles = selectedFiles.get(input) || [];

                        if (!row.isConnected) return;

                        if (!currentFiles.some((current) => isSameFile(current, file))) {
                            return;
                        }

                        createThumbnail(readerEvent.target.result, file, row);
                    };

                    reader.onerror = function () {
                        console.error('Failed to read image:', file.name);
                    };

                    reader.onloadend = function () {
                        pending.delete(key);
                    };

                    reader.readAsDataURL(file);
                });
            });

            // ------------------------------------------
            // Delete newly selected image
            // ------------------------------------------

            container.addEventListener('click', function (event) {
                const button = event.target.closest('.delete-image');

                if (!button) return;

                const wrapper = button.closest('.image-preview');

                if (!wrapper) return;

                const row = wrapper.closest('.variant-row');
                const input = row.querySelector('.image-input');
                const image = wrapper.querySelector('img');

                const fileToRemove = {
                    name: image.dataset.name,
                    size: Number(image.dataset.size),
                    lastModified: Number(image.dataset.lastModified),
                };

                const currentFiles = selectedFiles.get(input) || [];

                const updatedFiles = currentFiles.filter((file) => !isSameFile(file, fileToRemove));

                const dataTransfer = new DataTransfer();

                updatedFiles.forEach((file) => dataTransfer.items.add(file));

                input.files = dataTransfer.files;
                selectedFiles.set(input, updatedFiles);

                wrapper.remove();
            });

            // ------------------------------------------
            // Delete existing server-side image
            // ------------------------------------------

            container.addEventListener('click', function (event) {
                const button = event.target.closest('.remove-existing-image');

                if (!button) return;

                const row = button.closest('.variant-row');

                if (!row) return;

                const imageId = button.dataset.imageId;
                const deletedImagesContainer = row.querySelector('.deleted-images');

                if (!imageId || !deletedImagesContainer) return;

                // Prevent submitting the same deletion twice.
                const alreadyMarked = Array.from(deletedImagesContainer.querySelectorAll('input')).some(
                    (input) => input.value === imageId,
                );

                if (alreadyMarked) return;

                const hiddenInput = document.createElement('input');

                hiddenInput.type = 'hidden';
                hiddenInput.name = `variants[${row.dataset.index}][deleteImages][]`;
                hiddenInput.value = imageId;

                deletedImagesContainer.appendChild(hiddenInput);

                button.closest('.existing-image').remove();
            });

            // ------------------------------------------
            // Category dropdown
            // ------------------------------------------

            categoryButton.addEventListener('click', function (event) {
                event.stopPropagation();

                const isHidden = categoryMenu.classList.toggle('hidden');

                categoryButton.setAttribute('aria-expanded', String(!isHidden));
            });

            categoryMenu.addEventListener('click', function (event) {
                const item = event.target.closest('.category-item');

                if (!item) return;

                categoryInput.value = item.dataset.id;
                selectedCategoryName = item.dataset.name || '';

                selectedLabel.textContent = selectedCategoryName;
                selectedLabel.classList.remove('text-gray-400');

                categoryMenu.classList.add('hidden');

                categoryButton.setAttribute('aria-expanded', 'false');

                refreshVariantAttributes();
            });

            document.addEventListener('click', function (event) {
                if (!categoryButton.contains(event.target) && !categoryMenu.contains(event.target)) {
                    categoryMenu.classList.add('hidden');
                    categoryButton.setAttribute('aria-expanded', 'false');
                }
            });

            // ------------------------------------------
            // Refresh attributes after category change
            // ------------------------------------------

            function refreshVariantAttributes() {
                const rows = container.querySelectorAll('.variant-row');

                rows.forEach((row, index) => {
                    const oldValues = getAttributeValues(row);

                    const attributesContainer = row.querySelector('.variant-attributes');

                    attributesContainer.innerHTML = createAttributeFields(index, oldValues);
                });

                updateVariantNumbers();
            }

            // ------------------------------------------
            // Initialize
            // ------------------------------------------

            updateVariantNumbers();
        });
    </script>
@endsection
