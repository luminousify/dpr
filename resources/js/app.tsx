import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';

const appName = import.meta.env.VITE_APP_NAME || 'DPR Injection';

void createInertiaApp({
	title: (title) => (title ? `${title} - ${appName}` : appName),
	strictMode: true,
	withApp(app) {
		return (
			<TooltipProvider delayDuration={0}>
				{app}
				<Toaster richColors position="top-right" />
			</TooltipProvider>
		);
	},
	progress: {
		color: '#0ea5e9',
	},
});

initializeTheme();
