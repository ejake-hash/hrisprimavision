# Rekam Absen — Proposal & Modul Aplikasi HRIS / HCM

**Rekam Absen · Platform Manajemen SDM & Penggajian Terpadu**
Pengembang: PT Karya Sistem Nusantara (KSN)
Segmen: perusahaan & instansi Indonesia (5–250+ karyawan), termasuk rumah sakit / faskes
Dokumen: ikhtisar fitur + bahan proposal + acuan modul · Status: aktif dikembangkan

> Dokumen ini merangkum **seluruh fitur dan fungsi** aplikasi beserta **keunggulannya dibanding proses manual**. Bisa dipakai langsung sebagai bahan proposal ke manajemen maupun sebagai dokumentasi modul.

---

## 1. Ringkasan Eksekutif

**Rekam Absen** adalah **platform HRIS (Human Resource Information System) & HCM (Human Capital Management)** berbasis web yang menyatukan seluruh proses SDM — dari data karyawan, absensi, cuti, lembur, penggajian, hingga rekrutmen, kinerja, pembelajaran, dan gudang umum — dalam **satu sistem terintegrasi**.

Perbedaan mendasar dengan cara kerja manual (rekap Excel + tanda tangan basah + file dikirim antar-bagian): di sini **data mengalir otomatis** dari sumbernya (mesin absen, pengajuan karyawan) sampai ke slip gaji dan laporan pajak/BPJS, **tanpa entri ulang**, dengan **jejak audit** dan **persetujuan berlapis** yang tercatat.

Keunggulan inti:

- **Sekali input, dipakai semua modul** — data absensi & lembur langsung jadi dasar payroll; tak ada rekap ulang.
- **Patuh regulasi Indonesia** — PPh21 metode TER (PP 58/2023), BPJS TK & Kesehatan, lembur PP 35/2021, THR, bukti potong 1721‑A1, laporan SIPP.
- **Bisa disesuaikan per perusahaan tanpa ganti kode** — aturan gaji, cutoff, lembur, shift, dan status bisa diatur sendiri lewat menu Pengaturan.
- **Aman & multi‑perusahaan** — isolasi data 2‑lapis, enkripsi data pribadi (NIK/NPWP), sesuai UU PDP.
- **Bisa diakses di mana saja** — web desktop + mobile (PWA), self‑service karyawan.

---

## 2. Masalah Proses Manual yang Diselesaikan

Alur manual yang umum berjalan saat ini (contoh nyata di lingkungan rumah sakit):

```
Mesin Fingerprint  →  export "Lap. Detail Absensi" (mentah)
   →  HR hitung MANUAL di Excel (telat, lembur/menit, ALPA, potong loyalitas)
   →  "Rekapitulasi Absensi & Lembur" (3 sheet)
   →  Formulir Lembur dicetak & ditandatangani Direktur
   →  file diserahkan ke Keuangan
   →  Keuangan hitung ulang gaji MANUAL  →  slip gaji  →  laporan pajak/BPJS
```

Kelemahan alur ini: **entri berulang**, rawan **salah hitung**, **lambat** (berhari‑hari tiap periode), **sulit diaudit** (siapa mengubah apa), **tidak real‑time**, rentan **kehilangan file**, dan **beban administratif besar** di HR & Keuangan.

Aplikasi ini menggantikan seluruh rantai itu menjadi **satu alur digital otomatis** dengan persetujuan online.

---

## 3. Arsitektur & Keunggulan Teknis (ringkas)

| Aspek | Implementasi | Manfaat |
|---|---|---|
| **Multi‑tenant** | Satu aplikasi melayani banyak perusahaan; isolasi data 2‑lapis (scope aplikasi + Row‑Level Security PostgreSQL `FORCE RLS`) | Data antar‑perusahaan mustahil bocor; hemat biaya operasi |
| **Keamanan data pribadi** | NIK & NPWP dienkripsi at‑rest (AES‑256), *blind index* untuk pencarian; sesuai UU PDP | Perlindungan PII, siap audit |
| **RBAC granular** | Peran fungsional (HR/HCM, Keuangan, GA, Atasan, Direktur, Karyawan) + pemisahan tugas | HR tak lihat nominal gaji; Keuangan yang bayar; Direktur mengunci |
| **Arsitektur decoupled** | Backend REST API (Laravel) + Frontend SPA (React) terpisah | Skalabel, mudah dirawat, siap integrasi |
| **Multi‑platform** | Web desktop + PWA mobile (installable, offline‑ready) | Akses kapan saja; self‑service dari HP |
| **Jejak audit & approval** | Setiap pengajuan/persetujuan tercatat (siapa, kapan, keputusan) | Transparan, akuntabel |

