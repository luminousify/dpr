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
	record: GenericRow | null;
	categories: GenericRow[];
}

export default function MasterDefectsForm({ action, record, categories }: Props) {
	const [nama, setNama] = useState(String(record?.nama ?? ''));
	const [kategoriDefect, setKategoriDefect] = useState(String(record?.kategori_defect ?? ''));
	const [type, setType] = useState(String(record?.type ?? 'NG'));
	const [satuan, setSatuan] = useState(String(record?.satuan ?? 'Pcs'));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		const row = { nama, kategori_defect: kategoriDefect, type, satuan };
		if (action === 'Edit' && record?.id) {
			router.post(appUrl('c_new/Edit/t_defectdanlosstime/master_defect'), {
				id: record.id,
				where: 'id',
				user: [row],
			});
			return;
		}
		router.post(appUrl('c_new/Add/t_defectdanlosstime/master_defect'), {
			simpan: 'Simpan',
			user: [row],
		});
	};

	return (
		<AppSidebarLayout title={`${action} Defect / Loss Time`} aktif="master">
			<Head title={`${action} Defect`} />
			<Card className="max-w-lg">
				<CardHeader>
					<CardTitle>{action} Defect / Loss Time</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="space-y-4">
						<div className="space-y-1">
							<Label htmlFor="nama">Nama</Label>
							<Input
								id="nama"
								value={nama}
								onChange={(e) => setNama(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="kategori_defect">Kategori</Label>
							<select
								id="kategori_defect"
								value={kategoriDefect}
								onChange={(e) => setKategoriDefect(e.target.value)}
								className="h-9 w-full rounded-md border bg-background px-3 text-sm"
							>
								<option value="">-- Pilih Kategori --</option>
								{categories.map((cat) => (
									<option
										key={String(cat.id_master_kategori_defect)}
										value={String(cat.nama_kategori ?? '')}
									>
										{String(cat.nama_kategori ?? '')}
									</option>
								))}
							</select>
						</div>
						<div className="space-y-1">
							<Label htmlFor="type">Type</Label>
							<select
								id="type"
								value={type}
								onChange={(e) => setType(e.target.value)}
								className="h-9 w-full rounded-md border bg-background px-3 text-sm"
							>
								<option value="NG">NG</option>
								<option value="LT">LT</option>
							</select>
						</div>
						<div className="space-y-1">
							<Label htmlFor="satuan">Satuan</Label>
							<Input
								id="satuan"
								value={satuan}
								onChange={(e) => setSatuan(e.target.value)}
							/>
						</div>
						<Button type="submit">Simpan</Button>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
