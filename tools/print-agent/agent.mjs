import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

const execFileAsync = promisify(execFile);

const SERVER_URL = (process.env.SERVER_URL || 'http://127.0.0.1:8000').replace(/\/+$/, '');
const AGENT_TOKEN = process.env.AGENT_TOKEN || '';
const PRINTER_NAME = process.env.PRINTER_NAME || 'HID FARGO HDP6600';
const POLL_MS = Number(process.env.POLL_MS || 3000);
const PRINT_CMD = process.env.PRINT_CMD || 'SumatraPDF.exe';
const DRY_RUN = process.argv.includes('--dry-run');
const DRY_RUN_DIR = process.env.DRY_RUN_DIR || path.join(process.cwd(), 'dry-run-output');

if (!AGENT_TOKEN) {
    console.error('[print-agent] Missing AGENT_TOKEN environment variable.');
    process.exit(1);
}

const headers = {
    Authorization: `Bearer ${AGENT_TOKEN}`,
    Accept: 'application/json',
};

async function pollOnce() {
    const res = await fetch(`${SERVER_URL}/api/print-agent/jobs/next`, { headers });
    if (!res.ok) {
        console.error(`[print-agent] Poll failed with HTTP ${res.status}`);
        return;
    }

    const { job } = await res.json();
    if (!job) {
        return;
    }

    const tmpFile = path.join(os.tmpdir(), `cvsu-card-${job.id}.pdf`);
    try {
        const fileRes = await fetch(`${SERVER_URL}/api/print-agent/jobs/${job.id}/file`, { headers });
        if (!fileRes.ok) {
            throw new Error(`File download failed: HTTP ${fileRes.status}`);
        }
        const buf = Buffer.from(await fileRes.arrayBuffer());
        fs.writeFileSync(tmpFile, buf);

        if (DRY_RUN) {
            fs.mkdirSync(DRY_RUN_DIR, { recursive: true });
            fs.copyFileSync(tmpFile, path.join(DRY_RUN_DIR, `card-job-${job.id}.pdf`));
            console.log(`[print-agent] DRY-RUN saved job #${job.id}`);
        } else {
            await execFileAsync(PRINT_CMD, ['-print-to', job.printer_name || PRINTER_NAME, '-silent', tmpFile]);
            console.log(`[print-agent] Printed job #${job.id} to ${job.printer_name || PRINTER_NAME}`);
        }

        await reportResult(job.id, 'printed', null);
    } catch (err) {
        console.error(`[print-agent] Job #${job.id} failed:`, err.message);
        await reportResult(job.id, 'failed', err.message);
    } finally {
        if (fs.existsSync(tmpFile)) {
            fs.unlinkSync(tmpFile);
        }
    }
}

async function reportResult(jobId, status, error) {
    await fetch(`${SERVER_URL}/api/print-agent/jobs/${jobId}/result`, {
        method: 'POST',
        headers: { ...headers, 'Content-Type': 'application/json' },
        body: JSON.stringify({ status, error }),
    });
}

console.log(`[print-agent] Started (${DRY_RUN ? 'DRY-RUN' : 'LIVE'}) polling ${SERVER_URL} every ${POLL_MS}ms`);
setInterval(() => {
    pollOnce().catch((err) => console.error('[print-agent] Error:', err.message));
}, POLL_MS);
