import { Head, Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    Award,
    BookOpen,
    Building2,
    Calendar,
    CheckCircle2,
    Clock,
    FileBadge,
    FileCheck2,
    FileText,
    GitBranch,
    GraduationCap,
    Image,
    Languages,
    Receipt,
    Send,
    ShieldCheck,
} from 'lucide-react';
import { useState, type ChangeEvent, type FormEvent, type ReactNode } from 'react';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import type {
    SharedPageProps,
    StudentSummary,
    YudisiumBoardMember,
    YudisiumRegistrationData,
    YudisiumRequirementItem,
    YudisiumStatusData,
} from '@/types';

interface YudisiumProps extends SharedPageProps {
    student: StudentSummary;
    sidangAkhirCompleted: boolean;
    registration: YudisiumRegistrationData | null;
    requirements: YudisiumRequirementItem[];
    thesisSummary: {
        title: string;
        defenseDate: string;
        finalGradeLabel: string;
        boardMembers: YudisiumBoardMember[];
    };
    statusData: YudisiumStatusData;
    initialView: 'form' | 'status';
}

function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export default function YudisiumIndex({
    student,
    sidangAkhirCompleted,
    registration,
    requirements,
    thesisSummary,
    statusData,
    initialView,
    flash,
}: YudisiumProps) {
    const [activeView, setActiveView] = useState<'form' | 'status'>(initialView);

    const { data, setData, post, processing, progress, errors, clearErrors } = useForm<{
        git_repo_url: string;
        declaration_accepted: boolean;
        final_thesis_file: File | null;
        repository_receipt_file: File | null;
        library_clearance_file: File | null;
        diploma_birth_cert_file: File | null;
        graduation_photo_file: File | null;
        finance_clearance_file: File | null;
    }>({
        git_repo_url: registration?.gitRepoUrl ?? '',
        declaration_accepted: false,
        final_thesis_file: null,
        repository_receipt_file: null,
        library_clearance_file: null,
        diploma_birth_cert_file: null,
        graduation_photo_file: null,
        finance_clearance_file: null,
    });

    const handleFilePick = (
        field:
            | 'final_thesis_file'
            | 'repository_receipt_file'
            | 'library_clearance_file'
            | 'diploma_birth_cert_file'
            | 'graduation_photo_file'
            | 'finance_clearance_file',
        event: ChangeEvent<HTMLInputElement>,
    ) => {
        clearErrors(field);
        const file = event.target.files?.[0] ?? null;
        setData(field, file);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/mahasiswa/yudisium', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setActiveView('status');
            },
        });
    };

    const allRequirementsMet = requirements.every((item) => item.met);
    const sidangAkhirError = (errors as Record<string, string | undefined>).sidang_akhir;

    return (
        <MahasiswaLayout activeMenu="pendaftaran" student={student} canvasClassName="bg-white">
            <Head title="Yudisium" />

            <div className="space-y-7">
                {/* Breadcrumb & Page Header */}
                <div className="space-y-5 border-b border-brand-sky pb-6 pt-2">
                    <Link
                        href="/mahasiswa/beranda"
                        className="inline-flex items-center gap-1.5 text-[15px] font-medium text-brand-primary transition hover:underline"
                    >
                        <img
                            src="/images/figma/icons/arrow-left.svg"
                            alt=""
                            className="shrink-0"
                        />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div className="max-w-[700px]">
                            <h1 className="font-display text-[28px] font-semibold leading-tight text-brand-primary sm:text-[32px]">
                                {activeView === 'form'
                                    ? 'Pendaftaran Yudisium'
                                    : 'Status Yudisium'}
                            </h1>
                            <p className="mt-1.5 text-[14px] leading-[1.6] text-[#454555] sm:text-[15px]">
                                {activeView === 'form'
                                    ? 'Pastikan seluruh kewajiban akademik dan kelengkapan berkas sah sebelum mengajukan pendaftaran yudisium'
                                    : 'Pantau kemajuan verifikasi berkas yudisium, penetapan SK Yudisium, pencetakan transkrip akhir, hingga persiapan pelepasan wisuda Program Studi Rekayasa Perangkat Lunak UPI Kampus Cibiru.'}
                            </p>
                        </div>

                        <div className="inline-flex shrink-0 self-start rounded-[10px] border border-brand-sky bg-[#f2f7ff] p-1 shadow-2xs">
                            <button
                                type="button"
                                onClick={() => setActiveView('form')}
                                className={`rounded-[8px] px-3.5 py-1.5 text-[13px] font-semibold transition ${
                                    activeView === 'form'
                                        ? 'bg-brand-primary text-white'
                                        : 'text-[#6f7a91] hover:text-brand-primary'
                                }`}
                            >
                                Form Pendaftaran
                            </button>
                            <button
                                type="button"
                                onClick={() => setActiveView('status')}
                                className={`rounded-[8px] px-3.5 py-1.5 text-[13px] font-semibold transition ${
                                    activeView === 'status'
                                        ? 'bg-brand-primary text-white'
                                        : 'text-[#6f7a91] hover:text-brand-primary'
                                }`}
                            >
                                Status Yudisium
                            </button>
                        </div>
                    </div>
                </div>

                {flash?.success && (
                    <div className="flex items-center gap-2.5 rounded-[12px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] font-medium text-emerald-800">
                        <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                        <span>{flash.success}</span>
                    </div>
                )}

                {(!sidangAkhirCompleted || sidangAkhirError) && (
                    <div className="flex flex-col gap-3 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3.5 text-[13px] text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-2.5">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                {sidangAkhirError ??
                                    'Sidang Akhir beserta pengesahan naskah harus diselesaikan sebelum mengajukan pendaftaran Yudisium.'}
                            </span>
                        </div>
                        <Link
                            href="/mahasiswa/sidang-akhir"
                            className="inline-flex shrink-0 items-center self-start rounded-[8px] bg-amber-600 px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-amber-700 sm:self-center"
                        >
                            Ke Sidang Akhir →
                        </Link>
                    </div>
                )}

                {activeView === 'form' ? (
                    <form onSubmit={handleSubmit} className="space-y-6">
                        {/* Card 1: Syarat Pendaftaran */}
                        <section className="rounded-[12px] border border-brand-sky-border bg-brand-card p-6 shadow-2xs">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className="font-display text-[20px] font-semibold text-brand-primary">
                                    Syarat Pendaftaran
                                </h2>

                                {allRequirementsMet ? (
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-[#1bb354] px-3.5 py-1 text-[12px] font-semibold text-white">
                                        <img
                                            src="/images/figma/icons/check-white.svg"
                                            alt=""
                                            className="h-3.5 w-3.5 shrink-0"
                                        />
                                        <span>Semua Terpenuhi</span>
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-500 px-3.5 py-1 text-[12px] font-semibold text-white">
                                        <AlertCircle className="h-3.5 w-3.5 shrink-0" />
                                        <span>Menunggu Sidang Akhir</span>
                                    </span>
                                )}
                            </div>

                            <ul className="mt-5 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                {requirements.map((item) => (
                                    <li
                                        key={item.label}
                                        className="flex items-center gap-2.5 text-[14px] text-brand-navy sm:text-[15px]"
                                    >
                                        {item.met ? (
                                            <img
                                                src="/images/figma/icons/check-circle-green.svg"
                                                alt=""
                                                className="shrink-0"
                                            />
                                        ) : (
                                            <AlertCircle className="h-[17px] w-[17px] shrink-0 text-amber-600" />
                                        )}
                                        <span>{item.label}</span>
                                    </li>
                                ))}
                            </ul>
                        </section>

                        {/* Card 2: Data Mahasiswa */}
                        <section className="rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6">
                            <h2 className="font-display text-[20px] font-semibold text-brand-primary">
                                Data Mahasiswa
                            </h2>

                            <dl className="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">
                                <div>
                                    <dt className="text-[11px] font-semibold uppercase tracking-[0.8px] text-[#6f7a91]">
                                        NIM
                                    </dt>
                                    <dd className="mt-1 text-[15px] font-medium text-brand-navy">
                                        {student.nim}
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-[11px] font-semibold uppercase tracking-[0.8px] text-[#6f7a91]">
                                        NAMA
                                    </dt>
                                    <dd className="mt-1 text-[15px] font-medium text-brand-navy">
                                        {student.name}
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-[11px] font-semibold uppercase tracking-[0.8px] text-[#6f7a91]">
                                        PROGRAM STUDI
                                    </dt>
                                    <dd className="mt-1 text-[15px] font-medium text-brand-navy">
                                        Rekayasa Perangkat Lunak
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-[11px] font-semibold uppercase tracking-[0.8px] text-[#6f7a91]">
                                        ANGKATAN
                                    </dt>
                                    <dd className="mt-1 text-[15px] font-medium text-brand-navy">
                                        2024
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-[11px] font-semibold uppercase tracking-[0.8px] text-[#6f7a91]">
                                        STATUS AKADEMIK
                                    </dt>
                                    <dd className="mt-1.5">
                                        <span className="inline-flex items-center gap-1.5 rounded-[4px] bg-[#1bb354] px-2.5 py-0.5 text-[12px] font-semibold text-white">
                                            <img
                                                src="/images/figma/icons/check-white.svg"
                                                alt=""
                                                className="h-3 w-3 shrink-0"
                                            />
                                            <span>Aktif</span>
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </section>

                        {/* Card 3: Pengesahan Naskah Digital Kaprodi & Pembimbing */}
                        <section className="flex flex-col gap-4 rounded-[12px] border border-brand-sky bg-white p-6 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex items-start gap-4">
                                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-[12px] bg-brand-primary text-white">
                                    <ShieldCheck className="h-6 w-6" />
                                </div>
                                <div>
                                    <h2 className="font-display text-[18px] font-medium text-brand-deep sm:text-[20px]">
                                        Pengesahan Naskah Digital Kaprodi &amp; Pembimbing
                                    </h2>
                                    <p className="mt-1 text-[13px] text-[#454555]">
                                        Tanda tangan digital terenkripsi (UPI E-Sign) telah ditautkan secara valid ke naskah repositori.
                                    </p>
                                </div>
                            </div>

                            {sidangAkhirCompleted ? (
                                <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-[#1bb354] px-4 py-1 text-[12px] font-semibold text-white sm:self-center">
                                    <img
                                        src="/images/figma/icons/check-white.svg"
                                        alt=""
                                        className="h-3.5 w-3.5 shrink-0"
                                    />
                                    <span>LENGKAP &amp; SAH</span>
                                </span>
                            ) : (
                                <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-amber-500 px-4 py-1 text-[12px] font-semibold text-white sm:self-center">
                                    <Clock className="h-3.5 w-3.5 shrink-0" />
                                    <span>MENUNGGU SIDANG AKHIR</span>
                                </span>
                            )}
                        </section>

                        {/* Card 4: Data Naskah Skripsi & Tim Penguji */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6 shadow-2xs">
                            <div className="flex items-start gap-3 border-b border-[#e3e8f0] pb-4">
                                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] bg-brand-card text-brand-primary">
                                    <BookOpen className="h-5 w-5" />
                                </div>
                                <div>
                                    <h2 className="font-display text-[20px] font-medium text-brand-primary">
                                        Data Naskah Skripsi &amp; Tim Penguji
                                    </h2>
                                    <p className="mt-0.5 text-[13px] text-[#454555]">
                                        Informasi ini dicetak langsung ke Buku Wisuda UPI dan Ijazah Bilingual
                                    </p>
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <p className="text-[13px] font-medium text-brand-navy">
                                    Judul Skripsi (Bahasa Indonesia)
                                </p>
                                <div className="rounded-[8px] border border-brand-sky bg-white px-4 py-2.5 text-[15px] font-medium text-brand-navy">
                                    {thesisSummary.title}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="rounded-[8px] bg-brand-card p-3.5">
                                    <p className="text-[13px] text-[#454555]">
                                        Tanggal Pelaksanaan Sidang Akhir
                                    </p>
                                    <p className="mt-1 text-[15px] font-medium text-brand-navy">
                                        {thesisSummary.defenseDate}
                                    </p>
                                </div>
                                <div className="rounded-[8px] bg-brand-card p-3.5">
                                    <p className="text-[13px] text-[#454555]">
                                        Nilai Akhir Skripsi / Yudisium Skripsi
                                    </p>
                                    <p className="mt-1 text-[15px] font-medium text-brand-navy">
                                        {thesisSummary.finalGradeLabel}
                                    </p>
                                </div>
                            </div>

                            <div className="space-y-2">
                                <p className="text-[13px] font-medium text-brand-navy">
                                    Dewan Pembimbing &amp; Dewan Penguji Sidang
                                </p>

                                <div className="overflow-x-auto rounded-[8px] border border-brand-sky bg-white">
                                    <table className="min-w-[640px] w-full text-left text-[13px]">
                                        <thead className="bg-[#c4e7ff] text-brand-navy">
                                            <tr>
                                                <th className="px-4 py-2.5 font-bold">Peran</th>
                                                <th className="px-4 py-2.5 font-bold">Nama Dosen &amp; Gelar</th>
                                                <th className="px-4 py-2.5 font-bold">NIP</th>
                                                <th className="px-4 py-2.5 text-right font-bold">
                                                    Status Verifikasi Naskah
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-[#e9eef6]">
                                            {thesisSummary.boardMembers.map((member) => (
                                                <tr key={member.role}>
                                                    <td className="px-4 py-2.5 font-medium text-brand-navy">
                                                        {member.role}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-[#161c22]">
                                                        {member.name}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-[#454555]">
                                                        {member.nip}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right">
                                                        <span className="inline-flex items-center gap-1 rounded-[4px] bg-brand-primary px-2 py-0.5 text-[12px] font-medium text-white">
                                                            <img
                                                                src="/images/figma/icons/check-white.svg"
                                                                alt=""
                                                                className="h-3 w-3 shrink-0"
                                                            />
                                                            <span>{member.statusLabel}</span>
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </section>

                        {/* Card 5: Unggah Berkas Persyaratan Yudisium */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-6 shadow-2xs">
                            <div className="border-b border-[#e3e8f0] pb-4">
                                <h2 className="font-display text-[20px] font-medium text-brand-primary">
                                    Unggah Berkas Persyaratan Yudisium
                                </h2>
                                <p className="mt-0.5 text-[13px] text-[#454555]">
                                    Unggah dokumen kelengkapan berkas akademik untuk penerbitan Ijazah &amp; Transkrip
                                </p>
                            </div>

                            {/* URL Repositori Source Code Aplikasi */}
                            <div className="space-y-1.5 rounded-[12px] border border-brand-sky bg-white p-4">
                                <label
                                    htmlFor="yudisium-git-repo"
                                    className="flex items-center gap-2 text-[15px] font-medium text-brand-navy"
                                >
                                    <GitBranch className="h-4 w-4 shrink-0 text-brand-primary" />
                                    <span>
                                        URL Repositori Source Code Aplikasi (GitHub / GitLab){' '}
                                        <span className="text-brand-primary">*</span>
                                    </span>
                                </label>
                                <input
                                    id="yudisium-git-repo"
                                    type="url"
                                    value={data.git_repo_url}
                                    onChange={(e) => {
                                        clearErrors('git_repo_url');
                                        setData('git_repo_url', e.target.value);
                                    }}
                                    placeholder="https://github.com/username/project-tugas-akhir"
                                    className="w-full rounded-[8px] border border-brand-sky bg-[#f7f9ff] px-4 py-2.5 text-[14px] text-brand-navy placeholder:text-[#9ca3af] focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                                />
                                <p className="text-[12px] text-[#454555]">
                                    Digunakan Prodi sebagai arsip kode sumber aplikasi tugas akhir (pengganti unggahan arsip ZIP besar).
                                </p>
                                {errors.git_repo_url && (
                                    <p className="text-[13px] font-medium text-rose-600">
                                        {errors.git_repo_url}
                                    </p>
                                )}
                            </div>

                            {/* 6 File Upload Rows */}
                            <div className="space-y-4">
                                <YudisiumUploadRow
                                    id="final-thesis-file"
                                    title="Softfile Naskah Skripsi Final (Lengkap Lembar Pengesahan)"
                                    description="Format PDF, maksimal 20 MB. Sudah termasuk lembar pengesahan TTD/barcode."
                                    accept=".pdf"
                                    icon={<FileText className="h-5 w-5 text-brand-primary" />}
                                    file={data.final_thesis_file}
                                    existingName={registration?.finalThesisFileName}
                                    existingSize={registration?.finalThesisFileSize}
                                    error={errors.final_thesis_file}
                                    onChange={(e) => handleFilePick('final_thesis_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="repository-receipt-file"
                                    title="Bukti Unggah Repositori Perpustakaan UPI (PDF)"
                                    description="Bukti tanda terima deposit repositori daring UPI Kampus Cibiru."
                                    accept=".pdf"
                                    icon={<Building2 className="h-5 w-5 text-brand-primary" />}
                                    file={data.repository_receipt_file}
                                    existingName={registration?.repositoryReceiptFileName}
                                    existingSize={registration?.repositoryReceiptFileSize}
                                    error={errors.repository_receipt_file}
                                    onChange={(e) => handleFilePick('repository_receipt_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="library-clearance-file"
                                    title="Surat Bebas Pustaka Universitas & Fakultas (PDF)"
                                    description="Surat keterangan tidak memiliki pinjaman buku dari Perpustakaan Pusat UPI & Cibiru."
                                    accept=".pdf"
                                    icon={<FileCheck2 className="h-5 w-5 text-brand-primary" />}
                                    file={data.library_clearance_file}
                                    existingName={registration?.libraryClearanceFileName}
                                    existingSize={registration?.libraryClearanceFileSize}
                                    error={errors.library_clearance_file}
                                    onChange={(e) => handleFilePick('library_clearance_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="diploma-birth-cert-file"
                                    title="Ijazah Terakhir / Akta Kelahiran Legalisir (PDF)"
                                    description="Untuk validasi penulisan nama, tempat dan tanggal lahir pada ijazah sarjana."
                                    accept=".pdf"
                                    icon={<FileBadge className="h-5 w-5 text-brand-primary" />}
                                    file={data.diploma_birth_cert_file}
                                    existingName={registration?.diplomaBirthCertFileName}
                                    existingSize={registration?.diplomaBirthCertFileSize}
                                    error={errors.diploma_birth_cert_file}
                                    onChange={(e) => handleFilePick('diploma_birth_cert_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="graduation-photo-file"
                                    title="Pasfoto Wisuda Formal (Format JPG/PNG, 4x6)"
                                    description="Latar belakang merah polos, mengenakan jas/blazer hitam dan kemeja putih rapi sesuai pedoman wisuda UPI."
                                    accept=".jpg,.jpeg,.png"
                                    icon={<Image className="h-5 w-5 text-brand-primary" />}
                                    file={data.graduation_photo_file}
                                    existingName={registration?.graduationPhotoFileName}
                                    existingSize={registration?.graduationPhotoFileSize}
                                    error={errors.graduation_photo_file}
                                    onChange={(e) => handleFilePick('graduation_photo_file', e)}
                                />

                                <YudisiumUploadRow
                                    id="finance-clearance-file"
                                    title="Bukti Bebas Tunggakan IKK / Keuangan UPI (PDF)"
                                    description="Surat keterangan lunas kewajiban keuangan universitas dari Kasubag Keuangan UPI Kampus Cibiru."
                                    accept=".pdf"
                                    icon={<Receipt className="h-5 w-5 text-brand-primary" />}
                                    file={data.finance_clearance_file}
                                    existingName={registration?.financeClearanceFileName}
                                    existingSize={registration?.financeClearanceFileSize}
                                    error={errors.finance_clearance_file}
                                    onChange={(e) => handleFilePick('finance_clearance_file', e)}
                                />

                                {/* Auto-detected SIAK Item: PTESOL/TOEFL */}
                                <div className="flex flex-col gap-3 rounded-[12px] border border-brand-sky bg-brand-card p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex items-start gap-3.5">
                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] bg-[#c4e7ff] text-brand-primary">
                                            <Languages className="h-5 w-5" />
                                        </div>
                                        <div>
                                            <p className="text-[15px] font-medium text-brand-navy">
                                                Sertifikat Kemampuan Bahasa Inggris (PTESOL/TOEFL) *
                                            </p>
                                            <p className="mt-0.5 text-[13px] text-[#454555]">
                                                Standar minimum skor S1 Rekayasa Perangkat Lunak UPI: ≥ 450
                                            </p>
                                            <p className="mt-1 flex items-center gap-1.5 text-[13px] font-medium text-brand-navy">
                                                <img
                                                    src="/images/figma/icons/check-circle-green.svg"
                                                    alt=""
                                                    className="h-3.5 w-3.5 shrink-0"
                                                />
                                                <span>Terdeteksi di SIAK: Skor 510 (PTESOL Balai Bahasa UPI)</span>
                                                <span className="text-brand-primary">· Memenuhi Syarat</span>
                                            </p>
                                        </div>
                                    </div>

                                    <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-[#1bb354] px-3.5 py-1 text-[12px] font-medium text-white sm:self-center">
                                        <img
                                            src="/images/figma/icons/check-white.svg"
                                            alt=""
                                            className="h-3 w-3 shrink-0"
                                        />
                                        <span>Diterima</span>
                                    </span>
                                </div>
                            </div>

                            {/* Checklist Pernyataan Kebenaran Data */}
                            <div className="space-y-1.5 pt-2">
                                <label className="flex cursor-pointer items-start gap-3 rounded-[8px] bg-[#e9eef6] p-4 text-[13px] leading-[1.6] text-[#161c22]">
                                    <input
                                        type="checkbox"
                                        checked={data.declaration_accepted}
                                        onChange={(e) => {
                                            clearErrors('declaration_accepted');
                                            setData('declaration_accepted', e.target.checked);
                                        }}
                                        className="mt-1 h-4 w-4 shrink-0 rounded border-[#c9d3e6] text-brand-primary focus:ring-brand-primary"
                                    />
                                    <span>
                                        Saya menyatakan dengan sesungguhnya bahwa seluruh data, naskah skripsi final, dan berkas administratif yang diajukan adalah benar, orisinal, serta telah disetujui oleh Dewan Penguji dan Ketua Program Studi Rekayasa Perangkat Lunak UPI Kampus Cibiru. Apabila di kemudian hari terdapat ketidaksesuaian, saya bersedia menerima sanksi akademik yang berlaku.
                                    </span>
                                </label>
                                {errors.declaration_accepted && (
                                    <p className="text-[13px] font-medium text-rose-600">
                                        {errors.declaration_accepted}
                                    </p>
                                )}
                            </div>

                            {progress && (
                                <div className="space-y-1">
                                    <div className="h-2 w-full overflow-hidden rounded-full bg-white">
                                        <div
                                            className="h-full bg-[#1bb354] transition-all"
                                            style={{ width: `${progress.percentage ?? 0}%` }}
                                        />
                                    </div>
                                    <p className="text-right text-[12px] font-medium text-[#454555]">
                                        Mengunggah berkas yudisium {progress.percentage ?? 0}%
                                    </p>
                                </div>
                            )}

                            {/* Action Buttons */}
                            <div className="flex flex-wrap items-center justify-end gap-3 border-t border-[#e3e8f0] pt-4">
                                <Link
                                    href="/mahasiswa/beranda"
                                    className="inline-flex h-[46px] items-center justify-center rounded-[8px] border border-[#c9d3e6] bg-[#e3e8ff] px-6 text-[15px] font-medium text-[#7d8590] transition hover:bg-slate-200/70"
                                >
                                    Batal
                                </Link>
                                <button
                                    type="submit"
                                    disabled={processing || !sidangAkhirCompleted}
                                    className="inline-flex h-[46px] items-center justify-center gap-2 rounded-[8px] bg-[#1bb354] px-7 text-[15px] font-medium text-white shadow-2xs transition hover:bg-[#179948] disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <Send className="h-4 w-4 shrink-0" />
                                    <span>{processing ? 'Mengirim...' : 'Kirim Pendaftaran Yudisium'}</span>
                                </button>
                            </div>
                        </section>
                    </form>
                ) : (
                    <div className="space-y-6">
                        {/* 6-Step Horizontal Tracker */}
                        <section className="rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-5 sm:p-6">
                            <div className="overflow-x-auto pb-2">
                                <div className="grid min-w-[680px] grid-cols-6 gap-2">
                                    {statusData.steps.map((step, idx) => (
                                        <div
                                            key={step.number}
                                            className="relative flex flex-col items-center text-center"
                                        >
                                            {idx < statusData.steps.length - 1 && (
                                                <div
                                                    className={`absolute left-[58%] right-[-42%] top-[20px] h-[2px] ${
                                                        step.completed ? 'bg-[#1bb354]' : 'bg-[#bfd8ea]'
                                                    }`}
                                                    aria-hidden="true"
                                                />
                                            )}

                                            <div
                                                className={`relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[13px] ${
                                                    step.completed
                                                        ? 'bg-[#1bb354] text-white'
                                                        : 'border border-brand-sky bg-white font-medium text-brand-navy'
                                                }`}
                                            >
                                                {step.completed ? (
                                                    <img
                                                        src="/images/figma/icons/check-white.svg"
                                                        alt=""
                                                        className="h-4 w-4 shrink-0"
                                                    />
                                                ) : (
                                                    <span>{step.number}</span>
                                                )}
                                            </div>

                                            <p className="mt-2.5 text-[12px] font-medium leading-[1.35] text-brand-navy">
                                                {step.number}. {step.label}
                                            </p>
                                            <p className="mt-1 text-[11px] text-[#6f7a91]">
                                                {step.statusLabel}
                                            </p>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </section>

                        {/* Top Grid: Keputusan Hasil Yudisium + Agenda Wisuda */}
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            {/* Left: Keputusan Hasil Yudisium */}
                            <section className="space-y-4 rounded-[12px] bg-brand-card p-6 shadow-2xs lg:col-span-7">
                                <div className="flex items-center gap-2 border-b border-[#e3e8f0] pb-3">
                                    <Award className="h-5 w-5 shrink-0 text-brand-deep" />
                                    <h2 className="font-display text-[20px] font-medium text-brand-deep">
                                        Keputusan Hasil Yudisium
                                    </h2>
                                </div>

                                <div className="space-y-3">
                                    <div className="flex items-center justify-between gap-3 rounded-[8px] bg-brand-deep p-4 text-white">
                                        <div className="flex items-center gap-3">
                                            <GraduationCap className="h-6 w-6 shrink-0 text-brand-sky-border" />
                                            <div>
                                                <p className="text-[12px] text-brand-sky-border">
                                                    Status Kelulusan
                                                </p>
                                                <p className="text-[16px] font-semibold">
                                                    {statusData.graduationStatus}
                                                </p>
                                            </div>
                                        </div>
                                        <CheckCircle2 className="h-5 w-5 shrink-0 text-white" />
                                    </div>

                                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-[8px] border border-brand-deep bg-[#ffdf9b] p-4 text-brand-deep">
                                        <div className="flex items-center gap-3">
                                            <Award className="h-5 w-5 shrink-0" />
                                            <div>
                                                <p className="text-[12px] font-medium">
                                                    Predikat Kelulusan
                                                </p>
                                                <p className="text-[16px] font-bold">
                                                    {statusData.predicateLabel}
                                                </p>
                                            </div>
                                        </div>
                                        <span className="rounded-[4px] bg-brand-deep px-2.5 py-1 text-[12px] font-semibold text-white">
                                            {statusData.yudisiumWave}
                                        </span>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="rounded-[8px] bg-white p-4">
                                        <p className="text-[13px] text-[#454555]">
                                            Indeks Prestasi Kumulatif
                                        </p>
                                        <p className="mt-1 flex items-baseline gap-1.5">
                                            <span className="font-display text-[32px] font-bold leading-tight text-brand-deep">
                                                {statusData.gpa}
                                            </span>
                                            <span className="text-[13px] text-[#454555]">/ 4.00</span>
                                        </p>
                                        <p className="mt-1 text-[12px] font-light text-[#1c6586]">
                                            {statusData.gpaNote}
                                        </p>
                                    </div>

                                    <div className="rounded-[8px] bg-white p-4">
                                        <p className="text-[13px] text-[#454555]">
                                            Beban Studi Diselesaikan
                                        </p>
                                        <p className="mt-1 flex items-baseline gap-1.5">
                                            <span className="font-display text-[32px] font-bold leading-tight text-brand-deep">
                                                {statusData.totalCredits}
                                            </span>
                                            <span className="text-[13px] text-[#454555]">SKS</span>
                                        </p>
                                        <p className="mt-1 text-[12px] font-light text-[#1c6586]">
                                            {statusData.creditsNote}
                                        </p>
                                    </div>
                                </div>

                                <dl className="divide-y divide-[#e3e8f0] rounded-[8px] bg-[#e9eef6] px-4 py-2 text-[13px]">
                                    <div className="flex items-center justify-between gap-4 py-2">
                                        <dt className="text-[#454555]">Nomor Berkas Registrasi</dt>
                                        <dd className="font-mono font-medium text-brand-deep">
                                            {statusData.registrationNumber}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between gap-4 py-2">
                                        <dt className="text-[#454555]">Waktu Pengajuan</dt>
                                        <dd className="font-medium text-brand-deep">
                                            {statusData.submittedAt}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between gap-4 py-2">
                                        <dt className="text-[#454555]">Masa Studi Terpakai</dt>
                                        <dd className="font-medium text-brand-deep">
                                            {statusData.studyDuration}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between gap-4 py-2">
                                        <dt className="text-[#454555]">Nomor SK Yudisium</dt>
                                        <dd className="font-semibold text-[#291d00]">
                                            {statusData.skNumber}
                                        </dd>
                                    </div>
                                </dl>
                            </section>

                            {/* Right: Agenda & Pelaksanaan Wisuda */}
                            <section className="flex flex-col justify-between space-y-4 self-start rounded-[12px] bg-brand-card p-6 shadow-2xs lg:col-span-5">
                                <div className="space-y-4">
                                    <div className="flex items-center gap-2 border-b border-[#e3e8f0] pb-3">
                                        <Calendar className="h-5 w-5 shrink-0 text-brand-deep" />
                                        <h2 className="font-display text-[20px] font-medium text-brand-deep">
                                            Agenda &amp; Pelaksanaan Wisuda
                                        </h2>
                                    </div>

                                    <div className="flex items-start gap-4 rounded-[8px] bg-white p-4">
                                        <div className="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-[8px] bg-[#c4e7ff] text-brand-deep">
                                            <span className="text-[11px] font-bold uppercase leading-none">
                                                {statusData.ceremony.monthShort}
                                            </span>
                                            <span className="font-display text-[20px] font-extrabold leading-none">
                                                {statusData.ceremony.day}
                                            </span>
                                        </div>

                                        <div className="min-w-0">
                                            <p className="text-[15px] font-semibold leading-snug text-brand-deep">
                                                {statusData.ceremony.title}
                                            </p>
                                            <p className="mt-1 text-[13px] text-[#454555]">
                                                {statusData.ceremony.location}
                                            </p>
                                            <p className="mt-1 text-[12px] font-light text-[#454555]">
                                                {statusData.ceremony.sessionTime}
                                            </p>
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div className="rounded-[8px] bg-white p-3">
                                            <p className="text-[12px] font-light text-[#454555]">
                                                Peminjaman Toga
                                            </p>
                                            <p className="mt-1 text-[13px] font-semibold text-brand-deep">
                                                {statusData.ceremony.togaInfo}
                                            </p>
                                        </div>
                                        <div className="rounded-[8px] bg-white p-3">
                                            <p className="text-[12px] font-light text-[#454555]">
                                                Undangan Orang Tua
                                            </p>
                                            <p className="mt-1 text-[13px] font-semibold text-brand-deep">
                                                {statusData.ceremony.parentQuota}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <a
                                    href={statusData.ceremony.guideUrl}
                                    className="inline-flex w-full items-center justify-center gap-2 rounded-[8px] border border-brand-deep bg-white px-4 py-2.5 text-[13px] font-semibold text-brand-deep transition hover:bg-brand-deep hover:text-white"
                                >
                                    <BookOpen className="h-4 w-4 shrink-0" />
                                    <span>Panduan Teknis Wisuda UPI (.rtf)</span>
                                </a>
                            </section>
                        </div>

                        {/* Bottom Full-Width Card: Penerbitan Dokumen Resmi & Unduhan */}
                        <section className="space-y-4 rounded-[12px] bg-brand-card p-6 shadow-2xs">
                            <div className="flex items-center gap-2 border-b border-[#e3e8f0] pb-3">
                                <FileCheck2 className="h-5 w-5 shrink-0 text-brand-deep" />
                                <h2 className="font-display text-[20px] font-medium text-brand-deep">
                                    Penerbitan Dokumen Resmi &amp; Unduhan
                                </h2>
                            </div>

                            <div className="space-y-3">
                                {statusData.documents.map((doc) => (
                                    <div
                                        key={doc.key}
                                        className="flex flex-col gap-4 rounded-[8px] bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="flex items-start gap-4">
                                            <div
                                                className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] ${
                                                    doc.available
                                                        ? 'bg-brand-primary text-white'
                                                        : 'bg-[#e3e8f0] text-[#454555]'
                                                }`}
                                            >
                                                {doc.available ? (
                                                    <FileCheck2 className="h-5 w-5" />
                                                ) : (
                                                    <Clock className="h-5 w-5" />
                                                )}
                                            </div>

                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <p className="text-[15px] font-semibold text-brand-deep">
                                                        {doc.title}
                                                    </p>
                                                    <span
                                                        className={`rounded-[4px] px-2 py-0.5 text-[11px] font-semibold ${
                                                            doc.badgeTone === 'primary'
                                                                ? 'bg-brand-deep text-white'
                                                                : 'border border-brand-deep bg-[#ffdf9b] text-brand-deep'
                                                        }`}
                                                    >
                                                        {doc.badgeLabel}
                                                    </span>
                                                </div>
                                                <p className="mt-1 text-[13px] text-[#454555]">
                                                    {doc.description}
                                                </p>
                                                <p className="mt-1 text-[12px] font-light text-[#454555]">
                                                    {doc.meta}
                                                </p>
                                            </div>
                                        </div>

                                        {doc.available && doc.downloadUrl ? (
                                            <a
                                                href={doc.downloadUrl}
                                                className="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-[8px] border border-brand-deep bg-brand-deep px-4 py-2 text-[13px] font-semibold text-white transition hover:bg-brand-primary sm:self-center"
                                            >
                                                <img
                                                    src="/images/figma/icons/download.svg"
                                                    alt=""
                                                    className="h-3.5 w-3.5 shrink-0"
                                                />
                                                <span>{doc.buttonLabel}</span>
                                            </a>
                                        ) : (
                                            <span className="inline-flex shrink-0 cursor-not-allowed items-center justify-center gap-2 self-start rounded-[8px] bg-[#e3e8f0] px-4 py-2 text-[13px] font-semibold text-[#454555] opacity-80 sm:self-center">
                                                <Clock className="h-3.5 w-3.5 shrink-0" />
                                                <span>{doc.buttonLabel}</span>
                                            </span>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </section>
                    </div>
                )}
            </div>
        </MahasiswaLayout>
    );
}

interface YudisiumUploadRowProps {
    id: string;
    title: string;
    description: string;
    accept: string;
    icon: ReactNode;
    file: File | null;
    existingName?: string;
    existingSize?: string;
    error?: string;
    onChange: (event: ChangeEvent<HTMLInputElement>) => void;
}

function YudisiumUploadRow({
    id,
    title,
    description,
    accept,
    icon,
    file,
    existingName,
    existingSize,
    error,
    onChange,
}: YudisiumUploadRowProps) {
    const hasFile = Boolean(file || existingName);

    return (
        <div className="space-y-1.5">
            <div
                className={`flex flex-col gap-3 rounded-[12px] border border-brand-sky p-4 sm:flex-row sm:items-center sm:justify-between ${
                    hasFile ? 'bg-brand-card' : 'bg-[#f7f9ff]'
                }`}
            >
                <div className="flex min-w-0 items-start gap-3.5">
                    <div
                        className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] ${
                            hasFile ? 'bg-[#c4e7ff]' : 'bg-[#e9eef6]'
                        }`}
                    >
                        {icon}
                    </div>

                    <div className="min-w-0">
                        <p className="text-[15px] font-medium text-brand-navy">
                            {title} <span className="text-brand-primary">*</span>
                        </p>
                        <p className="mt-0.5 text-[13px] text-[#454555]">{description}</p>

                        {(file || existingName) && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-[13px] font-medium text-brand-navy">
                                <img
                                    src="/images/figma/icons/check-circle-green.svg"
                                    alt=""
                                    className="h-3.5 w-3.5 shrink-0"
                                />
                                <span className="truncate">{file?.name ?? existingName}</span>
                                <span className="shrink-0 text-[#454555]">
                                    ({file ? formatSize(file.size) : existingSize})
                                </span>
                            </p>
                        )}
                    </div>
                </div>

                <label
                    htmlFor={id}
                    className="inline-flex shrink-0 cursor-pointer items-center justify-center self-start rounded-[8px] border border-[#c9d3e6] bg-white px-4 py-1.5 text-[13px] font-medium text-brand-navy shadow-2xs transition hover:border-brand-primary hover:text-brand-primary sm:self-center"
                >
                    {hasFile ? 'Ganti Berkas' : 'Pilih Berkas'}
                    <input
                        id={id}
                        type="file"
                        accept={accept}
                        onChange={onChange}
                        className="sr-only"
                    />
                </label>
            </div>

            {error && <p className="text-[13px] font-medium text-rose-600">{error}</p>}
        </div>
    );
}
