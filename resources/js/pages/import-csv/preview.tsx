import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	previewData: GenericRow[];
	totalPreviewRows: number;
}

function cell(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

export default function ImportCsvPreview({ aktif, previewData, totalPreviewRows }: Props) {
	return (
		<AppSidebarLayout title="Pratinjau Import CSV" aktif={aktif}>
			<Head title="Pratinjau Import CSV" />

			<Card>
				<CardHeader className="flex flex-row items-center justify-between">
					<CardTitle className="text-base">
						Menampilkan {totalPreviewRows} baris pertama
					</CardTitle>
					<div className="flex gap-2">
						<Button asChild variant="outline">
							<Link href={appUrl('c_import_csv/index')}>Batal</Link>
						</Button>
						<Button onClick={() => router.post(appUrl('c_import_csv/process_import'))}>
							Proses Import ke Database
						</Button>
					</div>
				</CardHeader>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-2 py-2">Tanggal</th>
								<th className="px-2 py-2">Mesin</th>
								<th className="px-2 py-2">Shift</th>
								<th className="px-2 py-2">Product ID</th>
								<th className="px-2 py-2">OK</th>
								<th className="px-2 py-2">Total Defect</th>
								<th className="px-2 py-2">W H</th>
								<th className="px-2 py-2">Operator</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{previewData.map((r, i) => (
								<tr key={i}>
									<td className="px-2 py-2">{cell(r.Tanggal)}</td>
									<td className="px-2 py-2">{cell(r.Mesin)}</td>
									<td className="px-2 py-2">{cell(r.Shift)}</td>
									<td className="px-2 py-2">{cell(r['Product ID'])}</td>
									<td className="px-2 py-2">{cell(r.OK)}</td>
									<td className="px-2 py-2">{cell(r['Total Defect'])}</td>
									<td className="px-2 py-2">{cell(r['W H'])}</td>
									<td className="px-2 py-2">{cell(r.Operator)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
