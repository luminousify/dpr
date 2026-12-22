import { Head } from '@inertiajs/react';
import { Download, Eye, FileSpreadsheet } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl, csrfToken } from '@/lib/http';

interface Props {
	aktif: string;
	defaultMonth: number;
	defaultYear: number;
}

export default function ExportIndex({ aktif, defaultMonth, defaultYear }: Props) {
	const [month, setMonth] = useState(String(defaultMonth));
	const [year, setYear] = useState(String(defaultYear));
	const [shift, setShift] = useState('All');

	const months = [
		'Januari',
		'Februari',
		'Maret',
		'April',
		'Mei',
		'Juni',
		'Juli',
		'Agustus',
		'September',
		'Oktober',
		'November',
		'Desember',
	];

	return (
		<AppSidebarLayout title="Export Data DPR (.xlsx / CSV)" aktif={aktif}>
			<Head title="Export DPR" />

			<Card className="max-w-xl">
				<CardHeader>
					<CardTitle className="text-base">Pilih Periode Export</CardTitle>
					<CardDescription>
						Unduh workbook Excel (.xlsx) asli, CSV UTF-8, atau pratinjau tabel bulanan.
					</CardDescription>
				</CardHeader>
				<CardContent>
					<form method="POST" action={appUrl('c_export/index')} className="space-y-4">
						<input type="hidden" name="_token" value={csrfToken()} />
						<div className="grid gap-3 sm:grid-cols-3">
							<div className="space-y-1">
								<Label htmlFor="exp-month">Bulan</Label>
								<select
									id="exp-month"
									name="month"
									className="h-9 w-full rounded-md border bg-background px-3 text-sm"
									value={month}
									onChange={(e) => setMonth(e.target.value)}
								>
									{months.map((label, idx) => (
										<option key={label} value={String(idx + 1)}>
											{label}
										</option>
									))}
								</select>
							</div>
							<div className="space-y-1">
								<Label htmlFor="exp-year">Tahun</Label>
								<select
									id="exp-year"
									name="year"
									className="h-9 w-full rounded-md border bg-background px-3 text-sm"
									value={year}
									onChange={(e) => setYear(e.target.value)}
								>
									{[
										defaultYear - 2,
										defaultYear - 1,
										defaultYear,
										defaultYear + 1,
									].map((y) => (
										<option key={y} value={String(y)}>
											{y}
										</option>
									))}
								</select>
							</div>
							<div className="space-y-1">
								<Label htmlFor="exp-shift">Shift</Label>
								<select
									id="exp-shift"
									name="shift"
									className="h-9 w-full rounded-md border bg-background px-3 text-sm"
									value={shift}
									onChange={(e) => setShift(e.target.value)}
								>
									<option value="All">Semua Shift</option>
									<option value="1">Shift 1</option>
									<option value="2">Shift 2</option>
									<option value="3">Shift 3</option>
								</select>
							</div>
						</div>

						<div className="flex flex-wrap gap-2">
							<Button type="submit" name="export" value="1">
								<FileSpreadsheet className="mr-1.5 h-4 w-4" /> Export Excel (.xlsx)
							</Button>
							<Button type="submit" name="export_csv" value="1" variant="secondary">
								<Download className="mr-1.5 h-4 w-4" /> Export CSV
							</Button>
							<Button type="submit" name="view_export" value="1" variant="outline">
								<Eye className="mr-1.5 h-4 w-4" /> Pratinjau Data
							</Button>
						</div>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
