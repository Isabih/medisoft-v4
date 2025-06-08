# enounters

# enounters zikenewe muzisazwe zihari
1. izifite upid zose zijye muri encounter_patients zamaze guhuzwa na order_id yazo
2. izidafite upid zirasibwa
3. izo tujyana ni izifite clid iri muri upid_patients kandi bihuje upid clid ikaba inahura niri muri orders
# kugira ngo tujyane encoounter ivuye muri encounters table
1. igomba kuba ifite upid
2. upid yayo igomba kuba iri muri upid_patients
3. clid yo muri encounters igomba kuba ihura niya upid_patients
4. clid igomba kuba iri muri orders cg izindi table dufatamo data
5. niba iri muri izo table irakora encounter main kuri iyo date (encountermed)
6. niba iri muri izo table irakora encounter kuri iyo date itware na order_id
7. kuri plaint na diag irahitmo ibirebire kuri clid no kuri iyo date

 


# ibyo dukeneye mu ma table 

*ibyaduha encounters bivuye mu ma table
---------------------------------------
- orders: item ifite type med, order_id
- lab_results: exam_id 
- diag_clients: diag_id 
- evaluations: pcmid(215) ni plaint
- evaluations_old: indicator_id(9) ni plaint,vital(45,7,8,403,38,37)
- evaluations_red: pcmid(222) ni plaint,vital(225,219,218,403,)
- evaluations_yellow: pcmi(309) ni plaint, vital(308,403,307)

NB: nitumara gukora transfert kuva clients tujya patients
1. turafata izite famille zujuje 16 chars tuzishyire muri nida✅
2. turakora upid nshyashya muri upid_patients✅