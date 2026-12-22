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
	tanggal: string;
	rows: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function RunnerIndex({ aktif, tanggal, rows }: Props) {
	const [date, setDate] = useState(tanggal);

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_runner/runner'), { show: '1', tanggal: date });
	};

	return (
		<AppSidebarLayout title={`Data Runner & Loss Purge (${tanggal})`} aktif={aktif}>
			<Head title="Runner" />
			<form onSubmit={handleSubmit} className="mb-4 flex items-center gap-2">
				<Input
					type="date"
					className="w-auto"
					value={date}
					onChange={(e) => setDate(e.target.value)}
				/>
				<Button type="submit" size="sm">
					Tampilkan
				</Button>
			</form>
			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">MC</th>
								<th className="px-3 py-2">Shift</th>
								<th className="px-3 py-2">Produk</th>
								<th className="px-3 py-2">Qty OK</th>
								<th className="px-3 py-2">Runner</th>
								<th className="px-3 py-2">Loss Purge</th>
								<th className="px-3 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => (
								<tr key={i}>
									<td className="px-3 py-1.5">{fmt(r.mesin)}</td>
									<td className="px-3 py-1.5">{fmt(r.shift)}</td>
									<td className="px-3 py-1.5">
										{fmt(r.kode_product)} - {fmt(r.nama_product)}
									</td>
									<td className="px-3 py-1.5">{fmt(r.qty_ok)}</td>
									<td className="px-3 py-1.5">{fmt(r.runner)}</td>
									<td className="px-3 py-1.5">{fmt(r.loss_purge)}</td>
									<td className="px-3 py-1.5">
										<Button asChild size="sm" variant="outline">
											<Link
												href={appUrl(
													`c_runner/edit_runner/${tanggal}/${encodeURIComponent(fmt(r.kode_product))}/${fmt(r.mesin)}`,
												)}
											>
												Edit
											</Link>
										</Button>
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
