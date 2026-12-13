import { createRealtime, rawSql } from '@neon/realtime/server';

const chunks = [];
for await (const chunk of process.stdin) {
    chunks.push(chunk);
}

const { sql, params = [] } = JSON.parse(Buffer.concat(chunks).toString('utf8'));
const clockOffsetMs = Number(process.env.NEON_REALTIME_CLOCK_OFFSET_MS || 0);
const originalNow = Date.now;
let sealed;

if (Number.isFinite(clockOffsetMs) && clockOffsetMs !== 0) {
    Date.now = () => originalNow() + clockOffsetMs;
}

try {
    const realtime = createRealtime({
        secret: process.env.NEON_REALTIME_SECRET,
        db: process.env.NEON_REALTIME_DB || 'neondb',
        debugMode: process.env.APP_DEBUG === 'true',
    });
    sealed = await realtime.seal({ query: rawSql(sql, params) });
} finally {
    Date.now = originalNow;
}

process.stdout.write(JSON.stringify(sealed));
