import express from 'express';
import fs from 'fs';
import path from 'path';
import pino from 'pino';
import QRCode from 'qrcode';
import makeWASocket, {
    DisconnectReason,
    fetchLatestBaileysVersion,
    useMultiFileAuthState,
} from '@whiskeysockets/baileys';
import { Boom } from '@hapi/boom';

const app = express();
app.use(express.json({ limit: '25mb' }));

const PORT = process.env.PORT || process.env.ENGINE_PORT || 3001;
const HOST = process.env.HOST || '0.0.0.0';
const LARAVEL_WEBHOOK_URL = process.env.LARAVEL_WEBHOOK_URL || 'http://127.0.0.1:8000/api/internal/engine-webhook';
const ENGINE_SECRET = process.env.ENGINE_SECRET || 'xoftapi-local-secret';
const SESSIONS_DIR = path.resolve(process.env.SESSIONS_DIR || './sessions');

if (!fs.existsSync(SESSIONS_DIR)) {
    fs.mkdirSync(SESSIONS_DIR, { recursive: true });
}

// Map<instanceCode, { sock, status, qr, phone, reconnecting }>
const sessions = new Map();

function authMiddleware(req, res, next) {
    const token = req.headers['x-engine-secret'];
    if (ENGINE_SECRET && token !== ENGINE_SECRET) {
        return res.status(401).json({ error: 'Unauthorized engine request' });
    }
    next();
}

async function notifyLaravel(payload) {
    try {
        await fetch(LARAVEL_WEBHOOK_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Engine-Secret': ENGINE_SECRET,
            },
            body: JSON.stringify(payload),
        });
    } catch {
        // Laravel server might be restarting or offline; ignore silently
    }
}

function getSessionState(instanceCode) {
    const entry = sessions.get(instanceCode);
    if (!entry) {
        return { instanceCode, status: 'notAuthorized', qr: null, phone: null };
    }
    return {
        instanceCode,
        status: entry.status,
        qr: entry.qr,
        phone: entry.phone,
    };
}

async function startInstance(instanceCode) {
    const existing = sessions.get(instanceCode);
    if (existing && (existing.status === 'authorized' || existing.status === 'connecting')) {
        return getSessionState(instanceCode);
    }

    const sessionPath = path.join(SESSIONS_DIR, instanceCode);
    if (!fs.existsSync(sessionPath)) {
        fs.mkdirSync(sessionPath, { recursive: true });
    }

    const entry = {
        sock: null,
        status: 'connecting',
        qr: null,
        phone: null,
    };
    sessions.set(instanceCode, entry);

    const { state, saveCreds } = await useMultiFileAuthState(sessionPath);
    const { version } = await fetchLatestBaileysVersion();

    const sock = makeWASocket({
        version,
        auth: state,
        logger: pino({ level: 'silent' }),
        browser: ['XoftAPI', 'Chrome', '1.0.0'],
        syncFullHistory: false,
    });

    entry.sock = sock;

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            entry.qr = await QRCode.toDataURL(qr, { width: 300, margin: 2 });
            entry.status = 'qr';
            await notifyLaravel({
                event: 'stateChanged',
                instanceCode,
                status: 'qr',
                phone: null,
            });
        }

        if (connection === 'open') {
            entry.qr = null;
            entry.status = 'authorized';
            const rawId = sock.user?.id || '';
            entry.phone = rawId.split(':')[0].split('@')[0] || null;
            console.log(`[XoftAPI Engine] Instance ${instanceCode} authorized (${entry.phone})`);
            await notifyLaravel({
                event: 'stateChanged',
                instanceCode,
                status: 'authorized',
                phone: entry.phone,
            });
        }

        if (connection === 'close') {
            const statusCode = (lastDisconnect?.error instanceof Boom)
                ? lastDisconnect.error.output?.statusCode
                : null;
            const loggedOut = statusCode === DisconnectReason.loggedOut;

            entry.qr = null;
            entry.status = 'notAuthorized';
            entry.sock = null;

            await notifyLaravel({
                event: 'stateChanged',
                instanceCode,
                status: 'notAuthorized',
                phone: null,
            });

            if (loggedOut) {
                console.log(`[XoftAPI Engine] Instance ${instanceCode} logged out. Clearing session.`);
                sessions.delete(instanceCode);
                fs.rmSync(sessionPath, { recursive: true, force: true });
            } else {
                console.log(`[XoftAPI Engine] Instance ${instanceCode} disconnected (code ${statusCode}). Reconnecting in 3s...`);
                setTimeout(() => {
                    if (sessions.has(instanceCode)) {
                        startInstance(instanceCode).catch(console.error);
                    }
                }, 3000);
            }
        }
    });

    return getSessionState(instanceCode);
}

