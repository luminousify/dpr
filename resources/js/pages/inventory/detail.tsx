import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	mode: string;
	tanggal: string;
	product: GenericRow | null;
	history: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function InventoryDetail({ aktif, mode, tanggal, product, history }: Props) {
	const [period, setPeriod] = useState(tanggal);
	const idProduct = fmt(product?.id_product);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		const target =
			mode === 'analysis'
				? 'c_inventory/total_prod_analisis'
				: 'c_inventory/total_prod_filter';
		router.post(appUrl(target), { show: 'Show', id_product: idProduct, tahun: period });
	};

	return (
		<AppSidebarLayout
			title={`${mode === 'analysis' ? 'Analisis' : 'Riwayat Produksi'}: ${fmt(product?.kode_product)}`}
			aktif={aktif}
		>
			<Head title="Inventory Detail" />
			<div className="mb-4 flex items-center justify-between gap-2">
				<form onSubmit={handleFilter} className="flex items-center gap-2">
					<Input
						type="month"
						className="w-auto"
						value={period}
						onChange={(e) => setPeriod(e.target.value)}
					/>
					<Button type="submit" size="sm">
						Filter
					</Button>
				</form>
				<Button asChild size="sm" variant="outline">
					<Link href={appUrl('c_inventory/index')}>Kembali</Link>
				</Button>
			</div>
			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Tanggal</th>
								<th className="px-3 py-2">Shift</th>
								<th className="px-3 py-2">MC</th>
								<th className="px-3 py-2">OK</th>
								<th className="px-3 py-2">NG</th>
								<th className="px-3 py-2">LT</th>
								<th className="px-3 py-2">Nett / Gross</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{history.map((h, i) => (
								<tr key={i}>
									<td className="px-3 py-1.5">{fmt(h.tanggal)}</td>
									<td className="px-3 py-1.5">{fmt(h.shift)}</td>
									<td className="px-3 py-1.5">{fmt(h.mesin)}</td>
									<td className="px-3 py-1.5 font-medium">{fmt(h.qty_ok)}</td>
									<td className="px-3 py-1.5">{fmt(h.qty_ng)}</td>
									<td className="px-3 py-1.5">{fmt(h.qty_lt)}</td>
									<td className="px-3 py-1.5">
										{fmt(h.nett_prod)} / {fmt(h.gross_prod)}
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
