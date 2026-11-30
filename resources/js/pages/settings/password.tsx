import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import { SuccessModal } from '@/components/success-modal';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler, useEffect, useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Password settings',
        href: '/settings/password',
    },
];

type PasswordForm = {
    current_password: string;
    password: string;
    password_confirmation: string;
};

interface PasswordProps {
    passwordMinLength: number;
}

export default function Password({ passwordMinLength }: PasswordProps) {
    const [showCurrentPassword, setShowCurrentPassword] = useState(false);
    const [showPassword, setShowPassword] = useState(false);
    const [showPasswordConfirmation, setShowPasswordConfirmation] = useState(false);

    const { data, setData, patch, errors, processing, setError, clearErrors } = useForm<PasswordForm>({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const [passwordMismatchError, setPasswordMismatchError] = useState<string | null>(null);
    const [passwordTouched, setPasswordTouched] = useState(false);

    const passwordLength = data.password.length;
    const meetsMinLength = passwordLength >= passwordMinLength;
    const passwordsMatch = data.password === data.password_confirmation;
    const lengthError = `The password must be at least ${passwordMinLength} characters.`;
    const showLengthError = passwordTouched && passwordLength > 0 && !meetsMinLength;
    const canSubmit = data.current_password !== '' && meetsMinLength && data.password_confirmation !== '' && passwordsMatch;
    const [successMessage, setSuccessMessage] = useState<string | null>(null);
    const [showSuccessModal, setShowSuccessModal] = useState(false);

    useEffect(() => {
        if (successMessage) {
            setShowSuccessModal(true);
            const timer = setTimeout(() => setShowSuccessModal(false), 3000);
            return () => clearTimeout(timer);
        }
    }, [successMessage]);

    const handlePasswordChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        setData('password', e.target.value);
        if (e.target.value !== data.password_confirmation && data.password_confirmation !== '') {
            setPasswordMismatchError('The password confirmation does not match.');
        } else {
            setPasswordMismatchError(null);
        }
    };

    const handlePasswordConfirmationChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        setData('password_confirmation', e.target.value);
        if (e.target.value !== data.password && data.password !== '') {
            setPasswordMismatchError('The password confirmation does not match.');
        } else {
            setPasswordMismatchError(null);
        }
    };

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        if (data.password !== data.password_confirmation) {
            setPasswordMismatchError('The password confirmation does not match.');
            return;
        }

        if (!meetsMinLength) {
            setPasswordTouched(true);
            setError('password', lengthError);
            return;
        }

        clearErrors();

        patch(route('password.update'), {
            preserveScroll: true,
            onSuccess: (page) => {
                setSuccessMessage(null);
                // Access flash message safely from page.props.flash?.success
                if (page?.props?.flash?.success) {
                    setSuccessMessage(page.props.flash.success);
                    setShowSuccessModal(true);
                }
                setData('current_password', '');
                setData('password', '');
                setData('password_confirmation', '');
                setPasswordTouched(false);
            },
            onError: () => {
                setSuccessMessage(null);
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Password settings" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall title="Password" description="Update your password" />

                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="current_password">Current password</Label>
                            <div className="relative">
                                <Input
                                    id="current_password"
                                    type={showCurrentPassword ? 'text' : 'password'}
                                    className="mt-1 block w-full"
                                    value={data.current_password}
                                    onChange={(e) => setData('current_password', e.target.value)}
                                    required
                                    autoComplete="current-password"
                                    placeholder="Current password"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="absolute top-0 right-0 h-full px-3 py-2 text-muted-foreground hover:bg-transparent hover:text-foreground"
                                    onClick={() => setShowCurrentPassword(!showCurrentPassword)}
                                >
                                    {showCurrentPassword ? 'Hide' : 'Show'}
                                </Button>
                            </div>
                            <InputError className="mt-2" message={errors.current_password} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">New password</Label>
                            <div className="relative">
                                <Input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    className="mt-1 block w-full"
                                    value={data.password}
                                    onChange={handlePasswordChange}
                                    onBlur={() => setPasswordTouched(true)}
                                    required
                                    autoComplete="new-password"
                                    placeholder="New password"
                                    minLength={passwordMinLength}
                                    aria-describedby="password_hint"
                                    aria-invalid={showLengthError || !!errors.password}
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="absolute top-0 right-0 h-full px-3 py-2 text-muted-foreground hover:bg-transparent hover:text-foreground"
                                    onClick={() => setShowPassword(!showPassword)}
                                >
                                    {showPassword ? 'Hide' : 'Show'}
                                </Button>
                            </div>
                            <p
                                id="password_hint"
                                aria-live="polite"
                                className={cn('text-sm', meetsMinLength ? 'text-green-700 dark:text-green-400' : 'text-muted-foreground')}
                            >
                                Must be at least {passwordMinLength} characters ({passwordLength}/{passwordMinLength}).
                            </p>
                            <InputError className="mt-2" message={errors.password || (showLengthError ? lengthError : undefined)} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">Confirm new password</Label>
                            <div className="relative">
                                <Input
                                    id="password_confirmation"
                                    type={showPasswordConfirmation ? 'text' : 'password'}
                                    className="mt-1 block w-full"
                                    value={data.password_confirmation}
                                    onChange={handlePasswordConfirmationChange}
                                    required
                                    autoComplete="new-password"
                                    placeholder="Confirm new password"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="absolute top-0 right-0 h-full px-3 py-2 text-muted-foreground hover:bg-transparent hover:text-foreground"
                                    onClick={() => setShowPasswordConfirmation(!showPasswordConfirmation)}
                                >
                                    {showPasswordConfirmation ? 'Hide' : 'Show'}
                                </Button>
                            </div>
                            <InputError className="mt-2" message={errors.password_confirmation || passwordMismatchError || undefined} />
                        </div>

                        <InputError message={(errors as Record<string, string | undefined>).password_update} />

                        <div className="flex items-center gap-4">
                            <Button disabled={processing || !canSubmit}>Save</Button>
                        </div>
                    </form>
                </div>
            </SettingsLayout>

            <SuccessModal open={showSuccessModal} onClose={() => setShowSuccessModal(false)} message={successMessage || ''} />
        </AppLayout>
    );
}
