<template>
    <div class="p-6 max-w-3xl space-y-6">
        <!-- Detection Rules -->
        <div class="card p-5">
            <h3 class="font-semibold text-gray-900 text-sm mb-4">Detection Rules</h3>
            <div class="space-y-4">
                <div v-for="rule in rules" :key="rule.key" class="flex items-center justify-between py-3 border-b border-gray-50 last:border-0">
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ rule.label }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ rule.description }}</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <input v-if="rule.hasThreshold" v-model="settings[rule.key + '_threshold']"
                            type="number" class="input w-20 text-center text-sm" :min="1" />
                        <button @click="settings[rule.key] = !settings[rule.key]"
                            :class="settings[rule.key] ? 'bg-[#1a2b5e]' : 'bg-gray-200'"
                            class="relative inline-flex h-5 w-9 rounded-full transition-colors duration-200">
                            <span :class="settings[rule.key] ? 'translate-x-4' : 'translate-x-0.5'"
                                class="inline-block h-4 w-4 mt-0.5 rounded-full bg-white shadow transition-transform duration-200"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notification Settings -->
        <div class="card p-5">
            <h3 class="font-semibold text-gray-900 text-sm mb-4">Notification Settings</h3>
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <input v-model="settings.notify_email" type="email" class="input flex-1" placeholder="Alert email address" />
                    <button @click="settings.email_enabled = !settings.email_enabled"
                        :class="settings.email_enabled ? 'bg-[#1a2b5e]' : 'bg-gray-200'"
                        class="relative inline-flex h-5 w-9 rounded-full flex-shrink-0 transition-colors">
                        <span :class="settings.email_enabled ? 'translate-x-4' : 'translate-x-0.5'"
                            class="inline-block h-4 w-4 mt-0.5 rounded-full bg-white shadow transition-transform"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- API Token -->
        <div class="card p-5">
            <h3 class="font-semibold text-gray-900 text-sm mb-1">Ingest API Token</h3>
            <p class="text-xs text-gray-400 mb-3">Use this token when sending events from enterprise systems.</p>
            <div class="flex gap-2">
                <input :value="apiToken" readonly class="input flex-1 font-mono text-xs bg-gray-50" />
                <button @click="copyToken" class="btn-secondary flex-shrink-0 text-xs">
                    {{ copied ? '✓ Copied' : 'Copy' }}
                </button>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <button class="btn-secondary">Reset Defaults</button>
            <button @click="saveSettings" class="btn-primary">Save Settings</button>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';

const settings = ref({
    brute_force_detection: true,
    brute_force_detection_threshold: 5,
    geo_anomaly_detection: true,
    ip_blacklist_check: true,
    account_lockout_alert: true,
    account_lockout_alert_threshold: 3,
    unusual_hours_detection: false,
    notify_email: '',
    email_enabled: false,
});

const rules = [
    { key: 'brute_force_detection', label: 'Brute Force Detection', description: 'Alert when failed login attempts exceed threshold', hasThreshold: true },
    { key: 'geo_anomaly_detection', label: 'Geographic Anomaly Detection', description: 'Alert on logins from unusual locations', hasThreshold: false },
    { key: 'ip_blacklist_check', label: 'IP Blacklist Checking', description: 'Automatically flag events from known malicious IPs', hasThreshold: false },
    { key: 'account_lockout_alert', label: 'Account Lockout Alerting', description: 'Alert when accounts are locked out repeatedly', hasThreshold: true },
    { key: 'unusual_hours_detection', label: 'Off-Hours Login Detection', description: 'Alert on logins outside normal business hours', hasThreshold: false },
];

const apiToken = ref('cgd_' + Math.random().toString(36).substr(2, 32));
const copied = ref(false);

function copyToken() {
    navigator.clipboard.writeText(apiToken.value);
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
}

function saveSettings() {
    alert('Settings saved successfully!');
}
</script>
