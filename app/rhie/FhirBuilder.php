<?php
class FhirBuilder
{
  public static function buildEncounterResource($row)
  {
    return [
      "resourceType" => "Encounter",
      "id" => $row['encount_id'],
      "status" => "finished",
      "type" => [[
        "coding" => [[
          "system" => "http://fhir.openmrs.org/code-system/encounter-type",
          "code" => "a4b7b206-da96-4c54-83bf-6fb31551a993",
          "display" => "Prescription Encounter"
        ]]
      ]],
      "period" => [
        "start" => date('Y-m-d\TH:i:s', strtotime($row['time']))
      ],
      "subject" => [
        "reference" => $row['upid'],
        "identifier" => [
          "type" => ["coding" => [["display" => "UPI"]]],
          "text" => "UPID",
          "value" => $row['upid']
        ],
        "display" => $row['beneficiary']
      ],
      "location" => [[
        "location" => [
          "reference" => "Location/00ec961c-e95c-469e-b9f6-386bd59f8700",
          "type" => "Location",
          "identifier" => ["value" => "FOSAID: 0513 TYPE: Health Center"],
          "display" => "Your Health Center"
        ]
      ]]
    ];
  }

  public static function buildMedicationObservation($row, $upid, $encount_id)
  {
    return [
      "resourceType" => "Observation",
      "id" => $row['medication_encount_id'],
      "status" => "final",
      "code" => [
        "coding" => [[
          "system" => "http://loinc.org",
          "code" => $row['item_code'],
          "display" => "Medication"
        ]]
      ],
      "subject" => [
        "reference" => "Patient/" . $upid,
        "identifier" => [
          "type" => [
            "coding" => [["display" => "UPI"]],
            "text" => "UPID"
          ],
          "value" => $upid
        ]
      ],
      "encounter" => [
        "reference" => "Encounter/" . $encount_id
      ],
      "effectiveDateTime" => date('Y-m-d\TH:i:s', strtotime($row['time'])),
      "valueCodeableConcept" => [
        "coding" => [[
          "code" => "3cce7a20-26fe-102b-80cb-0017a47871b2",
          "display" => "{$row['item_description']} || {$row['item_posologie']} || {$row['item_duration']} days || {$row['item_quantity']}"
        ]]
      ],
      "basedOn" => [["reference" => "ServiceRequest/" . $encount_id]]
    ];
  }
}