---

## 4. Katalog Modul & Fungsi Lengkap

Aplikasi terdiri dari modul‑modul berikut (dikelompokkan seperti pada menu aplikasi).

### 4.1 Core HR — Data Karyawan & Struktur Organisasi
- **Master data karyawan**: identitas lengkap, NIK/NPWP terenkripsi, status kepegawaian (PKWTT/PKWT/dll — daftar bisa diatur), PTKP, agama, kontak, foto.
- **Kolom kustom (`custom_fields`)** & **ID mesin fingerprint** per karyawan — menyerap kebutuhan khusus tiap perusahaan tanpa ubah sistem.
- **Struktur organisasi bertingkat** (pohon: mis. Bidang → Bagian → Unit) + jenjang jabatan, cabang, posisi, dan garis atasan.
- **Master data organisasi (CRUD)**: cabang, departemen, jenjang jabatan, posisi.
- **Lifecycle karyawan**: mutasi/rotasi/promosi (riwayat jabatan), **onboarding checklist**, pengingat kontrak.
- **Direktori karyawan** internal.

### 4.2 Penggajian (Payroll) — mesin gaji patuh regulasi
- **Komponen gaji fleksibel** per perusahaan (earning/deduction, kena pajak / basis BPJS).
- **Perhitungan gaji otomatis** kotor → bersih: tunjangan, BPJS (JHT/JP/JKK/JKM/Kesehatan), **PPh21 metode TER (PP 58/2023)**, rekonsiliasi Desember (progresif Pasal 17).
- **Periode gaji configurable** — bulan kalender **atau tanggal cutoff sendiri** (mis. tanggal 25).
- **Lembur otomatis masuk gaji** sesuai aturan yang dipilih (lihat 4.5).
- **Potongan otomatis**: cuti tanpa bayar, kasbon, ALPA & keterlambatan (opsional).
- **Kasbon / pinjaman karyawan** (angsuran otomatis).
- **Penyesuaian (rapel/retro/koreksi)** antar‑periode.
- **THR** (perhitungan & proporsional masa kerja).
- **Persetujuan berlapis** (mis. Keuangan → Keuangan → Direktur) + **kunci payroll**.
- **Slip gaji PDF**, **disbursement** (daftar transfer), **UMP/UMK** sebagai acuan floor.
- **Laporan wajib**: **SIPP BPJS**, **PPh21**, **bukti potong 1721‑A1**.

### 4.3 Absensi (Attendance)
- **Clock‑in / clock‑out** (kantor / **WFH** / remote).
- **Penilaian keterlambatan sadar‑shift** — dinilai terhadap jam shift terjadwal karyawan, bukan jam tetap; **toleransi (grace)** bisa diatur.
- **Shift malam lintas tengah malam** ditangani benar (clock‑out pagi berikutnya).
- **Koreksi HR (`mark`)** — tandai **ALPA / IZIN / SAKIT / DINAS LUAR / LIBUR / dll** (daftar status bisa diatur).
- **Rekap** menit kerja & menit telat sebagai dasar payroll.

### 4.4 Shift & Jadwal Dinas (Roster)
- **Definisi shift** (kode P/S/M/dll, jam mulai–selesai, istirahat, penanda malam) — sebagai data, bebas ditambah.
- **Roster** penugasan shift per karyawan per tanggal (rentang tanggal sekaligus).

### 4.5 Lembur (Overtime) — sangat fleksibel
- **Satuan jam atau menit** (pilih per perusahaan).
- **Potong loyalitas** (mis. 30 menit dipotong tiap entri) — opsional.
- **Kategori lembur bebas** dengan basis perhitungan berbeda: **PP35** (upah/pembagi × unit), **per menit**, **per jam**, **per hari**, atau **leave_credit** (tanpa uang). Mendukung kasus seperti Lembur, Tanggal Merah, Rawat Inap, Ganti Cuti, Ganti Sakit.
- **Batas jam/hari** (cap PP35) bisa diaktifkan/dimatikan.
- **Alur pengajuan → persetujuan atasan**, lalu otomatis dibayar di payroll.

### 4.6 Cuti (Leave)
- **Jenis cuti** per perusahaan (kuota, berbayar/tidak, perlu persetujuan).
- **Saldo cuti** otomatis (hold/deduct/release), perhitungan **hari kerja**.
- **Pengajuan → persetujuan/penolakan/pembatalan**.
- **Cuti tanpa bayar → potong gaji** otomatis (pro‑rata).
- **Kalender cuti tim**.

