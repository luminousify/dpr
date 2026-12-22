import { Head } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { OperatorDprForm } from '@/components/operator-dpr-form';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { OperatorLayout } from '@/layouts/operator-layout';
import { verifyPwaSession } from '@/pwa/auth';
import {
	flushPendingQueue,
	initPwaSyncEngine,
	subscribeSyncStatus,
	type SyncStatusSnapshot,
} from '@/pwa/sync';
import type { GenericRow } from '@/types/dpr';

interface Props {
	kanit: GenericRow[];
}

export default function OperatorInputDprPwa({ kanit }: Props) {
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
		void verifyPwaSession();
		return () => {
			unsub();
			cleanup();
		};
	}, []);

	return (
		<OperatorLayout
			title="Input DPR PWA (Offline-First)"
			pendingCount={syncState.pendingCount}
			authExpired={syncState.authExpired}
		>
			<Head title="Input DPR PWA" />

			<Card className="mb-4 border-sky-200 bg-sky-50">
				<CardContent className="flex flex-wrap items-center justify-between gap-2 p-3 text-xs text-sky-950">
					<div>
						<strong>Mode Offline-First:</strong> Data langsung tersimpan di perangkat
						(IndexedDB) lalu dikirim ke antrean server saat koneksi tersedia.
						{syncState.lastError && (
							<div className="mt-1 text-red-700">{syncState.lastError}</div>
						)}
					</div>
					<Button
						type="button"
						size="sm"
						variant="secondary"
						disabled={syncState.syncing || syncState.pendingCount === 0}
						onClick={() => void flushPendingQueue()}
					>
						{syncState.syncing
							? 'Sinkronisasi...'
							: `Sync Sekarang (${syncState.pendingCount})`}
					</Button>
				</CardContent>
			</Card>

			<OperatorDprForm kanit={kanit} pwaMode={true} />
		</OperatorLayout>
	);
}
