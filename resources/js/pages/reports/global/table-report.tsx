import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { ReportChart } from '@/components/report-chart';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface ExtraSection {
	label: string;
	rows: GenericRow[];
}

interface Props {
	aktif: string;
	title: string;
	filterUrl?: string;
	filterMode?: 'month' | 'year' | 'range';
	tahun: number;
	bulan: number;
	dari?: string;
	sampai?: string;
	chartKey?: string;
	chartLabelKey?: string;
	rows: GenericRow[];
	extraSections?: ExtraSection[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

function DynamicTable({ rows }: { rows: GenericRow[] }) {
	if (rows.length === 0) {
		return (
			<div className="p-6 text-center text-xs text-slate-500">
				Belum ada data untuk periode ini.
			</div>
		);
	}
	const cols = Object.keys(rows[0]);

	return (
		<div className="overflow-x-auto">
			<table className="w-full text-left text-xs">
				<thead className="border-b bg-slate-100 text-slate-600 uppercase">
					<tr>
						{cols.map((col) => (
							<th key={col} className="px-2.5 py-2 whitespace-nowrap">
								{col.replace(/_/g, ' ')}
							</th>
						))}
					</tr>
				</thead>
				<tbody className="divide-y">
					{rows.map((row, idx) => (
						<tr key={idx} className="hover:bg-slate-50">
							{cols.map((col) => (
								<td key={col} className="px-2.5 py-1.5 whitespace-nowrap">
									{fmt(row[col])}
								</td>
							))}
						</tr>
					))}
				</tbody>
			</table>
		</div>
	);
}

export default function GlobalTableReport({
	aktif,
	title,
	filterUrl,
	filterMode,
	tahun,
	bulan,
	dari,
	sampai,
	chartKey,
	chartLabelKey,
	rows,
	extraSections = [],
}: Props) {
	const [period, setPeriod] = useState(`${tahun}-${String(bulan).padStart(2, '0')}`);
	const [yearOnly, setYearOnly] = useState(String(tahun));
	const [fromDate, setFromDate] = useState(dari ?? new Date().toISOString().slice(0, 10));
	const [toDate, setToDate] = useState(sampai ?? new Date().toISOString().slice(0, 10));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		if (!filterUrl) {
			return;
		}
		if (filterMode === 'range') {
			router.post(appUrl(filterUrl), {
				show: 'Show',
				tanggal_dari: fromDate,
				tanggal_sampai: toDate,
			});
		} else if (filterMode === 'year') {
			router.post(appUrl(filterUrl), { show: 'Show', tahun: yearOnly });
		} else {
			router.post(appUrl(filterUrl), { show: 'Show', tahun: period });
		}
	};

	const chartData =
		chartKey && chartLabelKey
			? rows.slice(0, 30).map((r) => ({
					label: fmt(r[chartLabelKey]),
					value: Number(r[chartKey] ?? 0),
				}))
			: [];

	return (
		<AppSidebarLayout title={title} aktif={aktif}>
			<Head title={title} />

			{filterUrl && filterMode && (
				<form onSubmit={handleSubmit} className="mb-4 flex flex-wrap items-center gap-2">
					{filterMode === 'month' && (
						<Input
							type="month"
							className="w-auto"
							value={period}
							onChange={(e) => setPeriod(e.target.value)}
						/>
					)}
					{filterMode === 'year' && (
						<Input
							type="number"
							className="w-28"
							value={yearOnly}
							onChange={(e) => setYearOnly(e.target.value)}
						/>
					)}
					{filterMode === 'range' && (
						<>
							<Input
								type="date"
								className="w-auto"
								value={fromDate}
								onChange={(e) => setFromDate(e.target.value)}
							/>
							<Input
								type="date"
								className="w-auto"
								value={toDate}
								onChange={(e) => setToDate(e.target.value)}
							/>
						</>
					)}
					<Button type="submit" size="sm">
						Tampilkan
					</Button>
				</form>
			)}

			{chartData.length > 0 && chartKey && (
				<div className="mb-4">
					<ReportChart
						title={title}
						data={chartData}
						xKey="label"
						series={[
							{
								dataKey: 'value',
								name: chartKey.replace(/_/g, ' '),
								color: '#0284c7',
							},
						]}
					/>
				</div>
			)}

			<Card className="mb-4">
				<CardContent className="p-0">
					<DynamicTable rows={rows} />
				</CardContent>
			</Card>

			{extraSections.map((sec) => (
				<Card key={sec.label} className="mb-4">
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">{sec.label}</CardTitle>
					</CardHeader>
					<CardContent className="p-0">
						<DynamicTable rows={sec.rows} />
					</CardContent>
				</Card>
			))}
		</AppSidebarLayout>
	);
}
