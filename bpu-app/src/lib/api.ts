export interface JobListing {
    id: number;
    title: string;
    company: string;
    location: string;
    type: string;
    apply_url: string;
    match_score?: number;
    date_posted: string;
}

export interface CourseItem {
    id: number;
    title: string;
    excerpt: string;
    provider: string;
    category: string;
    categories: string[];
    tags: string[];
    learn_more_url: string;
    image: string;
    duration: string;
    level: string;
    status?: 'Not Started' | 'In Progress' | 'Enrolled' | 'Completed';
    progress?: number;
}

export interface CVReview {
    id: number;
    title: string;
    critique: string;
    score: number | null;
    cv_link: string;
    date: string;
    reviewer: string;
}

export interface EventItem {
    id: number;
    title: string;
    description: string;
    start_date: string;
    end_date: string;
    venue: string;
    cost: string;
    url: string;
    image: string;
    is_virtual: boolean;
    register_url: string;
    past?: boolean;
}

const WP_BACKEND_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';

/**
 * Headless API integration utility for web.blackprofessionals.uk
 */
export class BPUApi {

    /**
     * Get Job Recommendations based on candidate CV & ACF profiles (Vertex AI Matches)
     */
    static async getJobRecommendations(userId: number, jwt: string): Promise<JobListing[]> {
        try {
            // Fetch user profile for scoring
            let profile: Record<string, string> = {};
            try {
                const profileRes = await fetch(`${WP_BACKEND_URL}/wp-json/bpu/v1/sso/profile`, {
                    headers: { 'Authorization': `Bearer ${jwt}`, 'Cache-Control': 'no-store' },
                });
                if (profileRes.ok) {
                    const pd = await profileRes.json();
                    profile = pd.profile || {};
                }
            } catch { /* scoring will use defaults */ }

            const response = await fetch(`${WP_BACKEND_URL}/wp-json/wp/v2/job_listing?per_page=10`, {
                headers: { 'Cache-Control': 'no-store' },
            });
            if (!response.ok) return [];

            const jobs = await response.json();

            return jobs
                .map((job: Record<string, unknown>) => {
                    const meta = (job.meta as Record<string, string>) || {};
                    const jobType = (meta._job_type || '').toLowerCase();
                    const jobTitle = ((job.title as { rendered: string })?.rendered || '').toLowerCase();

                    const score = BPUApi.scoreJobMatch(profile, jobType, jobTitle);

                    return {
                        id: job.id as number,
                        title: (job.title as { rendered: string })?.rendered || '',
                        company: meta._company_name || 'Partner Organisation',
                        location: meta._job_location || 'United Kingdom',
                        type: meta._job_type || 'Full-time',
                        apply_url: meta._application || '#',
                        match_score: score,
                        date_posted: new Date(job.date as string).toLocaleDateString('en-GB'),
                    };
                })
                .sort((a: JobListing, b: JobListing) => (b.match_score ?? 0) - (a.match_score ?? 0))
                .slice(0, 5);
        } catch (error) {
            console.error('Failed to fetch job recommendations:', error);
            return [];
        }
    }

