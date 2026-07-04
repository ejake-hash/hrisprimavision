# M2 — Verifikasi Parameter Compliance Payroll (§6.9)

> Gate wajib sebelum menulis payroll engine (PRD §6, §6.9).
> Prinsip PRD: **semua nilai = parameter DB bertabel referensi + `effective_date`**, bukan konstanta kode.
> Tanggal verifikasi: 2026-07-04. Knowledge cutoff asisten: Jan 2026 → nilai spesifik pasca-cutoff ditandai **PERLU SUMBER**.

## Legenda status
- ✅ **CONFIRMED** — regulasi mapan & struktural, aman langsung di-seed.
- ⚠️ **PERLU SUMBER** — nilai spesifik-tahun / tabel besar; harus diambil dari PDF/regulasi resmi sebelum di-seed. Jangan fabrikasi.

---

## §6.9 — Enam item verifikasi

### 1. Tabel TER lengkap (44/40/41 lapisan)
**Status: ✅ RESOLVED — sumber & struktur terkonfirmasi (verifikasi 2026-07-04)**

- **TEMUAN PENTING:** PMK 168/2023 **tidak memuat** tabel bracket TER; ia mereferensikan
  "tarif efektif bulanan sebagaimana diatur dalam **Peraturan Pemerintah**" → tabel 44/40/41
  lapisan berada di **Lampiran PP 58/2023**. (Dikonfirmasi dari teks resmi PMK 168 di JDIH Kemenkeu.)
- Struktur kategori (CONFIRMED dari PTKP):
  - **TER A** → PTKP TK/0 (54jt), TK/1 & K/0 (58,5jt) → **44 lapisan**
  - **TER B** → PTKP TK/2 & K/1 (63jt), TK/3 & K/2 (67,5jt) → **40 lapisan**
  - **TER C** → PTKP K/3 (72jt) → **41 lapisan**
- Baris jangkar **cross-verified** vs sumber resmi DJP (deck sosialisasi hal.22 + contoh PMK 168):
  - TER A: 0% s.d. 5.400.000 · 0,25% s.d. 5.650.000 · 0,5% s.d. 5.950.000 · 0,75% s.d. 6.300.000 · 1% s.d. 6.750.000 … 13% @±30jt · 14% @±35jt · 18% @±50jt · 20% @60jt · batas atas **34%** > 1.400.000.000
  - TER B: 0% s.d. 6.200.000 · 0,25% s.d. 6.500.000 · 0,5% s.d. 6.850.000 · 0,75% s.d. 7.300.000 · 1% s.d. 9.200.000 …
  - TER C: 0% s.d. 6.600.000 · 0,25% s.d. 6.950.000 · 0,5% s.d. 7.350.000 · 0,75% s.d. 7.800.000 · 1% s.d. 8.850.000 …
- **TER Harian** (Pegawai Tidak Tetap): 0% s.d. 450rb/hari · 0,5% >450rb–2,5jt/hari · >2,5jt/hari → Ps.17 × 50% × bruto.
- **Aksi:** seed tabel `tax_ter_brackets` (`category` A/B/C, `income_from`, `income_to`, `rate`, `effective_date`) dari Lampiran PP 58/2023. ⚠️ **Sebelum production: diff baris-per-baris seed vs Lampiran PP 58/2023 resmi** (bracket tengah tidak boleh dari ingatan tanpa verifikasi).

### 2. Cap upah JP — Rp11.086.300 (per Mar 2026)
**Status: ✅ RESOLVED — dikonfirmasi resmi**

- Cap JP Mar 2026 = **Rp11.086.300** — dikonfirmasi dari akun & surat resmi BPJS Ketenagakerjaan
  (No. B/1226/022026, 25 Feb 2026). Rumus: cap 2025 × (1 + pertumbuhan PDB 2025) = 10.547.400 × ... = 11.086.372 → dibulatkan.
- Cap historis **Mar 2025 = Rp10.547.400** (untuk perhitungan periode lampau).
- Iuran JP tetap 3% (persh 2% / kary 1%); di atas cap → dasar iuran = cap.
- **Aksi:** seed 2 baris `bpjs_parameters` JP: `effective_date=2025-03-01` (cap 10.547.400) & `2026-03-01` (cap 11.086.300). Cap di-update tiap Maret.

### 3. Tarif efektif JKK pasca PP 49/2023 — 5 kelompok risiko
**Status: ✅ CONFIRMED (struktur), ⚠️ konfirmasi angka final**

- 5 kelompok risiko (PP 44/2015, dipertahankan PP 49/2023):
  | Kelompok | Tarif |
  |---|---|
  | I (sangat rendah) | 0,24% |
  | II (rendah) | 0,54% |
  | III (sedang) | 0,89% |
  | IV (tinggi) | 1,27% |
  | V (sangat tinggi) | 1,74% |
- Ditanggung **100% perusahaan**; kelompok dipilih per perusahaan/unit usaha (KBLI).
- **Aksi:** seed `bpjs_jkk_risk_classes`; konfirmasi tak ada perubahan tarif via PP 49/2023 (perubahan utamanya soal manfaat, bukan tarif iuran).

### 4. Tabel pesangon + faktor pengali PHK — PP 35/2021
**Status: ✅ CONFIRMED (formula UP/UPMK), ⚠️ tabel faktor pengali per-alasan**

- **UP (Uang Pesangon)** — by masa kerja, maks **9 bln** upah:
  <1th=1 · 1–<2=2 · 2–<3=3 · 3–<4=4 · 4–<5=5 · 5–<6=6 · 6–<7=7 · 7–<8=8 · ≥8=9.
