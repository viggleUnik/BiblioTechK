<?php
declare(strict_types=1);

function btk_categories(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM categories ORDER BY name COLLATE NOCASE')->fetchAll();
}

function btk_languages(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM languages ORDER BY name COLLATE NOCASE')->fetchAll();
}

function btk_publishers(PDO $pdo): array
{
    return $pdo->query('SELECT id, name FROM publishers ORDER BY name COLLATE NOCASE')->fetchAll();
}

function btk_authors(PDO $pdo): array
{
    return $pdo->query(
        'SELECT id, first_name, last_name FROM authors ORDER BY last_name COLLATE NOCASE, first_name COLLATE NOCASE'
    )->fetchAll();
}

function btk_normalize_book(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'title' => (string) $row['title'],
        'isbn' => (string) $row['isbn'],
        'pages' => (int) $row['pages'],
        'publication_year' => (int) $row['publication_year'],
        'format' => (string) $row['format'],
        'category' => (string) $row['category'],
        'language' => (string) $row['language'],
        'publisher' => (string) $row['publisher'],
        'authors' => btk_authors_label((string) ($row['authors_raw'] ?? '')),
        'has_pdf' => (int) $row['has_pdf'],
        'is_favorite' => (int) ($row['is_favorite'] ?? 0),
    ];
}

function btk_fetch_books(PDO $pdo, int $categoryId, string $query, ?int $userId, int $limit = 100): array
{
    $limit = max(1, min(100, $limit));
    $favoriteSelect = '0 AS is_favorite';
    $favoriteJoin = '';
    if ($userId !== null && $userId > 0) {
        $favoriteSelect = 'CASE WHEN f.id IS NULL THEN 0 ELSE 1 END AS is_favorite';
        $favoriteJoin = 'LEFT JOIN favorites f ON f.book_id = b.id AND f.user_id = :user_id';
    }

    $sql = <<<SQL
        SELECT
            b.id,
            b.title,
            b.isbn,
            b.pages,
            b.publication_year,
            b.description AS format,
            c.name AS category,
            l.name AS language,
            p.name AS publisher,
            CASE WHEN b.pdf_path IS NOT NULL AND TRIM(b.pdf_path) != '' THEN 1 ELSE 0 END AS has_pdf,
            COALESCE(GROUP_CONCAT(TRIM(a.first_name || ' ' || a.last_name), ' | '), '') AS authors_raw,
            {$favoriteSelect}
        FROM books b
        INNER JOIN categories c ON c.id = b.category_id
        INNER JOIN languages l ON l.id = b.language_id
        INNER JOIN publishers p ON p.id = b.publisher_id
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

function btk_book(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        <<<SQL
        SELECT
            b.id,
            b.title,
            b.isbn,
            b.pages,
            b.publication_year,
            b.description AS format,
            b.pdf_path,
            c.name AS category,
            l.name AS language,
            p.name AS publisher,
            COALESCE(GROUP_CONCAT(TRIM(a.first_name || ' ' || a.last_name), ' | '), '') AS authors_raw
        FROM books b
        INNER JOIN categories c ON c.id = b.category_id
        INNER JOIN languages l ON l.id = b.language_id
        INNER JOIN publishers p ON p.id = b.publisher_id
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
    $row['has_pdf'] = (isset($row['pdf_path']) && trim((string) $row['pdf_path']) !== '') ? 1 : 0;
    $row['is_favorite'] = 0;
    $book = btk_normalize_book($row);
    $book['pdf_path'] = (string) ($row['pdf_path'] ?? '');
    return $book;
}

function btk_favorites(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        <<<SQL
        SELECT
            b.id,
            b.title,
            b.isbn,
            b.pages,
            b.publication_year,
            b.description AS format,
            c.name AS category,
            l.name AS language,
            p.name AS publisher,
            CASE WHEN b.pdf_path IS NOT NULL AND TRIM(b.pdf_path) != '' THEN 1 ELSE 0 END AS has_pdf,
            COALESCE(GROUP_CONCAT(TRIM(a.first_name || ' ' || a.last_name), ' | '), '') AS authors_raw,
            1 AS is_favorite,
            rh.last_page,
            rh.updated_at AS progress_updated_at,
            f.created_at AS saved_at
        FROM favorites f
        INNER JOIN books b ON b.id = f.book_id
        INNER JOIN categories c ON c.id = b.category_id
        INNER JOIN languages l ON l.id = b.language_id
        INNER JOIN publishers p ON p.id = b.publisher_id
        LEFT JOIN book_authors ba ON ba.book_id = b.id
        LEFT JOIN authors a ON a.id = ba.author_id
        LEFT JOIN reading_history rh ON rh.book_id = b.id AND rh.user_id = f.user_id
        WHERE f.user_id = ?
        GROUP BY f.id
        ORDER BY f.created_at DESC
        SQL
    );
    $stmt->execute([$userId]);
    $items = [];
    foreach ($stmt->fetchAll() as $row) {
        $book = btk_normalize_book($row);
        $book['last_page'] = $row['last_page'] !== null ? (int) $row['last_page'] : null;
        $book['progress_updated_at'] = $row['progress_updated_at'] !== null ? (string) $row['progress_updated_at'] : null;
        $book['saved_at'] = (string) $row['saved_at'];
        $items[] = $book;
    }
    return $items;
}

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
        . '<div><dt>Format</dt><dd>' . h((string) $book['format']) . '</dd></div>'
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
        . ' data-format="' . h((string) $book['format']) . '"'
        . ' data-isbn="' . h((string) $book['isbn']) . '"'
        . ' data-has-pdf="' . (int) $book['has_pdf'] . '">Detalii</button>'
        . '<button type="button" class="' . $favoriteClass . '" data-book-id="' . $id
        . '" data-favorite="' . $savedInt . '" aria-pressed="' . $pressed . '">' . $favoriteText . '</button>'
        . '<a class="btn btn-sm btn-ink" href="' . h($readUrl) . '">Citește</a>'
        . '</div></div></article>';
}
