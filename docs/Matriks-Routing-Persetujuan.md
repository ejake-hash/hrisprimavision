# Matriks Routing Persetujuan — Prima Vision (Konteks Rumah Sakit)

**Dokumen keputusan** untuk mengisi tabel `approval_flows` di PRD (§5.4, §9.8).
**Versi:** 1.0 · **Tanggal:** 4 Juli 2026 · **Konteks:** RS dengan jenjang Pelaksana → Kepala Unit → Kepala Bagian → Kepala Bidang → Direksi.

> Matriks ini menentukan **siapa yang menyetujui apa**, sampai jenjang mana, dan dalam kondisi apa alur naik (eskalasi) atau berhenti. Nominal & tier bersifat konfigurabel per tenant; nilai di bawah adalah *default* yang disarankan.

---

## 1. Prinsip Routing

1. **Naik dari atasan langsung.** Pengajuan selalu mulai dari pengaju → atasan langsung, lalu naik jenjang hingga *approver akhir* sesuai jenis & bobot pengajuan.
2. **Bobot menentukan ketinggian.** Makin besar dampak (durasi cuti, nominal uang, dampak organisasi), makin tinggi jenjang approver akhir.
3. **Berhenti di approver akhir.** Setelah approver akhir menyetujui, pengajuan selesai — tidak naik lagi.
4. **HR/SDM = verifikator, bukan pemutus** (kecuali hal kepegawaian tertentu). HR memvalidasi administrasi & memposting dampak ke payroll/attendance.
5. **Parameter-driven.** Semua tier, SLA, dan jenjang disimpan sebagai data (`approval_flows`), bukan hardcode.

### Legenda Jenjang
| Kode | Jenjang |
|---|---|
| P | Pelaksana (pengaju) |
| KU | Kepala Unit *(jika ada)* |
| KBg | Kepala Bagian |
| KBd | Kepala Bidang |
| DIR | Direksi |
| HR | HRD/SDM (verifikator/pencatat) |

---

## 2. Matriks Utama — Cuti & Izin

| Jenis pengajuan | Tier / Syarat | Alur (urut) | Approver akhir | SLA/langkah | Catatan |
|---|---|---|---|---|---|
| Izin datang telat / pulang cepat / izin keluar | — | P → KU | **KU** | 1×24 jam | Info ke HR untuk potongan bila berlaku. |
| Cuti tahunan | 1–2 hari | P → KU | **KU** | 1×24 jam | Cek saldo otomatis. |
| Cuti tahunan | 3–6 hari | P → KU → KBg | **KBg** | 1×24 jam | Cek jadwal shift/pengganti. |
| Cuti tahunan / cuti besar | > 6 hari | P → KU → KBg → KBd | **KBd** | 2×24 jam | Dampak ketenagaan besar. |
| Cuti sakit | ≤ 2 hari | P → KU | **KU** | 1×24 jam | Wajib surat dokter jika > 2 hari. |
| Cuti sakit | > 2 hari | P → KU → KBg | **KBg** | 1×24 jam | Lampiran surat dokter wajib. |
| Cuti alasan penting (menikah, keluarga wafat, dll) | — | P → KU → KBg | **KBg** | 1×24 jam | Sesuai UU/PP. |
| Cuti melahirkan | — | P → KU → KBg → KBd | **KBd** | 2×24 jam | Catat HR; hak normatif. |
| Cuti di luar tanggungan (unpaid, panjang) | — | P → KU → KBg → KBd → DIR | **DIR** | 2×24 jam | Berdampak kontrak & payroll. |

---

## 3. Matriks Utama — Waktu Kerja

| Jenis pengajuan | Tier / Syarat | Alur (urut) | Approver akhir | SLA/langkah | Catatan |
|---|---|---|---|---|---|
| Lembur | ≤ 3 jam/hari | P → KU | **KU** | 1×24 jam | Hitung 1/173 (PP 35/2021). |
| Lembur | > 3 jam/hari, > 18 jam/minggu, atau hari libur | P → KU → KBg | **KBg** | 1×24 jam | Perlu justifikasi beban kerja. |
| Tukar / ubah shift | — | P → KU | **KU** | 1×24 jam | Validasi tidak bentrok roster. |
| Koreksi absensi (lupa clock-in/out) | — | P → KU → HR | **KU** (HR posting) | 1×24 jam | HR memvalidasi & posting ke timesheet. |
| Penugasan lembur massal / tambahan shift unit | — | KU → KBg → KBd | **KBd** | 2×24 jam | Terkait biaya SDM. |

