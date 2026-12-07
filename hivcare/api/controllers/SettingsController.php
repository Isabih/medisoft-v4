<?php
class SettingsController
{
    private function defaults()
    {
        return [
            'schedule' => [
                'clinicName' => 'ARV Care & Treatment Clinic',
                'days' => [
                    ['key' => 'sun', 'label' => 'Sun', 'enabled' => false],
                    ['key' => 'mon', 'label' => 'Mon', 'enabled' => true],
                    ['key' => 'tue', 'label' => 'Tue', 'enabled' => true],
                    ['key' => 'wed', 'label' => 'Wed', 'enabled' => true],
                    ['key' => 'thu', 'label' => 'Thu', 'enabled' => true],
                    ['key' => 'fri', 'label' => 'Fri', 'enabled' => true],
                    ['key' => 'sat', 'label' => 'Sat', 'enabled' => false]
                ],
                'openTime' => '07:30',
                'closeTime' => '17:00',
                'lunchStart' => '12:30',
                'lunchEnd' => '13:30'
            ],
            'program' => [
                'defaultFacility' => 'Kinyinya HC',
                'defaultAppointmentInterval' => '30',
                'defaultVlInterval' => '365',
                'defaultRegimen' => 'TDF/3TC/DTG',
                'tracnetFacilityCode' => '',
                'defaultLab' => 'NRL'
            ],
            'languages' => [
                'uiLanguage' => 'en',
                'smsLanguage' => 'rw',
                'printLanguage' => 'en',
                'patientEducationLanguage' => 'rw'
            ]
        ];
    }

    private function merge($stored = [])
    {
        $defaults = $this->defaults();
        $merged = array_merge($defaults, is_array($stored) ? $stored : []);
        if (empty($merged['schedule']['days']) || !is_array($merged['schedule']['days'])) {
            $merged['schedule']['days'] = $defaults['schedule']['days'];
        }
        foreach (['holidays', 'formulary', 'labTests', 'protocols'] as $key) {
            if (empty($merged[$key]) || !is_array($merged[$key])) {
                unset($merged[$key]);
            }
        }
        if (empty($merged['languages']) || !is_array($merged['languages'])) {
            $merged['languages'] = $defaults['languages'];
        }
        if (empty($merged['program']) || !is_array($merged['program'])) {
            $merged['program'] = $defaults['program'];
        }
        return $merged;
    }

    public function index()
    {
        $store = HivDatabase::read();
        $stored = $store['systemSettings'] ?? [];
        $user = hiv_require_auth();

        // Load DSDM models from database as fallback only — stored settings
        // are canonical (written in the same request as the table), so a stale
        // table must never resurrect models the admin disabled.
        if (empty($stored['dsdmModels']) || !is_array($stored['dsdmModels'])) {
            require_once __DIR__ . '/../common.php';
            $pdo = hiv_pdo();
            try {
                $stmt = $pdo->query("SELECT name, enabled FROM hiv_dsdm_models ORDER BY id");
                $dbModels = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($dbModels)) {
                    $stored['dsdmModels'] = array_map(function($row, $index) {
                        return [
                            'id' => 'dsdm-' . $index,
                            'name' => $row['name'],
                            'enabled' => (bool) $row['enabled']
                        ];
                    }, $dbModels, array_keys($dbModels));
                }
            } catch (PDOException $e) {
                // Table doesn't exist yet, use stored values
            }
        }

        HivDatabase::json([
            'ok' => true,
            'settings' => $this->merge($stored),
            'updatedAt' => $stored['updatedAt'] ?? null,
            'remoteIp' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'user' => $user
        ]);
    }

    public function store()
    {
        $data = HivDatabase::input();
        $store = HivDatabase::read();
        $previous = $store['systemSettings'] ?? [];
        $payload = is_array($data['settings'] ?? null) ? $data['settings'] : $data;
        unset($payload['route']);
        $store['systemSettings'] = array_merge($this->merge($previous), $payload, [
            'updatedAt' => date('c')
        ]);

        // Save DSDM models to database if present
        if (!empty($payload['dsdmModels']) && is_array($payload['dsdmModels'])) {
            require_once __DIR__ . '/../common.php';
            $pdo = hiv_pdo();
            try {
                // Ensure hiv_dsdm_models table exists
                $pdo->exec("CREATE TABLE IF NOT EXISTS hiv_dsdm_models (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    enabled TINYINT(1) DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )");

                // Clear existing models
                $pdo->exec("DELETE FROM hiv_dsdm_models");

                // Insert new models
                $stmt = $pdo->prepare("INSERT INTO hiv_dsdm_models (name, enabled) VALUES (?, ?)");
                foreach ($payload['dsdmModels'] as $model) {
                    $enabled = isset($model['enabled']) && $model['enabled'] === false ? 0 : 1;
                    $stmt->execute([$model['name'], $enabled]);
                }
            } catch (PDOException $e) {
                error_log('Failed to save DSDM models to database: ' . $e->getMessage());
            }
        }

        HivDatabase::audit($store, 'Update system settings', [
            'keys' => array_keys($payload)
        ]);
        HivDatabase::write($store);
        HivDatabase::json([
            'ok' => true,
            'message' => 'System administration settings saved.',
            'settings' => $store['systemSettings']
        ]);
    }
}
