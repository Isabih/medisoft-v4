-- Call the procedure
CALL GetClientIDAndUPIDForPatient();
CALL GetEncounterDetailsID ();
CALL GetItemDetailsMedicationWithEncounters(16);
CALL GetItemDetailsServiceLaboWithEncounters(16);
CALL GetItemDetailsObservationWithEncounters(16);
CALL GetItemDetailsDiagnosticWithEncounters(16);
CALL GetItemDetailsConsumablesWithEncounters(16);
CALL GetItemDetailsTransfertWithEncounters(16);
CALL GetItemDetailsSoinsByClient(16);
CALL GetItemDetailshospitalisationsByClient(16);
CALL GetItemDetailsambulancesByClient(16);


