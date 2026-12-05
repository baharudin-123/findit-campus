-- Opsional: mengaktifkan kirim foto di chat. Jalankan SEKALI (tab SQL di db_findit_campus).
ALTER TABLE messages ADD COLUMN lampiran VARCHAR(255) NULL AFTER isi;
