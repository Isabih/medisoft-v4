<?php

declare(strict_types=1);

require_once __DIR__ . '/InvoiceCalculationService.php';

class SharedPatientPayableService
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
            throw new InvalidArgumentException('Invalid client or date.');
        }

        $stmt = $this->pdo->prepare("
            SELECT
                i.insurance,
                ip.percentage,
                ip.categorie
            FROM patients p
            JOIN insurance_patients ip ON ip.id = p.insurance_id
            JOIN insurances i ON i.id = ip.insu_id
            WHERE p.patient_id = ?
            LIMIT 1
        ");

        $stmt->execute([$clientId]);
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

        $invoice = (new MedisoftPaymentBilling\InvoiceCalculationService())
            ->calculate(
                $this->pdo,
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
            throw new RuntimeException('Invoice calculation failed.');
        }

        $amount = (float) $invoice['total_global'];

        if (!is_finite($amount) || $amount < 0) {
            throw new RuntimeException('Invalid invoice amount.');
        }

        return [
            'client_id' => $clientId,
            'visit_date' => $date,
            'insurance' => $insurance,
            'percentage' => (float) $patient['percentage'],
            'categorie' => (int) $patient['categorie'],
            'currency' => 'RWF',
            'payable_amount' => number_format($amount, 2, '.', ''),
            'total_insured' => number_format(
                (float) ($invoice['total_insured'] ?? 0), 2, '.', ''
            ),
            'total_not_insured' => number_format(
                (float) ($invoice['total_not_insured'] ?? 0), 2, '.', ''
            ),
            'total_tm' => number_format(
                (float) ($invoice['total_tm'] ?? 0), 2, '.', ''
            ),
            'paid' => (bool) ($invoice['paid'] ?? false),
            'has_receipt' => (bool) ($invoice['has_receipt'] ?? false),
        ];
    }
}
