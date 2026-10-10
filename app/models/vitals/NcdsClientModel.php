<?php
// app/models/vitals/NcdsClientModel.php
class ClientModel
{
    private PDO $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    public function getTodayService10Clients(): array
    {
        $sql = "
            SELECT 
                c.client_id AS code,
                p.beneficiary,
                c.time
            FROM clientts c
            INNER JOIN patients p 
                ON p.patient_id = c.client_id
            WHERE c.service_id = :service_id
              AND DATE(c.time) = CURDATE()
            ORDER BY c.time DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':service_id' => 2
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getTodayServiceClients($service_id): array
    {
        // get age as a number like age = 10

        /* ---------------------------------------------------------------------
         * ADDED: the "has_vitals" column below.
         *
         * It drives the Yes/No badge in the V. Sign column of the triage
         * sidebar, and answers one question: does this client already have
         * vital signs recorded for the CURRENT date?
         *
         * EXISTS is used rather than COUNT(*) because only the yes/no matters -
         * it stops at the first matching row. MySQL returns 1 / 0, so the front
         * end just reads the flag.
         *
         * Two date columns are checked, deliberately. This is the same rule
         * app/api/opd/check_today_vitals.php already applies, so the badge
         * always agrees with what enables the "Continue to <service>" button:
         *   DATE(v.date)       - the clinical record date, which covers vitals
         *                        the nurse back-dated
         *   DATE(v.created_at) - the row insert time, which covers synced or
         *                        older rows whose date column is empty or was
         *                        written in a different format
         *
         * ADDED: ORDER BY has_vitals ASC below.
         *
         * has_vitals is 0 for "No" and 1 for "Yes", and ASC sorts the smaller
         * value first - so clients who still need vitals (No) float to the top
         * of the list, and clients already triaged today (Yes) sink to the
         * bottom, out of the way. c.time ASC is kept as the secondary sort, so
         * within each of those two groups the original earliest-arrival-first
         * order is unchanged.
         *
         * MySQL allows ORDER BY to reference a SELECT-list alias in the outer
         * query, so ordering by has_vitals here (a plain, non-aggregated
         * expression) is valid without repeating the EXISTS(...) subquery.
         *
         * ADDED (earlier step): the "completed" column below.
         *
         * It drives the new Completed column in the triage sidebar table.
         * A consultation counts as completed once the client queue token has
         * been closed, which is the convention TriageStatusModel already uses
         * (it treats token_end IS NULL as still-in-the-queue).
         *
         * token_end is a TIMESTAMP/DATETIME column, so it must never be
         * compared against '' - under strict SQL mode MySQL rejects that with
         * "1525 Incorrect TIMESTAMP value". The second half of the test uses
         * YEAR() instead, which is safe on any date value and filters out
         * zero-dates ('0000-00-00 00:00:00'), where YEAR() returns 0. So a row
         * counts as completed only when token_end holds a real timestamp.
         *
         * Returned as 1 / 0 rather than text, so the front end decides how to
         * display it (badge, Yes/No, icon) and the SQL stays presentation-free.
         *
         * NOTE: these notes are deliberately PHP comments sitting OUTSIDE the
         * query string, not SQL -- comments inside it. PDO scans the raw SQL
         * text to find :named placeholders, and an apostrophe in an inline SQL
         * comment makes it think a string literal has opened, so the parameter
         * is never bound and execute() fails with "Invalid parameter number".
         * Keep the SQL string free of comments.
         * ------------------------------------------------------------------ */
        /* ---------------------------------------------------------------------
         * MODIFIED (performance): every "= CURDATE()" comparison here used to
         * wrap the column itself in DATE(...) - e.g. DATE(c.time) = CURDATE().
         * MySQL cannot use an index to satisfy a condition once the indexed
         * column is wrapped in a function like that, so this forced a full
         * scan of clientts (for the outer WHERE) and, worse, a full scan of
         * vital_sign for EVERY row being checked (the EXISTS subquery runs
         * once per client in today's queue) - on a vital_sign table that only
         * grows, this was the main reason the page and its patient list got
         * slower over time.
         *
         * Rewritten as a sargable half-open range - col >= CURDATE() AND
         * col < CURDATE() + INTERVAL 1 DAY - which is exactly equivalent to
         * "same calendar day as today" for both DATE and DATETIME/TIMESTAMP
         * columns, but lets MySQL use an index on that column (e.g.
         * clientts(service_id, time) or vital_sign(patient_id, date)) instead
         * of evaluating a function on every row.
         * ------------------------------------------------------------------ */
        $sql = "SELECT
                c.client_id AS code,
                p.beneficiary,
                c.time,
                p.age AS birth_date,
                TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age,
                EXISTS (
                    SELECT 1
                    FROM vital_sign v
                    WHERE v.patient_id = c.client_id
                      AND (
                            (v.date >= CURDATE() AND v.date < CURDATE() + INTERVAL 1 DAY)
                         OR (v.created_at >= CURDATE() AND v.created_at < CURDATE() + INTERVAL 1 DAY)
                          )
                ) AS has_vitals,
                CASE
                    WHEN c.token_end IS NOT NULL AND YEAR(c.token_end) > 1970 THEN 1
                    ELSE 0
                END AS completed
            FROM clientts c
            INNER JOIN patients p
                ON p.patient_id = c.client_id
            WHERE c.service_id = :service_id
              AND c.time >= CURDATE() AND c.time < CURDATE() + INTERVAL 1 DAY
            ORDER BY has_vitals ASC, c.time ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':service_id' => $service_id
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Search clients by code or name across ALL dates and ALL services.
     * Returns one row per patient with their most recent visit time.
     */
    public function searchClientsAnyDate(string $term, int $limit = 50): array
    {
        /* ---------------------------------------------------------------------
         * ADDED: the same "has_vitals" and "completed" flags as
         * getTodayServiceClients(), so search results render both columns
         * instead of leaving them blank.
         *
         * has_vitals is still measured against TODAY on purpose, so the V. Sign
         * column keeps one meaning everywhere in the sidebar: "does this client
         * have vitals recorded today". A client found from a past visit
         * correctly shows No until today's triage is entered.
         *
         * This query is grouped (one row per client), so the CASE is wrapped in
         * MAX(). MAX() over a 1/0 CASE is the standard "does ANY row match"
         * test: it returns 1 when at least one of the client visits in the
         * group has a closed token.
         *
         * As above, these notes stay OUTSIDE the query string - comments inside
         * SQL that PDO has to scan for :named placeholders can break parameter
         * binding.
         * ------------------------------------------------------------------ */
        /* ---------------------------------------------------------------------
         * MODIFIED (performance): same fix as getTodayServiceClients() above -
         * DATE(v.date) = CURDATE() / DATE(v.created_at) = CURDATE() wrapped an
         * indexed column in a function, forcing MySQL to scan vital_sign
         * instead of using an index on it. Rewritten as a sargable range.
         * Note this doesn't touch the c.client_id / p.beneficiary LIKE
         * '%term%' search below - a leading wildcard can't use a normal index
         * either way, so that part still scans clientts/patients regardless.
         * That's a separate, bigger change (e.g. a FULLTEXT index) if the
         * search itself still feels slow after this.
         * ------------------------------------------------------------------ */
        $sql = "SELECT
                c.client_id AS code,
                p.beneficiary,
                MAX(c.time) AS time,
                p.age AS birth_date,
                TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age,
                MAX(CASE
                        WHEN EXISTS (
                                 SELECT 1
                                 FROM vital_sign v
                                 WHERE v.patient_id = c.client_id
                                   AND (
                                         (v.date >= CURDATE() AND v.date < CURDATE() + INTERVAL 1 DAY)
                                      OR (v.created_at >= CURDATE() AND v.created_at < CURDATE() + INTERVAL 1 DAY)
                                       )
                             ) THEN 1
                        ELSE 0
                    END) AS has_vitals,
                MAX(CASE
                        WHEN c.token_end IS NOT NULL AND YEAR(c.token_end) > 1970 THEN 1
                        ELSE 0
                    END) AS completed
            FROM clientts c
            INNER JOIN patients p
                ON p.patient_id = c.client_id
            WHERE (c.client_id LIKE :term_code OR p.beneficiary LIKE :term_name)
            GROUP BY c.client_id, p.beneficiary, p.age
            ORDER BY MAX(c.time) DESC
            LIMIT " . (int) $limit;

        $like = '%' . $term . '%';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':term_code' => $like,
            ':term_name' => $like
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

}