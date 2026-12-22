import { Head, Link, router } from '@inertiajs/react';
import { Edit3, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	filters: { dari: string; sampai: string; line: string };
	shift1: GenericRow[];
	shift2: GenericRow[];
	shift3: GenericRow[];
	totalMp: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function MachineIndex({ aktif, filters, shift1, shift2, shift3, totalMp }: Props) {
	const [dari, setDari] = useState(filters.dari);
	const [sampai, setSampai] = useState(filters.sampai);
	const [line, setLine] = useState(filters.line);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_machine/index'), {
			show: '1',
			tanggal_dari: dari,
			tanggal_sampai: sampai,
			line_new: line,
		});
	};

	const shifts = [
		{ label: 'Shift 1', rows: shift1 },
		{ label: 'Shift 2', rows: shift2 },
		{ label: 'Shift 3', rows: shift3 },
	];

	return (
		<AppSidebarLayout title="Monitoring Operasi Mesin & Manpower" aktif={aktif}>
			<Head title="Machine Operations" />

			<form onSubmit={handleFilter} className="mb-4 flex flex-wrap items-center gap-2">
				<Input
					type="date"
					className="w-auto"
					value={dari}
					onChange={(e) => setDari(e.target.value)}
				/>
				<Input
					type="date"
					className="w-auto"
					value={sampai}
					onChange={(e) => setSampai(e.target.value)}
				/>
				<select
					className="h-9 rounded-md border bg-background px-3 text-sm"
					value={line}
					onChange={(e) => setLine(e.target.value)}
				>
					<option value="All">Semua Line</option>
					<option value="A">Line A</option>
					<option value="B">Line B</option>
					<option value="C">Line C</option>
				</select>
				<Button type="submit" size="sm">
					Tampilkan
				</Button>
				<Button asChild size="sm" variant="outline">
					<Link href={appUrl('c_machine/addNew')}>
						<Plus className="mr-1 h-4 w-4" /> Input Mesin
					</Link>
				</Button>
				<Button asChild size="sm" variant="secondary">
					<Link href={appUrl('c_machine/layar')}>Layar Monitoring</Link>
				</Button>
			</form>

			<div className="mb-4 grid gap-4 lg:grid-cols-3">
				{shifts.map((s) => (
					<Card key={s.label}>
						<CardHeader className="pb-2">
							<CardTitle className="text-sm">
								{s.label} ({s.rows.length})
							</CardTitle>
						</CardHeader>
						<CardContent className="overflow-x-auto p-0">
							<table className="w-full text-left text-xs">
								<thead className="border-b bg-slate-100 text-slate-600 uppercase">
									<tr>
										<th className="px-2 py-1.5">MC</th>
										<th className="px-2 py-1.5">Status</th>
										<th className="px-2 py-1.5">Operator</th>
										<th className="px-2 py-1.5">Aksi</th>
									</tr>
								</thead>
								<tbody className="divide-y">
									{s.rows.map((r, i) => {
										const id = fmt(r.id_machine_use);
										return (
											<tr key={`${id}-${i}`}>
												<td className="px-2 py-1.5 font-medium">
													{fmt(r.no_mesin)}
												</td>
												<td className="px-2 py-1.5">
													{Number(r.running ?? 0) === 1 ? 'RUN' : 'IDLE'}
												</td>
												<td className="px-2 py-1.5">{fmt(r.operator)}</td>
												<td className="flex gap-1 px-2 py-1.5">
													<Button asChild size="icon" variant="ghost">
														<Link href={appUrl(`c_machine/edit/${id}`)}>
															<Edit3 className="h-3.5 w-3.5" />
														</Link>
													</Button>
													<Button
														size="icon"
														variant="ghost"
														onClick={() =>
															router.delete(
																appUrl(
																	`c_machine/delete_machine_use/${id}`,
																),
															)
														}
													>
														<Trash2 className="h-3.5 w-3.5 text-red-500" />
													</Button>
												</td>
											</tr>
										);
									})}
								</tbody>
							</table>
						</CardContent>
					</Card>
				))}
			</div>

			<Card>
				<CardHeader className="pb-2">
					<CardTitle className="text-sm">Total Manpower ({totalMp.length})</CardTitle>
				</CardHeader>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Tanggal</th>
								<th className="px-3 py-2">Shift</th>
								<th className="px-3 py-2">Line</th>
								<th className="px-3 py-2">Total MP</th>
								<th className="px-3 py-2">Tidak Hadir</th>
								<th className="px-3 py-2">Sisa Hadir</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{totalMp.map((m, idx) => (
								<tr key={idx}>
									<td className="px-3 py-1.5">{fmt(m.tanggal)}</td>
									<td className="px-3 py-1.5">{fmt(m.shift)}</td>
									<td className="px-3 py-1.5">{fmt(m.line)}</td>
									<td className="px-3 py-1.5 font-semibold">{fmt(m.total)}</td>
									<td className="px-3 py-1.5">{fmt(m.total_tidak_hadir)}</td>
									<td className="px-3 py-1.5">{fmt(m.sisa_mp_hadir)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
