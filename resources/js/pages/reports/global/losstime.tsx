import { Head, router } from '@inertiajs/react';
import { Copy, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { ReportChart } from '@/components/report-chart';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl, postJson } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface TargetRow {
	id: number;
	tahun: number;
	bulan: number;
	bagian: string;
	target_percent: string | number;
}

interface Props {
	aktif: string;
	tahun: number;
	bulan: number;
	rows: GenericRow[];
	targets: TargetRow[];
	monthStatus: {
		has_targets: boolean;
		has_previous_targets: boolean;
		can_copy: boolean;
		status: string;
	};
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function LosstimeReport({ aktif, tahun, bulan, rows, targets, monthStatus }: Props) {
	const [period, setPeriod] = useState(`${tahun}-${String(bulan).padStart(2, '0')}`);
	const [bagian, setBagian] = useState('');
	const [targetPercent, setTargetPercent] = useState('2.5');
	const [notice, setNotice] = useState<string | null>(null);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_report/losstime'), { show: 'Show', tahun: period });
	};

	const handleAddTarget = async (e: FormEvent) => {
		e.preventDefault();
		const res = await postJson<{ success: boolean; message?: string }>(
			'c_report/target_create',
			{
				tahun,
				bulan,
				bagian,
				target_percent: Number.parseFloat(targetPercent) || 0,
			},
		);
		if (res.data.success) {
			setBagian('');
			router.reload();
		} else {
			setNotice(res.data.message ?? 'Gagal menambah target.');
		}
	};

	const handleAutoCopy = async () => {
		const res = await postJson<{ success: boolean; message?: string }>(
			'c_report/target_auto_copy',
			{
				tahun,
				bulan,
			},
		);
		setNotice(res.data.message ?? null);
		if (res.data.success) {
			router.reload();
		}
	};

	const handleDeleteTarget = async (id: number) => {
		await postJson(`c_report/target_delete/${id}`, {});
		router.reload();
	};

	const chartData = rows.slice(0, 20).map((r) => ({
		label: fmt(r.nama),
		total_lt: Number(r.total_lt ?? 0),
	}));

	return (
		<AppSidebarLayout
			title={`Loss Time & Target (${tahun}-${String(bulan).padStart(2, '0')})`}
			aktif={aktif}
		>
			<Head title="Loss Time Report" />

			<form onSubmit={handleFilter} className="mb-4 flex items-center gap-2">
				<Input
					type="month"
					className="w-auto"
					value={period}
					onChange={(e) => setPeriod(e.target.value)}
				/>
				<Button type="submit" size="sm">
					Tampilkan
				</Button>
				{monthStatus.can_copy && (
					<Button
						type="button"
						size="sm"
						variant="secondary"
						onClick={() => void handleAutoCopy()}
					>
						<Copy className="mr-1 h-3.5 w-3.5" /> Salin Target Bulan Lalu
					</Button>
				)}
			</form>

			{notice && (
				<div className="mb-3 rounded border bg-amber-50 px-3 py-2 text-xs text-amber-900">
					{notice}
				</div>
			)}

			<div className="mb-4">
				<ReportChart
					title="Loss Time per Kategori (Jam)"
					data={chartData}
					xKey="label"
					series={[{ dataKey: 'total_lt', name: 'Jam', color: '#dc2626' }]}
				/>
			</div>

			<div className="grid gap-4 md:grid-cols-2">
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Rincian Loss Time</CardTitle>
					</CardHeader>
					<CardContent className="overflow-x-auto p-0">
						<table className="w-full text-left text-xs">
							<thead className="border-b bg-slate-100 text-slate-600 uppercase">
								<tr>
									<th className="px-3 py-2">Kategori</th>
									<th className="px-3 py-2">Nama</th>
									<th className="px-3 py-2">Total (Jam)</th>
								</tr>
							</thead>
							<tbody className="divide-y">
								{rows.map((r, i) => (
									<tr key={i}>
										<td className="px-3 py-1.5">{fmt(r.kategori)}</td>
										<td className="px-3 py-1.5">{fmt(r.nama)}</td>
										<td className="px-3 py-1.5 font-semibold">
											{fmt(r.total_lt)}
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</CardContent>
				</Card>

				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">
							Target Loss Time ({targets.length})
						</CardTitle>
					</CardHeader>
					<CardContent className="space-y-3">
						<form onSubmit={(e) => void handleAddTarget(e)} className="flex gap-2">
							<Input
								placeholder="Bagian (mis. Maintenance)"
								value={bagian}
								onChange={(e) => setBagian(e.target.value)}
								required
							/>
							<Input
								type="number"
								step="0.01"
								className="w-24"
								value={targetPercent}
								onChange={(e) => setTargetPercent(e.target.value)}
								required
							/>
							<Button type="submit" size="sm">
								<Plus className="h-4 w-4" />
							</Button>
						</form>

						<div className="divide-y text-xs">
							{targets.map((t) => (
								<div
									key={t.id}
									className="flex items-center justify-between py-1.5"
								>
									<span>
										{t.bagian} - <strong>{t.target_percent}%</strong>
									</span>
									<Button
										type="button"
										size="icon"
										variant="ghost"
										onClick={() => void handleDeleteTarget(t.id)}
									>
										<Trash2 className="h-3.5 w-3.5 text-red-500" />
									</Button>
								</div>
							))}
						</div>
					</CardContent>
				</Card>
			</div>
		</AppSidebarLayout>
	);
}
