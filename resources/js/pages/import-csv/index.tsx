import { Head, router } from '@inertiajs/react';
import { Download, Upload } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';

interface Props {
	aktif: string;
}

export default function ImportCsvIndex({ aktif }: Props) {
	const [file, setFile] = useState<File | null>(null);
	const [submitting, setSubmitting] = useState(false);

	const handleUpload = (e: FormEvent) => {
		e.preventDefault();
		if (!file) {
			return;
		}
		setSubmitting(true);
		router.post(appUrl('c_import_csv/upload_csv'), { csv_file: file } as never, {
			forceFormData: true,
			onFinish: () => setSubmitting(false),
		});
	};

	return (
		<AppSidebarLayout title="Import Data DPR dari CSV" aktif={aktif}>
			<Head title="Import CSV DPR" />

			<Card className="max-w-xl">
				<CardHeader>
					<CardTitle className="text-base">Unggah Berkas CSV</CardTitle>
					<CardDescription>
						Mendukung format desimal Indonesia (1.440,5) maupun standar (1440.5).
					</CardDescription>
				</CardHeader>
				<CardContent className="space-y-4">
					<form onSubmit={handleUpload} className="space-y-4">
						<div className="space-y-1">
							<Label htmlFor="csv-file">File CSV (maks 10MB)</Label>
							<Input
								id="csv-file"
								type="file"
								accept=".csv,text/csv"
								onChange={(e) => setFile(e.target.files?.[0] ?? null)}
								required
							/>
						</div>
						<div className="flex flex-wrap gap-2">
							<Button type="submit" disabled={!file || submitting}>
								<Upload className="mr-1.5 h-4 w-4" />
								{submitting ? 'Memproses...' : 'Unggah & Pratinjau'}
							</Button>
							<Button asChild variant="outline">
								<a href={appUrl('c_import_csv/download_template')}>
									<Download className="mr-1.5 h-4 w-4" /> Unduh Template CSV
								</a>
							</Button>
						</div>
					</form>
				</CardContent>
			</Card>
		</AppSidebarLayout>
	);
}
