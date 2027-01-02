(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[char]));
    }

    function bookCard(book, loggedIn) {
        const saved = Number(book.is_favorite) === 1;
        const readUrl = loggedIn
            ? 'reader.php?book_id=' + book.id
            : 'login.php?next=' + encodeURIComponent('reader.php?book_id=' + book.id);
        const badge = Number(book.has_pdf) === 1
            ? '<span class="badge text-bg-success">PDF</span>'
            : '<span class="badge text-bg-secondary">Fără PDF</span>';
        return '<article class="col-md-6 col-xl-4">'
            + '<div class="pub-card h-100">'
            + '<div class="pub-card-top"><span class="pub-kicker">' + badge
            + ' <span class="ms-1">' + esc(book.category) + '</span></span>'
            + '<span class="pub-year">' + esc(book.publication_year) + '</span></div>'
            + '<h2 class="pub-title">' + esc(book.title) + '</h2>'
            + '<p class="pub-authors">' + esc(book.authors) + '</p>'
            + '<dl class="pub-meta">'
            + '<div><dt>Editură</dt><dd>' + esc(book.publisher) + '</dd></div>'
            + '<div><dt>Limbă</dt><dd>' + esc(book.language) + '</dd></div>'
            + '<div><dt>Descriere</dt><dd>' + esc(book.description) + '</dd></div>'
            + '<div><dt>Pagini</dt><dd>' + esc(book.pages) + '</dd></div>'
            + '</dl>'
            + '<p class="pub-isbn">ISBN ' + esc(book.isbn) + '</p>'
            + '<div class="pub-actions">'
            + '<button type="button" class="btn btn-sm btn-link js-details"'
            + ' data-book-id="' + esc(book.id) + '"'
            + ' data-title="' + esc(book.title) + '"'
            + ' data-authors="' + esc(book.authors) + '"'
            + ' data-category="' + esc(book.category) + '"'
            + ' data-year="' + esc(book.publication_year) + '"'
            + ' data-pages="' + esc(book.pages) + '"'
            + ' data-language="' + esc(book.language) + '"'
            + ' data-publisher="' + esc(book.publisher) + '"'
            + ' data-description="' + esc(book.description) + '"'
            + ' data-isbn="' + esc(book.isbn) + '"'
            + ' data-has-pdf="' + esc(book.has_pdf) + '">Detalii</button>'
            + '<button type="button" class="btn btn-sm btn-outline-copper js-favorite' + (saved ? ' is-saved' : '') + '"'
            + ' data-book-id="' + esc(book.id) + '" data-favorite="' + (saved ? '1' : '0') + '"'
            + ' aria-pressed="' + (saved ? 'true' : 'false') + '">' + (saved ? 'În favorite' : 'Favorite') + '</button>'
            + '<a class="btn btn-sm btn-ink" href="' + esc(readUrl) + '">Citește</a>'
            + '</div></div></article>';
    }

    function paintFavorite(button, saved) {
        button.dataset.favorite = saved ? '1' : '0';
        button.setAttribute('aria-pressed', saved ? 'true' : 'false');
        button.classList.toggle('is-saved', saved);
        button.textContent = button.closest('#favorites-list') && saved ? 'Elimină' : (saved ? 'În favorite' : 'Favorite');
    }

    document.addEventListener('click', async (event) => {
        const details = event.target.closest('.js-details');
        if (details) {
            const modalEl = document.getElementById('bookModal');
            if (!modalEl || typeof bootstrap === 'undefined') {
                return;
            }
            document.getElementById('bookModalLabel').textContent = details.dataset.title || 'Detalii';
            document.getElementById('modal-authors').textContent = details.dataset.authors || '';
            document.getElementById('modal-category').textContent = details.dataset.category || '';
            document.getElementById('modal-year').textContent = details.dataset.year || '';
            document.getElementById('modal-publisher').textContent = details.dataset.publisher || '';
            document.getElementById('modal-language').textContent = details.dataset.language || '';
            document.getElementById('modal-description').textContent = details.dataset.description || '';
            document.getElementById('modal-pages').textContent = details.dataset.pages || '';
            document.getElementById('modal-isbn').textContent = details.dataset.isbn || '';
            document.getElementById('modal-pdf').textContent = details.dataset.hasPdf === '1' ? 'PDF disponibil' : 'Fără fișier';
            const read = document.getElementById('modal-read');
            read.href = 'reader.php?book_id=' + encodeURIComponent(details.dataset.bookId || '');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
        }

        const deleteReading = event.target.closest('.js-delete-reading');
        if (deleteReading) {
            if (!window.confirm('Ștergi această lectură și progresul salvat?')) {
                return;
            }
            deleteReading.disabled = true;
            const status = document.getElementById('reading-history-status');
            try {
                const response = await fetch('api/delete_reading.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrf
                    },
                    body: JSON.stringify({ book_id: Number(deleteReading.dataset.bookId) })
                });
                const data = await response.json();
                if (response.status === 401) {
                    window.location.href = 'login.php';
                    return;
                }
                if (!response.ok || !data.ok) {
                    throw new Error(data.error || 'Lectura nu a putut fi ștearsă.');
                }
                deleteReading.closest('.reading-card')?.remove();
                const list = document.getElementById('reading-history-list');
                if (list && !list.querySelector('.reading-card')) {
                    list.outerHTML = '<div class="empty-state">Nu ai încă progres de lectură salvat.</div>';
                }
            } catch (error) {
                if (status) {
                    status.textContent = error.message || 'Lectura nu a putut fi ștearsă.';
                    status.classList.remove('d-none');
                }
                deleteReading.disabled = false;
            }
            return;
        }

        const button = event.target.closest('.js-favorite');
        if (!button) {
            return;
        }
        const grid = document.getElementById('catalog-grid');
        const loggedIn = grid ? grid.dataset.loggedIn === '1' : true;
        if (!loggedIn) {
            const next = 'index.php' + window.location.search;
            window.location.href = 'login.php?next=' + encodeURIComponent(next);
            return;
        }
        button.disabled = true;
        try {
            const response = await fetch('api/add_favorite.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrf
                },
                body: JSON.stringify({ book_id: Number(button.dataset.bookId) })
            });
            const data = await response.json();
            if (response.status === 401) {
                window.location.href = 'login.php';
                return;
            }
            if (!response.ok || !data.ok) {
                return;
            }
            document.querySelectorAll('.js-favorite[data-book-id="' + button.dataset.bookId + '"]').forEach((node) => {
                paintFavorite(node, !!data.favorite);
            });
            const list = document.getElementById('favorites-list');
            if (list && list.dataset.removeOnUnfavorite === '1' && !data.favorite) {
                button.closest('.favorite-card')?.remove();
                if (!list.querySelector('.favorite-card')) {
                    list.outerHTML = '<div class="empty-state">Nu ai publicații salvate. Adaugă una din <a href="index.php">catalog</a>.</div>';
                }
            }
        } catch (error) {
            console.error(error);
        } finally {
            button.disabled = false;
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('.js-delete-publication');
        if (form && !window.confirm('Elimini publicația și favoritele/progresul asociate? Înregistrările cu împrumuturi nu pot fi eliminate.')) {
            event.preventDefault();
        }
    });

    const filters = document.getElementById('catalog-filters');
    const catalog = document.getElementById('catalog-grid');
    if (filters && catalog && document.getElementById('search-input')) {
        const count = document.getElementById('catalog-count');
        let timer = 0;

        async function loadCatalog() {
            const query = document.getElementById('search-input').value.trim();
            const categoryId = document.getElementById('category-filter').value || '0';
            const params = new URLSearchParams({ q: query, category_id: categoryId });
            catalog.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch('api/filter.php?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();
                if (!response.ok || !data.ok) {
                    throw new Error('filter failed');
                }
                const loggedIn = catalog.dataset.loggedIn === '1';
                catalog.innerHTML = data.books.length
                    ? data.books.map((book) => bookCard(book, loggedIn)).join('')
                    : '<div class="col-12"><div class="empty-state">Nicio publicație nu corespunde filtrului.</div></div>';
                if (count) {
                    count.textContent = data.count + ' publicații';
                }
                const url = new URL(window.location.href);
                url.searchParams.set('q', query);
                url.searchParams.set('category_id', categoryId);
                window.history.replaceState({}, '', url);
            } catch (error) {
                catalog.innerHTML = '<div class="col-12"><div class="empty-state">Catalogul nu a putut fi încărcat.</div></div>';
            } finally {
                catalog.setAttribute('aria-busy', 'false');
            }
        }

        filters.addEventListener('submit', (event) => {
            event.preventDefault();
            window.clearTimeout(timer);
            loadCatalog();
        });
        document.getElementById('search-input').addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(loadCatalog, 250);
        });
        document.getElementById('category-filter').addEventListener('change', () => {
            window.clearTimeout(timer);
            loadCatalog();
        });
    }

    const reader = document.getElementById('reader-app');
    if (reader) {
        const input = document.getElementById('last-page');
        const status = document.getElementById('progress-status');
        const frame = document.getElementById('pdf-frame');
        const base = reader.dataset.pdfBase || '';

        async function saveProgress() {
            const lastPage = Number(input.value);
            status.textContent = 'Se salvează…';
            try {
                const response = await fetch('api/save_progress.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': csrf
                    },
                    body: JSON.stringify({
                        book_id: Number(reader.dataset.bookId),
                        last_page: lastPage
                    })
                });
                const data = await response.json();
                if (!response.ok || !data.ok) {
                    status.textContent = data.error || 'Progresul nu a fost salvat.';
                    return;
                }
                if (frame && base) {
                    frame.src = base + '#page=' + data.last_page;
                }
                status.textContent = 'Progres salvat, pagina ' + data.last_page + '.';
            } catch (error) {
                status.textContent = 'Progresul nu a fost salvat.';
            }
        }

        document.getElementById('save-progress')?.addEventListener('click', () => {
            saveProgress();
        });
    }

    function fieldError(input, message) {
        input.classList.add('is-invalid');
        let feedback = input.parentElement.querySelector('.invalid-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            input.parentElement.appendChild(feedback);
        }
        feedback.textContent = message;
    }

    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            form.querySelectorAll('.is-invalid').forEach((node) => node.classList.remove('is-invalid'));
            const kind = form.dataset.validate;
            let valid = true;
            const email = form.querySelector('[name="email"]');
            const password = form.querySelector('[name="password"]');
            const confirm = form.querySelector('[name="password_confirm"]');
            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
                fieldError(email, 'Introdu un email valid.');
                valid = false;
            }
            if (password && kind !== 'login' && password.value.length < 8) {
                fieldError(password, 'Parola trebuie să aibă cel puțin 8 caractere.');
                valid = false;
            }
            if (password && kind === 'login' && password.value === '') {
                fieldError(password, 'Introdu parola.');
                valid = false;
            }
            if (confirm && password && confirm.value !== password.value) {
                fieldError(confirm, 'Parolele nu coincid.');
                valid = false;
            }
            ['first_name', 'last_name'].forEach((name) => {
                const field = form.querySelector('[name="' + name + '"]');
                if (field && field.value.trim().length < 2) {
                    fieldError(field, 'Completează câmpul.');
                    valid = false;
                }
            });
            const phone = form.querySelector('[name="phone"]');
            if (phone && phone.value.trim().length < 6) {
                fieldError(phone, 'Telefonul este prea scurt.');
                valid = false;
            }
            if (kind === 'upload') {
                const file = form.querySelector('[name="pdf"]');
                const title = form.querySelector('[name="title"]');
                if (title && title.value.trim().length < 2) {
                    fieldError(title, 'Titlul este obligatoriu.');
                    valid = false;
                }
                if (!file || file.files.length === 0) {
                    if (file) {
                        fieldError(file, 'Alege un PDF.');
                    }
                    valid = false;
                } else if (!file.files[0].name.toLowerCase().endsWith('.pdf')) {
                    fieldError(file, 'Sunt acceptate doar fișiere PDF.');
                    valid = false;
                } else if (file.files[0].size > 8 * 1024 * 1024) {
                    fieldError(file, 'Fișierul depășește 8 MB.');
                    valid = false;
                }
            }
            if (!valid) {
                event.preventDefault();
            }
        });
    });
}());
