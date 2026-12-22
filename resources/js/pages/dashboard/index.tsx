import { Head, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { DataTable } from '@/components/data-table';
import { ReportChart } from '@/components/report-chart';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow, SharedPageProps } from '@/types/dpr';

interface Props {
	tanggal: string;
	shift: string;
	header: Record<string, number | string | null>;
	machineRecap: GenericRow[];
	ngLtByKanit: GenericRow[];
}

const WELCOME_ONLY_ROLES = new Set(['ppic', 'tm', 'qa', 'mixerA', 'mixerB']);

export default function DashboardIndex({
	tanggal: initialTanggal,
	shift: initialShift,
	header,
	machineRecap,
	ngLtByKanit,
}: Props) {
	const { auth } = usePage<SharedPageProps>().props;
	const posisi = auth.admin?.posisi ?? '';
	const [tanggal, setTanggal] = useState(initialTanggal);
	const [shift, setShift] = useState(initialShift);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_new/home'), { show: 'Show', tanggal, shift });
	};

	const num = (key: string) => Number(header[key] ?? 0);

	return (
		<AppSidebarLayout title="Dashboard DPR" aktif="dashboard">
			<Head title="Dashboard" />

			{WELCOME_ONLY_ROLES.has(posisi) ? (
				<Card>
					<CardHeader>
						<CardTitle>
							Welcome, {auth.admin?.nama_actor || auth.admin?.user_name}
						</CardTitle>
					</CardHeader>
					<CardContent className="text-sm text-muted-foreground">
						Gunakan menu di sidebar untuk mengakses modul {posisi.toUpperCase()}.
					</CardContent>
				</Card>
			) : (
				<div className="space-y-6">
					<Card>
						<CardContent className="pt-6">
							<form
								onSubmit={handleFilter}
								className="flex flex-wrap items-end gap-4"
							>
								<div className="space-y-1">
									<Label htmlFor="tanggal">Tanggal</Label>
									<Input
										id="tanggal"
										type="date"
										value={tanggal}
										onChange={(e) => setTanggal(e.target.value)}
									/>
								</div>
								<div className="space-y-1">
									<Label htmlFor="shift">Shift</Label>
									<select
										id="shift"
										value={shift}
										onChange={(e) => setShift(e.target.value)}
										className="h-9 rounded-md border bg-background px-3 text-sm"
									>
										<option value="All">All</option>
										<option value="1">Shift 1</option>
										<option value="2">Shift 2</option>
										<option value="3">Shift 3</option>
									</select>
								</div>
								<Button type="submit">Show</Button>
							</form>
						</CardContent>
					</Card>

					<div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
						<Card>
							<CardHeader className="pb-2">
								<CardTitle className="text-xs font-medium text-muted-foreground">
									Total OK (Pcs)
								</CardTitle>
							</CardHeader>
							<CardContent className="text-2xl font-bold text-emerald-600">
								{num('ok').toLocaleString()}
							</CardContent>
						</Card>
						<Card>
							<CardHeader className="pb-2">
								<CardTitle className="text-xs font-medium text-muted-foreground">
									Total NG (Pcs)
								</CardTitle>
							</CardHeader>
							<CardContent className="text-2xl font-bold text-rose-600">
								{num('ng').toLocaleString()}
							</CardContent>
						</Card>
						<Card>
							<CardHeader className="pb-2">
								<CardTitle className="text-xs font-medium text-muted-foreground">
									Total Loss Time (Jam)
								</CardTitle>
							</CardHeader>
							<CardContent className="text-2xl font-bold text-amber-600">
								{num('lt').toFixed(2)}
							</CardContent>
						</Card>
						<Card>
							<CardHeader className="pb-2">
								<CardTitle className="text-xs font-medium text-muted-foreground">
									Gross Productivity
								</CardTitle>
							</CardHeader>
							<CardContent className="text-2xl font-bold text-sky-600">
								{num('persen_Gross').toFixed(1)}%
							</CardContent>
						</Card>
						<Card>
							<CardHeader className="pb-2">
								<CardTitle className="text-xs font-medium text-muted-foreground">
									Nett Productivity
								</CardTitle>
							</CardHeader>
							<CardContent className="text-2xl font-bold text-indigo-600">
								{num('persen_Nett').toFixed(1)}%
							</CardContent>
						</Card>
					</div>

					<div className="grid gap-6 lg:grid-cols-2">
						<ReportChart
							title={`OK vs NG per Kanit (${tanggal})`}
							data={ngLtByKanit}
							xKey="kanit"
							series={[
								{ dataKey: 'total_ok', name: 'Total OK', color: '#10b981' },
								{ dataKey: 'total_ng', name: 'Total NG', color: '#ef4444' },
							]}
						/>
						<ReportChart
							title={`Machine Running vs Manpower (${tanggal})`}
							data={machineRecap}
							xKey="shift"
							series={[
								{ dataKey: 'sumRun', name: 'Running Machines', color: '#0284c7' },
								{ dataKey: 'sumPower', name: 'Manpower', color: '#8b5cf6' },
							]}
						/>
					</div>

					<Card>
						<CardHeader>
							<CardTitle className="text-base">Ringkasan Kanit ({tanggal})</CardTitle>
						</CardHeader>
						<CardContent>
							<DataTable
								data={ngLtByKanit}
								exportFilename={`dashboard-kanit-${tanggal}.csv`}
							/>
						</CardContent>
					</Card>
				</div>
			)}
		</AppSidebarLayout>
	);
}
