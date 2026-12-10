@extends ('layouts.admin.app')

@section ('content')
    @php
        $variants = old('variants', [
            [
                'attributes' => [],
                'price' => '',
                'stock' => '',
            ],
        ]);

        $selectedCategory = $categories->firstWhere('id', old('categoryId'));
    @endphp

    <div class="px-10 py-7">
        <form
            action="{{ route('product#create') }}"
            method="POST"
            enctype="multipart/form-data"
            data-loading-form
            data-loading-title="Creating product..."
            data-loading-text="Please wait while we save your product."
            data-loading-button="Creating..."
        >
            @csrf

            {{-- Page Header --}}
            <div class="flex items-center gap-4 pb-3">
                <a
                    href="{{ route('product#list') }}"
                    class="flex items-center justify-center w-10 h-10 text-gray-600 transition bg-white border border-gray-200 rounded-lg hover:bg-gray-100"
                >
                    <i class="text-sm fa-solid fa-arrow-left"></i>
                </a>

                <h1 class="text-2xl font-medium text-gray-800">Add New Product</h1>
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
                        value="{{ old('title') }}"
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
                        >{{ old('description') }}</textarea
                    >

                    @error ('description')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    {{-- Category Dropdown --}}
                    <div class="relative w-full mt-4">
                        <p class="mb-1 text-sm">Category</p>

                        <input type="hidden" name="categoryId" id="category_id" value="{{ old('categoryId') }}" />

                        <button
                            type="button"
                            id="categoryButton"
                            aria-expanded="false"
                            class="inline-flex items-center justify-between w-full px-4 py-2.5 mt-2 text-sm rounded-lg shadow-sm border focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400 @error('categoryId') outline outline-1 outline-red-500 @enderror"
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
                            @forelse ($categories as $category)
                                <button
                                    type="button"
                                    class="block w-full px-4 py-2.5 text-sm text-left hover:bg-lime-50 category-item"
                                    data-id="{{ $category->id }}"
                                    data-name="{{ $category->name }}"
                                >
                                    {{ $category->name }}
                                </button>
                            @empty
                                <div class="px-4 py-3 text-sm text-gray-500">No categories found.</div>
                            @endforelse

                            <a
                                href="{{ route('category#list') }}"
                                class="flex items-center gap-2 px-4 py-2.5 text-sm border-t hover:bg-lime-50"
                            >
                                <i class="fa-solid fa-plus"></i>
                                Create Category
                            </a>
                        </div>
                    </div>

                    {{-- Product Variants Header --}}
                    <div class="flex items-center justify-between mt-6">
                        <div>
                            <h2 class="text-lg font-medium text-gray-800">Product Variants</h2>

                            <p class="text-sm text-gray-500">Configure product attributes, price, stock and images.</p>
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

                    {{-- Variants Container --}}
                    <div id="variants-container" class="mt-5 space-y-4"></div>

                    {{-- Submit --}}
                    <div class="flex justify-end pt-5">
                        <button
                            type="submit"
                            class="px-6 py-3 text-sm duration-200 rounded-full bg-lime-400 hover:bg-lime-500"
                        >
                            <i class="pr-3 text-sm fa-solid fa-check"></i>
                            Add Product
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Variant and Category JavaScript --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // ==========================================
            // ELEMENTS
            // ==========================================

            const container = document.getElementById('variants-container');
            const addButton = document.getElementById('addVariant');

            const categoryInput = document.getElementById('category_id');
            const categoryButton = document.getElementById('categoryButton');
            const categoryMenu = document.getElementById('categoryMenu');
            const selectedLabel = document.getElementById('selectedLabel');

            if (!container || !addButton || !categoryInput) return;

            const initialVariants = @json (array_values($variants));

            let selectedCategoryName = @json ($selectedCategory?->name ?? '');

            // Store selected files for each image input.
            const selectedFiles = new WeakMap();

            // ==========================================
            // CATEGORY ATTRIBUTES
            // ==========================================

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
                    {
                        key: 'connectivity',
                        label: 'Connectivity',
                        placeholder: 'Wi-Fi + Cellular',
                    },
                    { key: 'color', label: 'Color', placeholder: 'Space Black' },
                ],
            };

            const defaultAttributes = [
                { key: 'storage', label: 'Storage', placeholder: '128GB' },
                { key: 'color', label: 'Color', placeholder: 'Black' },
            ];

            // ==========================================
            // HELPER FUNCTIONS
            // ==========================================

            function escapeHtml(value) {
                return String(value ?? '').replace(
                    /[&<>"']/g,
                    (character) =>
                        ({
                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            '"': '&quot;',
                            "'": '&#039;',
                        })[character],
                );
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
                return first.name === second.name && first.size === second.size && first.lastModified === second.lastModified;
            }

            function getVariantAttributeValues(row) {
                const values = {};

                row.querySelectorAll('[data-attribute-key]').forEach((input) => {
                    values[input.dataset.attributeKey] = input.value;
                });

                return values;
            }

            // ==========================================
            // ATTRIBUTE FIELDS
            // ==========================================

            function createAttributeFields(index, values = {}) {
                return getAttributes()
                    .map((attribute) => {
                        const { key, label, placeholder } = attribute;

                        return `
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">
                                        ${escapeHtml(label)}
                                    </label>

                                    <input
                                        type="text"
                                        name="variants[${index}][attributes][${key}]"
                                        data-attribute-key="${key}"
                                        value="${escapeHtml(values[key] ?? '')}"
                                        placeholder="Enter ${escapeHtml(placeholder)}"
                                        required
                                        class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                                    />
                                </div>
                            `;
                    })
                    .join('');
            }

            // ==========================================
            // CREATE VARIANT
            // ==========================================

            function createVariant(index, variant = {}) {
                const attributes = {
                    ...(variant.attributes || {}),
                };

                // Support older attribute formats.
                if (attributes.storage === undefined && variant.capacity !== undefined) {
                    attributes.storage = variant.capacity;
                }

                if (attributes.color === undefined && variant.color !== undefined) {
                    attributes.color = variant.color;
                }

                const row = document.createElement('div');

                row.className = 'p-4 bg-white border border-gray-200 rounded-xl variant-row';

                row.dataset.index = index;

                row.innerHTML = `
                            <!-- Header -->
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
                                    aria-label="Remove variant"
                                >
                                    <i class="text-sm fa-solid fa-trash"></i>
                                </button>

                            </div>

                            <!-- Attributes -->
                            <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2 variant-attributes">
                                ${createAttributeFields(index, attributes)}
                            </div>

                            <!-- Price and Stock -->
                            <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2">

                                <div>
                                    <label class="block text-sm font-medium text-gray-700">
                                        Price
                                    </label>

                                    <input
                                        type="text"
                                        name="variants[${index}][price]"
                                        value="${escapeHtml(variant.price ?? '')}"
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
                                        value="${escapeHtml(variant.stock ?? '')}"
                                        placeholder="Enter stock quantity"
                                        required
                                        class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                                    />
                                </div>

                            </div>

                            <!-- Images -->
                            <div class="mt-5">

                                <p class="text-sm font-medium text-gray-700">
                                    Upload Images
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

                                <!-- Scroll Buttons -->
                                <div class="flex items-center gap-2 mt-2">

                                    <button
                                        type="button"
                                        class="items-center justify-center hidden bg-white border rounded-full shadow w-9 h-9 prev-thumb"
                                        aria-label="Previous images"
                                    >
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="items-center justify-center hidden bg-white border rounded-full shadow w-9 h-9 next-thumb"
                                        aria-label="Next images"
                                    >
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </button>

                                </div>

                            </div>
                        `;

                return row;
            }

            // ==========================================
            // UPDATE VARIANT NUMBERS
            // ==========================================

            function updateVariantNumbers() {
                const rows = container.querySelectorAll('.variant-row');

                rows.forEach((row, index) => {
                    row.dataset.index = index;

                    const number = row.querySelector('.variant-number');
                    const title = row.querySelector('.variant-title');

                    if (number) number.textContent = index + 1;

                    if (title) title.textContent = `Variant ${index + 1}`;

                    row.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replace(/variants\[\d+\]/, `variants[${index}]`);
                    });
                });
            }

            // ==========================================
            // IMAGE SCROLL BUTTONS
            // ==========================================

            function updateScrollButtons(row) {
                const thumbnailContainer = row.querySelector('.thumbnail-container');

                const previousButton = row.querySelector('.prev-thumb');
                const nextButton = row.querySelector('.next-thumb');

                if (!thumbnailContainer || !previousButton || !nextButton) return;

                const hasOverflow = thumbnailContainer.scrollWidth > thumbnailContainer.clientWidth + 1;

                previousButton.classList.toggle('hidden', !hasOverflow);
                nextButton.classList.toggle('hidden', !hasOverflow);

                previousButton.classList.toggle('flex', hasOverflow);
                nextButton.classList.toggle('flex', hasOverflow);
            }

            // ==========================================
            // CREATE IMAGE THUMBNAIL
            // ==========================================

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

                image.onload = () => updateScrollButtons(row);
            }

            // ==========================================
            // IMAGE SELECTION
            // ==========================================

            container.addEventListener('change', (event) => {
                if (!event.target.matches('.image-input')) return;

                const input = event.target;
                const row = input.closest('.variant-row');

                if (!row) return;

                const previousFiles = selectedFiles.get(input) || [];

                const newlySelectedFiles = Array.from(input.files);

                const mergedFiles = [...previousFiles];

                newlySelectedFiles.forEach((file) => {
                    if (!file.type.startsWith('image/')) return;

                    const duplicate = mergedFiles.some((existingFile) => isSameFile(existingFile, file));

                    if (!duplicate) {
                        mergedFiles.push(file);
                    }
                });

                // Update actual input files.
                const dataTransfer = new DataTransfer();

                mergedFiles.forEach((file) => {
                    dataTransfer.items.add(file);
                });

                input.files = dataTransfer.files;

                selectedFiles.set(input, mergedFiles);

                // Find existing previews.
                const existingKeys = new Set(
                    Array.from(row.querySelectorAll('.image-preview img')).map((image) => {
                        return getFileKey({
                            name: image.dataset.name,
                            size: Number(image.dataset.size),
                            lastModified: Number(image.dataset.lastModified),
                        });
                    }),
                );

                // Create only missing previews.
                mergedFiles.forEach((file) => {
                    const fileKey = getFileKey(file);

                    if (existingKeys.has(fileKey)) return;

                    existingKeys.add(fileKey);

                    const reader = new FileReader();

                    reader.onload = (readerEvent) => {
                        if (!row.isConnected) return;

                        const currentFiles = selectedFiles.get(input) || [];

                        if (!currentFiles.some((currentFile) => isSameFile(currentFile, file))) {
                            return;
                        }

                        createThumbnail(readerEvent.target.result, file, row);

                        updateScrollButtons(row);
                    };

                    reader.onerror = () => {
                        console.error('Failed to read image:', file.name);
                    };

                    reader.readAsDataURL(file);
                });
            });

            // ==========================================
            // DELETE IMAGE / REMOVE VARIANT / SCROLL
            // ==========================================

            container.addEventListener('click', (event) => {
                // Delete image.
                const deleteButton = event.target.closest('.delete-image');

                if (deleteButton) {
                    const wrapper = deleteButton.closest('.image-preview');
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

                    updatedFiles.forEach((file) => {
                        dataTransfer.items.add(file);
                    });

                    input.files = dataTransfer.files;

                    selectedFiles.set(input, updatedFiles);

                    wrapper.remove();

                    updateScrollButtons(row);

                    return;
                }

                // Remove variant.
                const removeButton = event.target.closest('.remove-variant');

                if (removeButton) {
                    const rows = container.querySelectorAll('.variant-row');

                    if (rows.length <= 1) {
                        alert('You must have at least one product variant.');
                        return;
                    }

                    removeButton.closest('.variant-row').remove();

                    updateVariantNumbers();

                    return;
                }

                // Scroll previous images.
                const previousButton = event.target.closest('.prev-thumb');

                if (previousButton) {
                    const row = previousButton.closest('.variant-row');

                    row.querySelector('.thumbnail-container').scrollBy({
                        left: -200,
                        behavior: 'smooth',
                    });

                    return;
                }

                // Scroll next images.
                const nextButton = event.target.closest('.next-thumb');

                if (nextButton) {
                    const row = nextButton.closest('.variant-row');

                    row.querySelector('.thumbnail-container').scrollBy({
                        left: 200,
                        behavior: 'smooth',
                    });
                }
            });

            // ==========================================
            // ADD VARIANT
            // ==========================================

            addButton.addEventListener('click', () => {
                const index = container.querySelectorAll('.variant-row').length;

                const row = createVariant(index);

                container.appendChild(row);

                updateVariantNumbers();

                updateScrollButtons(row);
            });

            // ==========================================
            // REFRESH CATEGORY ATTRIBUTES
            // ==========================================

            function refreshVariantAttributes() {
                const rows = container.querySelectorAll('.variant-row');

                rows.forEach((row, index) => {
                    const oldValues = getVariantAttributeValues(row);

                    const attributesContainer = row.querySelector('.variant-attributes');

                    if (!attributesContainer) return;

                    attributesContainer.innerHTML = createAttributeFields(index, oldValues);
                });

                updateVariantNumbers();
            }

            // ==========================================
            // CATEGORY DROPDOWN
            // ==========================================

            if (categoryButton && categoryMenu) {
                categoryButton.addEventListener('click', (event) => {
                    event.stopPropagation();

                    const isHidden = categoryMenu.classList.toggle('hidden');

                    categoryButton.setAttribute('aria-expanded', String(!isHidden));
                });

                categoryMenu.addEventListener('click', (event) => {
                    const item = event.target.closest('.category-item');

                    if (!item) return;

                    categoryInput.value = item.dataset.id;

                    selectedCategoryName = item.dataset.name || '';

                    if (selectedLabel) {
                        selectedLabel.textContent = selectedCategoryName;

                        selectedLabel.classList.remove('text-gray-400');
                    }

                    categoryMenu.classList.add('hidden');

                    categoryButton.setAttribute('aria-expanded', 'false');

                    refreshVariantAttributes();
                });

                // Close dropdown when clicking outside.
                document.addEventListener('click', (event) => {
                    if (!categoryButton.contains(event.target) && !categoryMenu.contains(event.target)) {
                        categoryMenu.classList.add('hidden');

                        categoryButton.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            // ==========================================
            // RESTORE SELECTED CATEGORY
            // ==========================================

            if (categoryMenu) {
                const selectedItem = Array.from(categoryMenu.querySelectorAll('.category-item')).find(
                    (item) => item.dataset.id === String(categoryInput.value),
                );

                if (selectedItem) {
                    selectedCategoryName = selectedItem.dataset.name || '';

                    if (selectedLabel) {
                        selectedLabel.textContent = selectedCategoryName;

                        selectedLabel.classList.remove('text-gray-400');
                    }
                }
            }

            // ==========================================
            // INITIALIZE VARIANTS
            // ==========================================

            function renderInitialVariants() {
                container.innerHTML = '';

                const variants = initialVariants.length
                    ? initialVariants
                    : [
                          {
                              attributes: {},
                              price: '',
                              stock: '',
                          },
                      ];

                variants.forEach((variant, index) => {
                    const row = createVariant(index, variant);

                    container.appendChild(row);

                    updateScrollButtons(row);
                });

                updateVariantNumbers();
            }

            // Start the form.
            renderInitialVariants();

            console.log('Product form initialized successfully.');
        });
    </script>
@endsection
