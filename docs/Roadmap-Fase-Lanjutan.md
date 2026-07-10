# Roadmap Fase Lanjutan — PrimaVision HRIS

> Disusun 2026-07-05. Status: **direncanakan, belum dikerjakan** (kecuali disebut). Belum ada commit untuk item di dokumen ini.
> Dokumen ini merangkum keputusan hasil diskusi + studi banding vs Mekari Talenta.

---

## 1. Versi Mobile (Android + iOS)

**Keputusan:**
- **Pendekatan: Capacitor (Ionic)** — membungkus React SPA yang sudah ada jadi native iOS+Android, 1 codebase, reuse ~95% kode.
- **Live Tracking background GPS: WAJIB** ada (must-have) → butuh plugin background-geolocation.
- **Distribusi: internal perusahaan** (bukan publik store dulu).

**Pilihan plugin:**
- Background geolocation: `@transistorsoft/capacitor-background-geolocation` (**berbayar, terbaik** — motion-detection, geofencing, hemat baterai) sebagai target; boleh mulai dari `@capacitor-community/background-geolocation` (gratis).
- Camera: `@capacitor/camera` · Geolocation: `@capacitor/geolocation` · Push: `@capacitor/push-notifications` (FCM+APNs) · Biometric login: `capacitor-native-biometric`/`@aparajita/capacitor-biometric-auth` · Secure token storage: `@aparajita/capacitor-secure-storage` (bukan localStorage).

**Pertimbangan penting / constraint:**
- **iOS distribusi internal ada jebakan** — tak ada sideload bebas. Jalur realistis: **TestFlight** (≤10.000 tester, build kedaluwarsa 90 hari) atau **Apple Business Manager + MDM** (custom app). Enterprise Program ($299/thn) syaratnya ketat (≥100 karyawan). **Butuh akun Apple Developer ($99/thn).**
- **Android** mudah: Play internal testing / APK-AAB langsung / MDM.
- **Baterai + UU PDP**: ping berbasis motion + geofence + interval 1–15 mnt (bukan tiap detik); pelacakan lokasi karyawan wajib **consent eksplisit + hanya saat jam kerja/clock-in aktif + bisa dimatikan**.
- **Info.plist iOS**: izin lokasi "Always" + background modes + usage description.

**Arsitektur Live Tracking:** event lokasi background → `POST /attendance/location-pings` (endpoint baru) → tabel `location_pings` (employee, lat/lng, akurasi, waktu, visit) → **dashboard Live Tracking (peta)** di web (reusable).

**Fase:**
1. Scaffold Capacitor + Camera/Geolocation/SecureStorage → absensi selfie+GPS native (foreground).
2. Background Geolocation + endpoint `location-pings` + dashboard Live Tracking + consent screen.
3. Push (FCM+APNs) + biometric login → rilis TestFlight (iOS) + Play internal (Android).

**Yang bisa dikerjakan tanpa hardware (sisi kode):** scaffold Capacitor, integrasi plugin, endpoint+tabel+dashboard, wiring FCM/APNs & biometric.
**Butuh mesin klien (Mac+Xcode / Android Studio + HP):** build binary, signing/provisioning, upload store, uji GPS background di lapangan.

---

## 2. Absensi Biometrik (Mesin Fingerprint + Selfie)

**Keputusan:**
- **Deployment: on-premise/LAN** — server Laravel satu jaringan dengan mesin → **pull langsung via TCP port 4370** (tanpa agen jembatan/cloud webhook).
- **Mesin: ZKTeco / Solution** — **Solution = OEM rebrand ZKTeco**, protokol sama, satu kode melayani keduanya.
- **Face ID: selfie sebagai bukti** (foto + GPS saat clock-in, **tanpa** pencocokan 1:1 / liveness). Verifikasi wajah 1:1 = fase opsional jauh.

