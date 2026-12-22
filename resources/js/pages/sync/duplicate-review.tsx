import { Head, router } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';

interface DuplicateReviewRow {
	id: number;
	id_production: string;
	status: string;
	created_at?: string;
	summary: {
		tanggal: string;
		mesin: string;
		shift: string;
		id_bom: string;
		operator: string;
		qty_ok: string;
		qty_ng: string;
	};
}

interface Props {
	aktif: string;
	rows: DuplicateReviewRow[];
}

export default function SyncDuplicateReview({ aktif, rows }: Props) {
	return (
		<AppSidebarLayout title="Review Duplikat Antrean PWA" aktif={aktif}>
			<Head title="Review Duplikat PWA" />
			<Card>
				<CardHeader>
					<CardTitle className="flex items-center justify-between text-base">
						<span>Record Menunggu Persetujuan Kanit / Kasie</span>
						<Badge variant="secondary">{rows.length} antrean</Badge>
					</CardTitle>
				</CardHeader>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-sm">
						<thead className="border-b bg-slate-100 text-xs text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">ID Production</th>
								<th className="px-3 py-2">Tanggal</th>
								<th className="px-3 py-2">Shift / Mesin</th>
								<th className="px-3 py-2">BOM</th>
								<th className="px-3 py-2">Operator</th>
								<th className="px-3 py-2">OK / NG</th>
								<th className="px-3 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{rows.length === 0 ? (
								<tr>
									<td
										colSpan={7}
										className="px-3 py-6 text-center text-slate-500"
									>
										Tidak ada antrean duplikat yang menunggu review.
									</td>
								</tr>
							) : (
								rows.map((row) => (
									<tr key={row.id}>
										<td className="px-3 py-2 font-mono text-xs">
											{row.id_production}
										</td>
										<td className="px-3 py-2">{row.summary.tanggal}</td>
										<td className="px-3 py-2">
											Shift {row.summary.shift} / MC {row.summary.mesin}
										</td>
										<td className="px-3 py-2">{row.summary.id_bom}</td>
										<td className="px-3 py-2">{row.summary.operator}</td>
										<td className="px-3 py-2">
											{row.summary.qty_ok} / {row.summary.qty_ng}
										</td>
										<td className="flex gap-2 px-3 py-2">
											<Button
												size="sm"
												onClick={() =>
													router.post(
														appUrl(
															`c_sync/approve_duplicate/${row.id}`,
														),
													)
												}
											>
												<Check className="mr-1 h-3.5 w-3.5" /> Setujui
											</Button>
											<Button
												size="sm"
												variant="destructive"
												onClick={() =>
													router.post(
														appUrl(`c_sync/reject_duplicate/${row.id}`),
													)
												}
											>
												<X className="mr-1 h-3.5 w-3.5" /> Tolak
											</Button>
										</td>
									</tr>
								))
							)}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
