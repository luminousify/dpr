import { Head, Link } from '@inertiajs/react';
import { DataTable } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	operators: GenericRow[];
}

export default function MasterOperatorsIndex({ operators }: Props) {
	return (
		<AppSidebarLayout
			title="Master Operator & Kanit"
			aktif="master"
			actions={
				<Button asChild size="sm">
					<Link href={appUrl('c_new/master_opAct')}>Add Operator</Link>
				</Button>
			}
		>
			<Head title="Master Operator" />
			<DataTable data={operators} exportFilename="master-operators.csv" />
		</AppSidebarLayout>
	);
}
