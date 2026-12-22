import { Head, Link } from '@inertiajs/react';
import { DataTable } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	defects: GenericRow[];
}

export default function MasterDefectsIndex({ defects }: Props) {
	return (
		<AppSidebarLayout
			title="Master Defect & Loss Time"
			aktif="master"
			actions={
				<Button asChild size="sm">
					<Link href={appUrl('c_new/master_defectAct')}>Add Defect / LT</Link>
				</Button>
			}
		>
			<Head title="Master Defect & Loss Time" />
			<DataTable data={defects} exportFilename="master-defect-losstime.csv" />
		</AppSidebarLayout>
	);
}
