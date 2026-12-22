import { Head } from '@inertiajs/react';
import { OperatorDprForm } from '@/components/operator-dpr-form';
import { OperatorLayout } from '@/layouts/operator-layout';
import type { GenericRow } from '@/types/dpr';

interface Props {
	kanit: GenericRow[];
}

export default function OperatorInputDpr({ kanit }: Props) {
	return (
		<OperatorLayout title="Input DPR Online">
			<Head title="Input DPR Online" />
			<OperatorDprForm kanit={kanit} pwaMode={false} />
		</OperatorLayout>
	);
}
