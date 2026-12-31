<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji — {{ $slip_number }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            margin: 0;
            padding: 20px;
        }
        .header {
            border-bottom: 2px solid #b91c1c;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #b91c1c;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            text-align: right;
            color: #111827;
        }
        .banner {
            padding: 6px 10px;
            margin-bottom: 14px;
            font-weight: bold;
            font-size: 11px;
            border-radius: 4px;
        }
        .banner-draft {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
        }
        .banner-approved {
            background-color: #dbeafe;
            color: #1e40af;
            border: 1px solid #3b82f6;
        }
        .banner-paid {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #22c55e;
        }
        .info-table, .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .info-table td {
            padding: 4px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }
        .info-label {
            width: 18%;
            color: #4b5563;
        }
        .info-value {
            width: 32%;
            font-weight: bold;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            background-color: #f3f4f6;
            padding: 6px 8px;
            border-left: 3px solid #b91c1c;
            margin-bottom: 6px;
        }
        .data-table th, .data-table td {
            border: 1px solid #d1d5db;
            padding: 6px 8px;
            word-wrap: break-word;
        }
        .data-table th {
            background-color: #f9fafb;
            text-align: left;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
            white-space: nowrap;
        }
        .text-center {
            text-align: center;
        }
        .data-table th.text-right {
            text-align: right;
        }
        .data-table th.text-center {
            text-align: center;
        }
        .total-row {
            background-color: #f3f4f6;
            font-weight: bold;
        }
        .net-box {
            border: 2px solid #b91c1c;
            background-color: #fef2f2;
            padding: 10px 12px;
            margin-top: 8px;
            margin-bottom: 14px;
        }
        .net-table {
            width: 100%;
            border-collapse: collapse;
        }
        .net-label {
            font-size: 13px;
            font-weight: bold;
            color: #991b1b;
        }
        .net-amount {
            font-size: 15px;
            font-weight: bold;
            color: #991b1b;
            text-align: right;
            white-space: nowrap;
        }
        .notes-box {
            border: 1px solid #e5e7eb;
            padding: 8px 10px;
            margin-bottom: 14px;
            background-color: #fafafa;
            word-wrap: break-word;
        }
        .footer {
            font-size: 9px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            margin-top: 16px;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <div class="company-name">{{ $app_name }}</div>
                    <div>Periode: {{ $period_label }}</div>
                </td>
                <td class="doc-title">
                    SLIP GAJI KARYAWAN<br>
                    <span style="font-size: 10px; font-weight: normal; color: #4b5563;">No: {{ $slip_number }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="banner banner-{{ $status_code }}">
        Status Slip: {{ $status_banner }}
    </div>

    <table class="info-table">
        <tr>
            <td class="info-label">Kode Karyawan</td>
            <td class="info-value">{{ $employee_code }}</td>
            <td class="info-label">Kode Batch</td>
            <td class="info-value">{{ $batch_code }}</td>
        </tr>
        <tr>
            <td class="info-label">Nama Karyawan</td>
            <td class="info-value">{{ $employee_name }}</td>
            <td class="info-label">Periode</td>
            <td class="info-value">{{ $period_label }}</td>
        </tr>
        <tr>
            <td class="info-label">Jabatan</td>
            <td class="info-value">{{ $position_name }}</td>
            <td class="info-label">Tanggal Bayar</td>
            <td class="info-value">{{ $payment_date_label }}</td>
        </tr>
    </table>

    <div class="section-title">Rekap Kehadiran (Snapshot)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center">Hari Kerja</th>
                <th class="text-center">Hadir</th>
                <th class="text-center">Izin</th>
                <th class="text-center">Sakit</th>
                <th class="text-center">Alpa</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">{{ $working_days }} hari</td>
                <td class="text-center">{{ $present_days }} hari</td>
                <td class="text-center">{{ $permission_days }} hari</td>
                <td class="text-center">{{ $sick_days }} hari</td>
                <td class="text-center">{{ $absent_days }} hari</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Rincian Pendapatan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Gaji Pokok</td>
                <td class="text-right">{{ $basic_salary }}</td>
            </tr>
            <tr>
                <td>Tunjangan Jabatan</td>
                <td class="text-right">{{ $position_allowance }}</td>
            </tr>
            <tr>
                <td>Bonus</td>
                <td class="text-right">{{ $bonus }}</td>
            </tr>
            <tr class="total-row">
                <td>Total Pendapatan (Gaji Kotor)</td>
                <td class="text-right">{{ $gross_salary }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Rincian Potongan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Komponen</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Potongan Alpa ({{ $absent_days }} hari &times; {{ $absence_deduction_per_day }})</td>
                <td class="text-right">{{ $absence_deduction }}</td>
            </tr>
            <tr>
                <td>
                    Potongan Tambahan
                    @if (! empty($other_deduction_notes))
                        <br><span style="font-size: 10px; color: #4b5563;">Keterangan: {{ $other_deduction_notes }}</span>
                    @endif
                </td>
                <td class="text-right">{{ $other_deduction }}</td>
            </tr>
            <tr class="total-row">
                <td>Total Potongan</td>
                <td class="text-right">{{ $total_deduction }}</td>
            </tr>
        </tbody>
    </table>

    <div class="net-box">
        <table class="net-table">
            <tr>
                <td class="net-label">GAJI BERSIH DITERIMA</td>
                <td class="net-amount">{{ $net_salary }}</td>
            </tr>
        </table>
    </div>

    @if (! empty($notes))
        <div class="notes-box">
            <strong>Catatan Slip:</strong><br>
            {{ $notes }}
        </div>
    @endif

    <div class="footer">
        Dicetak dari {{ $app_name }} pada {{ $printed_at }} WIB. Dokumen ini dibuat dari data snapshot penggajian dan bukan bukti transfer bank.
    </div>
</body>
</html>
