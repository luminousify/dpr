import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	month: number;
	year: number;
	shift: string;
	rows: GenericRow[];
}

function val(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

export default function ExportMonthPreview({ aktif, month, year, shift, rows }: Props) {
	return (
		<AppSidebarLayout
			title={`Pratinjau Export ${year}-${String(month).padStart(2, '0')} (Shift ${shift})`}
			aktif={aktif}
		>
			<Head title="Pratinjau Export DPR" />

			<Card>
				<CardHeader className="flex flex-row items-center justify-between">
					<CardTitle className="text-base">Total {rows.length} Baris</CardTitle>
					<Button asChild size="sm" variant="outline">
						<Link href={appUrl('c_export/index')}>Kembali</Link>
					</Button>
				</CardHeader>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-2 py-2">Tanggal</th>
								<th className="px-2 py-2">MC</th>
								<th className="px-2 py-2">Shift</th>
								<th className="px-2 py-2">Product ID</th>
								<th className="px-2 py-2">Product Name</th>
								<th className="px-2 py-2">OK</th>
								<th className="px-2 py-2">NG</th>
								<th className="px-2 py-2">LT</th>
								<th className="px-2 py-2">Operator</th>
								<th className="px-2 py-2">Kanit</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => (
								<tr key={i}>
									<td className="px-2 py-2">{val(r.tanggal)}</td>
									<td className="px-2 py-2">{val(r.mesin)}</td>
									<td className="px-2 py-2">{val(r.shift)}</td>
									<td className="px-2 py-2">{val(r.kode_product)}</td>
									<td className="px-2 py-2">{val(r.nama_product)}</td>
									<td className="px-2 py-2">{val(r.qty_ok)}</td>
									<td className="px-2 py-2">{val(r.qty_ng)}</td>
									<td className="px-2 py-2">{val(r.qty_lt)}</td>
									<td className="px-2 py-2">{val(r.operator)}</td>
									<td className="px-2 py-2">{val(r.kanit)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
