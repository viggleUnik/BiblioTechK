<?php
/**
 * Oferă interogările și formatarea folosite de catalog și Reader.
 * Tabele SQLite: books, categories, authors, book_authors, favorites, reading_history.
 * Dependențe: PDO și helpers.php pentru etichete, căutare și escaping.
 */
declare(strict_types=1);

/**
 * Returnează categoriile sortate alfabetic.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @return array<int, array<string, mixed>> Rândurile din categories.
 */
function btk_categories(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM categories ORDER BY name COLLATE NOCASE')->fetchAll();
}

/**
 * Returnează autorii ordonați după nume și prenume.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @return array<int, array<string, mixed>> Rândurile din authors.
 */
function btk_authors(PDO $pdo): array
{
    return $pdo->query(
        'SELECT id, first_name, last_name FROM authors ORDER BY last_name COLLATE NOCASE, first_name COLLATE NOCASE'
    )->fetchAll();
}

/**
 * Normalizează o linie de carte la forma folosită de interfață.
 *
 * @param array<string, mixed> $row Rezultatul interogării cu aliasurile catalogului.
 * @return array<string, int|string> Carte normalizată; autorul lipsă are fallback.
 */
function btk_normalize_book(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'title' => (string) $row['title'],
        'isbn' => (string) $row['isbn'],
        'pages' => (int) $row['pages'],
        'publication_year' => (int) $row['publication_year'],
        'description' => (string) $row['description'],
        'category' => (string) $row['category'],
        'language' => (string) $row['language'],
        'publisher' => (string) $row['publisher'],
        'authors' => btk_authors_label((string) ($row['authors_raw'] ?? '')),
        'has_pdf' => (int) $row['has_pdf'],
        'is_favorite' => (int) ($row['is_favorite'] ?? 0),
    ];
}

/**
 * Caută cărți după categorie și titlu/autor, cu favorite opționale per utilizator.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $categoryId 0 pentru toate categoriile sau ID-ul categoriei.
 * @param string $query Textul căutat.
 * @param int|null $userId ID-ul utilizatorului pentru marcarea favoritelor.
 * @param int $limit Limită de rezultate, plafonată la 1–100.
 * @return array<int, array<string, int|string>> Cărțile normalizate.
 */
function btk_fetch_books(PDO $pdo, int $categoryId, string $query, ?int $userId, int $limit = 100): array
{
    $limit = max(1, min(100, $limit));
    $favoriteSelect = '0 AS is_favorite';
    $favoriteJoin = '';
    if ($userId !== null && $userId > 0) {
        $favoriteSelect = 'CASE WHEN f.user_id IS NULL THEN 0 ELSE 1 END AS is_favorite';
        $favoriteJoin = 'LEFT JOIN favorites f ON f.book_id = b.id AND f.user_id = :user_id';
    }

    // JOIN-ul obligatoriu atașează categoria; LEFT JOIN păstrează cărțile fără autor asociat.
    $sql = <<<SQL
        SELECT
            b.id,
            b.title,
            b.isbn,
            b.pages,
            b.publication_year,
            b.description,
            c.name AS category,
            b.language_code AS language,
            b.publisher_name AS publisher,
            CASE WHEN b.file_path IS NOT NULL AND TRIM(b.file_path) != '' THEN 1 ELSE 0 END AS has_pdf,
            COALESCE(GROUP_CONCAT(TRIM(a.first_name || ' ' || a.last_name), ' | '), '') AS authors_raw,
            {$favoriteSelect}
        FROM books b
        INNER JOIN categories c ON c.id = b.category_id
        LEFT JOIN book_authors ba ON ba.book_id = b.id
        LEFT JOIN authors a ON a.id = ba.author_id
        {$favoriteJoin}
        WHERE (:category_id = 0 OR b.category_id = :category_id_match)
          AND (
                :use_query = 0
                OR b.title LIKE :like_title ESCAPE '!'
                OR EXISTS (
                    SELECT 1
                    FROM book_authors ba_s
                    INNER JOIN authors a_s ON a_s.id = ba_s.author_id
                    WHERE ba_s.book_id = b.id
                      AND (a_s.first_name || ' ' || a_s.last_name) LIKE :like_author ESCAPE '!'
                )
          )
        GROUP BY b.id
        ORDER BY b.title COLLATE NOCASE
        LIMIT {$limit}
    SQL;

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':category_id_match', $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':use_query', $query === '' ? 0 : 1, PDO::PARAM_INT);
    $like = btk_like($query);
    $stmt->bindValue(':like_title', $like, PDO::PARAM_STR);
    $stmt->bindValue(':like_author', $like, PDO::PARAM_STR);
    if ($userId !== null && $userId > 0) {
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
    }
    $stmt->execute();

    $books = [];
    foreach ($stmt->fetchAll() as $row) {
        $books[] = btk_normalize_book($row);
    }
    return $books;
}

