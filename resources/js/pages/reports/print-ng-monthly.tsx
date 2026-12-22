import { Head } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	title: string;
	monthYear: string;
	rows: GenericRow[];
}

function cell(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function PrintNgMonthly({ aktif, title, monthYear, rows }: Props) {
	return (
		<AppSidebarLayout title={title} aktif={aktif}>
			<Head title={title} />

			<div className="mb-3 flex items-center justify-between print:hidden">
				<span className="text-sm text-slate-600">Periode: {monthYear}</span>
				<Button size="sm" onClick={() => window.print()}>
					<Printer className="mr-1.5 h-4 w-4" /> Cetak Laporan
				</Button>
			</div>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Mesin</th>
								<th className="px-3 py-2">Kode Product</th>
								<th className="px-3 py-2">Nama Product</th>
								<th className="px-3 py-2">Unit</th>
								<th className="px-3 py-2">Rincian NG</th>
								<th className="px-3 py-2">Total NG</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => (
								<tr key={i}>
									<td className="px-3 py-2">{cell(r.mesin)}</td>
									<td className="px-3 py-2">{cell(r.kode_product)}</td>
									<td className="px-3 py-2">{cell(r.nama_product)}</td>
									<td className="px-3 py-2">{cell(r.unit)}</td>
									<td className="px-3 py-2">{cell(r.keterangan)}</td>
									<td className="px-3 py-2 font-semibold">{cell(r.qty_ng)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
