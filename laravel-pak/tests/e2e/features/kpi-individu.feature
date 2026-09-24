Feature: Alur KPI Individu end-to-end
  Sebagai karyawan, atasan 1, atasan 2, dan admin, saya ingin memastikan alur
  KPI berjalan sesuai kondisi yang diharapkan, dari pengajuan target sampai
  data terkumpul di dashboard admin:

    1. Karyawan mengajukan target KPI
    2. Atasan 1 menyetujui target KPI      (status_approval: menunggu_atasan -> menunggu_atasan_2)
    3. Atasan 2 menyetujui target KPI      (status_approval: menunggu_atasan_2 -> menunggu_admin)
    4. Admin menyetujui target KPI          (status_approval: menunggu_admin -> aktif)
    5. Karyawan upload evidence capaian     (status_penilaian: belum_dinilai -> menunggu_atasan_1)
    6. Atasan 1 menilai capaian             (status_penilaian: menunggu_atasan_1 -> menunggu_atasan_2)
    7. Atasan 2 approve capaian             (status_penilaian: menunggu_atasan_2 -> menunggu_admin)
    8. Admin approve capaian -> masuk dashboard admin (status_penilaian: menunggu_admin -> disetujui)

  Background:
    Given aplikasi PAK dapat diakses

  @kpi @target @happy-path
  Scenario: Karyawan mengajukan target KPI baru
    # NIK khusus (bukan TP18367 dipakai skenario lain) -- TP18367 sudah punya total bobot KPI
    # 350% (data produksi riil), jadi PASTI ditolak cap validasi 100% (SimpanKpiIndividuRequest::
    # cekCapBobot()) berapa pun bobot yang diisi. TP07203 sengaja dipilih krn belum punya KPI
    # sama sekali di periode ini.
    Given karyawan dengan NIK "TP07203" login ke sistem
    When karyawan membuka halaman KPI Individu
    And karyawan menambahkan KPI baru dengan data berikut:
      | field           | value                              |
      | nama            | Peningkatan Kualitas Layanan Unit  |
      | tipe_kpi        | Teknis Individu                    |
      | bobot           | 25                                 |
      | frekuensi       | Monthly                            |
      | tipe_validitas  | DOKUMEN                            |
    Then KPI "Peningkatan Kualitas Layanan Unit" tersimpan dengan status approval "menunggu_atasan"

  @kpi @target @happy-path
  Scenario: Atasan 1 menyetujui target KPI
    Given atasan 1 dengan NIK "2115300" login ke sistem
    And terdapat KPI milik karyawan "TP18367" berstatus approval "menunggu_atasan"
    When atasan 1 membuka tab Persetujuan Target KPI
    And atasan 1 menyetujui KPI tersebut
    Then status approval KPI berubah menjadi "menunggu_atasan_2"

  @kpi @target @happy-path
  Scenario: Atasan 2 menyetujui target KPI setelah atasan 1
    Given atasan 2 dengan NIK "TP07204" login ke sistem
    And terdapat KPI milik karyawan "TP18367" berstatus approval "menunggu_atasan_2"
    When atasan 2 membuka tab Persetujuan Tim
    And atasan 2 menyetujui KPI tersebut dengan catatan "Ok, lanjut"
    Then status approval KPI berubah menjadi "menunggu_admin"

  @kpi @target @happy-path
  Scenario: Admin menyetujui target KPI dan mengaktifkannya
    Given admin login ke sistem
    And terdapat KPI milik karyawan "TP18367" berstatus approval "menunggu_admin"
    When admin membuka halaman persetujuan target KPI
    And admin menyetujui KPI milik karyawan tersebut
    Then KPI karyawan tersebut berstatus approval "aktif" di halaman karyawan

  @kpi @target @negative
  Scenario: Target KPI ditolak di salah satu jenjang menghentikan alur
    Given atasan 1 dengan NIK "2115300" login ke sistem
    And terdapat KPI milik karyawan "TP18367" berstatus approval "menunggu_atasan"
    When atasan 1 menolak KPI tersebut dengan alasan "Bobot melebihi total 100%"
    Then status approval KPI berubah menjadi "ditolak"
    And karyawan dapat melihat alasan penolakan

  @kpi @capaian @happy-path
  Scenario: Karyawan upload evidence capaian setelah KPI aktif
    Given karyawan dengan NIK "TP18367" login ke sistem
    And karyawan memiliki KPI berstatus approval "aktif"
    When karyawan mengupload capaian kuartal "Q1" sebesar "85" persen
    And karyawan melampirkan dokumen pendukung
    Then capaian tersimpan dengan status penilaian "menunggu_atasan_1"

  @kpi @capaian @happy-path
  Scenario: Atasan 1 menilai capaian karyawan
    Given atasan 1 dengan NIK "2115300" login ke sistem
    And terdapat capaian KPI milik "TP18367" berstatus penilaian "menunggu_atasan_1"
    When atasan 1 membuka daftar penilaian karyawan
    And atasan 1 memberi skor "4" untuk capaian tersebut
    Then status penilaian capaian berubah menjadi "menunggu_atasan_2"

  @kpi @capaian @happy-path
  Scenario: Atasan 2 menyetujui hasil penilaian atasan 1
    Given atasan 2 dengan NIK "TP07204" login ke sistem
    And terdapat capaian KPI milik "TP18367" berstatus penilaian "menunggu_atasan_2"
    When atasan 2 membuka daftar persetujuan penilaian
    And atasan 2 menyetujui capaian tersebut
    Then status penilaian capaian berubah menjadi "menunggu_admin"

  @kpi @capaian @happy-path
  Scenario: Admin menyetujui capaian dan data masuk dashboard admin
    Given admin login ke sistem
    And terdapat capaian KPI milik "TP18367" berstatus penilaian "menunggu_admin"
    When admin membuka halaman persetujuan penilaian capaian
    And admin menyetujui capaian tersebut
    Then capaian karyawan tersebut berstatus penilaian "disetujui" di halaman karyawan
    And karyawan "TP18367" muncul di dashboard admin dengan skor final terisi

  @kpi @capaian @negative
  Scenario: Atasan 1 mengembalikan capaian yang evidence-nya kurang meyakinkan
    Given atasan 1 dengan NIK "2115300" login ke sistem
    And terdapat capaian KPI milik "TP18367" berstatus penilaian "menunggu_atasan_1"
    When atasan 1 mengembalikan capaian tersebut dengan catatan "Dokumen evidence belum jelas, mohon lampirkan ulang"
    Then status penilaian capaian berubah menjadi "dikembalikan"
    And karyawan dapat melihat catatan pengembalian

  @kpi @laporan
  Scenario: Laporan / dashboard admin menampilkan hasil akhir yang benar
    Given admin login ke sistem
    When admin membuka halaman Laporan KPI Individu
    And admin memfilter berdasarkan periode tahun berjalan
    Then karyawan "TP18367" muncul di tabel rekap laporan
    And admin dapat export laporan ke PDF

  @kpi @negative
  Scenario: Karyawan tidak bisa edit KPI yang capaiannya sudah dinilai
    # NIK khusus (bukan TP18367) -- sama alasannya dgn skenario "tambah KPI baru": TP18367
    # sudah py KPI lain dgn bobot 100%, jadi guard bobot (cekCapBobot) SELALU kena duluan
    # begitu KPI seed (25%) coba di-submit ulang, meski bobotnya tidak berubah -- guard "sudah
    # dinilai" yang mau diuji di sini jadi tidak pernah kena.
    Given karyawan dengan NIK "TP07203" login ke sistem
    And karyawan memiliki KPI yang capaiannya sudah dinilai
    When karyawan mencoba mengedit KPI tersebut
    Then sistem menolak dengan pesan "tidak bisa diedit sendiri lagi"

  @kpi @rantai-penuh
  Scenario Outline: Rantai penuh dari nol -- karyawan ajukan sampai data masuk dashboard admin (<departemen>)
    # BEDA dari skenario di atas: skenario ini TIDAK PAKAI precondition seed (`Given terdapat
    # KPI/capaian ... berstatus ...`) sama sekali -- semua status didapat murni dari aksi UI
    # berantai, ganti akun tiap langkah, buat buktikan alurnya beneran nyambung dari nol.
    # NIK di tiap baris Examples sengaja karyawan yang belum punya KPI sama sekali di periode
    # ini (bobot 0%), satu per departemen, rantai atasan1->atasan2 dikonfirmasi lengkap dari
    # tabel atasan_karyawan -- supaya alur ini terbukti bukan cuma jalan buat 1 orang/1 tim.
    Given karyawan dengan NIK "<nik_karyawan>" login ke sistem
    When karyawan menambahkan KPI baru berjudul "Rantai Penuh <departemen>" dengan bobot "20"
    Then KPI rantai penuh berstatus "menunggu_atasan" di halaman karyawan

    Given atasan 1 dengan NIK "<nik_atasan1>" login ke sistem
    When atasan 1 approve KPI rantai penuh milik karyawan tersebut
    Then KPI rantai penuh berstatus "menunggu_atasan_2" di halaman karyawan

    Given atasan 2 dengan NIK "<nik_atasan2>" login ke sistem
    When atasan 2 approve KPI rantai penuh milik karyawan tersebut
    Then KPI rantai penuh berstatus "menunggu_admin" di halaman karyawan

    Given admin login ke sistem
    When admin approve KPI rantai penuh milik karyawan tersebut
    Then KPI rantai penuh berstatus "aktif" di halaman karyawan

    Given karyawan dengan NIK "<nik_karyawan>" login ke sistem
    When karyawan mengupload evidence untuk KPI rantai penuh sebesar "88" persen

    Given atasan 1 dengan NIK "<nik_atasan1>" login ke sistem
    When atasan 1 menilai capaian KPI rantai penuh dengan skor "4"

    Given atasan 2 dengan NIK "<nik_atasan2>" login ke sistem
    When atasan 2 approve capaian KPI rantai penuh

    Given admin login ke sistem
    When admin approve capaian KPI rantai penuh
    Then capaian KPI rantai penuh berstatus disetujui dengan skor final "4" di halaman karyawan
    And KPI rantai penuh milik karyawan tersebut muncul di dashboard admin

    Examples:
      | departemen           | nik_karyawan | nik_atasan1 | nik_atasan2 |
      | Komersial             | TP07211      | 2166527     | 2115308     |
      | Produksi              | TP07208      | TP07207     | 2115308     |
      | Riset & Pengembangan  | TP07206      | TP07212     | 2115308     |
