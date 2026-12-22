export interface AdminIdentity {
	id: number;
	user_name: string;
	nama_actor: string | null;
	posisi: string | null;
	divisi: string | null;
	kode_bagian: string | null;
	bagian: string | null;
}

export interface OperatorIdentity {
	id_operator: number | string;
	nik: string;
	nama_operator: string | null;
	jabatan: string | null;
	divisi: string | null;
	nama_kanit: string | null;
	line?: string | null;
	status?: string;
}

export interface FlashMessages {
	success?: string | null;
	error?: string | null;
	gagal?: string | null;
	tambah?: string | null;
	edit?: string | null;
	hapus?: string | null;
	update?: string | null;
	delete?: string | null;
	salah?: string | null;
	sama?: string | null;
	tidak_sama?: string | null;
	success_change_password?: string | null;
	message?: string | null;
}

export interface SharedPageProps {
	name: string;
	appUrl: string;
	auth: {
		admin: AdminIdentity | null;
		operator: OperatorIdentity | null;
	};
	flash: FlashMessages;
	[key: string]: unknown;
}

export type GenericRow = Record<string, string | number | boolean | null | undefined>;
