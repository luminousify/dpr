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
	title: string;
	table: string;
	redirect: string;
	record: GenericRow | null;
}

const DEFAULT_FIELDS: Record<string, string[]> = {
	user: ['nama_actor', 'user_name', 'password', 'posisi', 'kode_bagian', 'bagian', 'divisi'],
	year_day: ['tahun', 'bulan', 'tahun_bulan', 'working_day', 'daily_wh', 'total', 'jumlah_mesin'],
	target_produksi: ['tahun', 'target_nett', 'target_gross'],
	ppm_target: ['tahun', 'ppm_target'],
	f_cost_target: ['tahun', 'f_cost_target'],
};

export default function MasterSimpleForm({ action, title, table, redirect, record }: Props) {
	const fieldKeys = DEFAULT_FIELDS[table] ?? [];
	const [fields, setFields] = useState<Record<string, string>>(() =>
		Object.fromEntries(fieldKeys.map((k) => [k, String(record?.[k] ?? '')])),
	);

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		if (action === 'Edit' && record?.id) {
			router.post(appUrl(`c_new/Edit/${table}/${redirect}`), {
				id: record.id,
				where: 'id',
				user: [fields],
			});
			return;
		}
		router.post(appUrl(`c_new/Add/${table}/${redirect}`), {
			simpan: 'Simpan',
			user: [fields],
		});
	};

	return (
		<AppSidebarLayout title={`${action} ${title}`} aktif="master">
			<Head title={`${action} ${title}`} />
			<Card className="max-w-lg">
				<CardHeader>
					<CardTitle>
						{action} {title}
					</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="space-y-4">
						{fieldKeys.map((key) => (
							<div key={key} className="space-y-1">
								<Label htmlFor={key}>{key}</Label>
								<Input
									id={key}
									type={key === 'password' ? 'password' : 'text'}
									value={fields[key] ?? ''}
									onChange={(e) =>
										setFields((prev) => ({ ...prev, [key]: e.target.value }))
									}
								/>
							</div>
						))}
						<Button type="submit">Simpan</Button>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
