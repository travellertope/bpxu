import nodemailer from 'nodemailer';

function createTransport() {
    return nodemailer.createTransport({
        host:   process.env.SMTP_HOST   || 'smtp.gmail.com',
        port:   Number(process.env.SMTP_PORT ?? 587),
        secure: process.env.SMTP_SECURE === 'true',
        auth: {
            user: process.env.SMTP_USER,
            pass: process.env.SMTP_PASS,
        },
    });
}

export interface MailOptions {
    to:      string;
    subject: string;
    html:    string;
    replyTo?: string;
}

export async function sendMail(opts: MailOptions) {
    const transport = createTransport();
    return transport.sendMail({
        from:    process.env.SMTP_FROM || process.env.SMTP_USER || 'noreply@blackprofessionals.uk',
        to:      opts.to,
        subject: opts.subject,
        html:    opts.html,
        replyTo: opts.replyTo,
    });
}
