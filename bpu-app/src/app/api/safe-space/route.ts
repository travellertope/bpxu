import { NextRequest, NextResponse } from 'next/server';
import { sendMail } from '@/lib/mailer';

const TO = process.env.SAFE_SPACE_EMAIL || process.env.MAIL_TO || 'info@blackprofessionals.uk';

export async function POST(request: NextRequest) {
    try {
        const { ss_name, ss_phone, ss_email, ss_intent, ss_support_type, ss_experience, ss_mindful } = await request.json();

        if (!ss_name || !ss_email || !ss_intent) {
            return NextResponse.json({ error: 'Required fields missing' }, { status: 400 });
        }

        const html = `
<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;color:#001478">
  <div style="background:#001478;padding:24px 32px;border-radius:12px 12px 0 0">
    <h1 style="color:#fff;font-size:20px;margin:0;text-transform:uppercase;letter-spacing:0.05em">
      Safe Space — Confidential Submission
    </h1>
  </div>
  <div style="background:#f9f6f0;padding:32px;border:2px solid #001478;border-top:none;border-radius:0 0 12px 12px">
    <p style="font-size:13px;color:#C8102E;font-weight:700;margin:0 0 16px">
      CONFIDENTIAL — Handle with care.
    </p>
    <table style="width:100%;border-collapse:collapse">
      <tr><td style="padding:8px 0;font-weight:700;width:160px;font-size:13px;text-transform:uppercase;color:#666">Name</td>
          <td style="padding:8px 0;font-size:14px">${ss_name}</td></tr>
      <tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Email</td>
          <td style="padding:8px 0;font-size:14px"><a href="mailto:${ss_email}" style="color:#C8102E">${ss_email}</a></td></tr>
      ${ss_phone ? `<tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Phone</td>
          <td style="padding:8px 0;font-size:14px">${ss_phone}</td></tr>` : ''}
      <tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Intent</td>
          <td style="padding:8px 0;font-size:14px">${ss_intent}</td></tr>
      ${ss_support_type ? `<tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Support Type</td>
          <td style="padding:8px 0;font-size:14px">${ss_support_type}</td></tr>` : ''}
    </table>
    ${ss_experience ? `
    <div style="margin-top:20px;padding:16px;background:#fff;border-left:4px solid #C8102E;border-radius:4px">
      <p style="margin:0 0 6px;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Experience</p>
      <p style="margin:0;font-size:14px;line-height:1.6;white-space:pre-wrap">${ss_experience}</p>
    </div>` : ''}
    ${ss_mindful ? `
    <div style="margin-top:16px;padding:16px;background:#fff;border-left:4px solid #001478;border-radius:4px">
      <p style="margin:0 0 6px;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Additional Notes</p>
      <p style="margin:0;font-size:14px;line-height:1.6;white-space:pre-wrap">${ss_mindful}</p>
    </div>` : ''}
  </div>
</div>`;

        await sendMail({
            to:      TO,
            subject: `[Safe Space] Confidential submission from ${ss_name}`,
            html,
            replyTo: ss_email,
        });

        return NextResponse.json({ status: 'success' });
    } catch (err) {
        console.error('[safe-space]', err);
        return NextResponse.json({ error: 'Failed to send message' }, { status: 500 });
    }
}
