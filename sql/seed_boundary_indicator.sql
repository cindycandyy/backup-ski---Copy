-- Seed 9 Performance Boundary Indicator standar.
-- 3 baris pertama pakai nama persis dari spesifikasi asli.
-- 6 baris berikut adalah PLACEHOLDER -- WAJIB dikonfirmasi/diganti oleh product owner
-- sebelum dijalankan di database produksi.

INSERT INTO boundary_indicator (nama, reward_punishment, keterangan, urutan) VALUES
('TJSL Program Contribution', 'Reward', 'Kontribusi terhadap program Tanggung Jawab Sosial & Lingkungan', 1),
('Zero Fraud Tolerance', 'Punishment', 'Bebas dari tindakan fraud/kecurangan', 2),
('Number of Accident', 'Punishment', 'Jumlah kecelakaan kerja yang terjadi', 3),
-- TODO: 6 baris berikut placeholder, konfirmasi nama & kategori final ke product owner sebelum deploy produksi
('TODO: Indikator 4', 'Reward', 'TODO: keterangan indikator 4', 4),
('TODO: Indikator 5', 'Punishment', 'TODO: keterangan indikator 5', 5),
('TODO: Indikator 6', 'Reward & Punishment', 'TODO: keterangan indikator 6', 6),
('TODO: Indikator 7', 'Reward', 'TODO: keterangan indikator 7', 7),
('TODO: Indikator 8', 'Punishment', 'TODO: keterangan indikator 8', 8),
('TODO: Indikator 9', 'Reward & Punishment', 'TODO: keterangan indikator 9', 9);
