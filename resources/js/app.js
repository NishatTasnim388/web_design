// Small JavaScript for all pages. Most of the work is done by Laravel on the server.

// Mobile menu: the menu button (id="menu-button") and any close button (data-menu-toggle)
// show or hide the menu links (id="menu-links").
document.addEventListener('DOMContentLoaded', function () {
    const menu = document.getElementById('menu-links');
    const buttons = document.querySelectorAll('#menu-button, [data-menu-toggle]');

    if (menu) {
        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                menu.classList.toggle('hidden');
                menu.classList.toggle('flex');
            });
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
                preview.classList.remove('hidden');
            } else {
                preview.textContent = '';
                preview.classList.add('hidden');
            }
        }

        priceInput.addEventListener('input', showSplit);
        showSplit(); // also when the page opens again after an error (old price is still in the box)
    }
});
