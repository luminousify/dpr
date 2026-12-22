import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	tanggal: string;
	shift: string;
	rows: GenericRow[];
	totalRunning: number;
	totalIdle: number;
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function MachineLayar({
	aktif,
	tanggal,
	shift,
	rows,
	totalRunning,
	totalIdle,
}: Props) {
	const [date, setDate] = useState(tanggal);
	const [sh, setSh] = useState(shift);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_machine/layar'), { show: 'Show', tanggal: date, shift: sh });
	};

	return (
		<AppSidebarLayout title="Layar Monitoring Mesin" aktif={aktif}>
			<Head title="Layar Monitoring Mesin" />

			<div className="mb-4 flex flex-wrap items-center justify-between gap-2">
				<form onSubmit={handleFilter} className="flex items-center gap-2">
					<Input
						type="date"
						className="w-auto"
						value={date}
						onChange={(e) => setDate(e.target.value)}
					/>
					<select
						className="h-9 rounded-md border bg-background px-3 text-sm"
						value={sh}
						onChange={(e) => setSh(e.target.value)}
					>
						<option value="1">Shift 1</option>
						<option value="2">Shift 2</option>
						<option value="3">Shift 3</option>
					</select>
					<Button type="submit" size="sm">
						Tampilkan
					</Button>
				</form>
				<div className="flex gap-2">
					<Badge>Running: {totalRunning}</Badge>
					<Badge variant="secondary">Idle: {totalIdle}</Badge>
				</div>
			</div>

			<div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
				{rows.map((r, i) => {
					const mc = fmt(r.no_mesin);
					const running = Number(r.running ?? 0) === 1;
					return (
						<Card
							key={i}
							className={running ? 'border-emerald-300' : 'border-slate-200'}
						>
							<CardContent className="space-y-1 p-3 text-xs">
								<div className="flex items-center justify-between">
									<span className="text-sm font-bold">MC {mc}</span>
									<Badge variant={running ? 'default' : 'secondary'}>
										{running ? 'RUN' : 'IDLE'}
									</Badge>
								</div>
								<div>Operator: {fmt(r.operator)}</div>
								<div>Keterangan: {fmt(r.keterangan)}</div>
								<Link
									href={appUrl(`c_machine/view_detail_layar/${tanggal}/${mc}`)}
									className="inline-block pt-1 text-sky-700 hover:underline"
								>
									Detail Mesin
								</Link>
							</CardContent>
						</Card>
					);
				})}
			</div>
		</AppSidebarLayout>
	);
}
