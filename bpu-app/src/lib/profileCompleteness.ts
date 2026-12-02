import type { BPUUser } from '@/lib/auth';

export interface CompletionField {
    label: string;
    done: boolean;
    href: string;
}

export interface CompletionResult {
    score: number;
    fields: CompletionField[];
    missing: string[];
}

export function profileCompletion(user: BPUUser): CompletionResult {
    const p = user.profile;

    const fields: CompletionField[] = [
        { label: 'Full name',          done: !!(p.first_name && p.last_name),  href: '/profile' },
        { label: 'Job title',          done: !!p.job_title,                    href: '/profile' },
        { label: 'Current employer',   done: !!p.current_employer,             href: '/profile' },
        { label: 'City',               done: !!(p.location_city || p.where_in_the_uk), href: '/profile' },
        { label: 'Industry',           done: !!(p.industry || p.industryfield_of_expertise), href: '/profile' },
        { label: 'Skills',             done: !!p.skills_separate,              href: '/profile' },
        { label: 'Years of experience',done: !!p.years_of_experience,          href: '/profile' },
        { label: 'LinkedIn URL',       done: !!p.linkedin_url,                 href: '/profile' },
        { label: 'Headline',           done: !!p.profile_headline,             href: '/profile' },
    ];

    const missing = fields.filter(f => !f.done).map(f => f.label);
    const score = Math.round(((fields.length - missing.length) / fields.length) * 100);

    return { score, fields, missing };
}
