// Signs in to the library's Constant Contact account once and saves a
// refresh token for scripts/palefire_newsletter_pull.php.
//
//   node build/newsletter-authorize.js <client id> [token file]
//
// Before the first run, in Constant Contact's developer portal
// (app.constantcontact.com/pages/dma/portal), create an application that
// uses PKCE (no client secret; either refresh token type works), and add
// http://localhost:8765/callback as its redirect URI. Pass that
// application's API key as <client id>.
//
// The script opens a sign-in link and waits on localhost:8765. Sign in with
// an account that can see campaign reports and allow access; the token is
// written to the token file (default ~/.palefire/newsletter-token.json),
// readable only by you. Copy it to the server, outside the web root and the
// repo, then delete it here: the server's nightly pull may replace the token
// in its copy, and then this one stops working.
//
// Scopes: campaign_data (reports) and contact_data (list sizes), plus
// offline_access for the refresh token. Nothing is sent anywhere but
// Constant Contact.
'use strict';

const crypto = require('crypto');
const fs = require('fs');
const http = require('http');
const os = require('os');
const path = require('path');

const AUTHORIZE = 'https://authz.constantcontact.com/oauth2/default/v1/authorize';
const TOKEN = 'https://authz.constantcontact.com/oauth2/default/v1/token';
const PORT = 8765;
const REDIRECT = `http://localhost:${PORT}/callback`;

const clientId = (process.argv[2] || '').trim();
const out = path.resolve(process.argv[3] || path.join(os.homedir(), '.palefire', 'newsletter-token.json'));
if (!/^[\w-]{8,}$/.test(clientId)) {
  console.error('Usage: node build/newsletter-authorize.js <client id> [token file]');
  process.exit(1);
}

const b64url = (buf) => buf.toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const verifier = b64url(crypto.randomBytes(48));
const challenge = b64url(crypto.createHash('sha256').update(verifier).digest());
const state = b64url(crypto.randomBytes(16));

const url = AUTHORIZE + '?' + new URLSearchParams({
  client_id: clientId,
  redirect_uri: REDIRECT,
  response_type: 'code',
  scope: 'campaign_data contact_data offline_access',
  state,
  code_challenge: challenge,
  code_challenge_method: 'S256',
});

const reply = (res, status, text) => {
  res.writeHead(status, { 'Content-Type': 'text/plain; charset=utf-8' });
  res.end(text);
};

const server = http.createServer(async (req, res) => {
  const here = new URL(req.url, REDIRECT);
  if (here.pathname !== '/callback') {
    reply(res, 404, 'Not found');
    return;
  }
  if (here.searchParams.get('state') !== state) {
    reply(res, 400, 'This sign-in did not come from this run. Close the tab and start again.');
    return;
  }
  const code = here.searchParams.get('code');
  if (!code) {
    reply(res, 400, 'Constant Contact sent no code: ' + (here.searchParams.get('error_description') || here.searchParams.get('error') || 'no reason given'));
    server.close();
    process.exitCode = 1;
    return;
  }
  try {
    const response = await fetch(TOKEN, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({
        client_id: clientId,
        redirect_uri: REDIRECT,
        code,
        code_verifier: verifier,
        grant_type: 'authorization_code',
      }),
    });
    const json = await response.json();
    if (!response.ok || !json.refresh_token) {
      throw new Error(json.error_description || json.error || `HTTP ${response.status}, no refresh token (was offline_access allowed?)`);
    }
    fs.mkdirSync(path.dirname(out), { recursive: true });
    fs.writeFileSync(out, JSON.stringify({ client_id: clientId, refresh_token: json.refresh_token, created: new Date().toISOString() }, null, 2) + '\n', { mode: 0o600 });
    reply(res, 200, 'Done. You can close this tab.');
    console.log(`Saved ${out}`);
    console.log('Copy it to the server, then delete it here.');
  }
  catch (e) {
    reply(res, 500, 'The token exchange failed: ' + e.message);
    console.error('Token exchange failed: ' + e.message);
    process.exitCode = 1;
  }
  server.close();
});

server.listen(PORT, '127.0.0.1', () => {
  console.log('Open this link, sign in to Constant Contact and allow access:\n');
  console.log(url + '\n');
  console.log(`Waiting on ${REDIRECT} ...`);
});