### 4.7 Reimbursement & Klaim
- **Kategori reimbursement** (kena pajak/tidak) per perusahaan.
- **Pengajuan → persetujuan → pembayaran**; opsi **dibayar via payroll**.

### 4.8 Persetujuan (MSS / Manager Self‑Service)
- **Inbox persetujuan** terpusat untuk atasan (cuti, lembur, reimbursement, dll) + **notifikasi**.

### 4.9 Rekrutmen / ATS
- **Lowongan**, **kandidat**, **lamaran** dengan papan **kanban** tahap seleksi, **jadwal wawancara**, dan **hire → otomatis jadi data karyawan**.

### 4.10 Kinerja / KPI (Performance)
- **Siklus penilaian**, **goal/sasaran**, **review** (submit) — manajemen kinerja periodik.

### 4.11 Pembelajaran / LMS
- **Kursus & materi (lesson)**, **enrollment**, **progres**, **sertifikat**.

### 4.12 Engagement
- **Pengumuman** (publish) + **e‑signature** dokumen (tanda tangan/tolak) — mis. kebijakan, SOP.

### 4.13 Laporan & Analitik
- **Headcount**, **biaya payroll**, **turnover**, **ekspor data** (CSV) — untuk keputusan manajemen.

### 4.14 Gudang Umum (Warehouse / GA)
- **Master barang & kategori**, **stok** (mutasi, transfer, **stock opname**), **nilai persediaan** rata‑rata.
- **Pengadaan (procurement)**: **Purchase Order** (ajukan/setujui/terima), **supplier**.
- **Permintaan barang** (issue/keluar) dengan persetujuan.
- **Dashboard gudang** (nilai stok, stok menipis, mutasi).

### 4.15 Employee Self‑Service (ESS)
- **Slip gaji sendiri**, **absen mandiri**, **pengajuan cuti/lembur/reimbursement/kasbon**.
- **Perubahan data pribadi** (whitelist telepon/email/alamat, dengan persetujuan).
- **Notifikasi** & **direktori**.
- **Aplikasi mobile (PWA)** — dapat di‑install di HP.

### 4.16 Pengaturan & Administrasi
- **Aturan & Kebijakan (baru)** — atur cutoff gaji, aturan lembur & kategori, absensi (sadar‑shift, grace, status), potongan ALPA/telat, dan status kepegawaian **langsung dari layar**, tanpa developer.
- **Struktur organisasi** (master data).
- **Akun pengguna** (buat login karyawan, reset password, self‑service ganti password).
- **Peran & Hak Akses (RBAC)** — kelola peran & izin per perusahaan.

---

## 5. Keunggulan Konfigurabilitas (pembeda utama)

Banyak aplikasi HR memaksa perusahaan mengikuti aturan bawaan. **Rekam Absen** sebaliknya: **aturan bisnis bisa diatur per perusahaan** melalui menu **Pengaturan → Aturan & Kebijakan**, sehingga **satu aplikasi melayani banyak model kebijakan** yang berbeda.

Yang bisa diatur sendiri (tanpa ubah kode):

| Kategori | Contoh yang bisa disesuaikan |
|---|---|
| **Periode gaji** | Tanggal cutoff (mis. 25) atau bulan kalender |
| **Lembur** | Satuan (jam/menit), potong loyalitas 30′, pembagi upah/jam, batas jam/hari, **kategori lembur & tarifnya** |
| **Absensi** | Nilai telat berdasarkan shift, toleransi (grace), daftar status (ALPA/IZIN/SAKIT/DINAS/…) |
| **Potongan** | Aktif/nonaktif potong ALPA & telat, besaran per hari/menit |
| **Data karyawan** | Kolom kustom, ID fingerprint, kosakata status kepegawaian (PKWTT/PKWT) |

> Ketentuan **statutori nasional** (tarif PPh21/TER, BPJS, UMP) tetap dikelola terpusat & selalu mengikuti regulasi — bukan diserahkan ke tiap perusahaan — sehingga kepatuhan terjaga.

---

## 6. Manual vs Aplikasi — Perbandingan Langsung

