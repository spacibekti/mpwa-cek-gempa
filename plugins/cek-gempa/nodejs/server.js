'use strict';

/**
 * Cek Gempa BMKG – Node.js Plugin Server
 *
 * Responsibilities:
 *  - Poll BMKG TEWS XML feed periodically per device
 *  - Detect new earthquakes by comparing signatures
 *  - Send WhatsApp notifications to all active targets for the device
 *  - Support per-device poll interval (20–600s) and auto_send flag
 *
 * Integration points (MPWA):
 *  - wa.sock[token]              — Baileys socket for a device
 *  - wa.connectWaBeforeSend(tok) — ensure socket is ready
 *  - fetchGroups(tok)            — list WhatsApp groups (used in route.js)
 *
 * Environment variables used:
 *  - DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
 *  - NODE_URL (self URL for healthcheck, default http://localhost:6001)
 */

const axios   = require('axios');
const xml2js  = require('xml2js');
const mysql   = require('mysql2/promise');

// ─── DB helper ────────────────────────────────────────────────────────────────

let dbPool = null;

function getPool() {
    if (!dbPool) {
        dbPool = mysql.createPool({
            host:     process.env.DB_HOST     || '127.0.0.1',
            port:     parseInt(process.env.DB_PORT || '3306'),
            database: process.env.DB_DATABASE || 'mpwa',
            user:     process.env.DB_USERNAME || 'root',
            password: process.env.DB_PASSWORD || '',
            waitForConnections: true,
            connectionLimit:    5,
        });
    }
    return dbPool;
}

async function query(sql, params = []) {
    const [rows] = await getPool().execute(sql, params);
    return rows;
}

// ─── BMKG fetch ───────────────────────────────────────────────────────────────

const FEED_URL      = 'https://data.bmkg.go.id/DataMKG/TEWS/autogempa.xml';
const SHAKEMAP_BASE = 'https://data.bmkg.go.id/DataMKG/TEWS/';

async function fetchLatestGempa() {
    const res = await axios.get(FEED_URL, { timeout: 10000 });
    const parsed = await xml2js.parseStringPromise(res.data, {
        explicitArray: false,
        trim:          true,
    });

    const gempa = parsed && parsed.Infogempa && parsed.Infogempa.gempa;
    if (!gempa) return null;

    const tanggal  = gempa.Tanggal  || '';
    const jam      = gempa.Jam      || '';
    const mag      = gempa.Magnitude || '';
    const kedalaman= gempa.Kedalaman || '';
    const lintang  = gempa.Lintang  || '';
    const bujur    = gempa.Bujur    || '';
    const wilayah  = gempa.Wilayah  || '';
    const potensi  = gempa.Potensi  || '';
    const dirasakan= gempa.Dirasakan|| '';
    const shakemap = gempa.Shakemap || '';

    const signature = require('crypto')
        .createHash('md5')
        .update(tanggal + jam + mag + lintang + bujur)
        .digest('hex');

    const mapsUrl = lintang && bujur
        ? `https://maps.google.com/?q=${encodeURIComponent(lintang + ',' + bujur)}`
        : '';

    const shakemapUrl = shakemap ? SHAKEMAP_BASE + shakemap : null;

    return {
        tanggal, jam,
        datetime:  tanggal + ' ' + jam,
        magnitude: mag,
        kedalaman,
        lintang, bujur,
        wilayah,
        potensi,
        dirasakan,
        shakemap:  shakemapUrl,
        maps_url:  mapsUrl,
        signature,
    };
}

// ─── Message formatter ────────────────────────────────────────────────────────

function formatMessage(d) {
    const lines = [
        '🌍 *INFO GEMPA TERKINI - BMKG*',
        '',
        `📅 Waktu    : ${d.datetime}`,
        `📊 Magnitudo: ${d.magnitude} SR`,
        `🔽 Kedalaman: ${d.kedalaman}`,
        `📍 Wilayah  : ${d.wilayah}`,
    ];
    if (d.potensi)  lines.push(`⚠️ Potensi  : ${d.potensi}`);
    if (d.dirasakan)lines.push(`🤲 Dirasakan: ${d.dirasakan}`);
    if (d.maps_url) lines.push(`🗺️ Maps     : ${d.maps_url}`);
    return lines.join('\n');
}

// ─── Send to targets ──────────────────────────────────────────────────────────

