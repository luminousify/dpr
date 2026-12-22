import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	tahun: number;
	bulan: number;
	rekap: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function MachineUsePage({ aktif, tahun, bulan, rekap }: Props) {
	const [period, setPeriod] = useState(`${tahun}-${String(bulan).padStart(2, '0')}`);

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_machine/machine_use'), { show: 'Show', tahun: period });
	};

	return (
		<AppSidebarLayout
			title={`Rekap Pemakaian Mesin (${tahun}-${String(bulan).padStart(2, '0')})`}
			aktif={aktif}
		>
			<Head title="Machine Use" />

			<form onSubmit={handleSubmit} className="mb-4 flex items-center gap-2">
				<Input
					type="month"
					className="w-auto"
					value={period}
					onChange={(e) => setPeriod(e.target.value)}
				/>
				<Button type="submit" size="sm">
					Tampilkan
				</Button>
			</form>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Tanggal</th>
								<th className="px-3 py-2">Shift</th>
								<th className="px-3 py-2">Line</th>
								<th className="px-3 py-2">Running</th>
								<th className="px-3 py-2">Idle</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rekap.map((r, i) => (
								<tr key={i}>
									<td className="px-3 py-1.5">{fmt(r.tanggal)}</td>
									<td className="px-3 py-1.5">{fmt(r.shift)}</td>
									<td className="px-3 py-1.5">{fmt(r.line)}</td>
									<td className="px-3 py-1.5 font-semibold text-emerald-700">
										{fmt(r.running_count)}
									</td>
									<td className="px-3 py-1.5 text-slate-600">
										{fmt(r.idle_count)}
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
