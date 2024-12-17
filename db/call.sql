-- Call the procedure
CALL GetClientIDAndUPIDForPatient();
CALL GetEncounterDetailsID ();
CALL GetItemDetailsMedicationWithEncounters(6);
CALL GetItemDetailsServiceLaboWithEncounters(6);
CALL GetItemDetailsObservationWithEncounters(6);
CALL GetItemDetailsDiagnosticWithEncounters(6);
CALL GetItemDetailsConsumablesWithEncounters(6);
CALL GetItemDetailsTransfertWithEncounters(6);
CALL GetItemDetailsSoinsByClient(6);
CALL GetItemDetailshospitalisationsByClient(6);
CALL GetItemDetailsambulancesByClient(6);


