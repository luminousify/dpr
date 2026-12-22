import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	tanggal: string;
	noMesin: string;
	rows: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function MachineLayarDetail({ aktif, tanggal, noMesin, rows }: Props) {
	return (
		<AppSidebarLayout title={`Detail Layar MC ${noMesin} (${tanggal})`} aktif={aktif}>
			<Head title={`Detail MC ${noMesin}`} />
			<div className="mb-3">
				<Button asChild size="sm" variant="outline">
					<Link href={appUrl('c_machine/layar')}>Kembali ke Layar</Link>
				</Button>
			</div>
			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Shift</th>
								<th className="px-3 py-2">Status</th>
								<th className="px-3 py-2">Operator</th>
								<th className="px-3 py-2">Target</th>
								<th className="px-3 py-2">Keterangan</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => (
								<tr key={i}>
									<td className="px-3 py-1.5">{fmt(r.shift)}</td>
									<td className="px-3 py-1.5">
										{Number(r.running ?? 0) === 1 ? 'RUN' : 'IDLE'}
									</td>
									<td className="px-3 py-1.5">{fmt(r.operator)}</td>
									<td className="px-3 py-1.5">{fmt(r.target)}</td>
									<td className="px-3 py-1.5">{fmt(r.keterangan)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
