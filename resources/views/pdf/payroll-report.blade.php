<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penggajian — {{ $period_label }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1f2937;
            margin: 0;
            padding: 18px;
        }
        .header {
            border-bottom: 2px solid #052e16;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .company-name {
            font-size: 15px;
            font-weight: bold;
            color: #052e16;
        }
        .title {
            font-size: 13px;
            font-weight: bold;
            margin-top: 4px;
        }
        .meta {
            margin-top: 4px;
            color: #4b5563;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #d1d5db;
            padding: 5px 6px;
            word-wrap: break-word;
        }
        th {
            background-color: #f3f4f6;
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
        .total-row {
            background-color: #f0fdf4;
            font-weight: bold;
        }
        .footer {
            font-size: 9px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            margin-top: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-name">{{ $app_name }}</div>
        <div class="title">LAPORAN REKAP PENGGAJIAN — {{ strtoupper($period_label) }}</div>
        <div class="meta">
            Status: <strong>{{ $status_heading }}</strong>
            @if ($batch_code)
                | Kode Batch: <strong>{{ $batch_code }}</strong>
            @endif
            | Jumlah Karyawan: <strong>{{ $employee_count }} orang</strong>
        </div>
    </div>

    @if ($rows->isEmpty())
        <p>Tidak ada data penggajian untuk periode dan filter status yang dipilih.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th>Kode</th>
                    <th>Nama Karyawan</th>
                    <th>Jabatan</th>
                    <th class="text-center">Alpa</th>
                    <th class="text-right">Gaji Kotor</th>
                    <th class="text-right">Total Potongan</th>
                    <th class="text-right">Gaji Bersih</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $index => $row)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td>{{ $row->employee_code }}</td>
                        <td>{{ $row->employee_name }}</td>
                        <td>{{ $row->position_name }}</td>
                        <td class="text-center">{{ $row->absent_days }}</td>
                        <td class="text-right">{{ \App\Support\MoneyFormatter::format($row->gross_salary) }}</td>
                        <td class="text-right">{{ \App\Support\MoneyFormatter::format($row->total_deduction) }}</td>
                        <td class="text-right">{{ \App\Support\MoneyFormatter::format($row->net_salary) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="5" class="text-right">TOTAL ({{ $employee_count }} Karyawan)</td>
                    <td class="text-right">{{ \App\Support\MoneyFormatter::format($total_gross) }}</td>
                    <td class="text-right">{{ \App\Support\MoneyFormatter::format($total_deduction) }}</td>
                    <td class="text-right">{{ \App\Support\MoneyFormatter::format($total_net) }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer">
        Dicetak dari {{ $app_name }} pada {{ $printed_at }} WIB. Data berasal dari snapshot penggajian.
    </div>
</body>
</html>
