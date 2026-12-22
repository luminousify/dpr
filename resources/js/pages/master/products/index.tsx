import { Head, Link, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { DataTable } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	keyword: string;
	products: GenericRow[];
}

export default function MasterProductsIndex({ keyword: initialKeyword, products }: Props) {
	const [keyword, setKeyword] = useState(initialKeyword);

	const handleSearch = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl('c_new/search_master_product'), { tampil: 'Show', keyword });
	};

	return (
		<AppSidebarLayout
			title="Master Product"
			aktif="master"
			actions={
				<Button asChild size="sm">
					<Link href={appUrl('c_new/master_productAct')}>Add Product</Link>
				</Button>
			}
		>
			<Head title="Master Product" />
			<div className="space-y-4">
				<form onSubmit={handleSearch} className="flex max-w-md gap-2">
					<Input
						value={keyword}
						onChange={(e) => setKeyword(e.target.value)}
						placeholder="Search kode or nama product..."
					/>
					<Button type="submit">Show</Button>
				</form>
				<DataTable data={products} exportFilename="master-products.csv" />
			</div>
		</AppSidebarLayout>
	);
}
