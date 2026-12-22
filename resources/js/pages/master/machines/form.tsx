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
	table: string;
	record: GenericRow | null;
	machine_names: GenericRow[];
}

export default function MasterMachinesForm({ action, table, record, machine_names }: Props) {
	const isNamaTable = table === 't_nama_mesin';
	const [noMesin, setNoMesin] = useState(String(record?.no_mesin ?? ''));
	const [tonnase, setTonnase] = useState(String(record?.tonnase ?? ''));
	const [line, setLine] = useState(String(record?.line ?? 'A'));
	const [idNamaMesin, setIdNamaMesin] = useState(String(record?.id_nama_mesin ?? ''));
	const [namaMesin, setNamaMesin] = useState(String(record?.nama_mesin ?? ''));

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		const row = isNamaTable
			? { nama_mesin: namaMesin }
			: { no_mesin: noMesin, tonnase, line, id_nama_mesin: idNamaMesin, aktif: 1 };

		if (action === 'Edit' && record) {
			const pk = isNamaTable ? 'id_nama_mesin' : 'id_no_mesin';
			router.post(appUrl(`c_new/Edit/${table}/master_mesin`), {
				id: record[pk],
				where: pk,
				user: [row],
			});
			return;
		}
		router.post(appUrl(`c_new/Add/${table}/master_mesin`), {
			simpan: 'Simpan',
			user: [row],
		});
	};

	return (
		<AppSidebarLayout title={`${action} Master Mesin`} aktif="master">
			<Head title={`${action} Mesin`} />
			<Card className="max-w-lg">
				<CardHeader>
					<CardTitle>
						{isNamaTable ? `${action} Nama Mesin` : `${action} No. Mesin`}
					</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="space-y-4">
						{isNamaTable ? (
							<div className="space-y-1">
								<Label htmlFor="nama_mesin">Nama Mesin</Label>
								<Input
									id="nama_mesin"
									value={namaMesin}
									onChange={(e) => setNamaMesin(e.target.value)}
									required
								/>
							</div>
						) : (
							<>
								<div className="space-y-1">
									<Label htmlFor="no_mesin">No. Mesin</Label>
									<Input
										id="no_mesin"
										value={noMesin}
										onChange={(e) => setNoMesin(e.target.value)}
										required
									/>
								</div>
								<div className="space-y-1">
									<Label htmlFor="tonnase">Tonnase</Label>
									<Input
										id="tonnase"
										value={tonnase}
										onChange={(e) => setTonnase(e.target.value)}
									/>
								</div>
								<div className="space-y-1">
									<Label htmlFor="line">Line</Label>
									<Input
										id="line"
										value={line}
										onChange={(e) => setLine(e.target.value)}
									/>
								</div>
								<div className="space-y-1">
									<Label htmlFor="id_nama_mesin">Nama Mesin</Label>
									<select
										id="id_nama_mesin"
										value={idNamaMesin}
										onChange={(e) => setIdNamaMesin(e.target.value)}
										className="h-9 w-full rounded-md border bg-background px-3 text-sm"
									>
										<option value="">-- Pilih --</option>
										{machine_names.map((m) => (
											<option
												key={String(m.id_nama_mesin)}
												value={String(m.id_nama_mesin)}
											>
												{String(m.nama_mesin ?? '')}
											</option>
										))}
									</select>
								</div>
							</>
						)}
						<Button type="submit">Simpan</Button>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
