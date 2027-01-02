# Teste locale

Rulează testele din rădăcina repository-ului:

```bash
php testing/run.php
```

Runner-ul folosește doar PHP și `pdo_sqlite`. Încarcă schema reală din `db/db_schema.sql` și seed-ul din `db/scripts/seed_tables.sql` într-o bază SQLite temporară în memorie; nu modifică `db/database.sqlite`.

Testele verifică inventarul MVP, izolarea listelor Favorite/În curs de citire per utilizator, ștergerea progresului doar de către proprietar, calculul sigur al progresului și upsert-ul din `reading_history`.
