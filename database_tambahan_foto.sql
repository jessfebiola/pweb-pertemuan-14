-- Jalankan satu kali pada database ppdb_smk_coding2
-- Kolom ini menyimpan path relatif file pas foto siswa.
ALTER TABLE siswa
ADD COLUMN foto VARCHAR(255) NULL;
