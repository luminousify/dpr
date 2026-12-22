import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	products: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function InventoryIndex({ aktif, products }: Props) {
	return (
		<AppSidebarLayout title="Inventory & Analisis Produk" aktif={aktif}>
			<Head title="Inventory" />
			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Kode Product</th>
								<th className="px-3 py-2">Nama Product</th>
								<th className="px-3 py-2">Type</th>
								<th className="px-3 py-2">Customer</th>
								<th className="px-3 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{products.map((p, i) => {
								const id = fmt(p.id_product);
								return (
									<tr key={`${id}-${i}`}>
										<td className="px-3 py-1.5 font-medium">
											{fmt(p.kode_product)}
										</td>
										<td className="px-3 py-1.5">{fmt(p.nama_product)}</td>
										<td className="px-3 py-1.5">{fmt(p.type)}</td>
										<td className="px-3 py-1.5">{fmt(p.customer)}</td>
										<td className="flex gap-2 px-3 py-1.5">
											<Button asChild size="sm" variant="outline">
												<Link
													href={appUrl(
														`c_inventory/view_detail_prod/${id}`,
													)}
												>
													Produksi
												</Link>
											</Button>
											<Button asChild size="sm" variant="secondary">
												<Link
													href={appUrl(`c_inventory/view_analisis/${id}`)}
												>
													Analisis
												</Link>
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
