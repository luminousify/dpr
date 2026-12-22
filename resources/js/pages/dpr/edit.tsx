import { Head, Link, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl, postForm } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	idProduction: string;
	production: GenericRow | null;
	defects: GenericRow[];
	losstimes: GenericRow[];
	cuttingTools: GenericRow[];
	allCuttingTools: GenericRow[];
}

function str(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

export default function DprEdit({
	aktif,
	idProduction,
	production,
	defects,
	losstimes,
	cuttingTools,
	allCuttingTools,
}: Props) {
	const [qtyOk, setQtyOk] = useState(str(production?.qty_ok));
	const [qtyNg, setQtyNg] = useState(str(production?.qty_ng));
	const [qtyLt, setQtyLt] = useState(str(production?.qty_lt));
	const [nettProd, setNettProd] = useState(str(production?.nett_prod));
	const [grossProd, setGrossProd] = useState(str(production?.gross_prod));
	const [keterangan, setKeterangan] = useState(str(production?.keterangan));
	const [selectedTools, setSelectedTools] = useState<string[]>(() =>
		cuttingTools.map((t) => str(t.id)).filter(Boolean),
	);
	const [newNgName, setNewNgName] = useState('');
	const [newNgQty, setNewNgQty] = useState('0');
	const [newLtName, setNewLtName] = useState('');
	const [newLtQty, setNewLtQty] = useState('0');

	const handleUpdate = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_new/edit_dpr_online'), {
			id_production: idProduction,
			user: [
				{
					qty_ok: qtyOk,
					qty_ng: qtyNg,
					qty_lt: qtyLt,
					nett_prod: nettProd,
					gross_prod: grossProd,
					keterangan,
				},
			],
			cutting_tools_ids: selectedTools,
		} as never);
	};

	const addDetail = async (type: 'NG' | 'LT') => {
		const path = type === 'NG' ? 'c_new/add_table_ng' : 'c_new/add_table_lt';
		await postForm(path, {
			id_production: idProduction,
			nama: type === 'NG' ? newNgName : newLtName,
			kategori: type === 'NG' ? 'Appearance' : 'Setting',
			type,
			satuan: type === 'NG' ? 'Pcs' : 'Jam',
			qty: type === 'NG' ? newNgQty : newLtQty,
		});
		router.reload();
	};

	return (
		<AppSidebarLayout title={`Edit DPR ${idProduction}`} aktif={aktif}>
			<Head title={`Edit DPR ${idProduction}`} />

			<Card className="mb-4">
				<CardHeader>
					<CardTitle className="text-base">Perbarui Data Produksi</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleUpdate} className="grid gap-3 sm:grid-cols-3">
						<div className="space-y-1">
							<Label>Qty OK</Label>
							<Input
								type="number"
								value={qtyOk}
								onChange={(e) => setQtyOk(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Qty NG</Label>
							<Input
								type="number"
								value={qtyNg}
								onChange={(e) => setQtyNg(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Loss Time (Jam)</Label>
							<Input
								type="number"
								step="0.1"
								value={qtyLt}
								onChange={(e) => setQtyLt(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Nett Prod</Label>
							<Input
								type="number"
								value={nettProd}
								onChange={(e) => setNettProd(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Gross Prod</Label>
							<Input
								type="number"
								value={grossProd}
								onChange={(e) => setGrossProd(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label>Keterangan</Label>
							<Input
								value={keterangan}
								onChange={(e) => setKeterangan(e.target.value)}
							/>
						</div>

						{allCuttingTools.length > 0 && (
							<div className="space-y-1 sm:col-span-3">
								<Label>Cutting Tools</Label>
								<div className="flex flex-wrap gap-2">
									{allCuttingTools.slice(0, 30).map((tool) => {
										const id = str(tool.id);
										const active = selectedTools.includes(id);
										return (
											<Button
												key={id}
												type="button"
												size="sm"
												variant={active ? 'default' : 'outline'}
												onClick={() =>
													setSelectedTools((prev) =>
														prev.includes(id)
															? prev.filter((item) => item !== id)
															: [...prev, id],
													)
												}
											>
												{str(tool.code)}
											</Button>
										);
									})}
								</div>
							</div>
						)}

						<div className="flex justify-between sm:col-span-3">
							<Button asChild variant="outline">
								<Link href={appUrl('c_dpr/dpr')}>Kembali</Link>
							</Button>
							<Button type="submit">Simpan Perubahan</Button>
						</div>
					</form>
				</CardContent>
			</Card>

			<div className="grid gap-4 md:grid-cols-2">
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Detail NG ({defects.length})</CardTitle>
					</CardHeader>
					<CardContent className="space-y-2 text-xs">
						{defects.map((d) => (
							<div
								key={str(d.id_DL ?? d.id_dl)}
								className="flex items-center justify-between border-b py-1"
							>
								<span>
									{str(d.nama)} ({str(d.qty)})
								</span>
								<Button
									size="icon"
									variant="ghost"
									onClick={() =>
										router.delete(
											appUrl(
												`c_new/delete_detail_dl/${str(d.id_DL ?? d.id_dl)}/${idProduction}/NG`,
											),
										)
									}
								>
									<Trash2 className="h-3.5 w-3.5 text-red-500" />
								</Button>
							</div>
						))}
						<div className="flex gap-2 pt-2">
							<Input
								placeholder="Nama NG"
								value={newNgName}
								onChange={(e) => setNewNgName(e.target.value)}
							/>
							<Input
								type="number"
								placeholder="Qty"
								value={newNgQty}
								onChange={(e) => setNewNgQty(e.target.value)}
							/>
							<Button type="button" size="sm" onClick={() => void addDetail('NG')}>
								Tambah
							</Button>
						</div>
					</CardContent>
				</Card>

				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">
							Detail Loss Time ({losstimes.length})
						</CardTitle>
					</CardHeader>
					<CardContent className="space-y-2 text-xs">
						{losstimes.map((l) => (
							<div
								key={str(l.id_DL ?? l.id_dl)}
								className="flex items-center justify-between border-b py-1"
							>
								<span>
									{str(l.nama)} ({str(l.qty)})
								</span>
								<Button
									size="icon"
									variant="ghost"
									onClick={() =>
										router.delete(
											appUrl(
												`c_new/delete_detail_dl/${str(l.id_DL ?? l.id_dl)}/${idProduction}/LT`,
											),
										)
									}
								>
									<Trash2 className="h-3.5 w-3.5 text-red-500" />
								</Button>
							</div>
						))}
						<div className="flex gap-2 pt-2">
							<Input
								placeholder="Nama LT"
								value={newLtName}
								onChange={(e) => setNewLtName(e.target.value)}
							/>
							<Input
								type="number"
								step="0.1"
								placeholder="Jam"
								value={newLtQty}
								onChange={(e) => setNewLtQty(e.target.value)}
							/>
							<Button type="button" size="sm" onClick={() => void addDetail('LT')}>
								Tambah
							</Button>
						</div>
					</CardContent>
				</Card>
			</div>
		</AppSidebarLayout>
	);
}
