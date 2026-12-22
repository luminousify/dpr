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
	action: 'Add' | 'Edit';
	supply: GenericRow | null;
}

export default function MasterSupplyForm({ action, supply }: Props) {
	const [kodeProduct, setKodeProduct] = useState(String(supply?.kode_product ?? ''));
	const [namaProduct, setNamaProduct] = useState(String(supply?.nama_product ?? ''));
	const [atas, setAtas] = useState(String(supply?.atas ?? '0'));
	const [bawah, setBawah] = useState(String(supply?.bawah ?? '0'));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		if (action === 'Edit' && supply?.id) {
			router.post(appUrl('c_new/update_master_supply'), {
				id: supply.id,
				kode_product: kodeProduct,
				nama_product: namaProduct,
				atas,
				bawah,
			});
			return;
		}
		router.post(appUrl('c_new/Add/master_supply/master_supply'), {
			simpan: 'Simpan',
			user: [{ kode_product: kodeProduct, nama_product: namaProduct, atas, bawah }],
		});
	};

	return (
		<AppSidebarLayout title={`${action} Master Supply`} aktif="master">
			<Head title={`${action} Master Supply`} />
			<Card className="max-w-lg">
				<CardHeader>
					<CardTitle>{action} Master Supply</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="space-y-4">
						<div className="space-y-1">
							<Label htmlFor="kode_product">Kode Product</Label>
							<Input
								id="kode_product"
								value={kodeProduct}
								onChange={(e) => setKodeProduct(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="nama_product">Nama Product</Label>
							<Input
								id="nama_product"
								value={namaProduct}
								onChange={(e) => setNamaProduct(e.target.value)}
								required
							/>
						</div>
						<div className="grid grid-cols-2 gap-4">
							<div className="space-y-1">
								<Label htmlFor="atas">Batas Atas</Label>
								<Input
									id="atas"
									type="number"
									value={atas}
									onChange={(e) => setAtas(e.target.value)}
								/>
							</div>
							<div className="space-y-1">
								<Label htmlFor="bawah">Batas Bawah</Label>
								<Input
									id="bawah"
									type="number"
									value={bawah}
									onChange={(e) => setBawah(e.target.value)}
								/>
							</div>
						</div>
						<Button type="submit">Simpan</Button>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
