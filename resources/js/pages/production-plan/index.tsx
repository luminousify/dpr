import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2, Upload } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	tanggal: string;
	rows: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function ProductionPlanIndex({ aktif, tanggal, rows }: Props) {
	const [date, setDate] = useState(tanggal);
	const [excelFile, setExcelFile] = useState<File | null>(null);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_production_plan/production_plan'), { show: 'Show', tanggal: date });
	};

	const handleImport = (e: FormEvent) => {
		e.preventDefault();
		if (!excelFile) {
			return;
		}
		router.post(appUrl('c_production_plan/import_excel'), { file: excelFile } as never, {
			forceFormData: true,
		});
	};

	return (
		<AppSidebarLayout title={`Production Plan Harian (${tanggal})`} aktif={aktif}>
			<Head title="Production Plan" />

			<div className="mb-4 flex flex-wrap items-center justify-between gap-3">
				<form onSubmit={handleFilter} className="flex items-center gap-2">
					<Input
						type="date"
						className="w-auto"
						value={date}
						onChange={(e) => setDate(e.target.value)}
					/>
					<Button type="submit" size="sm">
						Tampilkan
					</Button>
					<Button asChild size="sm" variant="outline">
						<Link href={appUrl('c_production_plan/production_planAct')}>
							<Plus className="mr-1 h-4 w-4" /> Tambah Plan
						</Link>
					</Button>
				</form>

				<form onSubmit={handleImport} className="flex items-center gap-2">
					<Input
						type="file"
						accept=".xls,.xlsx"
						className="w-56"
						onChange={(e) => setExcelFile(e.target.files?.[0] ?? null)}
					/>
					<Button type="submit" size="sm" variant="secondary" disabled={!excelFile}>
						<Upload className="mr-1 h-4 w-4" /> Import Excel
					</Button>
				</form>
			</div>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-2.5 py-2">Mesin</th>
								<th className="px-2.5 py-2">Tonase</th>
								<th className="px-2.5 py-2">Kode Produk</th>
								<th className="px-2.5 py-2">Nama Produk</th>
								<th className="px-2.5 py-2">Material</th>
								<th className="px-2.5 py-2">Qty Plan</th>
								<th className="px-2.5 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, idx) => {
								const id = fmt(r.id);
								return (
									<tr key={`${id}-${idx}`}>
										<td className="px-2.5 py-1.5 font-medium">
											{fmt(r.no_mesin)}
										</td>
										<td className="px-2.5 py-1.5">{fmt(r.tonnase)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.kode_produk)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.nama_produk)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.material_name)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.prod_qty)}</td>
										<td className="px-2.5 py-1.5">
											<Button
												size="icon"
												variant="ghost"
												onClick={() =>
													router.delete(
														appUrl(
															`c_production_plan/Delete/production_plan/prod_plan_harian/id/${id}`,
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
		</AppSidebarLayout>
	);
}
