import { Head, Link } from '@inertiajs/react';
import { DataTable } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	machines: GenericRow[];
	machine_names: GenericRow[];
}

export default function MasterMachinesIndex({ machines, machine_names }: Props) {
	return (
		<AppSidebarLayout
			title="Master Mesin"
			aktif="master"
			actions={
				<div className="flex gap-2">
					<Button asChild size="sm">
						<Link href={appUrl('c_new/master_mesinAct/no')}>Add No. Mesin</Link>
					</Button>
					<Button asChild size="sm" variant="secondary">
						<Link href={appUrl('c_new/master_namamesinAct/nama')}>Add Nama Mesin</Link>
					</Button>
				</div>
			}
		>
			<Head title="Master Mesin" />
			<div className="space-y-6">
				<Card>
					<CardHeader>
						<CardTitle className="text-base">Daftar No. Mesin</CardTitle>
					</CardHeader>
					<CardContent>
						<DataTable data={machines} exportFilename="master-mesin.csv" />
					</CardContent>
				</Card>
				<Card>
					<CardHeader>
						<CardTitle className="text-base">Daftar Nama Mesin</CardTitle>
					</CardHeader>
					<CardContent>
						<DataTable data={machine_names} exportFilename="master-nama-mesin.csv" />
					</CardContent>
				</Card>
			</div>
		</AppSidebarLayout>
	);
}
