document.addEventListener('DOMContentLoaded', () => {
    const categoryButton = document.getElementById('categoryButton');
    const categoryMenu = document.getElementById('categoryMenu');
    const selectedLabel = document.getElementById('selectedLabel');
    const categoryId = document.getElementById('category_id');

    if (!categoryButton || !categoryMenu || !selectedLabel || !categoryId) {
        console.error('Category dropdown elements not found.');
        return;
    }

    // Open / Close dropdown
    categoryButton.addEventListener('click', (event) => {
        event.stopPropagation();

        categoryMenu.classList.toggle('hidden');
    });

    // Select category
    categoryMenu.addEventListener('click', (event) => {
        const item = event.target.closest('.category-item');

        if (!item) return;

        // Update selected category
        selectedLabel.textContent = item.dataset.name;
        selectedLabel.classList.remove('text-gray-400');

        // Save category ID
        categoryId.value = item.dataset.id;

        // Close dropdown
        categoryMenu.classList.add('hidden');

        // Refresh dynamic variant attributes if available
        if (typeof refreshVariantAttributes === 'function') {
            refreshVariantAttributes();
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (event) => {
        if (!categoryButton.contains(event.target) && !categoryMenu.contains(event.target)) {
            categoryMenu.classList.add('hidden');
        }
    });

    // Restore old selected category
    const oldId = categoryId.value;

    if (oldId) {
        const selectedItem = Array.from(categoryMenu.querySelectorAll('.category-item')).find(
            (item) => item.dataset.id === oldId,
        );

        if (selectedItem) {
            selectedLabel.textContent = selectedItem.dataset.name;
            selectedLabel.classList.remove('text-gray-400');
        }
    }
});
