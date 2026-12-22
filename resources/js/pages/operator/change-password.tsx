import { Head, router } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { OperatorLayout } from '@/layouts/operator-layout';
import { appUrl } from '@/lib/http';

interface Props {
	operator: {
		id_operator: number;
		nik: string;
		nama_operator: string;
		divisi: string;
	};
}

export default function OperatorChangePassword({ operator }: Props) {
	const [passwordOld, setPasswordOld] = useState('');
	const [newPass, setNewPass] = useState('');
	const [confirmPass, setConfirmPass] = useState('');

	const handleSubmit = (e: FormEvent) => {
		e.preventDefault();
		router.post(appUrl(`login_op/change_passwordAct/${operator.id_operator}`), {
			password_old: passwordOld,
			newPass,
			confirmPass,
		});
	};

	return (
		<OperatorLayout title="Ganti Password Operator">
			<Head title="Change Password" />
			<Card className="mx-auto max-w-md">
				<CardHeader>
					<CardTitle className="text-base">
						{operator.nama_operator} ({operator.nik})
					</CardTitle>
				</CardHeader>
				<CardContent>
					<form onSubmit={handleSubmit} className="space-y-4">
						<div className="space-y-1.5">
							<Label htmlFor="password_old">Kata Sandi Lama</Label>
							<Input
								id="password_old"
								type="password"
								value={passwordOld}
								onChange={(e) => setPasswordOld(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1.5">
							<Label htmlFor="newPass">Kata Sandi Baru</Label>
							<Input
								id="newPass"
								type="password"
								value={newPass}
								onChange={(e) => setNewPass(e.target.value)}
								required
							/>
						</div>
						<div className="space-y-1.5">
							<Label htmlFor="confirmPass">Konfirmasi Kata Sandi Baru</Label>
							<Input
								id="confirmPass"
								type="password"
								value={confirmPass}
								onChange={(e) => setConfirmPass(e.target.value)}
								required
							/>
						</div>
						<Button type="submit" className="w-full">
							Simpan Password
						</Button>
					</form>
				</CardContent>
			</Card>
		</OperatorLayout>
	);
}
