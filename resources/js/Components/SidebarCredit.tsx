import { AlertCircle } from 'lucide-react';

export default function SidebarCredit() {
    return (
        <div className="group absolute right-3 top-3 z-20">
            <span
                tabIndex={0}
                role="note"
                aria-label="Informasi pengembang modul"
                className="inline-flex h-5 w-5 cursor-default items-center justify-center rounded-full text-[#8d9cb8] transition hover:bg-white/80 hover:text-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/30"
            >
                <AlertCircle className="h-3.5 w-3.5" aria-hidden="true" />
            </span>

            <div
                role="tooltip"
                className="pointer-events-none invisible absolute bottom-full right-0 mb-2 w-[212px] translate-y-1 opacity-0 transition-all duration-150 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100"
            >
                <div className="relative rounded-[12px] border border-brand-sky-border/90 bg-white px-3 py-2.5 text-left shadow-[0_10px_24px_rgba(20,33,61,0.12)]">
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
                    <span
                        aria-hidden="true"
                        className="absolute -bottom-1 right-2 h-2 w-2 rotate-45 border-b border-r border-brand-sky-border/90 bg-white"
                    />
                </div>
            </div>
        </div>
    );
}
