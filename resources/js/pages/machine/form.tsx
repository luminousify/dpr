import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';

interface Props {
	aktif: string;
	mode: string;
}

export default function MachineForm({ aktif, mode }: Props) {
	const [tanggal, setTanggal] = useState(() => new Date().toISOString().slice(0, 10));
	const [shift, setShift] = useState('1');
	const [group, setGroup] = useState('A');
	const [line, setLine] = useState('A');
	const [noMesin, setNoMesin] = useState('1');
	const [tonnase, setTonnase] = useState('100');
	const [running, setRunning] = useState('1');
	const [operator, setOperator] = useState('');
	const [keterangan, setKeterangan] = useState('');

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		const target = mode === 'family_mold' ? 'c_machine/add_fm' : 'c_machine/add';
		router.post(appUrl(target), {
			user: [
				{
					tanggal,
					shift,
					group,
					line,
					no_mesin: noMesin,
					tonnase,
					running,
					operator,
					keterangan,
				},
			],
		} as never);
	};

	return (
		<AppSidebarLayout title={`Input Operasi Mesin (${mode})`} aktif={aktif}>
			<Head title="Input Mesin" />
			<Card className="max-w-2xl">
				<CardHeader>
					<CardTitle className="text-base">Form Data Operasi Mesin</CardTitle>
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
							<Label>Shift</Label>
							<Input
								type="number"
								value={shift}
								onChange={(e) => setShift(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label>Group / Line</Label>
							<div className="grid grid-cols-2 gap-2">
								<Input
									value={group}
									onChange={(e) => setGroup(e.target.value)}
									placeholder="Group"
								/>
								<Input
									value={line}
									onChange={(e) => setLine(e.target.value)}
									placeholder="Line"
								/>
							</div>
						</div>
						<div className="space-y-1">
							<Label>No. Mesin / Tonase</Label>
							<div className="grid grid-cols-2 gap-2">
								<Input
									type="number"
									value={noMesin}
									onChange={(e) => setNoMesin(e.target.value)}
								/>
								<Input
									type="number"
									value={tonnase}
									onChange={(e) => setTonnase(e.target.value)}
								/>
							</div>
						</div>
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
						<div className="space-y-1 sm:col-span-2">
							<Label>Keterangan</Label>
							<Input
								value={keterangan}
								onChange={(e) => setKeterangan(e.target.value)}
							/>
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
