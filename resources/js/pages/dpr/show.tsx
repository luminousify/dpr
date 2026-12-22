import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	idProduction: string;
	production: GenericRow | null;
	releases: GenericRow[];
	defects: GenericRow[];
	losstimes: GenericRow[];
	cuttingTools: GenericRow[];
}

function val(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function DprShow({
	aktif,
	idProduction,
	production,
	releases,
	defects,
	losstimes,
	cuttingTools,
}: Props) {
	return (
		<AppSidebarLayout title={`Detail DPR ${idProduction}`} aktif={aktif}>
			<Head title={`Detail DPR ${idProduction}`} />

			<Card className="mb-4">
				<CardHeader>
					<CardTitle className="text-base">Informasi Produksi</CardTitle>
				</CardHeader>
				<CardContent className="grid gap-2 text-sm sm:grid-cols-3">
					<div>
						Tanggal: <strong>{val(production?.tanggal)}</strong>
					</div>
					<div>
						Shift: <strong>{val(production?.shift)}</strong>
					</div>
					<div>
						Mesin: <strong>{val(production?.mesin)}</strong>
					</div>
					<div>
						Operator: <strong>{val(production?.operator)}</strong>
					</div>
					<div>
						Kanit: <strong>{val(production?.kanit)}</strong>
					</div>
					<div>
						Qty OK / NG / LT:{' '}
						<strong>
							{val(production?.qty_ok)} / {val(production?.qty_ng)} /{' '}
							{val(production?.qty_lt)}
						</strong>
					</div>
					<div>
						Gross / Nett CT:{' '}
						<strong>
							{val(production?.gross_prod)} / {val(production?.nett_prod)}
						</strong>
					</div>
					<div>
						Runner: <strong>{val(production?.runner)}</strong>
					</div>
					<div>
						Keterangan: <strong>{val(production?.keterangan)}</strong>
					</div>
				</CardContent>
			</Card>

			<div className="mb-4 grid gap-4 md:grid-cols-3">
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Release ({releases.length})</CardTitle>
					</CardHeader>
					<CardContent className="space-y-1 text-xs">
						{releases.map((r, i) => (
							<div key={i} className="flex justify-between">
								<span>{val(r.nama_product || r.id_product)}</span>
								<strong>{val(r.qty)}</strong>
							</div>
						))}
					</CardContent>
				</Card>
				<Card>
					<CardHeader className="pb-2">
						<CardTitle className="text-sm">Defect NG ({defects.length})</CardTitle>
					</CardHeader>
					<CardContent className="space-y-1 text-xs">
						{defects.map((d, i) => (
							<div key={i} className="flex justify-between">
								<span>{val(d.nama)}</span>
								<strong>{val(d.qty)}</strong>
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
								<span>{val(l.nama)}</span>
								<strong>{val(l.qty)}</strong>
							</div>
						))}
						{cuttingTools.map((t, i) => (
							<div key={`ct-${i}`} className="text-slate-600">
								Tool: {val(t.code)}
							</div>
						))}
					</CardContent>
				</Card>
			</div>

			<div className="flex gap-2">
				<Button asChild variant="outline">
					<Link href={appUrl('c_dpr/dpr')}>Kembali ke DPR</Link>
				</Button>
				<Button asChild>
					<Link href={appUrl(`c_new/edit_production_reporting_op/${idProduction}`)}>
						Edit
					</Link>
				</Button>
			</div>
		</AppSidebarLayout>
	);
}
