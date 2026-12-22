import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { appUrl, postForm } from '@/lib/http';
import type { SharedPageProps } from '@/types/dpr';

export default function OperatorLogin() {
	const { flash } = usePage<SharedPageProps>().props;
	const [nik, setNik] = useState('');
	const [password, setPassword] = useState('');
	const [divisi, setDivisi] = useState('');
	const [submitting, setSubmitting] = useState(false);

	const handleNikBlur = async () => {
		if (!nik.trim()) {
			setDivisi('');
			return;
		}
		const { data } = await postForm<{ divisi?: string } | null>(
			'c_operator/getDataDetail/t_operator/nik',
			{ id: nik.trim() },
		);
		setDivisi(data?.divisi ?? '');
	};

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		setSubmitting(true);
		router.post(
			appUrl('login_op/ceklogin'),
			{ nik, password, divisi },
			{ onFinish: () => setSubmitting(false) },
		);
	};

	return (
		<>
			<Head title="Operator Login" />
			<div className="flex min-h-screen items-center justify-center bg-sky-50 p-4 dark:bg-slate-950">
				<Card className="w-full max-w-md border-sky-200 dark:border-sky-900">
					<CardHeader className="text-center">
						<CardTitle className="text-2xl">DPR Online - Operator</CardTitle>
						<CardDescription>Login dengan NIK Operator aktif</CardDescription>
					</CardHeader>
					<CardContent>
						{(flash.gagal || flash.error) && (
							<Alert variant="destructive" className="mb-4">
								<AlertDescription>{flash.gagal || flash.error}</AlertDescription>
							</Alert>
						)}
						<form onSubmit={handleSubmit} className="space-y-4">
							<div className="space-y-1.5">
								<Label htmlFor="nik">NIK</Label>
								<Input
									id="nik"
									name="nik"
									value={nik}
									onChange={(e) => setNik(e.target.value)}
									onBlur={() => void handleNikBlur()}
									required
									autoFocus
								/>
							</div>
							<div className="space-y-1.5">
								<Label htmlFor="password">Password</Label>
								<Input
									id="password"
									name="password"
									type="password"
									value={password}
									onChange={(e) => setPassword(e.target.value)}
									required
								/>
							</div>
							<div className="space-y-1.5">
								<Label htmlFor="divisi">Divisi</Label>
								<Input
									id="divisi"
									name="divisi"
									value={divisi}
									onChange={(e) => setDivisi(e.target.value)}
									placeholder="Auto-detected from NIK"
								/>
							</div>
							<Button type="submit" className="w-full" disabled={submitting}>
								{submitting ? 'Signing in...' : 'Masuk'}
							</Button>
							<div className="text-center text-xs text-muted-foreground">
								<Link href={appUrl('')} className="hover:underline">
									Kembali ke Pilihan Portal
								</Link>
							</div>
						</form>
					</CardContent>
				</Card>
			</div>
		</>
	);
}
