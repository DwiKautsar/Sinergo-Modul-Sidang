import { Head, router, usePage } from '@inertiajs/react';
import { AlertCircle, ArrowRight, KeyRound, ShieldCheck, UserCheck } from 'lucide-react';
import { useState } from 'react';
import type { FlashMessages, UserRole } from '@/types';

interface DevLoginUser {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    nim: string | null;
    nip: string | null;
}

interface LoginPageProps {
    ssoConfigured: boolean;
    devLoginEnabled: boolean;
    devUsers: DevLoginUser[];
}

const ROLE_BADGE_MAP: Record<UserRole, { label: string; badgeClass: string }> = {
    mahasiswa: {
        label: 'Mahasiswa',
        badgeClass: 'bg-blue-50 text-blue-700 border-blue-200',
    },
    dosen: {
        label: 'Dosen',
        badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    },
    kaprodi: {
        label: 'Kaprodi',
        badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200',
    },
    staff_kaprodi: {
        label: 'Staff Kaprodi',
        badgeClass: 'bg-amber-50 text-amber-700 border-amber-200',
    },
    admin: {
        label: 'Admin Prodi',
        badgeClass: 'bg-slate-100 text-slate-700 border-slate-300',
    },
};

export default function Login({
    ssoConfigured,
    devLoginEnabled,
    devUsers,
}: LoginPageProps) {
    const page = usePage<{ flash?: FlashMessages }>();
    const flash = page.props.flash;
    const [submittingUserId, setSubmittingUserId] = useState<number | null>(null);

    const handleDevLogin = (userId: number) => {
        setSubmittingUserId(userId);
        router.post(
            '/auth/dev-login',
            { user_id: userId },
            {
                onFinish: () => setSubmittingUserId(null),
            },
        );
    };

    return (
        <>
            <Head title="Masuk — SINERGO Modul Sidang TA" />

            <div className="min-h-screen w-full overflow-x-clip bg-brand-canvas text-brand-navy">
                <div className="mx-auto flex min-h-screen max-w-6xl flex-col justify-center px-4 py-8 sm:px-6 lg:px-8">
                    <div
                        className={`grid grid-cols-1 gap-6 ${
                            devLoginEnabled && devUsers.length > 0
                                ? 'lg:grid-cols-12 lg:items-start'
                                : 'mx-auto w-full max-w-lg'
                        }`}
                    >
                        <section
                            className={`rounded-[24px] border border-[#dce4f5] bg-white p-6 shadow-sm sm:p-8 ${
                                devLoginEnabled && devUsers.length > 0 ? 'lg:col-span-5' : ''
                            }`}
                        >
                            <div className="flex items-center gap-3">
                                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-[#14213d] text-white shadow-sm">
                                    <ShieldCheck className="h-6 w-6" />
                                </div>
                                <div>
                                    <p className="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-primary">
                                        SINERGO · Prodi RPL UPI
                                    </p>
                                    <h1 className="text-xl font-bold text-[#14213d] sm:text-2xl">
                                        Modul Sidang Tugas Akhir
                                    </h1>
                                </div>
                            </div>

                            <p className="mt-4 text-sm leading-relaxed text-[#5c6b86]">
                                Masuk menggunakan akun Single Sign-On (SSO) resmi Universitas Pendidikan
                                Indonesia untuk mengakses portal Mahasiswa, Dosen, atau Kaprodi.
                            </p>

                            {flash?.error && (
                                <div
                                    role="alert"
                                    className="mt-5 flex items-start gap-3 rounded-[14px] border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                                >
                                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                                    <span>{flash.error}</span>
                                </div>
                            )}

                            {flash?.warning && (
                                <div
                                    role="status"
                                    className="mt-5 flex items-start gap-3 rounded-[14px] border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
                                >
                                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                                    <span>{flash.warning}</span>
                                </div>
                            )}

                            {flash?.success && (
                                <div
                                    role="status"
                                    className="mt-5 rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                                >
                                    {flash.success}
                                </div>
                            )}

                            <div className="mt-6 space-y-3">
                                <a
                                    href="/auth/login"
                                    className="flex min-h-[48px] w-full items-center justify-center gap-2.5 rounded-[14px] bg-[#14213d] px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#1e3159] focus:outline-none focus:ring-2 focus:ring-brand-primary focus:ring-offset-2"
                                >
                                    <KeyRound className="h-4 w-4 shrink-0" />
                                    <span>Masuk dengan SSO SINERGO</span>
                                    <ArrowRight className="h-4 w-4 shrink-0" />
                                </a>

                                <div className="rounded-[14px] border border-[#e3eaf7] bg-[#f8faff] p-4">
                                    <div className="flex items-center gap-2">
                                        <img
                                            src="/images/figma/icons/sso-sparkle.svg"
                                            alt=""
                                            className="h-4 w-4 shrink-0"
                                        />
                                        <span className="text-xs font-bold text-[#14213d]">
                                            {ssoConfigured
                                                ? 'Autentikasi OIDC (PKCE S256 & RS256 JWKS)'
                                                : 'Konfigurasi SSO belum lengkap'}
                                        </span>
                                    </div>
                                    <p className="mt-1.5 text-xs leading-relaxed text-[#6b7b96]">
                                        Role portal diarahkan otomatis berdasarkan klaim identitas dari
                                        server SSO utama.
                                    </p>
                                </div>
                            </div>
                        </section>

                        {devLoginEnabled && devUsers.length > 0 && (
                            <section className="rounded-[24px] border border-[#dce4f5] bg-white p-6 shadow-sm sm:p-7 lg:col-span-7">
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf2fb] pb-4">
                                    <div>
                                        <span className="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                            Mode Pengembangan Lokal
                                        </span>
                                        <h2 className="mt-2 text-base font-bold text-[#14213d] sm:text-lg">
                                            Akses Pengujian Lokal (Akun Supabase)
                                        </h2>
                                    </div>
                                    <span className="text-xs font-medium text-[#71809b]">
                                        {devUsers.length} akun tersedia
                                    </span>
                                </div>

                                <div className="mt-4 grid max-h-[460px] grid-cols-1 gap-2.5 overflow-y-auto pr-1 sm:grid-cols-2">
                                    {devUsers.map((user) => {
                                        const badge = ROLE_BADGE_MAP[user.role] ?? ROLE_BADGE_MAP.mahasiswa;
                                        const identifier = user.nim ? `NIM ${user.nim}` : user.nip ? `NIP ${user.nip}` : user.email;
                                        const isSubmitting = submittingUserId === user.id;

                                        return (
                                            <div
                                                key={user.id}
                                                className="flex flex-col justify-between gap-3 rounded-[14px] border border-[#e3eaf7] bg-[#f9fbff] p-3.5 transition hover:border-brand-primary/40"
                                            >
                                                <div className="min-w-0">
                                                    <div className="flex items-center justify-between gap-2">
                                                        <span
                                                            className={`inline-flex shrink-0 items-center rounded-full border px-2 py-0.5 text-[10px] font-bold ${badge.badgeClass}`}
                                                        >
                                                            {badge.label}
                                                        </span>
                                                    </div>
                                                    <p className="mt-2 truncate text-xs font-bold text-[#14213d]">
                                                        {user.name}
                                                    </p>
                                                    <p className="truncate text-[11px] text-[#6b7b96]">
                                                        {user.email}
                                                    </p>
                                                    <p className="mt-0.5 truncate text-[11px] font-medium text-[#4f607d]">
                                                        {identifier}
                                                    </p>
                                                </div>

                                                <button
                                                    type="button"
                                                    disabled={submittingUserId !== null}
                                                    onClick={() => handleDevLogin(user.id)}
                                                    className="inline-flex min-h-[38px] w-full items-center justify-center gap-1.5 rounded-[10px] border border-[#cfd9ec] bg-white px-3 py-1.5 text-xs font-bold text-[#14213d] transition hover:bg-[#14213d] hover:text-white disabled:opacity-60"
                                                >
                                                    <UserCheck className="h-3.5 w-3.5 shrink-0" />
                                                    <span>{isSubmitting ? 'Memproses...' : 'Masuk'}</span>
                                                </button>
                                            </div>
                                        );
                                    })}
                                </div>
                            </section>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
