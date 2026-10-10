<?php
// app/controllers/cashier/CashierToolsReportController.php
class CashierToolsReportController
{

    private $model;

    public function __construct($db)
    {
        $this->model = new CashierToolsReportModel($db);
    }

    public function showCalendar($period)
    {

        $start = date("Y-m-01", strtotime($period));
        $end   = date("Y-m-t", strtotime($period));

        $daysInMonth = date('t', strtotime($period));

        $address = $this->model->getAddress();

        $rows = $this->model->getCalendarData($start, $end);

        $daysInMonth = date('t', strtotime($period));

        $calendar = [];
        $dailyTotals = [];
        $grandTotal = 0;

        /* initialize daily totals */
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $day = str_pad($d, 2, '0', STR_PAD_LEFT);
            $dailyTotals[$day] = 0;
        }

        foreach ($rows as $row) {

            $item = $row['item_name'];
            $day = date('d', strtotime($row['order_date']));
            $amount = $row['total_amount'];
            if (!isset($calendar[$item])) {

                $calendar[$item] = [
                    'daily' => [],
                    'total' => 0
                ];

                /* initialize all days = 0 */
                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $calendar[$item]['daily'][str_pad($d, 2, '0', STR_PAD_LEFT)] = 0;
                }
            }

            /* set value for the served day */
            $calendar[$item]['daily'][$day] = $amount;

            /* row total */
            $calendar[$item]['total'] += $amount;

            /* total per day */
            $dailyTotals[$day] += $amount;

            /* grand total */
            $grandTotal += $amount;
        }

        return [
            "address" => $address,
            "items" => $calendar,
            "total per day" => $dailyTotals,
            "grandTotal" => $grandTotal,
            "days" => $daysInMonth,
            "period" => $period
        ];
    }
}