    static scoreMentorMatch(
        memberProfile: Record<string, string>,
        mentorProfile: Record<string, string>,
    ): number {
        let score = 0;
        const uInd = (memberProfile.industry || '').toLowerCase();
        const uField = (memberProfile.industryfield_of_expertise || '').toLowerCase();
        const uSkills = (memberProfile.skills_separate || '').toLowerCase();
        const uSkillsToDevelop = (memberProfile.skills_to_develop || '').toLowerCase();
        const uCareerGoals = (memberProfile.career_goals || '').toLowerCase();
        const mInd = (mentorProfile.industry || '').toLowerCase();
        const mField = (mentorProfile.industryfield_of_expertise || '').toLowerCase();
        const mSkills = (mentorProfile.skills_separate || '').toLowerCase();

        // Industry alignment
        if (uInd && mInd && uInd === mInd) score += 30;
        if (uField && mField && uField === mField) score += 20;

        // Skills overlap (mentee's existing skills match mentor's)
        const userSkillWords = uSkills.split(/[,\s]+/).filter(w => w.length > 2);
        const mentorSkillWords = new Set(mSkills.split(/[,\s]+/).filter(w => w.length > 2));
        let skillScore = 0;
        for (const w of userSkillWords) {
            if (mentorSkillWords.has(w)) skillScore += 5;
        }
        score += Math.min(20, skillScore);

        // Skills-to-develop alignment: mentor has skills the mentee wants to learn
        if (uSkillsToDevelop && mSkills) {
            const wantedSkills = uSkillsToDevelop.split(/[,\s]+/).filter(w => w.length > 2);
            let developScore = 0;
            for (const w of wantedSkills) {
                if (mentorSkillWords.has(w)) developScore += 6;
            }
            score += Math.min(15, developScore);
        }

        // Career goals alignment: check if mentor's field/industry/skills relate to mentee goals
        if (uCareerGoals) {
            const goalWords = uCareerGoals.split(/[\s,;.]+/).filter(w => w.length > 3);
            const mentorText = `${mInd} ${mField} ${mSkills}`;
            let goalScore = 0;
            for (const w of goalWords) {
                if (mentorText.includes(w)) goalScore += 4;
            }
            score += Math.min(14, goalScore);
        }

        return Math.min(99, Math.max(0, score));
    }

    private static scoreJobMatch(
        profile: Record<string, string>,
        jobType: string,
        jobTitle: string,
    ): number {
        let score = 60; // baseline

        const userIndustry   = (profile.industry || '').toLowerCase();
        const userField      = (profile.industryfield_of_expertise || '').toLowerCase();
        const userSkills     = (profile.skills_separate || '').toLowerCase();
        const userStatus     = (profile.current_employment_status || '').toLowerCase();
        const userExp        = parseInt(profile.years_of_experience || '0', 10);

        // Industry / field keyword overlap
        const industryWords = userIndustry.split(/\W+/).filter(w => w.length > 3);
        const fieldWords    = userField.split(/\W+/).filter(w => w.length > 3);
        const skillWords    = userSkills.split(/[,\s]+/).filter(w => w.length > 2);
        const target        = `${jobType} ${jobTitle}`;

        for (const w of industryWords) { if (target.includes(w)) score += 8; }
        for (const w of fieldWords)    { if (target.includes(w)) score += 6; }
        for (const w of skillWords)    { if (target.includes(w)) score += 4; }

        // Experience bonus
        if (userExp >= 5)  score += 6;
        if (userExp >= 10) score += 4;

        // Employment fit
        if (userStatus.includes('looking') || userStatus.includes('student')) score += 5;

        return Math.min(99, Math.max(50, score));
    }

    /**
     * Track Job Click Event and increment click logs in legacy WordPress tracking tables
     */
    static async trackJobClick(jobId: number, userId: number | null, wpCookieHeader?: string): Promise<boolean> {
        try {
            const headers: HeadersInit = { 'Content-Type': 'application/json' };
            if (wpCookieHeader) {
                headers['Cookie'] = wpCookieHeader;
            }

            const response = await fetch(`${WP_BACKEND_URL}/wp-json/bpu/v1/track-click`, {
                method: 'POST',
                headers,
                body: JSON.stringify({
                    job_id: jobId,
                    user_id: userId || 0
                })
            });
            return response.ok;
        } catch (error) {
            console.error('Failed to log job click tracker:', error);
            return false;
        }
    }

    /**
     * Get Courses Directory (Headless Tutor LMS List)
     */
    static async getCourses(): Promise<CourseItem[]> {
        try {
            const response = await fetch(
                `${WP_BACKEND_URL}/wp-json/bpu/v1/courses?per_page=50`,
                { cache: 'no-store' }
            );
            if (!response.ok) return [];
            const data = await response.json();
            return (data.courses || []).map((c: Record<string, unknown>) => ({
                id: c.id as number,
                title: c.title as string,
                excerpt: (c.excerpt as string) || '',
                provider: (c.provider != null && typeof c.provider !== 'object' ? String(c.provider) : '') || 'BPU Partner',
                category: (c.category as string) || 'Professional Development',
                categories: Array.isArray(c.categories) ? (c.categories as string[]) : [],
                tags: Array.isArray(c.tags) ? (c.tags as string[]) : [],
                learn_more_url: (c.learn_more_url as string) || '#',
                image: (c.image as string) || '',
                duration: (c.duration != null && typeof c.duration !== 'object' ? String(c.duration) : ''),
                level: (c.level != null && typeof c.level !== 'object' ? String(c.level) : ''),
                status: 'Not Started' as const,
                progress: 0,
            }));
        } catch (error) {
            console.error('Failed to fetch courses:', error);
            return [];
        }
    }

