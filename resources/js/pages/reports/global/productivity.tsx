import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { ReportChart } from '@/components/report-chart';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	tahun: number;
	bulan: number;
	monthly: GenericRow[];
	worstNett: GenericRow[];
	worstGross: GenericRow[];
}

function val(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function ProductivityReport({
	aktif,
	tahun,
	bulan,
	monthly,
	worstNett,
	worstGross,
}: Props) {
	const [period, setPeriod] = useState(`${tahun}-${String(bulan).padStart(2, '0')}`);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_report/productivity'), { show: 'Show', tahun: period });
	};

	const chartData = monthly.map((r) => ({
		label: `Bulan ${val(r.bulan)}`,
		nett: Number(r.nett_prod ?? r.nett ?? 0),
		gross: Number(r.gross_prod ?? r.gross ?? 0),
	}));

	return (
		<AppSidebarLayout
			title={`Productivity Report (${tahun}-${String(bulan).padStart(2, '0')})`}
			aktif={aktif}
		>
			<Head title="Productivity Report" />

			<form onSubmit={handleFilter} className="mb-4 flex items-center gap-2">
				<Input
					type="month"
					className="w-auto"
					value={period}
					onChange={(e) => setPeriod(e.target.value)}
				/>
				<Button type="submit">Tampilkan</Button>
			</form>

			<div className="mb-4">
				<ReportChart
					title={`Productivity Trend ${tahun}`}
					data={chartData}
					xKey="label"
					series={[
						{ dataKey: 'nett', name: 'Nett', color: '#0284c7' },
						{ dataKey: 'gross', name: 'Gross', color: '#16a34a' },
					]}
				/>
			</div>

			<div className="grid gap-4 md:grid-cols-2">
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Top Worst Nett CT</CardTitle>
					</CardHeader>
					<CardContent className="overflow-x-auto p-0">
						<table className="w-full text-left text-xs">
							<thead className="border-b bg-slate-100 text-slate-600 uppercase">
								<tr>
									<th className="px-2 py-2">Produk</th>
									<th className="px-2 py-2">CT Std</th>
									<th className="px-2 py-2">Avg Nett</th>
									<th className="px-2 py-2">Qty OK</th>
								</tr>
							</thead>
							<tbody className="divide-y">
								{worstNett.map((r, i) => (
									<tr key={i}>
										<td className="px-2 py-1.5">
											{val(r.kode_product)} - {val(r.nama_product)}
										</td>
										<td className="px-2 py-1.5">{val(r.ct_std)}</td>
										<td className="px-2 py-1.5 font-semibold">
											{val(r.avg_ct)}
										</td>
										<td className="px-2 py-1.5">{val(r.total_ok)}</td>
									</tr>
								))}
							</tbody>
						</table>
					</CardContent>
				</Card>

				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Top Worst Gross CT</CardTitle>
					</CardHeader>
					<CardContent className="overflow-x-auto p-0">
						<table className="w-full text-left text-xs">
							<thead className="border-b bg-slate-100 text-slate-600 uppercase">
								<tr>
									<th className="px-2 py-2">Produk</th>
									<th className="px-2 py-2">CT Std</th>
									<th className="px-2 py-2">Avg Gross</th>
									<th className="px-2 py-2">Qty OK</th>
								</tr>
							</thead>
							<tbody className="divide-y">
								{worstGross.map((r, i) => (
									<tr key={i}>
										<td className="px-2 py-1.5">
											{val(r.kode_product)} - {val(r.nama_product)}
										</td>
										<td className="px-2 py-1.5">{val(r.ct_std)}</td>
										<td className="px-2 py-1.5 font-semibold">
											{val(r.avg_ct)}
										</td>
										<td className="px-2 py-1.5">{val(r.total_ok)}</td>
									</tr>
								))}
							</tbody>
						</table>
					</CardContent>
				</Card>
			</div>
		</AppSidebarLayout>
	);
}
