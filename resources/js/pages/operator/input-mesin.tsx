import { Head } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { OperatorLayout } from '@/layouts/operator-layout';
import { postForm } from '@/lib/http';

interface PlanItem {
	kp_pr: string;
	nama_produk: string;
	material_name: string;
	prod_qty: string | number;
	no_mesin: string;
	cavity: string | number;
	id_bom: string;
	cyt_mc: string | number;
}

export default function OperatorInputMesin() {
	const [date, setDate] = useState(() => new Date().toISOString().slice(0, 10));
	const [plans, setPlans] = useState<PlanItem[]>([]);
	const [loading, setLoading] = useState(false);

	const handleSearch = async (e: FormEvent) => {
		e.preventDefault();
		setLoading(true);
		try {
			const res = await postForm<PlanItem[]>('c_operator/check_prod_plan', { date });
			setPlans(Array.isArray(res.data) ? res.data : []);
		} finally {
			setLoading(false);
		}
	};

	return (
		<OperatorLayout title="Production Plan Harian">
			<Head title="Cek Production Plan" />
			<Card className="mb-4">
				<CardHeader>
					<CardTitle className="text-base">Filter Tanggal Produksi</CardTitle>
				</CardHeader>
				<CardContent>
					<form
						onSubmit={(e) => void handleSearch(e)}
						className="flex flex-wrap items-end gap-3"
					>
						<div className="space-y-1">
							<Label htmlFor="plan-date">Tanggal</Label>
							<Input
								id="plan-date"
								type="date"
								value={date}
								onChange={(e) => setDate(e.target.value)}
							/>
						</div>
						<Button type="submit" disabled={loading}>
							{loading ? 'Memuat...' : 'Cek Plan'}
						</Button>
					</form>
				</CardContent>
			</Card>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-sm">
						<thead className="border-b bg-slate-100 text-xs text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Mesin</th>
								<th className="px-3 py-2">BOM / Produk</th>
								<th className="px-3 py-2">Material</th>
								<th className="px-3 py-2">Qty Plan</th>
								<th className="px-3 py-2">Cavity</th>
								<th className="px-3 py-2">CT MC</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{plans.length === 0 ? (
								<tr>
									<td
										colSpan={6}
										className="px-3 py-6 text-center text-slate-500"
									>
										Belum ada data production plan untuk tanggal dipilih.
									</td>
								</tr>
							) : (
								plans.map((p, idx) => (
									<tr key={`${p.id_bom}-${idx}`}>
										<td className="px-3 py-2 font-medium">{p.no_mesin}</td>
										<td className="px-3 py-2">{p.kp_pr}</td>
										<td className="px-3 py-2">{p.material_name}</td>
										<td className="px-3 py-2">{p.prod_qty}</td>
										<td className="px-3 py-2">{p.cavity}</td>
										<td className="px-3 py-2">{p.cyt_mc}</td>
									</tr>
								))
							)}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</OperatorLayout>
	);
}
