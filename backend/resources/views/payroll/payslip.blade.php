<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 11px; color: #1a1a1a; margin: 0; }
        .wrap { padding: 24px 28px; }
        .head { border-bottom: 2px solid #1e3a5f; padding-bottom: 8px; margin-bottom: 14px; }
        .company { font-size: 16px; font-weight: bold; color: #1e3a5f; }
        .doc-title { font-size: 13px; font-weight: bold; margin-top: 2px; }
        .muted { color: #666; }
        table { width: 100%; border-collapse: collapse; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta .label { color: #666; width: 130px; }
        .cols { margin-top: 12px; }
        .cols td { vertical-align: top; width: 50%; padding: 0 6px; }
        .section-title { background: #1e3a5f; color: #fff; padding: 4px 8px; font-weight: bold; font-size: 11px; }
        .lines { margin-top: 0; }
        .lines td { padding: 4px 8px; border-bottom: 1px solid #eee; }
        .lines td.amt { text-align: right; white-space: nowrap; }
        .subtotal td { font-weight: bold; border-top: 1px solid #ccc; padding: 5px 8px; }
        .net { margin-top: 14px; background: #eef3f8; border: 1px solid #cddbe8; padding: 8px 10px; }
        .net .amt { text-align: right; font-size: 15px; font-weight: bold; color: #1e3a5f; }
        .foot { margin-top: 18px; font-size: 9px; color: #888; border-top: 1px solid #eee; padding-top: 6px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="head">
        <div class="company">{{ $company }}</div>
        <div class="doc-title">Slip Gaji — {{ $periodLabel }}</div>
    </div>

    <table class="meta">
        <tr>
            <td class="label">Nama Karyawan</td><td>: {{ $employee->full_name }}</td>
            <td class="label">Status PTKP</td><td>: {{ $payslip->ptkp_status ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">NIP</td><td>: {{ $employee->employee_number }}</td>
            <td class="label">Kategori TER</td><td>: {{ $payslip->ter_category ?? '-' }}</td>
        </tr>
    </table>

    <table class="cols">
        <tr>
            <td>
                <div class="section-title">PENGHASILAN</div>
                <table class="lines">
                    @foreach ($earnings as $line)
                        <tr><td>{{ $line->name }}</td><td class="amt">{{ number_format($line->amount, 0, ',', '.') }}</td></tr>
                    @endforeach
                    <tr class="subtotal"><td>Total Penghasilan (Bruto Kas)</td><td class="amt">{{ number_format($payslip->gross, 0, ',', '.') }}</td></tr>
                </table>
            </td>
            <td>
                <div class="section-title">POTONGAN</div>
                <table class="lines">
                    @forelse ($deductions as $line)
                        <tr><td>{{ $line->name }}</td><td class="amt">{{ number_format($line->amount, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td class="muted">—</td><td class="amt">0</td></tr>
                    @endforelse
                    <tr class="subtotal"><td>Total Potongan</td><td class="amt">{{ number_format($totalDeductions, 0, ',', '.') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="net">
        <tr>
            <td><strong>PENGHASILAN BERSIH (Take Home Pay)</strong></td>
            <td class="amt">Rp {{ number_format($payslip->net, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="foot">
        Rincian iuran BPJS (perusahaan): Rp {{ number_format($payslip->bpjs_company, 0, ',', '.') }} ·
        PPh 21: Rp {{ number_format($payslip->pph21, 0, ',', '.') }} ·
        Dokumen dihasilkan otomatis oleh {{ config('app.name') }} pada {{ $generatedAt }}.
    </div>
</div>
</body>
</html>
