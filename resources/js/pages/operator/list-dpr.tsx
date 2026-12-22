import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { OperatorLayout } from '@/layouts/operator-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	records: GenericRow[];
}

function text(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function OperatorListDpr({ records }: Props) {
	return (
		<OperatorLayout title="Daftar DPR Operator">
			<Head title="Daftar DPR Operator" />
			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-sm">
						<thead className="border-b bg-slate-100 text-xs text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Tanggal</th>
								<th className="px-3 py-2">Shift</th>
								<th className="px-3 py-2">Mesin</th>
								<th className="px-3 py-2">BOM</th>
								<th className="px-3 py-2">OK</th>
								<th className="px-3 py-2">NG</th>
								<th className="px-3 py-2">Aksi</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{records.length === 0 ? (
								<tr>
									<td
										colSpan={7}
										className="px-3 py-6 text-center text-slate-500"
									>
										Belum ada riwayat input DPR.
									</td>
								</tr>
							) : (
								records.map((r, idx) => {
									const idProd = text(r.id_production);
									return (
										<tr key={`${idProd}-${idx}`}>
											<td className="px-3 py-2">{text(r.tanggal)}</td>
											<td className="px-3 py-2">{text(r.shift)}</td>
											<td className="px-3 py-2">{text(r.mesin)}</td>
											<td className="px-3 py-2">
												{text(r.nama_bom || r.id_bom)}
											</td>
											<td className="px-3 py-2">{text(r.qty_ok)}</td>
											<td className="px-3 py-2">{text(r.qty_ng)}</td>
											<td className="px-3 py-2">
												<Button asChild size="sm" variant="outline">
													<Link
														href={appUrl(
															`login_op/view_dpr_detail/${idProd}`,
														)}
													>
														Detail
													</Link>
												</Button>
											</td>
										</tr>
									);
								})
							)}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</OperatorLayout>
	);
}
