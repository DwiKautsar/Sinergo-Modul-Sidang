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

export interface SemproRevisionData {
    fileName: string;
    fileSize: string;
    submittedAt: string;
}

export interface GuidanceSessionItem {
    id: string;
    supervisorSlot: 1 | 2;
    supervisorName: string;
    sessionDate: string;
    topic: string;
    notes: string;
    status: string;
}

export interface GuidanceSupervisorOption {
    slot: 1 | 2;
    label: string;
    name: string;
}

export interface GuidanceSummary {
    p1Count: number;
    p2Count: number;
    requiredCount: number;
    isRequirementMet: boolean;
    supervisors: GuidanceSupervisorOption[];
    sessions: GuidanceSessionItem[];
}

export interface KelayakanRegistrationData {
    title: string;
    submittedAt: string;
    draftFileName: string;
    draftFileSize: string;
    turnitinFileName: string;
    turnitinFileSize: string;
    guidanceCardFileName: string;
    guidanceCardFileSize: string;
    transcriptFileName: string;
    transcriptFileSize: string;
}

export interface KelayakanRevisionData {
    fileName: string;
    fileSize: string;
    submittedAt: string;
}

export interface KelayakanRequirementItem {
    label: string;
    met: boolean;
}

export interface KelayakanStep {
    number: number;
    label: string;
    statusLabel: string;
    state: 'completed' | 'current' | 'pending';
}

export interface KelayakanExaminerNote {
    order: number;
    name: string;
    tataTulis: string;
    penguasaanKonsep: string;
    substansiPenelitian: string;
}

export interface KelayakanStatusData {
    steps: KelayakanStep[];
    finalScore: string;
    conclusionLabel: string;
    conclusionTone: 'passed' | 'revision' | 'failed';
    canReapply: boolean;
    schedule: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
        mode: string;
    };
    supervisors: string[];
    examiners: KelayakanExaminerNote[];
    downloads: Array<{
        sectionTitle: string;
        fileName: string;
        subtitle: string;
        downloadUrl: string;
    }>;
}

export interface SidangAkhirRegistrationData {
    title: string;
    submittedAt: string;
    draftFileName: string;
    draftFileSize: string;
    turnitinFileName: string;
    turnitinFileSize: string;
    ptesolFileName: string;
    ptesolFileSize: string;
    competencyFileName: string;
    competencyFileSize: string;
}

export interface SidangAkhirRevisionData {
    fileName: string;
    fileSize: string;
    submittedAt: string;
}

export interface SidangAkhirRequirementItem {
    label: string;
    met: boolean;
}

export interface SidangAkhirStep {
    number: number;
    label: string;
    statusLabel: string;
    state: 'completed' | 'current' | 'pending';
}

export interface SidangAkhirConfirmationItem {
    roleLabel: string;
    status: 'done' | 'waiting';
    statusLabel: string;
}

export interface SidangAkhirExaminerNote {
    order: number;
    name: string;
    tataTulis: string;
    penguasaanKonsep: string;
    substansiPenelitian: string;
}

export interface SidangAkhirStatusData {
    steps: SidangAkhirStep[];
    finalScore: string;
    gradeLetter: string;
    conclusionLabel: string;
    conclusionTone: 'passed' | 'revision' | 'failed';
    canReapply: boolean;
    revisionBadge: string;
    revisionSubmitted: boolean;
    schedule: {
        dateLabel: string;
        timeSlot: string;
        roomName: string;
    };
    supervisors: string[];
    confirmations: SidangAkhirConfirmationItem[];
    examiners: SidangAkhirExaminerNote[];
    downloads: Array<{
        sectionTitle: string;
        fileName: string;
        subtitle: string;
        downloadUrl: string;
    }>;
}

export interface YudisiumRegistrationData {
    submittedAt: string;
    gitRepoUrl: string;
    finalThesisFileName: string;
    finalThesisFileSize: string;
    repositoryReceiptFileName: string;
    repositoryReceiptFileSize: string;
    libraryClearanceFileName: string;
    libraryClearanceFileSize: string;
    diplomaBirthCertFileName: string;
    diplomaBirthCertFileSize: string;
    graduationPhotoFileName: string;
    graduationPhotoFileSize: string;
    financeClearanceFileName: string;
    financeClearanceFileSize: string;
}

export interface YudisiumRequirementItem {
    label: string;
    met: boolean;
}

export interface YudisiumBoardMember {
    role: string;
    name: string;
    nip: string;
    statusLabel: string;
}

export interface YudisiumStep {
    number: number;
    label: string;
    statusLabel: string;
    completed: boolean;
}

export interface YudisiumOfficialDocument {
    key: string;
    title: string;
    badgeLabel: string;
    badgeTone: 'primary' | 'warning';
    description: string;
    meta: string;
    available: boolean;
    buttonLabel: string;
    downloadUrl: string | null;
}

export interface YudisiumStatusData {
    steps: YudisiumStep[];
    graduationStatus: string;
    predicateLabel: string;
    yudisiumWave: string;
    gpa: string;
    gpaNote: string;
    totalCredits: string;
    creditsNote: string;
    registrationNumber: string;
    submittedAt: string;
    studyDuration: string;
    skNumber: string;
    ceremony: {
        monthShort: string;
        day: string;
        title: string;
        location: string;
        sessionTime: string;
        togaInfo: string;
        parentQuota: string;
        guideUrl: string;
    };
    documents: YudisiumOfficialDocument[];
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
    stageAccess?: Record<StageSlug, boolean> & { bimbingan?: boolean };
};
