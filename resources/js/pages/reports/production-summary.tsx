import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { ReportChart } from '@/components/report-chart';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	judul: string;
	jenis: string;
	name: string;
	tahun: number;
	bulan: number;
	pilihan: number;
	rows: GenericRow[];
}

function cell(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function ProductionSummaryReport({
	aktif,
	judul,
	jenis,
	name,
	tahun,
	bulan,
	pilihan,
	rows,
}: Props) {
	const [period, setPeriod] = useState(`${tahun}-${String(bulan).padStart(2, '0')}`);
	const [mode, setMode] = useState(String(pilihan));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		router.post(
			appUrl(`c_dpr/report/${encodeURIComponent(jenis)}/${encodeURIComponent(name)}`),
			{
				show: 'Show',
				tahun: period,
				pilihan: Number(mode),
			},
		);
	};

	const chartData = rows.slice(0, 31).map((r) => ({
		label: cell(r.label),
		total: Number(r.total_value ?? 0),
	}));

	return (
		<AppSidebarLayout title={judul} aktif={aktif}>
			<Head title={judul} />

			<Card className="mb-4">
				<CardContent className="pt-4">
					<form onSubmit={handleSubmit} className="flex flex-wrap items-end gap-3">
						<Input
							type="month"
							className="w-auto"
							value={period}
							onChange={(e) => setPeriod(e.target.value)}
						/>
						<select
							className="h-9 rounded-md border bg-background px-3 text-sm"
							value={mode}
							onChange={(e) => setMode(e.target.value)}
						>
							<option value="0">Harian (Bulan Ini)</option>
							<option value="5">Tahunan (Per Bulan)</option>
							<option value="6">Per Customer</option>
						</select>
						<Button type="submit">Tampilkan</Button>
					</form>
				</CardContent>
			</Card>

			<div className="mb-4">
				<ReportChart
					title={judul}
					data={chartData}
					xKey="label"
					series={[{ dataKey: 'total', name, color: '#0284c7' }]}
				/>
			</div>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Periode / Label</th>
								<th className="px-3 py-2">Nilai ({name})</th>
								<th className="px-3 py-2">Total OK</th>
								<th className="px-3 py-2">Total NG</th>
								<th className="px-3 py-2">Total LT</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => (
								<tr key={i}>
									<td className="px-3 py-2">{cell(r.label)}</td>
									<td className="px-3 py-2 font-semibold">
										{cell(r.total_value)}
									</td>
									<td className="px-3 py-2">{cell(r.total_ok)}</td>
									<td className="px-3 py-2">{cell(r.total_ng)}</td>
									<td className="px-3 py-2">{cell(r.total_lt)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
