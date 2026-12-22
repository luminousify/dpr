/**
 * Resolves a path relative to the deployed application root (supporting both
 * root deployments like https://dpr.padma.co.id/ and subpath staging like /dpr_staging).
 */
export function appBaseUrl(): string {
	const meta = document.querySelector<HTMLMetaElement>('meta[name="app-url"]');
	if (meta && meta.content) {
		return meta.content.replace(/\/+$/, '');
	}

	return '';
}

export function appUrl(path: string): string {
	const clean = path.replace(/^\/+/, '');
	const base = appBaseUrl();

	if (clean === '') {
		return base === '' ? '/' : `${base}/`;
	}

	return base === '' ? `/${clean}` : `${base}/${clean}`;
}

export function csrfToken(): string {
	const meta = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]');

	return meta ? meta.content : '';
}

export async function postJson<TResponse = unknown>(
	path: string,
	payload: Record<string, unknown>,
): Promise<{ status: number; data: TResponse }> {
	const response = await fetch(appUrl(path), {
		method: 'POST',
		credentials: 'same-origin',
		headers: {
			'Content-Type': 'application/json',
			Accept: 'application/json',
			'X-CSRF-TOKEN': csrfToken(),
			'X-Requested-With': 'XMLHttpRequest',
		},
		body: JSON.stringify(payload),
	});

	const data = (await response.json().catch(() => ({}))) as TResponse;

	return { status: response.status, data };
}

export async function postForm<TResponse = unknown>(
	path: string,
	fields: Record<string, string | number | null | undefined>,
): Promise<{ status: number; data: TResponse }> {
	const body = new URLSearchParams();
	for (const [key, value] of Object.entries(fields)) {
		if (value !== undefined && value !== null) {
			body.set(key, String(value));
		}
	}

	const response = await fetch(appUrl(path), {
		method: 'POST',
		credentials: 'same-origin',
		headers: {
			'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
			Accept: 'application/json',
			'X-CSRF-TOKEN': csrfToken(),
			'X-Requested-With': 'XMLHttpRequest',
		},
		body: body.toString(),
	});

	const data = (await response.json().catch(() => ({}))) as TResponse;

	return { status: response.status, data };
}

export async function getJson<TResponse = unknown>(path: string): Promise<TResponse> {
	const response = await fetch(appUrl(path), {
		method: 'GET',
		credentials: 'same-origin',
		headers: {
			Accept: 'application/json',
			'X-Requested-With': 'XMLHttpRequest',
		},
	});

	return (await response.json().catch(() => ({}))) as TResponse;
}
