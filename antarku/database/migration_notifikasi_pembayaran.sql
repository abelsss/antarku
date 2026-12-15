ALTER TABLE notifikasi
    ADD COLUMN kunci_event VARCHAR(80) NULL,
    ADD UNIQUE KEY uq_notifikasi_event (
        id_user,
        kunci_event
    );