import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    Calendar,
    CalendarPlus,
    CheckCircle2,
    Clock,
    Globe,
    MapPin,
} from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import KaprodiLayout from '@/Layouts/KaprodiLayout';
import type {
    KaprodiPlottingItem,
    KaprodiScheduleItem,
    KaprodiSummary,
    SharedPageProps,
} from '@/types';

interface JadwalKaprodiProps extends SharedPageProps {
    kaprodi: KaprodiSummary;
    schedules: KaprodiScheduleItem[];
    unscheduledItems: KaprodiPlottingItem[];
    rooms: string[];
    timeSlotsKelayakan: string[];
    timeSlotsAkhir: string[];
    stageFilter: string;
    roomFilter: string;
    errors?: Record<string, string>;
}

export default function Index({
    kaprodi,
    schedules,
    unscheduledItems,
    rooms,
    timeSlotsKelayakan,
    timeSlotsAkhir,
    stageFilter,
    roomFilter,
    flash,
    errors,
}: JadwalKaprodiProps) {
    const [selectedItemId, setSelectedItemId] = useState(unscheduledItems[0]?.id ?? '');
    const [dateLabel, setDateLabel] = useState('Jumat, 25 Okt 2025');
    const [roomName, setRoomName] = useState(rooms[0] ?? '');

    const selectedItem = useMemo(
        () => unscheduledItems.find((item) => item.id === selectedItemId) ?? unscheduledItems[0] ?? null,
        [unscheduledItems, selectedItemId],
    );

    const availableSlots =
        selectedItem?.stage === 'sidang-akhir' ? timeSlotsAkhir : timeSlotsKelayakan;

    const [timeSlot, setTimeSlot] = useState(availableSlots[0] ?? '');
    const [submitting, setSubmitting] = useState(false);

    const handleSelectStudent = (newId: string) => {
        setSelectedItemId(newId);
        const item = unscheduledItems.find((i) => i.id === newId);
        const nextSlots = item?.stage === 'sidang-akhir' ? timeSlotsAkhir : timeSlotsKelayakan;
        setTimeSlot(nextSlots[0] ?? '');
    };

    const handleCreateSchedule = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedItem) return;
        setSubmitting(true);
        router.post(
            '/kaprodi/jadwal',
            {
                item_id: selectedItem.id,
                date_label: dateLabel,
                time_slot: timeSlot,
                room_name: roomName,
            },
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const applyFilter = (nextStage: string, nextRoom: string) => {
        router.get(
            '/kaprodi/jadwal',
            {
                ...(nextStage !== 'all' ? { stage: nextStage } : {}),
                ...(nextRoom !== 'all' ? { room: nextRoom } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    return (
        <KaprodiLayout activeMenu="jadwal" kaprodi={kaprodi} canvasClassName="bg-brand-canvas">
            <Head title="Penjadwalan Sidang Paralel" />

            <div className="space-y-6">
                <div>
                    <Link
                        href="/kaprodi/beranda"
                        className="inline-flex items-center gap-1.5 text-[12px] font-semibold text-brand-primary transition hover:underline"
                    >
                        <ArrowLeft className="h-3.5 w-3.5" />
                        <span>Kembali ke Beranda</span>
                    </Link>

                    <h1 className="mt-3 font-display text-[26px] font-bold tracking-[-0.02em] text-brand-sidebar sm:text-[30px]">
                        Penjadwalan Sidang Paralel
                    </h1>
                    <p className="mt-1 text-[13px] text-[#5c6a84]">
                        Atur jadwal ruang paralel (90 menit Kelayakan · 60 menit Sidang Akhir) dengan deteksi otomatis bentrok ruang maupun bentrok jam menguji dosen, lalu publikasikan ke Angkatan -1.
                    </p>
                </div>

                {flash.success && (
                    <div className="rounded-[14px] border border-emerald-200 bg-emerald-50 px-4 py-3 text-[12px] font-semibold text-emerald-800">
                        {flash.success}
                    </div>
                )}

                {(errors?.schedule || errors?.room_name || errors?.item_id) && (
                    <div className="flex items-start gap-2 rounded-[14px] border border-rose-200 bg-rose-50 px-4 py-3 text-[12px] font-semibold text-rose-700">
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{errors.schedule ?? errors.room_name ?? errors.item_id}</span>
                    </div>
                )}

                {/* Form Penjadwalan Sidang Paralel */}
                <section className="rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_8px_22px_rgba(11,42,76,0.04)] sm:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf1fa] pb-3.5">
                        <div className="flex items-center gap-2">
                            <CalendarPlus className="h-5 w-5 text-brand-primary" />
                            <h2 className="font-display text-[17px] font-bold text-brand-navy">
                                Tetapkan Jadwal Sidang Baru
                            </h2>
                        </div>
                        <span className="rounded-full border border-[#d6e4fb] bg-[#f4f8ff] px-3 py-1 text-[11px] font-semibold text-brand-primary">
                            {unscheduledItems.length} Mahasiswa Siap Dijadwalkan
                        </span>
                    </div>

                    {unscheduledItems.length === 0 ? (
                        <p className="mt-4 text-[12px] text-[#6f7a91]">
                            Seluruh mahasiswa yang sudah memiliki Dewan Penguji telah dijadwalkan. Tetapkan penguji baru di menu{' '}
                            <Link href="/kaprodi/plotting" className="font-semibold text-brand-primary underline">
                                Verifikasi &amp; Plotting
                            </Link>
                            .
                        </p>
                    ) : (
                        <form onSubmit={handleCreateSchedule} className="mt-4 space-y-4">
                            <div className="grid grid-cols-1 gap-4 xl:grid-cols-2">
                                <label className="block">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        Pilih Mahasiswa (Sudah Di-Plotting)
                                    </span>
                                    <select
                                        value={selectedItem?.id ?? ''}
                                        onChange={(e) => handleSelectStudent(e.target.value)}
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                    >
                                        {unscheduledItems.map((item) => (
                                            <option key={item.id} value={item.id}>
                                                {item.studentName} ({item.nim}) — {item.stageLabel}
                                            </option>
                                        ))}
                                    </select>
                                </label>

                                <label className="block">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        Ruang Sidang Paralel
                                    </span>
                                    <select
                                        value={roomName}
                                        onChange={(e) => setRoomName(e.target.value)}
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                    >
                                        {rooms.map((room) => (
                                            <option key={room} value={room}>
                                                {room}
                                            </option>
                                        ))}
                                    </select>
                                </label>

                                <label className="block">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        Tanggal Pelaksanaan
                                    </span>
                                    <input
                                        type="text"
                                        value={dateLabel}
                                        onChange={(e) => setDateLabel(e.target.value)}
                                        placeholder="Contoh: Jumat, 25 Okt 2025"
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                    />
                                </label>

                                <label className="block">
                                    <span className="text-[12px] font-bold text-brand-navy">
                                        Slot Waktu ({selectedItem?.stage === 'sidang-akhir' ? 'Durasi 60 Menit' : 'Durasi 90 Menit'})
                                    </span>
                                    <select
                                        value={timeSlot}
                                        onChange={(e) => setTimeSlot(e.target.value)}
                                        className="mt-1.5 w-full rounded-xl border border-[#cfdcf4] bg-white px-3 py-2.5 text-[12px] text-brand-navy focus:border-brand-primary focus:outline-none"
                                    >
                                        {availableSlots.map((slot) => (
                                            <option key={slot} value={slot}>
                                                {slot}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            </div>

                            {selectedItem && (
                                <div className="rounded-xl border border-[#e3ecfc] bg-[#f8faff] p-3.5 text-[11px] text-[#415172]">
                                    <span className="font-bold text-brand-navy">Dewan Penguji Terplot: </span>
                                    {selectedItem.examiners.join(' · ')}
                                    <span className="block pt-1 text-[#6f7a91]">
                                        Sistem otomatis memeriksa agar tidak ada penguji yang bentrok di ruangan lain pada tanggal &amp; jam yang sama.
                                    </span>
                                </div>
                            )}

                            <div className="flex justify-end">
                                <button
                                    type="submit"
                                    disabled={submitting}
                                    className="inline-flex min-h-[40px] items-center gap-2 rounded-[10px] bg-brand-primary px-5 py-2 text-[12px] font-semibold text-white transition hover:bg-brand-sidebar disabled:opacity-60"
                                >
                                    <CalendarPlus className="h-4 w-4" />
                                    <span>Simpan Jadwal Paralel</span>
                                </button>
                            </div>
                        </form>
                    )}
                </section>

                {/* Filter Bar */}
                <div className="flex flex-col gap-3 rounded-[16px] border border-[#cfe0fa] bg-[#eef4ff]/70 p-3.5 xl:flex-row xl:items-center xl:justify-between">
                    <div className="flex flex-wrap gap-1.5">
                        {[
                            { key: 'all', label: 'Semua Tahap' },
                            { key: 'sempro', label: 'Sempro' },
                            { key: 'kelayakan', label: 'Sidang Kelayakan' },
                            { key: 'sidang-akhir', label: 'Sidang Akhir' },
                        ].map((tab) => (
                            <button
                                key={tab.key}
                                type="button"
                                onClick={() => applyFilter(tab.key, roomFilter)}
                                className={`rounded-full px-3.5 py-1.5 text-[12px] font-semibold transition ${
                                    stageFilter === tab.key
                                        ? 'bg-brand-navy text-white'
                                        : 'bg-white text-[#5c6a84] hover:text-brand-navy'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>

                    <select
                        value={roomFilter}
                        onChange={(e) => applyFilter(stageFilter, e.target.value)}
                        aria-label="Filter ruangan"
                        className="rounded-full border border-[#c8daf8] bg-white px-4 py-2 text-[12px] font-semibold text-brand-navy focus:border-brand-primary focus:outline-none"
                    >
                        <option value="all">Semua Ruangan</option>
                        {rooms.map((room) => (
                            <option key={room} value={room}>
                                {room}
                            </option>
                        ))}
                    </select>
                </div>

                {/* Daftar Jadwal Paralel */}
                <div className="grid grid-cols-1 gap-4 xl:grid-cols-2">
                    {schedules.map((item) => (
                        <article
                            key={item.id}
                            className="flex min-w-0 flex-col justify-between rounded-[20px] border border-[#dce6fb] bg-white p-5 shadow-[0_6px_18px_rgba(11,42,76,0.04)]"
                        >
                            <div>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="rounded-full bg-brand-primary/10 px-2.5 py-0.5 text-[10px] font-bold text-brand-primary">
                                            {item.stageLabel} · {item.durationLabel}
                                        </span>
                                        <span
                                            className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-semibold ${
                                                item.isPublished
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                    : 'border-amber-200 bg-amber-50 text-amber-800'
                                            }`}
                                        >
                                            {item.isPublished ? (
                                                <CheckCircle2 className="h-3 w-3" />
                                            ) : (
                                                <Clock className="h-3 w-3" />
                                            )}
                                            <span>
                                                {item.isPublished
                                                    ? 'Dipublikasikan (Angkatan -1)'
                                                    : 'Draft Prodi'}
                                            </span>
                                        </span>
                                    </div>
                                    <span className="text-[11px] font-semibold text-[#5c6a84]">
                                        NIM {item.nim}
                                    </span>
                                </div>

                                <h3 className="mt-2.5 font-display text-[17px] font-bold text-brand-navy">
                                    {item.studentName}
                                </h3>
                                <p className="mt-1 text-[12px] leading-relaxed text-[#4f5d78]">
                                    {item.thesisTitle}
                                </p>

                                <div className="mt-3 space-y-1.5 rounded-xl border border-[#e6eefc] bg-[#f8faff] p-3 text-[11px] text-[#354666]">
                                    <p className="flex items-center gap-2 font-bold text-brand-navy">
                                        <Calendar className="h-3.5 w-3.5 text-brand-primary" />
                                        <span>{item.dateLabel} · {item.timeSlot}</span>
                                    </p>
                                    <p className="flex items-center gap-2">
                                        <MapPin className="h-3.5 w-3.5 text-brand-primary" />
                                        <span>{item.roomName}</span>
                                    </p>
                                    <p className="pt-1">
                                        <span className="font-bold text-brand-navy">Penguji: </span>
                                        {item.examiners.join(', ')}
                                    </p>
                                </div>
                            </div>

                            <div className="mt-4 flex justify-end border-t border-[#edf1fa] pt-3">
                                <button
                                    type="button"
                                    onClick={() =>
                                        router.post(
                                            `/kaprodi/jadwal/${item.id}/publikasi`,
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                    className={`inline-flex min-h-[38px] items-center gap-1.5 rounded-[10px] px-3.5 py-1.5 text-[11px] font-semibold transition ${
                                        item.isPublished
                                            ? 'border border-[#cfdcf4] bg-white text-brand-navy hover:bg-slate-50'
                                            : 'bg-[#2b9b71] text-white hover:bg-emerald-700'
                                    }`}
                                >
                                    <Globe className="h-3.5 w-3.5" />
                                    <span>
                                        {item.isPublished ? 'Tarik ke Draft' : 'Publikasikan ke Mahasiswa'}
                                    </span>
                                </button>
                            </div>
                        </article>
                    ))}
                </div>
            </div>
        </KaprodiLayout>
    );
}
