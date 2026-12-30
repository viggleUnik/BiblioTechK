
# 1. Create from scratch
# -----------------------

# Create from sql file
sqlite3 database.sqlite < db/db_schema.sql
sqlite3 -header -column database.sqlite ".tables"
sqlite3 database.sqlite "PRAGMA integrity_check; PRAGMA foreign_key_check;"

# Seed tables
sqlite3 database.sqlite < db/seed_tables.sql

# Listează tabelele
sqlite3 database.sqlite ".tables"


# Cheile străine definite pe un tabel
sqlite3 -header -column database.sqlite "PRAGMA foreign_key_list(loans);"





