import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { DataTable } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { AppSidebarLayout } from '@/layouts/app-sidebar-layout';
import { appUrl } from '@/lib/http';
import type { GenericRow } from '@/types/dpr';

interface Props {
	cutting_tools: GenericRow[];
}

export default function MasterCuttingToolsIndex({ cutting_tools }: Props) {
	const [code, setCode] = useState('');
	const [codeGroup, setCodeGroup] = useState('');

	const handleAdd = (e: FormEvent) => {
		e.preventDefault();
		router.post(
			appUrl('c_new/add_cutting_tool'),
			{ code, code_group: codeGroup },
			{
				onSuccess: () => {
					setCode('');
					setCodeGroup('');
				},
			},
		);
	};

	return (
		<AppSidebarLayout title="Master Cutting Tools" aktif="cutting_tools">
			<Head title="Master Cutting Tools" />
			<div className="space-y-6">
				<Card>
					<CardHeader>
						<CardTitle className="text-base">Tambah Cutting Tool</CardTitle>
					</CardHeader>
					<CardContent>
						<form onSubmit={handleAdd} className="flex flex-wrap gap-3">
							<Input
								value={code}
								onChange={(e) => setCode(e.target.value)}
								placeholder="Tool Code"
								className="max-w-xs"
								required
							/>
							<Input
								value={codeGroup}
								onChange={(e) => setCodeGroup(e.target.value)}
								placeholder="Code Group"
								className="max-w-xs"
							/>
							<Button type="submit">Add Tool</Button>
						</form>
					</CardContent>
				</Card>
				<DataTable data={cutting_tools} exportFilename="master-cutting-tools.csv" />
			</div>
		</AppSidebarLayout>
	);
}
