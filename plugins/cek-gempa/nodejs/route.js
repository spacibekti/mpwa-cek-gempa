'use strict';

/**
 * Cek Gempa BMKG – Node.js Plugin Routes
 *
 * Exposes:
 *  GET /plugin/cek-gempa/ping    — health check
 *  GET /plugin/cek-gempa/groups  — list WA groups for a device
 *
 * These routes are consumed by the Laravel proxy controller.
 * The router is an Express Router instance injected by MPWA.
 */

const router = require('express').Router();

/**
 * GET /plugin/cek-gempa/ping
 */
router.get('/ping', (req, res) => {
    res.json({ error: false, message: 'cek-gempa plugin is running', ts: Date.now() });
});

/**
 * GET /plugin/cek-gempa/groups
 *
 * Query params:
 *   device  — device_id / WA token
 *
 * Returns:
 *   { error: false, data: [ { id, name } ] }
 */
router.get('/groups', async (req, res) => {
    const device = req.query.device;

    if (!device) {
        return res.status(400).json({ error: true, message: 'device param required' });
    }

    // wa is injected into app.locals by MPWA bootstrap
    const wa = req.app.locals.wa;

    if (!wa) {
        return res.status(500).json({ error: true, message: 'WA module not available' });
    }

    try {
        // Ensure socket is connected before fetching groups
        let socket = wa.sock && wa.sock[device];
        if (!socket) {
            await wa.connectWaBeforeSend(device);
            socket = wa.sock && wa.sock[device];
        }

        if (!socket) {
            return res.status(503).json({
                error: true,
                message: 'Device socket not available. Please ensure the device is connected.',
            });
        }

        // Use the MPWA helper to list groups
        const rawGroups = await wa.fetchGroups(device);

        // Normalise to { id, name } array
        const groups = (rawGroups || []).map(g => ({
            id:   g.id   || g.jid || '',
            name: g.name || g.subject || g.id || '',
        }));

        return res.json({ error: false, data: groups });
    } catch (err) {
        console.error('[cek-gempa/route] groups error:', err.message);
        return res.status(500).json({ error: true, message: err.message });
    }
});

module.exports = router;
