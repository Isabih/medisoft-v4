-- Call the procedure
CALL GetClientIDAndUPIDForPatient('encounter'); -- put in type like "encounter"
CALL GetClientIDAndUPIDForPatient('servicerequestlabo'); -- put in type like "servicerequestlabo"
CALL GetClientIDAndUPIDForPatient('diagnostic'); -- put in type like "diagnostic"
CALL GetClientIDAndUPIDForPatient('medication'); -- put in type like "medication"
CALL GetClientIDAndUPIDForPatient('patient'); -- put in type like "patient"
CALL GetClientIDAndUPIDForPatient('observationlabo'); -- put in type like "observationlabo"
CALL GetClientIDAndUPIDForPatient('soins'); -- put in type like "soins"
CALL GetClientIDAndUPIDForPatient('consumable'); -- put in type like "consumable"
CALL GetClientIDAndUPIDForPatient('transfert'); -- put in type like "transfert"
CALL GetClientIDAndUPIDForPatient('hospitalisation'); -- put in type like "hospitalisation"
CALL GetEncounterDetailsID (23);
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
