import {
	flexRender,
	getCoreRowModel,
	getFilteredRowModel,
	getPaginationRowModel,
	getSortedRowModel,
	useReactTable,
	type ColumnDef,
	type SortingState,
} from '@tanstack/react-table';
import { Download, Printer, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
	Table,
	TableBody,
	TableCell,
	TableHead,
	TableHeader,
	TableRow,
} from '@/components/ui/table';
import type { GenericRow } from '@/types/dpr';

interface DataTableProps<TData extends GenericRow> {
	data: TData[];
	columns?: ColumnDef<TData>[];
	exportFilename?: string;
	pageSize?: number;
	stickyFirstColumns?: number;
}

function formatCellValue(value: unknown): string {
	if (value === null || value === undefined) {
		return '';
	}
	if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
		return String(value);
	}

	return JSON.stringify(value);
}

function escapeCsvCell(value: unknown): string {
	const str = formatCellValue(value);
	if (str.includes(',') || str.includes('"') || str.includes('\n')) {
		return `"${str.replace(/"/g, '""')}"`;
	}

	return str;
}

export function DataTable<TData extends GenericRow>({
	data,
	columns,
	exportFilename = 'dpr-export.csv',
	pageSize = 25,
	stickyFirstColumns = 0,
}: DataTableProps<TData>) {
	const [globalFilter, setGlobalFilter] = useState('');
	const [sorting, setSorting] = useState<SortingState>([]);

	const resolvedColumns = useMemo<ColumnDef<TData>[]>(() => {
		if (columns && columns.length > 0) {
			return columns;
		}
		const first = data[0];
		if (!first) {
			return [];
		}

		return Object.keys(first).map((key) => ({
			accessorKey: key,
			header: key.replace(/_/g, ' ').toUpperCase(),
			cell: ({ getValue }) => formatCellValue(getValue()),
		}));
	}, [columns, data]);

	const table = useReactTable({
		data,
		columns: resolvedColumns,
		state: {
			globalFilter,
			sorting,
		},
		onGlobalFilterChange: setGlobalFilter,
		onSortingChange: setSorting,
		getCoreRowModel: getCoreRowModel(),
		getFilteredRowModel: getFilteredRowModel(),
		getSortedRowModel: getSortedRowModel(),
		getPaginationRowModel: getPaginationRowModel(),
		initialState: {
			pagination: { pageSize },
		},
	});

	const handleExportCsv = () => {
		const headers = table.getVisibleFlatColumns().map((col) => {
			const h = col.columnDef.header;

			return typeof h === 'string' ? h : col.id;
		});

		const rows = table.getFilteredRowModel().rows.map((row) =>
			table
				.getVisibleFlatColumns()
				.map((col) => escapeCsvCell(row.getValue(col.id)))
				.join(','),
		);

		const csv = `\uFEFF${headers.map(escapeCsvCell).join(',')}\n${rows.join('\n')}`;
		const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');
		link.href = url;
		link.download = exportFilename;
		link.click();
		URL.revokeObjectURL(url);
	};

	return (
		<div className="space-y-3">
			<div className="flex flex-wrap items-center justify-between gap-2 print:hidden">
				<div className="relative w-full max-w-xs">
					<Search className="pointer-events-none absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
					<Input
						value={globalFilter}
						onChange={(e) => setGlobalFilter(e.target.value)}
						placeholder="Search rows..."
						className="pl-8"
					/>
				</div>
				<div className="flex items-center gap-2">
					<Button type="button" variant="outline" size="sm" onClick={handleExportCsv}>
						<Download className="mr-1.5 h-4 w-4" />
						CSV
					</Button>
					<Button
						type="button"
						variant="outline"
						size="sm"
						onClick={() => window.print()}
					>
						<Printer className="mr-1.5 h-4 w-4" />
						Print
					</Button>
				</div>
			</div>

			<div className="overflow-x-auto rounded-md border bg-white dark:bg-slate-900">
				<Table>
					<TableHeader>
						{table.getHeaderGroups().map((headerGroup) => (
							<TableRow key={headerGroup.id}>
								{headerGroup.headers.map((header, idx) => (
									<TableHead
										key={header.id}
										className={`cursor-pointer whitespace-nowrap select-none ${
											idx < stickyFirstColumns
												? 'sticky left-0 z-10 bg-slate-100 dark:bg-slate-800'
												: ''
										}`}
										onClick={header.column.getToggleSortingHandler()}
									>
										{header.isPlaceholder
											? null
											: flexRender(
													header.column.columnDef.header,
													header.getContext(),
												)}
									</TableHead>
								))}
							</TableRow>
						))}
					</TableHeader>
					<TableBody>
						{table.getRowModel().rows.length === 0 ? (
							<TableRow>
								<TableCell
									colSpan={Math.max(1, resolvedColumns.length)}
									className="h-24 text-center text-muted-foreground"
								>
									No data available.
								</TableCell>
							</TableRow>
						) : (
							table.getRowModel().rows.map((row) => (
								<TableRow key={row.id}>
									{row.getVisibleCells().map((cell, idx) => (
										<TableCell
											key={cell.id}
											className={`whitespace-nowrap ${
												idx < stickyFirstColumns
													? 'sticky left-0 z-10 bg-white dark:bg-slate-900'
													: ''
											}`}
										>
											{flexRender(
												cell.column.columnDef.cell,
												cell.getContext(),
											)}
										</TableCell>
									))}
								</TableRow>
							))
						)}
					</TableBody>
				</Table>
			</div>

			<div className="flex items-center justify-between text-xs text-muted-foreground print:hidden">
				<span>
					Showing {table.getRowModel().rows.length} of{' '}
					{table.getFilteredRowModel().rows.length} rows
				</span>
				<div className="flex items-center gap-2">
					<Button
						type="button"
						variant="outline"
						size="sm"
						disabled={!table.getCanPreviousPage()}
						onClick={() => table.previousPage()}
					>
						Previous
					</Button>
					<span>
						Page {table.getState().pagination.pageIndex + 1} /{' '}
						{Math.max(1, table.getPageCount())}
					</span>
					<Button
						type="button"
						variant="outline"
						size="sm"
						disabled={!table.getCanNextPage()}
						onClick={() => table.nextPage()}
					>
						Next
					</Button>
				</div>
			</div>
		</div>
	);
}
