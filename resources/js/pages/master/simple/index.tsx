import { Head, Link } from '@inertiajs/react';
import { DataTable } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	title: string;
	redirect: string;
	rows: GenericRow[];
}

export default function MasterSimpleIndex({ title, redirect, rows }: Props) {
	return (
		<AppSidebarLayout
			title={title}
			aktif="master"
			actions={
				<Button asChild size="sm">
					<Link href={appUrl(`c_new/${redirect}Act`)}>Add</Link>
				</Button>
			}
		>
			<Head title={title} />
			<DataTable data={rows} exportFilename={`${redirect}.csv`} />
		</AppSidebarLayout>
	);
}
