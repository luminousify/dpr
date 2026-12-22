import { Head, Link, router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	filters: { dari: string; sampai: string };
	rows: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function MaterialTransactionIndex({ aktif, filters, rows }: Props) {
	const [dari, setDari] = useState(filters.dari);
	const [sampai, setSampai] = useState(filters.sampai);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_material_transaction/material_transaction'), {
			show: 'Show',
			tanggal_dari: dari,
			tanggal_sampai: sampai,
		});
	};

	return (
		<AppSidebarLayout title="Transaksi Material & Supply" aktif={aktif}>
			<Head title="Material Transaction" />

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
				<Button type="submit" size="sm">
					Tampilkan
				</Button>
				<Button asChild size="sm" variant="outline">
					<Link href={appUrl('c_material_transaction/material_transactionAct')}>
						<Plus className="mr-1 h-4 w-4" /> Tambah Transaksi
					</Link>
				</Button>
			</form>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-2.5 py-2">Tanggal</th>
								<th className="px-2.5 py-2">MC</th>
								<th className="px-2.5 py-2">Produk</th>
								<th className="px-2.5 py-2">Material</th>
								<th className="px-2.5 py-2">Virgin</th>
								<th className="px-2.5 py-2">Regrind</th>
								<th className="px-2.5 py-2">Lot</th>
								<th className="px-2.5 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => {
								const id = fmt(r.id);
								return (
									<tr key={`${id}-${i}`}>
										<td className="px-2.5 py-1.5">{fmt(r.tanggal)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.no_mesin)}</td>
										<td className="px-2.5 py-1.5">
											{fmt(r.kode_produk)} - {fmt(r.nama_produk)}
										</td>
										<td className="px-2.5 py-1.5">{fmt(r.material)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.virgin)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.regrind)}</td>
										<td className="px-2.5 py-1.5">{fmt(r.lot_material)}</td>
										<td className="px-2.5 py-1.5">
											<Button
												size="icon"
												variant="ghost"
												onClick={() =>
													router.delete(
														appUrl(
															`c_material_transaction/Delete/material_transaction/material_transaction/id/${id}`,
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
