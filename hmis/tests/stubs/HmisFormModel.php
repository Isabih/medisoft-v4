<?php
// Test stub.
final class HmisFormModel
{
    public function __construct(private PDO $db, string $month) {}
    public function outpatient(): array { return ['nc' => 1901, 'insured' => 1500, 'zone' => 1298, 'hors_zone' => 603, 'referred' => 12]; }
    public function hospitalizations(): array { return ['adm' => ['u1' => 2, 'a1_4' => 5, 'o5' => 9], 'death' => ['u1' => 0, 'a1_4' => 1, 'o5' => 0]]; }
}
