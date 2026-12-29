# BiblioTechK

Bibliotecă digitală pentru ingineri și studenți. PHP 8.4, PDO SQLite și Bootstrap 5, fără Apache, XAMPP sau MySQL.

## Pornire în GitHub Codespaces

Din folderul care conține `index.php`:

```bash
php -S 0.0.0.0:8000
```

Deschide portul 8000. Dacă `database.sqlite` există, tabelele și datele rămân; aplicația adaugă doar coloanele și tabelele lipsă din `schema_sqlite.sql`. Dacă fișierul lipsește, este creat o singură dată din `library-database.sql`.

Conturile din setul demonstrativ nu au parole bcrypt valide. Creează un cont din Register: Student pentru lectură, Autor / bibliotecar pentru publicare.
