import { Head, Link } from '@inertiajs/react';
import { DataTable } from '@/components/data-table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	supplies: GenericRow[];
}

export default function MasterSupplyIndex({ supplies }: Props) {
	const decorated: (GenericRow & { status: string })[] = supplies.map((row) => ({
		...row,
		status: Number(row.atas ?? 0) > 0 ? 'Active' : 'Non-Active',
	}));

	return (
		<AppSidebarLayout
			title="Master Supply"
			aktif="master"
			actions={
				<Button asChild size="sm">
					<Link href={appUrl('c_new/master_supplyAct')}>Add Supply</Link>
				</Button>
			}
		>
			<Head title="Master Supply" />
			<DataTable
				data={decorated}
				columns={[
					{ accessorKey: 'id', header: 'ID' },
					{ accessorKey: 'kode_product', header: 'Kode Product' },
					{ accessorKey: 'nama_product', header: 'Nama Product' },
					{ accessorKey: 'atas', header: 'Batas Atas' },
					{ accessorKey: 'bawah', header: 'Batas Bawah' },
					{
						accessorKey: 'status',
						header: 'Status',
						cell: ({ row }) => {
							const val = row.original.status;

							return (
								<Badge variant={val === 'Active' ? 'default' : 'secondary'}>
									{val}
								</Badge>
							);
						},
					},
					{
						id: 'actions',
						header: 'Action',
						cell: ({ row }) => (
							<div className="flex gap-2">
								<Link
									href={appUrl(
										`c_new/edit_master_supply/${String(row.original.id ?? '')}`,
									)}
									className="text-xs font-medium text-sky-600 hover:underline"
								>
									Edit
								</Link>
							</div>
						),
					},
				]}
				exportFilename="master-supply.csv"
			/>
		</AppSidebarLayout>
	);
}