- **UPMK (Uang Penghargaan Masa Kerja)** — maks **10 bln**:
  3–<6=2 · 6–<9=3 · 9–<12=4 · 12–<15=5 · 15–<18=6 · 18–<21=7 · 21–<24=8 · ≥24=10.
- **UPH (Uang Penggantian Hak)** = cuti belum diambil + biaya pulang + lainnya per PK/PP/PKB.
- **Faktor pengali per alasan PHK** (mis. efisiensi 0,5–1×UP, pensiun 1,75×UP, meninggal 2×UP, dst.) → tabel `severance_rules` dengan ~15 baris alasan. **Aksi:** ekstrak matriks lengkap Ps.40–57 PP 35/2021.

### 5. Spesifikasi teknis Coretax & PER-11/PJ/2025 (e-Bupot 1721-A1)
**Status: ⚠️ PERLU SUMBER (skema teknis)**

- 1721-A1 = bukti potong tahunan per karyawan; format ikut **PER-11/PJ/2025** (di luar cutoff).
- Coretax butuh skema impor massal (XML/CSV) + rekap SPT Masa PPh 21/26.
- **Aksi:** tunda ke sub-fase pelaporan (FR-PAY-5 / §6.4). **Bukan blocker** untuk payroll engine inti — hanya blocker untuk modul export pajak. Tandai sebagai dependency terpisah.

### 6. Nominal UMP/UMK terbaru per daerah
**Status: ✅ SEEDED (⚠️ audit final)**

- **UMP 2026 seluruh 38 provinsi** sudah di-seed (`MinimumWageSeeder`, `region_code` = kode BPS 2-digit, `effective_year=2026`). Sumber: kompilasi SK Gubernur Nov 2025 (pajakku/Kompas). Anchor tercek: DKI 5.729.876, Jabar 2.317.601.
- **Floor BPJS Kesehatan AKTIF**: karyawan → `company_branches.province_code` → UMP provinsi → dasar iuran Kesehatan di-*clamp* ke `[UMK, cap 12jt]`; flag `below_umk` di breakdown payslip. Diuji `PayrollBpjsFloorTest` (gaji 2jt di Jabar → iuran atas UMK 2.317.601).
- **⚠️ Audit final:** beberapa provinsi punya selisih antar-sumber & **Aceh 2026 masih pakai angka 2025** (belum ditetapkan saat seed). Verifikasi tiap nilai vs SK Gubernur resmi sebelum production. UMK kab/kota belum diisi (baru level provinsi).

---

## Parameter §6.1–6.8 yang CONFIRMED (aman di-seed sekarang)

| Parameter | Nilai | Status |
|---|---|---|
| BPJS JHT | 5,7% (persh 3,7% / kary 2%), tanpa cap | ✅ |
| BPJS JP | 3% (persh 2% / kary 1%), cap upah (lihat #2) | ✅ tarif / ⚠️ cap |
| BPJS JKM | 0,3%, 100% perusahaan | ✅ |
| BPJS Kesehatan | 5% (persh 4% / kary 1%), cap Rp12jt, floor UMK, +1%/anggota ke-6+ | ✅ |
| Total potongan kary BPJS TK | 3% (JHT 2% + JP 1%) | ✅ |
| PPh 21 progresif Ps.17 (UU HPP) | 5%≤60jt · 15% >60–250jt · 25% >250–500jt · 30% >500jt–5M · 35% >5M | ✅ |
| PTKP | TK/0=54jt; +kawin 4,5jt; +tanggungan(maks3) 4,5jt; K/3=72jt | ✅ |
| Biaya jabatan (pegawai tetap) | 5% × bruto, maks **Rp6.000.000/th** (Rp500.000/bln) — pengurang neto | ✅ |
| Biaya pensiun (penerima pensiun) | 5% × bruto, maks **Rp2.400.000/th** (Rp200.000/bln) | ✅ |
| Metode Desember (Masa Pajak Terakhir) | PKP setahun (neto − PTKP, dibulatkan ribuan ke bawah) × progresif Ps.17 − akumulasi PPh Jan–Nov | ✅ |
| THR | ≥12bln=1×upah; 1–<12bln pro-rata (mk/12×upah); bayar H-7; denda 5% telat | ✅ |
| Lembur (PP 35/2021) | upah/jam = 1/173×upah bulanan; hari kerja jam-1 ×1,5, jam-2+ ×2; maks 4j/hari 18j/mgg | ✅ |
| Kompensasi akhir PKWT | ≥12bln=1×upah, else pro-rata; PKWT maks 5th | ✅ |

---

## Kesimpulan gate §6.9

**Boleh mulai bangun schema + engine inti sekarang** dengan parameter CONFIRMED (§6.1–6.8, JKK, TER struktur). Yang **wajib diisi dari sumber resmi sebelum go-live** (bukan blocker schema, tapi blocker akurasi):

1. Baris tabel TER (#1) — **blocker perhitungan PPh Jan–Nov**
2. Angka cap JP Mar 2026 (#2) — **blocker perhitungan JP**
3. Matriks faktor pengali PHK (#4) — hanya untuk modul pesangon (F2, bukan MVP)
4. Coretax/PER-11 (#5) — modul export pajak (terpisah)
5. UMP/UMK 2026 (#6) — validasi & floor (bisa manual sementara)

**Desain DB harus memisahkan semua nilai ke tabel referензi ber-`effective_date`** sehingga #1 dan #2 bisa diisi belakangan tanpa ubah kode engine.
