# remera db
=== iyi database isanzwe iri up to date gusa ntago igendana naho tugeze ====
# ibyo dukwiye guhinduramo 11-04-2025

#### step 1 #####
# kugira ngo dukomereze kuri database ya remera dukeneye ibi bikurikira:
1. clients table ikeneyee column ya transfered ikurikirana na prisoner

=> ALTER TABLE `clients` ADD `transfered` TINYINT(1) NOT NULL DEFAULT '0' AFTER `prisoner`;

2. dukeneye kwongera mo table ya patients kuyi creatinga
3. dukeneye kwongera mo table ya insurances
4. dukeneye kwongera mo table ya services
5. dukeneye kwongera mo table ya insurance_patients
6. dukeneye kwongera mo table ya upid_patients
7. dukeneye guhindura table ya posologie
8. dukeneye kwongera mo table ya encounter_patients
9. dukeneye guhindura hospital
10. dukeneye kwongera mo table ya clientts

#### step 2 #####
# hakurikira ho kwimura data igihe database iri clean nkiyi ya remera kgl
1. kwimura data ziva muri  clients zijya muri patients