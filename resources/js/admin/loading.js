function showAdminLoading(title, message) {
    let overlay = document.getElementById('admin-loading-overlay');

    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'admin-loading-overlay';

        overlay.className = `
            fixed inset-0 z-[99999]
            flex items-center justify-center
            bg-black/40 backdrop-blur-sm
        `;

        overlay.innerHTML = `
            <div class="flex min-h-[200px] w-[90%] max-w-sm flex-col items-center justify-center gap-5 rounded-lg border border-lime-100 bg-white px-8 py-8 shadow-xl">
                <div class="w-12 h-12 rounded-full border-4 border-lime-100 border-t-lime-500 animate-spin"></div>

                <div class="text-center">
                    <h2 id="admin-loading-title"
                        class="text-lg font-semibold text-gray-800">
                    </h2>

                    <p id="admin-loading-text"
                       class="mt-2 text-sm text-gray-500">
                    </p>
                </div>
            </div>
        `;

        document.body.appendChild(overlay);
    }

    overlay.querySelector('#admin-loading-title').textContent = title || 'Processing...';

    overlay.querySelector('#admin-loading-text').textContent = message || 'Please wait while we process your request.';

    document.body.classList.add('overflow-hidden');
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-loading-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                return;
            }

            // Prevent duplicate submissions
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';

            const submitButton = form.querySelector('[type="submit"]');

            if (submitButton) {
                submitButton.disabled = true;

                submitButton.innerHTML = `
                    <i class="fa-solid fa-circle-notch fa-spin mr-2"></i>
                    ${form.dataset.loadingButton || 'Processing...'}
                `;
            }

            showAdminLoading(form.dataset.loadingTitle, form.dataset.loadingText);
        });
    });
});

// Temporary loading preview test
window.testAdminLoading = () => {
    showAdminLoading('Creating product...', 'Please wait while we save your product.');
};
