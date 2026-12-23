// Vercel serverless function: receives the contact form and emails it.
// The recipient address lives only here / in env vars, never in the website's pages.
const nodemailer = require('nodemailer');

const TO = process.env.CONTACT_TO || 'webquery.dmsbahrain@gmail.com';

const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const clip = (s, n) => String(s || '').trim().slice(0, n);

module.exports = async (req, res) => {
  if (req.method !== 'POST') { res.setHeader('Allow', 'POST'); return res.status(405).json({ ok: false }); }
  let b = req.body || {};
  if (typeof b === 'string') { try { b = JSON.parse(b); } catch { b = {}; } }

  if (b.website) return res.status(200).json({ ok: true }); // honeypot: bots fill this, people never see it

  const d = {
    service: clip(b.service, 120), group: clip(b.group, 80),
    first: clip(b.first, 80), last: clip(b.last, 80), email: clip(b.email, 160),
    company: clip(b.company, 160), phone: clip(b.phone, 40), message: clip(b.message, 4000),
    page: clip(b.page, 200),
  };
  if (!d.service || !d.first || !d.message || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(d.email)) {
    return res.status(400).json({ ok: false, error: 'missing' });
  }

  const user = process.env.GMAIL_USER, pass = process.env.GMAIL_APP_PASSWORD;
  if (!user || !pass) return res.status(500).json({ ok: false, error: 'not_configured' });

  const name = `${d.first} ${d.last}`.trim();
  const heading = d.service.toUpperCase();
  const rows = [
    ['Service', d.group ? `${d.service} (${d.group})` : d.service],
    ['Name', name], ['Email', d.email], ['Phone', d.phone || '—'], ['Company', d.company || '—'],
  ];
  const html = `<div style="font-family:Arial,Helvetica,sans-serif;max-width:620px;margin:0 auto;border:1px solid #e3e8e5;border-radius:12px;overflow:hidden">
  <div style="background:#0d9b49;color:#fff;padding:22px 26px">
    <div style="font-size:12px;letter-spacing:.12em;opacity:.85">NEW WEBSITE ENQUIRY</div>
    <div style="font-size:26px;font-weight:700;margin-top:6px">${esc(heading)}</div>
  </div>
  <div style="padding:22px 26px;color:#1d2124">
    <table style="width:100%;border-collapse:collapse;font-size:14px">
      ${rows.map(([k, v]) => `<tr><td style="padding:7px 0;color:#6b7470;width:110px;vertical-align:top">${k}</td><td style="padding:7px 0;font-weight:600">${esc(v)}</td></tr>`).join('')}
    </table>
    <div style="margin-top:16px;padding:14px 16px;background:#f3f8f5;border-radius:8px;font-size:14px;line-height:1.55;white-space:pre-wrap">${esc(d.message)}</div>
    <div style="margin-top:16px;font-size:12px;color:#9aa19d">Sent from the DMS Bahrain website contact form${d.page ? ' · ' + esc(d.page) : ''}</div>
  </div></div>`;
  const text = `${heading}\n\n${rows.map(([k, v]) => `${k}: ${v}`).join('\n')}\n\nMessage:\n${d.message}`;

  try {
    const t = nodemailer.createTransport({ service: 'gmail', auth: { user, pass } });
    await t.sendMail({
      from: `"DMS Website" <${user}>`, to: TO, replyTo: `"${name.replace(/"/g, '')}" <${d.email}>`,
      subject: `[${d.service}] New enquiry – ${name}`, text, html,
    });
    return res.status(200).json({ ok: true });
  } catch (e) {
    console.error('mail failed', e && e.message);
    return res.status(502).json({ ok: false, error: 'send_failed' });
  }
};
