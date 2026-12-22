import { Head, Link } from '@inertiajs/react';
import { DataTable } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	boms: GenericRow[];
}

export default function MasterBomIndex({ boms }: Props) {
	return (
		<AppSidebarLayout
			title="Master BOM"
			aktif="master"
			actions={
				<Button asChild size="sm">
					<Link href={appUrl('c_new/master_bomAct')}>Add BOM</Link>
				</Button>
			}
		>
			<Head title="Master BOM" />
			<DataTable data={boms} exportFilename="master-bom.csv" />
		</AppSidebarLayout>
	);
}
