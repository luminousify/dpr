import { Head, router } from '@inertiajs/react';
import { FileSpreadsheet } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	aktif: string;
	tahun: number;
	bulan: number;
	selectedCustomer: string;
	customers: string[];
	summary: GenericRow[];
}

function fmt(v: unknown): string {
	return typeof v === 'string' || typeof v === 'number' ? String(v) : '-';
}

export default function ProductMonthlyReport({
	aktif,
	tahun,
	bulan,
	selectedCustomer,
	customers,
	summary,
}: Props) {
	const [period, setPeriod] = useState(`${tahun}-${String(bulan).padStart(2, '0')}`);
	const [customer, setCustomer] = useState(selectedCustomer);

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_report/report_product_monthly'), {
			show: 'Show',
			tahun: period,
			customer,
		});
	};

	const exportHref = appUrl(
		`c_report/report_product_monthly_export?tahun=${tahun}&bulan=${bulan}&customer=${encodeURIComponent(customer)}`,
	);

	return (
		<AppSidebarLayout
			title={`Product Monthly Report (${tahun}-${String(bulan).padStart(2, '0')})`}
			aktif={aktif}
		>
			<Head title="Product Monthly Report" />

			<form onSubmit={handleSubmit} className="mb-4 flex flex-wrap items-center gap-2">
				<Input
					type="month"
					className="w-auto"
					value={period}
					onChange={(e) => setPeriod(e.target.value)}
				/>
				<select
					className="h-9 rounded-md border bg-background px-3 text-sm"
					value={customer}
					onChange={(e) => setCustomer(e.target.value)}
				>
					<option value="">Semua Customer</option>
					{customers.map((c) => (
						<option key={c} value={c}>
							{c}
						</option>
					))}
				</select>
				<Button type="submit" size="sm">
					Tampilkan
				</Button>
				<Button asChild size="sm" variant="secondary">
					<a href={exportHref}>
						<FileSpreadsheet className="mr-1.5 h-4 w-4" /> Export .xlsx
					</a>
				</Button>
			</form>

			<Card>
				<CardContent className="overflow-x-auto p-0">
					<table className="w-full text-left text-xs">
						<thead className="border-b bg-slate-100 text-slate-600 uppercase">
							<tr>
								<th className="px-3 py-2">Kode Product</th>
								<th className="px-3 py-2">Nama Product</th>
								<th className="px-3 py-2">Customer</th>
								<th className="px-3 py-2">Total OK</th>
								<th className="px-3 py-2">Total NG</th>
								<th className="px-3 py-2">Total LT</th>
								<th className="px-3 py-2">Runner</th>
							</tr>
						</thead>
						<tbody className="divide-y">
							{summary.map((r, i) => (
								<tr key={i}>
									<td className="px-3 py-2 font-medium">{fmt(r.kode_product)}</td>
									<td className="px-3 py-2">{fmt(r.nama_product)}</td>
									<td className="px-3 py-2">{fmt(r.customer)}</td>
									<td className="px-3 py-2">{fmt(r.total_ok)}</td>
									<td className="px-3 py-2">{fmt(r.total_ng)}</td>
									<td className="px-3 py-2">{fmt(r.total_lt)}</td>
									<td className="px-3 py-2">{fmt(r.total_runner)}</td>
								</tr>
							))}
						</tbody>
					</table>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
