export type UserRole = 'mahasiswa' | 'dosen' | 'kaprodi';

export interface User {
    id: number;
    sso_sub: string | null;
    name: string;
    email: string;
    role: UserRole;
    nim: string | null;
    nip: string | null;
    angkatan: number | null;
}

export interface FlashMessages {
    success?: string | null;
    error?: string | null;
    warning?: string | null;
}

export interface StudentSummary {
    name: string;
    nim: string;
    initials: string;
    roleLabel: string;
}

export type ResumeVerificationStatus = 'none' | 'pending' | 'approved' | 'rejected';

export interface DefenseScheduleItem {
    id: number;
    nim: string;
    studentName: string;
    timeSlot: string;
    roomName: string;
    thesisTitle: string;
    supervisors: string[];
    examiners: string[];
    isMine?: boolean;
    isUpdated?: boolean;
    resumeDeadlinePassed?: boolean;
    resumeStatus?: ResumeVerificationStatus;
}

export interface DefenseScheduleGroup {
    dateLabel: string;
    sessionCountLabel: string;
    sessions: DefenseScheduleItem[];
}

export interface AttendanceResumeItem {
    id: string;
    defenseSessionId: number;
    defenseLabel: string;
    fileName: string;
    fileSizeLabel: string;
    uploadedAt: string;
    status: 'pending' | 'approved' | 'rejected';
    reviewerNote?: string | null;
}

export interface ResumeProgressSummary {
    approvedCount: number;
    pendingCount: number;
    requiredCount: number;
    isRequirementMet: boolean;
    items: AttendanceResumeItem[];
}

export type ThesisStageStatus = 'locked' | 'available' | 'in_progress' | 'passed';

export interface ThesisStageCard {
    orderLabel: string;
    title: string;
    slug: 'sempro' | 'kelayakan' | 'sidang-akhir' | 'yudisium';
    status: ThesisStageStatus;
    statusMessage: string;
    href: string | null;
}

export type SharedPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User | null;
    };
    flash: FlashMessages;
};
