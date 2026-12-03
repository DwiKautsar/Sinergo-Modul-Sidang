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
    faculty: string;
    studyProgram: string;
}

export interface SemproRegistrationData {
    title: string;
    researchField: string;
    submittedAt: string;
    proposalFileName: string;
    proposalFileSize: string;
    turnitinFileName: string;
    turnitinFileSize: string;
    siasFileName: string;
    siasFileSize: string;
}

export interface SemproStatusStep {
    number: number;
    label: string;
    statusLabel: string;
    completed: boolean;
}

export interface SemproExaminerInfo {
    order: number;
    name: string;
    notes: string[];
}

export interface SemproDownloadItem {
    sectionTitle: string;
    fileName: string;
    subtitle: string;
    downloadUrl: string;
}

export interface SemproStatusData {
    steps: SemproStatusStep[];
    resultLabel: string;
    isPassed: boolean;
    averageScore: string;
    examiners: SemproExaminerInfo[];
    downloads: SemproDownloadItem[];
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

export type StageSlug = 'sempro' | 'kelayakan' | 'sidang-akhir' | 'yudisium';

export interface ThesisStageCard {
    orderLabel: string;
    title: string;
    slug: StageSlug;
    status: ThesisStageStatus;
    statusMessage: string;
    href: string | null;
}

export type SharedPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User | null;
    };
    flash: FlashMessages;
    stageAccess?: Record<StageSlug, boolean>;
};