async function sendToTargets(wa, deviceId, gempa) {
    const targets = await query(
        `SELECT target, type FROM cek_gempa_targets
         WHERE device_id = ? AND status = 'active'`,
        [deviceId]
    );

    if (!targets.length) return;

    let socket = wa.sock[deviceId];
    if (!socket) {
        try {
            await wa.connectWaBeforeSend(deviceId);
            socket = wa.sock[deviceId];
        } catch (err) {
            console.error(`[cek-gempa] Cannot connect socket for device ${deviceId}:`, err.message);
            return;
        }
    }

    if (!socket) {
        console.warn(`[cek-gempa] Socket still unavailable for ${deviceId}`);
        return;
    }

    const text = formatMessage(gempa);

    for (const row of targets) {
        // Normalise JID
        let jid = row.target;
        if (row.type === 'personal') {
            // Ensure format: 628xxx@s.whatsapp.net
            jid = jid.replace(/^0/, '62').replace(/^\+/, '');
            if (!jid.includes('@')) {
                jid = jid + '@s.whatsapp.net';
            }
        }

        try {
            if (gempa.shakemap) {
                await socket.sendMessage(jid, {
                    image:   { url: gempa.shakemap },
                    caption: text,
                });
            } else {
                await socket.sendMessage(jid, { text });
            }
            console.log(`[cek-gempa] Sent to ${jid} on device ${deviceId}`);
        } catch (err) {
            console.error(`[cek-gempa] Failed to send to ${jid}:`, err.message);
        }
    }
}

// ─── Per-device polling loop ──────────────────────────────────────────────────

const deviceTimers = new Map(); // deviceId → { timer, interval }

async function pollDevice(wa, deviceId) {
    try {
        const state = await query(
            `SELECT auto_send, last_signature, poll_interval
             FROM cek_gempa_states WHERE device_id = ?`,
            [deviceId]
        );

        if (!state.length || !state[0].auto_send) return;

        const { last_signature, poll_interval } = state[0];

        const gempa = await fetchLatestGempa();
        if (!gempa) return;

        if (gempa.signature === last_signature) return; // no new earthquake

        // New earthquake detected – send & update state
        await sendToTargets(wa, deviceId, gempa);

        await query(
            `UPDATE cek_gempa_states
             SET last_signature = ?, last_sent_at = NOW()
             WHERE device_id = ?`,
            [gempa.signature, deviceId]
        );

        console.log(`[cek-gempa] New earthquake sent for device ${deviceId}: M${gempa.magnitude} ${gempa.wilayah}`);
    } catch (err) {
        console.error(`[cek-gempa] Poll error for device ${deviceId}:`, err.message);
    }
}

function scheduleDevice(wa, deviceId, intervalSec) {
    const existing = deviceTimers.get(deviceId);
    if (existing) clearInterval(existing.timer);

    // Values are validated (20–600) by the Laravel controller before DB write.
    // If somehow an out-of-range value arrives here, log and skip rather than
    // silently clamping it (which could mask a configuration error).
    if (intervalSec < 20 || intervalSec > 600) {
        console.warn(`[cek-gempa] Invalid poll_interval ${intervalSec}s for device ${deviceId}. Must be 20–600. Skipping.`);
        return;
    }

    const ms    = intervalSec * 1000;
    const timer = setInterval(() => pollDevice(wa, deviceId), ms);
    deviceTimers.set(deviceId, { timer, interval: intervalSec });
    console.log(`[cek-gempa] Scheduled polling every ${intervalSec}s for device ${deviceId}`);
}

// ─── Bootstrap ───────────────────────────────────────────────────────────────

/**
 * Called by MPWA plugin loader.
 * @param {object} wa  — whatsapp module (wa.sock, wa.connectWaBeforeSend)
 * @param {object} app — Express app (optional, for extra routes)
 */
async function init(wa, app) {
    console.log('[cek-gempa] Plugin initialising…');

    // Load all devices that have a state row
    let states = [];
    try {
        states = await query(
            `SELECT device_id, poll_interval FROM cek_gempa_states WHERE auto_send = 1`
        );
    } catch (err) {
        console.error('[cek-gempa] Failed to load states from DB:', err.message);
        return;
    }

    for (const s of states) {
        scheduleDevice(wa, s.device_id, s.poll_interval || 60);
    }

    // Re-check for new/updated devices every 5 minutes
    setInterval(async () => {
        try {
            const fresh = await query(
                `SELECT device_id, poll_interval FROM cek_gempa_states WHERE auto_send = 1`
            );

            const activeIds = new Set(fresh.map(r => r.device_id));

            // Remove devices that turned off auto_send
            for (const [id, { timer }] of deviceTimers) {
                if (!activeIds.has(id)) {
                    clearInterval(timer);
                    deviceTimers.delete(id);
                    console.log(`[cek-gempa] Stopped polling for device ${id}`);
                }
            }

            // Add or reschedule changed devices
            for (const s of fresh) {
                const existing = deviceTimers.get(s.device_id);
                if (!existing || existing.interval !== s.poll_interval) {
                    scheduleDevice(wa, s.device_id, s.poll_interval || 60);
                }
            }
        } catch (err) {
            console.error('[cek-gempa] Refresh loop error:', err.message);
        }
    }, 5 * 60 * 1000);

    console.log('[cek-gempa] Plugin ready.');
}

module.exports = { init };
