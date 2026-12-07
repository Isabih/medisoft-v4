<?php
class LocationController
{
    public function districts()
    {
        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();

        try {
            $stmt = $pdo->query("SELECT district_id, district FROM districts_client ORDER BY district");
            $districts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            HivDatabase::json(['ok' => true, 'data' => $districts]);
        } catch (PDOException $e) {
            HivDatabase::fail('Failed to fetch districts: ' . $e->getMessage());
        }
    }

    public function sectors()
    {
        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();

        $districtId = trim((string) ($_GET['district_id'] ?? ''));
        if ($districtId === '') HivDatabase::fail('district_id is required');

        try {
            $stmt = $pdo->prepare("SELECT sector_id, sector FROM sectors_client WHERE district_id = ? ORDER BY sector");
            $stmt->execute([$districtId]);
            $sectors = $stmt->fetchAll(PDO::FETCH_ASSOC);
            HivDatabase::json(['ok' => true, 'data' => $sectors]);
        } catch (PDOException $e) {
            HivDatabase::fail('Failed to fetch sectors: ' . $e->getMessage());
        }
    }

    public function cells()
    {
        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();

        $sectorId = trim((string) ($_GET['sector_id'] ?? ''));
        if ($sectorId === '') HivDatabase::fail('sector_id is required');

        try {
            $stmt = $pdo->prepare("SELECT cell_id, cell FROM cells_client WHERE sector_id = ? ORDER BY cell");
            $stmt->execute([$sectorId]);
            $cells = $stmt->fetchAll(PDO::FETCH_ASSOC);
            HivDatabase::json(['ok' => true, 'data' => $cells]);
        } catch (PDOException $e) {
            HivDatabase::fail('Failed to fetch cells: ' . $e->getMessage());
        }
    }

    public function villages()
    {
        require_once __DIR__ . '/../common.php';
        $pdo = hiv_pdo();

        $cellId = trim((string) ($_GET['cell_id'] ?? ''));
        if ($cellId === '') HivDatabase::fail('cell_id is required');

        try {
            $stmt = $pdo->prepare("SELECT village_id, village FROM villages_client WHERE cell_id = ? ORDER BY village");
            $stmt->execute([$cellId]);
            $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);
            HivDatabase::json(['ok' => true, 'data' => $villages]);
        } catch (PDOException $e) {
            HivDatabase::fail('Failed to fetch villages: ' . $e->getMessage());
        }
    }
}