/**
 * Încarcă o carte după ID și agregă autorii asociați.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $id ID-ul cărții.
 * @return array<string, mixed>|null Cartea normalizată sau null dacă nu există.
 */
function btk_book(PDO $pdo, int $id): ?array
{
    // Categoria este obligatorie, iar autorii sunt agregați prin asocierea many-to-many.
    $stmt = $pdo->prepare(
        <<<SQL
        SELECT
            b.id,
            b.title,
            b.isbn,
            b.pages,
            b.publication_year,
            b.description,
            b.file_path,
            c.name AS category,
            b.language_code AS language,
            b.publisher_name AS publisher,
            COALESCE(GROUP_CONCAT(TRIM(a.first_name || ' ' || a.last_name), ' | '), '') AS authors_raw
        FROM books b
        INNER JOIN categories c ON c.id = b.category_id
        LEFT JOIN book_authors ba ON ba.book_id = b.id
        LEFT JOIN authors a ON a.id = ba.author_id
        WHERE b.id = ?
        GROUP BY b.id
        SQL
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['authors_raw'] = (string) ($row['authors_raw'] ?? '');
    $row['has_pdf'] = (isset($row['file_path']) && trim((string) $row['file_path']) !== '') ? 1 : 0;
    $row['is_favorite'] = 0;
    $book = btk_normalize_book($row);
    $book['file_path'] = (string) ($row['file_path'] ?? '');
    return $book;
}

/**
 * Returnează doar favoritele utilizatorului, cu metadatele și autorii lor.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $userId Proprietarul favoritelor, filtrat prin favorites.user_id.
 * @return array<int, array<string, int|string>> Cărțile favorite normalizate.
 */
function btk_favorites(PDO $pdo, int $userId): array
{
    // LEFT JOIN-urile păstrează favoritele chiar dacă nu au asociere de autor.
    $stmt = $pdo->prepare(
        <<<SQL
        SELECT
            b.id,
            b.title,
            b.isbn,
            b.pages,
            b.publication_year,
            b.description,
            c.name AS category,
            b.language_code AS language,
            b.publisher_name AS publisher,
            CASE WHEN b.file_path IS NOT NULL AND TRIM(b.file_path) != '' THEN 1 ELSE 0 END AS has_pdf,
            COALESCE(GROUP_CONCAT(TRIM(a.first_name || ' ' || a.last_name), ' | '), '') AS authors_raw,
            1 AS is_favorite,
            f.created_at AS saved_at
        FROM favorites f
        INNER JOIN books b ON b.id = f.book_id
        INNER JOIN categories c ON c.id = b.category_id
        LEFT JOIN book_authors ba ON ba.book_id = b.id
        LEFT JOIN authors a ON a.id = ba.author_id
        WHERE f.user_id = :user_id
        GROUP BY f.user_id, f.book_id
        ORDER BY f.created_at DESC
        SQL
    );
    $stmt->execute(['user_id' => $userId]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $book = btk_normalize_book($row);
        $book['saved_at'] = (string) $row['saved_at'];
        $items[] = $book;
    }
    return $items;
}

/**
 * Citește istoricul de lectură al unui singur utilizator.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $userId Proprietarul progresului, verificat prin rh.user_id.
 * @return array<int, array<string, mixed>> Cărțile cu pagina și data progresului.
 */
function btk_reading_history(PDO $pdo, int $userId): array
{
    // JOIN-ul adaugă titlul și numărul de pagini doar pentru progresul proprietarului.
    $stmt = $pdo->prepare(
        'SELECT b.id, b.title, b.pages, rh.last_page, rh.updated_at
         FROM reading_history rh
         INNER JOIN books b ON b.id = rh.book_id
         WHERE rh.user_id = :user_id
         ORDER BY rh.updated_at DESC'
    );
    $stmt->execute(['user_id' => $userId]);
    return $stmt->fetchAll();
}

/**
 * Șterge progresul unei cărți numai din istoricul utilizatorului indicat.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $userId Proprietarul progresului.
 * @param int $bookId Cartea al cărei progres se șterge.
 * @return bool true dacă a fost șters un rând, false dacă nu exista.
 */
function btk_delete_reading_history(PDO $pdo, int $userId, int $bookId): bool
{
    $stmt = $pdo->prepare('DELETE FROM reading_history WHERE user_id = :user_id AND book_id = :book_id');
    $stmt->execute(['user_id' => $userId, 'book_id' => $bookId]);
    return $stmt->rowCount() > 0;
}

/**
 * Șterge o publicație fără înregistrări de împrumut.
 *
 * @param PDO $pdo Conexiunea SQLite.
 * @param int $bookId ID-ul publicației.
 * @return array<string, mixed>|null Datele publicației șterse sau null dacă nu există.
 * @throws DomainException Dacă publicația are înregistrări de împrumut.
 */
function btk_delete_publication(PDO $pdo, int $bookId): ?array
{
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare('SELECT id, title, file_path FROM books WHERE id = ?');
        $find->execute([$bookId]);
        $book = $find->fetch();
        if (!$book) {
            $pdo->commit();
            return null;
        }

        $loans = $pdo->prepare('SELECT COUNT(*) FROM loans WHERE book_id = ?');
        $loans->execute([$bookId]);
        if ((int) $loans->fetchColumn() > 0) {
            throw new DomainException('Publicația are înregistrări de împrumut și nu poate fi eliminată.');
        }

        $delete = $pdo->prepare('DELETE FROM books WHERE id = ?');
        $delete->execute([$bookId]);
        $pdo->commit();
        return $book;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Calculează procentul progresului fără împărțire la zero și cu limită 0–100.
 *
 * @param int $lastPage Ultima pagină citită.
 * @param int $pages Numărul total de pagini.
 * @return int Procent rotunjit; 0 dacă pages nu este pozitiv.
 */
function btk_reading_progress_percent(int $lastPage, int $pages): int
{
    if ($pages <= 0) {
        return 0;
    }

    return min(100, (int) round((max(0, $lastPage) / $pages) * 100));
}

/**
 * Construiește cardul HTML al unei cărți și linkul potrivit stării de login.
 *
 * @param array<string, mixed> $book Carte normalizată de btk_normalize_book().
 * @param bool $loggedIn Indică dacă linkul poate deschide Reader direct.
 * @return string Fragment HTML escap-at pentru cardul cărții.
 */
function btk_book_card(array $book, bool $loggedIn): string
{
    $id = (int) $book['id'];
    $saved = (int) ($book['is_favorite'] ?? 0) === 1;
    $readUrl = $loggedIn
        ? 'reader.php?book_id=' . $id
        : 'login.php?next=' . rawurlencode('reader.php?book_id=' . $id);
    $pdfBadge = (int) $book['has_pdf'] === 1
        ? '<span class="badge text-bg-success">PDF</span>'
        : '<span class="badge text-bg-secondary">Fără PDF</span>';
    $favoriteClass = $saved ? 'btn btn-sm btn-outline-copper js-favorite is-saved' : 'btn btn-sm btn-outline-copper js-favorite';
    $favoriteText = $saved ? 'În favorite' : 'Favorite';
    $pressed = $saved ? 'true' : 'false';
    $savedInt = $saved ? '1' : '0';

    return '<article class="col-md-6 col-xl-4">'
        . '<div class="pub-card h-100">'
        . '<div class="pub-card-top"><span class="pub-kicker">' . $pdfBadge
        . ' <span class="ms-1">' . h((string) $book['category']) . '</span></span>'
        . '<span class="pub-year">' . (int) $book['publication_year'] . '</span></div>'
        . '<h2 class="pub-title">' . h((string) $book['title']) . '</h2>'
        . '<p class="pub-authors">' . h((string) $book['authors']) . '</p>'
        . '<dl class="pub-meta">'
        . '<div><dt>Editură</dt><dd>' . h((string) $book['publisher']) . '</dd></div>'
        . '<div><dt>Limbă</dt><dd>' . h((string) $book['language']) . '</dd></div>'
        . '<div><dt>Descriere</dt><dd>' . h((string) $book['description']) . '</dd></div>'
        . '<div><dt>Pagini</dt><dd>' . (int) $book['pages'] . '</dd></div>'
        . '</dl>'
        . '<p class="pub-isbn">ISBN ' . h((string) $book['isbn']) . '</p>'
        . '<div class="pub-actions">'
        . '<button type="button" class="btn btn-sm btn-link js-details"'
        . ' data-book-id="' . $id . '"'
        . ' data-title="' . h((string) $book['title']) . '"'
        . ' data-authors="' . h((string) $book['authors']) . '"'
        . ' data-category="' . h((string) $book['category']) . '"'
        . ' data-year="' . (int) $book['publication_year'] . '"'
        . ' data-pages="' . (int) $book['pages'] . '"'
        . ' data-language="' . h((string) $book['language']) . '"'
        . ' data-publisher="' . h((string) $book['publisher']) . '"'
        . ' data-description="' . h((string) $book['description']) . '"'
        . ' data-isbn="' . h((string) $book['isbn']) . '"'
        . ' data-has-pdf="' . (int) $book['has_pdf'] . '">Detalii</button>'
        . '<button type="button" class="' . $favoriteClass . '" data-book-id="' . $id
        . '" data-favorite="' . $savedInt . '" aria-pressed="' . $pressed . '">' . $favoriteText . '</button>'
        . '<a class="btn btn-sm btn-ink" href="' . h($readUrl) . '">Citește</a>'
        . '</div></div></article>';
}
