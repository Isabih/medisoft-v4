<?php

class LabReportController
{
    private $model;

    public function __construct($model)
    {
        $this->model = $model;
    }

    public function index(
        $exam_id = null,
        $date_from = null,
        $date_to = null
    ) {

        try {

            // VALIDATION
            if (empty($exam_id)) {

                return [
                    'success' => false,
                    'message' => 'Exam ID is required.'
                ];
            }


            // DEFAULT DATES
            $date_from = $date_from ?? date('Y-m-d');
            $date_to   = $date_to ?? date('Y-m-d');

            //LOAD EXAM LIST
            $names = $this ->model->getExams();


            // GET ADDRESS
            $address = $this->model->getAddress();


            // GET TEST NAME
            $test = $this->model->getTestName($exam_id);


            // GET REPORT DATA
            $rows = $this->model->getReport(
                $exam_id,
                $date_from,
                $date_to
            );


            // FORMAT RESULTS
            $data = [];

            $i = 1;

            foreach ($rows as $row) {

                // CALCULATE AGE IN YEARS
                $years = round(
                    (strtotime(date('Y-m-d')) -
                    strtotime($row['age']))
                    / 31536000
                );


                // RESULT TEXT
                if ($row['pos_neg_result'] == '1') {

                    $result_text = "Positive";

                } elseif ($row['pos_neg_result'] == '3') {

                    $result_text = "Negative";

                } else {

                    $result_text =
                        $row['comment']
                        ?? $row['pos_neg_result'];
                }


                $data[] = [

                    'no' => $i++,

                    'beneficiary' =>
                        $row['beneficiary'],

                    'client_id' =>
                        $row['client_id'],

                    'dob' =>
                        $row['age'],

                    'age_years' =>
                        $years,

                    'sex' =>
                        $row['sex'],

                    'result' =>
                        $result_text,

                    'result_time' =>
                        $row['time']

                ];
            }


            return [

                'success' => true,

                'message' =>
                    'Lab exam report generated successfully.',

                'meta' => [

                    'district' =>
                        $address['district'] ?? '',

                    'facility' =>
                        $address['hc'] ?? '',

                    'test_name' =>
                        $test['act'] ?? '',

                    'date_from' =>
                        $date_from,

                    'date_to' =>
                        $date_to

                ],

                'data' => $data

            ];

        } catch (Throwable $e) {

            return [

                'success' => false,

                'message' =>
                    'Failed to generate lab exam report.',

                'error' =>
                    $e->getMessage()

            ];
        }
    }
}