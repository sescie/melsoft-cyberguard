<template>
    <div class="p-6 max-w-4xl space-y-6">
        <div class="card p-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-xl bg-[#1a2b5e] flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-display text-xl font-bold text-gray-900">Event Ingest API</h2>
                    <p class="text-sm text-gray-400">Per-system authenticated event ingestion</p>
                </div>
            </div>
            <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Base URL</p>
                <code class="font-mono text-sm text-[#1a2b5e]">{{ baseUrl }}/api</code>
            </div>
        </div>

        <!-- How it works -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-900 mb-4">How Authentication Works</h3>
            <div class="space-y-3">
                <div v-for="(step, i) in authSteps" :key="i" class="flex items-start gap-3">
                    <div class="w-6 h-6 rounded-full bg-[#1a2b5e] text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">{{ i+1 }}</div>
                    <p class="text-sm text-gray-600">{{ step }}</p>
                </div>
            </div>
            <div class="mt-4 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-800">
                <strong>Important:</strong> Each enterprise system has its own unique secret key. Events are automatically associated with the registered system. Unregistered systems cannot send events.
            </div>
        </div>

        <!-- Authentication -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Authentication Header</h3>
            <pre class="bg-gray-900 text-gray-100 rounded-xl p-4 text-xs font-mono overflow-x-auto">Authorization: Bearer cgk_xxxxxxxxxxxx_xxxxxxxxxxxxxxxxxxxx
Content-Type: application/json</pre>
            <p class="text-xs text-gray-400 mt-2">Get your secret key from <router-link to="/systems" class="text-[#1a2b5e] underline">Systems Management</router-link> when registering a system.</p>
        </div>

        <!-- Ingest Endpoint -->
        <div class="card p-6">
            <div class="flex items-center gap-3 mb-4">
                <span class="badge bg-emerald-100 text-emerald-700 border-emerald-200 font-mono font-bold">POST</span>
                <code class="font-mono text-sm text-gray-900">/api/ingest/event</code>
            </div>
            <p class="text-sm text-gray-500 mb-4">Send a security event. The system is identified from your secret key — no need to specify <code class="font-mono text-xs bg-gray-100 px-1 rounded">source_system</code>.</p>

            <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Request Body</h4>
            <pre class="bg-gray-900 text-green-400 rounded-xl p-4 text-xs font-mono overflow-x-auto mb-4">{{ examplePayload }}</pre>

            <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Parameters</h4>
            <div class="table-wrapper mb-4">
                <table class="data-table text-xs">
                    <thead><tr><th>Field</th><th>Type</th><th>Required</th><th>Description</th></tr></thead>
                    <tbody>
                        <tr v-for="p in params" :key="p.name">
                            <td><code class="font-mono text-[#1a2b5e]">{{ p.name }}</code></td>
                            <td><code class="font-mono text-gray-500">{{ p.type }}</code></td>
                            <td><span :class="p.required ? 'badge-danger' : 'badge-neutral'" class="badge text-[10px]">{{ p.required ? 'Required' : 'Optional' }}</span></td>
                            <td class="text-gray-500">{{ p.desc }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Success Response</h4>
            <pre class="bg-gray-900 text-blue-300 rounded-xl p-4 text-xs font-mono overflow-x-auto">{{ successResponse }}</pre>
        </div>

        <!-- Error Responses -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Error Responses</h3>
            <div class="space-y-3">
                <div v-for="err in errorResponses" :key="err.code" class="flex items-start gap-3 p-3 rounded-lg bg-gray-50 border border-gray-100">
                    <span class="badge font-mono font-bold flex-shrink-0 mt-0.5" :class="err.code >= 500 ? 'badge-danger' : err.code >= 400 ? 'badge-warning' : 'badge-success'">{{ err.code }}</span>
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ err.title }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ err.desc }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Event Types -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Supported Event Types</h3>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                <div v-for="t in eventTypes" :key="t.value" class="bg-gray-50 rounded-lg p-3 border border-gray-100">
                    <code class="font-mono text-xs text-[#1a2b5e] block mb-1">{{ t.value }}</code>
                    <span class="text-[10px] text-gray-400">{{ t.label }}</span>
                </div>
            </div>
        </div>

        <!-- cURL Example -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-900 mb-3">cURL Example</h3>
            <pre class="bg-gray-900 text-green-400 rounded-xl p-4 text-xs font-mono overflow-x-auto">{{ curlExample }}</pre>
        </div>

        <!-- PHP Example -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-900 mb-3">PHP / Laravel Example</h3>
            <pre class="bg-gray-900 text-blue-300 rounded-xl p-4 text-xs font-mono overflow-x-auto">{{ phpExample }}</pre>
        </div>

        <!-- Python Example -->
        <div class="card p-6">
            <h3 class="font-semibold text-gray-900 mb-3">Python Example</h3>
            <pre class="bg-gray-900 text-yellow-300 rounded-xl p-4 text-xs font-mono overflow-x-auto">{{ pythonExample }}</pre>
        </div>
    </div>
