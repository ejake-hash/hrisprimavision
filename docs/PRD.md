# PRD — Aplikasi HRIS & HCM "Prima Vision"

**Product Requirements Document**
**Pemilik Produk:** PT Karya Sistem Nusantara
**Segmen Target:** UKM/SME Indonesia (5–250 karyawan)
**Versi Dokumen:** 1.0 · **Tanggal:** 3 Juli 2026
**Status:** Draft untuk review
**Tech Stack (dikunci):** Laravel 13 REST API (backend) + React 19 SPA (frontend · Vite + TypeScript) · PostgreSQL 16 (shared DB, multi-tenant `tenant_id`) · Redis · PWA (mobile ESS) · **arsitektur decoupled** (repo terpisah `backend/` & `frontend/`)

> Dokumen ini adalah acuan tunggal (single source of truth) untuk pengembangan. Angka & aturan compliance mengacu pada *Laporan Riset Fitur HRIS & HCM Prima Vision*. Sebelum implementasi payroll engine, wajib memverifikasi 6 parameter regulasi di §6.9.

---

## Daftar Isi

1. [Ringkasan Produk](#1-ringkasan-produk)
2. [Tujuan & Metrik Keberhasilan](#2-tujuan--metrik-keberhasilan)
3. [Ruang Lingkup & Roadmap](#3-ruang-lingkup--roadmap)
4. [Persona & Peran Pengguna (RBAC)](#4-persona--peran-pengguna-rbac)
5. [Kebutuhan Fungsional per Modul](#5-kebutuhan-fungsional-per-modul)
6. [Kebutuhan Compliance (Payroll Engine)](#6-kebutuhan-compliance-payroll-engine)
7. [Kebutuhan Non-Fungsional](#7-kebutuhan-non-fungsional)
8. [Arsitektur Sistem](#8-arsitektur-sistem)
9. [Database Schema](#9-database-schema)
10. [Desain API](#10-desain-api)
11. [Keamanan & Perlindungan Data (UU PDP)](#11-keamanan--perlindungan-data-uu-pdp)
12. [Integrasi Eksternal](#12-integrasi-eksternal)
13. [Roadmap & Milestone](#13-roadmap--milestone)
14. [Risiko & Asumsi](#14-risiko--asumsi)
15. [Glosarium & Referensi](#15-glosarium--referensi)

---

## 1. Ringkasan Produk

### 1.1 Visi Produk
Menyediakan platform HRIS & HCM berbasis cloud yang **patuh regulasi Indonesia secara otomatis**, mudah dipakai UKM tanpa tim HR ahli, dengan harga transparan dan performa cepat, sehingga administrasi SDM (payroll, absensi, cuti, pajak) berubah dari beban manual menjadi proses otomatis yang andal.

### 1.2 Problem Statement
UKM Indonesia menghadapi tiga masalah utama:
- **Kepatuhan rumit & berisiko** — perhitungan PPh 21 (metode TER), BPJS, THR, lembur, dan pesangon sering salah, berujung sanksi. Regulasi berubah tiap tahun (cap upah JP, UMP, format Coretax).
- **Proses manual & tercerai** — absensi via kertas/spreadsheet, slip gaji manual, pengajuan cuti/reimburse lewat chat. Data tidak terhubung.
- **Solusi yang ada mahal atau terlalu kompleks** — produk enterprise (SAP, Workday) berlebihan; sebagian produk lokal kuat di satu area saja.

### 1.3 Solusi & Positioning
Prima Vision memposisikan diri di **zona harga transparan SME (target Rp10.000–20.000/karyawan/bulan)** dengan payroll + compliance penuh, implementasi cepat (3–7 hari), dan dukungan lokal berbahasa Indonesia. Diferensiasi utama: **compliance sebagai jaminan** (auto-update regulasi, validasi sebelum submit, siap SPT Coretax), bukan sekadar fitur.

### 1.4 Target Pengguna
| Segmen | Ukuran | Karakteristik |
|---|---|---|
| Mikro–kecil | 5–50 karyawan | Belum ada HRIS, pakai spreadsheet; sensitif harga; butuh setup dibantu. |
| Menengah | 50–250 karyawan | Sudah ada HR admin 1–3 orang; butuh payroll akurat + absensi multi-lokasi. |
| Multi-outlet / lapangan | Retail, F&B, jasa | Shift kompleks, karyawan harian, tim lapangan; butuh absensi GPS anti-fake. |

### 1.5 Prinsip Produk
- **Compliance-first** — perhitungan legal adalah fondasi, bukan add-on.
- **Mobile-first untuk karyawan** — mayoritas interaksi karyawan lewat PWA.
- **Cepat & ringan** — target load awal < 2.5 detik di jaringan 4G (lihat §7.1).
- **Multi-tenant aman** — isolasi data antar-perusahaan wajib pada setiap query.
- **Konfigurabel, bukan hardcoded** — parameter regulasi & kebijakan dapat diubah tanpa deploy ulang.

---

## 2. Tujuan & Metrik Keberhasilan

### 2.1 Tujuan Bisnis
- Meluncurkan MVP yang layak jual & patuh hukum dalam ~4–5 bulan.
- Mencapai akurasi perhitungan payroll (BPJS, PPh 21 TER, lembur) mendekati 100% terhadap kalkulasi manual tervalidasi.
- Onboarding klien baru < 7 hari kerja.

### 2.2 Metrik Produk (KPI)
| Kategori | Metrik | Target |
|---|---|---|
| Akurasi | Selisih payroll vs kalkulasi manual audit | 0 (nol) selisih material |
| Performa | LCP (Largest Contentful Paint) halaman dashboard | < 2.5 dtk (4G) |
| Performa | Waktu proses payroll 250 karyawan | < 30 dtk (async queue) |
| Adopsi | Karyawan aktif memakai PWA / total | > 80% |
| Reliabilitas | Uptime bulanan | ≥ 99.5% |
| Kepatuhan | Klien yang berhasil submit SPT/SIPP tepat waktu | > 95% |

---

## 3. Ruang Lingkup & Roadmap

### 3.1 In Scope (keseluruhan produk)
Core HR, Payroll + Compliance (BPJS, PPh 21 TER, THR, lembur), Attendance, Leave, ESS/PWA, Reimbursement & Kasbon, Recruitment/ATS, Performance, Learning/LMS, HR Analytics & Reporting, Engagement.

### 3.2 Out of Scope (tahap ini)
- Global/multi-country payroll & multi-currency (Fase 3+).
- EOR (Employer of Record) / hire kontraktor lintas negara.
- Modul akuntansi penuh (hanya integrasi/ekspor jurnal).
- Native mobile app (Fase awal memakai PWA; native dipertimbangkan Fase 3).

### 3.3 Roadmap Fase (ringkas)
- **Fase 1 — MVP:** Core HR, Payroll+Compliance, Attendance, Leave, ESS/PWA, Reimbursement/Kasbon, Reporting dasar (SIPP & PPh 21).
- **Fase 2:** Onboarding/offboarding, disbursement bank/VA, shift & fingerprint, ATS, Performance dasar, analytics lanjutan, e-signature.
- **Fase 3:** EWA, LMS, performance lanjutan (360, 9-box), predictive analytics, engagement, multi-company, integrasi pihak ketiga.

Detail fitur per modul & prioritas ada di §5. Milestone waktu di §13.

---

## 4. Persona & Peran Pengguna (RBAC)

### 4.1 Peran Sistem
| Peran | Cakupan | Kewenangan Inti |
|---|---|---|
| **Super Admin (Platform)** | Lintas tenant (internal PT KSN) | Kelola tenant, paket langganan, monitoring, tanpa akses data payroll klien kecuali izin support. |
| **Company Admin / Owner** | 1 tenant | Konfigurasi perusahaan, kelola user & peran, semua modul, setting payroll & approval. |
| **HR Admin** | 1 tenant | Kelola karyawan, jalankan payroll, kelola cuti/absensi, laporan. Tanpa kelola billing. |
| **Finance / Payroll** | 1 tenant | Review & approve payroll, disbursement, reimbursement, laporan pajak. |
| **Manager / Supervisor** | Tim/departemen | Approve cuti/lembur/reimburse bawahan (MSS), lihat data tim. |
| **Employee** | Diri sendiri | ESS: slip gaji, ajukan cuti/izin/lembur/reimburse, absensi, update data. |

### 4.2 Model Otorisasi
- RBAC berbasis **role + permission** granular (mis. `payroll.run`, `employee.view_salary`, `leave.approve`), diimplementasikan via `spatie/laravel-permission`, di-scope per `tenant_id`.
- **Data scoping berlapis:** tenant (wajib) → cabang/lokasi → departemen → self. Manager hanya melihat data dalam sub-tree organisasinya.
- Semua akses data sensitif (gaji, dokumen) dicatat di `audit_logs`.

---

## 5. Kebutuhan Fungsional per Modul

**Konvensi prioritas:** `[MVP]` = rilis pertama · `[F2]` = Fase 2 · `[F3]` = Fase 3.
Setiap requirement diberi ID `FR-<MODUL>-<n>`. Kriteria penerimaan (AC) ditulis ringkas.

### 5.1 Modul CORE HR (`CORE`)

| ID | Fitur | Prioritas | Kriteria Penerimaan (ringkas) |
|---|---|---|---|
| FR-CORE-1 | Database karyawan terpusat | MVP | CRUD data personal, kepegawaian, kontak darurat, NPWP, NIK, BPJS; foto; audit setiap perubahan. |
| FR-CORE-2 | Struktur organisasi & org chart | MVP | Buat departemen, posisi, level, garis pelaporan; render org chart; 1 update → refleksi di semua modul. |
| FR-CORE-3 | Master data (posisi/departemen/lokasi/level) | MVP | Kelola master; tidak bisa dihapus jika dipakai (soft-guard). |
| FR-CORE-4 | Manajemen kontrak PKWT/PKWTT | MVP | Simpan jenis, tanggal mulai/berakhir, masa kerja; validasi PKWT ≤ 5 tahun total. |
| FR-CORE-5 | Reminder kontrak habis | MVP | Notifikasi H-30 (konfigurabel) ke HR & manager. |
| FR-CORE-6 | RBAC & data scoping | MVP | Role & permission granular; manager hanya lihat sub-tree; enforce di API. |
| FR-CORE-7 | Onboarding karyawan baru | F2 | Checklist tugas, kumpulkan dokumen, e-signature kontrak, aktivasi akun ESS. |
| FR-CORE-8 | Mutasi/promosi (job movement) | F2 | Catat perubahan jabatan/gaji dengan tanggal efektif & riwayat; alirkan ke payroll berikutnya. |
| FR-CORE-9 | Offboarding | F2 | Exit checklist, pengembalian aset, nonaktifkan akses, hitung hak akhir (pesangon/kompensasi PKWT). |
| FR-CORE-10 | Manajemen dokumen & sertifikat | F2 | Upload, kategori, kadaluarsa, pencarian; enkripsi at-rest. |
| FR-CORE-11 | Reminder expiry dokumen | F2 | Notifikasi menjelang kadaluarsa dokumen/sertifikat. |
| FR-CORE-12 | Audit trail global | MVP | Catat siapa/apa/kapan untuk aksi sensitif; immutable log. |
| FR-CORE-13 | Multi-company / multi-branch | F3 | Satu owner mengelola beberapa entitas; switch tenant. |

### 5.2 Modul PAYROLL (`PAY`)

| ID | Fitur | Prioritas | Kriteria Penerimaan (ringkas) |
|---|---|---|---|
| FR-PAY-1 | Payroll engine otomatis | MVP | Hitung gross→net: komponen, lembur, BPJS, PPh 21, potongan; jalan async via queue; idempotent per periode. |
| FR-PAY-2 | Komponen gaji fleksibel | MVP | Definisi earning/deduction; flag taxable, kena BPJS, fixed/variable, prorata; formula custom. |
| FR-PAY-3 | Perhitungan BPJS otomatis | MVP | JHT/JP/JKK/JKM/Kesehatan sesuai §6.1–6.2; cap & floor; porsi perusahaan vs karyawan. |
| FR-PAY-4 | Perhitungan PPh 21 TER | MVP | Mode Jan–Nov (TER A/B/C) & Desember (progresif) sesuai §6.3; dukung gross-up. |
| FR-PAY-5 | Slip gaji digital | MVP | Slip PDF bahasa Indonesia; rincian earning/deduction/BPJS/pajak; akses via ESS terenkripsi. |
| FR-PAY-6 | Pro-rata gaji | MVP | Prorata join/resign tengah bulan (basis hari kalender/kerja, konfigurabel). |
| FR-PAY-7 | THR otomatis | MVP | Full vs pro-rata sesuai §6.5; reminder H-7. |
| FR-PAY-8 | Bonus & tunjangan | MVP | Input bonus/insentif; penghasilan tidak teratur diperhitungkan di pajak. |
| FR-PAY-9 | Loan/kasbon | MVP | Ajukan, approve, jadwal cicilan, auto-potong payroll; saldo pinjaman. |
| FR-PAY-10 | Disbursement bank/VA | F2 | Generate file transfer massal (format bank/CSV) & Virtual Account; rekonsiliasi status. |
| FR-PAY-11 | Koreksi & adjustment payroll | F2 | Adjustment antar-periode, rapel, retro; jejak koreksi. |
| FR-PAY-12 | Payroll approval workflow | F2 | Multi-step approve (HR→Finance→Owner) sebelum finalisasi & lock periode. |
| FR-PAY-13 | Audit trail payroll | F2 | Snapshot parameter & hasil tiap run; bisa dibandingkan antar-periode. |
| FR-PAY-14 | e-Bupot / 1721-A1 & ekspor Coretax | F2 | Generate bukti potong bulanan & tahunan; ekspor skema impor Coretax (§6.4). |
| FR-PAY-15 | Earned Wage Access (EWA) | F3 | Akses gaji yang telah diperoleh sebelum tanggal gajian; integrasi mitra. |
| FR-PAY-16 | Multi-currency | F3 | Payroll mata uang non-IDR. |

### 5.3 Modul ATTENDANCE / TIME (`ATT`)

| ID | Fitur | Prioritas | Kriteria Penerimaan (ringkas) |
|---|---|---|---|
| FR-ATT-1 | Absensi mobile GPS + geofence | MVP | Clock-in/out validasi koordinat terhadap radius lokasi; simpan lat/long & akurasi. |
| FR-ATT-2 | Selfie / face capture | MVP | Wajib foto saat absen; simpan URL; (face-match sebagai F2). |
| FR-ATT-3 | Anti-fake GPS | MVP | Deteksi mock location & tolak; device binding/whitelist; flag anomali. |
| FR-ATT-4 | Perhitungan lembur otomatis | MVP | Rumus 1/173, tarif 1.5×/2×, enforce batas 4 jam/hari & 18 jam/minggu (§6.7). |
| FR-ATT-5 | Manajemen keterlambatan | MVP | Deteksi telat dari jadwal; aturan penalti/toleransi konfigurabel. |
| FR-ATT-6 | Timesheet | MVP | Rekap harian/periode jam kerja sebagai basis payroll. |
| FR-ATT-7 | WFH / remote attendance | MVP | Mode absen luar kantor dengan pencatatan lokasi & label. |
| FR-ATT-8 | Manajemen shift & jadwal | F2 | Definisi pola shift, roster, assign massal, tampilan kalender. |
| FR-ATT-9 | Integrasi fingerprint/RFID | F2 | Impor data mesin (API/file) tersinkron ke attendance. |
| FR-ATT-10 | Absensi web / kiosk | F2 | Clock-in via browser/tablet bersama dengan PIN/QR. |
| FR-ATT-11 | Shift swap | F3 | Ajukan tukar shift dengan approval. |

### 5.4 Modul LEAVE (`LV`)

| ID | Fitur | Prioritas | Kriteria Penerimaan (ringkas) |
|---|---|---|---|
| FR-LV-1 | Pengajuan cuti online | MVP | Form via PWA; pilih jenis, tanggal, lampiran; validasi saldo. |
| FR-LV-2 | Saldo cuti otomatis | MVP | Akrual (mis. 12 hari/tahun setelah 12 bln); potong saat approved; histori. |
| FR-LV-3 | Jenis cuti dapat dikustom | MVP | Tahunan, sakit, melahirkan, khusus, unpaid; aturan paid/unpaid per jenis. |
| FR-LV-4 | Approval workflow bertingkat | MVP | Rute approval mengikuti hierarki; notifikasi; SLA reminder. |
| FR-LV-5 | Carry-over / hangus | MVP | Aturan bawa saldo / hangus per akhir periode, konfigurabel. |
| FR-LV-6 | Integrasi cuti → attendance & payroll | MVP | Unpaid leave memotong gaji; cuti tercermin di timesheet. |
| FR-LV-7 | Kalender cuti tim | F2 | Tampilan kalender bersama; deteksi bentrok. |

### 5.5 Modul ESS & MOBILE (PWA) (`ESS`)

| ID | Fitur | Prioritas | Kriteria Penerimaan (ringkas) |
|---|---|---|---|
| FR-ESS-1 | PWA installable (offline-ready) | MVP | Service worker, add-to-home-screen, cache shell; absensi bisa antre offline lalu sync. |
| FR-ESS-2 | Akses slip gaji | MVP | Lihat/unduh slip; akses berpassword/otentikasi. |
| FR-ESS-3 | Pengajuan cuti/izin/lembur/reimburse | MVP | Satu pintu request tersambung modul terkait; status real-time. |
| FR-ESS-4 | Update data pribadi | MVP | Ubah kontak, rekening, dsb; perubahan sensitif butuh approval HR. |
| FR-ESS-5 | Notifikasi push/email | MVP | Web push + email untuk status & pengingat. |
| FR-ESS-6 | Manager Self-Service (MSS) | MVP | Approve/reject request tim dari mobile. |
| FR-ESS-7 | Pengumuman perusahaan | F2 | Broadcast pengumuman/kebijakan ke segmen karyawan. |
| FR-ESS-8 | Direktori karyawan | F2 | Direktori kontak & org chart. |

### 5.6 Modul REIMBURSEMENT & KASBON (`RB`)

| ID | Fitur | Prioritas | Kriteria Penerimaan (ringkas) |
|---|---|---|---|
| FR-RB-1 | Pengajuan reimbursement + bukti | MVP | Upload foto struk; kategori, nominal, deskripsi. |
| FR-RB-2 | Kategori & limit klaim | MVP | Batas per kategori/karyawan/periode; validasi otomatis. |
| FR-RB-3 | Approval workflow | MVP | Auto-approve < ambang; berjenjang untuk nominal besar. |
| FR-RB-4 | Integrasi ke payroll | MVP | Klaim approved masuk komponen payroll / pembayaran terpisah. |
| FR-RB-5 | Cash advance / kasbon | MVP | Terhubung ke FR-PAY-9 (loan). |
| FR-RB-6 | OCR / auto-scan struk | F3 | Ekstraksi vendor/tanggal/nominal otomatis. |

### 5.7 Modul RECRUITMENT / ATS (`ATS`) — Fase 2
FR-ATS-1 posting multi-channel [F2] · FR-ATS-2 career page bermerek [F2] · FR-ATS-3 resume parsing [F2] · FR-ATS-4 pipeline kanban [F2] · FR-ATS-5 screening/scoring [F2] · FR-ATS-6 interview scheduling [F2] · FR-ATS-7 offer letter + e-signature [F2] · FR-ATS-8 onboarding handoff ke Core HR [F2] · FR-ATS-9 talent pool [F3] · FR-ATS-10 scorecard [F3] · FR-ATS-11 pre-employment assessment [F3].

### 5.8 Modul PERFORMANCE (`PERF`) — Fase 2/3
FR-PERF-1 goal OKR/KPI [F2] · FR-PERF-2 review cycle [F2] · FR-PERF-3 rating terstandar [F2] · FR-PERF-4 link reward/promosi [F2] · FR-PERF-5 cascading goals [F3] · FR-PERF-6 360 feedback [F3] · FR-PERF-7 1-on-1 & continuous feedback [F3] · FR-PERF-8 kalibrasi 9-box [F3] · FR-PERF-9 PIP [F3].

### 5.9 Modul LEARNING / LMS (`LMS`) — Fase 3
FR-LMS-1 course management · FR-LMS-2 e-learning hosting (video/SCORM) · FR-LMS-3 training tracking · FR-LMS-4 assessment/kuis · FR-LMS-5 sertifikasi · FR-LMS-6 competency/skill matrix · FR-LMS-7 career & succession planning. (semua [F3])

### 5.10 Modul HR ANALYTICS & REPORTING (`RPT`)

| ID | Fitur | Prioritas |
|---|---|---|
| FR-RPT-1 Dashboard headcount | MVP |
| FR-RPT-2 Export Excel/PDF | MVP |
| FR-RPT-3 Laporan BPJS (SIPP) | MVP |
| FR-RPT-4 Laporan PPh 21 (TER + XML Coretax) | MVP |
| FR-RPT-5 Turnover/attrition analytics | F2 |
| FR-RPT-6 Dashboard biaya payroll & absensi | F2 |
| FR-RPT-7 Custom report builder | F2 |
| FR-RPT-8 Laporan WLKP | F2 |
| FR-RPT-9 Predictive attrition | F3 |
| FR-RPT-10 Demografi tenaga kerja | F3 |

### 5.11 Modul ENGAGEMENT & LAINNYA (`ENG`)
FR-ENG-1 e-signature dokumen [F2] · FR-ENG-2 workflow automation [F2] · FR-ENG-3 integrasi akuntansi/chat/kalender [F3] · FR-ENG-4 pulse survey [F3] · FR-ENG-5 rewards & recognition [F3] · FR-ENG-6 chatbot HR AI Bahasa Indonesia [F3].

---

## 6. Kebutuhan Compliance (Payroll Engine)

> **Prinsip:** semua nilai di bawah adalah **parameter di database** (tabel referensi), bukan konstanta di kode. Setiap parameter punya `effective_date` agar perhitungan historis tetap akurat saat aturan berubah.

### 6.1 BPJS Ketenagakerjaan
| Program | Total | Perusahaan | Karyawan | Catatan |
|---|---|---|---|---|
| JHT | 5,7% | 3,7% | 2% | Tanpa cap. |
| JP | 3% | 2% | 1% | Cap upah **Rp11.086.300/bln** (per Mar 2026); di atas cap → pakai cap. |
| JKK | 0,24%–1,74% | 100% | 0% | 5 kelompok risiko (PP 44/2015), konfigurasi per perusahaan/unit. |
| JKM | 0,3% | 100% | 0% | — |
| JKP | rekomposisi | — | 0% | Tidak menambah potongan. |

Total potongan karyawan BPJS TK = **3%** (JHT 2% + JP 1%). Ekspor ke format **SIPP Online**.

### 6.2 BPJS Kesehatan
- Total 5% = perusahaan 4% + karyawan 1%.
- **Cap Rp12.000.000/bln**; **floor = UMK/UMP** setempat.
- Anggota keluarga ke-6 dst: **+1%/orang** dipotong dari karyawan.

### 6.3 PPh 21 — Metode TER (PMK 168/2023)
- **Jan–Nov:** bruto bulanan × TER (kategori A/B/C berdasar PTKP). Tabel TER lengkap (44/40/41 lapisan) di tabel `tax_ter_brackets`.
- **Desember:** rekonsiliasi = PPh setahun (progresif Pasal 17) − akumulasi TER Jan–Nov.
- **Tarif progresif Pasal 17 (UU HPP):** 5% s.d. 60jt · 15% >60–250jt · 25% >250–500jt · 30% >500jt–5M · **35% >5M**.
- **PTKP:** TK/0 = 54jt; +kawin 4,5jt; +tanggungan (maks 3) 4,5jt; K/3 = 72jt. Dikunci per awal tahun.
- Dukungan **gross-up** & BPJS (porsi karyawan tertentu) sebagai pengurang bruto.

### 6.4 e-Bupot & Coretax
- Generate bukti potong bulanan & tahunan **1721-A1** per karyawan (format PER-11/PJ/2025).
- Ekspor skema impor massal **Coretax** (XML/CSV) + rekap SPT Masa PPh 21/26.

### 6.5 THR
- Masa kerja ≥ 12 bln → 1 bulan upah; 1–<12 bln → (masa kerja/12) × upah (pro-rata).
- Bayar H-7; reminder & perhitungan denda 5% bila telat.

### 6.6 UMP/UMK
- Master `minimum_wages` per provinsi/kabupaten dengan `effective_year`; update tahunan.
- Validasi gaji < UMK → warning; dipakai sebagai floor BPJS.

### 6.7 Lembur (PP 35/2021)
- Upah/jam = 1/173 × upah sebulan. Hari kerja: jam-1 ×1,5; jam-2 dst ×2. Batas 4 jam/hari & 18 jam/minggu. Hari libur skema pengali khusus.

### 6.8 Kontrak & Pesangon
- PKWT ≤ 5 tahun; kompensasi akhir kontrak (12 bln = 1 bln upah, else pro-rata).
- Pesangon PKWTT: UP (maks 9 bln) + UPMK (maks 10 bln) + UPH, faktor pengali per alasan PHK (tabel `severance_rules`).

### 6.9 Wajib Verifikasi Sebelum Coding (dari laporan riset)
1. Tabel TER lengkap 44/40/41 lapisan — ambil dari PDF PMK 168/2023.
2. Cap upah JP — Rp11.086.300 (per Mar 2026), update tiap Maret.
3. Tarif efektif JKK pasca PP 49/2023.
4. Tabel pesangon + faktor pengali PHK — PP 35/2021.
5. Spesifikasi teknis Coretax & PER-11/PJ/2025.
6. Nominal UMP/UMK terbaru per daerah.

---

## 7. Kebutuhan Non-Fungsional

### 7.1 Performa (target "load cepat")
| Metrik | Target | Strategi |
|---|---|---|
| LCP dashboard (4G) | < 2.5 dtk | Code-splitting per route (React Router + React.lazy/Suspense), HTTP/2, aset via CDN, gzip/brotli. |
| TTFB API | < 200 ms (p95) | Query berindeks, eager-loading terukur (hindari N+1), cache Redis. |
| Bundle awal JS | < 250 KB gzip | Lazy route chunks, tree-shaking Vite, defer chart libs. |
| Proses payroll 250 kar | < 30 dtk | Job async (queue Redis + Horizon), batch chunking, kalkulasi paralel. |
| Laporan besar/ekspor | Non-blocking | Generate di background, unduh saat siap (job + notifikasi). |
| DB read berat (dashboard) | Cepat | Materialized view / tabel ringkasan (`report_snapshots`), refresh terjadwal. |

### 7.2 Skalabilitas
- Stateless app server (sesi di Redis) → horizontal scaling di belakang load balancer.
- Antrian (queue) terpisah untuk payroll, notifikasi, ekspor, sync integrasi.
- Partisi/index pada tabel besar transaksional (`attendances`, `payslip_lines`) berdasar `tenant_id` + periode.

### 7.3 Keandalan & Ketersediaan
- Uptime ≥ 99.5%. Health check, auto-restart, graceful degradation (fitur non-kritikal boleh degrade).
- Backup DB harian (PITR/WAL PostgreSQL), retensi ≥ 30 hari; uji restore berkala.

### 7.4 Keamanan (ringkas, detail di §11)
- TLS 1.2+; enkripsi at-rest untuk kolom sensitif (NIK, rekening, gaji) & dokumen.
- RBAC + tenant isolation wajib pada tiap query; rate limiting; audit log.

### 7.5 Usability & Aksesibilitas
- Bahasa Indonesia sebagai default (i18n siap multi-bahasa).
- Responsif; PWA mobile-first untuk karyawan; kontras & target sentuh memadai.

### 7.6 Observability
- Logging terstruktur, error tracking (Sentry), metrics (Prometheus/Grafana) & tracing dasar; audit terpisah dari log teknis.

### 7.7 Kepatuhan Data
- Mengikuti UU No. 27/2022 (PDP): consent, hak subjek data, retensi, minimalisasi (§11).

---

## 8. Arsitektur Sistem

### 8.1 Gambaran Umum
Arsitektur **decoupled**: backend **Laravel 13 sebagai REST API** (modular monolith) dan frontend **React SPA + PWA** yang berdiri sendiri, berkomunikasi lewat kontrak REST `/api/v1`. Backend berupa modular monolith agar cepat dikembangkan & konsisten transaksional untuk payroll (modul dipisah per domain, dapat diekstrak jadi service bila perlu); frontend dipisah agar SPA admin & PWA karyawan memakai satu API yang sama, dapat dikembangkan/di-deploy mandiri, dan siap dipakai ulang oleh native app (Fase 3).

```
                    ┌───────────────────────────────────────────┐
                    │                Klien                       │
                    │  React SPA (Admin/HR)   PWA (Karyawan)     │
                    └───────────────┬───────────────────────────┘
                                    │ HTTPS (REST/JSON · /api/v1)
                    ┌───────────────▼───────────────────────────┐
                    │         Load Balancer / CDN (aset)         │
                    └───────────────┬───────────────────────────┘
          ┌─────────────────────────┼─────────────────────────┐
          │                         │                         │
   ┌──────▼──────┐          ┌───────▼───────┐         ┌───────▼───────┐
   │  App Server │  ...     │  App Server   │         │ Queue Workers │
   │ Laravel 13  │ (scale)  │  Laravel 13   │         │ (Horizon)     │
   │   REST API  │          │               │         │ payroll/report│
   └──────┬──────┘          └───────┬───────┘         └───────┬───────┘
          │                         │                         │
   ┌──────▼─────────────────────────▼─────────────┐   ┌───────▼───────┐
   │            PostgreSQL 16 (primary)            │   │     Redis      │
   │  shared DB, multi-tenant via tenant_id + RLS  │   │ cache/queue/   │
   │        (+ read replica opsional)              │   │ session        │
   └───────────────────────────────────────────────┘   └───────────────┘
          │
   ┌──────▼───────┐   ┌──────────────┐   ┌───────────────────────────┐
   │ Object Store │   │  Integrasi   │   │  Layanan Eksternal         │
   │ (S3/MinIO)   │   │  Connectors  │──▶│ BPJS SIPP · Coretax · Bank │
   │ dokumen/slip │   │  (jobs)      │   │ · e-wallet · WA/email      │
   └──────────────┘   └──────────────┘   └───────────────────────────┘
```

### 8.2 Tech Stack (dikunci)
| Lapisan | Teknologi | Alasan |
|---|---|---|
| Backend | **Laravel 13 (PHP 8.3)** | Ekosistem payroll/pajak lokal matang, keahlian tim, cepat dikembangkan. |
| Frontend | **React 19 + Vite + TypeScript** | SPA decoupled konsumsi REST API; ekosistem kaya utk UI padat-data; Vite build cepat & bundle kecil. |
| UI | **Tailwind CSS + shadcn/ui (Radix UI)** | Konsisten, aksesibel, ringan. |
| Data & State | **TanStack Query + Zustand** | Server-state caching/sync ke REST API; client-state ringan. |
| Tabel & Form | **TanStack Table + React Hook Form + Zod** | Grid data berat (karyawan, payslip) & form payroll rumit tervalidasi. |
| Routing | **React Router** | Client-side routing + route-based code splitting. |
| Mobile | **PWA (Vite PWA + Workbox)** | Satu basis kode React, installable, offline queue absensi. |
| Database | **PostgreSQL 16** | RLS untuk tenant isolation, JSONB, partisi, andal. |
| Cache/Queue | **Redis + Laravel Horizon** | Cache, session, queue payroll/notifikasi. |
| Search (F2+) | PostgreSQL FTS / Meilisearch | Pencarian karyawan/kandidat. |
| Object storage | S3-compatible (AWS S3 / MinIO) | Dokumen, slip, bukti reimburse. |
| Auth | Laravel Sanctum (Bearer token) + `spatie/laravel-permission` | Token API utk SPA & PWA + RBAC granular. |
| Realtime | Laravel Reverb / Pusher | Notifikasi push, status approval. |
| PDF/Excel | dompdf/Snappy + Laravel Excel | Slip gaji, laporan, ekspor. |
| Observability | Sentry + Prometheus/Grafana | Error & metrics. |
| CI/CD & Infra | Docker, GitHub Actions, Nginx | Deploy konsisten, autoscale. |

### 8.3 Strategi Multi-Tenancy (shared DB + `tenant_id`)
- **Setiap tabel bisnis memiliki kolom `tenant_id`** (FK ke `tenants`).
- **Global Scope Eloquent** menyuntikkan `WHERE tenant_id = :current` otomatis pada semua query model — mencegah kebocoran antar-tenant di level aplikasi.
- **PostgreSQL Row-Level Security (RLS)** sebagai pertahanan lapis kedua di level DB: policy `USING (tenant_id = current_setting('app.tenant_id')::bigint)`. Koneksi men-set `app.tenant_id` per request (middleware).
- **Tenant context** ditetapkan middleware dari user terautentikasi (bukan dari input klien).
- Indeks komposit selalu diawali `tenant_id` (mis. `(tenant_id, employee_id, date)`).
- Keuntungan: hemat biaya, migrasi tunggal, mudah agregasi lintas fitur; risiko kebocoran ditekan oleh dua lapis (scope + RLS).

### 8.4 Strategi Performa "Load Cepat" (detail)
1. **Frontend:** route-based code splitting; lazy import chart/berat; TanStack Query cache + refetch selektif (hanya ambil data yang berubah); prefetch route; aset immutable + hashing via CDN; gambar di-resize/WebP.
2. **Backend:** hindari N+1 (eager load eksplisit + `preventLazyLoading` di dev); response cache untuk data master (departemen, komponen gaji) di Redis; ETag/HTTP cache untuk endpoint statis.
3. **Database:** index disiplin (§9), hindari `SELECT *`, gunakan pagination keyset untuk daftar besar, **tabel ringkasan `report_snapshots`** untuk dashboard (di-refresh via job), partisi `attendances` per bulan.
4. **Async by default:** payroll run, ekspor, kirim slip, sync integrasi → queue (Horizon). UI menampilkan progres, tidak blocking.
5. **PWA:** cache app shell (Workbox), stale-while-revalidate untuk data ringan, background sync untuk absensi offline.

### 8.5 Arsitektur Modul (domain)
Struktur kode per domain (mendekati modular): `Core`, `Payroll`, `Attendance`, `Leave`, `Reimbursement`, `Recruitment`, `Performance`, `Learning`, `Reporting`, `Integration`, `Tenancy`, `Identity`. Tiap domain punya Models, Services (business logic), Actions, Policies, dan Http (Controllers/Requests/Resources). **Payroll engine** diisolasi sebagai service `PayrollCalculator` dengan strategi terpisah (`BpjsCalculator`, `Pph21TerCalculator`, `OvertimeCalculator`) yang membaca parameter dari tabel referensi ber-`effective_date`.

### 8.6 Arsitektur Integrasi
- Semua integrasi eksternal (BPJS SIPP, Coretax, bank, e-wallet, WA/email) dibungkus **connector** dengan antarmuka seragam + retry/backoff via queue.
- Pola **outbox** untuk peristiwa yang dikirim ke pihak ketiga (jaga konsistensi).
- Kredensial per tenant disimpan terenkripsi (`integration_credentials`).

### 8.7 Deployment
- Kontainerisasi Docker; environment: dev → staging → production.
- Nginx + PHP-FPM; worker Horizon terpisah; scheduler (cron) untuk reminder & refresh snapshot.
- Migrasi otomatis di pipeline; feature flags untuk rilis bertahap; zero-downtime deploy (rolling).

---

## 9. Database Schema

### 9.1 Konvensi
- PostgreSQL 16. PK `bigint generated always as identity`. Waktu `timestamptz`. Uang `numeric(18,2)`. Persentase `numeric(7,4)`.
- **Setiap tabel bisnis memiliki `tenant_id bigint not null references tenants(id)`** dan mengikuti RLS (§8.3).
- Soft delete via `deleted_at timestamptz null`. Audit kolom `created_at`, `updated_at`, `created_by`, `updated_by`.
- Enum diimplementasikan sebagai `text` + `CHECK` (fleksibel) atau tabel lookup untuk yang sering berubah.
- Semua indeks pencarian diawali `tenant_id`.

### 9.2 Tenancy & Identity

```sql
-- Perusahaan pelanggan (tenant)
CREATE TABLE tenants (
  id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  name          text NOT NULL,
  legal_name    text,
  npwp          text,
  logo_path     text,
  timezone      text NOT NULL DEFAULT 'Asia/Jakarta',
  status        text NOT NULL DEFAULT 'active' CHECK (status IN ('trial','active','suspended','closed')),
  created_at    timestamptz NOT NULL DEFAULT now(),
  updated_at    timestamptz
);

-- Entitas/cabang di dalam satu tenant (untuk multi-branch)
CREATE TABLE company_branches (
  id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id   bigint NOT NULL REFERENCES tenants(id),
  name        text NOT NULL,
  npwp        text,
  address     text,
  province_code text, city_code text,        -- untuk mapping UMK
  jkk_risk_group text CHECK (jkk_risk_group IN ('very_low','low','medium','high','very_high')),
  created_at  timestamptz NOT NULL DEFAULT now(), updated_at timestamptz, deleted_at timestamptz
);

CREATE TABLE plans (            -- paket langganan (global, tanpa tenant_id)
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  code text UNIQUE NOT NULL, name text NOT NULL,
  price_per_seat numeric(18,2) NOT NULL, min_seats int DEFAULT 0,
  features jsonb NOT NULL DEFAULT '{}'
);

CREATE TABLE subscriptions (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  plan_id bigint NOT NULL REFERENCES plans(id),
  seats int NOT NULL, status text NOT NULL DEFAULT 'active',
  started_at date, ends_at date,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz
);

CREATE TABLE users (
  id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id   bigint REFERENCES tenants(id),   -- null untuk Super Admin platform
  employee_id bigint,                           -- FK ke employees (nullable, diisi setelah dibuat)
  name        text NOT NULL,
  email       text NOT NULL,
  phone       text,
  password    text NOT NULL,
  status      text NOT NULL DEFAULT 'active' CHECK (status IN ('active','invited','disabled')),
  last_login_at timestamptz,
  created_at  timestamptz NOT NULL DEFAULT now(), updated_at timestamptz, deleted_at timestamptz,
  UNIQUE (tenant_id, email)
);

-- RBAC (spatie-compatible): roles, permissions, pivots (di-scope tenant lewat kolom)
CREATE TABLE roles (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint REFERENCES tenants(id), name text NOT NULL, guard_name text DEFAULT 'web',
  UNIQUE (tenant_id, name)
);
CREATE TABLE permissions (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  name text NOT NULL, guard_name text DEFAULT 'web', UNIQUE (name, guard_name)
);
CREATE TABLE role_user ( user_id bigint REFERENCES users(id), role_id bigint REFERENCES roles(id), PRIMARY KEY (user_id, role_id) );
CREATE TABLE permission_role ( permission_id bigint REFERENCES permissions(id), role_id bigint REFERENCES roles(id), PRIMARY KEY (permission_id, role_id) );

CREATE TABLE audit_logs (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint REFERENCES tenants(id),
  user_id bigint, event text NOT NULL,            -- created/updated/deleted/viewed_salary/...
  auditable_type text NOT NULL, auditable_id bigint NOT NULL,
  old_values jsonb, new_values jsonb, ip inet, user_agent text,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX idx_audit_tenant_entity ON audit_logs (tenant_id, auditable_type, auditable_id);
```

### 9.3 Core HR

```sql
CREATE TABLE departments (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  branch_id bigint REFERENCES company_branches(id),
  parent_id bigint REFERENCES departments(id),   -- hierarki
  code text, name text NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz, deleted_at timestamptz,
  UNIQUE (tenant_id, code)
);

CREATE TABLE job_levels (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  name text NOT NULL, rank int NOT NULL DEFAULT 0
);

CREATE TABLE positions (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  department_id bigint REFERENCES departments(id),
  job_level_id bigint REFERENCES job_levels(id),
  title text NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz, deleted_at timestamptz
);

CREATE TABLE employees (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  branch_id bigint REFERENCES company_branches(id),
  department_id bigint REFERENCES departments(id),
  position_id bigint REFERENCES positions(id),
  manager_id bigint REFERENCES employees(id),        -- garis pelaporan
  employee_number text NOT NULL,
  full_name text NOT NULL,
  gender text CHECK (gender IN ('M','F')),
  birth_place text, birth_date date,
  -- data sensitif (dienkripsi di aplikasi / pgcrypto)
  nik_encrypted bytea,                                -- NIK KTP
  npwp_encrypted bytea,
  ptkp_status text CHECK (ptkp_status IN ('TK/0','TK/1','TK/2','TK/3','K/0','K/1','K/2','K/3')),
  marital_status text, religion text,
  email text, phone text, address text,
  bpjs_tk_number text, bpjs_kesehatan_number text,
  jkk_risk_group text,                                -- override per karyawan bila perlu
  join_date date NOT NULL,
  employment_status text CHECK (employment_status IN ('probation','contract','permanent','resigned','terminated')),
  resign_date date,
  photo_path text,
  status text NOT NULL DEFAULT 'active' CHECK (status IN ('active','inactive')),
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz, deleted_at timestamptz,
  UNIQUE (tenant_id, employee_number)
);
CREATE INDEX idx_emp_tenant_dept ON employees (tenant_id, department_id);
CREATE INDEX idx_emp_tenant_manager ON employees (tenant_id, manager_id);

CREATE TABLE employee_contracts (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  type text NOT NULL CHECK (type IN ('PKWT','PKWTT','probation')),
  number text, start_date date NOT NULL, end_date date,     -- end_date null utk PKWTT
  base_salary numeric(18,2),
  document_path text,
  status text NOT NULL DEFAULT 'active' CHECK (status IN ('active','ended','terminated')),
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz
);
CREATE INDEX idx_contract_end ON employee_contracts (tenant_id, end_date) WHERE end_date IS NOT NULL;

CREATE TABLE employee_families (        -- tanggungan (untuk BPJS Kesehatan +1%)
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  name text NOT NULL, relationship text CHECK (relationship IN ('spouse','child','parent','parent_in_law','other')),
  birth_date date, is_bpjs_dependent boolean DEFAULT false,   -- dihitung sbg peserta BPJS
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE employee_bank_accounts (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  bank_code text, bank_name text,
  account_number_encrypted bytea, account_holder text,
  is_primary boolean DEFAULT true
);

CREATE TABLE employment_histories (     -- mutasi/promosi (F2), tetap disiapkan
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  event_type text CHECK (event_type IN ('hire','promotion','mutation','demotion','salary_change','resign','terminate')),
  effective_date date NOT NULL,
  from_position_id bigint, to_position_id bigint,
  from_salary numeric(18,2), to_salary numeric(18,2),
  note text, created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE employee_documents (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  category text, name text, file_path text NOT NULL,
  issued_date date, expiry_date date,
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX idx_doc_expiry ON employee_documents (tenant_id, expiry_date) WHERE expiry_date IS NOT NULL;
```

### 9.4 Payroll + Tabel Referensi Compliance

```sql
-- Master komponen gaji
CREATE TABLE salary_components (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  code text NOT NULL, name text NOT NULL,
  type text NOT NULL CHECK (type IN ('earning','deduction')),
  is_fixed boolean DEFAULT true,          -- tunjangan tetap vs tidak tetap
  is_taxable boolean DEFAULT true,        -- objek PPh 21
  is_bpjs_base boolean DEFAULT false,     -- masuk dasar upah BPJS
  is_prorated boolean DEFAULT true,
  formula jsonb,                          -- rumus custom opsional
  UNIQUE (tenant_id, code)
);

CREATE TABLE employee_salary_components (   -- nilai per karyawan
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  component_id bigint NOT NULL REFERENCES salary_components(id),
  amount numeric(18,2) NOT NULL DEFAULT 0,
  effective_date date NOT NULL DEFAULT CURRENT_DATE,
  end_date date
);
CREATE INDEX idx_esc ON employee_salary_components (tenant_id, employee_id);

CREATE TABLE payroll_settings (             -- konfigurasi payroll per tenant/branch
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  branch_id bigint REFERENCES company_branches(id),
  prorate_basis text DEFAULT 'calendar' CHECK (prorate_basis IN ('calendar','working_days')),
  overtime_enabled boolean DEFAULT true,
  bpjs_kes_paid_by_company_extra boolean DEFAULT false,
  rounding text DEFAULT 'normal',
  config jsonb DEFAULT '{}'
);

CREATE TABLE payroll_periods (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  period_month int NOT NULL, period_year int NOT NULL,
  type text NOT NULL DEFAULT 'regular' CHECK (type IN ('regular','thr','bonus','adjustment')),
  status text NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','calculating','review','approved','paid','closed')),
  start_date date, end_date date, pay_date date,
  locked_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now(), updated_at timestamptz,
  UNIQUE (tenant_id, period_year, period_month, type)
);

CREATE TABLE payslips (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  payroll_period_id bigint NOT NULL REFERENCES payroll_periods(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  gross_income numeric(18,2) NOT NULL DEFAULT 0,
  total_earnings numeric(18,2) NOT NULL DEFAULT 0,
  total_deductions numeric(18,2) NOT NULL DEFAULT 0,
  bpjs_employee numeric(18,2) DEFAULT 0, bpjs_company numeric(18,2) DEFAULT 0,
  pph21 numeric(18,2) DEFAULT 0,
  net_pay numeric(18,2) NOT NULL DEFAULT 0,
  calc_snapshot jsonb,                    -- parameter & langkah perhitungan (audit)
  pdf_path text,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (tenant_id, payroll_period_id, employee_id)
);
CREATE INDEX idx_payslip_period ON payslips (tenant_id, payroll_period_id);

CREATE TABLE payslip_lines (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  payslip_id bigint NOT NULL REFERENCES payslips(id) ON DELETE CASCADE,
  component_code text, label text NOT NULL,
  category text CHECK (category IN ('earning','deduction','bpjs','tax','overtime','thr')),
  amount numeric(18,2) NOT NULL
);
CREATE INDEX idx_payslip_lines ON payslip_lines (tenant_id, payslip_id);

-- Pinjaman/kasbon
CREATE TABLE loans (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  type text CHECK (type IN ('loan','cash_advance')),
  principal numeric(18,2) NOT NULL, installments int NOT NULL DEFAULT 1,
  remaining numeric(18,2) NOT NULL,
  status text DEFAULT 'active' CHECK (status IN ('pending','active','paid','rejected')),
  approved_by bigint, created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE loan_installments (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  loan_id bigint NOT NULL REFERENCES loans(id) ON DELETE CASCADE,
  payroll_period_id bigint REFERENCES payroll_periods(id),
  amount numeric(18,2) NOT NULL, status text DEFAULT 'scheduled'
);

-- === TABEL REFERENSI COMPLIANCE (ber-effective_date) ===
CREATE TABLE tax_ptkp (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  status text NOT NULL,                 -- TK/0, K/3, dst
  yearly_amount numeric(18,2) NOT NULL,
  effective_year int NOT NULL,
  UNIQUE (status, effective_year)
);

CREATE TABLE tax_ter_brackets (          -- TER bulanan PMK 168/2023
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  category text NOT NULL CHECK (category IN ('A','B','C')),
  income_from numeric(18,2) NOT NULL, income_to numeric(18,2),   -- to null = tak terbatas
  rate numeric(7,4) NOT NULL,           -- persen efektif
  effective_date date NOT NULL
);
CREATE INDEX idx_ter ON tax_ter_brackets (category, effective_date);

CREATE TABLE tax_progressive_brackets ( -- Pasal 17 UU HPP (Desember/tahunan)
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  income_from numeric(18,2) NOT NULL, income_to numeric(18,2),
  rate numeric(7,4) NOT NULL, effective_date date NOT NULL
);

CREATE TABLE bpjs_parameters (           -- persentase & cap
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  program text NOT NULL CHECK (program IN ('JHT','JP','JKK','JKM','JKN')),
  company_rate numeric(7,4), employee_rate numeric(7,4),
  wage_cap numeric(18,2),               -- JP: 11.086.300 ; JKN: 12.000.000
  jkk_risk_group text,                  -- untuk JKK
  effective_date date NOT NULL
);

CREATE TABLE minimum_wages (             -- UMP/UMK per daerah per tahun
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  province_code text, city_code text,   -- city_code null = UMP provinsi
  amount numeric(18,2) NOT NULL, effective_year int NOT NULL,
  UNIQUE (province_code, city_code, effective_year)
);

CREATE TABLE severance_rules (           -- faktor pengali pesangon per alasan PHK (PP 35/2021)
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  reason text NOT NULL,                  -- efisiensi, merger, pensiun, dst
  up_multiplier numeric(5,2), upmk_multiplier numeric(5,2),
  effective_date date NOT NULL
);
```

### 9.5 Attendance / Time

```sql
CREATE TABLE work_locations (            -- titik geofence
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  branch_id bigint REFERENCES company_branches(id),
  name text NOT NULL, latitude numeric(10,7), longitude numeric(10,7),
  radius_m int DEFAULT 100
);

CREATE TABLE shifts (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  name text NOT NULL, start_time time, end_time time,
  break_minutes int DEFAULT 60, is_overnight boolean DEFAULT false,
  work_days_pattern text                -- mis. '5' atau '6' hari
);

CREATE TABLE shift_assignments (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  shift_id bigint NOT NULL REFERENCES shifts(id),
  work_date date NOT NULL,
  UNIQUE (tenant_id, employee_id, work_date)
);

CREATE TABLE attendances (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  work_date date NOT NULL,
  clock_in_at timestamptz, clock_out_at timestamptz,
  clock_in_lat numeric(10,7), clock_in_lng numeric(10,7),
  clock_out_lat numeric(10,7), clock_out_lng numeric(10,7),
  in_selfie_path text, out_selfie_path text,
  is_mock_location boolean DEFAULT false,    -- flag anti-fake GPS
  device_id text,
  location_id bigint REFERENCES work_locations(id),
  mode text CHECK (mode IN ('office','wfh','field','kiosk')),
  late_minutes int DEFAULT 0, early_leave_minutes int DEFAULT 0,
  work_minutes int DEFAULT 0,
  status text DEFAULT 'present' CHECK (status IN ('present','absent','leave','holiday','incomplete')),
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (tenant_id, employee_id, work_date)
) PARTITION BY RANGE (work_date);
-- partisi bulanan dibuat otomatis via job (mis. attendances_2026_07)
CREATE INDEX idx_att_emp_date ON attendances (tenant_id, employee_id, work_date);

CREATE TABLE overtime_requests (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  work_date date NOT NULL, hours numeric(5,2) NOT NULL,
  is_holiday boolean DEFAULT false,
  calculated_amount numeric(18,2),           -- hasil rumus 1/173
  status text DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected')),
  approved_by bigint, created_at timestamptz NOT NULL DEFAULT now()
);
```

### 9.6 Leave

```sql
CREATE TABLE leave_types (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  code text, name text NOT NULL,
  is_paid boolean DEFAULT true,
  default_quota_days numeric(5,1) DEFAULT 12,
  allow_carry_over boolean DEFAULT false, max_carry_over numeric(5,1) DEFAULT 0,
  requires_attachment boolean DEFAULT false
);

CREATE TABLE leave_balances (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  leave_type_id bigint NOT NULL REFERENCES leave_types(id),
  period_year int NOT NULL,
  entitled numeric(5,1) DEFAULT 0, taken numeric(5,1) DEFAULT 0,
  carried_over numeric(5,1) DEFAULT 0, balance numeric(5,1) DEFAULT 0,
  UNIQUE (tenant_id, employee_id, leave_type_id, period_year)
);

CREATE TABLE leave_requests (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  leave_type_id bigint NOT NULL REFERENCES leave_types(id),
  start_date date NOT NULL, end_date date NOT NULL, days numeric(5,1) NOT NULL,
  reason text, attachment_path text,
  status text DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected','cancelled')),
  created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX idx_leave_emp ON leave_requests (tenant_id, employee_id, start_date);
```

### 9.7 Reimbursement

```sql
CREATE TABLE reimbursement_categories (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  name text NOT NULL, monthly_limit numeric(18,2), per_claim_limit numeric(18,2)
);

CREATE TABLE reimbursement_requests (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  category_id bigint REFERENCES reimbursement_categories(id),
  amount numeric(18,2) NOT NULL, description text,
  receipt_path text, claim_date date,
  status text DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected','paid')),
  payroll_period_id bigint REFERENCES payroll_periods(id),   -- jika dibayar via payroll
  approved_by bigint, created_at timestamptz NOT NULL DEFAULT now()
);
```

### 9.8 Approval, Notifikasi & Reporting

```sql
-- Approval generik (dipakai leave, overtime, reimburse, payroll)
CREATE TABLE approval_flows (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  module text NOT NULL,                  -- leave/overtime/reimbursement/payroll
  steps jsonb NOT NULL                   -- urutan approver berbasis peran/hierarki
);
CREATE TABLE approvals (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  approvable_type text NOT NULL, approvable_id bigint NOT NULL,
  step int NOT NULL, approver_id bigint,
  status text DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected')),
  acted_at timestamptz, note text
);
CREATE INDEX idx_approvals_target ON approvals (tenant_id, approvable_type, approvable_id);

CREATE TABLE notifications (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint REFERENCES tenants(id),
  user_id bigint NOT NULL, type text, title text, body text,
  data jsonb, read_at timestamptz, created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX idx_notif_user ON notifications (user_id, read_at);

-- Tabel ringkasan untuk dashboard cepat (di-refresh via job)
CREATE TABLE report_snapshots (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  metric text NOT NULL, period text,     -- headcount, turnover, payroll_cost...
  value jsonb NOT NULL, generated_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (tenant_id, metric, period)
);
```

### 9.9 Recruitment / ATS (Fase 2) — skema ringkas

```sql
CREATE TABLE job_vacancies (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  position_id bigint REFERENCES positions(id),
  title text NOT NULL, description text, requirements text,
  status text DEFAULT 'open' CHECK (status IN ('draft','open','closed')),
  posted_channels jsonb, created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE candidates (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  full_name text NOT NULL, email text, phone text,
  resume_path text, parsed_data jsonb, source text
);
CREATE TABLE applications (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  vacancy_id bigint NOT NULL REFERENCES job_vacancies(id),
  candidate_id bigint NOT NULL REFERENCES candidates(id),
  stage text DEFAULT 'applied' CHECK (stage IN ('applied','screening','interview','offer','hired','rejected')),
  score numeric(5,2), created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE interviews (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  application_id bigint NOT NULL REFERENCES applications(id),
  scheduled_at timestamptz, interviewer_id bigint, scorecard jsonb, result text
);
```

### 9.10 Performance (Fase 2/3) — skema ringkas

```sql
CREATE TABLE review_cycles (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  name text, period_start date, period_end date,
  type text CHECK (type IN ('annual','quarterly','project')), status text DEFAULT 'draft'
);
CREATE TABLE goals (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  parent_goal_id bigint REFERENCES goals(id),      -- cascading
  type text CHECK (type IN ('okr','kpi')),
  title text NOT NULL, target numeric(18,2), progress numeric(5,2) DEFAULT 0,
  cycle_id bigint REFERENCES review_cycles(id)
);
CREATE TABLE performance_reviews (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  cycle_id bigint NOT NULL REFERENCES review_cycles(id),
  reviewer_id bigint, rating numeric(4,2), box9 text, comments text,
  status text DEFAULT 'draft'
);
```

### 9.11 Learning / LMS (Fase 3) — skema ringkas

```sql
CREATE TABLE courses (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  title text NOT NULL, description text, is_mandatory boolean DEFAULT false
);
CREATE TABLE lessons (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  course_id bigint NOT NULL REFERENCES courses(id),
  title text, content_type text, content_path text, "order" int
);
CREATE TABLE enrollments (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  course_id bigint NOT NULL REFERENCES courses(id),
  employee_id bigint NOT NULL REFERENCES employees(id),
  progress numeric(5,2) DEFAULT 0, completed_at timestamptz, certificate_path text
);
```

### 9.12 Integrasi & Ringkasan Index/RLS

```sql
CREATE TABLE integration_credentials (
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  provider text NOT NULL,                 -- bpjs_sipp / coretax / bank_bca / gopay ...
  credentials_encrypted bytea NOT NULL, config jsonb, status text DEFAULT 'active'
);
CREATE TABLE integration_jobs (           -- outbox / log sinkronisasi
  id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  tenant_id bigint NOT NULL REFERENCES tenants(id),
  provider text, action text, payload jsonb, response jsonb,
  status text DEFAULT 'queued' CHECK (status IN ('queued','sent','success','failed')),
  attempts int DEFAULT 0, created_at timestamptz NOT NULL DEFAULT now()
);

-- Contoh RLS (diterapkan ke semua tabel ber-tenant)
ALTER TABLE employees ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON employees
  USING (tenant_id = current_setting('app.tenant_id')::bigint);
-- Middleware menjalankan: SET app.tenant_id = '<id user>' di awal request.
```

**Ringkasan indeks kritikal (performa):** setiap tabel transaksi besar diindeks `(tenant_id, <fk>, <tanggal>)`; `attendances` dipartisi per bulan; daftar panjang memakai **keyset pagination**; dashboard membaca `report_snapshots`, bukan agregasi real-time.

---

## 10. Desain API

### 10.1 Prinsip
- REST + JSON sebagai **satu-satunya kontrak** antara frontend (React SPA/PWA) & backend. Versi di prefix `/api/v1`.
- Auth via Sanctum **Bearer token** (SPA & PWA sama-sama token; tanpa cookie session). Semua endpoint memerlukan tenant context dari user (bukan parameter klien).
- Standar: pagination keyset, filtering via query param, `2xx/4xx/5xx` konsisten, error `{ "message", "errors" }`.
- Rate limiting per user & per tenant; idempotency-key untuk aksi kritikal (payroll run, disbursement).

### 10.2 Contoh Endpoint (representatif)
| Domain | Method & Path | Fungsi |
|---|---|---|
| Auth | `POST /api/v1/auth/login` · `POST /auth/logout` | Login/logout. |
| Employees | `GET/POST /api/v1/employees` · `GET/PUT/DELETE /employees/{id}` | CRUD karyawan. |
| Employees | `GET /api/v1/employees/{id}/contracts` | Kontrak karyawan. |
| Attendance | `POST /api/v1/attendance/clock-in` · `clock-out` | Absen dgn GPS+selfie (multipart). |
| Attendance | `GET /api/v1/attendance?employee_id=&from=&to=` | Rekap absensi. |
| Overtime | `POST /api/v1/overtime` · `POST /overtime/{id}/approve` | Ajukan & approve lembur. |
| Leave | `POST /api/v1/leave-requests` · `POST /{id}/approve` | Ajukan & approve cuti. |
| Leave | `GET /api/v1/leave-balances?employee_id=` | Saldo cuti. |
| Payroll | `POST /api/v1/payroll/periods/{id}/calculate` | Jalankan payroll (async → job). |
| Payroll | `GET /api/v1/payroll/periods/{id}/payslips` | Daftar slip periode. |
| Payroll | `POST /api/v1/payroll/periods/{id}/approve` · `/lock` | Approve & kunci periode. |
| Payslip | `GET /api/v1/payslips/{id}` · `GET /{id}/pdf` | Slip & unduh PDF. |
| Reimburse | `POST /api/v1/reimbursements` · `POST /{id}/approve` | Klaim & approve. |
| Reports | `POST /api/v1/reports/sipp` · `/pph21/coretax` | Generate laporan (async, unduh saat siap). |
| ESS | `GET /api/v1/me` · `GET /me/payslips` · `PUT /me/profile` | Self-service karyawan. |

### 10.3 Kontrak Payroll Run (kritikal)
`POST /payroll/periods/{id}/calculate` → memvalidasi periode `draft`, meng-enqueue `CalculatePayrollJob`, mengembalikan `202 Accepted` + `job_id`. Progres via websocket/`GET /payroll/periods/{id}` (status `calculating→review`). Perhitungan **idempotent**: re-run menghapus slip draft periode lalu menghitung ulang; periode `locked` menolak perubahan.

---

## 11. Keamanan & Perlindungan Data (UU PDP)

### 11.1 Kepatuhan UU No. 27/2022 (PDP)
- **Dasar pemrosesan & consent** untuk data pribadi karyawan; catat tujuan pemrosesan.
- **Hak subjek data:** akses, koreksi, penghapusan (sesuai retensi hukum ketenagakerjaan/pajak).
- **Minimalisasi & retensi:** simpan seperlunya; kebijakan retensi per jenis data (mis. dokumen pajak sesuai kewajiban simpan).
- **Pemberitahuan insiden:** prosedur notifikasi kebocoran sesuai ketentuan.

### 11.2 Kontrol Teknis
- **Enkripsi:** TLS in-transit; at-rest untuk kolom sensitif (NIK, NPWP, rekening) via `pgcrypto`/app-level; dokumen di object storage terenkripsi + URL bertanda tangan (signed URL, kedaluwarsa).
- **Isolasi tenant:** Global Scope + PostgreSQL RLS (dua lapis).
- **RBAC granular** + prinsip least privilege; akses gaji/dokumen dicatat `audit_logs`.
- **Hardening:** rate limiting, **CORS ketat + Bearer token** (bukan cookie), validasi input ketat, proteksi mass-assignment, secret management (vault/env terenkripsi), dependency scanning.
- **Backup & DR:** backup harian + WAL (PITR), uji restore; RPO ≤ 24 jam, RTO terukur.
- **Password:** hashing bcrypt/argon2; kebijakan kompleksitas; 2FA opsional untuk admin.

---

## 12. Integrasi Eksternal

| Integrasi | Tujuan | Fase | Catatan |
|---|---|---|---|
| **BPJS SIPP Online** | Lapor iuran BPJS TK | MVP/F2 | Ekspor file/format SIPP; verifikasi skema. |
| **Coretax DJP** | Bukti potong & SPT PPh 21 | F2 | Impor massal XML/CSV (PER-11/PJ/2025). |
| **Bank disbursement** | Transfer gaji massal | F2 | File transfer per bank + Virtual Account; rekonsiliasi. |
| **E-wallet (opsional)** | Pembayaran/EWA | F3 | Mitra EWA. |
| **WhatsApp / Email** | Notifikasi & slip | MVP | Provider email transaksional + WA Business API. |
| **Akuntansi (Jurnal/Accurate)** | Posting jurnal payroll | F3 | Konektor ekspor jurnal. |
| **Kalender (Google/Outlook)** | Interview & jadwal | F3 | ATS. |

Semua integrasi memakai pola connector + queue + retry (§8.6), kredensial terenkripsi per tenant.

---

## 13. Roadmap & Milestone

| Fase | Fokus | Estimasi* |
|---|---|---|
| **M0 — Fondasi** | Setup repo, CI/CD, auth, multi-tenancy (scope+RLS), RBAC, kerangka domain. | ~3–4 minggu |
| **M1 — Core HR** | Karyawan, org, kontrak, dokumen, master data, audit. | ~3–4 minggu |
| **M2 — Payroll + Compliance** | Payroll engine, BPJS, PPh 21 TER, slip, THR, kasbon; tabel referensi. | ~6–8 minggu |
| **M3 — Attendance & Leave** | Absensi GPS/selfie/anti-fake, lembur, timesheet; cuti + approval. | ~4–5 minggu |
| **M4 — ESS/PWA & Reporting** | PWA karyawan, MSS, reimburse; dashboard, SIPP & PPh 21. | ~4–5 minggu |
| **MVP Rilis** | Hardening, UAT, migrasi data klien pilot. | ~2–3 minggu |
| **Fase 2** | Onboarding/offboarding, disbursement, shift/fingerprint, ATS, performance, analytics, e-signature. | berkelanjutan |
| **Fase 3** | EWA, LMS, performance lanjutan, predictive analytics, engagement, multi-company, integrasi. | berkelanjutan |

\*Estimasi indikatif untuk 1 tim kecil (perlu penyesuaian dengan kapasitas nyata & hasil verifikasi §6.9). Total menuju MVP ≈ 4–5 bulan.

---

## 14. Risiko & Asumsi

### 14.1 Risiko Utama
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Parameter compliance salah/usang (TER, cap JP, JKK, pesangon) | Perhitungan ilegal, kehilangan kepercayaan | Verifikasi §6.9 dari sumber resmi; parameter ber-`effective_date`; suite uji kalkulasi vs kasus tervalidasi. |
| Perubahan regulasi mendadak (Coretax, UMP, tarif) | Rework | Desain parameter-driven; proses update terjadwal; monitoring regulasi. |
| Kebocoran data antar-tenant | Kritis (hukum & reputasi) | Dua lapis isolasi (scope+RLS); uji otomatis kebocoran; audit. |
| Akurasi anti-fake GPS terbatas di PWA | Absensi bisa dimanipulasi | Kombinasi mock-detection + device binding + selfie; native app dipertimbangkan F3. |
| Performa payroll pada tenant besar | Lambat | Async queue + chunking; benchmark 250+ karyawan; index & snapshot. |
| Ketergantungan skema integrasi eksternal (SIPP/Coretax) | Blokir fitur laporan | Bungkus connector; fallback ekspor manual; pantau perubahan format. |

### 14.2 Asumsi
- Target awal payroll domestik IDR; global/multi-currency ditunda.
- PWA mencukupi kebutuhan absensi MVP; native dievaluasi berdasar umpan balik.
- Klien pilot bersedia migrasi data & memberi umpan balik UAT.
- Tim menguasai Laravel; frontend memakai **React** (dipilih atas Vue karena ekosistem UI padat-data HRIS lebih kaya).

---

## 15. Glosarium & Referensi

### 15.1 Glosarium
**TER** — Tarif Efektif Rata-rata PPh 21 (PMK 168/2023). **PTKP** — Penghasilan Tidak Kena Pajak. **PKWT/PKWTT** — kontrak waktu tertentu/tidak tertentu. **JHT/JP/JKK/JKM/JKP** — program BPJS Ketenagakerjaan. **SIPP** — Sistem Informasi Pelaporan Perusahaan (BPJS TK). **WLKP** — Wajib Lapor Ketenagakerjaan. **ESS/MSS** — Employee/Manager Self-Service. **EWA** — Earned Wage Access. **RLS** — Row-Level Security. **SPA** — Single Page Application (React). **TanStack Query** — pustaka server-state & caching untuk konsumsi REST API. **shadcn/ui** — komponen React di atas Radix UI + Tailwind. **decoupled** — frontend & backend adalah dua aplikasi terpisah yang berkomunikasi via REST.

### 15.2 Referensi Regulasi (verifikasi §6.9)
- PMK 168/2023 (PPh 21 TER) — pajak.go.id
- UU HPP / UU 7/2021 (tarif Pasal 17) — pajak.go.id
- PP 35/2021 (PKWT, lembur, pesangon) — JDIH Kemnaker
- PP 44/2015 (kelompok risiko JKK) — BPJS Ketenagakerjaan
- Iuran BPJS TK & cap JP (Rp11.086.300, Mar 2026) — BPJS Ketenagakerjaan
- Iuran BPJS Kesehatan (cap Rp12 juta) — BPJS Kesehatan
- Permenaker 6/2016 (THR); Permenaker 16/2024 (UMP 2025)
- PER-11/PJ/2025 & Coretax — DJP
- UU No. 27/2022 (Pelindungan Data Pribadi)

> Dokumen pendukung: *Laporan Riset Fitur HRIS & HCM Prima Vision* (berisi benchmark kompetitor & sumber lengkap).

---

*— Akhir PRD v1.0 —*

