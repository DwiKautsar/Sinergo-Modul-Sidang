import { Head } from '@inertiajs/react';
import { CheckCircle2, FileCheck2, ShieldCheck, Users } from 'lucide-react';
import type { SharedPageProps } from '@/types';

interface WelcomeProps extends SharedPageProps {
    appVersion: string;
}

export default function Welcome({ appVersion }: WelcomeProps) {
    return (
        <>
            <Head title="Beranda" />
            <main className="min-h-screen bg-slate-50 px-4 py-10 sm:px-6 lg:px-8 flex items-center justify-center">
                <div className="w-full max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-6">
                        <div>
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                                <CheckCircle2 className="h-3.5 w-3.5" />
                                Lingkungan Siap
                            </span>
                            <h1 className="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                                SINERGO — Modul Sidang Tugas Akhir
                            </h1>
                            <p className="mt-1 text-sm text-slate-600">
                                Program Studi Rekayasa Perangkat Lunak · UPI Kampus Cibiru
                            </p>
                        </div>
                        <span className="self-start rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-700 sm:self-center">
                            Laravel {appVersion} · React TS
                        </span>
                    </div>

                    <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div className="rounded-xl border border-slate-200 p-4">
                            <FileCheck2 className="h-5 w-5 text-blue-600" />
                            <h2 className="mt-3 text-sm font-semibold text-slate-900">
                                4 Tahap Sidang
                            </h2>
                            <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                Seminar Proposal, Sidang Kelayakan, Sidang Akhir, dan Yudisium dengan validasi berkas.
                            </p>
                        </div>
                        <div className="rounded-xl border border-slate-200 p-4">
                            <Users className="h-5 w-5 text-blue-600" />
                            <h2 className="mt-3 text-sm font-semibold text-slate-900">
                                3 Role Terpadu
                            </h2>
                            <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                Mahasiswa, Dosen (Pembimbing & Penguji), dan Kaprodi dalam satu alur kerja terstruktur.
                            </p>
                        </div>
                        <div className="rounded-xl border border-slate-200 p-4">
                            <ShieldCheck className="h-5 w-5 text-blue-600" />
                            <h2 className="mt-3 text-sm font-semibold text-slate-900">
                                Integrasi SSO SACIBIRU
                            </h2>
                            <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                Autentikasi OAuth 2.0 + PKCE + JWT RS256 siap dikonfigurasi melalui environment server.
                            </p>
                        </div>
                    </div>
                </div>
            </main>
        </>
    );
}
