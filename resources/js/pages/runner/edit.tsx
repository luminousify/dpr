import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	tanggal: string;
	kodeProduct: string;
	rows: GenericRow[];
}

function str(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

function RunnerRowEditor({
	row,
	tanggal,
	kodeProduct,
}: {
	row: GenericRow;
	tanggal: string;
	kodeProduct: string;
}) {
	const [runner, setRunner] = useState(str(row.runner));
	const [lossPurge, setLossPurge] = useState(str(row.loss_purge));

	return (
		<tr>
			<td className="px-3 py-2">
				MC {str(row.mesin)} / Shift {str(row.shift)}
			</td>
			<td className="px-3 py-2">{str(row.qty_ok)}</td>
			<td className="px-3 py-2">
				<Input
					type="number"
					step="0.01"
					className="w-28"
					value={runner}
					onChange={(e) => setRunner(e.target.value)}
				/>
			</td>
			<td className="px-3 py-2">
				<Input
					type="number"
					step="0.01"
					className="w-28"
					value={lossPurge}
					onChange={(e) => setLossPurge(e.target.value)}
				/>
			</td>
			<td className="px-3 py-2">
				<Button
					size="sm"
					onClick={() =>
						router.post(appUrl('c_runner/update_runner'), {
							id: str(row.id_production_op),
							tanggal,
							kode_product: kodeProduct,
							runner,
							loss_purge: lossPurge,
						})
					}
				>
					Simpan
				</Button>
			</td>
		</tr>
	);
}

export default function RunnerEdit({ aktif, tanggal, kodeProduct, rows }: Props) {
	return (
		<AppSidebarLayout title={`Edit Runner ${kodeProduct} (${tanggal})`} aktif={aktif}>
			<Head title="Edit Runner" />
			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Mesin / Shift</th>
								<th className="px-3 py-2">Qty OK</th>
								<th className="px-3 py-2">Runner</th>
								<th className="px-3 py-2">Loss Purge</th>
								<th className="px-3 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => (
								<RunnerRowEditor
									key={i}
									row={r}
									tanggal={tanggal}
									kodeProduct={kodeProduct}
								/>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
