<?php
// app/models/cashier/CashierdebtsReportModel.php


final class CashierdebtsReportModel
{
    public function __construct(private PDO $pdo) {}

    /**
     * List patients who still have debt (reste > 0).
     */
    public function fetchOpenDebts(): array
    {
      $sql = "
    SELECT
        d.dette_id,
        d.receipt_id,
        d.client_id,
        d.total,
        d.paid,
        d.reste,
        d.pdate,
        d.date,

        p.patient_id,
        p.beneficiary,
        p.nida,
        p.tel,

        -- Return real names (not IDs)
        dc.district      AS district,
        sc.sector        AS sector,
        cc.cell          AS cell,
        v.village        AS village

    FROM dettes2 d
    INNER JOIN patients p ON p.patient_id = d.client_id

    -- Lookups (IDs stored in patients table)
    LEFT JOIN districts_client dc ON dc.district_id = p.district
    LEFT JOIN sectors_client   sc ON sc.sector_id   = p.sector
    LEFT JOIN cells_client       cc ON cc.cell_id      = p.cellule
    LEFT JOIN villages        v ON v.village_id    = p.village

    WHERE d.reste > 0
    ORDER BY d.date DESC
";

        $st = $this->pdo->query($sql);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Pay a debt: updates dettes2 (reste/paid) and inserts a receipt row.
     * This matches your old logic:
     *   rem = reste - pay
     *   tpaid = paid + pay
     *   insert receipt item "Remboursement-dette"
     */
    public function payDebt(
        int $detteId,
        int $clientId,
        string $clientName,
        float $reste,
        float $paid,
        float $payAmount,
        string $userName,
        ?string $date = null
    ): array {
        $date = $date ?: date('Y-m-d');

        if ($payAmount <= 0) {
            return ["ok" => false, "error" => "Pay amount must be > 0"];
        }
        if ($payAmount > $reste) {
            return ["ok" => false, "error" => "Pay amount cannot be greater than remaining debt"];
        }

        $rem = $reste - $payAmount;
        $tpaid = $paid + $payAmount;

        try {
            $this->pdo->beginTransaction();

            // Lock the debt row to avoid race conditions
            $lock = $this->pdo->prepare("
                SELECT dette_id, reste, paid
                FROM dettes2
                WHERE dette_id = :id
                FOR UPDATE
            ");
            $lock->execute([":id" => $detteId]);
            $current = $lock->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                $this->pdo->rollBack();
                return ["ok" => false, "error" => "Debt not found"];
            }

            // Optional: ensure client-side values match DB (recommended)
            $dbReste = (float)$current["reste"];
            $dbPaid  = (float)$current["paid"];

            if ($payAmount > $dbReste) {
                $this->pdo->rollBack();
                return ["ok" => false, "error" => "Pay amount cannot be greater than remaining debt (DB)"];
            }

            $rem = $dbReste - $payAmount;
            $tpaid = $dbPaid + $payAmount;

            // Update dettes2
            $upd = $this->pdo->prepare("
                UPDATE dettes2
                SET reste = :reste, paid = :paid
                WHERE dette_id = :id
            ");
            $upd->execute([
                ":reste" => $rem,
                ":paid"  => $tpaid,
                ":id"    => $detteId,
            ]);

            // Generate next receipt_id like your old code (MAX + 1)
            // NOTE: If receipts.receipt_id is AUTO_INCREMENT, you should remove this and insert without receipt_id.
            $maxSt = $this->pdo->query("SELECT MAX(receipt_id) AS max_id FROM receipts");
            $maxRow = $maxSt->fetch(PDO::FETCH_ASSOC);
            $nextReceiptId = (int)($maxRow["max_id"] ?? 0) + 1;

            // Insert receipt row
            $ins = $this->pdo->prepare("
                INSERT INTO receipts
                    (receipt_id, client_id, client_name, item, type, unitp, qtty, receipt_date, user)
                VALUES
                    (:receipt_id, :client_id, :client_name, 'Remboursement-dette', 'Remboursement', :unitp, 1, :receipt_date, :user)
            ");
            $ins->execute([
                ":receipt_id"   => $nextReceiptId,
                ":client_id"    => $clientId,
                ":client_name"  => $clientName,
                ":unitp"        => $payAmount,
                ":receipt_date" => $date,
                ":user"         => $userName,
            ]);

            $this->pdo->commit();

            return [
                "ok" => true,
                "data" => [
                    "dette_id" => $detteId,
                    "client_id" => $clientId,
                    "paid_added" => $payAmount,
                    "new_reste" => $rem,
                    "new_paid" => $tpaid,
                    "receipt_id" => $nextReceiptId,
                    "date" => $date,
                ]
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            return ["ok" => false, "error" => "Server error: " . $e->getMessage()];
        }
    }

    /**
     * Extra from your page: delete product by prod_id.
     */
    public function deleteProduct(int $prodId): bool
    {
        $st = $this->pdo->prepare("DELETE FROM products WHERE prod_id = :id");
        return $st->execute([":id" => $prodId]);
    }

    /**
     * Extra from your page: insert product.
     */
    public function createProduct(string $description, string $type, float $unitPrice, int $insured, ?string $date = null): bool
    {
        $date = $date ?: date('Y-m-d');
        $st = $this->pdo->prepare("
            INSERT INTO products (description, type, unit_price, date, insured)
            VALUES (:d, :t, :p, :dt, :i)
        ");
        return $st->execute([
            ":d"  => $description,
            ":t"  => $type,
            ":p"  => $unitPrice,
            ":dt" => $date,
            ":i"  => $insured,
        ]);
    }
}