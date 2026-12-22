const DB_NAME = 'dpr_pwa';
const DB_VERSION = 1;

export interface PendingSyncRecord {
	id_production: string;
	payload: Record<string, unknown>;
	status: 'pending' | 'syncing' | 'failed';
	attempts: number;
	last_error: string | null;
	created_at: string;
	updated_at: string;
}

export interface CachedReferenceEntry<T = unknown> {
	key: string;
	data: T;
	updated_at: string;
}

export interface CachedSessionIdentity {
	key: string;
	id_operator: string | null;
	nik: string | null;
	nama_operator: string | null;
	jabatan: string | null;
	divisi: string | null;
	nama_kanit: string | null;
	status: string;
	updated_at: string;
}

let dbPromise: Promise<IDBDatabase> | null = null;

export function openPwaDb(): Promise<IDBDatabase> {
	if (dbPromise !== null) {
		return dbPromise;
	}

	dbPromise = new Promise<IDBDatabase>((resolve, reject) => {
		if (typeof indexedDB === 'undefined') {
			reject(new Error('IndexedDB unavailable'));
			return;
		}

		const request = indexedDB.open(DB_NAME, DB_VERSION);

		request.onupgradeneeded = () => {
			const db = request.result;
			if (!db.objectStoreNames.contains('pending_records')) {
				const pending = db.createObjectStore('pending_records', {
					keyPath: 'id_production',
				});
				pending.createIndex('status', 'status', { unique: false });
				pending.createIndex('created_at', 'created_at', { unique: false });
			}
			if (!db.objectStoreNames.contains('reference_data')) {
				db.createObjectStore('reference_data', { keyPath: 'key' });
			}
			if (!db.objectStoreNames.contains('session')) {
				db.createObjectStore('session', { keyPath: 'key' });
			}
		};

		request.onsuccess = () => resolve(request.result);
		request.onerror = () => {
			dbPromise = null;
			reject(request.error ?? new Error('Failed to open IndexedDB'));
		};
	});

	return dbPromise;
}

function runTx<T>(
	storeName: 'pending_records' | 'reference_data' | 'session',
	mode: IDBTransactionMode,
	fn: (store: IDBObjectStore) => IDBRequest<T>,
): Promise<T> {
	return openPwaDb().then(
		(db) =>
			new Promise<T>((resolve, reject) => {
				const tx = db.transaction(storeName, mode);
				const store = tx.objectStore(storeName);
				const req = fn(store);
				req.onsuccess = () => resolve(req.result);
				req.onerror = () => reject(req.error ?? new Error('IDB request failed'));
			}),
	);
}

export async function putPendingRecord(record: PendingSyncRecord): Promise<void> {
	await runTx('pending_records', 'readwrite', (store) => store.put(record));
}

export async function getAllPendingRecords(): Promise<PendingSyncRecord[]> {
	const items = await runTx<PendingSyncRecord[]>('pending_records', 'readonly', (store) =>
		store.getAll(),
	);

	return [...items].sort((a, b) => a.created_at.localeCompare(b.created_at));
}

export async function deletePendingRecord(idProduction: string): Promise<void> {
	await runTx('pending_records', 'readwrite', (store) => store.delete(idProduction));
}

export async function countPendingRecords(): Promise<number> {
	return runTx<number>('pending_records', 'readonly', (store) => store.count());
}

export async function putReferenceData<T>(key: string, data: T): Promise<void> {
	const entry: CachedReferenceEntry<T> = {
		key,
		data,
		updated_at: new Date().toISOString(),
	};
	await runTx('reference_data', 'readwrite', (store) => store.put(entry));
}

export async function getReferenceData<T>(key: string): Promise<CachedReferenceEntry<T> | null> {
	const result = await runTx<CachedReferenceEntry<T> | undefined>(
		'reference_data',
		'readonly',
		(store) => store.get(key),
	);

	return result ?? null;
}

export async function saveCachedSession(
	identity: Omit<CachedSessionIdentity, 'key' | 'updated_at'>,
): Promise<void> {
	const record: CachedSessionIdentity = {
		...identity,
		key: 'current',
		updated_at: new Date().toISOString(),
	};
	await runTx('session', 'readwrite', (store) => store.put(record));
}

export async function loadCachedSession(): Promise<CachedSessionIdentity | null> {
	const result = await runTx<CachedSessionIdentity | undefined>('session', 'readonly', (store) =>
		store.get('current'),
	);

	return result ?? null;
}
