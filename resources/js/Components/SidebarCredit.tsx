import { ChevronDown, Info } from 'lucide-react';
import { useState } from 'react';

export default function SidebarCredit() {
    const [open, setOpen] = useState(false);

    return (
        <div>
            <button
                type="button"
                onClick={() => setOpen((prev) => !prev)}
                aria-expanded={open}
                className="flex min-h-[32px] w-full items-center justify-between gap-2 rounded-[10px] px-2.5 py-1.5 text-[10.5px] font-medium text-[#8e99af] transition hover:bg-slate-50 hover:text-brand-navy"
            >
                <span className="inline-flex items-center gap-1.5">
                    <Info className="h-3.5 w-3.5 shrink-0" />
                    <span>Info Pengembang</span>
                </span>
                <ChevronDown
                    className={`h-3 w-3 shrink-0 transition-transform duration-150 ${
                        open ? 'rotate-180' : ''
                    }`}
                />
            </button>

            {open && (
                <div className="mt-1.5 rounded-[12px] border border-slate-200/80 bg-slate-50/90 px-3 py-2.5 text-left">
                    <p className="text-[9.5px] font-semibold uppercase tracking-[0.8px] text-[#8e99af]">
                        SINERGO · MODUL SIDANG TA
                    </p>
                    <p className="mt-1 text-[11px] leading-[1.45] text-[#455068]">
                        Crafted by{' '}
                        <span className="font-semibold text-brand-navy">
                            Dwi Raysah Anandifa Kautsar
                        </span>
                    </p>
                    <p className="mt-0.5 text-[10px] font-medium text-[#6f7a91]">
                        Full-Stack Developer · SinerGo QA Team
                    </p>
                </div>
            )}
        </div>
    );
}
