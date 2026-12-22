import { postJson } from '@/lib/http';
import {
	countPendingRecords,
	deletePendingRecord,
	getAllPendingRecords,
	putPendingRecord,
	type PendingSyncRecord,
} from '@/pwa/db';

const MAX_ATTEMPTS = 8;
const BASE_BACKOFF_MS = 2000;
const MAX_BACKOFF_MS = 60000;

export interface SyncStatusSnapshot {
	pendingCount: number;
	syncing: boolean;
	authExpired: boolean;
	lastSyncedAt: string | null;
	lastError: string | null;
}

type SyncListener = (snapshot: SyncStatusSnapshot) => void;

const listeners = new Set<SyncListener>();
let currentSnapshot: SyncStatusSnapshot = {
	pendingCount: 0,
	syncing: false,
	authExpired: false,
	lastSyncedAt: null,
	lastError: null,
};
let flushTimer: ReturnType<typeof setTimeout> | null = null;
let flushing = false;
let initialized = false;

function emit(patch: Partial<SyncStatusSnapshot>): void {
	currentSnapshot = { ...currentSnapshot, ...patch };
	for (const listener of listeners) {
		listener(currentSnapshot);
	}
}

export function subscribeSyncStatus(listener: SyncListener): () => void {
	listeners.add(listener);
	listener(currentSnapshot);

	return () => {
		listeners.delete(listener);
	};
}

export async function refreshPendingCount(): Promise<number> {
	const count = await countPendingRecords().catch(() => 0);
	emit({ pendingCount: count });

	return count;
}

export async function enqueueOfflineDpr(
	idProduction: string,
	payload: Record<string, unknown>,
): Promise<void> {
	const now = new Date().toISOString();
	const record: PendingSyncRecord = {
		id_production: idProduction,
		payload,
		status: 'pending',
		attempts: 0,
		last_error: null,
		created_at: now,
		updated_at: now,
	};

	await putPendingRecord(record);
	await refreshPendingCount();

	if (typeof navigator !== 'undefined' && navigator.onLine) {
		void flushPendingQueue();
	}
}

export async function flushPendingQueue(): Promise<{ synced: number; remaining: number }> {
	if (flushing) {
		return { synced: 0, remaining: currentSnapshot.pendingCount };
	}

	if (typeof navigator !== 'undefined' && !navigator.onLine) {
		const remaining = await refreshPendingCount();
		return { synced: 0, remaining };
	}

	flushing = true;
	emit({ syncing: true, lastError: null });
	let synced = 0;
	let maxAttemptsSeen = 0;
	let hadRetryableFailure = false;

	try {
		const records = await getAllPendingRecords();
		for (const record of records) {
			if (record.attempts >= MAX_ATTEMPTS) {
				continue;
			}

			try {
				const { status, data } = await postJson<{ status?: string; error?: string }>(
					'api/Sync/submit',
					record.payload,
				);

				if (status === 401) {
					emit({
						authExpired: true,
						lastError: 'Sesi habis - silakan login ulang untuk sinkronisasi.',
					});
					break;
				}

				if (status >= 200 && status < 300 && data?.status === 'queued') {
					await deletePendingRecord(record.id_production);
					synced++;
					emit({ authExpired: false, lastSyncedAt: new Date().toISOString() });
					continue;
				}

				const nextAttempts = record.attempts + 1;
				maxAttemptsSeen = Math.max(maxAttemptsSeen, nextAttempts);
				hadRetryableFailure = true;
				await putPendingRecord({
					...record,
					status: nextAttempts >= MAX_ATTEMPTS ? 'failed' : 'pending',
					attempts: nextAttempts,
					last_error: data?.error ?? `HTTP ${status}`,
					updated_at: new Date().toISOString(),
				});
			} catch (err) {
				const nextAttempts = record.attempts + 1;
				maxAttemptsSeen = Math.max(maxAttemptsSeen, nextAttempts);
				hadRetryableFailure = true;
				const msg = err instanceof Error ? err.message : 'Network error';
				await putPendingRecord({
					...record,
					status: nextAttempts >= MAX_ATTEMPTS ? 'failed' : 'pending',
					attempts: nextAttempts,
					last_error: msg,
					updated_at: new Date().toISOString(),
				});
				emit({ lastError: msg });
				break;
			}
		}
	} finally {
		flushing = false;
		const remaining = await refreshPendingCount();
		emit({ syncing: false, pendingCount: remaining });

		if (hadRetryableFailure && remaining > 0 && maxAttemptsSeen < MAX_ATTEMPTS) {
			const delay = Math.min(
				MAX_BACKOFF_MS,
				BASE_BACKOFF_MS * Math.pow(2, Math.max(0, maxAttemptsSeen - 1)),
			);
			if (flushTimer !== null) {
				clearTimeout(flushTimer);
			}
			flushTimer = setTimeout(() => {
				void flushPendingQueue();
			}, delay);
		}
	}

	return { synced, remaining: currentSnapshot.pendingCount };
}

/**
 * Registers iOS Safari + standard browser triggers (online, pageshow, visibilitychange)
 * and kicks off an initial queue flush check.
 */
export function initPwaSyncEngine(): () => void {
	if (typeof window === 'undefined') {
		return () => undefined;
	}

	if (!initialized) {
		initialized = true;
		if ('serviceWorker' in navigator) {
			const swPath = `${document.querySelector<HTMLMetaElement>('meta[name="app-url"]')?.content.replace(/\/+$/, '') ?? ''}/sw.js`;
			void navigator.serviceWorker.register(swPath).catch(() => undefined);
		}
	}

	const triggerFlush = () => {
		void refreshPendingCount().then((count) => {
			if (count > 0 && navigator.onLine) {
				void flushPendingQueue();
			}
		});
	};

	const onVisibility = () => {
		if (document.visibilityState === 'visible') {
			triggerFlush();
		}
	};

	window.addEventListener('online', triggerFlush);
	window.addEventListener('pageshow', triggerFlush);
	document.addEventListener('visibilitychange', onVisibility);

	triggerFlush();

	return () => {
		window.removeEventListener('online', triggerFlush);
		window.removeEventListener('pageshow', triggerFlush);
		document.removeEventListener('visibilitychange', onVisibility);
	};
}
