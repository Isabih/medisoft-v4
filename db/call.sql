-- Call the procedure
CALL GetClientIDAndUPIDForPatient();
CALL GetEncounterDetailsID ();
CALL GetItemDetailsMedicationWithEncounters(23);
CALL GetItemDetailsServiceLaboWithEncounters(23);
CALL GetItemDetailsObservationWithEncounters(23);
CALL GetItemDetailsDiagnosticWithEncounters(23);
CALL GetItemDetailsConsumablesWithEncounters(23);
CALL GetItemDetailsTransfertWithEncounters(23);
CALL GetItemDetailsSoinsByClient(23);
CALL GetItemDetailshospitalisationsByClient(23);
CALL GetItemDetailsambulancesByClient(23);

CALL GetClientUpidDataByUpid('220804-0022-6878');
