document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('variants-container');
    const addButton = document.getElementById('addVariant');

    const categoryInput = document.getElementById('category_id');
    const categoryButton = document.getElementById('categoryButton');
    const categoryMenu = document.getElementById('categoryMenu');
    const selectedLabel = document.getElementById('selectedLabel');

    if (!container || !categoryInput) return;

    // Category-specific attributes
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

    let selectedCategoryName = '';

    // Identify category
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

    // Generate attribute inputs
    function createAttributeFields(index, values = {}) {
        return getAttributes()
            .map(({ key, label, placeholder }) => {
                const value = values[key] ?? '';

                return `
                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            ${label}
                        </label>

                        <input
                            type="text"
                            name="variants[${index}][attributes][${key}]"
                            value="${escapeHtml(value)}"
                            placeholder="Enter ${placeholder}"
                            class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                            required
                        >
                    </div>
                `;
            })
            .join('');
    }

    // Prevent values from being interpreted as HTML
    function escapeHtml(value) {
        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    // Create a new variant
    function createVariant(index) {
        return `
            <div class="p-4 bg-white border border-gray-200 rounded-xl variant-row">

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
                        class="flex items-center justify-center w-8 h-8 text-red-500 rounded-full remove-variant bg-red-50"
                    >
                        <i class="text-sm fa-solid fa-trash"></i>
                    </button>
                </div>

                <!-- Dynamic Attributes -->
                <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2 variant-attributes">
                    ${createAttributeFields(index)}
                </div>

                <!-- Price and Stock -->
                <div class="grid grid-cols-1 gap-5 mt-5 md:grid-cols-2">

                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Price
                        </label>

                        <input
                            type="number"
                            name="variants[${index}][price]"
                            min="0"
                            step="any"
                            placeholder="Enter product price"
                            class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                            required
                        >
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Stock
                        </label>

                        <input
                            type="number"
                            name="variants[${index}][stock]"
                            min="0"
                            placeholder="Enter stock quantity"
                            class="w-full px-4 py-2.5 mt-2 text-sm border rounded-lg shadow-sm focus:outline-none focus:border-lime-400 focus:ring-1 focus:ring-lime-400"
                            required
                        >
                    </div>

                </div>

                <!-- Images -->
                <div class="mt-5">
                    <p class="text-sm font-medium text-gray-700">
                        Upload Images
                    </p>

                    <div class="flex items-center h-24 gap-3 mt-2 overflow-x-auto thumbnail-container">

                        <label class="flex items-center justify-center flex-shrink-0 w-20 h-20 border-2 rounded-lg cursor-pointer upload-box">
                            <i class="text-xl text-black/70 fa-solid fa-plus"></i>

                            <input
                                type="file"
                                name="variants[${index}][images][]"
                                multiple
                                accept="image/*"
                                class="hidden image-input"
                                required
                            >
                        </label>

                    </div>
                </div>

                <!-- Thumbnail Scroll Buttons -->
                <div class="flex items-center gap-2 mt-2">

                    <button
                        type="button"
                        class="items-center justify-center hidden w-10 h-10 bg-white border rounded-full shadow prev-thumb"
                    >
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>

                    <button
                        type="button"
                        class="items-center justify-center hidden w-10 h-10 bg-white border rounded-full shadow next-thumb"
                    >
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>

                </div>

            </div>
        `;
    }

    // Update variant numbers and all indexed input names
    function updateVariantNumbers() {
        const rows = container.querySelectorAll('.variant-row');

        rows.forEach((row, index) => {
            const number = row.querySelector('.variant-number');
            const title = row.querySelector('.variant-title');

            if (number) number.textContent = index + 1;
            if (title) title.textContent = `Variant ${index + 1}`;

            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/variants\[\d+\]/, `variants[${index}]`);
            });
        });
    }

    // Change the attributes when category changes
    function refreshVariantAttributes() {
        const rows = container.querySelectorAll('.variant-row');

        rows.forEach((row, index) => {
            const attributeContainer = row.querySelector('.variant-attributes');

            if (!attributeContainer) return;

            // Keep values for attributes shared by old and new category
            const oldValues = {};

            attributeContainer.querySelectorAll("input[name*='[attributes]']").forEach((input) => {
                const match = input.name.match(/\[attributes\]\[([^\]]+)\]/);

                if (match) {
                    oldValues[match[1]] = input.value;
                }
            });

            attributeContainer.innerHTML = createAttributeFields(index, oldValues);
        });

        updateVariantNumbers();
    }

    // Add variant
    // if (addButton) {
    //     addButton.addEventListener('click', () => {
    //         const index = container.querySelectorAll('.variant-row').length;

    //         container.insertAdjacentHTML('beforeend', createVariant(index));

    //         updateVariantNumbers();
    //     });
    // }

    // Remove variant
    container.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-variant');

        if (!removeButton) return;

        const rows = container.querySelectorAll('.variant-row');

        if (rows.length <= 1) {
            alert('At least one variant is required.');
            return;
        }

        removeButton.closest('.variant-row').remove();

        updateVariantNumbers();
    });

    // Custom category dropdown
    if (categoryButton && categoryMenu) {
        categoryButton.addEventListener('click', () => {
            categoryMenu.classList.toggle('hidden');
        });

        categoryMenu.addEventListener('click', (event) => {
            const categoryItem = event.target.closest('.category-item');

            if (!categoryItem) return;

            categoryInput.value = categoryItem.dataset.id;
            selectedCategoryName = categoryItem.dataset.name || '';

            if (selectedLabel) {
                selectedLabel.textContent = selectedCategoryName;
                selectedLabel.classList.remove('text-gray-400');
            }

            categoryMenu.classList.add('hidden');

            refreshVariantAttributes();
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (event) => {
            if (!categoryButton.contains(event.target) && !categoryMenu.contains(event.target)) {
                categoryMenu.classList.add('hidden');
            }
        });
    }

    // Initialize selected category
    const selectedCategory = categoryMenu?.querySelector(
        `.category-item[data-id="${CSS.escape(categoryInput.value)}"]`,
    );

    if (selectedCategory) {
        selectedCategoryName = selectedCategory.dataset.name || '';

        if (selectedLabel) {
            selectedLabel.textContent = selectedCategoryName;
            selectedLabel.classList.remove('text-gray-400');
        }
    }

    // Initialize attribute fields for the initially selected category
    refreshVariantAttributes();
});
