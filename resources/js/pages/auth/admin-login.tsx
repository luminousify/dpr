import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { appUrl, postForm } from '@/lib/http';
import type { SharedPageProps } from '@/types/dpr';

export default function AdminLogin() {
	const { flash } = usePage<SharedPageProps>().props;
	const [user, setUser] = useState('');
	const [pass, setPass] = useState('');
	const [divisi, setDivisi] = useState('');
	const [submitting, setSubmitting] = useState(false);

	const handleUserBlur = async () => {
		if (!user.trim()) {
			setDivisi('');
			return;
		}
		const { data } = await postForm<{ divisi?: string } | null>(
			'login_control/getDataDetail/user/user_name',
			{ id: user.trim() },
		);
		setDivisi(data?.divisi ?? '');
	};

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		setSubmitting(true);
		router.post(
			appUrl('login_control'),
			{ user, pass, divisi },
			{ onFinish: () => setSubmitting(false) },
		);
	};

	return (
		<>
			<Head title="Admin Login" />
			<div className="flex min-h-screen items-center justify-center bg-slate-100 p-4 dark:bg-slate-950">
				<Card className="w-full max-w-md">
					<CardHeader className="text-center">
						<CardTitle className="text-2xl">DPR Report Login</CardTitle>
						<CardDescription>
							Masuk sebagai Admin, Kasie, Kanit, PPIC, TM, QA, atau Mixer
						</CardDescription>
					</CardHeader>
					<CardContent>
						{flash.error && (
							<Alert variant="destructive" className="mb-4">
								<AlertDescription>{flash.error}</AlertDescription>
							</Alert>
						)}
						<form onSubmit={handleSubmit} className="space-y-4">
							<div className="space-y-1.5">
								<Label htmlFor="user">Username</Label>
								<Input
									id="user"
									name="user"
									value={user}
									onChange={(e) => setUser(e.target.value)}
									onBlur={() => void handleUserBlur()}
									required
									autoFocus
								/>
							</div>
							<div className="space-y-1.5">
								<Label htmlFor="pass">Password</Label>
								<Input
									id="pass"
									name="pass"
									type="password"
									value={pass}
									onChange={(e) => setPass(e.target.value)}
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
									placeholder="Auto-detected from username"
								/>
							</div>
							<Button type="submit" className="w-full" disabled={submitting}>
								{submitting ? 'Signing in...' : 'Login'}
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