---

## 4. Matriks Utama — Keuangan (Reimburse, Kasbon, Dinas)

Berbasis **tier nominal** (selaras wewenang di PRD).

| Jenis pengajuan | Tier nominal | Alur (urut) | Approver akhir | SLA/langkah |
|---|---|---|---|---|
| Reimbursement | ≤ Rp 500.000 | P → KU | **KU** | 2×24 jam |
| Reimbursement | > Rp 500rb – Rp 3.000.000 | P → KU → KBg | **KBg** | 2×24 jam |
| Reimbursement | > Rp 3.000.000 – Rp 10.000.000 | P → KU → KBg → KBd | **KBd** | 2×24 jam |
| Reimbursement | > Rp 10.000.000 | P → KU → KBg → KBd → DIR | **DIR** | 3×24 jam |
| Kasbon / cash advance | ≤ Rp 2.000.000 | P → KU → KBg | **KBg** (HR posting) | 2×24 jam |
| Kasbon / cash advance | > Rp 2.000.000 | P → KU → KBg → KBd | **KBd** | 2×24 jam |
| Perjalanan dinas / diklat berbiaya | mengikuti tier reimburse di atas | (sama) | (sama) | 2×24 jam |

*Opsional:* auto-approve untuk reimburse < Rp 100.000 (kebijakan tenant), tetap dicatat di audit.

---

## 5. Matriks Utama — SDM & Organisasi

| Jenis pengajuan | Tier / Syarat | Alur (urut) | Approver akhir | SLA/langkah | Catatan |
|---|---|---|---|---|---|
| Mutasi/rotasi dalam satu bagian | — | KU → KBg | **KBg** | 2×24 jam | — |
| Mutasi antar-bagian | — | KU → KBg → KBd | **KBd** | 2×24 jam | — |
| Mutasi antar-bidang | — | KBg → KBd → DIR | **DIR** | 3×24 jam | — |
| Rekrutmen / penambahan SDM | — | KU → KBg → KBd → DIR | **DIR** | 3×24 jam | Terkait anggaran. |
| Promosi / kenaikan jabatan | — | KBg → KBd → DIR | **DIR** | 3×24 jam | Rekomendasi berjenjang. |
| Pengunduran diri (resign) | — | P → KU → KBg → KBd → DIR | **DIR** | 3×24 jam | HR proses offboarding & kompensasi. |
| PHK / pemberhentian | — | KBg → KBd → DIR (+ HR/Legal) | **DIR** | sesuai kasus | Melibatkan hukum. |

---

## 6. Aturan Khusus (Wajib Diimplementasikan)

### 6.1 Skip level dinamis ("Kepala Unit jika ada")
- Jika unit **tidak memiliki Kepala Unit**, langkah **KU dilewati** → approver pertama = **KBg**.
- Jika struktur **tidak memiliki Kepala Bidang**, langkah **KBd dilewati** → naik langsung ke **DIR**.
- Engine harus membangun rantai **berdasarkan struktur organisasi aktual pengaju** (dari tabel `departments`/`positions`/`employees.manager_id`), bukan urutan statis 5 langkah.

### 6.2 Larangan self-approval
- Atasan **tidak boleh menyetujui pengajuannya sendiri**. Jika pengaju adalah KU, langkah pertama = KBg; dst. Rantai dimulai dari **atasan langsung pengaju**, bukan dari pengaju.

### 6.3 Delegasi saat approver berhalangan
- Jika approver sedang **cuti/berhalangan**, wewenang otomatis dialihkan ke **Plt/pejabat pengganti** yang ditunjuk (field delegasi pada `users`/`employees`).
- Delegasi berlaku hanya selama periode berhalangan; dicatat di audit ("disetujui oleh X sebagai Plt Y").
- Jika **tidak ada Plt** dan SLA terlampaui → **auto-eskalasi** ke jenjang di atasnya.

