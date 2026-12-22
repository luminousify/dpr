import { Link, router, usePage } from '@inertiajs/react';
import { KeyRound, LogOut, Wifi, WifiOff } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { appUrl } from '@/lib/http';
import type { SharedPageProps } from '@/types/dpr';

interface OperatorLayoutProps {
	title: string;
	pendingCount?: number;
	authExpired?: boolean;
	children: ReactNode;
}

export function OperatorLayout({
	title,
	pendingCount = 0,
	authExpired = false,
	children,
}: OperatorLayoutProps) {
	const { auth, flash } = usePage<SharedPageProps>().props;
	const operator = auth.operator;
	const [online, setOnline] = useState(
		typeof navigator !== 'undefined' ? navigator.onLine : true,
	);

	useEffect(() => {
		const onOnline = () => setOnline(true);
		const onOffline = () => setOnline(false);
		window.addEventListener('online', onOnline);
		window.addEventListener('offline', onOffline);

		return () => {
			window.removeEventListener('online', onOnline);
			window.removeEventListener('offline', onOffline);
		};
	}, []);

	const successText = flash.success || flash.success_change_password;
	const errorText = flash.error || flash.gagal || flash.salah || flash.sama || flash.tidak_sama;

	return (
		<div className="min-h-screen bg-slate-50 dark:bg-slate-950">
			<header className="sticky top-0 z-30 border-b bg-sky-600 text-white shadow-xs">
				<div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
					<div className="flex items-center gap-2.5">
						<Link
							href={appUrl('login_op/input')}
							className="text-lg font-bold tracking-tight"
						>
							DPR ONLINE
						</Link>
						<Badge
							variant={online ? 'secondary' : 'destructive'}
							className="flex items-center gap-1 text-xs"
						>
							{online ? (
								<Wifi className="h-3 w-3" />
							) : (
								<WifiOff className="h-3 w-3" />
							)}
							{online ? 'Online' : 'Offline'}
						</Badge>
						{pendingCount > 0 && (
							<Badge
								id="pwa-pending-badge"
								variant={authExpired ? 'destructive' : 'secondary'}
								className="text-xs"
								title={
									authExpired
										? 'Sesi habis - silakan login ulang untuk sync'
										: 'Record tersimpan lokal, belum tersinkron ke server'
								}
							>
								Pending: <span id="pwa-pending-count">{pendingCount}</span>
							</Badge>
						)}
					</div>
					<div className="flex items-center gap-2 text-xs">
						{operator && (
							<span className="hidden font-medium sm:inline">
								{operator.nama_operator} ({operator.divisi})
							</span>
						)}
						<Button asChild size="sm" variant="secondary">
							<Link href={appUrl('login_op/change_password')}>
								<KeyRound className="h-3.5 w-3.5 sm:mr-1" />
								<span className="hidden sm:inline">Password</span>
							</Link>
						</Button>
						<Button
							type="button"
							size="sm"
							variant="destructive"
							onClick={() => router.post(appUrl('login_op/logout'))}
						>
							<LogOut className="h-3.5 w-3.5 sm:mr-1" />
							<span className="hidden sm:inline">Logout</span>
						</Button>
					</div>
				</div>
			</header>

			<main className="mx-auto max-w-5xl p-4">
				<div className="mb-4 flex items-center justify-between">
					<h1 className="text-xl font-semibold text-slate-900 dark:text-slate-100">
						{title}
					</h1>
					<Link
						href={appUrl('login_op/input')}
						className="text-xs font-medium text-sky-700 hover:underline dark:text-sky-400"
					>
						Menu Operator
					</Link>
				</div>

				{successText && (
					<Alert className="mb-4 border-emerald-200 bg-emerald-50 text-emerald-900">
						<AlertDescription>{successText}</AlertDescription>
					</Alert>
				)}
				{errorText && (
					<Alert variant="destructive" className="mb-4">
						<AlertDescription>{errorText}</AlertDescription>
					</Alert>
				)}

				{children}
			</main>
		</div>
	);
}
