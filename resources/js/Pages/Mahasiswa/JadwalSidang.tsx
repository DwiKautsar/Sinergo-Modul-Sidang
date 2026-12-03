import { Head } from '@inertiajs/react';
import MahasiswaLayout from '@/Layouts/MahasiswaLayout';
import type {
    DefenseScheduleGroup,
    SharedPageProps,
    StudentSummary,
} from '@/types';

interface JadwalSidangProps extends SharedPageProps {
    student: StudentSummary;
    scheduleGroups: DefenseScheduleGroup[];
    audienceRules: string[];
}

export default function JadwalSidang({
    student,
    scheduleGroups,
    audienceRules,
}: JadwalSidangProps) {
    return (
        <MahasiswaLayout activeMenu="jadwal" student={student} canvasClassName="bg-white">
            <Head title="Jadwal Sidang Akhir" />

            <div className="space-y-8">
                {/* Header */}
                <header className="border-b border-brand-sky-border pb-6 pt-2">
                    <h1 className="font-display text-[28px] font-semibold leading-tight text-brand-primary sm:text-[32px]">
                        Jadwal Sidang Akhir
                    </h1>
                    <p className="mt-2 flex items-center gap-2 text-[15px] text-[#454555] sm:text-[16px]">
                        <img
                            src="/images/figma/icons/eye.svg"
                            alt=""
                            className="shrink-0"
                        />
                        <span>Sidang ini terbuka untuk ditonton</span>
                    </p>
                </header>

                {/* Grid 12 kolom (8 daftar jadwal + 4 tata tertib) */}
                <div className="grid grid-cols-1 gap-8 lg:grid-cols-12">
                    <div className="space-y-8 lg:col-span-8">
                        {scheduleGroups.map((group) => (
                            <section key={group.dateLabel} className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2 rounded-[8px] bg-brand-sky px-4 py-2">
                                    <div className="flex items-center gap-2">
                                        <img
                                            src="/images/figma/icons/calendar.svg"
                                            alt=""
                                            className="shrink-0"
                                        />
                                        <h2 className="font-display text-[18px] font-medium leading-snug text-brand-navy sm:text-[20px]">
                                            {group.dateLabel}
                                        </h2>
                                    </div>
                                    <span className="text-[13px] font-medium text-brand-navy">
                                        {group.sessionCountLabel}
                                    </span>
                                </div>

                                <div className="space-y-4">
                                    {group.sessions.map((session) => (
                                        <article
                                            key={session.id}
                                            className="flex flex-col gap-4 rounded-[12px] border border-brand-sky bg-brand-card p-5 shadow-[0_4px_6px_rgba(1,1,183,0.06)] sm:p-6"
                                        >
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div>
                                                    <p className="text-[13px] font-medium text-brand-primary">
                                                        NIM {session.nim}
                                                    </p>
                                                    <h3 className="mt-1 font-display text-[20px] font-medium leading-tight text-brand-primary">
                                                        {session.studentName}
                                                    </h3>
                                                </div>

                                                <div className="flex flex-wrap items-center gap-2.5 rounded-[8px] border border-brand-sky bg-brand-card-soft px-3.5 py-1.5 text-[13px] font-medium text-brand-navy sm:gap-4 sm:px-4">
                                                    <span className="inline-flex items-center gap-1.5">
                                                        <img
                                                            src="/images/figma/icons/clock.svg"
                                                            alt=""
                                                            className="shrink-0"
                                                        />
                                                        <span>{session.timeSlot}</span>
                                                    </span>
                                                    <span className="text-brand-sky" aria-hidden="true">
                                                        |
                                                    </span>
                                                    <span className="inline-flex items-center gap-1.5">
                                                        <img
                                                            src="/images/figma/icons/room.svg"
                                                            alt=""
                                                            className="shrink-0"
                                                        />
                                                        <span>{session.roomName}</span>
                                                    </span>
                                                </div>
                                            </div>

                                            <div className="rounded-[8px] border border-[#8fcef3]/60 bg-brand-card-soft px-4 py-2.5">
                                                <p className="text-[13px] font-medium text-brand-navy">
                                                    Judul Skripsi
                                                </p>
                                                <p className="mt-1 text-[15px] font-medium leading-relaxed text-brand-navy sm:text-[16px]">
                                                    &ldquo;{session.thesisTitle}&rdquo;
                                                </p>
                                            </div>

                                            <div className="grid grid-cols-1 gap-4 pt-1 sm:grid-cols-2">
                                                <div>
                                                    <h4 className="text-[13px] font-bold text-brand-navy">
                                                        Dosen Pembimbing
                                                    </h4>
                                                    <ul className="mt-1.5 space-y-1 text-[13px] text-[#161c22]">
                                                        {session.supervisors.map((name, idx) => (
                                                            <li key={`${session.id}-sup-${idx}`}>
                                                                <span className="text-brand-navy">
                                                                    Pembimbing {idx + 1}:{' '}
                                                                </span>
                                                                <span>{name}</span>
                                                            </li>
                                                        ))}
                                                    </ul>
                                                </div>

                                                <div>
                                                    <h4 className="text-[13px] font-bold text-brand-navy">
                                                        Tim Penguji
                                                    </h4>
                                                    <ul className="mt-1.5 space-y-1 text-[13px] text-[#161c22]">
                                                        {session.examiners.map((name, idx) => (
                                                            <li key={`${session.id}-ex-${idx}`}>
                                                                <span className="text-brand-navy">
                                                                    Penguji {idx + 1}:{' '}
                                                                </span>
                                                                <span>{name}</span>
                                                            </li>
                                                        ))}
                                                    </ul>
                                                </div>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                            </section>
                        ))}
                    </div>

                    {/* Panel Samping Tata Tertib Penonton */}
                    <aside className="lg:col-span-4">
                        <div className="rounded-[12px] border border-brand-sky-border bg-brand-card p-6 shadow-[0_4px_6px_rgba(1,1,183,0.06)] lg:sticky lg:top-6">
                            <div className="flex items-center gap-2 border-b border-brand-sky-border pb-3">
                                <img
                                    src="/images/figma/icons/rules.svg"
                                    alt=""
                                    className="shrink-0"
                                />
                                <h2 className="font-display text-[20px] font-medium text-brand-primary">
                                    Tata Tertib Penonton
                                </h2>
                            </div>

                            <ol className="mt-4 space-y-3 text-[15px] leading-relaxed text-[#161c22]">
                                {audienceRules.map((rule, index) => (
                                    <li
                                        key={index}
                                        className={`flex items-start gap-2 ${
                                            index > 0 ? 'border-t border-brand-sky-border pt-3' : ''
                                        }`}
                                    >
                                        <span className="font-semibold text-brand-primary">
                                            {index + 1}.
                                        </span>
                                        <span>{rule}</span>
                                    </li>
                                ))}
                            </ol>

                            <div className="mt-5 flex items-start gap-2.5 rounded-[8px] bg-brand-sky-border/40 p-4 text-[13px] leading-relaxed text-brand-primary">
                                <img
                                    src="/images/figma/icons/info.svg"
                                    alt=""
                                    className="mt-0.5 shrink-0"
                                />
                                <p>
                                    Mahasiswa tingkat bawah dapat menghadiri sidang akhir terbuka dan melampirkan bukti keikutsertaan saat mendaftar Seminar Proposal.
                                </p>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </MahasiswaLayout>
    );
}