app.get('/health', (_req, res) => {
    res.json({ ok: true, activeInstances: sessions.size });
});

app.use('/instances', authMiddleware);

app.get('/instances/:code/status', (req, res) => {
    res.json(getSessionState(req.params.code));
});

app.post('/instances/:code/start', async (req, res) => {
    try {
        const state = await startInstance(req.params.code);
        res.json(state);
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: err.message });
    }
});

app.post('/instances/:code/logout', async (req, res) => {
    const code = req.params.code;
    const entry = sessions.get(code);
    try {
        if (entry?.sock) {
            if (entry.status === 'authorized') {
                await Promise.race([
                    entry.sock.logout(),
                    new Promise((resolve) => setTimeout(resolve, 6000)),
                ]);
            } else {
                entry.sock.end(undefined);
            }
        }
    } catch {
        // Ignore logout socket errors if already closed
    }
    sessions.delete(code);
    const sessionPath = path.join(SESSIONS_DIR, code);
    fs.rmSync(sessionPath, { recursive: true, force: true });
    notifyLaravel({
        event: 'stateChanged',
        instanceCode: code,
        status: 'notAuthorized',
        phone: null,
    }).catch(() => {});
    res.json({ success: true, status: 'notAuthorized' });
});

async function buildWhatsAppPayload({ message, fileUrl, fileBase64, fileName, mimeType }) {
    if (!fileUrl && !fileBase64) {
        return { text: message };
    }

    let buffer;
    let resolvedMime = (mimeType || '').split(';')[0].trim();
    let resolvedName = fileName || '';

    if (fileBase64) {
        buffer = Buffer.from(fileBase64, 'base64');
    } else {
        const res = await fetch(fileUrl, {
            headers: { 'User-Agent': 'XoftAPI-Engine/1.0' },
        });
        if (!res.ok) {
            throw new Error(`Failed to fetch file URL (HTTP ${res.status})`);
        }
        const arrayBuf = await res.arrayBuffer();
        buffer = Buffer.from(arrayBuf);
        if (!resolvedMime) {
            resolvedMime = (res.headers.get('content-type') || '').split(';')[0].trim();
        }
        if (!resolvedName) {
            try {
                const pathname = new URL(fileUrl).pathname;
                resolvedName = path.basename(pathname) || '';
            } catch {
                // Ignore invalid URL basename fallback
            }
        }
    }

    if (!resolvedName) {
        resolvedName = resolvedMime === 'application/pdf' ? 'document.pdf' : 'file';
    }
    if (!resolvedMime) {
        resolvedMime = resolvedName.toLowerCase().endsWith('.pdf')
            ? 'application/pdf'
            : 'application/octet-stream';
    }

    const caption = message ? String(message) : undefined;

    if (resolvedMime.startsWith('image/')) {
        return {
            image: buffer,
            mimetype: resolvedMime,
            caption,
        };
    }

    return {
        document: buffer,
        mimetype: resolvedMime,
        fileName: resolvedName,
        caption,
    };
}

app.post('/instances/:code/send', async (req, res) => {
    const code = req.params.code;
    const entry = sessions.get(code);
    if (!entry || entry.status !== 'authorized' || !entry.sock) {
        return res.status(400).json({ error: 'Instance is not authorized' });
    }

    const { phone, message, fileUrl, fileBase64, fileName, mimeType } = req.body;
    if (!phone || (!message && !fileUrl && !fileBase64)) {
        return res.status(422).json({ error: 'phone and message (or file) are required' });
    }

    try {
        const cleanTarget = phone.includes('@')
            ? phone
            : `${phone.replace(/\D/g, '')}@s.whatsapp.net`;

        const payload = await buildWhatsAppPayload({
            message,
            fileUrl,
            fileBase64,
            fileName,
            mimeType,
        });

        const result = await entry.sock.sendMessage(cleanTarget, payload);
        res.json({
            success: true,
            idMessage: result?.key?.id || null,
            to: cleanTarget,
        });
    } catch (err) {
        console.error(`[XoftAPI Engine] Send failed for ${code}:`, err);
        res.status(500).json({ error: err.message || 'Send failed' });
    }
});

// Restore any previously saved sessions on boot
function restoreExistingSessions() {
    if (!fs.existsSync(SESSIONS_DIR)) return;
    const dirs = fs.readdirSync(SESSIONS_DIR, { withFileTypes: true });
    for (const dir of dirs) {
        if (dir.isDirectory()) {
            console.log(`[XoftAPI Engine] Restoring session: ${dir.name}`);
            startInstance(dir.name).catch(console.error);
        }
    }
}

app.listen(PORT, HOST, () => {
    console.log(`[XoftAPI Engine] Running at http://${HOST}:${PORT}`);
    restoreExistingSessions();
});
