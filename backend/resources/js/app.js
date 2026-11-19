// Small JavaScript for all pages. Most of the work is done by Laravel on the server.

// Mobile menu: the "Menu" button shows or hides the menu links.
document.addEventListener('DOMContentLoaded', function () {
    const button = document.getElementById('menu-button');
    const menu = document.getElementById('menu-links');

    if (button && menu) {
        button.addEventListener('click', function () {
            menu.classList.toggle('hidden');
        });
    }
});

// Admin review page: while the admin types the price, show the customer's 30% and 70% payments.
document.addEventListener('DOMContentLoaded', function () {
    const priceInput = document.getElementById('price');
    const preview = document.getElementById('split-preview');

    if (priceInput && preview) {
        function showSplit() {
            const price = Number(priceInput.value);
            if (price > 0) {
                const advance = Math.round(price * 0.3);
                const final = price - advance;
                preview.textContent = 'Customer pays ' + advance.toLocaleString('en-US') + ' BDT advance (30%) and '
                    + final.toLocaleString('en-US') + ' BDT at the end (70%).';
            } else {
                preview.textContent = '';
            }
        }

        priceInput.addEventListener('input', showSplit);
        showSplit(); // also when the page opens again after an error (old price is still in the box)
    }
});
