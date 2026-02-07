export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Team = {
    id: number;
    name: string;
    slug: string;
    personal_team: boolean;
};

export type TeamMembership = Team & {
    role: 'owner' | 'admin' | 'member';
};

export type Auth = {
    user: User;
    currentTeam: Team | null;
    teams: TeamMembership[] | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
