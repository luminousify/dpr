import { Head, Link } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { OperatorLayout } from '@/layouts/operator-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	idProduction: string;
	production: GenericRow | null;
	releases: GenericRow[];
	defects: GenericRow[];
	losstimes: GenericRow[];
	cuttingTools: GenericRow[];
}

function strVal(v: unknown): string {
	if (typeof v === 'string' || typeof v === 'number') {
		return String(v);
	}
	return '-';
}

export default function OperatorReceipt({
	idProduction,
	production,
	releases,
	defects,
	losstimes,
	cuttingTools,
}: Props) {
	return (
		<OperatorLayout title="Bukti Input DPR">
			<Head title={`Bukti Input ${idProduction}`} />

			<Card className="mb-4 border-emerald-200">
				<CardHeader>
					<CardTitle className="flex items-center gap-2 text-base text-emerald-700">
						<CheckCircle2 className="h-5 w-5" />
						Produksi Tersimpan: {idProduction}
					</CardTitle>
				</CardHeader>
				<CardContent className="grid gap-2 text-sm sm:grid-cols-3">
					<div>
						Tanggal: <strong>{strVal(production?.tanggal)}</strong>
					</div>
					<div>
						Shift: <strong>{strVal(production?.shift)}</strong>
					</div>
					<div>
						Mesin: <strong>{strVal(production?.mesin)}</strong>
					</div>
					<div>
						Operator: <strong>{strVal(production?.operator)}</strong>
					</div>
					<div>
						Kanit: <strong>{strVal(production?.kanit)}</strong>
					</div>
					<div>
						Lot Global: <strong>{strVal(production?.lot_global)}</strong>
					</div>
					<div>
						Qty OK: <strong>{strVal(production?.qty_ok)}</strong>
					</div>
					<div>
						Qty NG: <strong>{strVal(production?.qty_ng)}</strong>
					</div>
					<div>
						Loss Time: <strong>{strVal(production?.qty_lt)} Jam</strong>
					</div>
				</CardContent>
			</Card>

			<div className="mb-4 grid gap-4 md:grid-cols-3">
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">
							Release Produk ({releases.length})
						</CardTitle>
					</CardHeader>
					<CardContent className="space-y-1 text-xs">
						{releases.map((r, i) => (
							<div key={i} className="flex justify-between">
								<span>{strVal(r.nama_product || r.id_product)}</span>
								<strong>{strVal(r.qty)}</strong>
							</div>
						))}
					</CardContent>
				</Card>
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Defect / NG ({defects.length})</CardTitle>
					</CardHeader>
					<CardContent className="space-y-1 text-xs">
						{defects.map((d, i) => (
							<div key={i} className="flex justify-between">
								<span>{strVal(d.nama)}</span>
								<strong>{strVal(d.qty)}</strong>
							</div>
						))}
					</CardContent>
				</Card>
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">
							Loss Time ({losstimes.length}) / Tools ({cuttingTools.length})
						</CardTitle>
					</CardHeader>
					<CardContent className="space-y-1 text-xs">
						{losstimes.map((l, i) => (
							<div key={i} className="flex justify-between">
								<span>{strVal(l.nama)}</span>
								<strong>{strVal(l.qty)}</strong>
							</div>
						))}
						{cuttingTools.map((t, i) => (
							<div key={`t-${i}`} className="text-slate-600">
								Tool: {strVal(t.code)}
							</div>
						))}
					</CardContent>
				</Card>
			</div>

			<div className="flex gap-2">
				<Button asChild>
					<Link href={appUrl('login_op/input_dpr')}>Input DPR Lagi</Link>
				</Button>
				<Button asChild variant="outline">
					<Link href={appUrl('login_op/list_dpr')}>Lihat Daftar DPR</Link>
				</Button>
			</div>
		</OperatorLayout>
	);
}
