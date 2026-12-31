
# 1. Create from scratch
# -----------------------

# Create from sql file
sqlite3 db/database.sqlite < db/db_schema.sql
sqlite3 -header -column db/database.sqlite ".tables"
sqlite3 db/database.sqlite "PRAGMA integrity_check; PRAGMA foreign_key_check;"

# Seed tables
sqlite3 db/database.sqlite < db/scripts/seed_tables.sql

# Listează tabelele
sqlite3 db/database.sqlite ".tables"


# Cheile străine definite pe un tabel
sqlite3 -header -column db/database.sqlite "PRAGMA foreign_key_list(loans);"





