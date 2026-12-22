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
}

export default function MasterOperatorForm({ action, record }: Props) {
	const [fields, setFields] = useState<Record<string, string>>({
		nik: String(record?.nik ?? ''),
		nama_operator: String(record?.nama_operator ?? ''),
		jabatan: String(record?.jabatan ?? 'OPERATOR'),
		divisi: String(record?.divisi ?? 'INJECTION'),
		line: String(record?.line ?? 'A'),
		nama_kanit: String(record?.nama_kanit ?? ''),
		password_op: String(record?.password_op ?? ''),
		status: String(record?.status ?? '1'),
	});

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		if (action === 'Edit' && record?.id_operator) {
			router.post(appUrl('c_new/Edit/t_operator/master_op'), {
				id: record.id_operator,
				where: 'id_operator',
				user: [fields],
			});
			return;
		}
		router.post(appUrl('c_new/Add/t_operator/master_op'), {
			simpan: 'Simpan',
			user: [fields],
		});
	};

	return (
		<AppSidebarLayout title={`${action} Operator`} aktif="master">
			<Head title={`${action} Operator`} />
			<Card className="max-w-xl">
				<CardHeader>
					<CardTitle>{action} Operator</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="grid gap-4 sm:grid-cols-2">
						{Object.entries(fields).map(([key, value]) => (
							<div key={key} className="space-y-1">
								<Label htmlFor={key}>{key}</Label>
								<Input
									id={key}
									type={key === 'password_op' ? 'password' : 'text'}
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
