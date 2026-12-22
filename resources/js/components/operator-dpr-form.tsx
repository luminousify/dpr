import { router, usePage } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useEffect, useMemo, useState, type FormEvent } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { appUrl, getJson, postForm } from '@/lib/http';
import {
	buildIdProduction,
	buildLotGlobal,
	calculateDprMetrics,
	getGroupFromKanit,
} from '@/pwa/calculator';
import {
	loadPwaReferenceData,
	type PwaBomItem,
	type PwaCuttingToolItem,
} from '@/pwa/reference-data';
import { enqueueOfflineDpr } from '@/pwa/sync';
import type { GenericRow, SharedPageProps } from '@/types/dpr';

interface DefectEntry {
	nama: string;
	kategori: string;
	qty: string;
	satuan: string;
	type: 'NG' | 'LT';
}

interface ReleaseItem {
	id_product: string;
	nama_product: string;
	qty: string;
}

export interface OperatorDprFormProps {
	kanit: GenericRow[];
	pwaMode: boolean;
}

export function OperatorDprForm({ kanit, pwaMode }: OperatorDprFormProps) {
	const { auth } = usePage<SharedPageProps>().props;
	const operator = auth.operator;

	const [tanggal, setTanggal] = useState(() => new Date().toISOString().slice(0, 10));
	const [shift, setShift] = useState('1');
	const [mesin, setMesin] = useState('');
	const [selectedKanit, setSelectedKanit] = useState(operator?.nama_kanit ?? '');
	const [group, setGroup] = useState(() => getGroupFromKanit(operator?.nama_kanit ?? ''));
	const [nwtMp, setNwtMp] = useState('8');
	const [otMp, setOtMp] = useState('0');
	const [ctMc, setCtMc] = useState('30');
	const [ctQuo, setCtQuo] = useState('30');
	const [cavity, setCavity] = useState('1');
	const [cavity2, setCavity2] = useState('1');
	const [qtyOk, setQtyOk] = useState('0');
	const [runner, setRunner] = useState('0');
	const [customer, setCustomer] = useState('');
	const [keterangan, setKeterangan] = useState('');
	const [confirmDuplicate, setConfirmDuplicate] = useState(false);

	const [bomQuery, setBomQuery] = useState('');
	const [bomOptions, setBomOptions] = useState<PwaBomItem[]>([]);
	const [selectedBom, setSelectedBom] = useState<PwaBomItem | null>(null);
	const [cachedKanit, setCachedKanit] = useState<string[]>([]);
	const [cuttingTools, setCuttingTools] = useState<PwaCuttingToolItem[]>([]);
	const [selectedToolIds, setSelectedToolIds] = useState<string[]>([]);
	const [machineChoices, setMachineChoices] = useState<string[]>([]);
	const [releases, setReleases] = useState<ReleaseItem[]>([]);
	const [defects, setDefects] = useState<DefectEntry[]>([]);
	const [losstimes, setLosstimes] = useState<DefectEntry[]>([]);

	const [submitting, setSubmitting] = useState(false);
	const [localNotice, setLocalNotice] = useState<string | null>(null);
	const [localError, setLocalError] = useState<string | null>(null);

	useEffect(() => {
		if (!pwaMode) {
			void getJson<PwaCuttingToolItem[]>('c_dpr/get_autocomplete_cutting_tools')
				.then((list) => setCuttingTools(Array.isArray(list) ? list : []))
				.catch(() => undefined);
			return;
		}

		void loadPwaReferenceData().then((bundle) => {
			setCachedKanit(bundle.kanit);
			setBomOptions(bundle.bom);
			setCuttingTools(bundle.cutting_tools);
		});
	}, [pwaMode]);

	const kanitList = useMemo(() => {
		const fromProps = kanit
			.map((row) => (typeof row.nama_operator === 'string' ? row.nama_operator : ''))
			.filter((name) => name !== '');

		return fromProps.length > 0 ? fromProps : cachedKanit;
	}, [kanit, cachedKanit]);

	const filteredBoms = useMemo(() => {
		const q = bomQuery.trim().toLowerCase();
		if (q === '') {
			return bomOptions.slice(0, 10);
		}

		return bomOptions
			.filter(
				(b) =>
					b.label.toLowerCase().includes(q) ||
					b.kp_pr.toLowerCase().includes(q) ||
					b.id_bom.toLowerCase().includes(q),
			)
			.slice(0, 10);
	}, [bomOptions, bomQuery]);

	const searchBomOnline = async (term: string) => {
		setBomQuery(term);
		if (pwaMode || term.trim().length < 2) {
			return;
		}

		const rows = await getJson<
			Array<{
				id_bom: string | number;
				label: string;
				kp_pr: string;
				cyt_mc_bom: string | number | null;
				cyt_mp_bom: string | number | null;
				cyt_quo: string | number | null;
				target_shift: string | number | null;
				id_pr: string | number | null;
				cavity_product: string | number | null;
				customer: string | null;
				kode_proses: string | null;
			}>
		>(`c_operator/get_autocomplete?term=${encodeURIComponent(term)}`).catch(() => []);

		setBomOptions(
			rows.map((r) => ({
				id_bom: String(r.id_bom ?? ''),
				nama_bom: r.label,
				kode_product: '',
				nama_product: r.kp_pr,
				nama_proses: '',
				cyt_mc_bom: String(r.cyt_mc_bom ?? '30'),
				cyt_mp_bom: String(r.cyt_mp_bom ?? ''),
				cyt_quo: String(r.cyt_quo ?? r.cyt_mc_bom ?? '30'),
				target_shift: String(r.target_shift ?? ''),
				id_product: String(r.id_pr ?? ''),
				cavity: String(r.cavity_product ?? '1'),
				customer: String(r.customer ?? ''),
				kode_proses: String(r.kode_proses ?? ''),
				label: r.label,
				kp_pr: r.kp_pr,
			})),
		);
	};

	const selectBom = async (bom: PwaBomItem) => {
		setSelectedBom(bom);
		setBomQuery(bom.label);
		setCtMc(bom.cyt_mc_bom || '30');
		setCtQuo(bom.cyt_quo || bom.cyt_mc_bom || '30');
		setCavity(bom.cavity || '1');
		setCavity2(bom.cavity || '1');
		setCustomer(bom.customer || '');

		if (typeof navigator === 'undefined' || navigator.onLine) {
			const [mcRes, relRes] = await Promise.all([
				postForm<Array<{ no_mesin?: string }>>('c_operator/getdatabomMesinDPR', {
					id_bom: bom.id_bom,
				}).catch(() => ({ status: 0, data: [] })),
				postForm<Array<{ id_product?: string | number; nama_product?: string }>>(
					'c_operator/getdataRelease',
					{ id_bom: bom.id_bom },
				).catch(() => ({ status: 0, data: [] })),
			]);

			const mcs = Array.isArray(mcRes.data)
				? mcRes.data
						.map((m) => (typeof m.no_mesin === 'string' ? m.no_mesin : ''))
						.filter(Boolean)
				: [];
			setMachineChoices(mcs);
			if (mcs.length > 0 && mesin === '') {
				setMesin(mcs[0]);
			}

			const rels = Array.isArray(relRes.data)
				? relRes.data.map((r) => ({
						id_product: String(r.id_product ?? bom.id_product),
						nama_product: String(r.nama_product ?? bom.nama_product),
						qty: qtyOk,
					}))
				: [];
			setReleases(
				rels.length > 0
					? rels
					: [{ id_product: bom.id_product, nama_product: bom.nama_product, qty: qtyOk }],
			);
		} else {
			setReleases([
				{ id_product: bom.id_product, nama_product: bom.nama_product, qty: qtyOk },
			]);
		}
	};

	const totalQtyNg = useMemo(
		() => defects.reduce((acc, row) => acc + (Number.parseFloat(row.qty) || 0), 0),
		[defects],
	);

	const totalLtHours = useMemo(
		() => losstimes.reduce((acc, row) => acc + (Number.parseFloat(row.qty) || 0), 0),
		[losstimes],
	);

	const metrics = useMemo(
		() =>
			calculateDprMetrics({
				ctMc: Number.parseFloat(ctMc) || 0,
				ctQuo: Number.parseFloat(ctQuo) || 0,
				cavity: Number.parseFloat(cavity) || 1,
				cavity2: Number.parseFloat(cavity2) || 1,
				nwtMp: Number.parseFloat(nwtMp) || 0,
				otMp: Number.parseFloat(otMp) || 0,
				qtyOk: Number.parseFloat(qtyOk) || 0,
				qtyNg: totalQtyNg,
				lossTimeHours: totalLtHours,
			}),
		[ctMc, ctQuo, cavity, cavity2, nwtMp, otMp, qtyOk, totalQtyNg, totalLtHours],
	);

	const lotGlobal = useMemo(() => buildLotGlobal(tanggal, mesin, shift), [tanggal, mesin, shift]);

	const toggleTool = (id: string) => {
		setSelectedToolIds((prev) =>
			prev.includes(id) ? prev.filter((item) => item !== id) : [...prev, id],
		);
	};

	const handleSubmit = async (e: FormEvent) => {
		e.preventDefault();
		setLocalNotice(null);
		setLocalError(null);

		if (!selectedBom) {
			setLocalError('Silakan pilih BOM terlebih dahulu.');
			return;
		}
		if (mesin.trim() === '') {
			setLocalError('Nomor mesin wajib diisi.');
			return;
		}
		const overLimitLt = losstimes.find((lt) => (Number.parseFloat(lt.qty) || 0) > 8);
		if (overLimitLt) {
			setLocalError('Durasi Loss Time per baris maksimal 8 jam.');
			return;
		}

		const idProduction = buildIdProduction(tanggal, selectedBom.id_bom);
		const payload: Record<string, unknown> = {
			id_production: idProduction,
			lot_global: lotGlobal,
			runner,
			confirm_duplicate: confirmDuplicate ? '1' : '0',
			user: [
				{
					tanggal,
					shift,
					mesin,
					id_bom: selectedBom.id_bom,
					operator: operator?.nama_operator ?? '',
					kanit: selectedKanit,
					group,
					nwt_mp: nwtMp,
					ot_mp: otMp,
					ct_mc: ctMc,
					ct_mc_aktual: ctMc,
					ct_quo: ctQuo,
					target_mc: String(metrics.targetMc),
					qty_ok: qtyOk,
					qty_ng: String(totalQtyNg),
					qty_lt: String(Math.round(totalLtHours * 100) / 100),
					qty_lt_minutes: String(Math.round(totalLtHours * 60)),
					cavity,
					cavity2,
					nett_prod: String(metrics.nettProd),
					gross_prod: String(metrics.grossProd),
					production_time: String(metrics.productionTime),
					cal_dt: String(metrics.calDt),
					customer,
					keterangan,
					pic: operator?.nama_operator ?? '',
				},
			],
			detail: defects
				.filter((d) => d.nama.trim() !== '' && (Number.parseFloat(d.qty) || 0) > 0)
				.map((d) => ({
					nama: d.nama,
					kategori: d.kategori,
					qty: d.qty,
					satuan: d.satuan || 'Pcs',
					type: 'NG',
				})),
			detailLT: losstimes
				.filter((lt) => lt.nama.trim() !== '' && (Number.parseFloat(lt.qty) || 0) > 0)
				.map((lt) => ({
					nama: lt.nama,
					kategori: lt.kategori,
					qty: String(Math.round((Number.parseFloat(lt.qty) || 0) * 60)),
					satuan: 'Menit',
					type: 'LT',
				})),
			ress: releases.map((r) => ({
				id_product: r.id_product,
				id_bom: selectedBom.id_bom,
				qty: r.qty || qtyOk,
			})),
			cutting_tools_ids: selectedToolIds,
		};

		setSubmitting(true);
		try {
			if (pwaMode) {
				await enqueueOfflineDpr(idProduction, payload);
				setLocalNotice(
					`Tersimpan lokal (${idProduction}). Sistem akan menyinkronkan ke server secara otomatis.`,
				);
				setQtyOk('0');
				setDefects([]);
				setLosstimes([]);
				setKeterangan('');
			} else {
				router.post(appUrl('c_operator/add'), payload as never, {
					onFinish: () => setSubmitting(false),
				});
				return;
			}
		} catch (err) {
			setLocalError(err instanceof Error ? err.message : 'Gagal menyimpan data.');
		} finally {
			setSubmitting(false);
		}
	};

	return (
		<form onSubmit={(e) => void handleSubmit(e)} className="space-y-4">
			{localNotice && (
				<Alert className="border-emerald-200 bg-emerald-50 text-emerald-900">
					<AlertDescription>{localNotice}</AlertDescription>
				</Alert>
			)}
			{localError && (
				<Alert variant="destructive">
					<AlertDescription>{localError}</AlertDescription>
				</Alert>
			)}

			<Card>
				<CardHeader>
					<CardTitle className="text-base">Data Produksi Utama</CardTitle>
				</CardHeader>
				<CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
					<div className="space-y-1">
						<Label htmlFor="dpr-tanggal">Tanggal</Label>
						<Input
							id="dpr-tanggal"
							type="date"
							value={tanggal}
							onChange={(e) => setTanggal(e.target.value)}
							required
						/>
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-shift">Shift</Label>
						<select
							id="dpr-shift"
							className="h-9 w-full rounded-md border bg-background px-3 text-sm"
							value={shift}
							onChange={(e) => setShift(e.target.value)}
						>
							<option value="1">Shift 1</option>
							<option value="2">Shift 2</option>
							<option value="3">Shift 3</option>
						</select>
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-kanit">Kanit</Label>
						<select
							id="dpr-kanit"
							className="h-9 w-full rounded-md border bg-background px-3 text-sm"
							value={selectedKanit}
							onChange={(e) => {
								setSelectedKanit(e.target.value);
								setGroup(getGroupFromKanit(e.target.value));
							}}
						>
							<option value="">-- Pilih Kanit --</option>
							{kanitList.map((k) => (
								<option key={k} value={k}>
									{k}
								</option>
							))}
						</select>
					</div>

					<div className="space-y-1 sm:col-span-2">
						<Label htmlFor="dpr-bom">Cari BOM / Produk</Label>
						<Input
							id="dpr-bom"
							value={bomQuery}
							onChange={(e) => void searchBomOnline(e.target.value)}
							placeholder="Ketik kode / nama BOM..."
						/>
						{filteredBoms.length > 0 &&
							(!selectedBom || bomQuery !== selectedBom.label) && (
								<div className="max-h-44 overflow-y-auto rounded-md border bg-white text-xs shadow-xs">
									{filteredBoms.map((b) => (
										<button
											key={b.id_bom}
											type="button"
											className="block w-full px-3 py-1.5 text-left hover:bg-sky-50"
											onClick={() => void selectBom(b)}
										>
											<div className="font-medium">{b.label}</div>
											<div className="text-slate-500">{b.kp_pr}</div>
										</button>
									))}
								</div>
							)}
					</div>

					<div className="space-y-1">
						<Label htmlFor="dpr-mesin">No. Mesin</Label>
						<Input
							id="dpr-mesin"
							list="machine-choices"
							value={mesin}
							onChange={(e) => setMesin(e.target.value)}
							placeholder="Contoh: 1"
							required
						/>
						<datalist id="machine-choices">
							{machineChoices.map((mc) => (
								<option key={mc} value={mc} />
							))}
						</datalist>
					</div>

					<div className="space-y-1">
						<Label>Group / Lot Global</Label>
						<Input readOnly value={`${group || '-'} / ${lotGlobal}`} />
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-nwt">NWT (Jam)</Label>
						<Input
							id="dpr-nwt"
							type="number"
							step="0.1"
							value={nwtMp}
							onChange={(e) => setNwtMp(e.target.value)}
						/>
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-ot">OT (Jam)</Label>
						<Input
							id="dpr-ot"
							type="number"
							step="0.1"
							value={otMp}
							onChange={(e) => setOtMp(e.target.value)}
						/>
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-ct">CT MC (Detik)</Label>
						<Input
							id="dpr-ct"
							type="number"
							step="0.1"
							value={ctMc}
							onChange={(e) => setCtMc(e.target.value)}
						/>
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-cav">Cavity Standar / Aktual</Label>
						<div className="grid grid-cols-2 gap-2">
							<Input
								id="dpr-cav"
								type="number"
								step="1"
								value={cavity}
								onChange={(e) => setCavity(e.target.value)}
							/>
							<Input
								type="number"
								step="1"
								value={cavity2}
								onChange={(e) => setCavity2(e.target.value)}
							/>
						</div>
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-qty-ok">Qty OK (Pcs)</Label>
						<Input
							id="dpr-qty-ok"
							type="number"
							value={qtyOk}
							onChange={(e) => {
								setQtyOk(e.target.value);
								setReleases((prev) =>
									prev.map((r) => ({ ...r, qty: e.target.value })),
								);
							}}
							required
						/>
					</div>
					<div className="space-y-1">
						<Label htmlFor="dpr-runner">Runner (Kg)</Label>
						<Input
							id="dpr-runner"
							type="number"
							step="0.01"
							value={runner}
							onChange={(e) => setRunner(e.target.value)}
						/>
					</div>
					<div className="space-y-1 sm:col-span-2">
						<Label htmlFor="dpr-ket">Keterangan</Label>
						<Input
							id="dpr-ket"
							value={keterangan}
							onChange={(e) => setKeterangan(e.target.value)}
						/>
					</div>
				</CardContent>
			</Card>

			<Card className="bg-slate-50">
				<CardHeader className="pb-2">
					<CardTitle className="text-sm">Ringkasan Kalkulasi Otomatis</CardTitle>
				</CardHeader>
				<CardContent className="grid grid-cols-2 gap-3 text-sm sm:grid-cols-6">
					<div>
						<div className="text-xs text-slate-500">Target MC</div>
						<div className="font-semibold">{metrics.targetMc}</div>
					</div>
					<div>
						<div className="text-xs text-slate-500">Prod. Time (Jam)</div>
						<div className="font-semibold">{metrics.productionTime}</div>
					</div>
					<div>
						<div className="text-xs text-slate-500">Calc DT (Jam)</div>
						<div className="font-semibold">{metrics.calDt}</div>
					</div>
					<div>
						<div className="text-xs text-slate-500">Gross CT</div>
						<div className="font-semibold">{metrics.grossProd}</div>
					</div>
					<div>
						<div className="text-xs text-slate-500">Nett CT</div>
						<div className="font-semibold">{metrics.nettProd}</div>
					</div>
					<div>
						<div className="text-xs text-slate-500">NG / LT (Jam)</div>
						<div className="font-semibold">
							{totalQtyNg} / {totalLtHours.toFixed(2)}
						</div>
					</div>
				</CardContent>
			</Card>

			<div className="grid gap-4 md:grid-cols-2">
				<Card>
					<CardHeader className="flex flex-row items-center justify-between pb-2">
						<CardTitle className="text-sm">Detail Defect (NG)</CardTitle>
						<Button
							type="button"
							size="sm"
							variant="outline"
							onClick={() =>
								setDefects((prev) => [
									...prev,
									{
										nama: '',
										kategori: 'Appearance',
										qty: '0',
										satuan: 'Pcs',
										type: 'NG',
									},
								])
							}
						>
							<Plus className="mr-1 h-3.5 w-3.5" /> Tambah NG
						</Button>
					</CardHeader>
					<CardContent className="space-y-2">
						{defects.map((row, idx) => (
							<div key={idx} className="grid grid-cols-12 gap-2">
								<Input
									className="col-span-6"
									placeholder="Nama defect"
									value={row.nama}
									onChange={(e) =>
										setDefects((prev) =>
											prev.map((item, i) =>
												i === idx
													? { ...item, nama: e.target.value }
													: item,
											),
										)
									}
								/>
								<Input
									className="col-span-4"
									type="number"
									placeholder="Qty"
									value={row.qty}
									onChange={(e) =>
										setDefects((prev) =>
											prev.map((item, i) =>
												i === idx ? { ...item, qty: e.target.value } : item,
											),
										)
									}
								/>
								<Button
									type="button"
									size="icon"
									variant="ghost"
									className="col-span-2"
									onClick={() =>
										setDefects((prev) => prev.filter((_, i) => i !== idx))
									}
								>
									<Trash2 className="h-4 w-4 text-red-500" />
								</Button>
							</div>
						))}
					</CardContent>
				</Card>

				<Card>
					<CardHeader className="flex flex-row items-center justify-between pb-2">
						<CardTitle className="text-sm">
							Detail Loss Time (Jam, maks 8j/baris)
						</CardTitle>
						<Button
							type="button"
							size="sm"
							variant="outline"
							onClick={() =>
								setLosstimes((prev) => [
									...prev,
									{
										nama: '',
										kategori: 'Setting',
										qty: '0',
										satuan: 'Jam',
										type: 'LT',
									},
								])
							}
						>
							<Plus className="mr-1 h-3.5 w-3.5" /> Tambah LT
						</Button>
					</CardHeader>
					<CardContent className="space-y-2">
						{losstimes.map((row, idx) => (
							<div key={idx} className="grid grid-cols-12 gap-2">
								<Input
									className="col-span-6"
									placeholder="Jenis loss time"
									value={row.nama}
									onChange={(e) =>
										setLosstimes((prev) =>
											prev.map((item, i) =>
												i === idx
													? { ...item, nama: e.target.value }
													: item,
											),
										)
									}
								/>
								<Input
									className="col-span-4"
									type="number"
									step="0.1"
									max="8"
									placeholder="Jam"
									value={row.qty}
									onChange={(e) =>
										setLosstimes((prev) =>
											prev.map((item, i) =>
												i === idx ? { ...item, qty: e.target.value } : item,
											),
										)
									}
								/>
								<Button
									type="button"
									size="icon"
									variant="ghost"
									className="col-span-2"
									onClick={() =>
										setLosstimes((prev) => prev.filter((_, i) => i !== idx))
									}
								>
									<Trash2 className="h-4 w-4 text-red-500" />
								</Button>
							</div>
						))}
					</CardContent>
				</Card>
			</div>

			{cuttingTools.length > 0 && (
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Cutting Tools Digunakan</CardTitle>
					</CardHeader>
					<CardContent className="flex flex-wrap gap-2">
						{cuttingTools.slice(0, 30).map((tool) => {
							const idStr = String(tool.id);
							const active = selectedToolIds.includes(idStr);
							return (
								<Button
									key={idStr}
									type="button"
									size="sm"
									variant={active ? 'default' : 'outline'}
									onClick={() => toggleTool(idStr)}
								>
									{tool.label}
								</Button>
							);
						})}
					</CardContent>
				</Card>
			)}

			<div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-white p-4">
				<label className="flex items-center gap-2 text-sm">
					<input
						type="checkbox"
						checked={confirmDuplicate}
						onChange={(e) => setConfirmDuplicate(e.target.checked)}
					/>
					Konfirmasi duplikat (izinkan input ulang di mesin/shift/BOM yang sama)
				</label>
				<Button type="submit" disabled={submitting}>
					{submitting
						? 'Menyimpan...'
						: pwaMode
							? 'Simpan Offline & Sinkronkan'
							: 'Simpan DPR'}
				</Button>
			</div>
		</form>
	);
}
