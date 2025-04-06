-- Call the procedure
CALL GetClientIDAndUPIDForPatient('consumable'); 
CALL GetClientIDAndUPIDForPatient('servicerequestlabo'); 
CALL GetClientIDAndUPIDForPatient('observationlabo'); 
CALL GetClientIDAndUPIDForPatient('diagnostic'); 
CALL GetClientIDAndUPIDForPatient('encounter'); 
CALL GetClientIDAndUPIDForPatient('medication'); 



-- call details
CALL GetItemDetailsServicePlaintWithEncounters(44);
CALL GetItemDetailsServiceLaboWithEncounters(44); 
CALL GetItemDetailsObservationWithEncounters(44); 
CALL GetItemDetailsServiceVitalWithEncounters(44);
CALL GetItemDetailsMedicationWithEncounters(44);
CALL GetItemDetailsDiagnosticWithEncounters(44); 
CALL GetItemDetailsConsultationWithEncounters(44); 
CALL GetClientUpidDataByUpid('220804-0022-6878');

CALL GetClientIDAndUPIDForPatientForEncouter('encountermed',30372);