**Fingerprint (pull SDK ZK):**
- Library PHP ZK (kandidat: `jmrashed/zkteco-laravel` / `coding-libs/zkteco-php`; butuh ekstensi PHP `sockets`).
- Sidik jari tetap di-enroll **di mesin**; PrimaVision **menarik log punch**, bukan scan jari.
- Tabel `biometric_devices` (nama, ip, port, brand [zkteco/solution/fingerspot], comm_password opsional, lokasi, tenant, last_synced_at) — FORCE RLS.
- Pemetaan `device_user_id (PIN) ↔ employee_id` (tabel `biometric_enrollments` atau kolom di employees).
- Command `php artisan attendance:sync-devices` → konek tiap mesin, `getAttendance()` sejak sync terakhir, map PIN→karyawan, dedup, **pasangkan punch jadi clock-in/out per hari** (reuse logika telat/lembur). Dijadwalkan cron / tombol "Sync sekarang".
- UI "Perangkat Absensi": daftar mesin, test koneksi, sync manual, kelola pemetaan PIN↔karyawan.
- Cadangan universal (mesin non-ZK): **import file** log CSV/.dat.
- ⚠️ Tes E2E final butuh mesin fisik di LAN; sisi kode + tes mock bisa dibuat lebih dulu.

**Selfie-proof (PWA/native):**
- `getUserMedia` ambil foto saat clock-in → kirim; kolom `selfie_path` + `latitude`/`longitude` di `attendance_records`; simpan foto (storage terenkripsi); **toggle per-tenant: selfie wajib/opsional**; tampilkan selfie di daftar absensi.
- Sekalian: **soft-geofence → approval** (clock-in luar radius → Pending → approval manajer) — menutup gap vs Talenta.
- **UU PDP**: template/foto biometrik = data sensitif → consent + enkripsi.

---

## 3. Peningkatan UI/UX (dari studi banding vs Talenta)

**Verdikt:** UI PrimaVision sudah modern & konsisten (28 halaman satu design system); navigasi setara/di depan Talenta. Gap = kedalaman & polish mikro.

**🟢 Quick wins:**
1. **Beresin topbar** — search (⌘K), tombol "Ringkas data"/AI, ➕, grid Aplikasi saat ini **kosmetik/tanpa handler** → wire atau sederhanakan/hapus.
2. **Sistem toast** global (sukses/gagal mutasi) — belum ada; feedback masih inline.
3. **Skeleton loader** — 0 skeleton saat ini; 9 halaman pakai teks "Memuat…".
4. **Dark mode** — token `.dark` sudah ada, footer sudah punya varian; **toggle belum ada**.
5. **Empty state** lebih baik (ikon + kalimat + aksi).

**🟡 Menengah:**
6. **Insight dashboard bernama** (Headcount / Attendance / Payroll) + grafik **tren-over-time** — gap visualisasi utama vs Talenta HR Analytics.
7. **Global search (⌘K)** fungsional.
8. **Tabel** dengan sort + filter kolom konsisten.

**🔴 Besar:** dashboard **widget personalisasi per-role**.

---

## 4. Gap Fitur vs Talenta (bets besar, untuk nanti)

- **e-Bupot / Coretax push** (1721-VI/VII/VIII/A1 tanpa export file) — gap kepatuhan terbesar. Minimal: format e-Bupot siap unggah Coretax.
- **Disbursement bank terintegrasi** (VA multi-bank + retry) via agregator pembayaran — bukan sekadar file.
- **EWA / Flex Benefit** (Earned Wage Access) — perlu partner pembiayaan; beda dari kasbon.
- **PPh21 DTP** (ditanggung pemerintah), **Salary Tax Simulator** (what-if, calon karyawan) — simulator ini sebenarnya quick win karena engine sudah ada.
- Modul: **Manpower Planning, Forms & Surveys, Projects & Tasks**.
- **Keunggulan PrimaVision** yang tak dimiliki Talenta: modul **Gudang Umum** (inventory + procurement). Reliabilitas absensi juga peluang (live attendance Talenta banyak dikeluhkan error).

---

## Item Biaya "Wajib" (di luar effort dev)
- Apple Developer account ($99/thn) — untuk iOS internal apa pun.
- Lisensi plugin background-geolocation (Transistor) — bila Live Tracking serius.
- (Opsional) Play Console ($25 sekali).
