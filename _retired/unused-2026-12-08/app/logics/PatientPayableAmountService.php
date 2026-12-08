<?php

declare(strict_types=1);

class PatientPayableAmountService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function calculate(int $clientId, string $date): array
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $clientId <= 0 ||
            !$parsed ||
            $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Invalid client ID or visit date.'
            );
        }

        $stmt = $this->pdo->prepare("
            SELECT
                i.insurance,
                ip.percentage,
                ip.categorie
            FROM patients p
            JOIN insurance_patients ip
                ON ip.id = p.insurance_id
            JOIN insurances i
                ON i.id = ip.insu_id
            WHERE p.patient_id = :client_id
            LIMIT 1
        ");

        $stmt->execute([
            ':client_id' => $clientId,
        ]);

        $patient = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$patient) {
            throw new RuntimeException(
                'Patient insurance information not found.'
            );
        }

        $insurance = (string) $patient['insurance'];

        $category = $insurance === 'MUSA'
            ? (float) $patient['categorie']
            : (float) $patient['percentage'];

        $invoice = $this->calculateLegacyInvoice(
            $clientId,
            $date,
            $insurance,
            $category
        );

        if (
            ($invoice['status'] ?? '') !== 'success' ||
            !isset($invoice['total_global']) ||
            !is_numeric($invoice['total_global'])
        ) {
            throw new RuntimeException(
                'Existing invoice calculation failed.'
            );
        }

        $amount = (float) $invoice['total_global'];

        if (!is_finite($amount) || $amount < 0) {
            throw new RuntimeException(
                'Invalid calculated invoice amount.'
            );
        }

        return [
            'client_id' => $clientId,
            'visit_date' => $date,
            'insurance' => $insurance,
            'percentage' => (float) $patient['percentage'],
            'categorie' => (int) $patient['categorie'],
            'currency' => 'RWF',
            'payable_amount' => number_format($amount, 2, '.', ''),
            'total_insured' => isset($invoice['total_insured'])
                ? number_format((float) $invoice['total_insured'], 2, '.', '')
                : null,
            'total_not_insured' => isset($invoice['total_not_insured'])
                ? number_format((float) $invoice['total_not_insured'], 2, '.', '')
                : null,
            'total_tm' => isset($invoice['total_tm'])
                ? number_format((float) $invoice['total_tm'], 2, '.', '')
                : null,
        ];
    }

    private function calculateLegacyInvoice(
        int $clientId,
        string $date,
        string $insurance,
        float $category
    ): array {
        $previousGet = $_GET;

        $_GET['client_id'] = (string) $clientId;
        $_GET['date'] = $date;
        $_GET['insu'] = $insurance;
        $_GET['cat'] = (string) $category;

        $level = ob_get_level();
        ob_start();

        try {
            // Read-only compatibility with Medisoft's existing billing.
            // This legacy file should run only once per PHP request.
            require __DIR__ . '/../api/make_receipt.php';

            $raw = ob_get_contents();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            $_GET = $previousGet;
        }

        $invoice = json_decode((string) $raw, true);

        if (!is_array($invoice)) {
            throw new RuntimeException(
                'Existing invoice returned invalid JSON.'
            );
        }

        return $invoice;
    }
}
