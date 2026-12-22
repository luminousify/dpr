import { Head, Link } from '@inertiajs/react';
import { ClipboardList, Cpu, FilePlus2, KeyRound, WifiOff } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { OperatorLayout } from '@/layouts/operator-layout';
import { appUrl } from '@/lib/http';
import {
	flushPendingQueue,
	initPwaSyncEngine,
	subscribeSyncStatus,
	type SyncStatusSnapshot,
} from '@/pwa/sync';

export default function OperatorMenu() {
	const [syncState, setSyncState] = useState<SyncStatusSnapshot>({
		pendingCount: 0,
		syncing: false,
		authExpired: false,
		lastSyncedAt: null,
		lastError: null,
	});

	useEffect(() => {
		const unsub = subscribeSyncStatus(setSyncState);
		const cleanup = initPwaSyncEngine();
		return () => {
			unsub();
			cleanup();
		};
	}, []);

	const items = [
		{
			title: 'Input DPR Online',
			description: 'Form input produksi harian langsung ke server.',
			href: appUrl('login_op/input_dpr'),
			icon: FilePlus2,
		},
		{
			title: 'Input DPR PWA (Offline-First)',
			description: 'Simpan lokal ke perangkat lalu sinkronisasi otomatis saat online.',
			href: appUrl('login_op/input_dpr_pwa'),
			icon: WifiOff,
		},
		{
			title: 'Daftar DPR Saya',
			description: 'Lihat riwayat input produksi yang pernah Anda kirim.',
			href: appUrl('login_op/list_dpr'),
			icon: ClipboardList,
		},
		{
			title: 'Input Mesin & Production Plan',
			description: 'Cek jadwal produksi harian per mesin.',
			href: appUrl('login_op/input_mesin'),
			icon: Cpu,
		},
		{
			title: 'Ubah Password',
			description: 'Perbarui kata sandi akun operator Anda.',
			href: appUrl('login_op/change_password'),
			icon: KeyRound,
		},
	];

	return (
		<OperatorLayout
			title="Menu Operator"
			pendingCount={syncState.pendingCount}
			authExpired={syncState.authExpired}
		>
			<Head title="Menu Operator - DPR" />

			{syncState.pendingCount > 0 && (
				<Card className="mb-4 border-amber-300 bg-amber-50">
					<CardContent className="flex flex-wrap items-center justify-between gap-2 p-4 text-sm text-amber-950">
						<span>
							Ada <strong>{syncState.pendingCount}</strong> data DPR tersimpan lokal
							menunggu sinkronisasi.
						</span>
						<Button
							size="sm"
							disabled={syncState.syncing}
							onClick={() => void flushPendingQueue()}
						>
							{syncState.syncing ? 'Menyinkronkan...' : 'Sinkronkan Sekarang'}
						</Button>
					</CardContent>
				</Card>
			)}

			<div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
				{items.map((item) => {
					const Icon = item.icon;
					return (
						<Card key={item.href} className="transition hover:border-sky-400">
							<CardHeader className="pb-2">
								<CardTitle className="flex items-center gap-2 text-base">
									<Icon className="h-4 w-4 text-sky-600" />
									{item.title}
								</CardTitle>
								<CardDescription>{item.description}</CardDescription>
							</CardHeader>
							<CardContent>
								<Button asChild className="w-full" variant="outline">
									<Link href={item.href}>Buka</Link>
								</Button>
							</CardContent>
						</Card>
					);
				})}
			</div>
		</OperatorLayout>
	);
}
