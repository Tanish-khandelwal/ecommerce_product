document.addEventListener('DOMContentLoaded', () => {
    const productForm = document.getElementById('product-form');
    const generateBtn = document.getElementById('generate-btn');
    const messageDiv = document.getElementById('message');

    // Event listener for the "Generate Description" button
    generateBtn.addEventListener('click', async () => {
        const formData = new FormData(productForm);
        formData.append('action', 'generate'); // Add an action to tell the backend to generate a description

        try {
            const response = await fetch('upload.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                document.getElementById('description').value = result.description;
                document.getElementById('short_description').value = result.short_description;
                messageDiv.textContent = 'Descriptions generated successfully!';
                messageDiv.className = 'success';
            } else {
                messageDiv.textContent = 'Error: ' + result.error;
                messageDiv.className = 'error';
            }
        } catch (error) {
            messageDiv.textContent = 'An unexpected error occurred.';
            messageDiv.className = 'error';
        }
    });

    // Event listener for the form submission
    productForm.addEventListener('submit', async (e) => {
        e.preventDefault(); // Prevent the default form submission

        const formData = new FormData(productForm);
        formData.append('action', 'save'); // Add an action to tell the backend to save the product

        try {
            const response = await fetch('upload.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                messageDiv.textContent = 'Product saved successfully!';
                messageDiv.className = 'success';
                productForm.reset(); // Clear the form
            } else {
                messageDiv.textContent = 'Error: ' + result.error;
                messageDiv.className = 'error';
            }
        } catch (error) {
            messageDiv.textContent = 'An unexpected error occurred.';
            messageDiv.className = 'error';
        }
    });
});