    static async getEnrolledCourses(jwt: string): Promise<CourseItem[]> {
        try {
            const response = await fetch(
                `${WP_BACKEND_URL}/wp-json/bpu/v1/member/enrolled-courses`,
                { cache: 'no-store', headers: { 'Authorization': `Bearer ${jwt}` } }
            );
            if (!response.ok) return [];
            const data = await response.json();
            return (data.courses || []).map((c: Record<string, unknown>) => ({
                id: c.id as number,
                title: c.title as string,
                excerpt: (c.excerpt as string) || '',
                provider: (c.provider != null && typeof c.provider !== 'object' ? String(c.provider) : '') || 'BPU Partner',
                category: (c.category as string) || 'Professional Development',
                categories: Array.isArray(c.categories) ? (c.categories as string[]) : [],
                tags: Array.isArray(c.tags) ? (c.tags as string[]) : [],
                learn_more_url: (c.learn_more_url as string) || '#',
                image: (c.image as string) || '',
                duration: (c.duration != null && typeof c.duration !== 'object' ? String(c.duration) : ''),
                level: (c.level != null && typeof c.level !== 'object' ? String(c.level) : ''),
                status: (c.status as CourseItem['status']) || 'Enrolled',
                progress: (c.progress as number) || 0,
            }));
        } catch {
            return [];
        }
    }

