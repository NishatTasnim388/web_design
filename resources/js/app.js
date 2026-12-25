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

// Place Order page: attachments.
// The customer sees every chosen file in a list (type, name, size, a small picture preview)
// and can remove one with ✕. Wrong types, files over 10 MB and more than 5 files are refused
// at once with a red message. The server checks everything again (StoreOrderRequest).
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('attachments');
    const drop = document.getElementById('attachments-drop');
    const list = document.getElementById('attachments-list');
    if (!input || !drop || !list) {
        return;
    }

    const title = document.getElementById('attachments-title');
    const names = document.getElementById('attachments-names');
    const icon = document.getElementById('attachments-icon');
    const warning = document.getElementById('attachments-warning');

    const MAX_FILES = 5;
    const MAX_BYTES = 10 * 1024 * 1024; // 10 MB
    const ALLOWED = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'webp'];

    let chosen = []; // the files that will be sent with the form

    // "logo.PNG" -> "png"
    function extension(file) {
        return file.name.split('.').pop().toLowerCase();
    }

    // 245 KB / 1.4 MB
    function sizeLabel(bytes) {
        if (bytes >= 1024 * 1024) {
            return (bytes / 1024 / 1024).toFixed(1) + ' MB';
        }
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    // Put the chosen files back into the real <input>, so they are sent with the form.
    function syncInput() {
        const transfer = new DataTransfer();
        chosen.forEach(function (file) {
            transfer.items.add(file);
        });
        input.files = transfer.files;
    }

    function showWarning(messages) {
        if (messages.length) {
            warning.textContent = messages.join(' ');
            warning.classList.remove('hidden');
        } else {
            warning.textContent = '';
            warning.classList.add('hidden');
        }
    }

    // Draw the list and change the drop box: green with "2 files ready" when there are files.
    function render() {
        list.replaceChildren();

        chosen.forEach(function (file, index) {
            const ext = extension(file);
            let label = 'DOC';
            let color = 'bg-sky-100 text-sky-700';
            if (ext === 'pdf') {
                label = 'PDF';
                color = 'bg-red-100 text-red-700';
            }
            if (ext === 'txt') {
                label = 'TXT';
                color = 'bg-gray-200 text-gray-700';
            }
            if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
                label = 'IMG';
                color = 'bg-emerald-100 text-emerald-700';
            }

            const row = document.createElement('li');
            row.className = 'flex items-center gap-3 rounded-xl border border-emerald-200 bg-white p-2.5 shadow-sm';

            // A small picture of an image file, otherwise a coloured PDF / DOC label
            let badge;
            if (label === 'IMG') {
                badge = document.createElement('img');
                badge.src = URL.createObjectURL(file);
                badge.alt = '';
                badge.className = 'h-10 w-10 shrink-0 rounded-lg object-cover';
            } else {
                badge = document.createElement('span');
                badge.textContent = label;
                badge.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-[11px] font-bold ' + color;
            }

            const text = document.createElement('div');
            text.className = 'min-w-0 flex-1';
            const name = document.createElement('p');
            name.className = 'truncate text-sm font-medium text-gray-900';
            name.textContent = file.name; // textContent: a file name can never become HTML
            const meta = document.createElement('p');
            meta.className = 'text-xs text-emerald-700';
            meta.textContent = '✓ Ready · ' + sizeLabel(file.size);
            text.append(name, meta);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'rounded-lg px-2.5 py-1.5 text-sm font-semibold text-gray-400 hover:bg-red-50 hover:text-red-600';
            remove.textContent = '✕';
            remove.setAttribute('aria-label', 'Remove ' + file.name);
            remove.addEventListener('click', function () {
                chosen.splice(index, 1);
                syncInput();
                showWarning([]);
                render();
            });

            row.append(badge, text, remove);
            list.append(row);
        });

        const count = chosen.length;
        if (count) {
            drop.classList.remove('border-gray-300', 'border-red-300', 'bg-red-50/40', 'bg-white');
            drop.classList.add('border-emerald-400', 'bg-emerald-50');
            icon.className = 'flex h-10 w-10 items-center justify-center rounded-full bg-emerald-500 text-white';
            title.textContent = count + (count === 1 ? ' file ready' : ' files ready');
            names.textContent = count < MAX_FILES ? 'Click or drag to add more (' + (MAX_FILES - count) + ' left)' : 'Maximum ' + MAX_FILES + ' files reached';
        } else {
            drop.classList.remove('border-emerald-400', 'bg-emerald-50');
            drop.classList.add('border-gray-300', 'bg-white');
            icon.className = 'flex h-10 w-10 items-center justify-center rounded-full bg-brand-100 text-brand-700';
            title.textContent = 'Choose files or drag them here';
            names.textContent = 'No file chosen';
        }
    }

    // Add new files to the list, refusing the ones that are not allowed.
    function addFiles(newFiles) {
        const problems = [];

        Array.from(newFiles).forEach(function (file) {
            const already = chosen.some(function (f) {
                return f.name === file.name && f.size === file.size;
            });
            if (already) {
                return;
            }
            if (!ALLOWED.includes(extension(file))) {
                problems.push(file.name + ': only PDF, Word, text or pictures can be attached.');
                return;
            }
            if (file.size > MAX_BYTES) {
                problems.push(file.name + ': the file is bigger than 10 MB.');
                return;
            }
            if (chosen.length >= MAX_FILES) {
                problems.push(file.name + ': you can attach at most ' + MAX_FILES + ' files.');
                return;
            }
            chosen.push(file);
        });

        syncInput();
        showWarning(problems);
        render();
    }

    // Choosing with the file window: the browser replaces input.files, so we add them to our list.
    input.addEventListener('change', function () {
        const picked = Array.from(input.files);
        addFiles(picked);
    });

    // Drag and drop onto the box
    ['dragenter', 'dragover'].forEach(function (name) {
        drop.addEventListener(name, function (event) {
            event.preventDefault();
            drop.classList.add('ring-4', 'ring-brand-200');
        });
    });
    ['dragleave', 'drop'].forEach(function (name) {
        drop.addEventListener(name, function () {
            drop.classList.remove('ring-4', 'ring-brand-200');
        });
    });
    drop.addEventListener('drop', function (event) {
        event.preventDefault();
        addFiles(event.dataTransfer.files);
    });
});

