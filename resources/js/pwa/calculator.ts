export interface DprCalcInput {
	ctMc: number;
	ctQuo: number;
	cavity: number;
	cavity2: number;
	nwtMp: number;
	otMp: number;
	qtyOk: number;
	qtyNg: number;
	lossTimeHours: number;
}

export interface DprCalcOutput {
	targetMc: number;
	productionTime: number;
	calDt: number;
	workHour: number;
	grossProd: number;
	nettProd: number;
}

export function customRound(num: number): number {
	if (!Number.isFinite(num)) {
		return 0;
	}

	const intPart = Math.floor(num);
	const decPart = num - intPart;

	return decPart <= 0.5 ? intPart : Math.ceil(num);
}

export function calculateDprMetrics(input: DprCalcInput): DprCalcOutput {
	const ctQuo = input.ctQuo > 0 ? input.ctQuo : input.ctMc;
	const totalWorkHours = input.nwtMp + input.otMp;

	const targetMc =
		ctQuo > 0 ? Math.round((3600 / ctQuo) * (input.cavity * totalWorkHours) * 10) / 10 : 0;

	const productionTime =
		input.cavity > 0
			? Math.round(((input.qtyOk + input.qtyNg) / input.cavity) * (input.ctMc / 3600) * 10) /
				10
			: 0;

	const calDt = Math.max(
		0,
		Math.round((totalWorkHours - productionTime - input.lossTimeHours) * 10) / 10,
	);
	const workHour = productionTime + input.lossTimeHours - input.otMp;

	let grossProd = 0;
	let nettProd = 0;

	if (input.cavity2 > 0 && input.qtyOk > 0) {
		const grossDenom = workHour + input.otMp;
		if (grossDenom > 0) {
			grossProd = customRound(3600 / (input.qtyOk / input.cavity2 / grossDenom));
		}

		const nettDenom = workHour + input.otMp - input.lossTimeHours;
		if (nettDenom > 0) {
			nettProd = customRound(3600 / (input.qtyOk / input.cavity2 / nettDenom));
		}
	}

	return {
		targetMc,
		productionTime,
		calDt,
		workHour: Math.round(workHour * 100) / 100,
		grossProd,
		nettProd,
	};
}

export function buildLotGlobal(tanggal: string, mesin: string, shift: string): string {
	const parts = tanggal.split('-');
	const yy = (parts[0] ?? '').slice(-2);
	const mm = parts[1] ?? '';
	const dd = parts[2] ?? '';
	const shiftLetter = shift === '1' ? 'A' : shift === '2' ? 'B' : shift === '3' ? 'C' : shift;

	return `${yy}${mm}${dd}${mesin}${shiftLetter}`;
}

export function buildIdProduction(tanggal: string, idBom: string): string {
	const now = new Date();
	const parts = tanggal.split('-');
	const yy = (parts[0] ?? String(now.getFullYear())).slice(-2);
	const mm = parts[1] ?? String(now.getMonth() + 1).padStart(2, '0');
	const dd = parts[2] ?? String(now.getDate()).padStart(2, '0');
	const hh = String(now.getHours()).padStart(2, '0');
	const mi = String(now.getMinutes()).padStart(2, '0');
	const ss = String(now.getSeconds()).padStart(2, '0');
	const seq = String(Math.floor(Math.random() * 900) + 100);

	return `${yy}${mm}${dd}${hh}${mi}${ss}${seq}${idBom}`;
}

export function getGroupFromKanit(kanit: string): string {
	const lower = kanit.trim().toLowerCase();
	if (lower.includes('matsohe') || lower.includes('rinaldi')) {
		return 'A';
	}
	if (lower.includes('marjoko') || lower.includes('alan')) {
		return 'B';
	}
	if (lower.includes('suroto') || lower.includes('ramadhan')) {
		return 'C';
	}

	return '';
}
