import { Download } from 'lucide-react';
import { useRef } from 'react';
import {
	Bar,
	BarChart,
	CartesianGrid,
	Legend,
	Line,
	LineChart,
	ResponsiveContainer,
	Tooltip,
	XAxis,
	YAxis,
} from 'recharts';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { GenericRow } from '@/types/dpr';

export interface ChartSeriesConfig {
	dataKey: string;
	name: string;
	color?: string;
}

interface ReportChartProps {
	title: string;
	data: GenericRow[];
	xKey: string;
	series: ChartSeriesConfig[];
	type?: 'bar' | 'line';
	height?: number;
}

const DEFAULT_COLORS = ['#0284c7', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'];

export function ReportChart({
	title,
	data,
	xKey,
	series,
	type = 'bar',
	height = 320,
}: ReportChartProps) {
	const containerRef = useRef<HTMLDivElement>(null);

	const exportSvg = () => {
		const svg = containerRef.current?.querySelector('svg');
		if (!svg) {
			return;
		}
		const xml = new XMLSerializer().serializeToString(svg);
		const blob = new Blob([xml], { type: 'image/svg+xml;charset=utf-8' });
		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');
		link.href = url;
		link.download = `${title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.svg`;
		link.click();
		URL.revokeObjectURL(url);
	};

	const exportPng = () => {
		const svg = containerRef.current?.querySelector('svg');
		if (!svg) {
			return;
		}
		const rect = svg.getBoundingClientRect();
		const width = Math.max(1, Math.round(rect.width || 800));
		const h = Math.max(1, Math.round(rect.height || height));
		const xml = new XMLSerializer().serializeToString(svg);
		const svgBlob = new Blob([xml], { type: 'image/svg+xml;charset=utf-8' });
		const svgUrl = URL.createObjectURL(svgBlob);
		const img = new Image();
		img.onload = () => {
			const canvas = document.createElement('canvas');
			canvas.width = width * 2;
			canvas.height = h * 2;
			const ctx = canvas.getContext('2d');
			if (ctx) {
				ctx.scale(2, 2);
				ctx.fillStyle = '#ffffff';
				ctx.fillRect(0, 0, width, h);
				ctx.drawImage(img, 0, 0, width, h);
				const link = document.createElement('a');
				link.href = canvas.toDataURL('image/png');
				link.download = `${title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.png`;
				link.click();
			}
			URL.revokeObjectURL(svgUrl);
		};
		img.onerror = () => URL.revokeObjectURL(svgUrl);
		img.src = svgUrl;
	};

	const exportCsv = () => {
		const keys = [xKey, ...series.map((s) => s.dataKey)];
		const lines = [
			keys.join(','),
			...data.map((row) => keys.map((k) => String(row[k] ?? '')).join(',')),
		];
		const blob = new Blob([`\uFEFF${lines.join('\n')}`], { type: 'text/csv;charset=utf-8;' });
		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');
		link.href = url;
		link.download = `${title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.csv`;
		link.click();
		URL.revokeObjectURL(url);
	};

	return (
		<Card>
			<CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
				<CardTitle className="text-base font-semibold">{title}</CardTitle>
				<div className="flex items-center gap-1.5 print:hidden">
					<Button type="button" variant="outline" size="sm" onClick={exportSvg}>
						<Download className="mr-1 h-3.5 w-3.5" />
						SVG
					</Button>
					<Button type="button" variant="outline" size="sm" onClick={exportPng}>
						<Download className="mr-1 h-3.5 w-3.5" />
						PNG
					</Button>
					<Button type="button" variant="outline" size="sm" onClick={exportCsv}>
						<Download className="mr-1 h-3.5 w-3.5" />
						CSV
					</Button>
				</div>
			</CardHeader>
			<CardContent ref={containerRef}>
				{data.length === 0 ? (
					<div className="flex h-48 items-center justify-center text-sm text-muted-foreground">
						No chart data for this period.
					</div>
				) : (
					<div style={{ width: '100%', height }}>
						<ResponsiveContainer width="100%" height="100%">
							{type === 'line' ? (
								<LineChart data={data}>
									<CartesianGrid strokeDasharray="3 3" />
									<XAxis dataKey={xKey} tick={{ fontSize: 12 }} />
									<YAxis tick={{ fontSize: 12 }} />
									<Tooltip />
									<Legend />
									{series.map((s, idx) => (
										<Line
											key={s.dataKey}
											type="monotone"
											dataKey={s.dataKey}
											name={s.name}
											stroke={
												s.color ??
												DEFAULT_COLORS[idx % DEFAULT_COLORS.length]
											}
											strokeWidth={2}
										/>
									))}
								</LineChart>
							) : (
								<BarChart data={data}>
									<CartesianGrid strokeDasharray="3 3" />
									<XAxis dataKey={xKey} tick={{ fontSize: 12 }} />
									<YAxis tick={{ fontSize: 12 }} />
									<Tooltip />
									<Legend />
									{series.map((s, idx) => (
										<Bar
											key={s.dataKey}
											dataKey={s.dataKey}
											name={s.name}
											fill={
												s.color ??
												DEFAULT_COLORS[idx % DEFAULT_COLORS.length]
											}
											radius={[4, 4, 0, 0]}
										/>
									))}
								</BarChart>
							)}
						</ResponsiveContainer>
					</div>
				)}
			</CardContent>
		</Card>
	);
}
