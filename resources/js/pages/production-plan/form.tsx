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

export default function ProductionPlanForm({ aktif, action, record }: Props) {
	const [tanggal, setTanggal] = useState(
		str(record?.tanggal) || new Date().toISOString().slice(0, 10),
	);
	const [kodeProduk, setKodeProduk] = useState(str(record?.kode_produk));
	const [namaProduk, setNamaProduk] = useState(str(record?.nama_produk));
	const [materialName, setMaterialName] = useState(str(record?.material_name));
	const [prodQty, setProdQty] = useState(str(record?.prod_qty));
	const [noMesin, setNoMesin] = useState(str(record?.no_mesin));
	const [tonnase, setTonnase] = useState(str(record?.tonnase));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		const isEdit = action === 'Edit' && record?.id;
		const url = isEdit
			? appUrl('c_production_plan/Edit/prod_plan_harian/production_plan')
			: appUrl('c_production_plan/Add/prod_plan_harian/production_plan');

		router.post(url, {
			simpan: '1',
			id: str(record?.id),
			where: 'id',
			user: [
				{
					tanggal,
					kode_produk: kodeProduk,
					nama_produk: namaProduk,
					material_name: materialName,
					prod_qty: prodQty,
					no_mesin: noMesin,
					tonnase,
				},
			],
		} as never);
	};

	return (
		<AppSidebarLayout title={`${action} Production Plan`} aktif={aktif}>
			<Head title={`${action} Production Plan`} />
			<Card className="max-w-xl">
				<CardHeader>
					<CardTitle className="text-base">{action} Plan Harian</CardTitle>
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
								required
							/>
						</div>
						<div className="space-y-1">
							<Label>Material</Label>
							<Input
								value={materialName}
								onChange={(e) => setMaterialName(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Qty Plan / Tonase</Label>
							<div className="grid grid-cols-2 gap-2">
								<Input
									value={prodQty}
									onChange={(e) => setProdQty(e.target.value)}
									placeholder="Qty"
								/>
								<Input
									value={tonnase}
									onChange={(e) => setTonnase(e.target.value)}
									placeholder="Tonase"
								/>
							</div>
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
