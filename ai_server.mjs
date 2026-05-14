/**
 * Stockora AI Local Server — port 3001
 * Reads credentials from ~/.genspark_llm.yaml (resolves ${ENV_VAR})
 * PHP ai_chat.php → POST localhost:3001/stream → OpenAI SSE → response
 */
import http from 'http';
import fs   from 'fs';
import path from 'path';
import os   from 'os';
import yaml from 'js-yaml';
import OpenAI from 'openai';

// ── Load credentials ────────────────────────────────────────
function loadConfig() {
  const cfgPath = path.join(os.homedir(), '.genspark_llm.yaml');
  let apiKey  = process.env.OPENAI_API_KEY  || '';
  let baseURL = process.env.OPENAI_BASE_URL || 'https://www.genspark.ai/api/llm_proxy/v1';

  if (fs.existsSync(cfgPath)) {
    try {
      const raw      = fs.readFileSync(cfgPath, 'utf8');
      const resolved = raw.replace(/\$\{([^}]+)\}/g, (_, k) => process.env[k] || '');
      const cfg      = yaml.load(resolved);
      if (cfg?.openai?.api_key)  apiKey  = cfg.openai.api_key;
      if (cfg?.openai?.base_url) baseURL = cfg.openai.base_url;
    } catch(e) {
      console.warn('YAML load error:', e.message);
    }
  }
  return { apiKey, baseURL };
}

const { apiKey, baseURL } = loadConfig();
console.log(`AI Server starting — key: ${apiKey.substring(0,8)}... base: ${baseURL}`);

const client = new OpenAI({ apiKey, baseURL });

// ── HTTP Server ─────────────────────────────────────────────
const server = http.createServer(async (req, res) => {
  // CORS
  res.setHeader('Access-Control-Allow-Origin',  '*');
  res.setHeader('Access-Control-Allow-Methods', 'POST, OPTIONS');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type');

  if (req.method === 'OPTIONS') { res.writeHead(200); res.end(); return; }
  if (req.method !== 'POST')   { res.writeHead(405); res.end('Method Not Allowed'); return; }

  // Read body
  let body = '';
  req.on('data', chunk => body += chunk);
  req.on('end', async () => {

    let input;
    try { input = JSON.parse(body); }
    catch(e) {
      res.writeHead(400, { 'Content-Type': 'application/json' });
      res.end(JSON.stringify({ error: 'Invalid JSON' }));
      return;
    }

    // SSE headers
    res.writeHead(200, {
      'Content-Type':      'text/event-stream',
      'Cache-Control':     'no-cache',
      'X-Accel-Buffering': 'no',
      'Connection':        'keep-alive',
    });

    try {
      const stream = await client.chat.completions.create({
        model:       input.model       || 'gpt-5-mini',
        messages:    input.messages    || [],
        stream:      true,
        max_tokens:  input.max_tokens  || 1200,
        temperature: input.temperature || 0.7,
      });

      for await (const chunk of stream) {
        const content = chunk.choices?.[0]?.delta?.content;
        if (content != null) {
          res.write('data: ' + JSON.stringify({ content }) + '\n\n');
        }
      }
      res.write('data: [DONE]\n\n');

    } catch(e) {
      const msg = e?.message || String(e);
      console.error('OpenAI error:', msg);
      res.write('data: ' + JSON.stringify({ error: msg }) + '\n\n');
      res.write('data: [DONE]\n\n');
    }

    res.end();
  });
});

server.listen(3001, '127.0.0.1', () => {
  console.log('Stockora AI server listening on 127.0.0.1:3001');
});
