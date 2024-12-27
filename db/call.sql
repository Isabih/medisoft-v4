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


CALL GetEncounterDetailsID (19); -- working properly
CALL GetItemDetailsMedicationWithEncounters(19); -- working properly
CALL GetItemDetailsServiceLaboWithEncounters(19); -- working but no encounter id
CALL GetItemDetailsObservationWithEncounters(19); -- fetch but not properly
CALL GetItemDetailsDiagnosticWithEncounters(19); -- fetch but not related
CALL GetItemDetailsConsumablesWithEncounters(19); -- working but no need of token
CALL GetItemDetailsSoinsByClient(19); -- fetch but not related
CALL GetItemDetailshospitalisationsByClient(19); -- working but no need of hospitalisation
CALL GetItemDetailsambulancesByClient(19); -- working but no need of ambulance
CALL GetItemDetailsTransfertWithEncounters(19); -- not fetching 

CALL GetClientUpidDataByUpid('220804-0022-6878');
