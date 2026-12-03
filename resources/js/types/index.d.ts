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

export type SharedPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User | null;
    };
    flash: FlashMessages;
};
