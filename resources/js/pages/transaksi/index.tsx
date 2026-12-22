import { Head } from '@inertiajs/react';
import { Card, CardContent } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	title: string;
	products: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function TransaksiIndex({ aktif, title, products }: Props) {
	return (
		<AppSidebarLayout title={title} aktif={aktif}>
			<Head title={title} />
			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Kode Product</th>
								<th className="px-3 py-2">Nama Product</th>
								<th className="px-3 py-2">Unit</th>
								<th className="px-3 py-2">Type</th>
								<th className="px-3 py-2">Customer</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{products.map((p, i) => (
								<tr key={i}>
									<td className="px-3 py-1.5 font-medium">
										{fmt(p.kode_product)}
									</td>
									<td className="px-3 py-1.5">{fmt(p.nama_product)}</td>
									<td className="px-3 py-1.5">{fmt(p.sp)}</td>
									<td className="px-3 py-1.5">{fmt(p.type)}</td>
									<td className="px-3 py-1.5">{fmt(p.customer)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
