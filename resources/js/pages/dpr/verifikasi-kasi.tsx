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
	filters: { dari: string; sampai: string; shift: string };
	rows: GenericRow[];
}

function cell(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function VerifikasiKasi({ aktif, filters, rows }: Props) {
	const [dari, setDari] = useState(filters.dari);
	const [sampai, setSampai] = useState(filters.sampai);
	const [shift, setShift] = useState(filters.shift);
	const [verifDate, setVerifDate] = useState(filters.dari);
	const [verifShift, setVerifShift] = useState('1');
	const [picKasi, setPicKasi] = useState('');

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_dpr/verifikasi_dpr_by_kasi'), {
			show: '1',
			tanggal_dari: dari,
			tanggal_sampai: sampai,
			shift,
		});
	};

	const handleVerifyBatch = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_dpr/edit_verif_bykasi'), {
			tanggal: verifDate,
			shift: verifShift,
			pic_kasi: picKasi,
		});
	};

	return (
		<AppSidebarLayout title="Verifikasi DPR oleh Kasi" aktif={aktif}>
			<Head title="Verifikasi Kasi" />

			<div className="mb-4 grid gap-4 md:grid-cols-2">
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Filter Data</CardTitle>
					</CardHeader>
					<CardContent>
						<form onSubmit={handleFilter} className="flex flex-wrap items-end gap-2">
							<Input
								type="date"
								value={dari}
								onChange={(e) => setDari(e.target.value)}
								className="w-auto"
							/>
							<Input
								type="date"
								value={sampai}
								onChange={(e) => setSampai(e.target.value)}
								className="w-auto"
							/>
							<select
								className="h-9 rounded-md border bg-background px-2 text-sm"
								value={shift}
								onChange={(e) => setShift(e.target.value)}
							>
								<option value="All">Semua</option>
								<option value="1">Shift 1</option>
								<option value="2">Shift 2</option>
								<option value="3">Shift 3</option>
							</select>
							<Button type="submit" size="sm">
								Tampilkan
							</Button>
						</form>
					</CardContent>
				</Card>

				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Approve Batch Tanggal & Shift</CardTitle>
					</CardHeader>
					<CardContent>
						<form
							onSubmit={handleVerifyBatch}
							className="flex flex-wrap items-end gap-2"
						>
							<div>
								<Label className="text-xs">Tanggal</Label>
								<Input
									type="date"
									value={verifDate}
									onChange={(e) => setVerifDate(e.target.value)}
								/>
							</div>
							<div>
								<Label className="text-xs">Shift</Label>
								<select
									className="h-9 rounded-md border bg-background px-2 text-sm"
									value={verifShift}
									onChange={(e) => setVerifShift(e.target.value)}
								>
									<option value="1">1</option>
									<option value="2">2</option>
									<option value="3">3</option>
								</select>
							</div>
							<div>
								<Label className="text-xs">PIC Kasi</Label>
								<Input
									value={picKasi}
									onChange={(e) => setPicKasi(e.target.value)}
									placeholder="Nama Kasi"
								/>
							</div>
							<Button type="submit" size="sm">
								Verifikasi
							</Button>
						</form>
					</CardContent>
				</Card>
			</div>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-2 py-2">Tanggal</th>
								<th className="px-2 py-2">Shift</th>
								<th className="px-2 py-2">Mesin</th>
								<th className="px-2 py-2">Produk</th>
								<th className="px-2 py-2">CT Std</th>
								<th className="px-2 py-2">Gross CT</th>
								<th className="px-2 py-2">Kanit</th>
								<th className="px-2 py-2">Kasi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.map((r, i) => (
								<tr key={i}>
									<td className="px-2 py-2">{cell(r.tanggal)}</td>
									<td className="px-2 py-2">{cell(r.shift)}</td>
									<td className="px-2 py-2">{cell(r.mesin)}</td>
									<td className="px-2 py-2">
										{cell(r.nama_product || r.kode_product)}
									</td>
									<td className="px-2 py-2">{cell(r.ct_mc)}</td>
									<td className="px-2 py-2">{cell(r.gross_prod)}</td>
									<td className="px-2 py-2">{cell(r.kanit)}</td>
									<td className="px-2 py-2">
										{Number(r.cek_kasi ?? 0) === 1 ? '✓' : '-'}
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
