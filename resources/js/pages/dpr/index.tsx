import { Head, Link, router } from '@inertiajs/react';
import { CheckCircle2, Edit3, Eye, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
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
	posisi: string;
	rows: GenericRow[];
	verifKanitSummary: GenericRow[];
	verifKasiSummary: GenericRow[];
}

function cell(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function DprIndex({
	aktif,
	filters,
	rows,
	verifKanitSummary,
	verifKasiSummary,
}: Props) {
	const [dari, setDari] = useState(filters.dari);
	const [sampai, setSampai] = useState(filters.sampai);
	const [shift, setShift] = useState(filters.shift);

	const handleFilter = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_dpr/dpr'), {
			show: '1',
			tanggal_dari: dari,
			tanggal_sampai: sampai,
			shift,
		});
	};

	return (
		<AppSidebarLayout title="Daily Production Report (DPR)" aktif={aktif}>
			<Head title="Data DPR" />

			<Card className="mb-4">
				<CardContent className="pt-4">
					<form onSubmit={handleFilter} className="flex flex-wrap items-end gap-3">
						<div className="space-y-1">
							<Label htmlFor="f-dari">Dari Tanggal</Label>
							<Input
								id="f-dari"
								type="date"
								value={dari}
								onChange={(e) => setDari(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="f-sampai">Sampai Tanggal</Label>
							<Input
								id="f-sampai"
								type="date"
								value={sampai}
								onChange={(e) => setSampai(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="f-shift">Shift</Label>
							<select
								id="f-shift"
								className="h-9 rounded-md border bg-background px-3 text-sm"
								value={shift}
								onChange={(e) => setShift(e.target.value)}
							>
								<option value="All">Semua Shift</option>
								<option value="1">Shift 1</option>
								<option value="2">Shift 2</option>
								<option value="3">Shift 3</option>
							</select>
						</div>
						<Button type="submit">Tampilkan</Button>
						<Button asChild variant="outline">
							<Link href={appUrl('c_dpr/add_dpr')}>
								<Plus className="mr-1 h-4 w-4" /> Tambah DPR
							</Link>
						</Button>
						<Button asChild variant="secondary">
							<Link href={appUrl('c_dpr/verifikasi_dpr_by_kasi')}>
								Verifikasi Kasi
							</Link>
						</Button>
					</form>
				</CardContent>
			</Card>

			{(verifKanitSummary.length > 0 || verifKasiSummary.length > 0) && (
				<div className="mb-4 grid gap-4 md:grid-cols-2">
					<Card>
						<CardHeader className="pb-2">
							<CardTitle className="text-sm">Ringkasan Verifikasi Kanit</CardTitle>
						</CardHeader>
						<CardContent className="space-y-1 text-xs">
							{verifKanitSummary.map((item, idx) => (
								<div
									key={idx}
									className="flex justify-between border-b py-1 last:border-0"
								>
									<span>{cell(item.kanit)}</span>
									<span>
										Verif: <strong>{cell(item.total_verif)}</strong> / Belum:{' '}
										<strong>{cell(item.total_belum_verif)}</strong>
									</span>
								</div>
							))}
						</CardContent>
					</Card>
					<Card>
						<CardHeader className="pb-2">
							<CardTitle className="text-sm">Ringkasan Verifikasi Kasi</CardTitle>
						</CardHeader>
						<CardContent className="space-y-1 text-xs">
							{verifKasiSummary.map((item, idx) => (
								<div
									key={idx}
									className="flex justify-between border-b py-1 last:border-0"
								>
									<span>Shift {cell(item.shift)}</span>
									<span>
										Verif: <strong>{cell(item.total_cek_kasi)}</strong> / Total:{' '}
										<strong>{cell(item.total_dpr)}</strong>
									</span>
								</div>
							))}
						</CardContent>
					</Card>
				</div>
			)}

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-2 py-2">Tanggal</th>
								<th className="px-2 py-2">MC</th>
								<th className="px-2 py-2">Shift</th>
								<th className="px-2 py-2">Produk</th>
								<th className="px-2 py-2">OK</th>
								<th className="px-2 py-2">NG</th>
								<th className="px-2 py-2">LT</th>
								<th className="px-2 py-2">Gross CT</th>
								<th className="px-2 py-2">Nett CT</th>
								<th className="px-2 py-2">Kanit</th>
								<th className="px-2 py-2">Verif</th>
								<th className="px-2 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.length === 0 ? (
								<tr>
									<td
										colSpan={12}
										className="px-3 py-8 text-center text-slate-500"
									>
										Tidak ada data DPR untuk rentang tanggal dipilih.
									</td>
								</tr>
							) : (
								rows.map((r, idx) => {
									const idProd = cell(r.id_production);
									const idOp = cell(r.id_production_op);
									const verifiedKanit = Number(r.cek_kanit ?? 0) === 1;
									const verifiedKasi = Number(r.cek_kasi ?? 0) === 1;

									return (
										<tr key={`${idProd}-${idx}`} className="hover:bg-slate-50">
											<td className="px-2 py-2 whitespace-nowrap">
												{cell(r.tanggal)}
											</td>
											<td className="px-2 py-2">{cell(r.mesin)}</td>
											<td className="px-2 py-2">{cell(r.shift)}</td>
											<td className="px-2 py-2">
												<div className="font-medium">
													{cell(r.kode_product)}
												</div>
												<div className="text-slate-500">
													{cell(r.nama_product)}
												</div>
											</td>
											<td className="px-2 py-2 font-medium">
												{cell(r.qty_ok)}
											</td>
											<td className="px-2 py-2">{cell(r.qty_ng)}</td>
											<td className="px-2 py-2">{cell(r.qty_lt)}</td>
											<td className="px-2 py-2">{cell(r.gross_prod)}</td>
											<td className="px-2 py-2">{cell(r.nett_prod)}</td>
											<td className="px-2 py-2">{cell(r.kanit)}</td>
											<td className="px-2 py-2">
												<div className="flex gap-1">
													<Badge
														variant={
															verifiedKanit ? 'default' : 'outline'
														}
													>
														Kanit
													</Badge>
													<Badge
														variant={
															verifiedKasi ? 'default' : 'outline'
														}
													>
														Kasi
													</Badge>
												</div>
											</td>
											<td className="px-2 py-2">
												<div className="flex gap-1">
													<Button
														asChild
														size="icon"
														variant="ghost"
														title="Detail"
													>
														<Link
															href={appUrl(
																`c_new/view_production_reporting_op/${idProd}`,
															)}
														>
															<Eye className="h-3.5 w-3.5" />
														</Link>
													</Button>
													<Button
														asChild
														size="icon"
														variant="ghost"
														title="Edit"
													>
														<Link
															href={appUrl(
																`c_new/edit_production_reporting_op/${idProd}`,
															)}
														>
															<Edit3 className="h-3.5 w-3.5" />
														</Link>
													</Button>
													{!verifiedKanit && idOp !== '-' && (
														<Button
															size="icon"
															variant="ghost"
															title="Verifikasi Kanit"
															onClick={() =>
																router.post(
																	appUrl(
																		`c_dpr/update_verif_kanit/${idOp}`,
																	),
																)
															}
														>
															<CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />
														</Button>
													)}
													<Button
														size="icon"
														variant="ghost"
														title="Hapus"
														onClick={() =>
															router.delete(
																appUrl(
																	`c_new/del_production_reporting_op/${idProd}`,
																),
															)
														}
													>
														<Trash2 className="h-3.5 w-3.5 text-red-500" />
													</Button>
												</div>
											</td>
										</tr>
									);
								})
							)}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
