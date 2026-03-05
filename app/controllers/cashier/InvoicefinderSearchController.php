<?php
// app/controllers/cashier/InvoicefinderSearchController.php

final class InvoicefinderSearchController
{
    public function __construct(private InvoicefinderSearchModel $model) {}

    public function handle(string $method, array $query, array $body, array $session): array
    {
        $action = isset($query['action']) ? trim((string)$query['action']) : 'details';

        // If you want to enforce auth in API:
        // if (empty($session['name'])) return $this->fail('Unauthorized', 401);

        try {
            if ($action === 'details') {
                $rid = (int)($query['receipt_id'] ?? 0);
                if ($rid <= 0) return $this->fail("receipt_id is required", 400);

                $header = $this->model->fetchReceiptHeader($rid);
                if (!$header) return $this->fail("Receipt not found", 404);

                $items = $this->model->fetchReceiptItems($rid);
                $gt = $this->model->computeGrandTotal($items);

                return $this->ok([
                    'header' => $header,
                    'items' => $items,
                    'grand_total' => $gt,
                    'can_cancel' => $this->canCancel($session),
                    'can_debt' => $this->canDebt($session),
                ]);
            }

            if ($action === 'cancel') {
                if ($method !== 'POST') return $this->fail("Method not allowed", 405);

                $rid = (int)($body['receipt_id'] ?? 0);
                $why = trim((string)($body['why'] ?? ''));
                $gt  = (float)($body['gt'] ?? 0);

                if ($rid <= 0) return $this->fail("receipt_id is required", 400);
                if ($why === '') return $this->fail("why is required", 400);

                if (!$this->canCancel($session)) {
                    return $this->fail("No permission to cancel receipt", 403);
                }

                $userName = (string)($session['name'] ?? 'unknown');
                $this->model->cancelReceipt($rid, $why, $gt, $userName);

                return $this->ok(['message' => 'Invoice canceled']);
            }

            if ($action === 'debt_prefill') {
                $clientId = (int)($query['client_id'] ?? 0);
                if ($clientId <= 0) return $this->fail("client_id is required", 400);

                if (!$this->canDebt($session)) {
                    return $this->fail("No permission to register debt", 403);
                }

                $data = $this->model->fetchDebtPrefill($clientId);
                return $this->ok($data);
            }

            if ($action === 'debt_create') {
                if ($method !== 'POST') return $this->fail("Method not allowed", 405);

                if (!$this->canDebt($session)) {
                    return $this->fail("No permission to register debt", 403);
                }

                $required = ['client_id','receipt_id','nid','tel','district','sec','cell','village','amount','dispo','date','pdate'];
                foreach ($required as $k) {
                    if (!isset($body[$k]) || trim((string)$body[$k]) === '') {
                        return $this->fail("$k is required", 400);
                    }
                }

                $userName = (string)($session['name'] ?? 'unknown');
                $res = $this->model->registerDebt($body, $userName);

                return $this->ok([
                    'message' => 'Debt registered successfully',
                    'data' => $res,
                ]);
            }

            return $this->fail("Unknown action", 400);
        } catch (Throwable $e) {
            return $this->fail($e->getMessage(), 500);
        }
    }

    private function ok(array $data): array
    {
        return ['ok' => true, 'data' => $data];
    }

    private function fail(string $message, int $status): array
    {
        return ['ok' => false, 'status' => $status, 'message' => $message];
    }

    private function canCancel(array $session): bool
    {
        // matches your logic: accountant OR titulaire OR admin
        return !empty($session['acc']) && $session['acc'] === 'accountant'
            || !empty($session['titu']) && $session['titu'] === 'titulaire'
            || !empty($session['adm']) && $session['adm'] === 'admin';
    }

    private function canDebt(array $session): bool
    {
        // same permission rule as cancel in your page
        return $this->canCancel($session);
    }
}