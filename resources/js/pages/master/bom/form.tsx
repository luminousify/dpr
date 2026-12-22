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
	bom: GenericRow | null;
	nextBomId: number;
}

export default function MasterBomForm({ action, bom, nextBomId }: Props) {
	const [idProduct, setIdProduct] = useState(String(bom?.id_product ?? ''));
	const [namaBom, setNamaBom] = useState(String(bom?.nama_bom ?? ''));
	const [cytMcBom, setCytMcBom] = useState(String(bom?.cyt_mc_bom ?? ''));
	const [idProductRelease, setIdProductRelease] = useState(
		String(bom?.id_productBOMDetail ?? ''),
	);

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		if (action === 'Edit') {
			router.post(appUrl('c_new/update_master_bom'), {
				id_bom: bom?.id_bom ?? nextBomId,
				id_product: idProduct,
				nama_bom: namaBom,
				cyt_mc_bom: cytMcBom,
				id_product_release: idProductRelease,
			});
			return;
		}
		router.post(appUrl('c_new/add_bom'), {
			user: [
				{
					id_bom: nextBomId,
					id_product: idProduct,
					nama_bom: namaBom,
					cyt_mc_bom: cytMcBom,
				},
			],
			user_detail: [{ id_bom: nextBomId, id_product: idProductRelease || idProduct }],
		});
	};

	return (
		<AppSidebarLayout title={`${action} Master BOM`} aktif="master">
			<Head title={`${action} BOM`} />
			<Card className="max-w-xl">
				<CardHeader>
					<CardTitle>
						{action} BOM #{bom?.id_bom ?? nextBomId}
					</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="space-y-4">
						<div className="space-y-1">
							<Label htmlFor="id_product">ID Product</Label>
							<Input
								id="id_product"
								value={idProduct}
								onChange={(e) => setIdProduct(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="nama_bom">Nama BOM</Label>
							<Input
								id="nama_bom"
								value={namaBom}
								onChange={(e) => setNamaBom(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="cyt_mc_bom">CT MC BOM</Label>
							<Input
								id="cyt_mc_bom"
								value={cytMcBom}
								onChange={(e) => setCytMcBom(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="id_product_release">ID Product Release</Label>
							<Input
								id="id_product_release"
								value={idProductRelease}
								onChange={(e) => setIdProductRelease(e.target.value)}
							/>
						</div>
						<Button type="submit">Simpan</Button>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
