import { cookies } from 'next/headers';
import { jwtVerify, JWTPayload } from 'jose';

export interface WorkExperience {
    title: string;
    company: string;
    start_date?: string;
    end_date?: string;
    is_current?: boolean;
    description?: string;
}

export interface Education {
    institution: string;
    degree?: string;
    field_of_study?: string;
    start_year?: string;
    end_year?: string;
}

export interface Certification {
    name: string;
    issuer?: string;
    year?: string;
}

export interface ACFProfile {
    first_name: string;
    last_name: string;
    phone_number: string;
    what_is_your_age?: {
        day: string;
        month: string;
    };
    birthday?: string;
    age_range?: string;
    what_is_your_gender?: string;
    your_sexuality?: string;
    level_of_education?: string;
    industry?: string;
    country_location?: string;
    where_in_the_uk?: string;
    location_city?: string;
    current_employment_status?: string;
    industryfield_of_expertise?: string;
    expertise_not_listed?: string;
    years_of_experience?: string;
    skills_separate?: string;
    'first-generation_immigrant'?: string;
    how_would_you_best_describe_your_ethnicity?: string;
    user_bio?: string;
    do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of?: string;
    other_disability?: string;
    /* ── Passport fields ── */
    job_title?: string;
    current_employer?: string;
    linkedin_url?: string;
    profile_headline?: string;
    open_to_opportunities?: string;
    /* ── Status fields ── */
    placement_scheme?: string;
}

export interface BPUUser {
    id: number;
    username: string;
    email: string;
    display_name: string;
    roles: string[];
    is_pro: boolean;
    profile: ACFProfile;
    photo_url?: string;
    cover_photo_url?: string;
    mentorship_status?: string;
    cv_url?: string;
    experiences?: WorkExperience[];
    educations?: Education[];
    certifications?: Certification[];
    languages?: string;
    cv_parsed_at?: string;
}

export interface SessionResult {
    authenticated: boolean;
    user: BPUUser | null;
}

/** JWT payload shape expected from WordPress SSO token */
interface BPUJWTPayload extends JWTPayload {
    user_id: number;
    email: string;
    display_name: string;
    username?: string;
    roles: string[];
    profile?: ACFProfile;
    cv_url?: string;
}

const WP_BACKEND_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';
const JWT_SECRET = process.env.BPU_JWT_SECRET || '';

/**
 * Server-side JWT-based SSO Authentication
 * Reads `bpu_session` httpOnly cookie, verifies the JWT signature using jose,
 * and extracts user data from the payload. For full profile data, optionally
 * fetches from WP REST API using the JWT as a Bearer token.
 */
export async function getBPUSession(): Promise<SessionResult> {
    const cookieStore = await cookies();
    const sessionCookie = cookieStore.get('bpu_session');

    if (!sessionCookie?.value) {
        return { authenticated: false, user: null };
    }

    try {
        if (!JWT_SECRET) {
            console.error('[BPU auth] BPU_JWT_SECRET env var is not set — all sessions will fail verification. Set it in Vercel to the same value as BPU_JWT_SECRET in wp-config.php.');
            return { authenticated: false, user: null };
        }

        // Verify and decode the JWT using jose
        const secret = new TextEncoder().encode(JWT_SECRET);
        const { payload } = await jwtVerify(sessionCookie.value, secret) as { payload: BPUJWTPayload };

        // Build user from JWT payload
        const userRoles = payload.roles || [];
        const user: BPUUser = {
            id: payload.user_id,
            username: payload.username || payload.email,
            email: payload.email,
            display_name: payload.display_name,
            roles: userRoles,
            is_pro: userRoles.includes('bpu_pro') || userRoles.includes('administrator'),
            profile: payload.profile || {
                first_name: payload.display_name?.split(' ')[0] || '',
                last_name: payload.display_name?.split(' ').slice(1).join(' ') || '',
                phone_number: '',
            },
            cv_url: payload.cv_url,
        };

        // Optionally fetch full profile from WP REST API for complete ACF data
        if (!payload.profile) {
            try {
                const profileResponse = await fetch(
                    `${WP_BACKEND_URL}/wp-json/bpu/v1/sso/profile`,
                    {
                        headers: {
                            'Authorization': `Bearer ${sessionCookie.value}`,
                            'Cache-Control': 'no-store',
                        },
                    }
                );

                if (profileResponse.ok) {
                    const profileData = await profileResponse.json();
                    if (profileData.profile) {
                        user.profile = profileData.profile;
                    }
                    if (profileData.cv_url)            user.cv_url            = profileData.cv_url;
                    if (profileData.photo_url)         user.photo_url         = profileData.photo_url;
                    if (profileData.cover_photo_url)   user.cover_photo_url   = profileData.cover_photo_url;
                    if (profileData.mentorship_status) user.mentorship_status = profileData.mentorship_status;
                    if (profileData.experiences?.length)    user.experiences    = profileData.experiences;
                    if (profileData.educations?.length)     user.educations     = profileData.educations;
                    if (profileData.certifications?.length) user.certifications = profileData.certifications;
                    if (profileData.languages)              user.languages      = profileData.languages;
                    if (profileData.cv_parsed_at)           user.cv_parsed_at   = profileData.cv_parsed_at;
                }
            } catch {
                // Profile fetch is optional — proceed with JWT-extracted data
                console.warn('Optional profile fetch from WP REST API failed; using JWT payload data.');
            }
        }

        return {
            authenticated: true,
            user,
        };
    } catch (error) {
        const msg = error instanceof Error ? error.message : String(error);
        console.error('[BPU auth] JWT verification failed:', msg);
        return { authenticated: false, user: null };
    }
}
