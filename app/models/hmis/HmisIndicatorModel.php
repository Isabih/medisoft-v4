<?php
// app/models/hmis/HmisIndicatorModel.php

final class HmisIndicatorModel
{
    public function __construct(private PDO $db) {}

    private array $hmisMap = [
        'Abdominal pain' => [1, 354],
        'Diarrhea diseases' => [101, 416, 506],
        // add the rest here from your Excel file
    ];

    public function getIndicators(): array
    {
        $rows = [];

        foreach (array_keys($this->hmisMap) as $indicator) {
            $rows[] = ['hmis_indicator_name' => $indicator];
        }

        usort($rows, fn($a, $b) => strcmp($a['hmis_indicator_name'], $b['hmis_indicator_name']));

        return $rows;
    }

    public function indicatorExists(string $indicator): bool
    {
        return array_key_exists(trim($indicator), $this->hmisMap);
    }

    public function getMappedDiagnosisIds(string $indicator): array
    {
        $indicator = trim($indicator);

        if (!$this->indicatorExists($indicator)) {
            return [];
        }

        return $this->hmisMap[$indicator];
    }

    public function getMappedDiagnoses(string $indicator): array
    {
        $diagIds = $this->getMappedDiagnosisIds($indicator);

        if (empty($diagIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($diagIds), '?'));

        $sql = "
            SELECT
                id,
                code,
                TRIM(english) AS english
            FROM diags
            WHERE id IN ($placeholders)
            ORDER BY english ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($diagIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}