import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    Calendar,
    CheckCircle2,
    Clock,
    MapPin,
    PencilLine,
    RotateCcw,
    Send,
    User,
    Users,
} from 'lucide-react';
import { useState, type ChangeEvent, type FormEvent } from 'react';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import type {
    SharedPageProps,
    SidangAkhirRegistrationData,
    SidangAkhirRequirementItem,
    SidangAkhirStatusData,
    StudentSummary,
} from '@/types';

interface SidangAkhirProps extends SharedPageProps {
    student: StudentSummary;
    kelayakanCompleted: boolean;
    prefilledTitle: string;
    supervisors: string[];
    registration: SidangAkhirRegistrationData | null;
    requirements: SidangAkhirRequirementItem[];
    statusData: SidangAkhirStatusData;
    initialView: 'form' | 'status';
}

function formatSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

export default function SidangAkhirIndex({
    student,
    kelayakanCompleted,
    prefilledTitle,
    supervisors,
    registration,
    requirements,
    statusData,
    initialView,
    flash,
}: SidangAkhirProps) {
    const [activeView, setActiveView] = useState<'form' | 'status'>(initialView);
    const [confirmingRevision, setConfirmingRevision] = useState(false);

    const { data, setData, post, processing, progress, errors, clearErrors } = useForm<{
        title: string;
        draft_file: File | null;
        turnitin_file: File | null;
        sias_file: File | null;
        ptesol_file: File | null;
        competency_file: File | null;
    }>({
        title: registration?.title ?? prefilledTitle,
        draft_file: null,
        turnitin_file: null,
        sias_file: null,
        ptesol_file: null,
        competency_file: null,
    });

    const handleFilePick = (
        field: 'draft_file' | 'turnitin_file' | 'sias_file' | 'ptesol_file' | 'competency_file',
        event: ChangeEvent<HTMLInputElement>,
    ) => {
        clearErrors(field);
        const file = event.target.files?.[0] ?? null;
        setData(field, file);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/mahasiswa/sidang-akhir', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setActiveView('status');
            },
        });
    };

    const handleRequestConfirmation = () => {
        router.post(
            '/mahasiswa/sidang-akhir/ajukan-konfirmasi',
            {},
            {
                preserveScroll: true,
                onStart: () => setConfirmingRevision(true),
                onFinish: () => setConfirmingRevision(false),
            },
        );
    };

    const allRequirementsMet = requirements.every((item) => item.met);
    const kelayakanError = (errors as Record<string, string | undefined>).kelayakan;

    const conclusionBadgeClass =
        statusData.conclusionTone === 'passed'
            ? 'bg-[#1bb354] text-white'
            : statusData.conclusionTone === 'revision'
              ? 'bg-amber-500 text-white'
              : 'bg-[#b3261e] text-white';

    return (
        <MahasiswaLayout activeMenu="pendaftaran" student={student} canvasClassName="bg-white">
            <Head title="Sidang Akhir" />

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
                        <div>
                            <h1 className="font-display text-[28px] font-semibold leading-tight text-brand-primary sm:text-[32px]">
                                {activeView === 'form'
                                    ? 'Pendaftaran Sidang Akhir'
                                    : 'Status Sidang Akhir'}
                            </h1>
                            <p className="mt-1.5 text-[15px] text-brand-navy">
                                Pantau kemajuan status dan setiap perbaikan
                            </p>
                        </div>

                        <div className="inline-flex self-start rounded-[10px] border border-brand-sky bg-[#f2f7ff] p-1 shadow-2xs">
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
                                Status &amp; Hasil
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

                {(!kelayakanCompleted || kelayakanError) && (
                    <div className="flex flex-col gap-3 rounded-[12px] border border-amber-200 bg-amber-50 px-4 py-3.5 text-[13px] text-amber-900 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-2.5">
                            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                            <span>
                                {kelayakanError ??
                                    'Sidang Kelayakan beserta konfirmasi pembimbing dan penguji harus diselesaikan sebelum mendaftar Sidang Akhir.'}
                            </span>
                        </div>
                        <Link
                            href="/mahasiswa/sidang-kelayakan"
                            className="inline-flex shrink-0 items-center self-start rounded-[8px] bg-amber-600 px-3.5 py-1.5 text-[12px] font-semibold text-white transition hover:bg-amber-700 sm:self-center"
                        >
                            Ke Sidang Kelayakan →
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
                                        <span>Menunggu Kelayakan</span>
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

                        {/* Card 2: Data Mahasiswa (5-Column Horizontal Card) */}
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

                        {/* Card 3: Data Pendaftaran */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky-border bg-brand-card p-6 shadow-2xs">
                            <h2 className="font-display text-[20px] font-semibold text-brand-primary">
                                Data Pendaftaran
                            </h2>

                            <div className="space-y-1.5">
                                <label
                                    htmlFor="sidang-akhir-title"
                                    className="block text-[15px] font-medium text-brand-navy"
                                >
                                    Judul Skripsi <span className="text-brand-primary">*</span>
                                </label>
                                <textarea
                                    id="sidang-akhir-title"
                                    rows={2}
                                    value={data.title}
                                    onChange={(e) => {
                                        clearErrors('title');
                                        setData('title', e.target.value);
                                    }}
                                    placeholder="Masukkan judul akhir skripsi..."
                                    className="w-full rounded-[8px] border border-brand-sky-border bg-white px-4 py-2.5 text-[15px] text-brand-navy placeholder:text-[#9ca3af] focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/15"
                                />
                                <p className="text-[13px] font-light text-[#7d8590]">
                                    Terisi otomatis dari SK Pembimbing, dapat disesuaikan apabila terdapat perubahan minor.
                                </p>
                                {errors.title && (
                                    <p className="text-[13px] font-medium text-rose-600">{errors.title}</p>
                                )}
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <p className="text-[13px] font-medium text-brand-navy">Pembimbing 1</p>
                                    <div className="rounded-[8px] border border-brand-sky-border bg-brand-card-soft px-4 py-2.5 text-[15px] text-brand-navy">
                                        {supervisors[0] ?? 'Nama Dosen 1'}
                                    </div>
                                </div>
                                <div className="space-y-1.5">
                                    <p className="text-[13px] font-medium text-brand-navy">Pembimbing 2</p>
                                    <div className="rounded-[8px] border border-brand-sky-border bg-brand-card-soft px-4 py-2.5 text-[15px] text-brand-navy">
                                        {supervisors[1] ?? 'Nama Dosen 2'}
                                    </div>
                                </div>
                            </div>
                        </section>

                        {/* Card 4: Berkas Pendaftaran */}
                        <section className="space-y-5 rounded-[12px] border border-brand-sky-border bg-brand-card p-6 shadow-2xs">
                            <h2 className="font-display text-[20px] font-semibold text-brand-navy">
                                Berkas Pendaftaran
                            </h2>

                            <div className="space-y-5">
                                <FileUploadRow
                                    id="sidang-akhir-draft"
                                    label="Softfile Skripsi (PDF)"
                                    required
                                    accept=".pdf"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.draft_file}
                                    existingName={registration?.draftFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.draftFileSize} · Softfile Skripsi Final`
                                            : 'Pilih berkas PDF (maksimal 15 MB)'
                                    }
                                    error={errors.draft_file}
                                    onChange={(e) => handleFilePick('draft_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-turnitin"
                                    label="Laporan Turnitin (PDF)"
                                    required
                                    accept=".pdf"
                                    iconSrc="/images/figma/icons/file-search.svg"
                                    file={data.turnitin_file}
                                    existingName={registration?.turnitinFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.turnitinFileSize} · Laporan Turnitin resmi`
                                            : 'Pilih berkas PDF (maksimal 10 MB)'
                                    }
                                    error={errors.turnitin_file}
                                    onChange={(e) => handleFilePick('turnitin_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-sias"
                                    label="Screenshot Pendaftaran SIAS (PDF / JPG / PNG)"
                                    required
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    iconSrc="/images/figma/icons/file-search.svg"
                                    file={data.sias_file}
                                    existingName={registration?.siasFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.siasFileSize} · Bukti pendaftaran SIAS`
                                            : 'Pilih berkas PDF, JPG, atau PNG (maksimal 5 MB)'
                                    }
                                    error={errors.sias_file}
                                    onChange={(e) => handleFilePick('sias_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-ptesol"
                                    label="Sertifikat PTESOL atau TOEFL yang diakui UPI (PDF)"
                                    required
                                    accept=".pdf"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.ptesol_file}
                                    existingName={registration?.ptesolFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.ptesolFileSize} · Sertifikat kemampuan bahasa`
                                            : 'Pilih berkas PDF (maksimal 5 MB)'
                                    }
                                    error={errors.ptesol_file}
                                    onChange={(e) => handleFilePick('ptesol_file', e)}
                                />

                                <FileUploadRow
                                    id="sidang-akhir-competency"
                                    label="Sertifikat Kompetensi"
                                    required
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    iconSrc="/images/figma/icons/file-doc.svg"
                                    file={data.competency_file}
                                    existingName={registration?.competencyFileName}
                                    existingSubtitle={
                                        registration
                                            ? `${registration.competencyFileSize} · Sertifikat kompetensi bidang`
                                            : 'PDF, JPG, atau PNG, maksimal 5 MB'
                                    }
                                    helperNote="Baris Disetujui untuk ujian Sidang Kelayakan harus ditandatangani kedua pembimbing."
                                    error={errors.competency_file}
                                    onChange={(e) => handleFilePick('competency_file', e)}
                                />
                            </div>
                        </section>

                        {/* Card 5: Verifikasi Otomatis Revisi Sidang Kelayakan */}
                        <section className="flex flex-col gap-3 rounded-[12px] border border-brand-sky-border bg-brand-card p-6 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex items-start gap-3">
                                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-[8px] bg-brand-sky/70">
                                    <img
                                        src="/images/figma/icons/verified-badge.svg"
                                        alt=""
                                        className="shrink-0"
                                    />
                                </div>
                                <div>
                                    <h2 className="font-display text-[18px] font-medium text-brand-navy sm:text-[20px]">
                                        Revisi Sidang Kelayakan
                                    </h2>
                                    <p className="mt-0.5 text-[13px] text-[#7d8590]">
                                        Terverifikasi otomatis dari sistem revisi (tanpa unggahan)
                                    </p>
                                </div>
                            </div>

                            {kelayakanCompleted ? (
                                <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-[#1bb354] px-3.5 py-1 text-[13px] font-medium text-white sm:self-center">
                                    <img
                                        src="/images/figma/icons/check-white.svg"
                                        alt=""
                                        className="h-3.5 w-3.5 shrink-0"
                                    />
                                    <span>Selesai</span>
                                </span>
                            ) : (
                                <span className="inline-flex shrink-0 items-center gap-1.5 self-start rounded-full bg-amber-500 px-3.5 py-1 text-[13px] font-medium text-white sm:self-center">
                                    <Clock className="h-3.5 w-3.5 shrink-0" />
                                    <span>Menunggu</span>
                                </span>
                            )}
                        </section>

                        {progress && (
                            <div className="space-y-1">
                                <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        className="h-full bg-[#1bb354] transition-all"
                                        style={{ width: `${progress.percentage ?? 0}%` }}
                                    />
                                </div>
                                <p className="text-right text-[12px] font-medium text-[#454555]">
                                    Mengunggah berkas pendaftaran {progress.percentage ?? 0}%
                                </p>
                            </div>
                        )}

                        <div className="flex flex-wrap items-center justify-end gap-3 pt-1">
                            <Link
                                href="/mahasiswa/beranda"
                                className="inline-flex h-[48px] items-center justify-center rounded-[8px] border border-[#c9d3e6] bg-brand-card px-8 text-[15px] font-medium text-[#7d8590] transition hover:bg-slate-100"
                            >
                                Batal
                            </Link>
                            <button
                                type="submit"
                                disabled={processing || !kelayakanCompleted}
                                className="inline-flex h-[48px] items-center justify-center rounded-[8px] bg-[#1bb354] px-8 text-[15px] font-medium text-white transition hover:bg-[#179948] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {processing ? 'Mengirim...' : 'Kirim Pendaftaran'}
                            </button>
                        </div>
                    </form>
                ) : (
                    <div className="space-y-6">
                        {/* 9-Step Horizontal Tracker */}
                        <section className="rounded-[12px] border border-brand-sky bg-[#f2f7ff] p-5 sm:p-6">
                            <div className="overflow-x-auto pb-2">
                                <div className="grid min-w-[820px] grid-cols-9 gap-2">
                                    {statusData.steps.map((step, idx) => {
                                        const isCompleted = step.state === 'completed';
                                        const isCurrent = step.state === 'current';

                                        return (
                                            <div
                                                key={step.number}
                                                className="relative flex flex-col items-center text-center"
                                            >
                                                {idx < statusData.steps.length - 1 && (
                                                    <div
                                                        className={`absolute left-[58%] right-[-42%] top-[20px] h-[2px] ${
                                                            isCompleted ? 'bg-[#1bb354]' : 'bg-[#bfd8ea]'
                                                        }`}
                                                        aria-hidden="true"
                                                    />
                                                )}

                                                <div
                                                    className={`relative z-10 flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-[13px] ${
                                                        isCompleted
                                                            ? 'bg-[#1bb354] text-white'
                                                            : isCurrent
                                                              ? 'border-2 border-brand-navy bg-brand-gold font-bold text-brand-navy'
                                                              : 'border border-brand-sky bg-white font-medium text-brand-navy'
                                                    }`}
                                                >
                                                    {isCompleted ? (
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
                                                <p
                                                    className={`mt-1 text-[11px] font-medium ${
                                                        isCurrent ? 'text-amber-700' : 'text-[#6f7a91]'
                                                    }`}
                                                >
                                                    {step.statusLabel}
                                                </p>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        </section>

                        {/* Main 12-Column Grid: Left Column (Jadwal, Perbaikan, Konfirmasi) + Right Column (Hasil) */}
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                            {/* Left Column (4 cols) */}
                            <div className="space-y-6 lg:col-span-4">
                                {/* Jadwal Card */}
                                <section className="space-y-4 rounded-[12px] border border-brand-sky-border bg-brand-card-soft p-6 shadow-2xs">
                                    <div className="flex items-center justify-between gap-2">
                                        <h2 className="font-display text-[22px] font-semibold text-brand-primary">
                                            Jadwal
                                        </h2>
                                        <Calendar className="h-5 w-5 shrink-0 text-brand-primary" />
                                    </div>

                                    <div className="space-y-3 border-t border-brand-sky-border pt-4 text-[14px] text-brand-navy">
                                        <div className="flex items-start gap-2.5">
                                            <Calendar className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                            <div>
                                                <p className="text-[12px] font-light text-[#6f7a91]">Tanggal</p>
                                                <p className="font-medium">{statusData.schedule.dateLabel}</p>
                                            </div>
                                        </div>

                                        <div className="flex items-start gap-2.5">
                                            <Clock className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                            <div>
                                                <p className="text-[12px] font-light text-[#6f7a91]">Jam</p>
                                                <p className="font-medium">{statusData.schedule.timeSlot}</p>
                                            </div>
                                        </div>

                                        <div className="flex items-start gap-2.5">
                                            <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-brand-primary" />
                                            <div>
                                                <p className="text-[12px] font-light text-[#6f7a91]">Ruang</p>
                                                <p className="font-medium">{statusData.schedule.roomName}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div className="space-y-2 border-t border-brand-sky-border pt-3">
                                        <p className="text-[13px] font-medium text-brand-navy">
                                            Tim Penguji
                                        </p>
                                        <ul className="space-y-1.5 text-[13px] text-brand-navy">
                                            {statusData.examiners.map((examiner) => (
                                                <li
                                                    key={examiner.order}
                                                    className="flex items-center gap-2"
                                                >
                                                    <Users className="h-3.5 w-3.5 shrink-0 text-brand-primary" />
                                                    <span>{examiner.name}</span>
                                                </li>
                                            ))}
                                        </ul>
                                    </div>
                                </section>

                                {/* Perbaikan Card */}
                                <section className="space-y-4 rounded-[12px] border border-brand-sky-border bg-brand-card-soft p-6 shadow-2xs">
                                    <div className="flex items-center justify-between gap-2">
                                        <h2 className="font-display text-[22px] font-semibold text-brand-primary">
                                            Perbaikan
                                        </h2>
                                        <PencilLine className="h-5 w-5 shrink-0 text-brand-primary" />
                                    </div>

                                    <div>
                                        <span
                                            className={`inline-flex items-center gap-1.5 rounded-full px-3.5 py-1 text-[13px] font-medium ${
                                                statusData.revisionSubmitted
                                                    ? 'bg-[#1bb354] text-white'
                                                    : 'bg-brand-gold text-brand-navy'
                                            }`}
                                        >
                                            <Clock className="h-3.5 w-3.5 shrink-0" />
                                            <span>{statusData.revisionBadge}</span>
                                        </span>
                                    </div>

                                    <p className="text-[13px] leading-[1.5] text-brand-navy/90">
                                        Selesaikan seluruh catatan perbaikan dari penguji dan ajukan konfirmasi kepada pembimbing serta tim penguji sebelum batas waktu berakhir.
                                    </p>

                                    <button
                                        type="button"
                                        disabled={confirmingRevision || statusData.revisionSubmitted}
                                        onClick={handleRequestConfirmation}
                                        className="inline-flex w-full items-center justify-center gap-2 rounded-[8px] bg-[#1bb354] px-4 py-2.5 text-[15px] font-medium text-white transition hover:bg-[#179948] disabled:cursor-not-allowed disabled:opacity-70"
                                    >
                                        <Send className="h-4 w-4 shrink-0" />
                                        <span>
                                            {confirmingRevision
                                                ? 'Mengirim...'
                                                : statusData.revisionSubmitted
                                                  ? 'Konfirmasi Sudah Diajukan'
                                                  : 'Ajukan konfirmasi'}
                                        </span>
                                    </button>
                                </section>

                                {/* Konfirmasi Card */}
                                <section className="space-y-3 rounded-[12px] border border-brand-sky-border bg-brand-card-soft p-6 shadow-2xs">
                                    <div className="flex items-center justify-between gap-2">
                                        <h2 className="font-display text-[22px] font-semibold text-brand-navy">
                                            Konfirmasi
                                        </h2>
                                        <CheckCircle2 className="h-5 w-5 shrink-0 text-brand-primary" />
                                    </div>

                                    <div className="divide-y divide-brand-sky-border">
                                        {statusData.confirmations.map((item) => (
                                            <div
                                                key={item.roleLabel}
                                                className="flex items-center justify-between gap-3 py-2.5"
                                            >
                                                <span className="text-[15px] text-brand-navy">
                                                    {item.roleLabel}
                                                </span>

                                                {item.status === 'done' ? (
                                                    <span className="inline-flex items-center gap-1 rounded-full bg-[#1bb354] px-2.5 py-0.5 text-[12px] font-medium text-white">
                                                        <img
                                                            src="/images/figma/icons/check-white.svg"
                                                            alt=""
                                                            className="h-3 w-3 shrink-0"
                                                        />
                                                        <span>{item.statusLabel}</span>
                                                    </span>
                                                ) : (
                                                    <span className="inline-flex items-center gap-1 rounded-full border border-brand-navy bg-brand-gold px-2.5 py-0.5 text-[12px] font-medium text-brand-navy">
                                                        <Clock className="h-3 w-3 shrink-0" />
                                                        <span>{item.statusLabel}</span>
                                                    </span>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                </section>
                            </div>

                            {/* Right Column (8 cols): Hasil & Catatan Penguji */}
                            <section className="space-y-5 self-start rounded-[12px] border border-brand-sky-border bg-brand-card-soft p-6 shadow-2xs lg:col-span-8">
                                <div className="flex items-center justify-between gap-3">
                                    <h2 className="font-display text-[22px] font-semibold text-brand-primary sm:text-[24px]">
                                        Hasil
                                    </h2>
                                    <img
                                        src="/images/figma/icons/info.svg"
                                        alt=""
                                        className="h-4 w-4 shrink-0"
                                    />
                                </div>

                                <div className="grid grid-cols-1 gap-4 rounded-[12px] border border-brand-sky-border bg-white/80 p-4 sm:grid-cols-12 sm:items-center">
                                    <div className="sm:col-span-3">
                                        <p className="text-[13px] font-medium text-[#6f7a91]">Skor akhir</p>
                                        <p className="mt-0.5 text-[28px] font-semibold leading-tight text-brand-navy">
                                            {statusData.finalScore}
                                        </p>
                                    </div>

                                    <div className="sm:col-span-3">
                                        <p className="text-[13px] font-medium text-[#6f7a91]">Nilai Mutu</p>
                                        <p className="mt-0.5 text-[28px] font-semibold leading-tight text-brand-navy">
                                            {statusData.gradeLetter}
                                        </p>
                                    </div>

                                    <div className="space-y-1.5 sm:col-span-6 sm:text-right">
                                        <p className="text-[13px] font-medium text-[#6f7a91]">Kesimpulan</p>
                                        <span
                                            className={`inline-flex items-center gap-1.5 rounded-full px-4 py-1 text-[13px] font-medium ${conclusionBadgeClass}`}
                                        >
                                            <img
                                                src="/images/figma/icons/check-white.svg"
                                                alt=""
                                                className="h-3.5 w-3.5 shrink-0"
                                            />
                                            <span>{statusData.conclusionLabel}</span>
                                        </span>
                                    </div>
                                </div>

                                <div className="space-y-4">
                                    <h3 className="font-display text-[20px] font-medium text-brand-primary">
                                        Catatan Penguji
                                    </h3>

                                    <div className="space-y-4">
                                        {statusData.examiners.map((examiner) => (
                                            <article
                                                key={examiner.order}
                                                className="rounded-[12px] border border-brand-sky-border bg-white p-4 sm:p-5"
                                            >
                                                <header className="flex items-center gap-2 border-b border-brand-sky-border/70 pb-2.5">
                                                    <User className="h-4 w-4 shrink-0 text-brand-primary" />
                                                    <h4 className="text-[16px] font-medium text-brand-navy">
                                                        {examiner.name}
                                                    </h4>
                                                </header>

                                                <div className="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
                                                    <div>
                                                        <p className="text-[13px] font-semibold text-brand-navy">
                                                            Tata tulis
                                                        </p>
                                                        <p className="mt-1 text-[13px] leading-[1.5] text-brand-navy/85">
                                                            {examiner.tataTulis}
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <p className="text-[13px] font-semibold text-brand-navy">
                                                            Penguasaan konsep/teori dasar
                                                        </p>
                                                        <p className="mt-1 text-[13px] leading-[1.5] text-brand-navy/85">
                                                            {examiner.penguasaanKonsep}
                                                        </p>
                                                    </div>

                                                    <div>
                                                        <p className="text-[13px] font-semibold text-brand-navy">
                                                            Substansi penelitian
                                                        </p>
                                                        <p className="mt-1 text-[13px] leading-[1.5] text-brand-navy/85">
                                                            {examiner.substansiPenelitian}
                                                        </p>
                                                    </div>
                                                </div>
                                            </article>
                                        ))}
                                    </div>
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-4 border-t border-brand-sky-border pt-4">
                                    <div className="flex flex-wrap items-center gap-3">
                                        {statusData.downloads.map((doc) => (
                                            <a
                                                key={doc.sectionTitle}
                                                href={doc.downloadUrl}
                                                className="inline-flex items-center gap-2.5 rounded-[8px] border border-[#c9d3e6] bg-white px-4 py-2.5 text-[14px] font-medium text-brand-navy transition hover:border-brand-primary hover:text-brand-primary"
                                            >
                                                <img
                                                    src="/images/figma/icons/download-dark.svg"
                                                    alt=""
                                                    className="h-4 w-4 shrink-0"
                                                />
                                                <span>Unduh Form Catatan Perbaikan (.rtf)</span>
                                            </a>
                                        ))}
                                    </div>

                                    {statusData.canReapply && (
                                        <button
                                            type="button"
                                            onClick={() => setActiveView('form')}
                                            className="inline-flex items-center gap-2 rounded-[8px] bg-brand-gold px-4 py-2.5 text-[14px] font-semibold text-brand-navy transition hover:brightness-95"
                                        >
                                            <RotateCcw className="h-4 w-4 shrink-0" />
                                            <span>Daftar Ulang</span>
                                        </button>
                                    )}
                                </div>
                            </section>
                        </div>
                    </div>
                )}
            </div>
        </MahasiswaLayout>
    );
}

interface FileUploadRowProps {
    id: string;
    label: string;
    required?: boolean;
    accept: string;
    iconSrc: string;
    file: File | null;
    existingName?: string;
    existingSubtitle: string;
    helperNote?: string;
    error?: string;
    onChange: (event: ChangeEvent<HTMLInputElement>) => void;
}

function FileUploadRow({
    id,
    label,
    required = false,
    accept,
    iconSrc,
    file,
    existingName,
    existingSubtitle,
    helperNote,
    error,
    onChange,
}: FileUploadRowProps) {
    const displayName = file?.name ?? existingName ?? 'Belum ada berkas dipilih';
    const displaySub = file ? `${formatSize(file.size)} · Siap dikirim` : existingSubtitle;

    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="block text-[15px] font-medium text-brand-navy">
                {label} {required && <span className="text-brand-primary">*</span>}
            </label>

            <div className="flex flex-col gap-3 rounded-[12px] border border-dashed border-brand-sky bg-white p-5 sm:flex-row sm:items-center sm:justify-between">
                <div className="flex min-w-0 items-center gap-4">
                    <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[8px] bg-brand-sky">
                        <img src={iconSrc} alt="" className="shrink-0" />
                    </div>
                    <div className="min-w-0">
                        <p className="truncate text-[15px] font-medium text-brand-navy">
                            {displayName}
                        </p>
                        <p className="text-[13px] text-brand-navy/80">{displaySub}</p>
                    </div>
                </div>

                <label
                    htmlFor={id}
                    className="inline-flex cursor-pointer items-center justify-center self-start rounded-[8px] border border-[#c9d3e6] bg-[#f2f7ff] px-4 py-1.5 text-[14px] font-medium text-[#7d8590] transition hover:border-brand-primary hover:text-brand-primary sm:self-center"
                >
                    {file || existingName ? 'Ganti Berkas' : 'Pilih Berkas'}
                    <input
                        id={id}
                        type="file"
                        accept={accept}
                        onChange={onChange}
                        className="sr-only"
                    />
                </label>
            </div>

            {helperNote && (
                <p className="flex items-center gap-1.5 pt-0.5 text-[12px] text-brand-navy/80">
                    <img src="/images/figma/icons/info.svg" alt="" className="h-3.5 w-3.5 shrink-0" />
                    <span>{helperNote}</span>
                </p>
            )}

            {error && <p className="text-[13px] font-medium text-rose-600">{error}</p>}
        </div>
    );
}