| Proses | Cara Manual | Dengan Aplikasi |
|---|---|---|
| **Rekap absensi & lembur** | Export mesin → hitung tangan di Excel (telat, menit lembur, ALPA, potong loyalitas) | Data absen otomatis terekap; aturan (menit, loyalitas, kategori) dihitung sistem |
| **Dasar gaji ke Keuangan** | File Excel + formulir tanda tangan basah dikirim manual | Mengalir otomatis ke payroll; persetujuan online berjejak |
| **Hitung gaji** | Keuangan hitung ulang manual, rawan salah | Otomatis kotor→bersih: BPJS, PPh21 TER, potongan, lembur |
| **Slip gaji** | Diketik/ditempel manual | Generate PDF otomatis, bisa diakses karyawan (ESS) |
| **Lapor pajak & BPJS** | Susun manual tiap bulan | Laporan SIPP, PPh21, bukti potong 1721‑A1 otomatis |
| **Persetujuan** | Kertas, tanda tangan basah, mudah hilang | Multi‑level online, tercatat & ternotifikasi |
| **Pengajuan cuti/lembur** | Form kertas / chat | Self‑service, saldo & sisa cuti real‑time |
| **Data karyawan** | Tersebar di banyak file Excel | Satu sumber, terenkripsi, terkontrol akses |
| **Jadwal dinas (shift)** | Excel per unit | Roster digital; absensi sadar‑shift |
| **Gudang / ATK / logistik** | Catatan manual | Stok, PO, permintaan barang, nilai persediaan |
| **Audit "siapa ubah apa"** | Sulit ditelusuri | Jejak audit & riwayat approval |
| **Kecepatan tutup periode** | Berhari‑hari | Jam/menit |
| **Akses** | Di kantor, jam kerja | Di mana saja, kapan saja (PWA) |

**Dampak yang diharapkan:** waktu tutup gaji turun drastis, kesalahan hitung minimal, beban administrasi HR & Keuangan berkurang, kepatuhan pajak/BPJS terjaga, dan transparansi meningkat.

---

## 7. Kepatuhan & Keamanan

- **Perpajakan**: PPh21 metode **TER (PP 58/2023)** bulanan + **rekonsiliasi Desember** (Pasal 17); **bukti potong 1721‑A1**.
- **Jaminan sosial**: **BPJS Ketenagakerjaan** (JHT, JP dengan batas upah, JKK per kelompok risiko, JKM) & **BPJS Kesehatan** (floor UMK/UMP, cap program); **laporan SIPP**.
- **Ketenagakerjaan**: **lembur PP 35/2021** (sebagai preset), **THR**, cuti, UMP/UMK.
- **Perlindungan data (UU PDP)**: enkripsi NIK/NPWP, kontrol akses berbasis peran, isolasi antar‑perusahaan (RLS), jejak audit.

---

## 8. Peran Pengguna (contoh pemisahan tugas)

| Peran | Fokus | Tidak bisa |
|---|---|---|
| **Direktur / Owner** | Persetujuan final, kunci payroll, konfigurasi | — |
| **HR / HCM** | Karyawan, absensi, cuti, rekrutmen, kinerja, LMS | Melihat/megubah nominal gaji |
| **Keuangan** | Payroll, kasbon, reimbursement, pembayaran, laporan pajak | Mengunci payroll (khusus Direktur) |
| **GA (Umum)** | Gudang & pengadaan | Pembayaran (tetap di Keuangan) |
| **Atasan / Kepala** | Setujui cuti/lembur/reimbursement tim | Kelola gudang |
| **Karyawan** | Self‑service (absen, slip, pengajuan) | Data karyawan lain |

---

## 9. Roadmap Lanjutan (rencana)

- **Impor data mesin fingerprint** otomatis (pencocokan via ID fingerprint yang sudah tersedia) → rekap tanpa input manual sama sekali.
- **Aplikasi mobile native** (Capacitor) + absensi biometrik/selfie & live‑tracking untuk lapangan.
- **leave_credit → pemulihan saldo cuti** (Ganti Cuti otomatis menambah saldo).
- Integrasi format resmi lanjutan (Coretax, dsb.) & penyempurnaan UI (dark mode, notifikasi real‑time).

---

## 10. Ringkasan Nilai

**Rekam Absen** mengubah proses SDM & penggajian dari **rangkaian pekerjaan manual yang lambat dan rawan salah** menjadi **satu platform digital yang otomatis, patuh regulasi, aman, dan bisa disesuaikan** dengan kebijakan tiap perusahaan.

**Untuk manajemen:** kecepatan, kepatuhan, transparansi, dan penghematan biaya administrasi.
**Untuk HR & Keuangan:** hilangnya entri ganda dan rekap manual, plus jejak audit yang rapi.
**Untuk karyawan:** transparansi gaji & kemudahan self‑service dari HP.

---

*Dokumen ini dapat disesuaikan (logo **Rekam Absen**, angka penghematan spesifik, dan lampiran tangkapan layar modul) sebelum dikirim sebagai proposal formal.*
