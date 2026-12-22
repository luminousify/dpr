import { Head, Link } from '@inertiajs/react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';

interface Props {
	aktif: string;
	result: {
		success: number;
		failed: number;
		total_rows: number;
		errors: string[];
		warnings: string[];
	};
}

export default function ImportCsvResult({ aktif, result }: Props) {
	return (
		<AppSidebarLayout title="Hasil Import CSV" aktif={aktif}>
			<Head title="Hasil Import CSV" />

			<Card className="mb-4">
				<CardHeader>
					<CardTitle className="text-base">Ringkasan Import</CardTitle>
				</CardHeader>
				<CardContent className="grid gap-3 text-sm sm:grid-cols-3">
					<div>
						Total Baris: <strong>{result.total_rows}</strong>
					</div>
					<div className="text-emerald-700">
						Berhasil: <strong>{result.success}</strong>
					</div>
					<div className="text-red-700">
						Gagal: <strong>{result.failed}</strong>
					</div>
				</CardContent>
			</Card>

			{result.warnings.length > 0 && (
				<Alert className="mb-4 border-amber-300 bg-amber-50 text-amber-950">
					<AlertDescription>
						<div className="mb-1 font-semibold">
							Peringatan Rekonsiliasi NG ({result.warnings.length}):
						</div>
						<ul className="list-disc space-y-1 pl-4 text-xs">
							{result.warnings.map((w, idx) => (
								<li key={idx}>{w}</li>
							))}
						</ul>
					</AlertDescription>
				</Alert>
			)}

			{result.errors.length > 0 && (
				<Alert variant="destructive" className="mb-4">
					<AlertDescription>
						<div className="mb-1 font-semibold">Error ({result.errors.length}):</div>
						<ul className="list-disc space-y-1 pl-4 text-xs">
							{result.errors.map((err, idx) => (
								<li key={idx}>{err}</li>
							))}
						</ul>
					</AlertDescription>
				</Alert>
			)}

			<div className="flex gap-2">
				<Button asChild>
					<Link href={appUrl('c_dpr/dpr')}>Lihat Data DPR</Link>
				</Button>
				<Button asChild variant="outline">
					<Link href={appUrl('c_import_csv/index')}>Import Lagi</Link>
				</Button>
			</div>
		</AppSidebarLayout>
	);
}
