import { NextRequest, NextResponse } from 'next/server';
import { sendMail } from '@/lib/mailer';

const TO = process.env.REPORT_ENGAGE_EMAIL || process.env.MAIL_TO || 'info@blackprofessionals.uk';

export async function POST(request: NextRequest) {
    try {
        const { re_name, re_email, re_org, re_role, re_enquiry_type, re_message } = await request.json();

        if (!re_name || !re_email || !re_enquiry_type || !re_message) {
            return NextResponse.json({ error: 'Required fields missing' }, { status: 400 });
        }

        const html = `
<div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;color:#001478">
  <div style="background:#001478;padding:24px 32px;border-radius:12px 12px 0 0">
    <h1 style="color:#fff;font-size:20px;margin:0;text-transform:uppercase;letter-spacing:0.05em">
      Harnessing Talent Report — Engagement Enquiry
    </h1>
  </div>
  <div style="background:#f9f6f0;padding:32px;border:2px solid #001478;border-top:none;border-radius:0 0 12px 12px">
    <table style="width:100%;border-collapse:collapse">
      <tr><td style="padding:8px 0;font-weight:700;width:160px;font-size:13px;text-transform:uppercase;color:#666">Name</td>
          <td style="padding:8px 0;font-size:14px">${re_name}</td></tr>
      <tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Email</td>
          <td style="padding:8px 0;font-size:14px"><a href="mailto:${re_email}" style="color:#C8102E">${re_email}</a></td></tr>
      ${re_org ? `<tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Organisation</td>
          <td style="padding:8px 0;font-size:14px">${re_org}</td></tr>` : ''}
      ${re_role ? `<tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Role</td>
          <td style="padding:8px 0;font-size:14px">${re_role}</td></tr>` : ''}
      <tr><td style="padding:8px 0;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Enquiry Type</td>
          <td style="padding:8px 0;font-size:14px">${re_enquiry_type}</td></tr>
    </table>
    <div style="margin-top:20px;padding:16px;background:#fff;border-left:4px solid #C8102E;border-radius:4px">
      <p style="margin:0 0 6px;font-weight:700;font-size:13px;text-transform:uppercase;color:#666">Message</p>
      <p style="margin:0;font-size:14px;line-height:1.6;white-space:pre-wrap">${re_message}</p>
    </div>
  </div>
</div>`;

        await sendMail({
            to:      TO,
            subject: `[Report Enquiry] ${re_enquiry_type} — ${re_name}`,
            html,
            replyTo: re_email,
        });

        return NextResponse.json({ status: 'success' });
    } catch (err) {
        console.error('[report-engage]', err);
        return NextResponse.json({ error: 'Failed to send message' }, { status: 500 });
    }
}