// Team member's task page: show the number while the progress slider moves.
document.addEventListener('DOMContentLoaded', function () {
    const slider = document.getElementById('progress');
    const label = document.getElementById('progress-value');

    if (slider && label && slider.type === 'range') {
        slider.addEventListener('input', function () {
            label.textContent = slider.value;
        });
    }
});

// Suggested tasks: keep the number on the "Add N selected tasks" button in step with the ticked boxes.
document.addEventListener('DOMContentLoaded', function () {
    const counter = document.querySelector('[data-ticked]');
    const boxes = document.querySelectorAll('input[name$="[selected]"]');

    boxes.forEach(function (box) {
        box.addEventListener('change', function () {
            counter.textContent = document.querySelectorAll('input[name$="[selected]"]:checked').length;
        });
    });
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

// Live search: the list changes while the user types (no need to press Search).
// A search box is a form with data-live-search. After a short pause we ask the server for the same page
// with the new words (the same controller code as a normal search), then replace only <div id="live-results">.
// With an empty box the full list comes back. If JavaScript is off, the form still works as a normal form.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('[data-live-search]');
    const results = document.getElementById('live-results');
    if (!form || !results) {
        return;
    }

    const input = form.querySelector('input[name="q"]');
    const clear = form.querySelector('[data-live-clear]');
    let timer = null;
    let latest = 0; // number of the newest request: an older, slower answer is ignored

    function search() {
        const words = input.value.trim();

        // Address with the words and the other filters, e.g. /admin/orders?status=Pending&q=rahim
        const params = new URLSearchParams(new FormData(form));
        params.set('q', words);
        if (words === '') {
            params.delete('q');
        }
        const query = params.toString();
        const url = form.action + (query ? '?' + query : '');

        // The other forms on the page (status choice) must keep the words
        document.querySelectorAll('input[type="hidden"][name="q"]').forEach(function (hidden) {
            hidden.value = words;
        });
        if (clear) {
            clear.classList.toggle('hidden', words === '');
        }

        const mine = ++latest;
        results.style.opacity = '0.6';
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (response) {
                return response.text();
            })
            .then(function (html) {
                if (mine !== latest) {
                    return;
                }
                const page = new DOMParser().parseFromString(html, 'text/html');
                const fresh = page.getElementById('live-results');
                if (fresh) {
                    results.innerHTML = fresh.innerHTML;
                    // The status choice in the new part must carry the words too
                    results.querySelectorAll('input[type="hidden"][name="q"]').forEach(function (hidden) {
                        hidden.value = words;
                    });
                    history.replaceState(null, '', url); // the address matches what is on the screen
                }
                results.style.opacity = '';
            })
            .catch(function () {
                results.style.opacity = '';
            });
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(search, 250); // wait 0.25 s after the last key
    });
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearTimeout(timer);
        search();
    });
    if (clear) {
        clear.addEventListener('click', function () {
            input.value = '';
            input.focus();
            search();
        });
    }
});

// Portfolio sliders: a row of cards that moves left and right.
// A slider is a [data-slider] box with a track ([data-slider-track]) and two buttons
// ([data-slide="prev"] and [data-slide="next"]). A button moves the track by one screen of cards;
// on a phone the visitor can also swipe. A button is faded when there is nothing more on its side.
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-slider]').forEach(function (slider) {
        const track = slider.querySelector('[data-slider-track]');
        const prev = slider.querySelector('[data-slide="prev"]');
        const next = slider.querySelector('[data-slide="next"]');
        if (!track || !prev || !next) return;

        function updateButtons() {
            const atStart = track.scrollLeft <= 4;
            const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
            prev.disabled = atStart;
            next.disabled = atEnd;
            // When every card fits on the screen there is nothing to slide: hide both buttons
            slider.querySelector('[data-slide-buttons]')?.classList.toggle('invisible', atStart && atEnd);
        }

        prev.addEventListener('click', function () { track.scrollBy({ left: -track.clientWidth, behavior: 'smooth' }); });
        next.addEventListener('click', function () { track.scrollBy({ left: track.clientWidth, behavior: 'smooth' }); });
        track.addEventListener('scroll', updateButtons, { passive: true });
        window.addEventListener('resize', updateButtons);
        updateButtons();
    });
});

// A double click must not send a form twice (two orders, two messages).
// The first "submit" is remembered on the form, the next one is stopped.
document.addEventListener('submit', function (event) {
    const form = event.target;
    if (event.defaultPrevented || form.method !== 'post') return; // e.g. "Cancel" in a confirm box
    if (form.dataset.sent) {
        event.preventDefault();
        return;
    }
    form.dataset.sent = '1';
});
// The browser's Back button can show the old page again: its forms may be sent again.
window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-sent]').forEach(function (form) {
        delete form.dataset.sent;
    });
});