    /**
     * Track Course Progress / Learn More Clicks in Tutor LMS
     */
    static async trackCourseProgress(courseId: number, _wpCookieHeader: string): Promise<boolean> {
        try {
            const response = await fetch('/api/member/course-progress', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ course_id: courseId }),
            });
            return response.ok;
        } catch (error) {
            console.error('Failed to log course progress redirect:', error);
            return false;
        }
    }

    /**
     * Get Manual CV Clinic Critique Reviews from WordPress backend
     */
    static async getCVClinicReviews(jwt: string): Promise<CVReview[]> {
        try {
            const response = await fetch(`${WP_BACKEND_URL}/wp-json/bpu/v1/member/cv-reviews`, {
                headers: { 'Authorization': `Bearer ${jwt}`, 'Cache-Control': 'no-store' },
            });
            if (!response.ok) return [];
            const data = await response.json();
            return data.reviews || [];
        } catch (error) {
            console.error('Failed to fetch CV Clinic reviews list:', error);
            return [];
        }
    }

    /**
     * Get upcoming events from The Events Calendar via BPU connector
     */
    static async getEvents(perPage = 50): Promise<EventItem[]> {
        try {
            const response = await fetch(
                `${WP_BACKEND_URL}/wp-json/bpu/v1/events?per_page=${perPage}`,
                { cache: 'no-store' }
            );
            if (!response.ok) return [];
            const data = await response.json();
            return data.events || [];
        } catch (error) {
            console.error('Failed to fetch events:', error);
            return [];
        }
    }

    static async getEventById(id: number): Promise<EventItem | null> {
        // 1. Try custom BPU single-event endpoint (requires updated plugin)
        try {
            const res = await fetch(
                `${WP_BACKEND_URL}/wp-json/bpu/v1/events/${id}`,
                { cache: 'no-store' }
            );
            if (res.ok) {
                const data = await res.json();
                const ev = data.event ?? data;
                if (ev && (ev.id || ev.title)) return ev as EventItem;
            }
        } catch { /* fall through */ }

        // 2. Try The Events Calendar native REST API (built-in, works for past events)
        try {
            const res = await fetch(
                `${WP_BACKEND_URL}/wp-json/tribe/events/v1/events/${id}`,
                { cache: 'no-store' }
            );
            if (res.ok) {
                const d = await res.json();
                if (d && d.id) {
                    return {
                        id: d.id,
                        title: d.title ?? '',
                        description: (d.description ?? '').replace(/<[^>]+>/g, '').trim(),
                        start_date: d.start_date ?? '',
                        end_date: d.end_date ?? '',
                        venue: d.venue?.venue ?? '',
                        cost: d.cost ?? 'Free',
                        url: d.url ?? '',
                        image: d.image?.url ?? '',
                        is_virtual: d.is_virtual ?? false,
                        register_url: d.url ?? '',
                    };
                }
            }
        } catch { /* fall through */ }

        // 3. Last resort: scan upcoming list (won't find past events)
        try {
            const events = await BPUApi.getEvents(100);
            return events.find(e => String(e.id) === String(id)) ?? null;
        } catch {
            return null;
        }
    }

    static async getRegisteredEvents(jwt: string): Promise<EventItem[]> {
        try {
            const response = await fetch(
                `${WP_BACKEND_URL}/wp-json/bpu/v1/member/registered-events`,
                { cache: 'no-store', headers: { 'Authorization': `Bearer ${jwt}` } }
            );
            if (!response.ok) return [];
            const data = await response.json();
            return data.events || [];
        } catch {
            return [];
        }
    }

    /**
     * Save Pro member email preferences (weekly digest opt-in, target role).
     */
    static async updatePreferences(prefs: { weekly_emails?: boolean; target_role?: string; sms_notifications?: boolean }): Promise<boolean> {
        try {
            const res = await fetch('/api/member/preferences', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(prefs),
            });
            return res.ok;
        } catch {
            return false;
        }
    }

    /**
     * Submit a Pro CV review request to the BPU team.
     */
    static async requestCVReview(): Promise<{ success: boolean; request_id?: number; error?: string }> {
        try {
            const res = await fetch('/api/member/request-cv-review', { method: 'POST' });
            const data = await res.json();
            if (!res.ok) return { success: false, error: data.message || data.error || 'Request failed.' };
            return { success: true, request_id: data.request_id };
        } catch {
            return { success: false, error: 'Network error.' };
        }
    }

    static async getSupportTickets(jwt: string): Promise<import('@/app/(member)/support/support-types').SupportTicket[]> {
        try {
            const res = await fetch(`${WP_BACKEND_URL}/wp-json/bpu/v1/member/support/tickets`, {
                headers: { Authorization: `Bearer ${jwt}`, 'Cache-Control': 'no-store' },
            });
            if (!res.ok) return [];
            const data = await res.json();
            return data.tickets || [];
        } catch {
            return [];
        }
    }

    static async getPendingServiceRequests(jwt: string): Promise<{ id: number; type: string; status: string; created_at: string }[]> {
        try {
            const res = await fetch(`${WP_BACKEND_URL}/wp-json/bpu/v1/member/interview-prep-submit`, {
                headers: { Authorization: `Bearer ${jwt}`, 'Cache-Control': 'no-store' },
            });
            if (!res.ok) return [];
            const data = await res.json();
            return (data.requests || []).filter((r: { status: string }) => r.status === 'pending' || r.status === 'in_progress');
        } catch {
            return [];
        }
    }

    static async getSupportTicketDetail(id: string, jwt: string): Promise<import('@/app/(member)/support/support-types').SupportTicketDetail | null> {
        try {
            const res = await fetch(`${WP_BACKEND_URL}/wp-json/bpu/v1/member/support/tickets/${id}`, {
                headers: { Authorization: `Bearer ${jwt}`, 'Cache-Control': 'no-store' },
            });
            if (!res.ok) return null;
            const data = await res.json();
            return data.ticket ?? null;
        } catch {
            return null;
        }
    }

    static async getCVClinicHistory(jwt: string): Promise<{ analyses: unknown[]; prep_sessions: unknown[] }> {
        try {
            const response = await fetch(`${WP_BACKEND_URL}/wp-json/bpu/v1/member/cv-clinic-history`, {
                headers: { 'Authorization': `Bearer ${jwt}`, 'Cache-Control': 'no-store' },
            });
            if (!response.ok) return { analyses: [], prep_sessions: [] };
            return await response.json();
        } catch {
            return { analyses: [], prep_sessions: [] };
        }
    }
}
