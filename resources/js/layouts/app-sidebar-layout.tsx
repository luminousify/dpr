import { Link, router, usePage } from '@inertiajs/react';
import {
	Activity,
	BarChart3,
	Calendar,
	ChevronDown,
	ClipboardList,
	Cpu,
	Database,
	Download,
	Factory,
	FileSpreadsheet,
	GitPullRequestDraft,
	LayoutDashboard,
	LogOut,
	Menu,
	Package,
	Repeat,
	Upload,
	X,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { appUrl } from '@/lib/http';
import type { SharedPageProps } from '@/types/dpr';

interface NavItem {
	label: string;
	href?: string;
	key: string;
	icon: ReactNode;
	children?: { label: string; href: string }[];
}

function buildNavItems(posisi: string): NavItem[] {
	if (posisi === 'kanit') {
		return [
			{
				label: 'Dashboard',
				href: 'c_new/home',
				key: 'dashboard',
				icon: <LayoutDashboard className="h-4 w-4" />,
			},
			{
				label: 'Daftar Op. Mesin',
				href: 'c_machine/index',
				key: 'machine',
				icon: <Cpu className="h-4 w-4" />,
			},
			{
				label: 'DPR',
				href: 'c_dpr/dpr',
				key: 'dpr',
				icon: <ClipboardList className="h-4 w-4" />,
			},
			{
				label: 'Production Plan Harian',
				href: 'c_production_plan/production_plan',
				key: 'production_plan',
				icon: <Calendar className="h-4 w-4" />,
			},
			{
				label: 'Report',
				key: 'report',
				icon: <BarChart3 className="h-4 w-4" />,
				children: [
					{ label: 'Total Produksi OK', href: 'c_dpr/report/qty_ok/ok' },
					{ label: 'Total Produksi NG', href: 'c_dpr/report/qty_ng/ng' },
					{ label: 'Total Dispose', href: 'c_dpr/report/qty_ng/Total%20Dispose' },
					{ label: 'Total Produksi LT', href: 'c_dpr/report/qty_lt/lt' },
					{
						label: 'Total Produksi NWT',
						href: 'c_dpr/report/production_time/production_time',
					},
					{ label: 'Total Produksi OT', href: 'c_dpr/report/ot_mp/ot' },
				],
			},
			{
				label: 'Export',
				href: 'c_export/index',
				key: 'export',
				icon: <Download className="h-4 w-4" />,
			},
		];
	}

	if (posisi === 'ppic' || posisi === 'tm' || posisi === 'qa') {
		return [
			{
				label: 'Dashboard',
				href: 'c_new/home',
				key: 'dashboard',
				icon: <LayoutDashboard className="h-4 w-4" />,
			},
			{
				label: 'Production Plan Harian',
				href: 'c_production_plan/production_plan',
				key: 'production_plan',
				icon: <Calendar className="h-4 w-4" />,
			},
		];
	}

	if (posisi === 'mixer' || posisi === 'mixerA' || posisi === 'mixerB') {
		return [
			{
				label: 'Dashboard',
				href: 'c_new/home',
				key: 'dashboard',
				icon: <LayoutDashboard className="h-4 w-4" />,
			},
			{
				label: 'Daily Supply Material',
				href: 'c_material_transaction/material_transaction_coba',
				key: 'material_transaction',
				icon: <Repeat className="h-4 w-4" />,
			},
		];
	}

	return [
		{
			label: 'Dashboard',
			href: 'c_new/home',
			key: 'dashboard',
			icon: <LayoutDashboard className="h-4 w-4" />,
		},
		{
			label: 'Master Data',
			key: 'master',
			icon: <Database className="h-4 w-4" />,
			children: [
				{ label: 'Product', href: 'c_new/master_product' },
				{ label: 'BOM', href: 'c_new/master_bom' },
				{ label: 'Mesin', href: 'c_new/master_mesin' },
				{ label: 'Operator & Kanit', href: 'c_new/master_op' },
				{ label: 'Defect & Losstime', href: 'c_new/master_defect' },
				{ label: 'User', href: 'c_new/master_user' },
				{ label: 'Work Days', href: 'c_new/master_work_days' },
				{ label: 'Target Produksi', href: 'c_new/master_target_produksi' },
				{ label: 'PPM Target', href: 'c_new/master_target_ppm' },
				{ label: 'F-Cost Target', href: 'c_new/master_f_cost' },
				{ label: 'Supply', href: 'c_new/master_supply' },
				{ label: 'Master Cutting Tools', href: 'c_new/cutting_tools' },
			],
		},
		{
			label: 'Transaksi',
			key: 'transaksi',
			icon: <Package className="h-4 w-4" />,
			children: [
				{ label: 'Receiving', href: 'c_transaksi/receiving' },
				{ label: 'Shipping', href: 'c_transaksi/shipping' },
			],
		},
		{
			label: 'Daftar Op. Mesin',
			href: 'c_machine/index',
			key: 'machine',
			icon: <Cpu className="h-4 w-4" />,
		},
		{
			label: 'Screen Monitoring',
			href: 'c_machine/layar',
			key: 'layar',
			icon: <Activity className="h-4 w-4" />,
		},
		{
			label: 'Production Plan Harian',
			href: 'c_production_plan/production_plan',
			key: 'production_plan',
			icon: <Calendar className="h-4 w-4" />,
		},
		{
			label: 'DPR',
			href: 'c_dpr/dpr',
			key: 'dpr',
			icon: <ClipboardList className="h-4 w-4" />,
		},
		{
			label: 'Tinjauan Duplikat',
			href: 'c_sync/duplicate_review',
			key: 'sync_duplicate_review',
			icon: <GitPullRequestDraft className="h-4 w-4" />,
		},
		{
			label: 'Report',
			key: 'report',
			icon: <FileSpreadsheet className="h-4 w-4" />,
			children: [
				{ label: 'Total Produksi OK', href: 'c_dpr/report/qty_ok/qty_ok' },
				{ label: 'Total Produksi OK Daily', href: 'c_report/report_daily_ok' },
				{ label: 'Total Produksi NG', href: 'c_dpr/report/qty_ng/qty_ng' },
				{ label: 'Total Dispose', href: 'c_dpr/report/qty_ng/Total%20Dispose' },
				{ label: 'Total Produksi LT', href: 'c_dpr/report/qty_lt/qty_lt' },
				{
					label: 'Total Produksi NWT',
					href: 'c_dpr/report/production_time/production_time',
				},
				{ label: 'Total Produksi OT', href: 'c_dpr/report/ot_mp/ot_mp' },
				{ label: 'Print NG Daily', href: 'c_dpr/print_ng_report' },
				{ label: 'Print NG Monthly', href: 'c_dpr/print_ng_monthly_report' },
			],
		},
		{
			label: 'History Part',
			href: 'c_inventory/index',
			key: 'inventory',
			icon: <Factory className="h-4 w-4" />,
		},
		{
			label: 'Report Global',
			key: 'global',
			icon: <BarChart3 className="h-4 w-4" />,
			children: [
				{ label: 'Productivity Quartal', href: 'c_report/productivity_quartal' },
				{ label: 'Productivity Detail', href: 'c_report/productivity_detail' },
				{
					label: 'Prod. Detail By Part',
					href: 'c_report/productivity_detail_by_part_by_month',
				},
				{ label: 'Summary Prod. By Part', href: 'c_report/summary_prod_by_part' },
				{ label: 'Worst Gross & Nett', href: 'c_report/worst_gross_nett' },
				{ label: 'Productivity by Month', href: 'c_report/productivity_by_month' },
				{
					label: 'Prod. Part/Machine/Month',
					href: 'c_report/productivity_by_part_by_machine_by_month',
				},
				{ label: 'Prod. Qty & PPM', href: 'c_report/production_qty_quartal' },
				{ label: 'Prod. Qty & PPM Detail', href: 'c_report/production_qty_ppm_detail' },
				{ label: 'Worst Defect by PPM', href: 'c_report/worst_defect_by_ppm' },
				{ label: 'Efisiensi Mesin', href: 'c_report/efesiencyMesin' },
				{ label: 'Defect', href: 'c_report/defect' },
				{ label: 'Cutting Tool', href: 'c_report/cutting_tool' },
				{ label: 'Loss Time', href: 'c_report/losstime' },
				{ label: '7 Data', href: 'c_report/sevendata' },
				{ label: 'Cycle Time', href: 'c_report/reportCT' },
				{ label: 'Machine Use', href: 'c_machine/machine_use' },
				{ label: 'Kanit Performance', href: 'c_report/kanit_perform' },
				{ label: 'Accounting Report', href: 'c_report/report_akunting' },
				{ label: 'Qty by Customer', href: 'c_report/report_qty_by_cust' },
				{ label: 'Qty by Customer Yearly', href: 'c_report/report_qty_by_cust_yearly' },
				{ label: 'Report Product Monthly', href: 'c_report/report_product_monthly' },
			],
		},
		{
			label: 'Supply Material',
			key: 'runner',
			icon: <Repeat className="h-4 w-4" />,
			children: [
				{ label: 'Runner', href: 'c_runner/runner' },
				{
					label: 'Daily Supply Material',
					href: 'c_material_transaction/material_transaction_coba',
				},
				{
					label: 'Report By Machine',
					href: 'c_material_transaction/report_material_transaction_by_machine',
				},
				{
					label: 'Report By Part',
					href: 'c_material_transaction/report_material_transaction_by_part',
				},
				{
					label: 'Report By Material',
					href: 'c_material_transaction/report_material_transaction_by_material',
				},
			],
		},
		{
			label: 'Export',
			href: 'c_export/index',
			key: 'export',
			icon: <Download className="h-4 w-4" />,
		},
		{
			label: 'Import CSV',
			href: 'c_import_csv/index',
			key: 'import',
			icon: <Upload className="h-4 w-4" />,
		},
	];
}

interface AppSidebarLayoutProps {
	title: string;
	aktif?: string;
	actions?: ReactNode;
	children: ReactNode;
}

export function AppSidebarLayout({ title, aktif = '', actions, children }: AppSidebarLayoutProps) {
	const { auth, flash } = usePage<SharedPageProps>().props;
	const admin = auth.admin;
	const navItems = buildNavItems(admin?.posisi ?? 'admin');
	const [mobileOpen, setMobileOpen] = useState(false);
	const [openGroups, setOpenGroups] = useState<Record<string, boolean>>({
		[aktif]: true,
	});

	const toggleGroup = (key: string) => {
		setOpenGroups((prev) => ({ ...prev, [key]: !prev[key] }));
	};

	const successText =
		flash.success || flash.tambah || flash.edit || flash.hapus || flash.update || flash.delete;
	const errorText = flash.error || flash.gagal;

	const handleLogout = () => {
		router.post(appUrl('login_control/logout'));
	};

	return (
		<div className="flex min-h-screen bg-slate-50 dark:bg-slate-950">
			<aside
				className={`fixed inset-y-0 left-0 z-40 w-64 transform border-r bg-slate-900 text-slate-100 transition-transform duration-200 lg:static lg:translate-x-0 ${
					mobileOpen ? 'translate-x-0' : '-translate-x-full'
				}`}
			>
				<div className="flex h-16 items-center justify-between border-b border-slate-800 px-4">
					<Link
						href={appUrl('c_new/home')}
						className="flex items-center gap-2 font-semibold"
					>
						<span className="rounded bg-sky-500 px-2 py-0.5 text-xs font-bold text-white">
							DPR
						</span>
						<span className="text-sm tracking-tight">Injection System</span>
					</Link>
					<button
						type="button"
						onClick={() => setMobileOpen(false)}
						className="rounded p-1 text-slate-400 hover:text-white lg:hidden"
						aria-label="Close sidebar"
					>
						<X className="h-5 w-5" />
					</button>
				</div>

				{admin && (
					<div className="border-b border-slate-800 px-4 py-3 text-xs">
						<div className="font-semibold text-white">
							{admin.user_name} - {admin.nama_actor}
						</div>
						<div className="mt-1 flex items-center gap-2 text-slate-400">
							<span>{admin.divisi}</span>
							{admin.posisi && (
								<Badge variant="secondary" className="h-5 px-1.5 text-[10px]">
									{admin.posisi}
								</Badge>
							)}
						</div>
					</div>
				)}

				<nav className="max-h-[calc(100vh-8rem)] space-y-1 overflow-y-auto px-2 py-3 text-sm">
					{navItems.map((item) => {
						if (item.children) {
							const isOpen = Boolean(openGroups[item.key]);

							return (
								<div key={item.key}>
									<button
										type="button"
										onClick={() => toggleGroup(item.key)}
										className={`flex w-full items-center justify-between rounded-md px-3 py-2 text-left transition-colors ${
											aktif === item.key
												? 'bg-sky-600/20 text-sky-300'
												: 'text-slate-300 hover:bg-slate-800 hover:text-white'
										}`}
									>
										<span className="flex items-center gap-2.5">
											{item.icon}
											<span>{item.label}</span>
										</span>
										<ChevronDown
											className={`h-4 w-4 transition-transform ${
												isOpen ? 'rotate-180' : ''
											}`}
										/>
									</button>
									{isOpen && (
										<div className="mt-1 space-y-0.5 pl-8">
											{item.children.map((child) => (
												<Link
													key={child.href}
													href={appUrl(child.href)}
													className="block rounded-md px-2.5 py-1.5 text-xs text-slate-300 hover:bg-slate-800 hover:text-white"
												>
													{child.label}
												</Link>
											))}
										</div>
									)}
								</div>
							);
						}

						return (
							<Link
								key={item.key}
								href={appUrl(item.href ?? '')}
								className={`flex items-center gap-2.5 rounded-md px-3 py-2 transition-colors ${
									aktif === item.key
										? 'bg-sky-600 text-white'
										: 'text-slate-300 hover:bg-slate-800 hover:text-white'
								}`}
							>
								{item.icon}
								<span>{item.label}</span>
							</Link>
						);
					})}
				</nav>
			</aside>

			<div className="flex min-w-0 flex-1 flex-col">
				<header className="sticky top-0 z-30 flex h-16 items-center justify-between border-b bg-white px-4 shadow-xs dark:bg-slate-900">
					<div className="flex items-center gap-3">
						<Button
							type="button"
							variant="ghost"
							size="icon"
							className="lg:hidden"
							onClick={() => setMobileOpen(true)}
							aria-label="Open sidebar"
						>
							<Menu className="h-5 w-5" />
						</Button>
						<h1 className="truncate text-lg font-semibold text-slate-900 dark:text-slate-100">
							{title}
						</h1>
					</div>
					<div className="flex items-center gap-2">
						{actions}
						<Button type="button" variant="outline" size="sm" onClick={handleLogout}>
							<LogOut className="mr-1.5 h-4 w-4" />
							Logout
						</Button>
					</div>
				</header>

				<main className="flex-1 p-4 md:p-6">
					{successText && (
						<Alert className="mb-4 border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">
							<AlertDescription>{successText}</AlertDescription>
						</Alert>
					)}
					{errorText && (
						<Alert variant="destructive" className="mb-4">
							<AlertDescription>{errorText}</AlertDescription>
						</Alert>
					)}
					{children}
				</main>
			</div>
		</div>
	);
}
