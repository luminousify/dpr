import { getJson } from '@/lib/http';
import { getReferenceData, putReferenceData } from '@/pwa/db';

export interface PwaBomItem {
	id_bom: string;
	nama_bom: string;
	kode_product: string;
	nama_product: string;
	nama_proses: string;
	cyt_mc_bom: string;
	cyt_mp_bom: string;
	cyt_quo: string;
	target_shift: string;
	id_product: string;
	cavity: string;
	customer: string;
	kode_proses: string;
	label: string;
	kp_pr: string;
}

export interface PwaCuttingToolItem {
	id: string | number;
	code: string;
	label: string;
	value: string;
}

export interface PwaReferenceBundle {
	kanit: string[];
	bom: PwaBomItem[];
	cutting_tools: PwaCuttingToolItem[];
}

const CACHE_KEY = 'pwa_reference_bundle';

export async function loadPwaReferenceData(): Promise<PwaReferenceBundle> {
	const cached = await getReferenceData<PwaReferenceBundle>(CACHE_KEY).catch(() => null);

	if (typeof navigator !== 'undefined' && navigator.onLine) {
		try {
			const fresh = await getJson<PwaReferenceBundle>('login_op/pwa_reference_data');
			if (fresh && Array.isArray(fresh.bom)) {
				await putReferenceData(CACHE_KEY, fresh).catch(() => undefined);
				return fresh;
			}
		} catch {
			// Fall back to IndexedDB cache when network call fails.
		}
	}

	if (cached?.data) {
		return cached.data;
	}

	return { kanit: [], bom: [], cutting_tools: [] };
}
