<x-filament-panels::page>
    @php
        $report = $this->getReportData();
    @endphp

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Periode Bulan</label>
            <select wire:model.live="period" class="fi-input block w-full rounded-lg border-gray-300 bg-white px-3 py-2 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                @foreach ($this->getPeriodOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Filter Status</label>
            <select wire:model.live="status" class="fi-input block w-full rounded-lg border-gray-300 bg-white px-3 py-2 text-sm shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                @foreach ($this->getStatusOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mt-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 pb-3 dark:border-gray-700">
            <div>
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                    Rekap Penggajian — {{ $report['period_label'] }}
                </h2>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Status: <strong>{{ $report['status_heading'] }}</strong>
                    @if ($report['batch_code'])
                        &middot; Kode Batch: <strong>{{ $report['batch_code'] }}</strong>
                    @endif
                </p>
            </div>
            <div class="text-right text-sm">
                <span class="text-gray-500 dark:text-gray-400">Total Gaji Bersih:</span>
                <span class="ml-1 text-base font-bold text-gray-950 dark:text-white">
                    {{ \App\Support\MoneyFormatter::format($report['total_net']) }}
                </span>
            </div>
        </div>

        @if ($report['rows']->isEmpty())
            <div class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                Belum ada batch penggajian untuk periode {{ $report['period_label'] }} dengan filter status terpilih.
            </div>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-800">
                        <tr>
                            <th class="px-3 py-2 font-medium">Kode</th>
                            <th class="px-3 py-2 font-medium">Nama Karyawan</th>
                            <th class="px-3 py-2 font-medium">Jabatan</th>
                            <th class="px-3 py-2 text-center font-medium">Alpa</th>
                            <th class="px-3 py-2 text-right font-medium">Gaji Kotor</th>
                            <th class="px-3 py-2 text-right font-medium">Total Potongan</th>
                            <th class="px-3 py-2 text-right font-medium">Gaji Bersih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($report['rows'] as $row)
                            <tr>
                                <td class="px-3 py-2">{{ $row->employee_code }}</td>
                                <td class="px-3 py-2 font-medium">{{ $row->employee_name }}</td>
                                <td class="px-3 py-2">{{ $row->position_name }}</td>
                                <td class="px-3 py-2 text-center">{{ $row->absent_days }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\MoneyFormatter::format($row->gross_salary) }}</td>
                                <td class="px-3 py-2 text-right">{{ \App\Support\MoneyFormatter::format($row->total_deduction) }}</td>
                                <td class="px-3 py-2 text-right font-semibold">{{ \App\Support\MoneyFormatter::format($row->net_salary) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold dark:bg-gray-800">
                        <tr>
                            <td colspan="4" class="px-3 py-2 text-right">TOTAL ({{ $report['employee_count'] }} Karyawan)</td>
                            <td class="px-3 py-2 text-right">{{ \App\Support\MoneyFormatter::format($report['total_gross']) }}</td>
                            <td class="px-3 py-2 text-right">{{ \App\Support\MoneyFormatter::format($report['total_deduction']) }}</td>
                            <td class="px-3 py-2 text-right">{{ \App\Support\MoneyFormatter::format($report['total_net']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>
