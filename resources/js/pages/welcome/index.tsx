import { Head, Link } from '@inertiajs/react';
import { BarChart3, ClipboardList } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { appUrl } from '@/lib/http';

export default function WelcomeIndex() {
	return (
		<>
			<Head title="Welcome" />
			<div className="flex min-h-screen flex-col items-center justify-center bg-gradient-to-br from-slate-50 via-sky-50 to-slate-100 p-6 dark:from-slate-950 dark:via-slate-900 dark:to-slate-950">
				<div className="mb-8 text-center">
					<img
						src={appUrl('assets/images/logo.png')}
						alt="DPR Injection"
						className="mx-auto mb-4 h-12 w-auto"
					/>
					<h1 className="text-3xl font-bold tracking-tight text-slate-900 dark:text-slate-50">
						Daily Production Report (DPR)
					</h1>
					<p className="mt-2 text-sm text-muted-foreground">
						Injection Molding Production Recording &amp; Analytics
					</p>
				</div>

				<div className="grid w-full max-w-2xl gap-6 md:grid-cols-2">
					<Card className="border-sky-200/80 shadow-sm transition-shadow hover:shadow-md dark:border-sky-900/50">
						<CardHeader>
							<div className="mb-2 flex h-11 w-11 items-center justify-center rounded-lg bg-sky-100 text-sky-700 dark:bg-sky-950 dark:text-sky-300">
								<ClipboardList className="h-6 w-6" />
							</div>
							<CardTitle>DPR ONLINE</CardTitle>
							<CardDescription>
								Shop-floor Operator portal with offline-first PWA shift recording.
							</CardDescription>
						</CardHeader>
						<CardContent>
							<Button asChild className="w-full">
								<Link href={appUrl('login_op')}>Masuk Portal Operator</Link>
							</Button>
						</CardContent>
					</Card>

					<Card className="border-indigo-200/80 shadow-sm transition-shadow hover:shadow-md dark:border-indigo-900/50">
						<CardHeader>
							<div className="mb-2 flex h-11 w-11 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
								<BarChart3 className="h-6 w-6" />
							</div>
							<CardTitle>DPR REPORT</CardTitle>
							<CardDescription>
								Admin, Kanit, Kasie, PPIC, QA, TM, and Mixer operations &amp;
								analytics.
							</CardDescription>
						</CardHeader>
						<CardContent>
							<Button asChild variant="secondary" className="w-full">
								<Link href={appUrl('login_control')}>
									Masuk Portal Admin / Report
								</Link>
							</Button>
						</CardContent>
					</Card>
				</div>
			</div>
		</>
	);
}
