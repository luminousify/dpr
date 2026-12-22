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
	product: GenericRow | null;
}

export default function MasterProductForm({ action, product }: Props) {
	const [fields, setFields] = useState<Record<string, string>>({
		kode_product: String(product?.kode_product ?? ''),
		nama_product: String(product?.nama_product ?? ''),
		kode_proses: String(product?.kode_proses ?? ''),
		nama_proses: String(product?.nama_proses ?? ''),
		cavity: String(product?.cavity ?? '1'),
		cyt_mc: String(product?.cyt_mc ?? '0'),
		cyt_quo: String(product?.cyt_quo ?? '0'),
		customer: String(product?.customer ?? ''),
		mp_standar: String(product?.mp_standar ?? ''),
		type: String(product?.type ?? 'FG'),
	});

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		if (action === 'Edit' && product?.id_product) {
			router.post(appUrl('c_new/update_master_product'), {
				id_product: product.id_product,
				...fields,
			});
			return;
		}
		router.post(appUrl('c_new/Add/t_product/master_product'), {
			simpan: 'Simpan',
			user: [fields],
		});
	};

	return (
		<AppSidebarLayout title={`${action} Master Product`} aktif="master">
			<Head title={`${action} Product`} />
			<Card className="max-w-2xl">
				<CardHeader>
					<CardTitle>{action} Product</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="grid gap-4 sm:grid-cols-2">
						{Object.entries(fields).map(([key, value]) => (
							<div key={key} className="space-y-1">
								<Label htmlFor={key}>{key}</Label>
								<Input
									id={key}
									value={value}
									onChange={(e) =>
										setFields((prev) => ({ ...prev, [key]: e.target.value }))
									}
								/>
							</div>
						))}
						<div className="sm:col-span-2">
							<Button type="submit">Simpan</Button>
						</div>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
