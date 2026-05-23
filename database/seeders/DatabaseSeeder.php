<?php

namespace Database\Seeders;

use App\Models\EnterpriseSystem;
use App\Models\User;
use App\Models\SecurityEvent;
use App\Models\SecurityAlert;
use App\Models\IpAddress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@melsoft.com'], [
            'name'     => 'Admin User',
            'email'    => 'admin@melsoft.com',
            'password' => Hash::make('password'),
        ]);

        $systems = $this->seedEnterpriseSystems();
        $this->seedSecurityEvents($systems);
        $this->seedAlerts($systems);
        $this->seedIpAddresses();
    }

    private function seedEnterpriseSystems(): array
    {
        $defs = [
            ['name' => 'HR Portal',        'env' => 'production',  'email' => 'it@company.com',      'desc' => 'Human Resources management portal'],
            ['name' => 'ERP System',        'env' => 'production',  'email' => 'erp@company.com',     'desc' => 'Enterprise Resource Planning system'],
            ['name' => 'CRM Platform',      'env' => 'production',  'email' => 'crm@company.com',     'desc' => 'Customer Relationship Management platform'],
            ['name' => 'Finance App',       'env' => 'production',  'email' => 'finance@company.com', 'desc' => 'Financial management and accounting'],
            ['name' => 'IT Dashboard',      'env' => 'staging',     'email' => 'it@company.com',      'desc' => 'Internal IT operations dashboard'],
            ['name' => 'Dev API Gateway',   'env' => 'development', 'email' => 'dev@company.com',     'desc' => 'Developer API gateway — staging environment'],
        ];

        $systems = [];
        foreach ($defs as $def) {
            $slug = Str::slug($def['name']) . '-' . Str::random(4);
            $systems[] = EnterpriseSystem::firstOrCreate(
                ['name' => $def['name']],
                [
                    'slug'          => $slug,
                    'description'   => $def['desc'],
                    'contact_email' => $def['email'],
                    'environment'   => $def['env'],
                    'secret_key'    => EnterpriseSystem::generateSecretKey(),
                    'status'        => 'active',
                    'event_count'   => 0,
                    'alert_count'   => 0,
                ]
            );
        }

        // Suspend one for demo
        $systems[5]->update(['status' => 'suspended']);

        return $systems;
    }

    private function seedSecurityEvents(array $systems): void
    {
        $eventTypes = [
            'failed_login','failed_login','failed_login',
            'successful_login','successful_login',
            'unauthorized_access',
            'password_reset',
            'account_lockout',
            'suspicious_activity',
        ];

        $ips = ['203.0.113.45','198.51.100.22','192.0.2.100','10.0.0.55','172.16.0.10','185.220.101.55','45.33.32.156','91.108.4.100'];
        $users = ['john.doe','jane.smith','admin','bob.wilson','alice.jones','charlie.brown','dave.miller',null];
        $locations = ['Harare, ZW','London, UK','Johannesburg, ZA','Singapore, SG','Unknown',null];

        foreach ($systems as $system) {
            if ($system->status === 'suspended') continue;
            $count = rand(15, 40);
            for ($i = 0; $i < $count; $i++) {
                $type = $eventTypes[array_rand($eventTypes)];
                $ip   = $ips[array_rand($ips)];
                SecurityEvent::create([
                    'enterprise_system_id' => $system->id,
                    'event_type'    => $type,
                    'username'      => $users[array_rand($users)],
                    'ip_address'    => $ip,
                    'source_system' => $system->name,
                    'location'      => $locations[array_rand($locations)],
                    'is_suspicious' => in_array($type, ['failed_login','unauthorized_access','account_lockout','suspicious_activity']),
                    'metadata'      => ['seeded' => true],
                    'created_at'    => now()->subMinutes(rand(0, 2880)),
                    'updated_at'    => now(),
                ]);
            }
            $system->update(['event_count' => $system->securityEvents()->count()]);
        }

        // Update IP stats
        foreach ($ips as $ip) {
            $ec = SecurityEvent::where('ip_address', $ip)->count();
            $fc = SecurityEvent::where('ip_address', $ip)->where('event_type', 'failed_login')->count();
            IpAddress::updateOrCreate(['ip_address' => $ip], [
                'event_count'        => $ec,
                'failed_login_count' => $fc,
                'last_seen_at'       => now()->subMinutes(rand(1, 120)),
                'is_suspicious'      => $fc >= 5,
                'is_blocked'         => false,
            ]);
        }
    }

    private function seedAlerts(array $systems): void
    {
        $hrPortal = $systems[0];
        $erpSystem = $systems[1];
        $crmSystem = $systems[2];

        $alerts = [
            [
                'enterprise_system_id' => $hrPortal->id,
                'title'       => 'Brute Force Attack Detected',
                'description' => 'IP 203.0.113.45 has 12 failed login attempts on HR Portal in the last hour.',
                'severity'    => 'critical', 'alert_type' => 'brute_force',
                'ip_address'  => '203.0.113.45', 'username' => 'admin',
                'source_system' => $hrPortal->name, 'resolved' => false,
                'created_at'  => now()->subMinutes(15),
            ],
            [
                'enterprise_system_id' => $erpSystem->id,
                'title'       => 'Unauthorized Access Attempt',
                'description' => 'Multiple unauthorized access attempts from 185.220.101.55 on ERP System.',
                'severity'    => 'high', 'alert_type' => 'unauthorized_access',
                'ip_address'  => '185.220.101.55', 'username' => 'jane.smith',
                'source_system' => $erpSystem->name, 'resolved' => false,
                'created_at'  => now()->subMinutes(45),
            ],
            [
                'enterprise_system_id' => $crmSystem->id,
                'title'       => 'Account Locked Out',
                'description' => 'User bob.wilson locked out of CRM Platform after repeated failures.',
                'severity'    => 'medium', 'alert_type' => 'account_lockout',
                'ip_address'  => '198.51.100.22', 'username' => 'bob.wilson',
                'source_system' => $crmSystem->name, 'resolved' => false,
                'created_at'  => now()->subHour(),
            ],
            [
                'enterprise_system_id' => $hrPortal->id,
                'title'       => 'Suspicious Login Location',
                'description' => 'User john.doe logged in from Singapore after previous Harare sessions.',
                'severity'    => 'medium', 'alert_type' => 'geo_anomaly',
                'ip_address'  => '91.108.4.100', 'username' => 'john.doe',
                'source_system' => $hrPortal->name, 'resolved' => false,
                'created_at'  => now()->subHours(2),
            ],
        ];

        foreach ($alerts as $alert) {
            SecurityAlert::create($alert + ['updated_at' => now()]);
        }

        // Update alert counts
        foreach ($systems as $system) {
            $system->update(['alert_count' => $system->securityAlerts()->count()]);
        }
    }

    private function seedIpAddresses(): void
    {
        $blocked = IpAddress::firstOrCreate(['ip_address' => '185.220.101.55']);
        $blocked->is_blocked = true;
        $blocked->blocked_reason = 'Known malicious Tor exit node';
        $blocked->blocked_at = now()->subHours(2);
        $blocked->is_suspicious = true;
        $blocked->event_count = 28;
        $blocked->failed_login_count = 15;
        $blocked->last_seen_at = now()->subMinutes(30);
        $blocked->save();
    }
}