</template>

<script setup>
const baseUrl = window.location.origin;

const authSteps = [
    'Register your enterprise system in CyberGuard (Systems → Register System).',
    'Copy the generated secret key — it is shown only once at registration.',
    'Include the key as a Bearer token in every API request.',
    'CyberGuard validates the key, looks up your system, checks its status and optional IP allowlist, then accepts or rejects the event.',
    'All events are automatically tagged to your registered system with full audit trail.',
];

const examplePayload = `{
  "event_type": "failed_login",
  "ip_address": "203.0.113.45",
  "username": "john.doe",
  "location": "Harare, ZW",
  "user_agent": "Mozilla/5.0...",
  "metadata": {
    "attempt_number": 3,
    "endpoint": "/admin/login"
  }
}`;

const successResponse = `{
  "success": true,
  "event_id": 142,
  "system": "HR Portal",
  "is_suspicious": true,
  "alert_triggered": true
}`;

const curlExample = `curl -X POST ${baseUrl}/api/ingest/event \\
  -H "Authorization: Bearer cgk_xxxxxxxxxxxx_xxxxxxxxxxxxxxxxxxxx" \\
  -H "Content-Type: application/json" \\
  -d '{
    "event_type": "failed_login",
    "ip_address": "203.0.113.45",
    "username": "john.doe",
    "location": "Harare, ZW"
  }'`;

const phpExample = `use Illuminate\\Support\\Facades\\Http;

// Store your system key in .env as CYBERGUARD_KEY
Http::withToken(config('services.cyberguard.key'))
    ->post('${baseUrl}/api/ingest/event', [
        'event_type' => 'failed_login',
        'ip_address' => $request->ip(),
        'username'   => $user->email,
        'location'   => $geoIp->city . ', ' . $geoIp->country,
        'metadata'   => ['attempts' => $attempts],
    ]);`;

const pythonExample = `import requests

CYBERGUARD_URL = "${baseUrl}/api/ingest/event"
SECRET_KEY = "cgk_xxxxxxxxxxxx_xxxxxxxxxxxxxxxxxxxx"

def send_event(event_type, ip_address, username=None, metadata=None):
    response = requests.post(
        CYBERGUARD_URL,
        headers={"Authorization": f"Bearer {SECRET_KEY}"},
        json={
            "event_type": event_type,
            "ip_address": ip_address,
            "username": username,
            "metadata": metadata or {},
        }
    )
    return response.json()

# Example usage
send_event("failed_login", "203.0.113.45", username="john.doe")`;

const params = [
    { name: 'event_type',  type: 'string', required: true,  desc: 'Type of security event (see Event Types below)' },
    { name: 'ip_address',  type: 'string', required: true,  desc: 'Source IP address of the event' },
    { name: 'username',    type: 'string', required: false, desc: 'Username involved in the event' },
    { name: 'location',    type: 'string', required: false, desc: 'Geographic location (e.g. "Harare, ZW")' },
    { name: 'user_agent',  type: 'string', required: false, desc: 'Browser/client user agent string' },
    { name: 'metadata',    type: 'object', required: false, desc: 'Any additional key-value data to attach' },
];

const eventTypes = [
    { value: 'failed_login',        label: 'Failed authentication attempt' },
    { value: 'successful_login',    label: 'Successful authentication' },
    { value: 'unauthorized_access', label: 'Access denied to a resource' },
    { value: 'password_reset',      label: 'Password reset triggered' },
    { value: 'account_lockout',     label: 'Account locked after failures' },
    { value: 'suspicious_activity', label: 'Other flagged behavior' },
];

const errorResponses = [
    { code: 401, title: 'Unauthorized — Missing or invalid secret key', desc: 'No Authorization header, or the key does not match any registered system.' },
    { code: 403, title: 'Forbidden — System suspended or inactive', desc: 'Your system exists but has been suspended or deactivated by an admin.' },
    { code: 403, title: 'Forbidden — IP not in allowlist', desc: 'Your system has an IP allowlist and this request came from a non-allowed address.' },
    { code: 422, title: 'Validation error', desc: 'One or more required fields are missing or invalid (see errors object in response).' },
];
</script>
