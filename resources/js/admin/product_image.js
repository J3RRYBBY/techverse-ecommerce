if (!window.__techverserImagePreviewInitialized) {
    window.__techverserImagePreviewInitialized = true;

    // Delete existing server-side images (Edit Product)
    document.addEventListener('click', function (e) {
        const button = e.target.closest('.remove-existing-image');

        if (!button) return;

        const imageId = button.dataset.imageId;
        const variantRow = button.closest('.variant-row');

        if (!variantRow) return;

        const deletedImagesContainer = variantRow.querySelector('.deleted-images');

        if (!deletedImagesContainer) return;

        const hiddenInput = document.createElement('input');

        hiddenInput.type = 'hidden';
        hiddenInput.name = `variants[${variantRow.dataset.index}][deleteImages][]`;
        hiddenInput.value = imageId;

        deletedImagesContainer.appendChild(hiddenInput);

        button.closest('.existing-image')?.remove();
    });
}

console.count('Techverser existing-image handler loaded');

function createThumbnail(imageUrl, source, variantRow, input) {
    const thumbnailContainer = variantRow.querySelector('.thumbnail-container');

    if (!thumbnailContainer) return;

    const wrapper = document.createElement('div');

    wrapper.className = 'relative flex-shrink-0 w-20 h-20';

    const img = document.createElement('img');

    img.dataset.name = source.name;
    img.dataset.size = source.size;
    img.dataset.lastModified = source.lastModified;
    img.src = imageUrl;

    img.className = 'object-cover w-20 h-20 border rounded-lg';

    const deleteBtn = document.createElement('button');

    deleteBtn.type = 'button';
    deleteBtn.className =
        'absolute flex items-center justify-center w-5 h-5 rounded-full bg-lime-400 -top-2 -right-2 delete-image';

    deleteBtn.innerHTML = '<i class="text-[8px] fa-solid fa-x"></i>';

    wrapper.appendChild(img);
    wrapper.appendChild(deleteBtn);

    // Remove the corresponding file from input
    deleteBtn.addEventListener('click', () => {
        const dt = new DataTransfer();

        Array.from(input.files).forEach((file) => {
            const sameFile =
                file.name === source.name && file.size === source.size && file.lastModified === source.lastModified;

            if (!sameFile) {
                dt.items.add(file);
            }
        });

        input.files = dt.files;
        wrapper.remove();
    });

    const uploadBox = thumbnailContainer.querySelector('.upload-box');

    thumbnailContainer.insertBefore(wrapper, uploadBox);
}

console.count('Product image preview script loaded');
