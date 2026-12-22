import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import {
	buildIdProduction,
	buildLotGlobal,
	calculateDprMetrics,
	getGroupFromKanit,
} from '@/pwa/calculator';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	kanit: GenericRow[];
	operators: GenericRow[];
}

export default function DprCreate({ aktif, kanit, operators }: Props) {
	const [tanggal, setTanggal] = useState(() => new Date().toISOString().slice(0, 10));
	const [shift, setShift] = useState('1');
	const [mesin, setMesin] = useState('1');
	const [idBom, setIdBom] = useState('');
	const [operator, setOperator] = useState('');
	const [selectedKanit, setSelectedKanit] = useState('');
	const [nwtMp, setNwtMp] = useState('8');
	const [otMp, setOtMp] = useState('0');
	const [ctMc, setCtMc] = useState('30');
	const [cavity, setCavity] = useState('1');
	const [qtyOk, setQtyOk] = useState('0');
	const [qtyNg, setQtyNg] = useState('0');
	const [qtyLt, setQtyLt] = useState('0');
	const [runner, setRunner] = useState('0');
	const [keterangan, setKeterangan] = useState('');

	const metrics = calculateDprMetrics({
		ctMc: Number.parseFloat(ctMc) || 0,
		ctQuo: Number.parseFloat(ctMc) || 0,
		cavity: Number.parseFloat(cavity) || 1,
		cavity2: Number.parseFloat(cavity) || 1,
		nwtMp: Number.parseFloat(nwtMp) || 0,
		otMp: Number.parseFloat(otMp) || 0,
		qtyOk: Number.parseFloat(qtyOk) || 0,
		qtyNg: Number.parseFloat(qtyNg) || 0,
		lossTimeHours: Number.parseFloat(qtyLt) || 0,
	});

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		const idProduction = buildIdProduction(tanggal, idBom || '0');
		router.post(appUrl('c_dpr/add'), {
			id_production: idProduction,
			lotGlobalSave: buildLotGlobal(tanggal, mesin, shift),
			runner,
			user: [
				{
					tanggal,
					shift,
					mesin,
					id_bom: idBom,
					operator,
					kanit: selectedKanit,
					group: getGroupFromKanit(selectedKanit),
					nwt_mp: nwtMp,
					ot_mp: otMp,
					ct_mc: ctMc,
					ct_mc_aktual: ctMc,
					cavity,
					cavity2: cavity,
					qty_ok: qtyOk,
					qty_ng: qtyNg,
					qty_lt: qtyLt,
					target_mc: String(metrics.targetMc),
					production_time: String(metrics.productionTime),
					nett_prod: String(metrics.nettProd),
					gross_prod: String(metrics.grossProd),
					keterangan,
				},
			],
		} as never);
	};

	return (
		<AppSidebarLayout title="Tambah Data DPR" aktif={aktif}>
			<Head title="Tambah DPR" />
			<Card>
				<CardHeader>
					<CardTitle className="text-base">Form Input DPR Admin</CardTitle>
				</CardHeader>
				<CardContent>
					<form
						onSubmit={handleSubmit}
						className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
					>
						<div className="space-y-1">
							<Label htmlFor="c-tgl">Tanggal</Label>
							<Input
								id="c-tgl"
								type="date"
								value={tanggal}
								onChange={(e) => setTanggal(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-shift">Shift</Label>
							<select
								id="c-shift"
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
							<Label htmlFor="c-mc">No. Mesin</Label>
							<Input
								id="c-mc"
								value={mesin}
								onChange={(e) => setMesin(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-bom">ID BOM</Label>
							<Input
								id="c-bom"
								value={idBom}
								onChange={(e) => setIdBom(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-op">Operator</Label>
							<Input
								id="c-op"
								list="op-list"
								value={operator}
								onChange={(e) => setOperator(e.target.value)}
							/>
							<datalist id="op-list">
								{operators.map((o, i) => (
									<option
										key={i}
										value={
											typeof o.nama_operator === 'string'
												? o.nama_operator
												: ''
										}
									/>
								))}
							</datalist>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-kanit">Kanit</Label>
							<select
								id="c-kanit"
								className="h-9 w-full rounded-md border bg-background px-3 text-sm"
								value={selectedKanit}
								onChange={(e) => setSelectedKanit(e.target.value)}
							>
								<option value="">-- Pilih Kanit --</option>
								{kanit.map((k, i) => {
									const name =
										typeof k.nama_operator === 'string' ? k.nama_operator : '';
									return (
										<option key={i} value={name}>
											{name}
										</option>
									);
								})}
							</select>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-nwt">NWT (Jam)</Label>
							<Input
								id="c-nwt"
								type="number"
								step="0.1"
								value={nwtMp}
								onChange={(e) => setNwtMp(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-ot">OT (Jam)</Label>
							<Input
								id="c-ot"
								type="number"
								step="0.1"
								value={otMp}
								onChange={(e) => setOtMp(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-ct">CT MC / Cavity</Label>
							<div className="grid grid-cols-2 gap-2">
								<Input
									id="c-ct"
									type="number"
									step="0.1"
									value={ctMc}
									onChange={(e) => setCtMc(e.target.value)}
								/>
								<Input
									type="number"
									value={cavity}
									onChange={(e) => setCavity(e.target.value)}
								/>
							</div>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-ok">Qty OK</Label>
							<Input
								id="c-ok"
								type="number"
								value={qtyOk}
								onChange={(e) => setQtyOk(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-ng">Qty NG</Label>
							<Input
								id="c-ng"
								type="number"
								value={qtyNg}
								onChange={(e) => setQtyNg(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-lt">Loss Time (Jam)</Label>
							<Input
								id="c-lt"
								type="number"
								step="0.1"
								value={qtyLt}
								onChange={(e) => setQtyLt(e.target.value)}
							/>
						</div>
						<div className="space-y-1">
							<Label htmlFor="c-run">Runner (Kg)</Label>
							<Input
								id="c-run"
								type="number"
								step="0.01"
								value={runner}
								onChange={(e) => setRunner(e.target.value)}
							/>
						</div>
						<div className="space-y-1 sm:col-span-2">
							<Label htmlFor="c-ket">Keterangan</Label>
							<Input
								id="c-ket"
								value={keterangan}
								onChange={(e) => setKeterangan(e.target.value)}
							/>
						</div>
						<div className="flex justify-end sm:col-span-2 lg:col-span-3">
							<Button type="submit">Simpan DPR</Button>
						</div>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
