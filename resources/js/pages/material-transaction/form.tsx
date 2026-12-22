import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	action: string;
	record: GenericRow | null;
}

function str(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

export default function MaterialTransactionForm({ aktif, action, record }: Props) {
	const [tanggal, setTanggal] = useState(
		str(record?.tanggal) || new Date().toISOString().slice(0, 10),
	);
	const [noMesin, setNoMesin] = useState(str(record?.no_mesin) || '1');
	const [kodeProduk, setKodeProduk] = useState(str(record?.kode_produk));
	const [namaProduk, setNamaProduk] = useState(str(record?.nama_produk));
	const [material, setMaterial] = useState(str(record?.material));
	const [virgin, setVirgin] = useState(str(record?.virgin));
	const [regrind, setRegrind] = useState(str(record?.regrind));
	const [lotMaterial, setLotMaterial] = useState(str(record?.lot_material));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		const isEdit = action === 'Edit' && record?.id;
		const url = isEdit
			? appUrl('c_material_transaction/Edit/material_transaction/material_transaction')
			: appUrl('c_material_transaction/Add/material_transaction/material_transaction');

		router.post(url, {
			simpan: '1',
			id: str(record?.id),
			where: 'id',
			user: [
				{
					tanggal,
					no_mesin: noMesin,
					kode_produk: kodeProduk,
					nama_produk: namaProduk,
					material,
					virgin,
					regrind,
					lot_material: lotMaterial,
				},
			],
		} as never);
	};

	return (
		<AppSidebarLayout title={`${action} Transaksi Material`} aktif={aktif}>
			<Head title={`${action} Material`} />
			<Card className="max-w-xl">
				<CardHeader>
					<CardTitle className="text-base">{action} Supply Material</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="grid gap-3 sm:grid-cols-2">
						<div className="space-y-1">
							<Label>Tanggal</Label>
							<Input
								type="date"
								value={tanggal}
								onChange={(e) => setTanggal(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label>No. Mesin</Label>
							<Input
								type="number"
								value={noMesin}
								onChange={(e) => setNoMesin(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label>Kode Produk</Label>
							<Input
								value={kodeProduk}
								onChange={(e) => setKodeProduk(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label>Nama Produk</Label>
							<Input
								value={namaProduk}
								onChange={(e) => setNamaProduk(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Material</Label>
							<Input
								value={material}
								onChange={(e) => setMaterial(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label>Lot Material</Label>
							<Input
								value={lotMaterial}
								onChange={(e) => setLotMaterial(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Virgin (Kg)</Label>
							<Input value={virgin} onChange={(e) => setVirgin(e.target.value)} />
						</div>
						<div className="space-y-1">
							<Label>Regrind (Kg)</Label>
							<Input value={regrind} onChange={(e) => setRegrind(e.target.value)} />
						</div>
						<div className="flex justify-end sm:col-span-2">
							<Button type="submit">Simpan</Button>
						</div>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
