<?php

class DeliveryReportModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Main report
     */
    public function getDeliveryStatistics(string $period): array
    {
        [$from, $to] = $this->getPeriodRange($period);

        return array_merge(
            $this->getMotherStatistics($from, $to),
            $this->getMotherAgeStatistics($from, $to),
            $this->getNewbornStatistics($from, $to),
            $this->getPpromStatistics($from, $to)
        );
    }

    /**
     * Convert YYYY-MM to first/last day of month
     */
    private function getPeriodRange(string $period): array
    {
        $from = $period . '-01';
        $to   = date('Y-m-t', strtotime($from));

        return [$from, $to];
    }

    /**
     * Execute a query and return one row
     */
    private function fetchRow(string $sql, array $params): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mother / Delivery statistics
     */
    private function getMotherStatistics(string $from, string $to): array
    {
        $sql = "
        SELECT

            COUNT(*) AS deliveries_total,

            COALESCE(SUM(mode_delivery = 3), 0) AS caesarean,

            COALESCE(SUM(complication_newborn = 1), 0) AS birth_trauma,

            COALESCE(SUM(immidiate_oxytocin = 1), 0) AS oxytocin,

            COALESCE(SUM(maternal_outcome = 3), 0) AS maternal_deaths,

            COALESCE(SUM(newborn_no > 1), 0) AS multiple_pregnancy,

            COALESCE(
                SUM(gestational_age_weeks BETWEEN 22 AND 36),
                0
            ) AS premature_newborns

        FROM (

            SELECT

                patient_id,

                MAX(mode_delivery) AS mode_delivery,

                MAX(complication_newborn) AS complication_newborn,

                MAX(immidiate_oxytocin) AS immidiate_oxytocin,

                MAX(maternal_outcome) AS maternal_outcome,

                MAX(newborn_no) AS newborn_no,

                MAX(gestational_age_weeks) AS gestational_age_weeks

            FROM maternity

            WHERE DATE(date_time_delivery)
            BETWEEN :from AND :to

            GROUP BY
                patient_id,
                DATE(date_time_delivery)

        ) AS m
    ";

        return $this->fetchRow($sql, [
            ':from' => $from,
            ':to'   => $to
        ]);
    }

    /**
     * Mother age groups
     */
    private function getMotherAgeStatistics(string $from, string $to): array
    {
        $sql = "
            SELECT

                COALESCE(
                    SUM(
                        TIMESTAMPDIFF(
                            YEAR,
                            p.age,
                            m.date_time_delivery
                        ) < 15
                    ),
                0) AS mothers_under15,

                COALESCE(
                    SUM(
                        TIMESTAMPDIFF(
                            YEAR,
                            p.age,
                            m.date_time_delivery
                        ) BETWEEN 15 AND 17
                    ),
                0) AS mothers_15_17,

                COALESCE(
                    SUM(
                        TIMESTAMPDIFF(
                            YEAR,
                            p.age,
                            m.date_time_delivery
                        ) BETWEEN 18 AND 19
                    ),
                0) AS mothers_18_19

            FROM maternity m

            INNER JOIN patients p
                ON p.patient_id = m.patient_id

            WHERE DATE(m.date_time_delivery)
            BETWEEN :from AND :to
        ";

        return $this->fetchRow($sql, [
            ':from' => $from,
            ':to'   => $to
        ]);
    }

    /**
     * Newborn statistics
     */
    private function getNewbornStatistics(string $from, string $to): array
    {
        $sql = "
            SELECT

                COALESCE(SUM(state_newborn = 1),0) AS live_births,

                COALESCE(SUM(cleft_palate = 1),0) AS cleft_palate,

                COALESCE(SUM(congenital_malformation = 1),0)
                    AS congenital_malformation,

                COALESCE(SUM(weight < 2500),0)
                    AS birth_weight_under2500,

                COALESCE(SUM(weight <= 2000),0)
                    AS birth_weight_under2000,

                COALESCE(
                    SUM(
                        state_newborn = 2
                        AND condition_birth = 1
                    ),
                0) AS fresh_stillbirth,

                COALESCE(
                    SUM(
                        state_newborn = 2
                        AND condition_birth = 2
                    ),
                0) AS macerated_stillbirth,

                COALESCE(
                    SUM(
                        state_newborn = 2
                        AND condition_birth = 1
                        AND weight >= 2500
                    ),
                0) AS fresh_stillbirth_2500,

                COALESCE(SUM(death_within_30 = 1),0)
                    AS death_within30,

                COALESCE(SUM(breast_fed_1hour = 1),0)
                    AS breastfed_within1hour,

                COALESCE(SUM(cry_birth = 0),0)
                    AS did_not_cry,

                COALESCE(SUM(resuscitation_cry_5 = 1),0)
                    AS resuscitated

            FROM newborn_details

            WHERE DATE(date_time_delivery)
            BETWEEN :from AND :to
        ";

        return $this->fetchRow($sql, [
            ':from' => $from,
            ':to'   => $to
        ]);
    }

    /**
     * PPROM
     */
    private function getPpromStatistics(string $from, string $to): array
    {
        $sql = "
            SELECT

                COUNT(*) AS pprom

            FROM maternity m

            INNER JOIN gynecology g
                ON g.patient_id = m.patient_id

            WHERE

                g.state_mebrane = 2

                AND m.gestational_age_weeks BETWEEN 22 AND 36

                AND DATE(m.date_time_delivery)
                BETWEEN :from AND :to
        ";

        return $this->fetchRow($sql, [
            ':from' => $from,
            ':to'   => $to
        ]);
    }
    /**
     * obstetrical complications
     */
    public function getObstetricalStatistics(string $period): array
    {
        [$from, $to] = $this->getPeriodRange($period);

        $sql = "
        SELECT

            COALESCE(SUM(post_abortion = 1),0) AS post_abortion,

            COALESCE(SUM(pph_management_given > 0),0) AS pph_management,

            COALESCE(SUM(uterotonic_3stage > 0),0) AS uterotonic,

            COALESCE(SUM(placenta_delivery > 0),0) AS placenta_delivery,

            COALESCE(SUM(labor_augmentation > 0),0) AS labor_augmentation,

            COALESCE(SUM(mode_delivery = 2),0) AS assisted_vaginal_delivery,

            COALESCE(SUM(hypertensive_disorder > 0),0) AS hypertensive_disorder,

            COALESCE(SUM(maternal_outcome = 3),0) AS maternal_deaths

        FROM (

            SELECT

                patient_id,

                MAX(post_abortion) AS post_abortion,

                MAX(pph_management_given) AS pph_management_given,

                MAX(uterotonic_3stage) AS uterotonic_3stage,

                MAX(placenta_delivery) AS placenta_delivery,

                MAX(labor_augmentation) AS labor_augmentation,

                MAX(mode_delivery) AS mode_delivery,

                MAX(hypertensive_disorder) AS hypertensive_disorder,

                MAX(maternal_outcome) AS maternal_outcome

            FROM maternity

            WHERE DATE(date_time_delivery)
            BETWEEN :from AND :to

            GROUP BY
                patient_id,
                DATE(date_time_delivery)

        ) m
    ";

        return $this->fetchRow($sql, [
            ':from' => $from,
            ':to'   => $to
        ]);
    }
}