### 6.4 SLA & auto-eskalasi
- Default SLA per langkah: **1×24 jam kerja** (cuti/izin/lembur), **2×24 jam** (keuangan/SDM). Konfigurabel.
- Alur: mendekati SLA → **reminder**; melewati SLA → **eskalasi otomatis** ke atasan approver + notifikasi HR.

### 6.5 Darurat (medis/operasional)
- Untuk kondisi mendesak (mis. izin mendadak saat jaga), diperbolehkan **persetujuan lisan** lalu **input retroaktif** dengan konfirmasi KU dalam 1×24 jam. Ditandai `is_backdated` untuk audit.

### 6.6 Peran HR/SDM
- HR **memverifikasi kelengkapan** (lampiran, saldo, kepatuhan) dan **memposting dampak** ke payroll/attendance. HR bukan pemutus kecuali untuk urusan kepegawaian yang ditetapkan.

---

## 7. Contoh Alur

**Contoh A — Cuti tahunan 2 hari, Perawat Pelaksana (unit punya Kepala Unit):**
Pengaju → **KU (final)**. Berhenti di Kepala Unit. HR posting saldo.

**Contoh B — Reimburse Rp 8,4 juta, unit tanpa Kepala Unit:**
Pengaju → KBg → **KBd (final)**. Langkah KU dilewati karena unit tak punya Kepala Unit.

**Contoh C — Cuti panjang 30 hari (di luar tanggungan):**
Pengaju → KU → KBg → KBd → **DIR (final)**. HR memproses dampak kontrak & payroll.

---

## 8. Mapping ke `approval_flows` (skema PRD §9.8)

Contoh definisi (JSON `steps`) untuk **reimbursement berbasis tier**:

```json
{
  "module": "reimbursement",
  "match": { "field": "amount" },
  "tiers": [
    { "max": 500000,   "steps": ["unit_head"] },
    { "max": 3000000,  "steps": ["unit_head", "section_head"] },
    { "max": 10000000, "steps": ["unit_head", "section_head", "division_head"] },
    { "max": null,     "steps": ["unit_head", "section_head", "division_head", "director"] }
  ],
  "rules": {
    "skip_if_role_absent": ["unit_head", "division_head"],
    "start_from_requester_manager": true,
    "prevent_self_approval": true,
    "delegate_when_on_leave": true,
    "sla_hours_per_step": 48,
    "escalate_on_sla_breach": true
  }
}
```

Contoh untuk **cuti tahunan berbasis durasi**:

```json
{
  "module": "leave",
  "leave_type": "annual",
  "match": { "field": "days" },
  "tiers": [
    { "max": 2,   "steps": ["unit_head"] },
    { "max": 6,   "steps": ["unit_head", "section_head"] },
    { "max": null,"steps": ["unit_head", "section_head", "division_head"] }
  ],
  "rules": { "skip_if_role_absent": ["unit_head"], "prevent_self_approval": true, "sla_hours_per_step": 24 }
}
```

**Catatan implementasi:** role pada `steps` (`unit_head`, `section_head`, `division_head`, `director`) di-*resolve* ke orang nyata saat runtime dengan menelusuri struktur organisasi pengaju (atasan langsung ke atas), menerapkan skip-level & delegasi sesuai §6.

---

## 9. Ringkasan Approver Akhir (cheat sheet)

| Kategori | Berhenti di KU | Berhenti di KBg | Berhenti di KBd | Naik ke DIR |
|---|---|---|---|---|
| Cuti/izin | Izin harian, cuti ≤2 hr, sakit ≤2 hr, tukar shift | Cuti 3–6 hr, sakit >2 hr, alasan penting | Cuti >6 hr, melahirkan | Cuti unpaid panjang |
| Lembur | ≤3 jam | >batas/hari libur | Lembur massal unit | — |
| Keuangan | ≤Rp500rb | ≤Rp3jt, kasbon ≤Rp2jt | ≤Rp10jt, kasbon besar | >Rp10jt |
| SDM | — | Mutasi dlm bagian | Mutasi antar-bagian | Rekrutmen, promosi, resign, PHK, mutasi antar-bidang |

> Nilai tier & SLA adalah default; sesuaikan dengan SK/kebijakan RS sebelum go-live.
