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
	id: number;
	record: GenericRow | null;
}

function str(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

export default function MachineEdit({ aktif, id, record }: Props) {
	const [running, setRunning] = useState(str(record?.running ?? '1'));
	const [operator, setOperator] = useState(str(record?.operator));
	const [keterangan, setKeterangan] = useState(str(record?.keterangan));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl(`c_machine/edit_proses/${id}`), { running, operator, keterangan });
	};

	return (
		<AppSidebarLayout title={`Edit Mesin #${id}`} aktif={aktif}>
			<Head title={`Edit Mesin #${id}`} />
			<Card className="max-w-lg">
				<CardHeader>
					<CardTitle className="text-base">Perbarui Status Mesin</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="space-y-3">
						<div className="space-y-1">
							<Label>Status</Label>
							<select
								className="h-9 w-full rounded-md border bg-background px-3 text-sm"
								value={running}
								onChange={(e) => setRunning(e.target.value)}
							>
								<option value="1">Running</option>
								<option value="0">Idle</option>
							</select>
						</div>
						<div className="space-y-1">
							<Label>Operator</Label>
							<Input value={operator} onChange={(e) => setOperator(e.target.value)} />
						</div>
						<div className="space-y-1">
							<Label>Keterangan</Label>
							<Input
								value={keterangan}
								onChange={(e) => setKeterangan(e.target.value)}
							/>
						</div>
						<Button type="submit">Simpan Perubahan</Button>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
