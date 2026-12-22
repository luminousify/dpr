import { getJson } from '@/lib/http';
import { loadCachedSession, saveCachedSession, type CachedSessionIdentity } from '@/pwa/db';

interface SessionPingResponse {
	valid: boolean;
	identity?: {
		id_operator: string | null;
		nik: string | null;
		nama_operator: string | null;
		jabatan: string | null;
		divisi: string | null;
		nama_kanit: string | null;
		status: string;
	};
}

export interface PwaAuthState {
	valid: boolean;
	offlineFallback: boolean;
	identity: CachedSessionIdentity | null;
}

export async function verifyPwaSession(): Promise<PwaAuthState> {
	try {
		const res = await getJson<SessionPingResponse>('login_op/pwa_session_ping');
		if (res.valid && res.identity) {
			await saveCachedSession(res.identity);
			const cached = await loadCachedSession();
			return { valid: true, offlineFallback: false, identity: cached };
		}

		return { valid: false, offlineFallback: false, identity: await loadCachedSession() };
	} catch {
		const cached = await loadCachedSession().catch(() => null);
		return {
			valid: cached !== null,
			offlineFallback: true,
			identity: cached,
		};
	}
}
