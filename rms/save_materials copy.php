<?php
// Include database configuration
include '../link.php';

// JSON data (truncated for brevity, replace with full data)
$json = '[
    {
        "program": "CP",
        "items": [
            {
                "npcCode": "400RACK002",
                "materialDescription": "RACK 81 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ENCE001",
                "materialDescription": "ELECTROENCEPHALOGRAM(EEG)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BEDC001",
                "materialDescription": "BEDSIDE CABINET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CENT003",
                "materialDescription": "TABLETOP CENTRIFUGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AP0702E",
                "materialDescription": "DACLATASVIR 30MG TABLET B/28",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400TORC002",
                "materialDescription": "FLUORESCENT AGENT DETECT TORCH",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400THER005",
                "materialDescription": "THERMOCOAGULATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04BA5101E",
                "materialDescription": "MDT-COMBI ADULT(RIFA/CLOFA/DAPSO)BLISTER",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DEFI001",
                "materialDescription": "DEFIBRILATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400MOUT001",
                "materialDescription": "PEAK FLOW METER MOUTH PIECE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LAMP004",
                "materialDescription": "ELITEC LAMP CLEAR QUARTZ 12V/20W",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P02CA0302E",
                "materialDescription": "ALBENDAZOL 400 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03AC0603P",
                "materialDescription": "MEDROXY PROGESTERONE ACETAT 150MG INJ IM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AR2702E",
                "materialDescription": "LAMIV/TENOF/DOLUTEGRA300/300/50 TAB B/90",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BBAG002",
                "materialDescription": "BAGBODY6H U-SHAPEDZIP WTE400MCS 150/100",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J04BA0101E",
                "materialDescription": "CLOFAZIMINE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AJ0401P",
                "materialDescription": "CABOTEGRAVIR 600MG /3ML VIAL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MICR005",
                "materialDescription": "MICROSCOPE OLYMPUS CX23 LED RFS1",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ROTA001",
                "materialDescription": "SEROLOGY ROTATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S03AA0801T",
                "materialDescription": "CHLORAMPHENICOL 0.5 % 10 ML EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DRUM004",
                "materialDescription": "DRUM FOR STERILISATION 16.5X15CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PUMP006",
                "materialDescription": "ELECTRIC BREAST PUMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPRA001",
                "materialDescription": "SPRAYER DESINFECTANT IK-1.5L HANDLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AG0104E",
                "materialDescription": "NEVIRAPINE 100MG/ML SUSPENSION 240ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CIRC007",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-30 MM (G)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400TABL004",
                "materialDescription": "AUTOPSY TABLE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200READ001",
                "materialDescription": "READING GLASSES+1.5 POWER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "H02AB0901E",
                "materialDescription": "HYDROCORTISONE SODIUM 100MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT054",
                "materialDescription": "BASIC DENTAL INSTRUMENTS SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BREA004",
                "materialDescription": "INFANT CPAP CIRCUIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AK0501E",
                "materialDescription": "BEDAQULINE 100 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10AE0102P",
                "materialDescription": "INSULATARD FLEXPEN 100IU/ML 5X3ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01EE0104E",
                "materialDescription": "SULFAMETHOX/TRIMETH(COTRIM)800/160MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C08CA0101E",
                "materialDescription": "AMLODIPINE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V06DX0103E",
                "materialDescription": "CORN SOYA BLEND PLUS (CSB++) 1KG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01XD0103E",
                "materialDescription": "METRONIDAZOLE 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MONI002",
                "materialDescription": "BP MONITOR  DIGITAL  UPPER ARM  SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0501R",
                "materialDescription": "DICLOFENAC 100MG SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D07AA0201T",
                "materialDescription": "HYDROCORTISONE ACETATE 1% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "H01BB0201P",
                "materialDescription": "OXYTOCIN 10UI INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03FA1102E",
                "materialDescription": "ETHINYLESTR+LEVONORGES150/30 28TAB/CYCLE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AK0101E",
                "materialDescription": "PYRAZINAMIDE 400MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MICR003",
                "materialDescription": "MIRROR UNIT FOR MICROSCOPE CX22",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GLUC003",
                "materialDescription": "GLUCOSE SOLUTION 50%",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400AUTO009",
                "materialDescription": "HORIZONTAL TABLE TOP AUTOCLAVE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BAGS002",
                "materialDescription": "BAG FOR SPECIMEN TRANSPORT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N02BE0102E",
                "materialDescription": "PARACETAMOL 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SWAB004",
                "materialDescription": "ALCOHOL SWABS (PREPAD)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J04AK0202E",
                "materialDescription": "ETHAMBUTOL 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400AGIT001",
                "materialDescription": "TOP-MIX VOLTEX (VORTEX AGITATOR)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CBOX001",
                "materialDescription": "INSULATED PU BOX 10L/40MM W/COOL PACK",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D04AB0106T",
                "materialDescription": "LIDOCAINE 15% SPRAY 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CTGM001",
                "materialDescription": "CARDIOTOCOGRAPHY MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AP0801E",
                "materialDescription": "SOFOSBUVIR 400MG TABLET B/28",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R03AC0201H",
                "materialDescription": "SALBUTAMOL 100MCG/DOSE SPRAY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AA0103E",
                "materialDescription": "CHLORPROMAZINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PUMP010",
                "materialDescription": "MEDICAL ELECTRIC SUCTION PUMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A11CA0102E",
                "materialDescription": "RETINOL 100MUI (VIT A) CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C03CA0101P",
                "materialDescription": "FUROSEMIDE 10MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AM0201E",
                "materialDescription": "RIFAMPICIN/ISONIAZID 150MG/75MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02BC0201E",
                "materialDescription": "PANTOPRAZOLE SODIUM 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AR2301E",
                "materialDescription": "ATAZANAVIR/RITONAVIR 300/100 MG TAB B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CIRC006",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-31 MM (F)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J05AG0401E",
                "materialDescription": "ETRAVIRINE 100 MG TAB B/120",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AF0105E",
                "materialDescription": "ZIDOVUDINE 10 MG/ML SYRUP 240ML B/1",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400TALL001",
                "materialDescription": "TALLY COUNTER SIX DIGITS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AD0301E",
                "materialDescription": "ETHIONAMIDE 125MG DISPERSIBLE TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0102E",
                "materialDescription": "ARTEMET/LUMEFANT 20/120MG TAB(6X2)(DISP)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02AA0104E",
                "materialDescription": "MORPHINE SURYP 250ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D02AF0103T",
                "materialDescription": "WHYTFIELD OINTMENT 50G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400BIPA001",
                "materialDescription": "BIPAP ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PLAT003",
                "materialDescription": "96 WELL PLATE  NON-TREATED SURFACE  NO L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J05AB0103E",
                "materialDescription": "ACYCLOVIR 800MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC011",
                "materialDescription": "STRAIGHT SMALL ARTERY FORCEPS 12.5CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01XD0101P",
                "materialDescription": "METRONIDAZOLE 500MG 100ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CA0101P",
                "materialDescription": "AMPICILLIN 500MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AR0101E",
                "materialDescription": "ZIDOVUDINE/LAMIVUDINE 60M/30 MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000931",
                "materialDescription": "C311 ANALYZER CLIN.CHEMISTRY &RO MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYG002",
                "materialDescription": "OXYGEN FLOW METER 6-60L PER MINUTE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC003",
                "materialDescription": "CURVED MOSQUITO FORCEPS 12CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IRON001",
                "materialDescription": "IRONER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PUMP001",
                "materialDescription": "INFUSION PUMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AA0106E",
                "materialDescription": "MORPHINE ORAL SOLUTION 5MG/5ML 500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P02BA0101E",
                "materialDescription": "PRAZIQUANTEL 600 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AJ0302E",
                "materialDescription": "DOLUTEGRAVIR 50MG TABLET B/90",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V06DX0102E",
                "materialDescription": "CORN SOYA BLEND PLUS (CSB+) 1KG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05CB0101P",
                "materialDescription": "SODIUM CHLORIDE 0.9% ISOTONIC SLN 500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MONI001",
                "materialDescription": "PATIENT MONITOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P02CF0101E",
                "materialDescription": "IVERMECTIN 3MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HEMO002",
                "materialDescription": "HEMOCUE® HB 301+ ANALYZER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01EE0102E",
                "materialDescription": "SULFAMETHOX/TRIMETH(COTRIMOX200/40MG SYR",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SPEC003",
                "materialDescription": "SPECULUM LARGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCIS007",
                "materialDescription": "HEAVY WIRE SCISSORS MULTI USE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D06BB0301T",
                "materialDescription": "ACICLOVIR CREAM 5% 10G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400BLOO009",
                "materialDescription": "HANDHELD BLOOD ANALYZER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CHAI001",
                "materialDescription": "BLOOD COLLECTION PLIABLE CHAIR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G03FA1101E",
                "materialDescription": "ETHINYL0.03MG +LEVONORG 0.15MG + PACEBO",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SHAR002",
                "materialDescription": "SHARP CONTAINER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AG0101E",
                "materialDescription": "NEVIRAPINE 10MG/ML(50MG/5ML) SUSP. 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AM0204E",
                "materialDescription": "RIFAMPICIN/ISONIAZID 75/50MG DISPERSIBLE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200TIME002",
                "materialDescription": "MECANICAL TIMER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RGHR001",
                "materialDescription": "SPARE PARTS KIT ROUGHRIDER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A12CB0101E",
                "materialDescription": "ZINC SULFATE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400WARM003",
                "materialDescription": "INFANT RADIANT WARMER + UPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LAMP003",
                "materialDescription": "INFANT BLUE PHOTOTHERAPY LAMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400THER002",
                "materialDescription": "MEDICAL THERMOMETER  DIGITAL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AF0701E",
                "materialDescription": "TENOFOVIR 300MG TAB B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M03AC0301P",
                "materialDescription": "VECURONIUM BROMIDE 4MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01GB0602P",
                "materialDescription": "AMIKACINE 500 MG/2ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04BA0202E",
                "materialDescription": "DAPSONE 100 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400COOL007",
                "materialDescription": "PCR-COOLER STARTER SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01DD0402P",
                "materialDescription": "CEFTRIAXONE 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CIRC001",
                "materialDescription": "CIRCUMSTRAINT NEWBORN IMMOBILIZER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PUMP002",
                "materialDescription": "FOOT OPERATED SUCTION PUMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYM001",
                "materialDescription": "FINGER PULSE OXYMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BPAN001",
                "materialDescription": "BED PAN",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPEC002",
                "materialDescription": "SPECULUM MEDIUM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LIGH001",
                "materialDescription": "MOBILE SURGICAL LIGHT(IN OPERATING ROOM)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CRUT026",
                "materialDescription": "COLOURS  AXIALLY CRUNCHES  S",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10AB0102P",
                "materialDescription": "ACTRAPID FLEXPEN 100IU/ML 5X3ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01DD0801E",
                "materialDescription": "CEFIXIME 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400COLL001",
                "materialDescription": "COLLAR CALENDAR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01AA0201E",
                "materialDescription": "DOXYCYCLINE 100 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400STRO002",
                "materialDescription": "STRETCHER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AR1203E",
                "materialDescription": "TENOFOVIR/LAMIVUDINE 300/300 MG TAB B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400WHEE010",
                "materialDescription": "ACTIVE WHEELCHAIR  300MM SEAT WIDTH",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC032",
                "materialDescription": "MC KIT OPTION 1 REUSABLE FORCEPS GUIDED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AK0801E",
                "materialDescription": "PRETOMANID 200 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03AC0301E",
                "materialDescription": "LEVONORGESTREL EC 0.75 MG TAB (2TABLETS)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FREE006",
                "materialDescription": "RAPID PLASMA FREEZER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYG004",
                "materialDescription": "OXYGEN ANALYZER (ULTRASONIC)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PIPE001",
                "materialDescription": "ELECTRONIC REPETITIVE PIPETTOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SPAT001",
                "materialDescription": "PERIOSTEAL SURGICAL SPATULA SS 150MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AE0501T",
                "materialDescription": "4-CHLORO-3 5-DIMETHYLPHENOL 99%",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C03CA0101E",
                "materialDescription": "FUROSEMIDE 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PIPE003",
                "materialDescription": "AUTOCLAVABLE DIGITAL MICROPIPET 10-100µL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BEDS002",
                "materialDescription": "STANDARD HOSPITAL BED/WATERPROOF MATTRES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200HYDR002",
                "materialDescription": "HYDRATED LIME (CAOH)  25KG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200ABSO002",
                "materialDescription": "ABSORBENT PAPER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N03AB0201E",
                "materialDescription": "PHENYTOIN 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400LIFT002",
                "materialDescription": "ELECTRIC LIFTING TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10BA0202E",
                "materialDescription": "METFORMIN 850MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SURG003",
                "materialDescription": "MINOR SURGERY KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FREE002",
                "materialDescription": "BIOMETRIC FREEZER -80°C",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STRO001",
                "materialDescription": "STRECHER ON TROLLEY WITH MATRESS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CRUT025",
                "materialDescription": "COLOURS  CRUTCHES  FOREARM PIECE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CABI002",
                "materialDescription": "PCR CABINET PCR800",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ERLE002",
                "materialDescription": "ERLENMEYER FLASKS 500ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CYLI003",
                "materialDescription": "OXYGEN CYLINDER 50 LITERS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BE0107R",
                "materialDescription": "PARACETAMOL 125MG SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S02AA1501T",
                "materialDescription": "CIPROFLOXACIN EYE DROP 0.3% 5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B01AA0303E",
                "materialDescription": "WARFARIN 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200RING001",
                "materialDescription": "RINGER LACTATE SOLUTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SCIS001",
                "materialDescription": "METZENBAUM DISSECTING SCISSOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IEHK002",
                "materialDescription": "(IEHK 2017 BASIC)MODULE RENEWABLE/EQUIPM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AC0101E",
                "materialDescription": "ISONIAZID 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0104E",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TABL(6X4)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01XX0802E",
                "materialDescription": "LINEZOLID 150MG DISPERSIBLE TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SPEC006",
                "materialDescription": "SPECULUM VAGINAL 100 X 35 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03FA0101P",
                "materialDescription": "METOCLOPRAMIDE 5MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AX1202E",
                "materialDescription": "DOLUTEGRAVIR 10MG DISPERSIBLE TAB B/90",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R06AD0201E",
                "materialDescription": "PROMETHAZINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PUMP007",
                "materialDescription": "PI-PUMP 10ML GREEN",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RACK003",
                "materialDescription": "RACK TEST TUBE 40 HOLES 25MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000319",
                "materialDescription": "ADHESIVE SCOTCH",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J05AE0801E",
                "materialDescription": "ATAZANAVIR 150MG CAPSULE B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200READ004",
                "materialDescription": "READING GLASSES + 3.00 POWER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SIEM002",
                "materialDescription": "SIEMENS ACCESSORY ID 2057",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYG003",
                "materialDescription": "OXYGEN CONCENTRATOR ACCESSORIES (TUBES)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02BC0101P",
                "materialDescription": "OMEPRAZOLE 40 MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MICR010",
                "materialDescription": "LED MICROSCOPY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0702E",
                "materialDescription": "DHPA 30/240MG DISPERS TAB(25X3)BLISTER",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CONC004",
                "materialDescription": "OXYGEN CONCENTATOR 5L DRIVE DEVILBISS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C01CA0301P",
                "materialDescription": "NOREPINEPHRINE(NORADRENAL)2MG/ML 2ML INJ",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V03AB2501P",
                "materialDescription": "FLUMAZENIL 0.5 MG VIAL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PUMP008",
                "materialDescription": "ELECTRIC DOUBLE BREAST PUMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AR0102E",
                "materialDescription": "LAMIVUDINE/ZIDOVUDIN 150/300 MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CRAD001",
                "materialDescription": "NEONATAL CRADLE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0701E",
                "materialDescription": "DHPA 20/160 MG DISPERSIBLE TAB(25X3)BLIS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400BEDM002",
                "materialDescription": "MOBILE COLLECTION BEDS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BEDS003",
                "materialDescription": "INTENSIVE CARE UNIT (ICU) BED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRAY002",
                "materialDescription": "INSTRUMENT TRAY 30X22X6CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AB0101E",
                "materialDescription": "ACICLOVIR 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CLAM001",
                "materialDescription": "MORGAN CLAMP-STAINLESS STEEL 3",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200VISO001",
                "materialDescription": "SELF-ASSEMBLY VISOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ECOC001",
                "materialDescription": "ECHOCARDIAC MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYG001",
                "materialDescription": "OXYGEN REGULATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STET001",
                "materialDescription": "STETHOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CONC005",
                "materialDescription": "OXYGEN CONCENTRATOR (10 LPM)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03AA0101P",
                "materialDescription": "ADRENALINE(EPINEPHRINE) 1MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AE0302E",
                "materialDescription": "RITONAVIR 100MG TABLET B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400RACK007",
                "materialDescription": "RACK 90 HOLES TUBES  5ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AJ0301E",
                "materialDescription": "DOLUTEGRAVIR 50MG TAB B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N06BC0101P",
                "materialDescription": "CAFFEINE CITRATE 10MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SCAL012",
                "materialDescription": "ELECTRONIC BALANCE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PODI001",
                "materialDescription": "PODIATRY CHAIR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A07AA0201E",
                "materialDescription": "NYSTATIN 100 000 UI SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PUMP011",
                "materialDescription": "PIPETTE PUMP  25ML RED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WARD001",
                "materialDescription": "HOSPITAL METALLIC WARD",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AF0106E",
                "materialDescription": "ZIDOVUDINE 10 MG/ML SYRUP 100ML B/1",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PHYS001",
                "materialDescription": "EXERCISE MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TABL005",
                "materialDescription": "PLASTIC TABLE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ISTA001",
                "materialDescription": "ISTAT ANALYZER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CYLI005",
                "materialDescription": "OXYGEN CYLINDERS WITH ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000927",
                "materialDescription": "WATER PURIFICAT(NADCC)1.67G TAB PAC-200",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000968",
                "materialDescription": "CHEMIST ANALZ(PICOLO XPRES)PORT 100-240V",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AB0101E",
                "materialDescription": "CYCLOSERINE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AK0103E",
                "materialDescription": "PYRAZINAMIDE 150MG DISPERSIBLE TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AK0502E",
                "materialDescription": "BEDAQULINE 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AB1601P",
                "materialDescription": "REMDESIVIR 100MG/VIAL INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DRUM010",
                "materialDescription": "MEDICAL DRUM 240X190CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CENT001",
                "materialDescription": "CLINICAL CENTRIFUGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P02CA0103E",
                "materialDescription": "MEBENDAZOLE 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AP5601E",
                "materialDescription": "SOFOS/VELPA/VOXIL(400/100/100)MG B/28TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L04AC0701P",
                "materialDescription": "TOCILIZUMAB 400MG/20ML  INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00002",
                "materialDescription": "VEKLURY(REMDESIVIR)LYOPHILIZED PWD 100MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03AE0401E",
                "materialDescription": "MULT.MICRONUTRIENT SUPP.(MMS) TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SCAL009",
                "materialDescription": "INFANT/ NEWBORN WEIGHT SCALE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02BC0503P",
                "materialDescription": "ESOMEPRAZOLE SODIUM 40MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "125NNNN440",
                "materialDescription": "0.45% SALINE SOLUTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MORT002",
                "materialDescription": "COMPACT MORTUARY COLD ROOM FOR 2 BODIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA1401E",
                "materialDescription": "MOXIFLOXACIN 400MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000970",
                "materialDescription": "MODULE GLUCOMETER 300(TESTS/LANCETS)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TECH001",
                "materialDescription": "TECHNICAL TOOL KIT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYG006",
                "materialDescription": "OXYGEN REGULATOR WITH HUMIDIFIER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10AB0101P",
                "materialDescription": "INSULIN HUMAN 100UI/ML INJ. FAST-ACTING",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CIRC009",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-24MM (M)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J01DH0201P",
                "materialDescription": "MEROPENEM 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400STET003",
                "materialDescription": "STETHOSCOPE PEDIATRIC",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GLUC001",
                "materialDescription": "GLUCOSE SOLUTION 5% 500 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03AC0303E",
                "materialDescription": "LEVONORGESTREL(MICROLUT)0.03MG28TAB/CYCL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BE0301P",
                "materialDescription": "ARTESUNATE 60 MG POWDER INJ WITH SOLVENT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400TORC001",
                "materialDescription": "TORCH LIGHTS/PEN TORCH",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AR0203E",
                "materialDescription": "LAMIVUDIN/ABACAVIR60/120MG DISP TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AB0401E",
                "materialDescription": "RIFABUTIN 150MG CAPSULES",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MORT001",
                "materialDescription": "MORTUARY FREEZER CABINET (4CABINETS)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400NEBU001",
                "materialDescription": "NEBULIZER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HEAT001",
                "materialDescription": "DIGITAL DRY BATHS/BLOCK HEATERS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400MICR009",
                "materialDescription": "REGULAR MICROSCOPE/LIGHT MICROSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TOUR001",
                "materialDescription": "ADULT TOURNIQUET",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "P03AX0102T",
                "materialDescription": "BENZYL BENZOATE LOTION 25 % fl 100ml",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SIEM001",
                "materialDescription": "SIEMENS ACCESSORY ID 2062",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRAN002",
                "materialDescription": "TRANSFORMER 220V-117V",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRAY003",
                "materialDescription": "KIDNEY TRAY  STAINLESS STEEL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN441",
                "materialDescription": "0.45% SALINE BAG(ON-BOARD INSTRUMENT)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200IEHK001",
                "materialDescription": "(IEHK 2017  BASIC) MODULE  MEDICINES",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400SLID001",
                "materialDescription": "SLIDE BOX",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SUCT001",
                "materialDescription": "SUCTION MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FETO001",
                "materialDescription": "DOPPLER FETOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LIGH006",
                "materialDescription": "HEAD LIGHT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BLOO008",
                "materialDescription": "SAHLI’S HEMOGLOBINOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200APRO003",
                "materialDescription": "DISPOSABLE APRON LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DMAC001",
                "materialDescription": "DIATHERMY MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA1203E",
                "materialDescription": "LEVOFLOXACIN 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A12AA0301P",
                "materialDescription": "CALCIUM GLUCONATE 10% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SYSM001",
                "materialDescription": "SYSMEX XN 330 MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A11CA0103E",
                "materialDescription": "RETINOL 200MUI (VIT A) CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "H02AB0601E",
                "materialDescription": "PREDNISOLONE 5 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C09AA0201E",
                "materialDescription": "ENALAPRIL 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DELI001",
                "materialDescription": "DELIVERY KIT REUSABLE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03BB0101E",
                "materialDescription": "BUTYLSCOPOLAMINE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200IEHK007",
                "materialDescription": "(IEHK 2017 SUPPLEMENTAR)MODULE RENEWABLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J05AR1004E",
                "materialDescription": "LOPINAVIR/RITONAVIR 100/25MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AM0502E",
                "materialDescription": "RIFAMP/ISONIAZID/ PYRAZI 75/50/150MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AP0701E",
                "materialDescription": "DACLATASVIR 60MG TABLET B/28",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J06BB0401P",
                "materialDescription": "HEPATITIS B IMMUNOGLOBULIN 180IU/1ML(HBV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01GB0301P",
                "materialDescription": "GENTAMICIN 40MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DRES002",
                "materialDescription": "INSTRUMENT SET FOR REMOVING SUTURES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TEAR001",
                "materialDescription": "MEDICAL INSTRUMENTS FOR REPAIR OF TEARS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WASH004",
                "materialDescription": "BARRIER WASHER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400AUTO007",
                "materialDescription": "AUTOCLAVES  50L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000988",
                "materialDescription": "CHLORINE 65-20KGS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400PLAS003",
                "materialDescription": "PLASTIC TRANSPORT KIT (TRIPLE PACKAGING)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000990",
                "materialDescription": "ANTI FOG SOLUTION 100ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "H02AB0201P",
                "materialDescription": "DEXAMETHASONE 4MG/ML 1ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AE1001E",
                "materialDescription": "DARUNAVIR 600MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0704E",
                "materialDescription": "DHPA  FDC 40/320 MG TABLET  12TAB/PACK",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400LIFT001",
                "materialDescription": "HYDRAULIC LIFTING TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G03XB5101E",
                "materialDescription": "MIFEPRISTN/MISOPROS 200MG/200MCG B/5TABS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400TROL004",
                "materialDescription": "TRANSPORTATION TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HANG001",
                "materialDescription": "HIGH MOUNT FOOTREST HANGER FOR STANDARD",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B01AB0501P",
                "materialDescription": "ENOXAPARIN 4000 UI 40MG/0.4ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC004",
                "materialDescription": "STRAIGHT MOSQUITO FORCEPS 12CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000350",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TAB (6X2)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CF0202E",
                "materialDescription": "CLOXACILLIN 250MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CA0102P",
                "materialDescription": "AMPICILLIN 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03AC0601P",
                "materialDescription": "MEDROX PROGEST ACETAT+SYRING150MG INJ IM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400AUTO008",
                "materialDescription": "AUTOCLAVE  247L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B03AD0103E",
                "materialDescription": "FERROU SULF 200MG/FOLIC AC 0.4MGTABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC035",
                "materialDescription": "TISCHLER BIOPSY FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AG0102E",
                "materialDescription": "VALPROIC ACID 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V07AV0102T",
                "materialDescription": "CAMPHER 10% OINTMENT 50G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200ABSO004",
                "materialDescription": "BED PADS ABSORBENT 58.4X58.4CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ENDO001",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 3",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DTRO001",
                "materialDescription": "DRUG DISPENSING TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01BB0202P",
                "materialDescription": "LIDOCAINE 2% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MONI008",
                "materialDescription": "BP MONITOR  DIGITAL  WRIST",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V06CA0102E",
                "materialDescription": "THERAPEUTIC MILK - F75 CAN 400G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CARD002",
                "materialDescription": "CARDIO-RESPIRATORY MONITOR FOR NEONATE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000845",
                "materialDescription": "TOP TABLE CENTRIFUGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCAL006",
                "materialDescription": "SCOUT PRO SERIES COMPACT SCALE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPRA007",
                "materialDescription": "SPRAYER DISINFECTANT 12 LITERS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0602E",
                "materialDescription": "PYRO/ART 60/20MG GRAN/SUSPE(30X3)SACHETS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FREE009",
                "materialDescription": "MEDICAL FREEZER -30°C",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A11HA0203E",
                "materialDescription": "PYRIDOXINE (VIT B6) 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT049",
                "materialDescription": "DENTAL CHAIR WITH ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B03AD0106E",
                "materialDescription": "FERROUS SULFATE 200MG+FOLIC ACID 0.4MG;",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D08AG0202T",
                "materialDescription": "POVIDONE-IODINE 10% SOLUTION 120ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V03AB1501P",
                "materialDescription": "NALOXONE 400µG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CONC001",
                "materialDescription": "OXYGEN CONCENTRATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G03AC0302E",
                "materialDescription": "LEVONORGESTREL(MICROLUT)0.03MG35TAB/CYCL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BE0103E",
                "materialDescription": "PARACETAMOL 100 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A12CC0201P",
                "materialDescription": "MAGNESIUM SULPHATE 50% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PLAT003",
                "materialDescription": "SIZING PLATE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AR1301E",
                "materialDescription": "DOLUT/ABA/LAMV(5/60/30)MG DISP TAB B/180",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CRUT024",
                "materialDescription": "ELBOW CRUTCH ARMREST ADJUST.AND ALM.PIP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0501P",
                "materialDescription": "DICLOFENAC 75MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01FA1003E",
                "materialDescription": "AZITHROMYCIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CIRC005",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-32 MM ( E)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200INFR001",
                "materialDescription": "INFRARED HEAD THERMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AX0801E",
                "materialDescription": "RALTEGRAVIR 400MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01BA0103T",
                "materialDescription": "DEXAMETHASONE 0.1% EYE DROPS 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400EBED003",
                "materialDescription": "ELECTRONIC BED WITH WEIGHING SCALE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPRA004",
                "materialDescription": "BACK SPRAYER PUMP  15L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05XA0201P",
                "materialDescription": "SODIUM BICARBONATE 8.4% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400INCU003",
                "materialDescription": "MOBILE INFANT INCUBATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400VENT002",
                "materialDescription": "NEONATAL MECHANICAL VENTILATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CRUT027",
                "materialDescription": "AXIALLY CRUNCHES  SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PLAT002",
                "materialDescription": "12-WELL-PLATE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AC0102E",
                "materialDescription": "ISONIAZID 300MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01XD0101E",
                "materialDescription": "METRONIDAZOLE 125MG/5ML SUSPENSION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SPRA002",
                "materialDescription": "SPRAYER DESINFECTANT IK-2L HANDLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRAY004",
                "materialDescription": "INCUBATION TRAY WITH COVER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SHEL001",
                "materialDescription": "STAINLESS STEEL SHELF",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A07CA0101E",
                "materialDescription": "ORAL REHYDRATATION SALT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400BUBB001",
                "materialDescription": "BUBBLE CPAP SYSTEM+ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRUM011",
                "materialDescription": "DRUM FOR STERILISATION 22.86 X 22.86CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200READ003",
                "materialDescription": "READING GLASSES ADJUSTABLE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DISS003",
                "materialDescription": "DISSECTING SINK",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TROL005",
                "materialDescription": "INSTRUMENT TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AD0103E",
                "materialDescription": "HALOPERIDOL 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400TRAC001",
                "materialDescription": "DECOMPRESSION AND TRACTION TABLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRES001",
                "materialDescription": "INSTRUMENT SET FOR DRESSING",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400INCU002",
                "materialDescription": "INFANT INCUBATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0703E",
                "materialDescription": "DHPA 20/160 MG TAB 3 BLISTER/COATED TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC042",
                "materialDescription": "FORCEPS POLYPROPYLENE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C03AA0301E",
                "materialDescription": "HYDROCHLOROTHIAZIDE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04BA0102E",
                "materialDescription": "CLOFAZIMINE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GLUM001",
                "materialDescription": "GLUCOMETER MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CA0405E",
                "materialDescription": "AMOXICILLIN 250MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D08AG0206T",
                "materialDescription": "POVIDONE-IODINE 10% SOLUTION 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AP5501E",
                "materialDescription": "SOFOS/VELPA(400/100)MG TABLET B/28TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400LIPI001",
                "materialDescription": "LIPID PROFILE MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01XX0801E",
                "materialDescription": "LINEZOLID 600MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200READ005",
                "materialDescription": "READING GLASSES + 2.5 POWER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TUBE001",
                "materialDescription": "4-WAY MICROTUBE RACK 50 PLACES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CF0201P",
                "materialDescription": "CLOXACILLIN 500MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BBAG001",
                "materialDescription": "BAG BODY U-SHAPEDZIP WTE 400MCS 230/100",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400LARY001",
                "materialDescription": "LARYNGOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AC5101E",
                "materialDescription": "RIFAPENTIN/ISONIAZID 300/300 MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400GLAS002",
                "materialDescription": "GLASS BREAKER LOW FORM 40ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CONC002",
                "materialDescription": "OXYGEN CONCENTRATOR FILTER BOX",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AP0101E",
                "materialDescription": "RIBAVIRIN 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200ENDO004",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 4.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "D07AC0105T",
                "materialDescription": "BETAMETHASONE VALERATE 0.1% OINTMENT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11BA0102E",
                "materialDescription": "MULTIVITAMIN SYRUP 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AK0602E",
                "materialDescription": "DELAMANID 25MG DISPERSIBLE TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A07CA0102E",
                "materialDescription": "RESOMAL 42G SACHET FOR 1L/CAR-100",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DERM001",
                "materialDescription": "DERMATOME MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DELI003",
                "materialDescription": "DELIVERY SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10BA0201E",
                "materialDescription": "METFORMIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT052",
                "materialDescription": "DENTAL X-RAY MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BBAG005",
                "materialDescription": "BODY BAG ADULD SIZE 250CMX120CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J05AF1001E",
                "materialDescription": "ENTECAVIR 0.5MG TABLET BOX/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200APRO002",
                "materialDescription": "DISPOSABLE APRON WHITE XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400MIXE004",
                "materialDescription": "ROLLER MIXER MX-T6-S",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D11AC0601T",
                "materialDescription": "POVIDONE IODINE 10% 100ML SOLUTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400BEDS001",
                "materialDescription": "HOSPITAL STANDARDS BEDS-2 CRANKS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FUNN002",
                "materialDescription": "POWDER FUNNEL DIAMETER 100MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RACK001",
                "materialDescription": "MECHANICAL FREEZER RACK",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01XD0104E",
                "materialDescription": "METRONIDAZOLE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400EBED002",
                "materialDescription": "HYDRAULIC DELIVERY BED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03BA0102P",
                "materialDescription": "ATROPINE 1MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D08AG0201T",
                "materialDescription": "POVIDONE-IODINE 10% SOLUTION 200ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC024",
                "materialDescription": "FORCEPS BIOPSY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPEC001",
                "materialDescription": "SPECULUM SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CESA001",
                "materialDescription": "CESARIAN SECTION KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B02AA0201P",
                "materialDescription": "TRANEXAMIC ACID 500MG/5ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BIOH025",
                "materialDescription": "6X9 SPECIMEN SHIELD BIOHAZARD TRANS BAGS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "P01BF0101E",
                "materialDescription": "ARTEMET/LUMEFANT 20/120MG TAB(6X1)(DISP)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04BA5102E",
                "materialDescription": "MDT-COMBI CHILD(RIFAMP/CLOFAZIMI/DAPSON)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HAEM001",
                "materialDescription": "HAEMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400COLP001",
                "materialDescription": "COLPOSCOPY MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200READ002",
                "materialDescription": "READING GLASSES + 2.00 POWER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J07BG0101P",
                "materialDescription": "RABIES VACCINE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CR0202E",
                "materialDescription": "AMOXICILLIN 500MG + CLAVULANIC ACID 125M",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400BIOS001",
                "materialDescription": "BIOSAFETY CABINET CLASS III",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PUMP003",
                "materialDescription": "SYRINGE PUMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V06CA0101E",
                "materialDescription": "THERAPEUTIC MILK - F100 CAN 400G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03AD0102E",
                "materialDescription": "FERROU SULF 200MG/FOLIC AC 0.25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AB0201E",
                "materialDescription": "RIFAMPICINE 150MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200WATE002",
                "materialDescription": "WATER FOR INJECTION 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10AE0101P",
                "materialDescription": "INSULIN HUM 100UI/ML INJ. LONG-ACTING",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BE0108P",
                "materialDescription": "PARACETAMOL 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400TRAY001",
                "materialDescription": "TRAY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HOLD003",
                "materialDescription": "PLATINUM LOOP HOLDER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BABY003",
                "materialDescription": "LENGTH/HEIGHTBOARD BABY/CHILD SET-2",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CORN001",
                "materialDescription": "CORNEA HOLDER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000071",
                "materialDescription": "KIDNEY DISHES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V08AB0203E",
                "materialDescription": "IOHEXOL 350MG I/ML  100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400ARMR001",
                "materialDescription": "ARMREST",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000969",
                "materialDescription": "THERMOSCANNER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH373",
                "materialDescription": "MIXER (1/PKG)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AK0201E",
                "materialDescription": "ETHAMBUTOL 400MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PMAC002",
                "materialDescription": "CONTINUOUS PASSIVE MOTION MACHINES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRIK001",
                "materialDescription": "TRIKE ATTACHMENT SET (LDSC)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R01BA5304E",
                "materialDescription": "PCT/PSDEPHRNHCL/CHLORP MALEAT(COLDCAP)CP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AR1005E",
                "materialDescription": "LOPINAVIR/RITONAVIR 200/50MG TAB B/120",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CABL001",
                "materialDescription": "CABLE CONNECTORS FOR VENTILATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC034",
                "materialDescription": "STAINLESS STEEL HEMOSTATIC FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A11AA0101E",
                "materialDescription": "MICRONUTRIENT POWDER/PAC-30SACH (MNPS)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BBAG003",
                "materialDescription": "BODY BAG4H U-S Z P W 300UM 150X100CM PED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J05AR1201E",
                "materialDescription": "ATAZANAVIR/RITONAVIR 300/100 MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A04AA0104P",
                "materialDescription": "ONDANSETRON INJECTION 4MG/2ML  2ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11HA0202E",
                "materialDescription": "PYRIDOXINE (VIT B6) 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000932",
                "materialDescription": "MEDICAL DRUM 200 X 200MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN053",
                "materialDescription": "CEFAZOLIN 1 G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N06BC0102P",
                "materialDescription": "CAFFEINE CITRATE 10MG/ML ORAL SOLUTI 5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AF0101E",
                "materialDescription": "CARBAMAZEPINE 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BBAG004",
                "materialDescription": "BODY BAG 6H U-S Z P W 300UM 150X100CM AD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400MONI009",
                "materialDescription": "BP MONITOR  DIGITAL  UPPER ARM  LARGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400COOL006",
                "materialDescription": "COOL BOXES FOR MULTIPURPOSE TRANSPORT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G03AC0602P",
                "materialDescription": "MEDROXYPROG ACET104MG/0.65ML INJ.(SAYANA",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400WELD002",
                "materialDescription": "STERIL CONECTIN DEVIC/STERIL WELDERTSDII",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05XA0202P",
                "materialDescription": "SODIUM BICARBONATE POWDER 50G MOUTH WASH",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AR0202E",
                "materialDescription": "ABACAVIR/LAMIVUDINE 600/300 MG TAB B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400THER004",
                "materialDescription": "DIGITAL MINI MAX THERMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V06CA0124E",
                "materialDescription": "FORTFD.BL.FLO MOTHER1.5KG(SHISHA KIBONDO",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CA0406E",
                "materialDescription": "AMOXICILLIN DISPERSIBLE 125 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400JARS001",
                "materialDescription": "STAINLESS STEEL JAR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT055",
                "materialDescription": "DENTAL EXTRACTION INSTRUMENTS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400XRAY001",
                "materialDescription": "DIRECT DIGITAL X-RAY MACHINE WITH ITS AC",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A04AA0101E",
                "materialDescription": "ONDANSETRON 4MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PLAT004",
                "materialDescription": "PLATE INSTRUMENT 36 X 24 X 1.5CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J04AK0601E",
                "materialDescription": "DELAMANID 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AM0601E",
                "materialDescription": "RIF/ISON/PYRAZ150/75/400MG+ETHA275MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AD0101E",
                "materialDescription": "PROTHIONAMIDE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AR2701E",
                "materialDescription": "LAMIV/TENOF/DOLUTEGRA300/300/50 TAB B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400IUDI001",
                "materialDescription": "IUD INSERTION AND REMOVAL KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CHAR002",
                "materialDescription": "INTERNATIONAL CHARGER (UK)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BOWL002",
                "materialDescription": "MIXING BOWLS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN499",
                "materialDescription": "METALIC LOOP WITH HOLDER  NON STERILE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200MICR005",
                "materialDescription": "MICROSCOPE CX22 OBJECTIV 4X10X40X100X",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B01AA0301E",
                "materialDescription": "WARFARIN 1MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A03BB0101P",
                "materialDescription": "BUTYLSCOPOLAMINE 20MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PIPE004",
                "materialDescription": "REPEATER PIPETTE RITTER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPEP001",
                "materialDescription": "SPECTRONIC 20D SPECTROPHOTOMETER 220V",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SEKG001",
                "materialDescription": "EXERCISE STRESS EKG MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B03BB0102E",
                "materialDescription": "FOLIC ACID 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BEAR001",
                "materialDescription": "6202 BEARING",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "P01BF0103E",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TAB (6X3)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400ANAE001",
                "materialDescription": "ANAESTHESIA MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G02AD0601E",
                "materialDescription": "MISOPROSTOL 200MCG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V06DX0101E",
                "materialDescription": "READY-TO-USE THERAPEUTIC FOODS (RUTF) 92",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400PIPE002",
                "materialDescription": "FISHER BRAND REPEATING PIPETTER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AE0301E",
                "materialDescription": "RITONAVIR 100MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400AUTO006",
                "materialDescription": "AUTOCLAVE  24L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BREA006",
                "materialDescription": "CPAP MASK  CHILD",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TGCN001",
                "materialDescription": "TABLE GARBAGE CAN BAG 25X25CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WARM002",
                "materialDescription": "FLUID WARMER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA1204E",
                "materialDescription": "LEVOFLOXACIN 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HBAC001",
                "materialDescription": "HBAC1 MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BIOS002",
                "materialDescription": "BIOSAFETY CABINET CLASS II",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RACK006",
                "materialDescription": "RACK TUBE (FISHER BRAND POXYGRID)  48 PL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AE0802E",
                "materialDescription": "ATAZANAVIR 200MG CAPSULE B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02BC0101E",
                "materialDescription": "OMEPRAZOLE 20MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CIRC008",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-28MM (I)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J05AE1002E",
                "materialDescription": "DARUNAVIR 600MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A07AA0701P",
                "materialDescription": "AMPHOTERICIN B 50MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J02AC0103E",
                "materialDescription": "FLUCONAZOLE 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A12CC0202P",
                "materialDescription": "MAGNESIUM SULFATE 50% INJECTION 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400GYNE004",
                "materialDescription": "OBSTETRIC SURGICAL KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STIR001",
                "materialDescription": "ROUND STIR BAR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0601E",
                "materialDescription": "PYRO/ART 180/60MG FLM-COAT TAB(30X3)BLIS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MICR004",
                "materialDescription": "MIRROR UNIT  CH20-MM CH20",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCAL011",
                "materialDescription": "TOP LOADING BALANCE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A12CB0102E",
                "materialDescription": "ZINC SULFATE 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MIXE005",
                "materialDescription": "NUTATING MIXER 230V 50/60HZ",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400GLUC001",
                "materialDescription": "SD CODE FREE GLUCOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC010",
                "materialDescription": "NEEDLE HOLDER FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AG0304E",
                "materialDescription": "EFAVIRENZ 200MG TAB B/90",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01EE0103E",
                "materialDescription": "SULFAMETHOX/TRIMETH(COTRIMOX)400/80MGTAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT053",
                "materialDescription": "DENTAL FILING INSTRUMENTS SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B03AD0301E",
                "materialDescription": "FERROUS SULFATE/FOLIC ACID/ASCORBIC ACID",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CA0404E",
                "materialDescription": "AMOXICILLIN 500MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MICR006",
                "materialDescription": "BINOCULAR LIGHT MICROSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200APRO006",
                "materialDescription": "DISPOSABLE PLASTIC APRON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400ASPM001",
                "materialDescription": "ASPIRATOR MACHINE WITH ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BE0101P",
                "materialDescription": "PARACETAMOL 10 MG/ML SOLUTION FOR INFUSI",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AA0102E",
                "materialDescription": "CHLORPROMAZINE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B01AD0201P",
                "materialDescription": "ALTEPLASEI NJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CR0501P",
                "materialDescription": "PIPERACILLIN / TAZOBACTAM 4.5G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400RACK005",
                "materialDescription": "FOAM TUBE RACK 22.9X13.3X4.4CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200EECG005",
                "materialDescription": "ECG GEL 250 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "M01AE0101E",
                "materialDescription": "IBUPROFEN 100MG/5ML SYRUP 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11GA0102E",
                "materialDescription": "ASCORBIC ACID 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A04AA0103P",
                "materialDescription": "ONDANSETRON 2MG/ML INJECTION 4ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00031",
                "materialDescription": "ZITHROMAX 250MG HFC 1X6 BLST GH",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A12BA0102P",
                "materialDescription": "POTASSIUM CHLORIDE 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SPHY002",
                "materialDescription": "PEDIATRIC SPHYGNOMANOMETER ANEROID",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00083",
                "materialDescription": "RUXIENCE 10MG/ML SSOL 1X10ML GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R01BA5302E",
                "materialDescription": "PAIDOTERIN 100ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05BA0305P",
                "materialDescription": "GLUCOSE 50% 50 ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200DIAL006",
                "materialDescription": "DIALYSIS KIT DIALYSER 15H",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DIAL008",
                "materialDescription": "DIALYSIS KIT DIALYSER 19H",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "B01AC5601E",
                "materialDescription": "BUFFERED PILL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HEMO003",
                "materialDescription": "HEMOGLOBIN METER(FASTEP HB MACHINE)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BEDF001",
                "materialDescription": "FIXED SITE COLLECTION BEDS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PILL001",
                "materialDescription": "PILLOWS FOR BED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "300NNNN023",
                "materialDescription": "RING LOCK KNEE JOINT/LATER BAR 21MM PAIR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CHLO001",
                "materialDescription": "CHLORIMETER/PH METER/CHLORINE POLLTESTER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYG005",
                "materialDescription": "OXYGEN FLOW METER WITH HUMIDIFIER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000813",
                "materialDescription": "ROCHESTER-PEAN FORCEPS CURVED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400THOR001",
                "materialDescription": "THORACOTOMY SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FREE008",
                "materialDescription": "LAB REFRIGERATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TAPE009",
                "materialDescription": "ADHESIVE PLASTER 2.5CM X 5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "",
                "materialDescription": "SERD",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "TRUMP",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "IGNC",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "Courier",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "SOO GOOD SOO GOOD",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "INYANGE",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "JULIAN",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "ANGE",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "PROMESSE",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "JOHN KATIKU",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "med",
                "materialType": null
            },
            {
                "npcCode": "TBD0000059",
                "materialDescription": "PINCE EN COEUR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ACCU001",
                "materialDescription": "ACCUE CHECK ACTIVE STRIPS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "P01BF0705E",
                "materialDescription": "DHPA  FDC  80/640 MG TABLET(25X6)BLISTER",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C09AA0302E",
                "materialDescription": "LISINOPRIL 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400COOL001",
                "materialDescription": "COOLER BOXES FOR WHOLE BLOOD TRANSPORT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400COOL003",
                "materialDescription": "COOLER BOXES FOR PACKED RED BLOOD CELL T",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400COOL004",
                "materialDescription": "COOL BOXES FOR CRYOPRECIPITATE TRANSPORT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400COOL005",
                "materialDescription": "COOL BOXES FOR FRESH FROZEN PLASMA TRANS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J02AC0105E",
                "materialDescription": "FLUCONAZOLE 200MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M01AB0502P",
                "materialDescription": "DICLOFENAC 25MG/ML 3ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400WALK001",
                "materialDescription": "COLOURS  WALK CHILD",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WALK002",
                "materialDescription": "COLOURS  WALK ADULT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01XA0302P",
                "materialDescription": "OXALIPLATIN 50MG/10ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00054",
                "materialDescription": "OXALIPLATIN INJ USP 100MG SSOL 1X20ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01XA0101P",
                "materialDescription": "VANCOMYCIN 500MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01AA0901T",
                "materialDescription": "TETRACYCLINE 1% EYE OINTMENT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01FA0101E",
                "materialDescription": "ERYTHROMYCIN 125MG/5ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HIPR001",
                "materialDescription": "TOTAL HIP INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HIPR002",
                "materialDescription": "STEM/BIPOLAR HIP INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01CA0101T",
                "materialDescription": "DEXAMETHASONE 0.35% + NEOMYCIN 1% EYE DR",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01BB0102P",
                "materialDescription": "HYPERBARIC BUPIVACAIN 0.5% 4ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05BB0201P",
                "materialDescription": "COMP.SO.LAC B.P(RINGER LACTAT INF)500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05BA0302P",
                "materialDescription": "GLUCOSE 10% ISOTONIC SOLUTION 250 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M03AC0302P",
                "materialDescription": "VECURONIUM BROMIDE 10MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AG0103E",
                "materialDescription": "VALPROIC ACID 300MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200TAPE016",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN063",
                "materialDescription": "HIV AG/AB COMBO  ALINITY I (1200) 2X600",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN092",
                "materialDescription": "ABSOLUTE ETHANOL  ANALYTICAL GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH331",
                "materialDescription": "ICT URINE CALIBRATOR (ARCHITECT CC)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TAPE011",
                "materialDescription": "ELASTIC ADHESIVE BANDAGE 10CM X 4.5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM016",
                "materialDescription": "STROMATOLYSER-4DL 2L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200LLIN001",
                "materialDescription": "L. L.I NET 190X180X170CM PBO RECT WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH160",
                "materialDescription": "CLINICAL CHEMISTRY CONTROL 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "B05BB0202P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "135NNNN004",
                "materialDescription": "ACETIC ACID HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE003",
                "materialDescription": "COVERALL CATIII T4/5/6 HOODED SU WHITE S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200RESE001",
                "materialDescription": "REAGENT RESERVOIR 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "105NNNN014",
                "materialDescription": "SEROLOGICAL PIPET(FISHERBRAND)STERL 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH040",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BBLL001",
                "materialDescription": "BBL MGIT BARCODED LABELS ROLL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH041",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE RED 38 X 48\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM019",
                "materialDescription": "SYSMEX DCL CELLPACK 20L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN056",
                "materialDescription": "CEFOTAXIME 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200APRO008",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN408",
                "materialDescription": "COLUMBIA BLOOD AGAR BASE POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400SEAL003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE029",
                "materialDescription": "MULTI-DISPENSING PIPTETTE (30 - 300 µL)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN001",
                "materialDescription": "HALOPERIDOL  REF. STD POWDER 2 X 60 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001090",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN162",
                "materialDescription": "SALMONELLA H:D",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001113",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100GANA080",
                "materialDescription": "EXTRA CLEANING SOLUTION 2X250ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400RHKT004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000329",
                "materialDescription": "VITEK 2 GP TEST KIT GRAM+COCCI.ID.CARDS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE022",
                "materialDescription": "MICROTUBE WHITE 1.5ML NS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CANE001",
                "materialDescription": "COLOURS  CANE BLIND (20 PIECES/BOX)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUNS002",
                "materialDescription": "TUNIC+TROUSERS SURG WOVEN REUSABLE  M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110HEMO005",
                "materialDescription": "HEMOCUE CLEANER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1009",
                "materialDescription": "BIL-D GEN.2  100TESTS ",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN077",
                "materialDescription": "ANTI-HCV RF CONTROLS (ALINITY I)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN090",
                "materialDescription": "XYLENE (MIXTURE OF ISONERS) ?98.5% 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "D01AC0204T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200TUBE008",
                "materialDescription": "K2EDTA PEDIATRIC TUBES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN247",
                "materialDescription": "GREEN FOOD COLORING",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400LAPA012",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUCT013",
                "materialDescription": "SUCTION TUBE CH 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN097",
                "materialDescription": "BRUCELOSIS NGTV FREZ-DRIED SERM 1ML VIAL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN095",
                "materialDescription": "TUBE.CENT PP 50ML STER CONICAL BOT.S.CAP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400SUCT003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AX0901T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200TIPS001",
                "materialDescription": "STERILE TIPS 1000UL WITH AEROSOL BARRIER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE131",
                "materialDescription": "ISE CLEANING SOLUTION SYS CLEAN 5X100ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK034",
                "materialDescription": "NEBULIZER MASK WITH TUBING PED ELONGAT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1034",
                "materialDescription": "GLUCOSE 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE008",
                "materialDescription": "COVERALL POLYESTER YELLOW DISP 82/M2  M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3157",
                "materialDescription": "CO2 TRAP CT2 INCL. VENT FILTER(1500 L/H)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400EECG001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN064",
                "materialDescription": "ALINITY PRE-TRIGGER SOLUT-RF",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN044",
                "materialDescription": "HAIN GENOTYPE MYCOBACTERIUM CM 2.0",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ENDO006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "130ABBO008",
                "materialDescription": "96-WELL OPTICAL REACTION PLATES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH159",
                "materialDescription": "CLINICAL CHEMISTRY CONTROL 1",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CIRC012",
                "materialDescription": "MALE CIRCUMCISION KIT SINGLE USE STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BRUS003",
                "materialDescription": "BRUSH GLASSWARE STAINLESS STEEL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN031",
                "materialDescription": "DEA BUFFER PHOSPHATASE SUBS 5XCONC 100ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN062",
                "materialDescription": "ANTI-HCV RF  ALINITY I (1000) 2X500",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ETHI002",
                "materialDescription": "ETHIDIUM BROMIDE 1% SOLUTION  5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE009",
                "materialDescription": "CRYOTUBE 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN066",
                "materialDescription": "ALINITY I PROBE CONDITIONING SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN024",
                "materialDescription": "GOWN AAMI LEVEL3 NON STERILE SIZE XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CRYO006",
                "materialDescription": "CRYOTUBE SCREW CAP FLAT BOTTOM 2ML STERL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN095",
                "materialDescription": "BUFFERED BRUC. ANTIGN(ROS BENG TEST)KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001091",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUCT014",
                "materialDescription": "SUCTION TUBE CH 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TIPS007",
                "materialDescription": "DISPOSABLE TIPS (DITIS): 200 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN015",
                "materialDescription": "SULPIRIDE  REF. STD POWDER 100 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA063",
                "materialDescription": "MULTICALIBRATOR 10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO006",
                "materialDescription": "200 ML REAGENT VESSELS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV014",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN171",
                "materialDescription": "ALL PREP POWr FEC PRO DNA/RNA KIT/50TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SPEC002",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TIPS006",
                "materialDescription": "TIP HIGH VOL  1ML WITH FILTER  COBAS4800",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH055",
                "materialDescription": "ARCHITECT CC ALKALINE WASH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE015",
                "materialDescription": "SINGLE CHANNEL PIPETTE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1065",
                "materialDescription": "PROBE   SET OF 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DISC001",
                "materialDescription": "DISCOLORATION SOLUTION 1ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200LANC001",
                "materialDescription": "STERILE LANCET",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU009",
                "materialDescription": "VACUTAINER TUB13X75MM RED CLOT ACTIV 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN193",
                "materialDescription": "SALMONELLA POLYVALENT OMA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400VENT004",
                "materialDescription": "VENTILATOR ICU XME C3 WITH ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200UTER002",
                "materialDescription": "UTERINE PELVIS MODEL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN003",
                "materialDescription": "1-HEXANESULFONIC ACID SODIUM SALT HPLC G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GAKE002",
                "materialDescription": "EXATROL P LEVEL 2  10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400TROL007",
                "materialDescription": "TROLLEY FOR OXYGEN CYLINDER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN035",
                "materialDescription": "HIV STAT PAK ESSAY TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1012",
                "materialDescription": "CFAS 12X3ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PLAT001",
                "materialDescription": "EXTRACTION PLATE 2.0ML C4800 DEEP WELL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3013",
                "materialDescription": "ASLO TQ  150TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN074",
                "materialDescription": "ANTI-HCV RF CALIBRATORS (ALINITY I)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV033",
                "materialDescription": "GLOVES SURGICAL STERILE NITRILE UU T 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TIPS011",
                "materialDescription": "960 CONDUCTIVE DISPOSABLE TIPS 300µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1004",
                "materialDescription": "ALBUMIN BCG 400T COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1049",
                "materialDescription": "ISE SODIUM ELECTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FALC003",
                "materialDescription": "FALCON TUBES DRY",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE027",
                "materialDescription": "TUBE 11.5ML 100X15.7MM PP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NALG001",
                "materialDescription": "NALGENE CONTAINER(VERY SMALL SIZE)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200HMEA001",
                "materialDescription": "HEAT MOISTURE EXCHANGER  AERO-SAT 2 STR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE014",
                "materialDescription": "MICROPIPETTE ADJUSTABLE 100 - 1000 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001092",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100NNNN006",
                "materialDescription": "FLUPENTIXOL  REF. STD POWDER 100 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400STAP004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CIRC011",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-20MM (Q)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3141",
                "materialDescription": "SAMPLE CLEANER 1  COBAS C  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1010",
                "materialDescription": "BIL-T GEN.3  400TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN438",
                "materialDescription": "API 20 E REAGENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE006",
                "materialDescription": "COVERALL CATIII T 4/5/6 HD SU WHITE XXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN003",
                "materialDescription": "LEVOMEPROMAZINE  REF. STD PDER 4X30 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1075",
                "materialDescription": "URISYS THERMO-PRINTER PAPER PC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200APRO007",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130GXPT001",
                "materialDescription": "XPERT HIV-1QUAL CE-10 KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUNS001",
                "materialDescription": "TUNIC+TROUSERS SURG WOVEN REUSABLE  S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN010",
                "materialDescription": "AURAMINE O",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400CLIP001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GLOV009",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDERED 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CARR003",
                "materialDescription": "AS SET CARRIER SPARE BARCODE A 4 TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ023",
                "materialDescription": "GAUZE NON-STERILE 10CMX10CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN002",
                "materialDescription": "CARBAMAZEPINE  REF. STD POWDER 1G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4007",
                "materialDescription": "COBAS 4800 WASTE BAG BIOHAZARD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN038",
                "materialDescription": "ELITECH REAGENT SYRINGE  1ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV021",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 8.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE029",
                "materialDescription": "REPAIR PART INNER TUBE 24 1 ½",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FSHI001",
                "materialDescription": "FACE SHIELD DISPOSABLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400WALK007",
                "materialDescription": "WALKING FRAME ADULT HIGH",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "130NNNN114",
                "materialDescription": "QIAMP DNA MINI KIT (250)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200APRO004",
                "materialDescription": "REUSABLE APRON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100GAKE001",
                "materialDescription": "EXATROL N LEVEL 1  10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FFP2005",
                "materialDescription": "FILTER.FACE-PC NON-VAL FLD FLT MASK FFP2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200AMBU005",
                "materialDescription": "AMBU BAG RESUSCITATOR FOR INFANT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN292",
                "materialDescription": "FILTER-TIPS  200 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN119",
                "materialDescription": "POTASSIUM CHLORIDE 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN034",
                "materialDescription": "DETERMINE HBS AG2 SET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SCRU001",
                "materialDescription": "SCRUB PANTS NAVY BLUE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000888",
                "materialDescription": "DISPOSABLE HEAD CAPS( BLUE/WHITE)100PAC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CIRC001",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-34MM (A)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100KENZ003",
                "materialDescription": "BIOLABO-ASPARTAT AMINOTRANSFERAS GOT/ASA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOOT012",
                "materialDescription": "BOOTS  RUBBER  43 WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ZIPB001",
                "materialDescription": "ZIP LOCK BAGS (4X4)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000994",
                "materialDescription": "MASK VENTURI OXYGEN PERCENTAGE LOCK AD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SPON006",
                "materialDescription": "GAUZE SPONGE NON-WV 4PLY NON-STR 10X10CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130MRDT001",
                "materialDescription": "MALARIA RAPID DIAGNOSTIC Ag P.f/Pan TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "C08CA0505E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "125NNNN425",
                "materialDescription": "ART TIPS 100µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV025",
                "materialDescription": "PROT.GLOVE H.DUTY NITR.GREEN CATIIIPAIR8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV037",
                "materialDescription": "GLOVES LATEX STERILE SIZE 8.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FLOW003",
                "materialDescription": "OPTIFLOW HIGHFLOW ADULT CANNULA SMALL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130COB4021",
                "materialDescription": "KIT COBAS 4800 SAMPLE PREP 960T CE-IVD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3057",
                "materialDescription": "ISE INT.STAND. GEN.2 5X600ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400RHKT008",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1056",
                "materialDescription": "C111 INTEGRA LIPASE COLORIMETRIC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM037",
                "materialDescription": "SYSMEX THERMAL PRINTER PAPER TP-2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO011",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PAD0010",
                "materialDescription": "SANITARY PAD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN066",
                "materialDescription": "ORTHOPHOSPHORIC ACID (H3PO4) HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3011",
                "materialDescription": "AMYL2 300 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ENDO009",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001104",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000330",
                "materialDescription": "VITEK 2NH TEST KIT NESSERIA HAEMPH.ID.CD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM045",
                "materialDescription": "FLUOROCELL PLT (12MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ013",
                "materialDescription": "STERILE GAUZE 10CMX10CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3046",
                "materialDescription": "HALOGEN LAMP 12V/50W 1PIECE  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SEAL001",
                "materialDescription": "HAND SEALER CLIPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN109",
                "materialDescription": "POP-7POLYMER FOR 3500/3500XL GENET ANALY",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COTT001",
                "materialDescription": "COTTON WOOL 500G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH026",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE YELLOW 48X42\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN071",
                "materialDescription": "ALINITY I WASH BUFFER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100HUMA005",
                "materialDescription": "HUMAN-GOT/ASAT IFC MOD. LIQUIU  10X10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN080",
                "materialDescription": "PIPERACILLIN/TAZOBACTAM 100/10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "G03AC0301P",
                "materialDescription": "LEVONORGESTREL 75 MG IMPLANT (JADELLE)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM009",
                "materialDescription": "STOMATOLYSER 4DL 2L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ATIL004",
                "materialDescription": "MICROCENTRIFUGE TUBES 1.5 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3137",
                "materialDescription": "PRECICONTROL CLINCM MULTI 2  20X5ML C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400STAP005",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200MASK045",
                "materialDescription": "REUSABLE SURGICAL MASK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100KENZ005",
                "materialDescription": "BIOLABO-CREATININE KINETIC METHOD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE020",
                "materialDescription": "HEMOCYTOMETOR COVER GLASS 20X26MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU001",
                "materialDescription": "VACUTAINER TUBE EDTA PED 13X75MM 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH027",
                "materialDescription": "PLASTIC BIOHAZARD BAGS WITH BIOHAZR SIGN",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN040",
                "materialDescription": "GLASS BEADS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN019",
                "materialDescription": "PIPAMPERONE  REF. STD POWDER 100 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN065",
                "materialDescription": "ALINITY I PROBE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN045",
                "materialDescription": "HEXANE HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200INFU003",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN017",
                "materialDescription": "CLONAZEPAM . REF. STD POWDER 2X50 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAGP001",
                "materialDescription": "PLASTIC NON BIOHAZARD BAGS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CARR004",
                "materialDescription": "AS SET CARRIER SPARE BARCODE A 5 TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH030",
                "materialDescription": "BIOWAST PLASTIC BAG AUTOCLAVABLE SMALL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN166",
                "materialDescription": "SEQUENCING PRIMERS AND PROBES  2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TIPS008",
                "materialDescription": "DISPOSABLE TIPS (DITIS)  1000 µl",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3074",
                "materialDescription": "NAOH-D 66ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HEMO002",
                "materialDescription": "HEMOCUE MICROCUVETTE 201",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO005",
                "materialDescription": "5 ML REACTION VESSELS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED024",
                "materialDescription": "NEEDLE VACUTAINER 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN032",
                "materialDescription": "BIG DYE TERMINATOR SEQUENCING BUFFER 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN038",
                "materialDescription": "FORMIC ACID HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ACEL001",
                "materialDescription": "TRIMA ACEL RBC PLTS  PLASMA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH044",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 18",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN437",
                "materialDescription": "API 20 E KIT  25 STRIPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN120",
                "materialDescription": "ABBOTT M SAMPLE PREPARATION SYSTEM RNA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM023",
                "materialDescription": "FLUOROCELL WDF(XN2000) PACK (42MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN036",
                "materialDescription": "ORAQUICK HIV 1/2 SELF- TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200OXYG003",
                "materialDescription": "OXYGEN NASAL CANNULA ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100HUMA003",
                "materialDescription": "HUMAN-CREATININE LIQUICOLOR  200ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB4028",
                "materialDescription": "COBAS4800 SYSTEM HBV/HCV/HIV-1 CONTROL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO001",
                "materialDescription": "ABBOTT REALTIME HIV-1 AMPLIFICATION REAG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400RHKT007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "135NNNN088",
                "materialDescription": "TUBERCULINE PPD ID 5TU 5 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3180",
                "materialDescription": "ROCHE COBAS C311 SAMPLE PROBE(NEEDLE)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOOT018",
                "materialDescription": "BOOT RUBBER SIZE 44 WHITE  PAIR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400LAPA009",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH090",
                "materialDescription": "AST  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001111",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PLAT002",
                "materialDescription": "MWP MICROWELL PLATE (AD-PLATE 0.3ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN022",
                "materialDescription": "CRYOTUBE BOX WITH DIVIDERS 9X9POSIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN012",
                "materialDescription": "ISOLATION GOWN  L (180-185)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN298",
                "materialDescription": "ART TIPS 1000UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH358",
                "materialDescription": "LIQUID WASTE CONTAINER (I1000SR)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE022",
                "materialDescription": "COVER DUST HOOD TYPE FOR CX MICROSCOPES",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BLOO005",
                "materialDescription": "BLOOD BAGS FOR TRANSFER(PAEDIATRICS)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE031",
                "materialDescription": "PIPETTE TIP AEROSOL STERILE 2000µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV038",
                "materialDescription": "HEAVY DUTY NITRILE GLOVES SIZE 10 PAIR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU021",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FILT001",
                "materialDescription": "ANTIBACTERIAL FILTER ADULTE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA064",
                "materialDescription": "EXATROL N 10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COTT003",
                "materialDescription": "STERILE COTTON SWAB  SINGLE WRAPPED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN096",
                "materialDescription": "BRUCELOSIS PSTV FREZ-DRIED SERM 1ML VIAL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400RHKT002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN301",
                "materialDescription": "ART TIPS 10UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000644",
                "materialDescription": "HC- HARD CLEAN ACUTE 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200APRO001",
                "materialDescription": "APRON PROT. POLYE REUSABLE 300G/M2 WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MASK015",
                "materialDescription": "OXYGEN MASK FOR NEBULISATION ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TEST004",
                "materialDescription": "LIPID PROFILETEST STRIPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUCT008",
                "materialDescription": "SUCTION TUBE CH 12",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MARK007",
                "materialDescription": "SKIN MARKER  BRILLIANT BLUE INK  NON-STE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE040",
                "materialDescription": "PIPETTE STERILE SEROLOGICAL 2ML COTTON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001098",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110NNNN056",
                "materialDescription": "INR CONTROL COAGUCHECK TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH188",
                "materialDescription": "CUVETTE DRY TIP (2/PKG) *",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD014",
                "materialDescription": "SURGICAL BLADE NO 22",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN105",
                "materialDescription": "HIV-1 INTEGRASE GENOTYPING KIT 48 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FALC001",
                "materialDescription": "FALCON TUBES 15ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WALK008",
                "materialDescription": "WALKING STICK 4 WEELS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200FALC002",
                "materialDescription": "FALCON TUBE 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN021",
                "materialDescription": "UNIVERSAL GOWN",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN069",
                "materialDescription": "MEROPENEM 10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN070",
                "materialDescription": "PHENOL CRYSTAL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000152",
                "materialDescription": "KIT BACTEC MGIT 960 SUPPLEMENT 100 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100SELE037",
                "materialDescription": "SAMPLE CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ENDO010",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ETHA005",
                "materialDescription": "ETHANOL ALCOHOL 96% 2.5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH034",
                "materialDescription": "BIOHAZARD BAG (WHITE) 400X660 MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED030",
                "materialDescription": "HYPODERMIC NEEDLE UU 18G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN082",
                "materialDescription": "XPERT HBV VIRAL LOAD TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000995",
                "materialDescription": "MASK VENTURI OXYGEN PERCENTAGE LOCK PED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ007",
                "materialDescription": "PARAFFIN GAUZES 10CM X 10CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000983",
                "materialDescription": "FOOT WEAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3015",
                "materialDescription": "BIL-D GEN.2  350 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PEAK001",
                "materialDescription": "PEAK FLOW METER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400TROC007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "135NNNN055",
                "materialDescription": "MAGNETIC BARS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1084",
                "materialDescription": "DRYING RACKS  PIECE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1047",
                "materialDescription": "ISE REFERENCE ELECTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN075",
                "materialDescription": "HIV AG/AB CALIBRATOR (ALINITY I)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1177",
                "materialDescription": "CA GEN 2 400TESTS COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN118",
                "materialDescription": "STUART_S TRANSPORT MEDIUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE019",
                "materialDescription": "CONICAL TUBE 17X120MM  15ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MICR006",
                "materialDescription": "COPLIN JARS IN OLYPROPYLENE WITH SCREW L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MCAP001",
                "materialDescription": "DISPOSABLE MEDICAL CAP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1023",
                "materialDescription": "CLEANER BASISCH COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FFP2004",
                "materialDescription": "SURGICAL FILTERING FACEPIECE RESPIR FFP2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM022",
                "materialDescription": "FLUOROCELL WNR(XN2000) PACK (82MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE048",
                "materialDescription": "PIPETTE STERILE SEROLOGICAL 10ML COTTON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN117",
                "materialDescription": "MICROTUBE PCR 0.2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "G01AF0205V",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200PIPE013",
                "materialDescription": "MICROPIPETTE 20-200 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH182",
                "materialDescription": "CREATININE  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN102",
                "materialDescription": "MAC CONKEY AGAR WITH CRYSTAL VIOLET 500",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN163",
                "materialDescription": "MPXV WEST AFRICAN SPECIFIC ASSAY  2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN031",
                "materialDescription": "ETHANOL HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN080",
                "materialDescription": "SODIUM HYPOCHRORITE 10%",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SCOC001",
                "materialDescription": "3 WAY STOP COCK",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200POCM001",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH058",
                "materialDescription": "ARCHITECT CC DETERGENT B",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1001",
                "materialDescription": "A-AMYLASE 200T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CHLO001",
                "materialDescription": "CHLORHEXIDINE 1.5 + CETRIMIDE 15 (1L)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN061",
                "materialDescription": "N-ACETYL-L-CYSTEINE (NALC)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN016",
                "materialDescription": "OLANZAPINE  REF. STD POWDER 100 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100HUMA006",
                "materialDescription": "HUMAN-GPT (ALAT) IFCC MOD. LIQUIUV  10X1",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH043",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 16",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN101",
                "materialDescription": "PHENOL REAGENT ACS 500MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FLUD001",
                "materialDescription": "FLUDORA FUSION WP56.25 130X100MG",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN072",
                "materialDescription": "TETRACYCLIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH534",
                "materialDescription": "ARCHITECT MNT KIT 2J5301",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ETOC001",
                "materialDescription": "ETOCIC DELIVERY SINGLE USE KIT10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE043",
                "materialDescription": "SEROLOGICAL PIPETTE  STERILE  25ML NON-C",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130BIKI014",
                "materialDescription": "OPTICAL 96-WELL REACTION PLATE WITH BARC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE162",
                "materialDescription": "PROBE REAGENT ASSY C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PAPE012",
                "materialDescription": "THERMAL PRINTER PAPER  HUMAN  57MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH081",
                "materialDescription": "ARCHITECT IA SAMPLE CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HUMA014",
                "materialDescription": "HC HARDCLEANER ACUTE 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN006",
                "materialDescription": "ACETONITRILE HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK024",
                "materialDescription": "LARYNGEAL MASK AIRWAY 4",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN110",
                "materialDescription": "QIAMP VIRAL RNA KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN060",
                "materialDescription": "HBSAG QUALITATIVE ALINITY I (1200) 2X600",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN119",
                "materialDescription": "COVER SLIDE 24X60MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK044",
                "materialDescription": "NEBULIZ MASK WITH TUBING ADULT ELONGAT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COVE004",
                "materialDescription": "COVERALL CATIII T4/5/6 HOODED SU WHITE M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOTT006",
                "materialDescription": "AMBER GLASS BOTTLE  BOSTON ROUND  1000ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SWAB006",
                "materialDescription": "SWAB STICK STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN059",
                "materialDescription": "BROMELINE GROUP ABOD + PHENOT RH KE 192T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001009",
                "materialDescription": "NITRILE EXAMINATION GLOVES XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400WAST004",
                "materialDescription": "WASTE BIN  20L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BOTT010",
                "materialDescription": "PLASTIC EMPTY BOTTLE 500ML GRADUA W/CAP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000588",
                "materialDescription": "ALKALINE PEPTONE WATER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4003",
                "materialDescription": "KIT COBAS 4800 HXV CONTROLS 10T CE-IVD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MARK001",
                "materialDescription": "MARKER INDELEBILE WATER PROOF",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200URIN003",
                "materialDescription": "URINE CONTAINER + LID 60ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400RHKT001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN029",
                "materialDescription": "ABBOT PANBIO™ COVID-19 RAPID ANTIGEN TES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT010",
                "materialDescription": "GLASS IONOMER CEMENT KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN021",
                "materialDescription": "ZUCLOPENTIXOL  REF. STD POWDER 100 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE012",
                "materialDescription": "CRYOTUBE 1.8ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN071",
                "materialDescription": "4-NITROBENZOIC ACID =99%  100G  BOTTLE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN079",
                "materialDescription": "SODIUM CITRATE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA068",
                "materialDescription": "SERUM CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1044",
                "materialDescription": "ISE DEPROTEINIZER SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130BIKI009",
                "materialDescription": "MAGMAX VIRAL/PATHOGEN 2(MVP2) NUCLEIC AC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH003",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE RED 14 X 19\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM006",
                "materialDescription": "EIGHT CHECK-3WP N 1.5 ML VIAL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200UGEL001",
                "materialDescription": "ULTRASOUND GEL 250 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400BATH002",
                "materialDescription": "WATER BATH DIGITAL  20L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3033",
                "materialDescription": "CONDITIONING MODULE (FROM 01/2003)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3087",
                "materialDescription": "RO- REPLACEMENT MODULE 10L/H",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200RANG002",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH033",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE 36X48\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3042",
                "materialDescription": "HITERGENT/ECOTERGENT 60ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TROU001",
                "materialDescription": "TROUSERS SURGICAL  WOVEN  SIZE MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN051",
                "materialDescription": "AMPICILLIN 10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN010",
                "materialDescription": "PHENYTOIN  REF. STD POWDER 1G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN323",
                "materialDescription": "PIPET TIPS PRE-STERILE 1000UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130MPIM003",
                "materialDescription": "THERMAL PAPER FOR SMS PRINTER  1PCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400CHAR001",
                "materialDescription": "INTERNATIONAL CHARGER (EURO)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "130PIMA007",
                "materialDescription": "ALERE CONNECTIVITY PACK I",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN101",
                "materialDescription": "EXOSAP-IT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100KENZ004",
                "materialDescription": "BIOLABO-ALANIN AMINOTRANSFERASE GPT/ALT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN424",
                "materialDescription": "STERILIZATION PACKING COVERS/ROLLS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WCRE001",
                "materialDescription": "WARD SCREEN",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "135NNNN107",
                "materialDescription": "DI-SODIUM HYDROGEN PHOSPHATE ANHYDR 1KG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN020",
                "materialDescription": "RPR (RAPID PLASMA REAGIN) LATEX TEST 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN201",
                "materialDescription": "TEST TUBE 16X160MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE004",
                "materialDescription": "MASTER MIX TUBE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA003",
                "materialDescription": "EXTRA CLEANING SOLUTION  2X250ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN168",
                "materialDescription": "TRIZOL REAGENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110CDYN003",
                "materialDescription": "CD32/R HGB NOC /LYSE  3.8L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN145",
                "materialDescription": "MAXPREP DISPOSABLE CONDUCTIVE FILTER TIP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV030",
                "materialDescription": "NITRILE EXAMINATION GLOVES S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000143",
                "materialDescription": "BOTTLE PLASTIC PLUS - ANAER/F",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK047",
                "materialDescription": "BAG VALVE MASK (BVM)  PEDEATRIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3070",
                "materialDescription": "MULTICLEAN  (SAMPLE CLEANER 1)12X59 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD003",
                "materialDescription": "BIO.PUNCH.5MM.DM.CYL.ST.LESS.STL.BLD.7MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PAPE002",
                "materialDescription": "HUMAN-THERMAL PRINTER PAPER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SBOX001",
                "materialDescription": "SAFETY BOX 5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE058",
                "materialDescription": "NON PYOGENIC SEROLOGICAL PIPETTE 5ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PISS003",
                "materialDescription": "PISSETTE 30ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4008",
                "materialDescription": "COBAS 4800 REAGENT RESERVOIR 200 ML 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400BATH001",
                "materialDescription": "WATER BATH ANALOG 5L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "115NNNN121",
                "materialDescription": "SLIDES (SUPER FROSTED) 25.4X76.2MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN068",
                "materialDescription": "PARANITROBENZOIC ACID (PNB)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE049",
                "materialDescription": "PIPETTE STERILE SEROLOGICAL 5ML COTTON",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN443",
                "materialDescription": "PIPETTOR/DILUTOR ACCESSORY KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN078",
                "materialDescription": "HIV AG/AB CONTROL (ALINITY I)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN004",
                "materialDescription": "ANTISERUM D  IGG 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CIRC003",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-34 MM ( C)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PROT005",
                "materialDescription": "PROTECTION KIT  SMALL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COVE026",
                "materialDescription": "COVERALL CATIII T3/4/5/6HOODED SU WHT XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PAPE006",
                "materialDescription": "FILTER PAPER 50CMX50CM 90GSM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1079",
                "materialDescription": "ROCHE COBAS C111 PROBE SET OF 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000336",
                "materialDescription": "VITEK 2 AST-ST03 TEST KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA039",
                "materialDescription": "GLUCOSE GOD-PAP R1 4X30 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110COAG001",
                "materialDescription": "INR COAGUCHECK TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN031",
                "materialDescription": "BIOLINE HBSAG WB 30 TESTS/KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE057",
                "materialDescription": "PIPETTE TIPS 1-200uL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE024",
                "materialDescription": "TUBE CAP STRIPS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN003",
                "materialDescription": "PETRI DISH STERLLE IN POLYSTER 90X14MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUCT010",
                "materialDescription": "SUCTION TUBE CH 16",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH022",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE RED 25 X 15\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ008",
                "materialDescription": "STERILE GAUZE 10.2CMX10.2CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM042",
                "materialDescription": "CELLPACK FOR SYSMEX KX-21N 20L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI023",
                "materialDescription": "BD SOLO SHOT MINI AUTODISABLE SYRINGE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN002",
                "materialDescription": "1-HEPTANESULFONIC ACID SODIUM SALT HPLC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MARK005",
                "materialDescription": "GLASS WRITING DIAMOND PEN",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN022",
                "materialDescription": "PRAZEPAM  REF. STD POWDER 15 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "G03AC0801P",
                "materialDescription": "ETONOGESTREL 68MG/ROD IMPLANT+ INSERTER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130ATIL003",
                "materialDescription": "PCR STRIPS AND CAPS FOR REACTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN048",
                "materialDescription": "HIV-1 ASANTE RAPID RECENCY ASSAY 20 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI026",
                "materialDescription": "SYRINGE 0.5ML+NEEDLE 23G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN039",
                "materialDescription": "D-PLATE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE033",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MASK031",
                "materialDescription": "RESUSCITATION MASK N°1",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3131",
                "materialDescription": "ISE CLEANING SOLUTION SYS CLEAN  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN063",
                "materialDescription": "DOXYCYCLIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO003",
                "materialDescription": "ABBOTT REALTIME HIV-1 CALIBRATOR KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN074",
                "materialDescription": "KINGFISHER 96TIPS COMB",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN134",
                "materialDescription": "ACETIC ACID 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3176",
                "materialDescription": "ROCHE COBAS C311 CO2 TRAP REPLACEMENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV028",
                "materialDescription": "STERILE NITRILE SURGICAL GLOV POWDER FRE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SLID001",
                "materialDescription": "MICROSCOPE SLIDES 75*25*1MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN071",
                "materialDescription": "CEFTAZIDIM 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001079",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN173",
                "materialDescription": "PETRI DISH STERILE 90MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TIPS020",
                "materialDescription": "CONDUCTIVE FILTER TIPS 50 ?L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM015",
                "materialDescription": "POCH-PACK 65XL  9L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1002",
                "materialDescription": "ACTIVATOR FOR COBAS C INTEGRA C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT009",
                "materialDescription": "FILTER PAPER 12.5CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3003",
                "materialDescription": "ACID WASH SOLUTION 2X1.8 L  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN112",
                "materialDescription": "SEPTA 96-WELL RUO",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CARR002",
                "materialDescription": "AS SET CARRIER SPARE BARCODE A 3 TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200URIN004",
                "materialDescription": "URINE BAG 2L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH019",
                "materialDescription": "CLEAR BIOHAZARDBAG FORSAMPL TRANS15X23CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU024",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1069",
                "materialDescription": "SAMPLE CUP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SWAB005",
                "materialDescription": "STERILE COTTON SWABS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN050",
                "materialDescription": "ISOPROPANOL HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN086",
                "materialDescription": "PLATINUM MICROSCOPE SLIDES (STARFROST)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAGS001",
                "materialDescription": "STERILIZATION BAG FOR AUTOCLAVE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130COB4015",
                "materialDescription": "CO-RE TIPS1000µL WITH FILTERS PIECE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV026",
                "materialDescription": "PROT.GLOVE H.DUTY NITR GREEN CATIIIPAIR9",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN154",
                "materialDescription": "SAMPLING KIT(VTM &THROAT SWAB)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400RHKT005",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AX0702T",
                "materialDescription": "BLEACH(SODIUM HYPOCHLOR)SLN 6% 5L DESINF",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA073",
                "materialDescription": "THERMAL PAPER TP-2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN290",
                "materialDescription": "MICROTUBES  2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK018",
                "materialDescription": "OXYGEN MASK WITH BAG FOR ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH426",
                "materialDescription": "REAGENT PROBE (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN011",
                "materialDescription": "CLOMIPRAMINE  REF. STD POWDER 2X 50 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN028",
                "materialDescription": "HEMALYS 1 A1-B GROUPAGE ABOD+RH KE 144T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH054",
                "materialDescription": "ARCHITECT CC ACID WASH SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH467",
                "materialDescription": "SOURCE LAMP (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1042",
                "materialDescription": "ISE CALIBRATION KIT COBAS C111 SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3058",
                "materialDescription": "ISE REFERENCE ELECTROLYTE 5X300ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN158",
                "materialDescription": "REAL TIME PCR AMPLIFICAT/MONKEYPOX VIRUS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PROT006",
                "materialDescription": "PROTECTION KIT  XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE047",
                "materialDescription": "COBAS SAMPLE CUP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN018",
                "materialDescription": "MIDAZOLAM  REF. STD POWDER 2X50 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN108",
                "materialDescription": "DI-SODIUM HYDROGEN PHOSPHATE ANHYDR 250G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN161",
                "materialDescription": "BK SYN.GEN214BP DNA CL.EIB LN.A KIT 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN113",
                "materialDescription": "L(+) ASCORBIC ACID R GRADE ACS ISO 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH007",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE RED 25 X 35\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN012",
                "materialDescription": "FLUOXETINE  REF. STD POWDER 200 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200OXYG013",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200OXYG011",
                "materialDescription": "OXYGEN NASAL CANNULA  PAEDIATRIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN046",
                "materialDescription": "HPLC AMBER GLASS VIALS(2MLWITH6MMDIAMETE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200OXYG014",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI047",
                "materialDescription": "SYRINGE FOR VIRAMUNE + CAP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200RANG003",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN073",
                "materialDescription": "POTASSIUM SULFATE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400LAPA011",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200COVE014",
                "materialDescription": "COVERALL CATIII T4/5/6 HOODED SU WHITE L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000725",
                "materialDescription": "EXATROL P",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK029",
                "materialDescription": "LARYNGEAL MASK AIRWAY 1",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3031",
                "materialDescription": "CO² TRAP CT1  REPLACEMENT CARTRIDGE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3083",
                "materialDescription": "PRETREATMENT MODULE AMB  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400LAPA008",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH024",
                "materialDescription": "ALT  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE027",
                "materialDescription": "COVERALL CATIII T3/4/5/6HOODED SU WH XXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT009",
                "materialDescription": "SUCTION TUBE CH 14",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TURN002",
                "materialDescription": "MEDICAL RUBBER TURNIQUET  CHILD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN058",
                "materialDescription": "MIDDLEBROOK 7H9 BROTH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN081",
                "materialDescription": "SPUTUM CONTAINER 30 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COND001",
                "materialDescription": "CONDOM ADULT 53 MM MALE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ORAN001",
                "materialDescription": "ORANGE G6 DYE 25G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN087",
                "materialDescription": "TIPS 5-100 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM005",
                "materialDescription": "E-CHECK (XS) N 4X1.5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TROU003",
                "materialDescription": "TROUSERS SURGICAL  WOVEN  SIZE XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1041",
                "materialDescription": "ISE CALIB. IND./URINE SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN028",
                "materialDescription": "DISODIUM HYDROGENE PHOSPHATE NA2HPO4",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV034",
                "materialDescription": "GLOVES SURGICAL STERILE NITRILE UU T 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110HUMA013",
                "materialDescription": "THERMAL PRINTER PAPER  57MMX24M",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200URIN006",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001100",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100REAG004",
                "materialDescription": "REAGENT CUP 35ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH028",
                "materialDescription": "BIOWAST PLASTIC BAG AUTOCLAVAB L (32*42)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000142",
                "materialDescription": "BOTTLE PLASTIC PLUS - AEROBIC/F",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000997",
                "materialDescription": "COVERALL CATIII TYPE 3B YELLOW  LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI027",
                "materialDescription": "SYRINGE LUER 3 PIECES 2ML + NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000263",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT055",
                "materialDescription": "MICRO SPATULA TAPERD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VENT001",
                "materialDescription": "VENTILATOR CONSUMABLE BOX 0F 3 KITS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000835",
                "materialDescription": "LAB PEN FINE TIP BLACK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV006",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDER FREE 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU003",
                "materialDescription": "VACUTAINER TUBES K2EDTA 13X75MM 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001095",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200VACU018",
                "materialDescription": "VACUUM MANIFOLD FOR SOLID PHAS EXTR. SPE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN025",
                "materialDescription": "DETERMINE TB LAM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001093",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN061",
                "materialDescription": "CLINDAMYCIN 2µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HUMA009",
                "materialDescription": "HC CLEANER  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN130",
                "materialDescription": "PHOSPHOTUNGSTIC ACID 100G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK032",
                "materialDescription": "RESUSCITATION MASK N°0",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOTT009",
                "materialDescription": "BOTTLE 1000ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUNS007",
                "materialDescription": "TUNIC SURGICAL  WOVEN  SIZE EXTRA LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3172",
                "materialDescription": "RO- REPLACEMENT MODULE ULTRA CLEAR T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200LABO001",
                "materialDescription": "LABORATORY BOOK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN117",
                "materialDescription": "WARTHIN STARRY STAIN KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK039",
                "materialDescription": "FACIAL MASK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130PIMA001",
                "materialDescription": "ALER PIMA RM CD4 TEST CARTRIDGE  TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN058",
                "materialDescription": "SERA CQI (QUALITY CONTROL) 3X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001099",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100REAG002",
                "materialDescription": "REAGENT CUP 15 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH329",
                "materialDescription": "ICT PROBE (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130MPIM004",
                "materialDescription": "NEONATAL SAMPLE COLLECTION KIT (100)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN033",
                "materialDescription": "DETERMINE HIV EARLY DETECT TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE021",
                "materialDescription": "COVERALL COTTON WITH LONG SLEEVES",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400LAPA006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200NEED032",
                "materialDescription": "NOVOFINE 32G 4MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI010",
                "materialDescription": "SYRINGE LUER LOCK 3 PIECES 50ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN108",
                "materialDescription": "MICROAMP® REACTION TUBE WITH CAP  0.2 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN006",
                "materialDescription": "DISPOSABLE STERILE SURGICAL GOWN XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100KENZ001",
                "materialDescription": "BIOLABO - PRINTER PAPER PACK  5X10 ROLL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE023",
                "materialDescription": "TUBE CAPILLARY HEPARIN 75µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MCNK001",
                "materialDescription": "MALE CIRCUMCISION KIT NON-STERILE REUSAB",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN020",
                "materialDescription": "RISPERIDONE  REF. STD POWDER 2X50 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN100",
                "materialDescription": "DNA MASS LADDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1082",
                "materialDescription": "COBAS AMPLICOR A RING",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN431",
                "materialDescription": "INDICATING SILICA GEL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN069",
                "materialDescription": "ALINITY I SAMPLE CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH277",
                "materialDescription": "GLUCOSE  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000984",
                "materialDescription": "PIPETTE TIPS  200-1000 *L",
                "materialType": null
            },
            {
                "npcCode": "135NNNN052",
                "materialDescription": "LOWENSTEIN JENSEN POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN027",
                "materialDescription": "DIMETHYL SULFOXIDE (DMSO)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN005",
                "materialDescription": "CRP(C-REACTIVE PROTEIN)LATEX 100TEST/KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STOO001",
                "materialDescription": "STOOL CONTAINER+CAP AND SPOON 40ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200AMBU003",
                "materialDescription": "AMBU BAG RESUSCITATOR FOR ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN212",
                "materialDescription": "POLYMYXIN B  DISC OF 300µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE191",
                "materialDescription": "TACROLIMUS ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATG001",
                "materialDescription": "CATGUT CHROMIC 3/0 CIRCLE RB 1/2 30MM 75",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000013",
                "materialDescription": "ABBOTT REALTIME MTB RIF AND INH AMPL KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ019",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ020",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE032",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000257",
                "materialDescription": "PIPETTE TIPS  100UL  STERILE  AEROSOL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV029",
                "materialDescription": "HEAVY DUTY GLOVES FOR CLEANING  PAIR 11",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN124",
                "materialDescription": "PAP SMEAR ONE SLIDES KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SHEE001",
                "materialDescription": "HOSPITAL BEDSHEETS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GOWN011",
                "materialDescription": "ISOLATION GOWN  M (170-175)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SLID002",
                "materialDescription": "MICROSCOPE SLIDES 76.2*25.4  1MM-1.2MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK019",
                "materialDescription": "NON REBREATHING OXYGEN MASK NEONATE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH006",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE RED 24 X 36\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CRUT012",
                "materialDescription": "WOODEN AXILLARY CRUTCH PAIR 100CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH251",
                "materialDescription": "FOLATE CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CRYO005",
                "materialDescription": "CRYOTUBES FOR SERUM 1.2ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130PIMA005",
                "materialDescription": "ALERE PIMA CARTRIDGE TEST FOR CD4 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000898",
                "materialDescription": "DIFF QUICK",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400VACU001",
                "materialDescription": "VACUTAINER NEEDLE COLLECTOR  870ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "135NNNN074",
                "materialDescription": "PROTHIONAMID POWDER 1GX2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "A11GA0101E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200PIPE041",
                "materialDescription": "PIPETTE STERILE SEROLOGICAL 25ML COTTON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "P01BF0706E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05BA0312P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SYRI040",
                "materialDescription": "SYRINGE 100UL SAMPLE-MIRA",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VIAL001",
                "materialDescription": "VIAL SCINTILLATION PLASTIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001128",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000188",
                "materialDescription": "VENTURI MASKS ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN028",
                "materialDescription": "MAC CONKEY SORBITOL AGAR POWDER  500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN184",
                "materialDescription": "EOSIN 1L  YELLOW",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN065",
                "materialDescription": "ORANGE G 6",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN123",
                "materialDescription": "PARAFFIN WAX",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200LINE001",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN062",
                "materialDescription": "NUWIQ 2000 IU( FACTOR VIII RECOMBINANT )",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN063",
                "materialDescription": "NUWIQ 500 IU( FACTOR VIII RECOMBINANT )",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM041",
                "materialDescription": "CELL CLEAN FOR SYSMEX KX-21N 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "L01AA0101P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "115NNNN133",
                "materialDescription": "FORMALIN (37-38% FORMALDEHYDE)  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400BUBB002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200FEED002",
                "materialDescription": "FEEDING TUBE CH 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FEED003",
                "materialDescription": "FEEDING TUBE CH 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED009",
                "materialDescription": "HYPODERMIC NEEDLE UU 23G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH074",
                "materialDescription": "SHORT IV CATHETER UU 24G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH071",
                "materialDescription": "SHORT IV CATHETER UU 18G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI050",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000973",
                "materialDescription": "PAIR NUR SCRUB-SH.SLV V-NK SHIRT SPECIAL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU002",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NECK SHIRT S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU003",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NECK SHIRT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU004",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NECK SHIRT L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT008",
                "materialDescription": "LONG SLIM/STRAIGHT FIT DOCTORS COAT XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT009",
                "materialDescription": "LONG SLIM/STRAIGHT FIT DOCTORS COAT XXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU005",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NK SHIRT XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001137",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "130ATIL015",
                "materialDescription": "RNASE FREE WATER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT014",
                "materialDescription": "SHORT SLEEVE WHITE COAT X LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT005",
                "materialDescription": "LONG SLIM / STRAIGHT FIT DOCTORS COAT S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT006",
                "materialDescription": "LONG SLIM / STRAIGHT FIT DOCTORS COAT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "D08AC0203T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "125NNNN059",
                "materialDescription": "CHLORAMPHENICOL 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN314",
                "materialDescription": "DISC GENTAMYCIN 10µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN206",
                "materialDescription": "DISC CIPROFLOXACIN 5µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN076",
                "materialDescription": "ERYTHROMYCIN 15µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN065",
                "materialDescription": "IMIPENEM 10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN066",
                "materialDescription": "NITROFURANTOIN 300µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN415",
                "materialDescription": "TIGECYCLIN 15UG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN073",
                "materialDescription": "VANCOMYCIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "J05AP0703E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "130NNNN222",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN202",
                "materialDescription": "DISCS AMOXI+CLAVUNIC ACID(20+10)µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000527",
                "materialDescription": "ISE INT.STAND. GEN.2  COBAS C  HITACHI",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED041",
                "materialDescription": "SAMPLE NEEDLE PROBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000493",
                "materialDescription": "ASTL  500TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000180",
                "materialDescription": "GXHIV-QA-CE-10",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001140",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400REPA002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1077",
                "materialDescription": "ROCHE COBAS C111 ALAT/GPT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN129",
                "materialDescription": "YELLOW FEVER VIRUS RT-PCR KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WHEE044",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001142",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WHEE055",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE033",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE038",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE040",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE060",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE062",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE063",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE059",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE061",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE036",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE046",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE056",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE041",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CRUT005",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE034",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE048",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE027",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE057",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE052",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN320",
                "materialDescription": "EPPENDORF TUBES 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001158",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001065",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400WHEE043",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CRUT004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE054",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE039",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400EBTE002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400EBTE001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE050",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE029",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE028",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE051",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE035",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001125",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001118",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001122",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001124",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA022",
                "materialDescription": "AST/TGO R1 2X32 R2 2X8 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA007",
                "materialDescription": "IPO CLEANING SOLUTION  2X250ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN017",
                "materialDescription": "BEDAQUILINE POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN025",
                "materialDescription": "TPHA TEST KIT 100 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000261",
                "materialDescription": "3500XL GENETIC ANALY 24-CAPIL ARRAY 50CM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN099",
                "materialDescription": "CONDITIONING REAGENT  3500 SERIES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN102",
                "materialDescription": "GEL RED",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN093",
                "materialDescription": "AGAROSE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN157",
                "materialDescription": "SEPTA CATHODE BUFFER CONTAINER 3500 DX",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN018",
                "materialDescription": "BLUEING SOLUTION 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001159",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001110",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000326",
                "materialDescription": "VITEK2ANCTEST KITANAER/OBEST.COR.B.ID.CD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK020",
                "materialDescription": "OXYGEN MASK WITH BAG FOR PEDIATRIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH040",
                "materialDescription": "BIOHAZARD BAG BIG XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1053",
                "materialDescription": "LAMP HALOGEN 12V/20W ASSY",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PAPE008",
                "materialDescription": "THERMAL PRINTER PAPER 112MMX25M",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001126",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH029",
                "materialDescription": "BIOWAST PLASTIC BAG AUTOCLAVAB M (25*30)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE007",
                "materialDescription": "PIPETTE TIPS 200UL  STERILE  WITH FILTER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO020",
                "materialDescription": "CHECK NOW HIV  SELF-TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA005",
                "materialDescription": "GOT/AST  RI 2X32 ML R2 2X8ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA077",
                "materialDescription": "LAMP ASSEMBLY",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV024",
                "materialDescription": "PROT.GLOVE H.DUTY NITR.GREEN CATIIIPAIR7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOOT011",
                "materialDescription": "BOOTS  RUBBER  39  WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000266",
                "materialDescription": "KF 96 TIP COMB/DW MAGNETS 10X10 PCS\\BOX",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000337",
                "materialDescription": "VITEK 2 AST-YS08 TEST KIT ANTIBIOTIC SCP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PAPE010",
                "materialDescription": "THERMAL PRINTER PAPER ROLL  BIMERIEUX",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN297",
                "materialDescription": "EPPENDORF TUBES 1.5 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN075",
                "materialDescription": "TIP REAGENT C-MIRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN165",
                "materialDescription": "MPXV GENERIC G2R GF G2RGR G2R PROBE  2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA078",
                "materialDescription": "TRAY WITH 50 CUVETTES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BRUS002",
                "materialDescription": "BRUSH FOR TEST TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200RANG001",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TEST005",
                "materialDescription": "HBA1C TEST STRIPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATG004",
                "materialDescription": "CATGUT CHLOMIC3-0 PR1/2C 20-30MM75-100CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400RHKT006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1076",
                "materialDescription": "COBAS C111 NAOH-D CLEANER BAS 84ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "105NNNN015",
                "materialDescription": "PIPET PASTEUR PLASTIC 3ML NON-STERILE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN083",
                "materialDescription": "SULFURIC ACID HPLC GRADE 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK026",
                "materialDescription": "SURGICAL MASK 3 PLY DISPOSABLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000331",
                "materialDescription": "VITEK 2 YST TEST KIT YEAST IDENT.CARDS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TRAC008",
                "materialDescription": "TRACHEOSTOMY TUBE   CUFFED 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1073",
                "materialDescription": "UA PLUS 400T COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PAPE003",
                "materialDescription": "THERMAL PRINTER PAPER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000393",
                "materialDescription": "CLEANLYS 1000ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CAPS007",
                "materialDescription": "REUSABLE SURGICAL CAP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COVE018",
                "materialDescription": "COVERALL+SHOE COVER L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NALG003",
                "materialDescription": "NALGENE RAPID FLOW FILTER UNIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN022",
                "materialDescription": "API 20 E SUSPENSION MEDIUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4001",
                "materialDescription": "KIT COBAS 4800 SAMPLE PREP 2 960T CE-IVD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ETHI001",
                "materialDescription": "ETHIDIUM BROMIDE 1% SOLUTION  10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUNS006",
                "materialDescription": "TUNIC SURGICAL  WOVEN  SIZE LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ017",
                "materialDescription": "GAUZE PAD STERILE 4X4 INCHES 12PLY",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TIPS023",
                "materialDescription": "REPEATER PIPETOR TIPS 0.5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HEMO003",
                "materialDescription": "HEMOCUE MICROCUVETTE 301",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WELD001",
                "materialDescription": "WAFER STERIL TUBING WEL TSCDII",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ENDO004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000333",
                "materialDescription": "VITEK 2 AST-GN84 TEST KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3181",
                "materialDescription": "ROCHE COBAS C311 REAGENT PROBE(NEEDLE)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1178",
                "materialDescription": "COBAS C111 MAGNESIUM 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK037",
                "materialDescription": "SURGICAL MASK WITH FACE SHIELD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN027",
                "materialDescription": "DIETHYL ETHER SUITABLE FOR HPLC  ?99.9%",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN151",
                "materialDescription": "VK2 GN TEST KIT BACILLI IDENTI. CARD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400LINC001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN038",
                "materialDescription": "BRAIN HEART INFUSION BROTH 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN177",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000454",
                "materialDescription": "TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200COVE002",
                "materialDescription": "SHOE COVER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BLOO003",
                "materialDescription": "BLOOD BAG TRIPLE 450ML CPD-SAGM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN084",
                "materialDescription": "HCV ORAL SELF TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN146",
                "materialDescription": "MAXPREP DEEP WELL PLATES 2.0ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN089",
                "materialDescription": "TWEEN 80",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MCSK001",
                "materialDescription": "MALE CIRCUMCISION KIT STERILE SINGLE USE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "SPECP00093",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "100GANA010",
                "materialDescription": "SERUM CUP PIECE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3075",
                "materialDescription": "NAOH-D/BASIC WASH 2X1.8 L  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA031",
                "materialDescription": "CREATININE R1 2X25 R2 2X25 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE003",
                "materialDescription": "PIPETTE TIPS 20µL STERILE WITH FILTER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN492",
                "materialDescription": "BEAKER  GLASS/ BECHER EN VERRE DE 600ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED007",
                "materialDescription": "HYPODERMIC NEEDLE UU 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200OXYG012",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1074",
                "materialDescription": "UREA 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN175",
                "materialDescription": "TRI-SODIUM CITRATE DIHYDRATE  >=99%",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE017",
                "materialDescription": "PIPETTE TIPS 1000UL BLUE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1083",
                "materialDescription": "COBAS AMPLICOR DETECTION CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001024",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200VACU002",
                "materialDescription": "VACUTAINER TUBES K3EDTA 13X75MM 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4004",
                "materialDescription": "KIT COBAS 4800 HIV-1 120T CE-IVD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001115",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3090",
                "materialDescription": "SMS 50ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU004",
                "materialDescription": "MONOF.POLYAMIDE.1 1/2CR 40-48MM 75-100CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH079",
                "materialDescription": "ARCHITECT IA REACTION VESSELS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM011",
                "materialDescription": "STROMATOLYSER -WH  3X500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400VENT003",
                "materialDescription": "VENTILATOR ICU XME SV600 WITH ACCESSORIE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100HUMA004",
                "materialDescription": "HUMAN-GLUCOSE IIQUICOLOR(GOD PAP)4X100ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM047",
                "materialDescription": "FLUOROCELL WDF 2X22ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN500",
                "materialDescription": "CLED AGAR 500 G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN173",
                "materialDescription": "QIAAMP DNA BLOOD MINI KIT/250TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOOT016",
                "materialDescription": "GUM BOOTS WHITE 44",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN053",
                "materialDescription": "LPA (HAIN) TEST GENOTYPE MTBDRPLUS VER 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN081",
                "materialDescription": "XPERT HCV VIRAL LOAD TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WOUN001",
                "materialDescription": "WOUND SUTURING KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100KENZ006",
                "materialDescription": "BIOLABO-GLUCOSE GOD-PAP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN051",
                "materialDescription": "DUOLYS 96 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN029",
                "materialDescription": "BLOOD AGAR 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD007",
                "materialDescription": "SURGICAL BLADE NO 10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000335",
                "materialDescription": "VITEK 2 AST-P580 TEST KIT ANTIBIOTIC SCP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN319",
                "materialDescription": "FILTER TIPS  1000 µL STERILE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FFP2001",
                "materialDescription": "FILTERING FACE-PIECE RESPIRAT FFP2(KN94)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV031",
                "materialDescription": "NITRILE EXAMINATION GLOVES M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FKIT001",
                "materialDescription": "FIRST AIDS KITS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH065",
                "materialDescription": "ARCHITECT CC MULTICHEM S PLUS LV 3",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000724",
                "materialDescription": "EXATROL N",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200HOOD001",
                "materialDescription": "HOOD  NON-WOVEN  S.U FLUID RESISTANT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN070",
                "materialDescription": "PENICILLIN 10µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV036",
                "materialDescription": "GLOVES LATEX STERILE SIZE 6.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN164",
                "materialDescription": "MPXV CONGO BASIN SPECIFIC ASSAY  2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI035",
                "materialDescription": "MANNUAL VACCUM ASPIRATION (MVA KIT)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BLOO002",
                "materialDescription": "BLOOD BAG QUADRUPLE 450ML CPD-SAGM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN036",
                "materialDescription": "ELITECH SAMPLE SYRINGE  100 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BEAK003",
                "materialDescription": "BEACKER GRIFFIN 1000ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110CDYN002",
                "materialDescription": "CDRUBY/32 WBCLYSE  3.8L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PREG002",
                "materialDescription": "URINE AND BLOOD RAPID PREGNANCY TEST",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MASK005",
                "materialDescription": "LARYNGEAL MASK 5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "P01BF0707E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "135NNNN048",
                "materialDescription": "ISONIAZID POWDER POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI018",
                "materialDescription": "STERILE SYRINGE 20ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN163",
                "materialDescription": "SHIGELLA BOYDII POLYVAL C1 C2&C3 OR1-15",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN098",
                "materialDescription": "SODIUM HYDROXDE 1KG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3045",
                "materialDescription": "GLUC HK GEN.3  800TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN008",
                "materialDescription": "CITALOPRAM  REF. STD POWDER 200 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "B03AE0202E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "135NNNN085",
                "materialDescription": "TB AG MPT64 RAPID 25 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN068",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH009",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE RED 37 X 48\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GOWN003",
                "materialDescription": "GOWN AAMI LEVEL4 N.STERILE DISPOSABLE XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BREA002",
                "materialDescription": "BREATHING CIRCUIT ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COMB001",
                "materialDescription": "COMBISTOPPER (CLOSING CONES)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN059",
                "materialDescription": "MILLIQ ULTRAPURE CARTRIDGES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN014",
                "materialDescription": "REUSABLE SURGICAL GOWN MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOTT016",
                "materialDescription": "BOTTLE CLEAN 125ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CYCB001",
                "materialDescription": "CYCLE BEADS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN051",
                "materialDescription": "LINEZOLID POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PREG001",
                "materialDescription": "PREGNANCY TEST",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TIPS009",
                "materialDescription": "MICROPIPETTE TIPS 300 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN505",
                "materialDescription": "(TCBS) AGAR MEDIA AGAR 500MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN037",
                "materialDescription": "HIV1 RAPID RECENCY TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STER002",
                "materialDescription": "STERANIOS 2% 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4002",
                "materialDescription": "KIT COBAS 4800 LYSIS 2 960T CE-IVD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM029",
                "materialDescription": "LYSERCELL WDF 2L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV005",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDER FREE 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH057",
                "materialDescription": "ARCHITECT CC DETERGENT A",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COND002",
                "materialDescription": "CONDOM FEMALE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN502",
                "materialDescription": "CYLINDRICAL TEST TUBE 1000ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200INFR002",
                "materialDescription": "INFRARED THERMAL IMAGER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130PIMA003",
                "materialDescription": "ALELE PIMA RM PRINTER PAPER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130BIKI015",
                "materialDescription": "OPTICAL ADHESIVE COVER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100HUMA008",
                "materialDescription": "HUMATROL P  6X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100HUMA016",
                "materialDescription": "HUMAN SAMPLE CUPS FOR HUMASTAR 80",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ENDO005",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH060",
                "materialDescription": "ARCHITECT CC ICT REFERENCE SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000067",
                "materialDescription": "PIPETTE TIPS 0-200µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WOOD004",
                "materialDescription": "WOODEN BOX FOR MICROSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "130COB4006",
                "materialDescription": "KIT COBAS 4800 SYS WASH BUFFER 960T IVD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN114",
                "materialDescription": "DECONTAMINANT REAGENT NALC 100G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN007",
                "materialDescription": "PHENOBARBITAL  REF. STD POWDER 200 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU025",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN049",
                "materialDescription": "AMIKACINE 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN023",
                "materialDescription": "GOWN AAMI LEVEL3 NON STERILE SIZE M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN316",
                "materialDescription": "APIWEB SOFTWARE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM030",
                "materialDescription": "LYSERCELL WNR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN253",
                "materialDescription": "CLOFAZIMINE REAGENT 1G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HUMA011",
                "materialDescription": "HC5 BASOLYSE 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ENDO008",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN251",
                "materialDescription": "CYLINDRICAL TEST TUBE 100ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB6011",
                "materialDescription": "COBAS OMNI SOLID WASTE BAG WITH INSERT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE025",
                "materialDescription": "COVERALL CATIII T3/4/5/6HOODED SU WHIT L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI015",
                "materialDescription": "SYRINGE UU 2 ML + NEEDLE 23G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH059",
                "materialDescription": "ARCHITECT CC ICT CLEANING FLUID",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3158",
                "materialDescription": "CREATININ JAFFE GEN 2 700T  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO008",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 6.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CRYO004",
                "materialDescription": "CRYOTUBE 0.5-2.0 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WARM004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110HUMA012",
                "materialDescription": "HC5 -CONTROL  3 LEVEL  3 X 4.5 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH063",
                "materialDescription": "ARCHITECT CC MULTICHEM S PLUS LV 1",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM020",
                "materialDescription": "CELL-PACK DFL (XN2000) PACK (1.5LX)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "J01DD0806E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200COVE024",
                "materialDescription": "COVERALL CATIII T3/4/5/6 HOODED SU WHT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SNTZ001",
                "materialDescription": "HAND SANITIZER GEL  500ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100NNNN004",
                "materialDescription": "CHLORPROMAZINE  REF. STD POWDER 150 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN159",
                "materialDescription": "LUNA UNIVERSAL ONESTEP RTQ PCR KIT 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE050",
                "materialDescription": "SEROLOGICAL PIPET NON-STER 10ML NON-COTN",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TIPS021",
                "materialDescription": "CONDUCTIVE DISPOSABLE TIPS 1100 µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CARR001",
                "materialDescription": "AS SET CARRIER SPARE BARCODE A 2 TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN060",
                "materialDescription": "MONOPOTASSIUM DIHYDROGENOPHOSPHAT KH2PO4",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBS001",
                "materialDescription": "DONOR TUBING STRIPPER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE001",
                "materialDescription": "PIPETTE TIPS 10UL  STERILE  WITH FILTER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4005",
                "materialDescription": "COBAS 4800  AMPLIFICATION AND DETECTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400STAP007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3136",
                "materialDescription": "PRECICONTROL CLINCH MULTI 1  20X5ML C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH444",
                "materialDescription": "SAMPLE PROBE TUBING (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE015",
                "materialDescription": "COVERALL+SHOE COVER XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ENDO010",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1058",
                "materialDescription": "MICRO CUVETTE SEGMENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN172",
                "materialDescription": "QIAAMP VIRAL RNA MINI KIT/250 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE020",
                "materialDescription": "PIPETTE 25ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN035",
                "materialDescription": "MAG DILUENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ENDO007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110SYSM036",
                "materialDescription": "EIGHT CHECK-3WP N 1.5 ML VIAL X 12",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV017",
                "materialDescription": "POWDERED SURGICAL GLOVES 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN050",
                "materialDescription": "AMOXICILLIN/CLAVULANIC ACID 20/10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA067",
                "materialDescription": "IPO CLEANING - K240 / 2 X 250 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DRAP002",
                "materialDescription": "STERILE SURGICAL DRAPE/THEATRE CLOTH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TEST002",
                "materialDescription": "GLUCOSE TEST STRIPS CODEFREE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TROU002",
                "materialDescription": "TROUSERS SURGICAL  WOVEN  SIZE LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE022",
                "materialDescription": "MULTICHANNEL MICROPIPETTE 20-200µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU060",
                "materialDescription": "SUTURE KIT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TEST001",
                "materialDescription": "BLOOD GLUCOSE TEST STRIPS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV015",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV008",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDERED 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN029",
                "materialDescription": "ETHAMBUTOL POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000989",
                "materialDescription": "BANDANGE CREPE 20 CM X 4 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI044",
                "materialDescription": "REAGENT SYRINGE 1000µL + CONICAL CAP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN276",
                "materialDescription": "2 ML MICROCENTRIFUGE TUBES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN019",
                "materialDescription": "CARTRIDGE XPERT MTB/RIF ULTRA PIECE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000271",
                "materialDescription": "KINGFISHER FLEX 24 DW TIP COMB CASE/50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130BIKI008",
                "materialDescription": "KINGFISHER 96DEEP-WELL PLATE V-BOTTOM PO",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN007",
                "materialDescription": "EASY GOWN COMFORT APRON WITH THUMB LOOPS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000022",
                "materialDescription": "ARCH CONCC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH039",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE YELLOW 48 X 4",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "105NNNN003",
                "materialDescription": "FALCON TUBE (CONICAL)15ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM017",
                "materialDescription": "STROMATOLYSER-4DS 1X42ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV002",
                "materialDescription": "GYNECOLOGICAL GLOVES 7.5 POWDER FREE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400LAPA007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CANU003",
                "materialDescription": "OPTIFLOW HIGHFLOW ADULT CANNULA MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM010",
                "materialDescription": "STROMATOLYSER-4DS 3X 42 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN451",
                "materialDescription": "DENSICHEK STANDARD KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001081",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110HBAC001",
                "materialDescription": "HBAC1 STRIPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH037",
                "materialDescription": "RED BIOHAZARD TRASH BAG PRINTED  SMAL  1",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM021",
                "materialDescription": "FLUOROCELL RET(XN2000) PACK (12MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1008",
                "materialDescription": "AST/GOT 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WHEE025",
                "materialDescription": "WHEELCHAIR 100-150KG",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN037",
                "materialDescription": "MUELLER-HINTON AGAR 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115SPAP001",
                "materialDescription": "STAIN PAPANICOLAOU EA-50 PROTOCOL 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN218",
                "materialDescription": "HEMOLYSE TUBE 40ML 13X75MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1046",
                "materialDescription": "ISE POTASSIUM ELECTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "J05AE1003E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200MASK023",
                "materialDescription": "LARYNGEAL MASK AIRWAY 3",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000975",
                "materialDescription": "HAND SANITIZER SPRAY  500ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100GANA006",
                "materialDescription": "GPT/ALT LIQUID R1 2X32ML  R2 2X8ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400LINC003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TUNS003",
                "materialDescription": "TUNIC+TROUSERS SURG WOVEN REUSABLE  L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CRYO002",
                "materialDescription": "CRYOTUBE ROUND BOTTOM STERILE 1.8 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "105NNNN008",
                "materialDescription": "SEROLOGICAL PIPET (FISHERBRAND)STERILE 5",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN082",
                "materialDescription": "STERILE INOCULATION LOOP PLASTIC 10µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN005",
                "materialDescription": "AMITRIPTYLINE  REF. STD POWDER 200 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN407",
                "materialDescription": "SKIMMED MILK WITHOUT SOLDIFY. AGENT PWD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN047",
                "materialDescription": "HYDROCHLORIDRIC ACID REAGENT 37% 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH443",
                "materialDescription": "SAMPLE PROBE (1/PKG) *",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200LLIN005",
                "materialDescription": "MOSQUITO NET PERM RECT WH 180X190X180",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN032",
                "materialDescription": "RPR(RAPID PLASMA REAGIN) LATEX 150TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH066",
                "materialDescription": "ARCHITECT CC MULTICHEM U",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN076",
                "materialDescription": "HBSAG QUALITATIVE CONTROL (ALINITY I)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN120",
                "materialDescription": "MICROSEAL PCR SEALING FILM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200INFU001",
                "materialDescription": "INFUSION SETS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000211",
                "materialDescription": "BONNET A USAGE UNIQUE(COVER HAIR)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN162",
                "materialDescription": "CLADE1B L.A GENOTYPING PRIMERS  2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400FORC005",
                "materialDescription": "TWEEZER (DISSECTING FORCEPS) 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100NNNN076",
                "materialDescription": "ELITECH SAMPLE CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "G02BA0201P",
                "materialDescription": "INTRA UTERIN DEVICE (IUD)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110HEMO006",
                "materialDescription": "HEMOCUE BOX",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM046",
                "materialDescription": "SULFOLYSER SLS-210 1X 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE045",
                "materialDescription": "PIPETTE TIPS RAININ 10-100 µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PROT002",
                "materialDescription": "PROTECTION KIT L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001023",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200MASK048",
                "materialDescription": "BAG VALVE MASK (BVM)  INFANT SIZE 1",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000207",
                "materialDescription": "NURSE SCRUB/SHORT SLEEVE V-NECK SHIRT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE026",
                "materialDescription": "TUBES W/CP NS 12X75MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3160",
                "materialDescription": "DAYLIFF BLUE BODY (5µM)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOTT007",
                "materialDescription": "WASH BOTTLE 500ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COTT005",
                "materialDescription": "STERILE COTTON TIPPED APPLICATOR SWABS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110HUMA007",
                "materialDescription": "HC -DILUENT  20 L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN061",
                "materialDescription": "HBSAG QUALIT II CONFIR  ALINITY I 2X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN028",
                "materialDescription": "SODIUM CARBONAT ANHYDROUS POWDER 99.9%",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV020",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 6.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN055",
                "materialDescription": "CEFEPIM 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN002",
                "materialDescription": "GOWN AAMI LEVEL4 NONSTERILE DISPOSABLE L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT007",
                "materialDescription": "SUCTION TUBE CH 10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE046",
                "materialDescription": "SEROLOGICAL PIPETTE  NON-STERILE  25ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT018",
                "materialDescription": "REUSABLE NEW BORN SUCTION PENGUIN",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE025",
                "materialDescription": "TURBIDITY MEASUREMENT TUBE 5-1000NTU",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1180",
                "materialDescription": "NACL 9% COBAS 111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH023",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE RED 50 X 80",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "G02BA0202P",
                "materialDescription": "INTRA UTERINE HORMONAL KIT (MIRENA)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH427",
                "materialDescription": "REAGENT PROBE TUBING (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE019",
                "materialDescription": "YELLOW TIP FOR PIPETTE 5 - 200 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH328",
                "materialDescription": "ICT CALIBRATOR (ARCHITECT CC)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH064",
                "materialDescription": "ARCHITECT CC MULTICHEM S PLUS LV 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN029",
                "materialDescription": "HEMA CQI (QUALITY CONTROL) 4X4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1080",
                "materialDescription": "ASSY PCB BOM FOR SC 1500I",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400THER011",
                "materialDescription": "THERMOWELL TUBE STRIPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MARK004",
                "materialDescription": "MARKER PEN SUPER FINE BLACK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "105NNNN009",
                "materialDescription": "PIPET PASTEUR PLASTIC 3ML STERILE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN430",
                "materialDescription": "POTASSIUM PHOSPHATE MONOBASIC  500 GR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK008",
                "materialDescription": "OXYGEN MASK ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN067",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUNS005",
                "materialDescription": "TUNIC SURGICAL  WOVEN  SIZE MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110CDYN001",
                "materialDescription": "CDS/R/4K DILUENT/SHEATH  20L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "N02BE0111E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CIRC002",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-35 MM (B)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400WHEE002",
                "materialDescription": "WHEELCHAIR MOTIV. MOTION WIDTH 170-290M",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "130NNNN143",
                "materialDescription": "MAXPREP REAGENT RESERVOIR  60ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOOT015",
                "materialDescription": "GUM BOOTS WHITE 43",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN011",
                "materialDescription": "BACTEC MGIT TUBES 7 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100HUMA007",
                "materialDescription": "HUMATROL N  6X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MICR004",
                "materialDescription": "SUP-FROSTD MICROS.SLD(75-76)X(25-26)X1MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3014",
                "materialDescription": "ASTL 500 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU016",
                "materialDescription": "VACUTAINER DRY TUBES RED TOP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN156",
                "materialDescription": "RNASE FREE MICROFUGE TUBES  2.0ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN043",
                "materialDescription": "MICROSCOPE SLIDE COVER GLASS  50 X 24MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400AUTO011",
                "materialDescription": "STERILIZING AUTOCLAVE TOP STANDING LARGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "130NNNN144",
                "materialDescription": "MAXPREP DISP CONDUCT FILT TIPS 50µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE011",
                "materialDescription": "HOSPITAL BEDCOVER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400AUTO005",
                "materialDescription": "STERILIZING AUTOCLAVE TOP STANDING SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ETHA002",
                "materialDescription": "DENATURATED ETHANOL 95-96% 5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI039",
                "materialDescription": "SYRINGE 1.5ML+NEEDLE 23G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400RHKT003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN073",
                "materialDescription": "HBSAG QUALITATIVE CALIBRATORS(ALINITY I)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH067",
                "materialDescription": "ARCHITECT CC WATER BATH ADDITIVE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000832",
                "materialDescription": "BIOHAZARD BAG 2-3GAL;",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130ABBO009",
                "materialDescription": "OPTICAL ADHESIVE COVERS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN013",
                "materialDescription": "THIOPENTAL  REF. STD POWDER 250 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ATIL022",
                "materialDescription": "STERILE DNA/RNASE-FREE FILT TIPS 5-100µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PAPE011",
                "materialDescription": "THERMAL PRINTER PAPER  HUMALYZER 3500",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN006",
                "materialDescription": "CRYPTOCOCCAL ANTIGEN LATEX FLOWTEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "105NNNN012",
                "materialDescription": "EARLE’S BALANCED SALT SOLUTION 20ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DROP001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3177",
                "materialDescription": "ROCHE COBAS C 311 SMS (C-PACK) 41.2 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN065",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN084",
                "materialDescription": "SYRINGE 1 ML + NEEDLE G26",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE021",
                "materialDescription": "GLASS TUBE+ROUND BOTT+SCREW CAP 160X16MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN032",
                "materialDescription": "FILTERING FACE PIECE RESPIRATORS FFP3D",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SEQU001",
                "materialDescription": "SEQUENCING CONSUMABLES PACK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TIPS022",
                "materialDescription": "ELONGATED FILTERED PIPET TIPS 0.1-10UL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100GANA081",
                "materialDescription": "GLOBAL ANALYZER 720 LAMP ASSEMBLY 6V/20W",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001080",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TURN001",
                "materialDescription": "MEDICAL RUBBER TURNIQUET 40CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001025",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB4027",
                "materialDescription": "PROBE WASH M ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE009",
                "materialDescription": "PIPETTE TIPS 1000UL  STERILE WITH FILTER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110BGAS001",
                "materialDescription": "THERMAL PAPER ROLL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE005",
                "materialDescription": "PIPETTE TIPS 100UL  STERILE  WITH FILTER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FLOW004",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BAND004",
                "materialDescription": "ELASTIC ADHESIVE BANDAGE 10CM X 4M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE023",
                "materialDescription": "ASSAY.CUP.ELECSYS2010/COBAS.E411.60X60PC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TIPS014",
                "materialDescription": "TIPS SAMPLE C-MIRA PLUS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3056",
                "materialDescription": "ISE DILUENT GEN.2 5X300ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3105",
                "materialDescription": "ALTL  500TESTS  COBAS C  INTEGRA  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT008",
                "materialDescription": "FILTER PAPERS 110MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN160",
                "materialDescription": "Q5 H.S.HIGH-FIDELITY2X MAST.MIX KIT 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO007",
                "materialDescription": "96 DEEP WELL PLATES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOGG001",
                "materialDescription": "SAFETY GOGGLES",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN056",
                "materialDescription": "METHANOL 96% 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN160",
                "materialDescription": "NEEDLE 23G  1PCE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MARK002",
                "materialDescription": "STERILE SKIN MARKER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000334",
                "materialDescription": "VITEK 2 AST-GP75 TEST KIT ANTIBIOT.SCPT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001070",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PAPE004",
                "materialDescription": "BARCOD LABEL(PRE-PRINT BLOOD DON.NUMBER)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN022",
                "materialDescription": "GOWN AAMI LEVEL3 NON STERILE SIZE L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TROC001",
                "materialDescription": "SURGICAL TROCAR  10GAUGE X2.75\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1043",
                "materialDescription": "ISE CHLORID ELEKTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000307",
                "materialDescription": "PEDIATRIC OXYGEN MASK LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI021",
                "materialDescription": "TUBERCULIN SYRINGE 1ML+NEEDLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200AMBU004",
                "materialDescription": "AMBU BAG RESUSCITATOR FOR CHILD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FFP2002",
                "materialDescription": "FILTERING FACE-PIECE RESPI FFP3 (KN95)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN072",
                "materialDescription": "HBSAG MANUAL DILUENT  ALINITY I",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUCT022",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3089",
                "materialDescription": "SAMPLE CUP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001094",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200NEED023",
                "materialDescription": "HYPODERMIC NEEDLE UU 25G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN106",
                "materialDescription": "AMMONIUM FORMATE 99%  25GR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CIRC010",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-18MM (S)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN066",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN439",
                "materialDescription": "API MINERAL OIL 125 ML (PARAFFIN OIL)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN178",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN019",
                "materialDescription": "DIFF QUICK REAGENT KIT  3X500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAGP002",
                "materialDescription": "MAXPREP WASTE BAG  CLEAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FFP2003",
                "materialDescription": "FILTERING FACE-PIECE RESPIRAT FFP3D(N95)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN057",
                "materialDescription": "METHANOL HPLC GRADE 2.5 L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE015",
                "materialDescription": "LUBRICANT SILICONE TUBE 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA079",
                "materialDescription": "GLOBAL ANALYZ 720 PIERC PRES CUP 1000PCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV032",
                "materialDescription": "NITRILE EXAMINATION GLOVES L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SBOX002",
                "materialDescription": "SAFETY BOX 10L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001082",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COVE001",
                "materialDescription": "HEAD COVER DISPOSABLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOOT009",
                "materialDescription": "BOOTS RUBBER 44 DARK COLOR GREEN OR BLAC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN123",
                "materialDescription": "DBS COLLECTION KIT OF 20",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001103",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110HUMA008",
                "materialDescription": "HC LYSE CF  1 L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400TROL003",
                "materialDescription": "WASHROOM TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE042",
                "materialDescription": "SEROLOGICAL PIPETTE  PLASTIC  10ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BAND027",
                "materialDescription": "ELASTIC ADHESIVE BANDAGE 5CM X 4.5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU015",
                "materialDescription": "VACUTAINER BD  HOLDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN031",
                "materialDescription": "HARRIS HEMATOXYLIN 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN095",
                "materialDescription": "BIGDYE XTERMINATOR® PURIFICATION KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN176",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000996",
                "materialDescription": "COVERALL CATIII TYPE 3B M YELLOW  MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN030",
                "materialDescription": "BIOLINE HCV TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400LAPA010",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STAP006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SOAP002",
                "materialDescription": "LIQUID SOAP/5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200LLIN004",
                "materialDescription": "L.L.INS.TR.NET1350X75X250CMCONICAL.WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH380",
                "materialDescription": "NOZZLE CLEANING WIRE (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN014",
                "materialDescription": "BLOOD GROUPING SERA ABD 4X10ML KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN101",
                "materialDescription": "MANNITOL SALT AGAR (CHAPMAN AGAR) 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ATIL020",
                "materialDescription": "DNASE/RNASE FREE 200 µL TIPS RELOAD SYST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TSET001",
                "materialDescription": "BLOOD TRANSFUSION SET",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM001",
                "materialDescription": "CELLCLEAN 50ML (SYSMEX)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI037",
                "materialDescription": "SYRINGE 10ML + ADAPTER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH043",
                "materialDescription": "BIOHAZARD SPECIMEN BAG 15X25CM ZIP LOCK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001102",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200VACU008",
                "materialDescription": "VACUTAINER TUBE K2EDTA 12X100MM 5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WALK006",
                "materialDescription": "WALKING STICK",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400INFU001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200VACU019",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN005",
                "materialDescription": "GOWN AAMI LEVEL2 NON STERL DISPOSABLE L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3174",
                "materialDescription": "CALCIUM COBAS INTEGRA 300 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WOOD001",
                "materialDescription": "WOODEN STORAGE CASE FOR OLYMPUS (CH2-WB)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100REAG001",
                "materialDescription": "REAGENT CUP 10 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN030",
                "materialDescription": "QUALITATIVE FIT TEST KIT BITTER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "D02AB0105T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200PAPE009",
                "materialDescription": "BENCH SURFACE SHEET 460MMX570MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN030",
                "materialDescription": "ETHANOL 96% 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN429",
                "materialDescription": "DISH STAINING GLASS FOR 20 SLIDES+R+C",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FBOX001",
                "materialDescription": "GLOVE BOX FILTER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN164",
                "materialDescription": "SHIGELLA SONNEI POLYVALENT PHASE 1AND 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO002",
                "materialDescription": "ABBOTT REALTIME HIV-1 CONTROL KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOOT017",
                "materialDescription": "BOOT RUBBER SIZE 42 WHITE  PAIR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUNS004",
                "materialDescription": "TUNIC+TROUSERS SURG WOVEN REUSABLE  XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001101",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1027",
                "materialDescription": "CREATININ JAFFE 400T C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ014",
                "materialDescription": "SWAB GAUZE STERILE (5CMX5CM)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN053",
                "materialDescription": "DUOLYS GROUPAG ABOD + PHENOT RH KELL KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BRUS001",
                "materialDescription": "BRUSH FOR ERLENMEYER FLASK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN116",
                "materialDescription": "DI-SODIUM HYDROGEN PHOSPHATE ANHYDR 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FLOW001",
                "materialDescription": "OPTIFLOW SYS FOR NASAL HIGH FLOW THERAPY",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM018",
                "materialDescription": "SULFOLYSER SLS-210A 3 X 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE024",
                "materialDescription": "ASSAY.TIP.ELECSYS2010/COBAS.E411.30X120P",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN096",
                "materialDescription": "PCR TUBE WITH CAP 0.2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN068",
                "materialDescription": "ALINITY I REPLACEMENT CAPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE010",
                "materialDescription": "VACUUM BLOOD COLLECT.TUB DISP13X75MM 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE056",
                "materialDescription": "PIPETTE STERILE SEROLOGICAL 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN009",
                "materialDescription": "ZOLPIDEM  REF. STD POWDER 200 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN113",
                "materialDescription": "TRI-ACETATE EDTA BUFFER SOLUTION 1000 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ015",
                "materialDescription": "GAUZE NON STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100HUMA001",
                "materialDescription": "HUMAN-AUTOCAL  4X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN175",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1033",
                "materialDescription": "GGT HICO 200T C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CIRC004",
                "materialDescription": "CIRCUMCISION DEVICE SR-II-33 MM (D)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ016",
                "materialDescription": "STERILE LINT-FREE COTTON GAUZE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1025",
                "materialDescription": "COBAS C111 CLEANER INTEGRA  1000 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN021",
                "materialDescription": "CLOFAZIMINE POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CARR005",
                "materialDescription": "AS SET CARRIER SPARE BARCODE A 8 TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH190",
                "materialDescription": "CUVETTE SEGMENT (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI016",
                "materialDescription": "SYRINGE UU 10 ML + NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000159",
                "materialDescription": "TUBE BACTEC MGIT 7MI",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV007",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDERED 7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI036",
                "materialDescription": "SYRINGE UU 10 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN037",
                "materialDescription": "NANOLYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001096",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SYRI020",
                "materialDescription": "AUTO-DISABLE SYRINGE 1ML/FIXED NEED 22G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400VENT001",
                "materialDescription": "VENTILATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SYRI014",
                "materialDescription": "SYRINGE UU 5 ML + NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400RHKT009",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN406",
                "materialDescription": "SABOURAUD DEXTROSE AGAR POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN036",
                "materialDescription": "MAG SCREEN",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "H01BB0301P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SEAL002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110SYSM039",
                "materialDescription": "XN-L CHECK L2  3MLX6",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN442",
                "materialDescription": "12X75 MM ROUND BOTTOM POLYSTYRENE TUBES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA065",
                "materialDescription": "EXATROL P 10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE009",
                "materialDescription": "COVERALL POLYES.  YELLOW DISPOS 82/M2 XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN008",
                "materialDescription": "POLYCLONAL ANTI HUMAN GLOBULIN 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN240",
                "materialDescription": "HEMOLYSIS TUBE 4ML POLYETYLENE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN039",
                "materialDescription": "GENOLYSE LPA (HAIN )",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000332",
                "materialDescription": "VITEK 2 AST-GN75 TEST KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3084",
                "materialDescription": "REACTION CELL SETS 3",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO009",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN497",
                "materialDescription": "MEDIA PREPARATION BOTTLE 1000ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000828",
                "materialDescription": "RED BIOH.BAGS(200 PCS SMALL)16X24",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COVE005",
                "materialDescription": "COVERALL CATIII T4/5/6HOODED SU WHITE XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN032",
                "materialDescription": "HEMATOXYLIN EOSIN STAIN 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000587",
                "materialDescription": "ALCOHOL PREP. PAD 3X3 2PLY 70%",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200LLIN003",
                "materialDescription": "LONG LAST.INS.TR.NET1250X65X250CMCONICAL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN107",
                "materialDescription": "MICROAMP OPTICAL96-WELL REACT PLAT/BARCO",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO025",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "C07AB0701E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "120NNNN070",
                "materialDescription": "ALINITY I TRIGGER SOLUTION-RF",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN097",
                "materialDescription": "XPERT® MTB/XDR TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI038",
                "materialDescription": "SYRINGE UU 20ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN082",
                "materialDescription": "CEFOXITIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM002",
                "materialDescription": "CELLPACK 20L (SYSMEX)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001002",
                "materialDescription": "LYSERCELL WDF 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000328",
                "materialDescription": "VITEK 2 BCL TEST KIT GRAM+ BACILLI ID.CD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN038",
                "materialDescription": "SCREENLYS PLATE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FLAS001",
                "materialDescription": "CULTURE FLASK",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH061",
                "materialDescription": "ARCHITECT CC ICT SAMPLE DILUENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU004",
                "materialDescription": "VACUTAINER TUBE LI HEPARINE 13X75 MM 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ACDA001",
                "materialDescription": "ACDA 500ML EMEA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE016",
                "materialDescription": "COVERALL+SHOE COVER M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3039",
                "materialDescription": "DAYLIFF 10 \"BLUE BODY\"\"\"",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH552",
                "materialDescription": "ARCHITECT  AST 2 KIT / 3960 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400LINC002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1045",
                "materialDescription": "ISE ETCHER COBAS C111 SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN005",
                "materialDescription": "ACETONE HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN014",
                "materialDescription": "DIAZEPAM  REF. STD POWDER 100 MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001097",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200HEMO004",
                "materialDescription": "HEMOCYTOMETER CHAMBER NEUBAUER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HUMA010",
                "materialDescription": "HC5 EOLYSE  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN067",
                "materialDescription": "ALINITY I REACTION VESSELS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH421",
                "materialDescription": "SPRAYER PUMP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "J01FA1002E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200PROT001",
                "materialDescription": "PROTECTION KIT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SAMP001",
                "materialDescription": "SAMPLE I SEC CONTAIN BOX 4G CLASS 6.2 W",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE037",
                "materialDescription": "STERILE PIPETTES TIPS 2-200UL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TIPS019",
                "materialDescription": "REPEATER PIPETOR TIPS 1.25ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH001",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE 8 X 12",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN007",
                "materialDescription": "BD BACTEC™ PLUS - AEROBIC/F MEDIUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN068",
                "materialDescription": "OPTOCHIN DISK 5µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN186",
                "materialDescription": "TISSUE PROCESSING/EMBEDDING CASSET/LIDS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "A04AA0102E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "100HUMA009",
                "materialDescription": "HUMAN-REACTION WELLS  12X50PIECES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000256",
                "materialDescription": "PIPETTE TIPS  1000UL  STERILE  AEROSOL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001162",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BOTT020",
                "materialDescription": "PLASTIC DROPPER BOTTLE 10 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN109",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GOWN017",
                "materialDescription": "DISPOSABLE SURGICAL GOWN  L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN118",
                "materialDescription": "PCR TUBE 0.25ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOTT017",
                "materialDescription": "PLASTIC EMPTY BOTTLE 1L GRADUA W/CAP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BREA001",
                "materialDescription": "BREATHING CIRCUITS PAEDIATRC (REUSABLE)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200JERR001",
                "materialDescription": "JERRYCAN IN PLASTIC+CAP+PLUG 5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MASK036",
                "materialDescription": "MOUTH + NOSE MASK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200OXYG004",
                "materialDescription": "OXYGEN BIFLO NASAL NEONATE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED006",
                "materialDescription": "DENTAL NEEDLE 27G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3124",
                "materialDescription": "D-DIMER GEN.2  100T  COBAS INTEGRA C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH073",
                "materialDescription": "SHORT IV CATHETER UU 22G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PERF003",
                "materialDescription": "PERFUSION LINE NEONATE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE039",
                "materialDescription": "PIPETTE TIPS 200-1000µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN321",
                "materialDescription": "PIPET TIPS PRE-STERILE 200UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE007",
                "materialDescription": "COVERALL POLYESTER YELLOW DISP 82/M2  S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130PIMA002",
                "materialDescription": "ALERE PIMA CD4 BEAD STANDARD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE047",
                "materialDescription": "PIPETTE TIPS  0.2-10 µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PLAT004",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000114",
                "materialDescription": "RIFT VALLEY FEVER VIRUS RT-PCR KIT 1.0",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO022",
                "materialDescription": "ENDOTRACHEAL TUBE 4.5MM CUFFED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GOWN013",
                "materialDescription": "ISOLATION GOWN   XL (185-190)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MESH005",
                "materialDescription": "POLYPROPYLEN MESH KNITTED FIBR 30CMX30CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000682",
                "materialDescription": "AST / TGO",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN110",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN108",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN105",
                "materialDescription": "N-PROPANOL 2.5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE038",
                "materialDescription": "YELLOW TIP FOR PIPETTE 200 µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CRUT028",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "115NNNN161",
                "materialDescription": "COVER GLASS/AUTOMATIC COVERSLIPERS 24X40",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU023",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CRYO001",
                "materialDescription": "CRYOTUBE 1.5ML STERIL SCREWCAP FLAT BOTT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "G03AB0301E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "135NNNN091",
                "materialDescription": "STERILE INOCULATION LOOPS 1µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN501",
                "materialDescription": "TISSUE CLEAR XYLENE SUBSTRATE  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TAPE013",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COTT014",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN060",
                "materialDescription": "PROTHROMBIN INR (PT/INR) TEST 48 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN061",
                "materialDescription": "NUWIQ 1000 IU( FACTOR VIII RECOMBINANT )",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CCG8001",
                "materialDescription": "CARTRIDGE CG8+ (ISTAT)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "D07CC0405T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "400OXYG013",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200OXYG015",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BREA007",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED036",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SYRI012",
                "materialDescription": "FEEDING SYRINGE LUER 60ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FEED005",
                "materialDescription": "FEEDING TUBE CH 12",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH047",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH042",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 14",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED014",
                "materialDescription": "SPINAL NEEDLE UU 22G QUINCKE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH070",
                "materialDescription": "SHORT IV CATHETER UU 16G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH072",
                "materialDescription": "SHORT IV CATHETER UU 20G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI051",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "",
                "materialDescription": "CMHS",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "CASS",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "BAG",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "CROSS",
                "materialType": null
            },
            {
                "npcCode": "125NNNN046",
                "materialDescription": "URINE DIPSTCK 10 PARAMETERS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DRAP001",
                "materialDescription": "HOLE DRAPE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SCRU008",
                "materialDescription": "PAIR NURS SCRUB-SHOT SLV V-NK SHIRT 4X L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU006",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NK SHIRT XXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU007",
                "materialDescription": "PAIR NURS SCRUB-SHOT SLV V-NK SHIRT XXXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT007",
                "materialDescription": "LONG SLIM / STRAIGHT FIT DOCTORS COAT L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE054",
                "materialDescription": "PIPETTE TIPS  200-1000 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT016",
                "materialDescription": "SHORT SLEEVE WHITE COAT XXX LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001138",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT015",
                "materialDescription": "SHORT SLEEVE WHITE COAT XX LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT013",
                "materialDescription": "SHORT SLEEVE WHITE COAT LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT012",
                "materialDescription": "SHORT SLEEVE WHITE COAT MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3017",
                "materialDescription": "BROXO 6-15 VACUUM SALT (1KG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN057",
                "materialDescription": "CEFTRIAXON 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN090",
                "materialDescription": "FOSPHOMYCIN 50 µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN209",
                "materialDescription": "LINEZOLID DISC OF 30µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN079",
                "materialDescription": "TRIMETHPRM /SULFAMTHXZL DISC1.25/23.75µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN085",
                "materialDescription": "SULBACTUM + AMPICILLIN 20µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001066",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000232",
                "materialDescription": "MANNITOL SALT AGAR 500 GR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001123",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3159",
                "materialDescription": "DAYLIFF FOR 1M",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3037",
                "materialDescription": "CREAJ GEN.2  700TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001139",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3088",
                "materialDescription": "SAMPLE CLEANER R2  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001141",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400REPA001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE058",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000499",
                "materialDescription": "CHOL HICO GEN.2  400TESTS  COBAS C  INT.",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BTEE001",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400CANE001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE049",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE031",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE045",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE032",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE066",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE065",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "135NNNN072",
                "materialDescription": "POTASSIUM PERMANGANATE (KMNO4)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400CRUT006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CRUT007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE053",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE047",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE042",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE037",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WHEE030",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE053",
                "materialDescription": "PIPETTE TIPS  0.1-10 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001121",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000172",
                "materialDescription": "FTD TROPICAL FEVER CORE: (FTD-36)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN139",
                "materialDescription": "GENESIG RT PCR FOR COXIELLA BURNETII KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA012",
                "materialDescription": "TRAY WITH  50 CUVETTES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3077",
                "materialDescription": "PHOS2 250 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001003",
                "materialDescription": "HIV-1 GENOTYPING W INTEGR SEQ&AMP MOD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN098",
                "materialDescription": "CATHODE BUFFER CONTAINER (CBC) 3500 SERI",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN106",
                "materialDescription": "MICROAMP® CLEAR ADHESIVE FILM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN094",
                "materialDescription": "ANODE BUFFER CONTAINER 3500 SERIES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SNTZ002",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001160",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001221",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001222",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001220",
                "materialDescription": null,
                "materialType": "ZLAB"
            }
        ]
    },
    {
        "program": "CA",
        "items": [
            {
                "npcCode": "500HIPR061",
                "materialDescription": "ACETABULAR SCREW D:6.5MM L:40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB021",
                "materialDescription": "NORMMED LAMINAR HOOK S.W/NRW.BLD 07X011",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B02BX0101E",
                "materialDescription": "ETAMSYLATE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000972",
                "materialDescription": "NEURO-SURGICAL MICROSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC050",
                "materialDescription": "KOCHER FORCEPS STRAIGHT 16 CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE048",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 7.5X50 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02BC0101P",
                "materialDescription": "OMEPRAZOLE 40 MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM160",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-46MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM211",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06AB0401E",
                "materialDescription": "CITALOPRAM 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CANC161",
                "materialDescription": "2.7 MM LOCKING SCREWS X 10 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01XD0104E",
                "materialDescription": "METRONIDAZOLE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00048",
                "materialDescription": "PALBOCICLIB PFIZER 125MG FCT 3X7 BLS GAP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM356",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CF0202E",
                "materialDescription": "CLOXACILLIN 250MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM496",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 11HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE031",
                "materialDescription": "FIX TIBIAL INSERT PS 11MM SIZE 4",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE047",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 7.5X45 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM295",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X48 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR029",
                "materialDescription": "BIPOLAR HEAD D:60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM425",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*380MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C02DB0201E",
                "materialDescription": "HYDRALAZINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500OCCI002",
                "materialDescription": "OXIS OCCIPITAL PLATE MEDIUM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A04AA0104P",
                "materialDescription": "ONDANSETRON INJECTION 4MG/2ML  2ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI017",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM378",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*34MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N07CA0201E",
                "materialDescription": "CINNARIZINE 25 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01CA0107T",
                "materialDescription": "DEXAMETHAZONE/NEOMYCIN/POLYMIXINE B EYE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R03AC0204H",
                "materialDescription": "SALBUTAMOL SPRAY 200 DOSES",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05CD0801P",
                "materialDescription": "MIDAZOLAM 5MG/ML INJECTION 1ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR048",
                "materialDescription": "ACETABULAR LINER 20? ID:28MM OD:46MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRES001",
                "materialDescription": "INSTRUMENT SET FOR DRESSING",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CRAD001",
                "materialDescription": "NEONATAL CRADLE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D06BA0101T",
                "materialDescription": "SILVER SULFADIAZINE 1% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM438",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL001",
                "materialDescription": "LOCKING PLAT UPPER LIMB INSTRUM. SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ENDO001",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 3",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J01XD0102E",
                "materialDescription": "METRONIDAZOLE 200MG/5ML SUSPENSION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM108",
                "materialDescription": "3.5 MM LOCKING SCREW X 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV071",
                "materialDescription": "TRIMI CERVICAL ANT.PLAT SCRW-REV L 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM462",
                "materialDescription": "LAG SCREW 90MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM249",
                "materialDescription": "OLECRANON HOOK REC. LOCK PLATE 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R06AD0203E",
                "materialDescription": "PROMETHAZINE 5MG/5ML 100ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "H02AB0205E",
                "materialDescription": "DEXAMETHASONE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D08AC0201T",
                "materialDescription": "CHLORHEXIDIN 5% SOLUTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10AD3001P",
                "materialDescription": "INSULIN MIXTARD 30/70 100UI INECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM461",
                "materialDescription": "6.0 MM F.N.D.H.CANN.COMPRSS SCREWS 85MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE026",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 5.5X45 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM284",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 22 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI036",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 11HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PIPE003",
                "materialDescription": "AUTOCLAVABLE DIGITAL MICROPIPET 10-100µL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AD0502E",
                "materialDescription": "PIPAMPERONE HCL 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01FA0101T",
                "materialDescription": "ATROPINE SULFATE 1% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM435",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 80MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI019",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR046",
                "materialDescription": "ACETABULAR LINER 0? ID:36MM OD:60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BAND023",
                "materialDescription": "BANDAGE PLASTER 15CMX3M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM360",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI032",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 7 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03FA0102E",
                "materialDescription": "METOCLOPRAMIDE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC024",
                "materialDescription": "FORCEPS BIOPSY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE008",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 02 SIDE L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM383",
                "materialDescription": "ONE-THIRD TUBULAR PLATES 7 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AG0104E",
                "materialDescription": "VALPROIC ACID 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J07AH0501P",
                "materialDescription": "NIMENRIX(M.GP.A C W-135&YCONJ.VACC)0.5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03AC0602P",
                "materialDescription": "MEDROXYPROG ACET104MG/0.65ML INJ.(SAYANA",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400THER007",
                "materialDescription": "CLINICAL THERMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02BC0101E",
                "materialDescription": "OMEPRAZOLE 20MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P02CA0103E",
                "materialDescription": "MEBENDAZOLE 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GLUC001",
                "materialDescription": "GLUCOSE SOLUTION 5% 500 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM314",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-14MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PUMP006",
                "materialDescription": "ELECTRIC BREAST PUMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC019",
                "materialDescription": "KELLY FORCEPS STRAIGHT 16CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC023",
                "materialDescription": "MOSQUITO FORCEPS STRAIGHT 16CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HBUR001",
                "materialDescription": "HIGH SPEED SURGICAL BURS-FISSURE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00034",
                "materialDescription": "DAPTOMYCIN 500MG SFDPO 1X1 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM145",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-20MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR044",
                "materialDescription": "ACETABULAR LINER 0? ID:36MM OD:56MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE016",
                "materialDescription": "FIX CEMENTED TIBIAL COMPONENT SIZE 04",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM446",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*14MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI015",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 5 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB014",
                "materialDescription": "NORMMED PEDICLE HOOK FLEXIBLE 5X5",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M03AC0301P",
                "materialDescription": "VECURONIUM BROMIDE 4MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI005",
                "materialDescription": "TIBIAL INTERLOCKING NAILS  9*360MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM445",
                "materialDescription": "FEMUR SUPRAC. RVS INTERLOCK NAIL 9*380MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05BA1003P",
                "materialDescription": "TOTAL PARENTERAL NUTRITION 1044 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM414",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*380MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV087",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 04X12X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT005",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 16 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BA0101E",
                "materialDescription": "ACETYLSALICYLIC ACID 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D01BA0103E",
                "materialDescription": "GRISEOFULVIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M01AB0501E",
                "materialDescription": "DICLOFENAC 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM322",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01BA0103T",
                "materialDescription": "DEXAMETHASONE 0.1% EYE DROPS 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01AB0601H",
                "materialDescription": "ISOFLURANE LIQUID FOR INHALATION 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM155",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-38MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV091",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 06X12X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM349",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR028",
                "materialDescription": "BIPOLAR HEAD D:58MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM441",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 110MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AG0202E",
                "materialDescription": "PIMOZIDE 4MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM468",
                "materialDescription": "BLADE SCREW 90MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM291",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X56 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM281",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 28 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM461",
                "materialDescription": "LAG SCREW 85MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03AC0201H",
                "materialDescription": "SALBUTAMOL 100MCG/DOSE SPRAY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE002",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 02 SIDE R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000928",
                "materialDescription": "REUSABLE BREATHING KIT REF. 100761500",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM483",
                "materialDescription": "FEMUR LC-DCP 4 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D07AA0201T",
                "materialDescription": "HYDROCORTISONE ACETATE 1% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE023",
                "materialDescription": "FIX TIBIAL INSERT PS 11MM SIZE 2",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ROTO001",
                "materialDescription": "ACCCESSORIES ANGLE ROTOR FOR MICROLITRE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM142",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-14MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR037",
                "materialDescription": "ACETABULAR CUP D:60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AE0103E",
                "materialDescription": "IBUPROFEN 400MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM147",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-24MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03CC0202E",
                "materialDescription": "SALBUTAMOL 4MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB032",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 24X10 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05CB0102P",
                "materialDescription": "SODIUM CHLORIDE 0.9% COL. BAG 500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SCAL012",
                "materialDescription": "ELECTRONIC BALANCE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM253",
                "materialDescription": "DISTAL RAD.L.V.JOINT LOCK PLAT 3 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A12CC0202P",
                "materialDescription": "MAGNESIUM SULFATE 50% INJECTION 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM418",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*420MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM447",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*12MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM109",
                "materialDescription": "3.5 MM LOCKING SCREW X 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01BB5301P",
                "materialDescription": "MEPIVACAINE/LIDOCAINE (MEDICAINE 2%)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000988",
                "materialDescription": "CHLORINE 65-20KGS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500HEEL003",
                "materialDescription": "CALCANEAL LOCKING PLATE III 61MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE020",
                "materialDescription": "FIX TIBIAL INSERT PS 13MM SIZE 1",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0103E",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TAB (6X3)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM287",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM404",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*380MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV054",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03DA0501P",
                "materialDescription": "AMINOPHYLLINE 25MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01GB0301P",
                "materialDescription": "GENTAMICIN 40MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GAUZ012",
                "materialDescription": "ABDOMEN GAUZE NON STERILE 45X45CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "SPECP00054",
                "materialDescription": "OXALIPLATIN INJ USP 100MG SSOL 1X20ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200ENDO003",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 4",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "A11GA0102E",
                "materialDescription": "ASCORBIC ACID 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC040",
                "materialDescription": "LOWER PREMOLAR FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCU001",
                "materialDescription": "ACCU-CHECK INSTANT GLUCOSE MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400EPIS001",
                "materialDescription": "EPISIOTOMY KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06BC0101P",
                "materialDescription": "CAFFEINE CITRATE 10MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SPHY002",
                "materialDescription": "PEDIATRIC SPHYGNOMANOMETER ANEROID",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM199",
                "materialDescription": "CLAVICAL CLAW LOCKING PLATES 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C01CA0701P",
                "materialDescription": "DOBUTAMINE AMPOULE250MG/5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT064",
                "materialDescription": "DENTAL SCARER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400INSB001",
                "materialDescription": "INSTRUMENT BOX",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM382",
                "materialDescription": "ONE-THIRD TUBULAR PLATES 6 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01EC0101E",
                "materialDescription": "ACETAZOLAMIDE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM454",
                "materialDescription": "LAG SCREW 50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10BD0803E",
                "materialDescription": "VILDAGLIPTIN/METFORMIN TABLET 50/1000MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE006",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM307",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X24 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB022",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 22X07 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPAT001",
                "materialDescription": "METALIC SPREADER SPATULA SS 175MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P02CA0302E",
                "materialDescription": "ALBENDAZOL 400 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR031",
                "materialDescription": "ACETABULAR CUP D:48MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01BA0101T",
                "materialDescription": "DEXAMETHASONE 1% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02BC0201E",
                "materialDescription": "PANTOPRAZOLE SODIUM 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C07AG0202E",
                "materialDescription": "CARVEDILOL 12.5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM011",
                "materialDescription": "DHS LAG SCREW 6.5 OR ABOVE X 75 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B02BX0102P",
                "materialDescription": "ETAMSYLATE 250MG/2ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM359",
                "materialDescription": "ELASTIC INTERLOCKING NAILS  2.0*400MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR056",
                "materialDescription": "ACETABULAR LINER 20? ID:36MM OD:62MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR014",
                "materialDescription": "COCR FEMORAL HEAD D:32MM NECK L:-3MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM397",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*420MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM289",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000829",
                "materialDescription": "REFRIGERATOR THERMOMETER DIGITAL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C03DA0102E",
                "materialDescription": "SPIRONOLACTONE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200AESC001",
                "materialDescription": "ACCULAN 3TI DRILL ATTACHMENT",
                "materialType": null
            },
            {
                "npcCode": "400FORC022",
                "materialDescription": "ALLIS TISSUE FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM419",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*420MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM393",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*380MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM452",
                "materialDescription": "FEMUR SUPRAC.RVS INTERLOCK NAIL 10*380MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500PELV003",
                "materialDescription": "PELVIS LOCKING PLATE 7 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00026",
                "materialDescription": "NIVESTIM 12MU/0.2ML SLIQ 1X1 DSSD",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM081",
                "materialDescription": "INTERL.FEMORAL RECO.NAILS11X400MM RIGHT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUCT006",
                "materialDescription": "CLOSE WOUND SUCTION DRAIN 8FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "A07CA0101E",
                "materialDescription": "ORAL REHYDRATATION SALT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01FA0902E",
                "materialDescription": "CLARITHROMYCIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03AA0103E",
                "materialDescription": "FERROUS SULFATE 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM297",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X44 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM350",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*65MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400JARS001",
                "materialDescription": "STAINLESS STEEL JAR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM489",
                "materialDescription": "FEMUR LC-DCP 12 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV053",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 17 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BPAN001",
                "materialDescription": "BED PAN",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE010",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 8 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SODI001",
                "materialDescription": "SODIUM CHLORIDE SOLUTION 0.9%",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D07AA0202T",
                "materialDescription": "HYDROCORTISONE ACETATE 1% OINTMENT 15G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM365",
                "materialDescription": "135?DHS LOCK COMPRES PLATES-II  4 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM364",
                "materialDescription": "135?DHS LOCK COMPRES PLATES-II  3 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM372",
                "materialDescription": "DHS LAG SCREW 6.5 OR ABOVE X 65 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AG0202T",
                "materialDescription": "POVIDONE-IODINE 10% SOLUTION 120ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT021",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 22 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01BA0201T",
                "materialDescription": "HYDROCORTISONE 1% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI013",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 12HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCAL013",
                "materialDescription": "PRECISION WEIGHING SCALE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM157",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-42MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV106",
                "materialDescription": "PLEXUS ROD 6.0X220",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G01AF0102V",
                "materialDescription": "METRONIDAZOLE 500000 U.I. VAGINAL TA",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A07AA0202E",
                "materialDescription": "NYSTATIN 500 000 UI TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV088",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 04X14X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AG0102E",
                "materialDescription": "VALPROIC ACID 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11BA0101E",
                "materialDescription": "MULTIVITAMIN TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM459",
                "materialDescription": "LAG SCREW 75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C05AA0101T",
                "materialDescription": "ANTI-HEMORROID OINTMENT 30G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR010",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 10",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ENDO005",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500KNEE009",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 03 SIDE L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT002",
                "materialDescription": "DENTAL EXCAVATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D02AB0102T",
                "materialDescription": "ZINC OXIDE OINTMENT 500G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM455",
                "materialDescription": "7.3 MM CANNULATED SCREWS 90MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR051",
                "materialDescription": "ACETABULAR LINER 20? ID:32MM OD:52MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CR0201E",
                "materialDescription": "AMOXICILLIN 125MG+CLAV/ACID31.2MG/5MLSYR",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV105",
                "materialDescription": "PLEXUS ROD 6.0X200",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05BA0305P",
                "materialDescription": "GLUCOSE 50% 50 ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC010",
                "materialDescription": "NEEDLE HOLDER FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE033",
                "materialDescription": "RPDFX DUAL L.P.SCR 6.5X40 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00023",
                "materialDescription": "NYVEPRIA 6MG/0.6ML SSOL 1X1 DSSD",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400IUDI001",
                "materialDescription": "IUD INSERTION AND REMOVAL KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AB0103E",
                "materialDescription": "ACYCLOVIR 800MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE042",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.5X40 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM009",
                "materialDescription": "DHS LAG SCREW 6.5 OR ABOVE X 95 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05BA0503E",
                "materialDescription": "CLORAZEPATE 5MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02AB0201P",
                "materialDescription": "PETHIDINE HYDROCHLORIDE 50MG/ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC049",
                "materialDescription": "KOCHER CURVED FORCEPS 18 CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RACK004",
                "materialDescription": "RACK PIPETTES VS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AA0102E",
                "materialDescription": "CHLORPROMAZINE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CENT004",
                "materialDescription": "QBC CENTRIFUGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05BA0304P",
                "materialDescription": "GLUCOSE 50% 100 ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV101",
                "materialDescription": "PLEXUS ROD 6.0X120",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01AA0202E",
                "materialDescription": "DOXYCYCLIN 100MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01BA0102P",
                "materialDescription": "CHLORAMPHENICOL SODIUM 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200RUSH001",
                "materialDescription": "RUSH NAIL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM465",
                "materialDescription": "BLADE SCREW 105MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400MONI007",
                "materialDescription": "FOETAL MONITORING MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM481",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM400",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ELEV004",
                "materialDescription": "STRAIGHT ELEVATOR LARGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GUED002",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYNG CANNULA N°0",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM443",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*20MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "H01BB0201P",
                "materialDescription": "OXYTOCIN 10UI INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM381",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*380MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AX0801E",
                "materialDescription": "RISPERIDONE 2MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C03DA0101E",
                "materialDescription": "SPIRONOLACTONE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM298",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X42 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM407",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*400MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC160",
                "materialDescription": "2.7 MM LOCKING SCREWS X 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM143",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-16MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AE0101E",
                "materialDescription": "IBUPROFEN 100MG/5ML SYRUP 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10AB0101P",
                "materialDescription": "INSULIN HUMAN 100UI/ML INJ. FAST-ACTING",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R06AX2701E",
                "materialDescription": "DESLORATADINE 2.5MG/5ML SYRUP 60ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT022",
                "materialDescription": "CURVED ELEVATORS (RIGHT)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCAL009",
                "materialDescription": "INFANT/ NEWBORN WEIGHT SCALE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM469",
                "materialDescription": "BLADE SCREW 85MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HEEL004",
                "materialDescription": "CALCANEAL LOCKING PLATE III 61MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500THOR082",
                "materialDescription": "OXIS LATERAL CONNECTORS 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05AA0604P",
                "materialDescription": "GELOFUSINE (HAEMACEL )FL DE 500 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT003",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 12 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR024",
                "materialDescription": "BIPOLAR HEAD D:50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G01AA0101V",
                "materialDescription": "NYSTATIN 100.000UI VAGINAL TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI014",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 12HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT002",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 10 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM439",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*28MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM101",
                "materialDescription": "3.5 MM LOCKING SCREW X 30 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI010",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB029",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 24X07 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03AD0101E",
                "materialDescription": "PAPAVERINE 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT024",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 28 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01XD0101P",
                "materialDescription": "METRONIDAZOLE 500MG 100ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A06AC0601T",
                "materialDescription": "METHYLCELLULOSE EYE DROPS 1%(HYPROMELOSE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400ROTD001",
                "materialDescription": "RO-TDS-CONDUCT M.DUAL INLINE PROB (W1&2)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH094",
                "materialDescription": "ACUTE HEMODI.CATH.DOUBLE LUMEN 9FX12CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500LLIM361",
                "materialDescription": "ELASTIC INTERLOCKING NAILS  3.0*400MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CF0201P",
                "materialDescription": "CLOXACILLIN 500MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10BB0901E",
                "materialDescription": "GLICLAZIDE TABLET 60MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500THOR081",
                "materialDescription": "OXIS LATERAL CONNECTORS 10 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM451",
                "materialDescription": "7.3 MM CANNULATED SCREWS 70MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00081",
                "materialDescription": "GEMCITABINE 2G/52.6ML SSOL 1X1 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SUCT003",
                "materialDescription": "CLOSE WOUND SUCTION DRAIN 14FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM272",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT020",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 20 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM261",
                "materialDescription": "RECONSTRUCTION COMP.LOCK PLATE 7HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A07AA0201E",
                "materialDescription": "NYSTATIN 100 000 UI SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM149",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-28MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM141",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-12MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT022",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 24 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C03AA0301E",
                "materialDescription": "HYDROCHLOROTHIAZIDE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM206",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01DH0202P",
                "materialDescription": "MEROPENEM 500MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05BA0301P",
                "materialDescription": "GLUCOSE 5% ISOTONIC SOLUTION INJ. 500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM091",
                "materialDescription": "3.5 MM LOCKING SCREW X 50 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G03BG0201E",
                "materialDescription": "CLOMIFENE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CE0203E",
                "materialDescription": "PHENOXY METHYL PENILLIN 125MG/5 ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE037",
                "materialDescription": "FIX TIBIAL INSERT PS 15MM SIZE 5",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM442",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*22MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SYRI003",
                "materialDescription": "EAR SYRINGE METAL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BUBB001",
                "materialDescription": "BUBBLE CPAP SYSTEM+ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400GYNE004",
                "materialDescription": "OBSTETRIC SURGICAL KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AX0801T",
                "materialDescription": "ETHANOL DENATURED 70% SOLUTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200WATE001",
                "materialDescription": "WATER FOR INJECTION 5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM300",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X38 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM214",
                "materialDescription": "MEDIAL HUMERAL PLATES 5 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GUED011",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYNG CANNULA 00 PED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400THER006",
                "materialDescription": "THERMOCYCLER TC 300X48X0.2ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AF0101P",
                "materialDescription": "FLUPENTIXOL LP 20 MG/1ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R01BA5303E",
                "materialDescription": "PCT/PSD/CM(COLDCAP)(120/10/2)MGSUSP100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00036",
                "materialDescription": "TAZOCIN SPO 4G+0.5G GBTL X1 EA",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00063",
                "materialDescription": "BORTEZOMIB 3.5MG SFDPO 1X1 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM384",
                "materialDescription": "ONE-THIRD TUBULAR PLATES 8 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR038",
                "materialDescription": "ACETABULAR CUP D:62MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM218",
                "materialDescription": "MEDIAL HUMERAL PLATES 9 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LARY001",
                "materialDescription": "LARYNGOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01DD0402P",
                "materialDescription": "CEFTRIAXONE 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM234",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 11 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM379",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*360MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CERV003",
                "materialDescription": "POLAR/POLAR-B CERV.PEEK CAGE INSTR.SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM392",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*380MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCAL003",
                "materialDescription": "ELECTRONIC ADULT SCALE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM110",
                "materialDescription": "3.5 MM LOCKING SCREW X 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GUED007",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYNGEAL CANNULA 4",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BAND028",
                "materialDescription": "BANDAGE CREPE 15 CM X 4.5 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400COUC001",
                "materialDescription": "EXAMINATION COUCH",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE012",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE027",
                "materialDescription": "FIX TIBIAL INSERT PS 11MM SIZE 3",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01BA0402T",
                "materialDescription": "PREDNISOLONE 1% EYE DROPS 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV094",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 07X14X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM391",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*360MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C03CA0101P",
                "materialDescription": "FUROSEMIDE 10MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01AX1004P",
                "materialDescription": "PROPOFOL 2% INJECTION 20ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P02CA0101E",
                "materialDescription": "MEBENDAZOLE 100 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE014",
                "materialDescription": "FIX CEMENTED TIBIAL COMPONENT SIZE 02",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DTRO001",
                "materialDescription": "DRUG DISPENSING TROLLEY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BAGS002",
                "materialDescription": "BAG FOR SPECIMEN TRANSPORT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400HFIL001",
                "materialDescription": "H-FILES 25MM  SIZE 15-40",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05CB0101T",
                "materialDescription": "SODIUM CHLORIDE 0.9% NASAL DROP 10 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM340",
                "materialDescription": "5.0 MM  LOCKING  SCREW X 20  MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AX0701T",
                "materialDescription": "HYPOCHLORITE (BLEACH) 2.5G TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CURE001",
                "materialDescription": "CURETAGE SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01AA0901T",
                "materialDescription": "TETRACYCLINE 1% EYE OINTMENT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11BA0101P",
                "materialDescription": "MULTIVITAMIN INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400KIDN002",
                "materialDescription": "METAL KIDNEY-SHAPED BASIN",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C08CA0501E",
                "materialDescription": "NIFEDIPINE 10MG TABLET RAPID RELEASE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR035",
                "materialDescription": "ACETABULAR CUP D:56MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM203",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 4 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN499",
                "materialDescription": "METALIC LOOP WITH HOLDER  NON STERILE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03AA0101P",
                "materialDescription": "ADRENALINE(EPINEPHRINE) 1MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A12CC0203P",
                "materialDescription": "MAGNESIUM SULFATE 10% INJECTION 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BAND016",
                "materialDescription": "BANDAGE CREPE 15 CM X 4 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT033",
                "materialDescription": "ARTICULATOR PAPER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "A07BA0104E",
                "materialDescription": "ACTIVATED CHARCOAL 500 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM402",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*360MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM360",
                "materialDescription": "ELASTIC INTERLOCKING NAILS  2.5*400MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRUM004",
                "materialDescription": "DRUM FOR STERILISATION 16.5X15CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM490",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 5 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BAND001",
                "materialDescription": "BANDAGE CREPE 10 CM X 4 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500KNEE035",
                "materialDescription": "FIX TIBIAL INSERT PS 11MM SIZE 5",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D11AC0601T",
                "materialDescription": "POVIDONE IODINE 10% 100ML SOLUTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CR0203E",
                "materialDescription": "AMOXICILLIN&CLAVULANIC ACID 200/85MG SP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT018",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 16 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CF0203E",
                "materialDescription": "CLOXACILLIN 500 MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R03CA0201P",
                "materialDescription": "EPHEDRINE HYDROCHLORIDE 50MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM251",
                "materialDescription": "OLECRANON HOOK REC. LOCK PLATE 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM152",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-34MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT022",
                "materialDescription": "DYCAL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM380",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI009",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BE0108R",
                "materialDescription": "PARACETAMOL 250MG SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE005",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 05 SIDE R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R01BA5302E",
                "materialDescription": "PAIDOTERIN 100ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM458",
                "materialDescription": "7.3 MM CANNULATED SCREWS 105MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM420",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*340MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR006",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 06",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB004",
                "materialDescription": "OXIS TITANIUM ROD 3.5 X 180 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J06AA0301P",
                "materialDescription": "SNAKE VENOM ANTISERUM 10ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HEEL006",
                "materialDescription": "CALCANEAL LOCKING PLATE III 71MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02BA0102E",
                "materialDescription": "CIMETIDINE 400 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05BA0302P",
                "materialDescription": "GLUCOSE 10% ISOTONIC SOLUTION 250 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM471",
                "materialDescription": "BLADE SCREW 75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM478",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 55MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT006",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 18 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM095",
                "materialDescription": "3.5 MM LOCKING SCREW X 42 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ACCU002",
                "materialDescription": "ACCUE CHECK INSTANT STRIPS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400RUSH001",
                "materialDescription": "RUSH PIN 3MM X 180MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR043",
                "materialDescription": "ACETABULAR LINER 0? ID:36MM OD:54MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM492",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE030",
                "materialDescription": "FIX TIBIAL INSERT PS 9MM SIZE 4",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M04AA0101E",
                "materialDescription": "ALLOPURINOL 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400STIR001",
                "materialDescription": "ROUND STIR BAR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM404",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 7 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM228",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 7 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WIRE001",
                "materialDescription": "DENTAL WIRE SOFT 0.4MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM487",
                "materialDescription": "FEMUR LC-DCP 10 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CLIP002",
                "materialDescription": "MICHEL CLIP 14MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00033",
                "materialDescription": "CEFTAZIDIME 2000/500MG POW 1X10 VL GAP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FETO001",
                "materialDescription": "DOPPLER FETOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01DD0102P",
                "materialDescription": "CEFOTAXIME 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000909",
                "materialDescription": "IV STAINLESS STEEL SERUM STAND",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR012",
                "materialDescription": "COCR FEMORAL HEAD D:28MM NECK L:+0MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM325",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-36MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT023",
                "materialDescription": "CURVED ELEVATORS (LEFT)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BLOO008",
                "materialDescription": "SAHLI’S HEMOGLOBINOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT014",
                "materialDescription": "DYCAL APPLICATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D01BA0101E",
                "materialDescription": "GRISEOFULVIN 125MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CA0401E",
                "materialDescription": "AMOXICILLIN 125MG/5ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC036",
                "materialDescription": "ANATOMICAL FORCEPS WITH TOOTH 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM220",
                "materialDescription": "HUMERUS LC-DCP 8 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT057",
                "materialDescription": "DENTAL PROBES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D06AX0701T",
                "materialDescription": "GENTAMYCIN OINTMENT 0.1 %",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C05CA0301E",
                "materialDescription": "DIOSMIN/HESPERIDIN (DAFLON) 450/50MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C07AB0303E",
                "materialDescription": "ATENOLOL 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01BA0102T",
                "materialDescription": "DEXAMETHASONE SOD.PHOS 0 1% 5ML EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03AE0401E",
                "materialDescription": "MULT.MICRONUTRIENT SUPP.(MMS) TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM450",
                "materialDescription": "7.3 MM CANNULATED SCREWS 65MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM417",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*400MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000836",
                "materialDescription": "CONTAINER PATHOLOGY 8OZ",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE014",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01CA0102T",
                "materialDescription": "DEXAMETHAZONE 0.1%/GENTAMYCINE 0.3% EYE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400IMPL006",
                "materialDescription": "PELVIC RECONSTRUCTION INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT010",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 26 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01AE0301T",
                "materialDescription": "CIPROFLOXACIN 0.3% EYE DROPS 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM464",
                "materialDescription": "BLADE SCREW 110MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00038",
                "materialDescription": "SULFAMETH/TRIM 400MG/80MG/5ML 5X5ML AMP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE034",
                "materialDescription": "FIX TIBIAL INSERT PS 9MM SIZE 5",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM194",
                "materialDescription": "S-TYPE CLAVICLE LOCK PLATE-II 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01GX0101T",
                "materialDescription": "CROMOGLYCATE DISODIUM 2% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR001",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 01",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AA0201E",
                "materialDescription": "PHENOBARBITAL 30MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05XA0201P",
                "materialDescription": "SODIUM BICARBONATE 8.4% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11BA0102E",
                "materialDescription": "MULTIVITAMIN SYRUP 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D11AH0601T",
                "materialDescription": "CRISABOROLE OINTMENT 2% (STAQUIS)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE015",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM447",
                "materialDescription": "FEMUR SUPRAC.RVS INTERLOCK NAIL 10*200MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE004",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PEDA001",
                "materialDescription": "PEDAL MEDICAL BIN 15L PLASTIC",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01DD5201P",
                "materialDescription": "CEFTAZIDIME/AVIBACTAM 2/0.5G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR030",
                "materialDescription": "ACETABULAR CUP D:46MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT024",
                "materialDescription": "DENTAL MIRROR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM396",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*420MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STET001",
                "materialDescription": "STETHOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00012",
                "materialDescription": "CISATRACURIUM 10MG/5ML SSOL 1X10 GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM222",
                "materialDescription": "HUMERUS LC-DCP 11 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G01AF0202V",
                "materialDescription": "CLOTRIMAZOLE VAGINAL TABLET 100MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM259",
                "materialDescription": "RECONSTRUCTION COMP.LOCK PLATE 5HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM316",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-18MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM409",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*420MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR022",
                "materialDescription": "BIPOLAR HEAD D:46MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE044",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.5X50 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05CB0101P",
                "materialDescription": "SODIUM CHLORIDE 0.9% ISOTONIC SLN 500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C10AA0503E",
                "materialDescription": "ATORVASTATIN 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM444",
                "materialDescription": "FEMUR SUPRAC. RVS INTERLOCK NAIL 9*360MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AB0303P",
                "materialDescription": "FENTANYL CITRATE 100 µG/ML AMP 2ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "H02AB0202E",
                "materialDescription": "DEXAMETHASONE 0.5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BE0101P",
                "materialDescription": "PARACETAMOL 10 MG/ML SOLUTION FOR INFUSI",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE038",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.0X40 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM373",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*55MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00088",
                "materialDescription": "DEBRIDAT 200MG TAB 2X15 BLST FR",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM454",
                "materialDescription": "7.3 MM CANNULATED SCREWS 85MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V07AV0102T",
                "materialDescription": "CAMPHER 10% OINTMENT 50G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM410",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*340MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE040",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.0X50 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0703E",
                "materialDescription": "DHPA 20/160 MG TAB 3 BLISTER/COATED TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C09CA0101E",
                "materialDescription": "LOSARTAN 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200DIAL007",
                "materialDescription": "DIALYSIS KIT DIALYSER 17H",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CANC159",
                "materialDescription": "2.7 MM LOCKING SCREWS X 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM161",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-48MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AX0804T",
                "materialDescription": "ETHANOL SOLUTION 5L",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM204",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 5 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D07AC0105T",
                "materialDescription": "BETAMETHASONE VALERATE 0.1% OINTMENT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT009",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 24 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM346",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*45MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV093",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 07X12X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SWAB004",
                "materialDescription": "ALCOHOL SWABS (PREPAD)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM282",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 26 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUCT002",
                "materialDescription": "CLOSE WOUND SUCTION DRAIN 12FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N03AE0102E",
                "materialDescription": "CLONAZEPAM 2 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R03CC0201P",
                "materialDescription": "SALBUTAMOL 500µG/1ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SUCT001",
                "materialDescription": "CLOSE WOUND SUCTION DRAIN 10FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400FORC001",
                "materialDescription": "COLLIN HEMOSTATIC FORCEPS 16CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRAY005",
                "materialDescription": "STAINLESS STEEL INSTRUMENT TRAY 12\"X10\"\"\"\"\"\"\"",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM192",
                "materialDescription": "S-TYPE CLAVICLE LOCK PLATE-II 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM299",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X40 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR058",
                "materialDescription": "ACETABULAR SCREW D:6.5MM L:25MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM296",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X46 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR009",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 09",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM162",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L04AB0401P",
                "materialDescription": "ADALIMUMAB 40MG / 0.8 ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DELI001",
                "materialDescription": "DELIVERY KIT REUSABLE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB015",
                "materialDescription": "NORMMED LAMINAR HOOK S.W/NRW.BLD 05X05",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM458",
                "materialDescription": "LAG SCREW 70MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01CD0201P",
                "materialDescription": "DOCETAXEL 80MG/8ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM396",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 5 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM448",
                "materialDescription": "FEMUR SUPRAC.RVS INTERLOCK NAIL 10*220MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01ED0104T",
                "materialDescription": "TIMOLOL / DORZOLAMID EYE DROP 5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM371",
                "materialDescription": "DHS LAG SCREW 6.5 X 100 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRUM012",
                "materialDescription": "DRUM FOR STERILISATION 39X25 CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM076",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 38 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM096",
                "materialDescription": "3.5 MM LOCKING SCREW X 40 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10AE0101P",
                "materialDescription": "INSULIN HUM 100UI/ML INJ. LONG-ACTING",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HUMI001",
                "materialDescription": "HUMIDIFIER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM337",
                "materialDescription": "5.0 MM  LOCKING  SCREW X 28 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM359",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*55MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM355",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*35MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI028",
                "materialDescription": "TIBIAL PL.MED.LOCK PLAT L/R 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC034",
                "materialDescription": "STAINLESS STEEL HEMOSTATIC FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CA0404E",
                "materialDescription": "AMOXICILLIN 500MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR003",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 03",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM450",
                "materialDescription": "FEMUR SUPRAC.RVS INTERLOCK NAIL 10*340MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCRE001",
                "materialDescription": "OXIS-PLUS INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00011",
                "materialDescription": "CISATRACURIUM 20MG/10ML SSOL 1X10 GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D08AG0201T",
                "materialDescription": "POVIDONE-IODINE 10% SOLUTION 200ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM386",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*320MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM436",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 85MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GAUZ001",
                "materialDescription": "ABDOMINAL GAUZE STERILE 45CMX45CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "P01BF0104E",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TABL(6X4)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM286",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCPT001",
                "materialDescription": "SCALPEL HANDLE NUMBER 3",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D06BA0102T",
                "materialDescription": "SILVER NITRATE PENCIL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM354",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE022",
                "materialDescription": "RPDFX DUAL L.P.SCR 5.5X50 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA0202P",
                "materialDescription": "CIPROFLOXACIN INJECTION 2MG/ML 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400COWH001",
                "materialDescription": "COWHORN FORCEPS-LOWER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ENDO001",
                "materialDescription": "ENDO Z BUR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM380",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*380MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HAEM001",
                "materialDescription": "HAEMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00062",
                "materialDescription": "BORTEZOMIB 2.5MG SFDPO 1X1 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10BA0202E",
                "materialDescription": "METFORMIN 850MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM493",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 7 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05BA1202E",
                "materialDescription": "ALPRAZOLAM 0.5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM399",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*320MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03AC0203H",
                "materialDescription": "SALBUTAMOL2.5MG/2.5ML SOL. FOR NEBULISER",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM247",
                "materialDescription": "OLECRANON HOOK REC. LOCK PLATE 4 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OTOS001",
                "materialDescription": "OTOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01FA0103E",
                "materialDescription": "ERYTHROMYCIN 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB031",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 24X09 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L02AE0301P",
                "materialDescription": "GOSERELIN (ZOLADEX 3.6MG) INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C07AB0301E",
                "materialDescription": "ATENOLOL 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT025",
                "materialDescription": "HIGH SPEED HAND PIECE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0501R",
                "materialDescription": "DICLOFENAC 100MG SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM494",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 9 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR036",
                "materialDescription": "ACETABULAR CUP D:58MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CERV001",
                "materialDescription": "TRIMI ANTERIOR CERVICAL PLATE INSTR SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03AD0101P",
                "materialDescription": "PAPAVERINE 20MG/ML INJ",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM472",
                "materialDescription": "BLADE SCREW 70MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A11EA0101E",
                "materialDescription": "VITAMIN B-COMPLEX TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03XA0102P",
                "materialDescription": "ERYTHROPOIETIN BETA 4000UI INJ/SYRINGE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE012",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 06 SIDE L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE007",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 01 SIDE L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM395",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*400MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM459",
                "materialDescription": "7.3 MM CANNULATED SCREWS 110MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N07AA0102P",
                "materialDescription": "NEOSTIGMINE 2.5MCG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM455",
                "materialDescription": "LAG SCREW 55MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI021",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01AB0602H",
                "materialDescription": "ISOFLURANE LIQUID FOR INHALATION 250 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM377",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*340MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DIAL005",
                "materialDescription": "DIALYS. POWDER A SOLUTION W/DEXTROSE/KIT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N05BA0502E",
                "materialDescription": "CLORAZEPATE 10MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM107",
                "materialDescription": "3.5 MM LOCKING SCREW X 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01BB0102P",
                "materialDescription": "HYPERBARIC BUPIVACAIN 0.5% 4ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM197",
                "materialDescription": "CLAVICAL CLAW LOCKING PLATES 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C02DB0201P",
                "materialDescription": "HYDRALAZINE 20MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE002",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 8 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCAL014",
                "materialDescription": "SCALE WITH HEIGHT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V07AV0103T",
                "materialDescription": "PRESEPT(TROCLOSENE 50%  EFRV.DESINF.TAB)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI034",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 9 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM078",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 34 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01BA0403T",
                "materialDescription": "PREDNISOLONE EYE DROPS 1% 5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM104",
                "materialDescription": "3.5 MM LOCKING SCREW X 24 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AF0102E",
                "materialDescription": "CARBAMAZEPINE 100MG/5ML SYRUP 250 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV092",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 06X14X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400KIDN001",
                "materialDescription": "CUFF BLADDER MEDIUM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500PELV002",
                "materialDescription": "PELVIS LOCKING PLATE 6 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM270",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 5 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI035",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 11HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE041",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.5X35 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM264",
                "materialDescription": "RECONSTRUCTION COMP.LOCK PLATE 10HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL007",
                "materialDescription": "7.5 CANNULATED SCREW INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200MICR005",
                "materialDescription": "MICROSCOPE CX22 OBJECTIV 4X10X40X100X",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01AA0201E",
                "materialDescription": "DOXYCYCLINE 100 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM363",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM477",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM308",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X22 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM266",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 3 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT050",
                "materialDescription": "IMPRESSION TRAY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AF0103E",
                "materialDescription": "CARBAMAZEPINE TABLET SR 400MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A06AB0202E",
                "materialDescription": "BISACODYL 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BLOO004",
                "materialDescription": "BLOOD BAGS COOL BOXES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM437",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 90MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR008",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 08",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM430",
                "materialDescription": "FEMORAL&RECO.INTERLOCK NAILS 11*380MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB027",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 22X12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM320",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-26MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J02AC0301E",
                "materialDescription": "VORICONAZOLE 200 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400THER003",
                "materialDescription": "DIGITAL FREEZE THERMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM362",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*70MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05BC0102P",
                "materialDescription": "MANNITOL 20% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AB0201E",
                "materialDescription": "PHENYTOIN 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05BA0309P",
                "materialDescription": "GLUCOSE ISOTONIC 5% 500 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MONI009",
                "materialDescription": "BP MONITOR  DIGITAL  UPPER ARM  LARGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM209",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 7 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0101E",
                "materialDescription": "INDOMETHACIN 25MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM466",
                "materialDescription": "BLADE SCREW 100MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200NEED011",
                "materialDescription": "INSULINE SYRINGE 1ML  100IU + NEEDLE 27G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR025",
                "materialDescription": "BIPOLAR HEAD D:52MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM230",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR052",
                "materialDescription": "ACETABULAR LINER 20? ID:36MM OD:54MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CLIP001",
                "materialDescription": "MICHEL CLIP 12MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM158",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-44MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI037",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 13HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM265",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 3 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPEC006",
                "materialDescription": "SPECULUM VAGINAL 100 X 35 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AA0106E",
                "materialDescription": "MORPHINE ORAL SOLUTION 5MG/5ML 500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C09AA0103E",
                "materialDescription": "CAPTOPRIL TAB.12.5 MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HIPR002",
                "materialDescription": "STEM/BIPOLAR HIP INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM217",
                "materialDescription": "MEDIAL HUMERAL PLATES 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "115NNNN033",
                "materialDescription": "HYDROGEN PEROXYDE 3%  120ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R06AD0201E",
                "materialDescription": "PROMETHAZINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB026",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 22X11 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LADD001",
                "materialDescription": "STEPLADDER (2 STEPS)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B01AA0301E",
                "materialDescription": "WARFARIN 1MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01EE0102E",
                "materialDescription": "SULFAMETHOX/TRIMETH(COTRIMOX200/40MG SYR",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200EECG005",
                "materialDescription": "ECG GEL 250 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "R06AD0202E",
                "materialDescription": "PROMETHAZINE 5MG/ML 60ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM276",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 38 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM433",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 70MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500PELV005",
                "materialDescription": "PELVIS LOCKING PLATE 9 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00053",
                "materialDescription": "BUSULFAN 60MG/10ML SSOL 1X8 GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01BB5203P",
                "materialDescription": "LIDOCAINE 2%+ EPINEPHRINE 1/80000 DENTAL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02CX0201P",
                "materialDescription": "CLONIDINE 150 µG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A07AA0501P",
                "materialDescription": "POLYMIXIN B 500 000UI INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02BB0101E",
                "materialDescription": "MISOPROSTOL 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200DIAL006",
                "materialDescription": "DIALYSIS KIT DIALYSER 15H",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500LLIM479",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V08AB0203E",
                "materialDescription": "IOHEXOL 350MG I/ML  100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BE0103E",
                "materialDescription": "PARACETAMOL 100 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B02AA0201E",
                "materialDescription": "TRANEXAMIC ACID 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB008",
                "materialDescription": "OXIS TRANSVERSE LINK 40 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00091",
                "materialDescription": "ALVITYL SP 150ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM315",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-16MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM103",
                "materialDescription": "3.5 MM LOCKING SCREW X 26 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01AX0301P",
                "materialDescription": "KETAMINE 50MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM283",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 24 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03FA0101P",
                "materialDescription": "METOCLOPRAMIDE 5MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR060",
                "materialDescription": "ACETABULAR SCREW D:6.5MM L:35MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM326",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-38MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR059",
                "materialDescription": "ACETABULAR SCREW D:6.5MM L:30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPEC003",
                "materialDescription": "SPECULUM LARGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B03AD0102E",
                "materialDescription": "FERROU SULF 200MG/FOLIC AC 0.25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC004",
                "materialDescription": "STRAIGHT MOSQUITO FORCEPS 12CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AA0102E",
                "materialDescription": "MORPHINE 30MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE008",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB002",
                "materialDescription": "OXIS OCCIPITAL ROD/45° ANGLED 150MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BA0104E",
                "materialDescription": "ACETYLSALICYLIC ACID 300 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D06BB0301T",
                "materialDescription": "ACICLOVIR CREAM 5% 10G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AD0101P",
                "materialDescription": "HALOPERIDOL 5MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM248",
                "materialDescription": "OLECRANON HOOK REC. LOCK PLATE 4 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM351",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*70MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM444",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*18MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM401",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*20MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM232",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 9 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM191",
                "materialDescription": "S-TYPE CLAVICLE LOCK PLATE-II 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM144",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-18MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM491",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 5 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM285",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB016",
                "materialDescription": "NORMMED LAMINAR HOOK S.W/NRW.BLD 05X07",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D02AB0103T",
                "materialDescription": "ZINC OXIDE OINTMENT 50G 20% W/W",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC013",
                "materialDescription": "CHEATLE FORCEPS JAR LONG",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM385",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*420MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05BA0307P",
                "materialDescription": "GLUCOSE ISOTONIC 10% 500 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI030",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 5 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BE0107E",
                "materialDescription": "PARACETAMOL 120MG/5ML SYRUP  100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV095",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 08X12X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R01BA5303T",
                "materialDescription": "PHENYLEPHRINE/HYDROCORTISONE SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM463",
                "materialDescription": "LAG SCREW 95MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM305",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X28 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01AX1003P",
                "materialDescription": "PROPOFOL 1% 20ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM102",
                "materialDescription": "3.5 MM LOCKING SCREW X 28 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM207",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM324",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-34MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV109",
                "materialDescription": "PLEXUS ROD 6.0X280",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GUED005",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYNGEAL CANNULA 2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200KNIV001",
                "materialDescription": "PLATER KNIVES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT047",
                "materialDescription": "DIAMOND BURS FOOTBALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06BX0301E",
                "materialDescription": "PIRACETAM 800 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400LADD003",
                "materialDescription": "STEPLADDER (ESCABOT)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM093",
                "materialDescription": "3.5 MM LOCKING SCREW X 46 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02AB0101E",
                "materialDescription": "ALUMINIUM HYDROXIDE 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT025",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 30 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB018",
                "materialDescription": "NORMMED LAMINAR HOOK S.W/NRW.BLD 07X06",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT011",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 28 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM412",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*360MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06AB0301E",
                "materialDescription": "FLUOXETINE 20 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM460",
                "materialDescription": "6.0 MM F.N.D.H.CANN.COMPRSS SCREWS 75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM406",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200EECG003",
                "materialDescription": "ELECTRODE ECG ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM224",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 5 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM301",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X36 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE019",
                "materialDescription": "RPDFX DUAL L.P.SCR 5.5X35 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE036",
                "materialDescription": "FIX TIBIAL INSERT PS 13MM SIZE 5",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM422",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*360MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM260",
                "materialDescription": "RECONSTRUCTION COMP.LOCK PLATE 6HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE032",
                "materialDescription": "FIX TIBIAL INSERT PS 13MM SIZE 4",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB024",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 22X09 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TEMP001",
                "materialDescription": "TEMPERATURE DATA LOGGER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM406",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*400MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B01AF0101E",
                "materialDescription": "RIVAROXABAN 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC025",
                "materialDescription": "ANATOMICAL FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE029",
                "materialDescription": "RPDFX DUAL L.P.SCR 6.5X35 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR045",
                "materialDescription": "ACETABULAR LINER 0? ID:36MM OD:58MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "H02AB0901E",
                "materialDescription": "HYDROCORTISONE SODIUM 100MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM499",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 13HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI007",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC008",
                "materialDescription": "LOWER MOLAR FORCEPS(CHILD)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM415",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*380MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRUM002",
                "materialDescription": "DRUM FOR STERILISATION 13X 15CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM411",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CA0101P",
                "materialDescription": "AMPICILLIN 500MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR017",
                "materialDescription": "COCR FEMORAL HEAD D:36MM NECK L:-3MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MB0201E",
                "materialDescription": "NALIDIXIC ACID 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02AB1001E",
                "materialDescription": "ALUMINIUM HYDROX/MAGN(120/250)MG SP100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C01AA0501P",
                "materialDescription": "DIGOXIN 250MCG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AF0101E",
                "materialDescription": "FLUPENTIXOL 1 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400GRAV001",
                "materialDescription": "GRAVIDOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI018",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV096",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 08X14X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB033",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 24X11 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM438",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 95MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC021",
                "materialDescription": "DOYEN INTESTINAL FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM219",
                "materialDescription": "HUMERUS LC-DCP 6 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BOWL002",
                "materialDescription": "MIXING BOWLS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRUM008",
                "materialDescription": "DRUM FOR STERILISATION 39X29CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S02AA1501T",
                "materialDescription": "CIPROFLOXACIN EYE DROP 0.3% 5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200WIRE002",
                "materialDescription": "SOFT WIRE 0.5MM/FLEXIBLE WIRE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE046",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 7.5X40 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM453",
                "materialDescription": "7.3 MM CANNULATED SCREWS 80MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000929",
                "materialDescription": "REUSABLE BREATHING KIT REF. 100761110",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE032",
                "materialDescription": "PIPETTE MULTICHANEL 20-200µL (8 CHANNEL)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR005",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 05",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500OCCI001",
                "materialDescription": "OXIS OCCIPITAL PLATE LARGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM388",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*340MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR007",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 07",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM486",
                "materialDescription": "FEMUR LC-DCP 8 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE035",
                "materialDescription": "MICROPIPETT 50-200 µL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM440",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*26MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N04AA0201E",
                "materialDescription": "BIPERIDEN 2MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AG0201E",
                "materialDescription": "PIMOZIDE 1MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE022",
                "materialDescription": "FIX TIBIAL INSERT PS 9MM SIZE 2",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM205",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 5 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM408",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000200",
                "materialDescription": "FLUDITEC(CARBOCYSTEINE)20MG/ML2% 100 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01FA0901E",
                "materialDescription": "CLARITHROMYCIN 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CANC158",
                "materialDescription": "2.7 MM LOCKING SCREWS X 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L04AB0101P",
                "materialDescription": "ETANERCEPT 50MG / ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CE0201E",
                "materialDescription": "PENICILLIN V TABLET 250 MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE001",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 01 SIDE R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM267",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 4 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0501P",
                "materialDescription": "DICLOFENAC 75MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D06AA0401T",
                "materialDescription": "TETRACYCLINE OINTMENT 3% 15G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM441",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*24MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000930",
                "materialDescription": "REUSABLE FLOW SENSOR (FIO2 SENSOR)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ERLE002",
                "materialDescription": "ERLENMEYER FLASKS 500ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "H02AB0201P",
                "materialDescription": "DEXAMETHASONE 4MG/ML 1ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GLUM001",
                "materialDescription": "GLUCOMETER MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR026",
                "materialDescription": "BIPOLAR HEAD D:54MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C05AA0101R",
                "materialDescription": "ANTI-HEMORROID SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400RACK002",
                "materialDescription": "RACK 81 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR040",
                "materialDescription": "ACETABULAR LINER 0? ID:28MM OD:48MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV110",
                "materialDescription": "PLEXUS ROD 6.0X300",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM275",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 40 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AA0101P",
                "materialDescription": "CHLORPROMAZINE 25MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00084",
                "materialDescription": "SMOFKABIVEN 1904ML PERIFERAL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE009",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 6 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CE0901P",
                "materialDescription": "PROCAINE BENZYLPENICILLIN 4 MUI INJECTIO",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05AA0101P",
                "materialDescription": "HUMAN ALBUMIN 20% INJECTION 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10BD0802E",
                "materialDescription": "VILDAGLIPTIN/METFORMIN TABLET 50/500MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB005",
                "materialDescription": "OXIS MULTIAXIAL CONNECTOR 30-35MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AL0101E",
                "materialDescription": "SULPIRIDE 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM013",
                "materialDescription": "DHS LAG SCREW 6.5 OR ABOVE X 85 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM213",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 9 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HEEL002",
                "materialDescription": "CALCANEAL LOCKING PLATE III 51MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI024",
                "materialDescription": "TIBIAL PL.MED.LOCK PLAT L/R 4 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT045",
                "materialDescription": "DIAMOND BURS STRAIGHT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00083",
                "materialDescription": "RUXIENCE 10MG/ML SSOL 1X10ML GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT029",
                "materialDescription": "BARBED BROACHES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA0202E",
                "materialDescription": "CIPROFLOXACIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V07AV0101T",
                "materialDescription": "PRESEPT DESINFECTANT 50% POWDER",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C01CA0301P",
                "materialDescription": "NOREPINEPHRINE(NORADRENAL)2MG/ML 2ML INJ",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM344",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*35MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE003",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 03 SIDE R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE013",
                "materialDescription": "FIX CEMENTED TIBIAL COMPONENT SIZE 01",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AA0101E",
                "materialDescription": "MORPHINE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C08CA0102E",
                "materialDescription": "AMLODIPINE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01BA0701T",
                "materialDescription": "FLUOROMETHOLONE 1MG/ML EYE DROP (FLUCON)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05BA0101E",
                "materialDescription": "DIAZEPAM 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CYLI005",
                "materialDescription": "OXYGEN CYLINDERS WITH ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0502P",
                "materialDescription": "DICLOFENAC 25MG/ML 3ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE003",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 10 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A07DA0501E",
                "materialDescription": "LOPERAMIDE OXIDE 2MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AA0202E",
                "materialDescription": "PHENOBARBITAL 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BE0301P",
                "materialDescription": "ARTESUNATE 60 MG POWDER INJ WITH SOLVENT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM443",
                "materialDescription": "FEMUR SUPRAC. RVS INTERLOCK NAIL 9*340MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A11DA0101E",
                "materialDescription": "THIAMINE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SCIS009",
                "materialDescription": "SCISSORS STRAIGHT WITH SHARP TIP 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM398",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*320MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL003",
                "materialDescription": "LOCKING PLATE LOWER LIMB INSTRUM. SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C07AG0201E",
                "materialDescription": "CARVEDILOL 6.25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M03AB0101P",
                "materialDescription": "SUXAMETHONIUM CHLORIDE 50MG/1ML INJ 2ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV090",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 05X14X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400THER002",
                "materialDescription": "MEDICAL THERMOMETER  DIGITAL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0101E",
                "materialDescription": "ARTEMET/LUMEFANT 20/120MG TAB(6X1)(DISP)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01CA0101T",
                "materialDescription": "DEXAMETHASONE 0.35% + NEOMYCIN 1% EYE DR",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01EE0103E",
                "materialDescription": "SULFAMETHOX/TRIMETH(COTRIMOX)400/80MGTAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT019",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 18 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM202",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 4 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STAN001",
                "materialDescription": "MOBILE INFUSION STAND",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL013",
                "materialDescription": "ELASTIC NAIL INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L02BX0301E",
                "materialDescription": "ABIRATERONE ACETATE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01AX1001P",
                "materialDescription": "PROPOFOL 1% 10ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI008",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB012",
                "materialDescription": "NORMMED LAMINAR HOOK FLEXIBLE 5X5",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10BK0101E",
                "materialDescription": "DAPAGLIFLOZIN 10MG FILM-COATED TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE006",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 06 SIDE R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S02AA0101T",
                "materialDescription": "CHLORAMPHENICOL 5% EAR DROPS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01BB0104P",
                "materialDescription": "BUPIVACAINE ISOBARE 0.5% 5MG/ML 10ML INJ",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B02BA0102P",
                "materialDescription": "PHYTOMENADIONE 1MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM319",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-24MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TOUR001",
                "materialDescription": "ADULT TOURNIQUET",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "A12BA0102P",
                "materialDescription": "POTASSIUM CHLORIDE 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CE0102P",
                "materialDescription": "BENZYLPENICILLIN SODIUM 5 MUI INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C03AA0302E",
                "materialDescription": "HYDROCHLOROTHIAZIDE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE045",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.5X55 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R06AE0701E",
                "materialDescription": "CETRIZINE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MONI003",
                "materialDescription": "BLOOD PRESSURE MONITOR  MANUAL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LIGH006",
                "materialDescription": "HEAD LIGHT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT014",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 8.0 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WIRE002",
                "materialDescription": "DENTAL WIRE SOFT 0.5MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R06AB5401E",
                "materialDescription": "C.M/SD/C/M(CADISTIN)(2/44/0.8)MG SP100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BA0103E",
                "materialDescription": "ACETYLSALICYLIC ACID 75 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI031",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE034",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 6.5X45 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC051",
                "materialDescription": "ANATOMICAL FORCEPS WITHOUT TOOTH 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200AUTO002",
                "materialDescription": "AUTOCLAVE TAPE TESTER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT011",
                "materialDescription": "ALVOGYL PASTE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV100",
                "materialDescription": "PLEXUS ROD 6.0X100",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CR0205P",
                "materialDescription": "AMOXICILLIN 1000MG+ CLAVULANICA ACID 200",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R05CB0302E",
                "materialDescription": "CARBOCISTEINE 5% SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB019",
                "materialDescription": "NORMMED LAMINAR HOOK S.W/NRW.BLD 07X07",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV107",
                "materialDescription": "PLEXUS ROD 6.0X240",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI026",
                "materialDescription": "TIBIAL PL.MED.LOCK PLAT L/R 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM373",
                "materialDescription": "DHS LAG SCREW 6.5 OR ABOVE X 55 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL008",
                "materialDescription": "DHS INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03BA0103H",
                "materialDescription": "BECLOMETHASONE 200MCG/DOSES SPRAY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M04AA0103E",
                "materialDescription": "ALLOPURINOL 300MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D07AC0104T",
                "materialDescription": "BETAMETHASONE VALERATE 0.1% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CATH029",
                "materialDescription": "DIALYSIS CATH CHRONC DB LUMEN 14.5FX28CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM077",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 36 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM368",
                "materialDescription": "135?DHS LOCK COMPRES PLATES-II  7 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUCT005",
                "materialDescription": "CLOSE WOUND SUCTION DRAIN 18FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM278",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 34 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00060",
                "materialDescription": "OXORUBICIN 2MG/ML SSOL 1X25ML PVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM375",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*45MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BE0107R",
                "materialDescription": "PARACETAMOL 125MG SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B01AA0303E",
                "materialDescription": "WARFARIN 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM221",
                "materialDescription": "HUMERUS LC-DCP 10 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM317",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-20MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM231",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 9 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400THER004",
                "materialDescription": "DIGITAL MINI MAX THERMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00071",
                "materialDescription": "TOFACITINIB PFIZER 5MG FCT 4X14 BLS GAP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM073",
                "materialDescription": "3.5 MM CORTICAL SCREWS X44MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03BB0101P",
                "materialDescription": "BUTYLSCOPOLAMINE 20MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03AC0302E",
                "materialDescription": "LEVONORGESTREL(MICROLUT)0.03MG35TAB/CYCL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM353",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*80MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G04CA5201P",
                "materialDescription": "TAMSULOSIN+DUTASTERIDE 0.4/0.5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV070",
                "materialDescription": "TRIMI CERVICAL ANT.PLAT SCRW-REV L 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM357",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*45MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HOLD009",
                "materialDescription": "TIPS HOLDER  WHITE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C03CA0102E",
                "materialDescription": "FUROSEMIDE 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200ENDO002",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 3.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500LLIM390",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*360MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM309",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM405",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*24MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE004",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 04 SIDE R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRAY003",
                "materialDescription": "KIDNEY TRAY  STAINLESS STEEL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR047",
                "materialDescription": "ACETABULAR LINER 0? ID:36MM OD:62MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC150",
                "materialDescription": "2.7 MM LOCKING SCREWS X 32 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05BA0101P",
                "materialDescription": "DIAZEPAM 5MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI023",
                "materialDescription": "TIBIAL PLATEA MED LOC PLATE L/R4 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CA0405E",
                "materialDescription": "AMOXICILLIN 250MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R06AD0201P",
                "materialDescription": "PROMETHAZINE 25MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GUED012",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYN CANNULA 000 PED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500KNEE018",
                "materialDescription": "FIX TIBIAL INSERT PS 9MM SIZE 1",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE032",
                "materialDescription": "RPDFX DUAL L.P.SCR 6.5X50 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE035",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 6.5X50 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01EE0101E",
                "materialDescription": "SULFAMETHOXAZOL/TRIMETHOPRI 100/20MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE001",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 6 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM424",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*380MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AN0101E",
                "materialDescription": "LITHIUM 400MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N07CA0202E",
                "materialDescription": "CINNARIZINE 75 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400IMPL004",
                "materialDescription": "LOWER LIMB STERLIZATION SCREW BOX //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P02CA0301E",
                "materialDescription": "ALBENDAZOLE 400MG/10ML SUSPENSION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM229",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CA0406E",
                "materialDescription": "AMOXICILLIN DISPERSIBLE 125 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00080",
                "materialDescription": "PROSTIN VR PED 500MCG SSOL 5X1ML AMP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM348",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*55MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AG0206T",
                "materialDescription": "POVIDONE-IODINE 10% SOLUTION 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM288",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06AA0901E",
                "materialDescription": "AMITRIPTYLINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D04AB0105T",
                "materialDescription": "LIDOCAINE 10% 10MG/50 ML SPRAY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11DA0102E",
                "materialDescription": "THIAMINE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01DH0201P",
                "materialDescription": "MEROPENEM 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C01AA0503E",
                "materialDescription": "DIGOXIN 250MCG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM392",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 4 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA0601E",
                "materialDescription": "NORFLOXACIN 400MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM364",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*80MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AA0201P",
                "materialDescription": "PHENOBARBITAL 100MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HYST002",
                "materialDescription": "HYSTEROMETER 32CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE033",
                "materialDescription": "FIX TIBIAL INSERT PS 15MM SIZE 4",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM280",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 30 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500PELV001",
                "materialDescription": "PELVIS LOCKING PLATE 5 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CR0206E",
                "materialDescription": "AMOX/CLAV ACID(200/28.5)MG SYRUP 60ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM432",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 65MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AG0107E",
                "materialDescription": "VALPROIC ACID SLOW RELEASE 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV073",
                "materialDescription": "TRIMI CERVICAL ANT.PLAT SCRW-REV L 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N04BA0202E",
                "materialDescription": "LEVODOPA 250MG + CARBIDOPA 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM449",
                "materialDescription": "FEMUR SUPRAC.RVS INTERLOCK NAIL 10*240MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C08CA0502E",
                "materialDescription": "NIFEDIPINE 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB010",
                "materialDescription": "OXIS TRANSVERSE LINK 60 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AD0102P",
                "materialDescription": "HALOPERIDOL RETARD 50MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D01AC0801T",
                "materialDescription": "KETOCONAZOLE 2% CREAM 20G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01FA0601T",
                "materialDescription": "TROPICAMIDE 0.5% EYE DROPS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI029",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 5 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM445",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*16MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500PELV004",
                "materialDescription": "PELVIS LOCKING PLATE 8 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM456",
                "materialDescription": "LAG SCREW 60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC014",
                "materialDescription": "CHEATLE FORCEPS JAR SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM210",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400KFIL001",
                "materialDescription": "K-FILES (HEADSTROMFILE)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE013",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06AX0501E",
                "materialDescription": "TRAZODONE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R01BA5301T",
                "materialDescription": "PHENYLEPHRINE/HYDROCORTISONE OIN 30G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE011",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 05 SIDE L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02BA0101E",
                "materialDescription": "CIMETIDINE 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A07EC0101E",
                "materialDescription": "SULFASALAZINE 500 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C07AG0203E",
                "materialDescription": "CARVEDILOL 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A07BA0101E",
                "materialDescription": "ACTIVATED CHARCOAL 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB007",
                "materialDescription": "OXIS MULTIAXIAL CONNECTOR 44-61MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA0201E",
                "materialDescription": "CIPROFLOXACIN 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G01AF0101V",
                "materialDescription": "METRONIDAZOLE 500MG VAGINAL TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI027",
                "materialDescription": "TIBIAL PL.MED.LOCK PLAT L/R 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000350",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TAB (6X2)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM457",
                "materialDescription": "LAG SCREW 65MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AD0501E",
                "materialDescription": "PIPAMPERONE HCL 40MG/ML ORAL SOL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "125NNNN053",
                "materialDescription": "CEFAZOLIN 1 G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV098",
                "materialDescription": "PLEXUS ROD 6.0X60",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM277",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 36 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C07AA0502E",
                "materialDescription": "PROPRANOLOL 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00075",
                "materialDescription": "MERONEM 1G 30ML SSOL X10 VL CTN PFE EXP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM363",
                "materialDescription": "ELASTIC INTERLOCKING NAILS  4.0*400MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM365",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*55MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C02AB0101E",
                "materialDescription": "METHYLDOPA (LEVOROTATORY) 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM453",
                "materialDescription": "LAG SCREW 45MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AB0302P",
                "materialDescription": "FENTANYL 0.05MG/ML 2ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM198",
                "materialDescription": "CLAVICAL CLAW LOCKING PLATES 8 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM290",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S X58 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01BA0401T",
                "materialDescription": "PREDNISOLONE 0.5% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C09AA0101E",
                "materialDescription": "CAPTOPRIL 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J07BG0101P",
                "materialDescription": "RABIES VACCINE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R03BA0102H",
                "materialDescription": "BECLOMETASONE 250MCG/DOSES SPRAY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SPEC001",
                "materialDescription": "SPECULUM SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE007",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR011",
                "materialDescription": "COCR FEMORAL HEAD D:28MM NECK L:-3MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D01AC0201T",
                "materialDescription": "MICONAZOLE 2% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM323",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-32MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AB0201P",
                "materialDescription": "PHENYTOIN 250MG/5ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB017",
                "materialDescription": "NORMMED LAMINAR HOOK S.W/NRW.BLD 05X09",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CERV005",
                "materialDescription": "PLEXUS PLUS INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM378",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*360MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT004",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 14 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM100",
                "materialDescription": "3.5 MM LOCKING SCREW X 32 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE005",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 3.5 X 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM416",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*400MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM374",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CORT001",
                "materialDescription": "CORTICAL SHAFT SCREW  66X3.5MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM399",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*18MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC033",
                "materialDescription": "CLAMP DOYEN FORCEPS 14 CM(TOTHED DISSEC)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G03AC0303E",
                "materialDescription": "LEVONORGESTREL(MICROLUT)0.03MG28TAB/CYCL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM449",
                "materialDescription": "7.3 MM CANNULATED SCREWS 60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01BB0202P",
                "materialDescription": "LIDOCAINE 2% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01XE0102E",
                "materialDescription": "NITROFURANTOIN 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A01AD8401T",
                "materialDescription": "FORMOCRESOL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GUED003",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYNGEAL CANNULA 1",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "R03CC5301E",
                "materialDescription": "ASCORIL SYRUP 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AN0102E",
                "materialDescription": "LITHIUM CARBONATE 300MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM485",
                "materialDescription": "FEMUR LC-DCP 6 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM417",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*46MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B02BA0101P",
                "materialDescription": "PHYTOMENADIONE 10MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM482",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 35MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SPOO001",
                "materialDescription": "SPOON ESCAVATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000254",
                "materialDescription": "COMPOSITE KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM269",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 5 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM440",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 105MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A12CB0101E",
                "materialDescription": "ZINC SULFATE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02AA0101P",
                "materialDescription": "MORPHINE 10MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM252",
                "materialDescription": "OLECRANON HOOK REC. LOCK PLATE 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM312",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM413",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*360MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM212",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 9 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM105",
                "materialDescription": "3.5 MM LOCKING SCREW X 22 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR021",
                "materialDescription": "BIPOLAR HEAD D:44MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM262",
                "materialDescription": "RECONSTRUCTION COMP.LOCK PLATE 8HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A07AA0701P",
                "materialDescription": "AMPHOTERICIN B 50MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S02CA0501T",
                "materialDescription": "NEOMCN/DEXAMETZN/POLYMXN(MAXIDROL)EYE OI",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR023",
                "materialDescription": "BIPOLAR HEAD D:48MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R05CB0301E",
                "materialDescription": "CARBOCISTEINE 2% SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV104",
                "materialDescription": "PLEXUS ROD 6.0X180",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B03BB0102E",
                "materialDescription": "FOLIC ACID 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB001",
                "materialDescription": "OXIS HYBRID ROD",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RACK005",
                "materialDescription": "FOAM TUBE RACK 22.9X13.3X4.4CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM480",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 45MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM342",
                "materialDescription": "5.0 MM  LOCKING  SCREW X 16  MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT012",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 30 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM423",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*360MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G02AD0601E",
                "materialDescription": "MISOPROSTOL 200MCG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BA0102E",
                "materialDescription": "ACETYLSALICYLIC ACID 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400MONI002",
                "materialDescription": "BP MONITOR  DIGITAL  UPPER ARM  SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AE0102E",
                "materialDescription": "IBUPROFEN 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GUED001",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYNG. CANNULA 0 PED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "SPECP00008",
                "materialDescription": "DEBRIDAT 100MG TAB 2X15 BLST",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB003",
                "materialDescription": "OXIS TITANIUM ROD 3.5 X 120 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC002",
                "materialDescription": "KOCHER FORCEPS STRAIGHT 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CA0102P",
                "materialDescription": "AMPICILLIN 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200TAPE003",
                "materialDescription": "ADHESIVE TAPE WOVEN 5CMX5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500KNEE026",
                "materialDescription": "FIX TIBIAL INSERT PS 9MM  SIZE 3",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM347",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM226",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C09DA0101E",
                "materialDescription": "LOSARTAN/HYDROCHLORTHIAZIDE 50/12.5MGTAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE021",
                "materialDescription": "FIX TIBIAL INSERT PS 15MM SIZE 1",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01BA0103E",
                "materialDescription": "CHLORAMPHENICOL 250MG CAPSULES",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM225",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03DA0501E",
                "materialDescription": "AMINOPHYLLINE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P02CA0102E",
                "materialDescription": "MEBENDAZOLE 100MG/5ML SYRUP 30ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM456",
                "materialDescription": "7.3 MM CANNULATED SCREWS 95MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400LAMP003",
                "materialDescription": "INFANT BLUE PHOTOTHERAPY LAMP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V03AB1501P",
                "materialDescription": "NALOXONE 400µG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200RING001",
                "materialDescription": "RINGER LACTATE SOLUTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE010",
                "materialDescription": "PS CEMENTED FEMORAL COMPNT SZ 04 SIDE L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BE0106E",
                "materialDescription": "PARACETAMOL 125MG/5ML SYRUP 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AP0801E",
                "materialDescription": "SOFOSBUVIR 400MG TABLET B/28",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM427",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*400MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC038",
                "materialDescription": "LOWER MOLAR FORCEPS(BRITISH)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06AA0401E",
                "materialDescription": "CLOMIPRAMINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D01BA0102E",
                "materialDescription": "GRISEOFULVIN 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT017",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 14 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "H02AB0601E",
                "materialDescription": "PREDNISOLONE 5 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A12CC0201P",
                "materialDescription": "MAGNESIUM SULPHATE 50% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM233",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 11 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR057",
                "materialDescription": "ACETABULAR SCREW D:6.5MM L:20MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI002",
                "materialDescription": "TIBIAL LOCKING PLATE 8 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM407",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*26MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C08CA0504E",
                "materialDescription": "NIFEDIPINE 20MG EXTENDED-RELEASE TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM495",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 9 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL012",
                "materialDescription": "EXPERT FEMUR NAIL INSTRUMENT SET  //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM475",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 70MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM339",
                "materialDescription": "5.0 MM LOCKING  SCREW X 24  MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM201",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 3 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT017",
                "materialDescription": "LOWER MOLAR FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01EA0401E",
                "materialDescription": "BOSUTINIB 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM431",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 11*380MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM442",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 115MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D02AF0106T",
                "materialDescription": "WHYTFIELD OINTMENT 20G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400KNEE001",
                "materialDescription": "TOTAL KNEE INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE020",
                "materialDescription": "RPDFX DUAL L.P.SCR 5.5X40 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "P01BF0102E",
                "materialDescription": "ARTEMET/LUMEFANT 20/120MG TAB(6X2)(DISP)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L01XA0301P",
                "materialDescription": "OXALIPLATIN 50MG/25ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03AD0103E",
                "materialDescription": "FERROU SULF 200MG/FOLIC AC 0.4MGTABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM403",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*22MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ELEV002",
                "materialDescription": "CRYER ELEVATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM208",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR049",
                "materialDescription": "ACETABULAR LINER 20? ID:28MM OD:48MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AX1101E",
                "materialDescription": "TOPIRAMATE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE015",
                "materialDescription": "FIX CEMENTED TIBIAL COMPONENT SIZE 03",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00077",
                "materialDescription": "STAQUIS 20MG/GM OIN 60G TU 1X1 CTN GULF",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE016",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM332",
                "materialDescription": "5.0 MM  LOCKING  SCREW X 38 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR053",
                "materialDescription": "ACETABULAR LINER 20? ID:36MM OD:56MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC015",
                "materialDescription": "SPONGE FORCEPS STRAIGHT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01MA0203E",
                "materialDescription": "CIPROFLOXACIN 2MG/ML 100 ML INJECTION",
                "materialType": null
            },
            {
                "npcCode": "500HEEL001",
                "materialDescription": "CALCANEAL LOCKING PLATE III 51MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01XA0101P",
                "materialDescription": "VANCOMYCIN 500MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM376",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*340MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM215",
                "materialDescription": "MEDIAL HUMERAL PLATES 6 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01ED0102T",
                "materialDescription": "TIMOLOL 0.5% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AA0203P",
                "materialDescription": "LEVOMEPROMAZINE 25MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200INFR001",
                "materialDescription": "INFRARED HEAD THERMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV089",
                "materialDescription": "POLAR CERVICAL PEEK CAGE 05X12X14",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D02AF0103T",
                "materialDescription": "WHYTFIELD OINTMENT 50G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HIPR001",
                "materialDescription": "TOTAL HIP INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM361",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*65MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM384",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*420MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR015",
                "materialDescription": "COCR FEMORAL HEAD D:32MM NECK L:+0MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT023",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 26 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M03AC0302P",
                "materialDescription": "VECURONIUM BROMIDE 10MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM370",
                "materialDescription": "DHS LAG SCREW 6.5 X 110 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM467",
                "materialDescription": "BLADE SCREW 95MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI011",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 10HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SYRI001",
                "materialDescription": "DENTAL SYRINGE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CERV002",
                "materialDescription": "CERVICAL CORPECTOMY SYSTEM INSTRUMNT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT001",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 8.0 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AX0201P",
                "materialDescription": "TRAMADOL HYDROCHLORIDE 50MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM358",
                "materialDescription": "4.3 MM SMALL LOCKING SCREWS 4.3*50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI022",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM402",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AG0105E",
                "materialDescription": "VALPROIC ACID 200 MG/5 ML 100 ML/BOTTLE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM366",
                "materialDescription": "135?DHS LOCK COMPRES PLATES-II  5 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC013",
                "materialDescription": "CANCELL.SCR.DIA 4.0MM FULL THREAD L-40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500OCCI003",
                "materialDescription": "OXIS OCCIPITAL PLATE SMALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR020",
                "materialDescription": "COCR FEMORAL HEAD D:36MM NECK L:+8MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR019",
                "materialDescription": "COCR FEMORAL HEAD D:36MM NECK L:+4MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM484",
                "materialDescription": "FEMUR LC-DCP 5 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM106",
                "materialDescription": "3.5 MM LOCKING SCREW X 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AD0103E",
                "materialDescription": "HALOPERIDOL 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CF0201E",
                "materialDescription": "CLOXACILLIN 125 MG/5ML SYRUP 100 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM303",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X32 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A12CB0102E",
                "materialDescription": "ZINC SULFATE 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB034",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 24X12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000135",
                "materialDescription": "SODIUM CHLORIDE 0.9% INJECTION 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM193",
                "materialDescription": "S-TYPE CLAVICLE LOCK PLATE-II 7 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCPT003",
                "materialDescription": "SCALPEL HANDLE NUMBER 4",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM460",
                "materialDescription": "LAG SCREW 80MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCIS004",
                "materialDescription": "SURGICAL SCISSORS BL 9 INCH CURVED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400TRAY002",
                "materialDescription": "INSTRUMENT TRAY 30X22X6CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE019",
                "materialDescription": "FIX TIBIAL INSERT PS 11MM SIZE 1",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AX1404E",
                "materialDescription": "LEVETIRACETAM 500 MG TABLET B/100 TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AA0501E",
                "materialDescription": "PHENOBARBITAL 50 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM311",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ACCU001",
                "materialDescription": "ACCUE CHECK ACTIVE STRIPS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500HIPR050",
                "materialDescription": "ACETABULAR LINER 20? ID:32MM OD:50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01BB0103P",
                "materialDescription": "BUPIVACAINE 0.5% 100MG/20ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC016",
                "materialDescription": "KELLY FORCEPS STRAIGHT 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A11EA0101P",
                "materialDescription": "VITAMIN B-COMPLEX INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AF0101E",
                "materialDescription": "CARBAMAZEPINE 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT007",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 20 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R06AX2702E",
                "materialDescription": "DESLORATADINE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM074",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 42 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV055",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 25 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01FA0101E",
                "materialDescription": "ERYTHROMYCIN 125MG/5ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC031",
                "materialDescription": "LOWER ANTERIOR FORCEPS  ADULT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE027",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 5.5X50 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D01AE0201T",
                "materialDescription": "METHYLROS.CHLORD(GENTIANE VIOLET)0.5%SOL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P03AX0103T",
                "materialDescription": "BENZYL BENZOATE 25% LOTION 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM474",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J06BB0101P",
                "materialDescription": "ANTI-D(RH) IMMUNOGLOBULIN 300MCG INJ",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT015",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 10 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM098",
                "materialDescription": "3.5 MM LOCKING SCREW X 36 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0501T",
                "materialDescription": "DICLOFENAC GEL 1% 20G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB025",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 22X10 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV099",
                "materialDescription": "PLEXUS ROD 6.0X80",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STET002",
                "materialDescription": "NEONATAL STETHOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE021",
                "materialDescription": "RPDFX DUAL L.P.SCR 5.5X45 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10BA0201E",
                "materialDescription": "METFORMIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT065",
                "materialDescription": "DENTAL DETARRER  MANNUAL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM394",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 5 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB030",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 24X08 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB011",
                "materialDescription": "OXIS TRANSVERSE LINK 70 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N06AA0401P",
                "materialDescription": "CLOMIPRAMINE 25 MG /2ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400IMPL010",
                "materialDescription": "EXPERT TIBIAL NAIL INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM405",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*380MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM476",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 65MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D01AC0101T",
                "materialDescription": "CLOTRIMAZOLE 1% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D10BX0101T",
                "materialDescription": "ICHTHYOL (ICTHAMMOL) OINTMENT 10% 50G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AA0201E",
                "materialDescription": "LEVOMEPROMAZINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE028",
                "materialDescription": "FIX TIBIAL INSERT PS 13MM SIZE 3",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM394",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*400MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01AB0101E",
                "materialDescription": "HALOTHANE INHALATION 250ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT055",
                "materialDescription": "DENTAL EXTRACTION INSTRUMENTS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE024",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 5.5X35 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM379",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*32MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM401",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*340MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05BA0310P",
                "materialDescription": "GLUCOSE ISOTONIC 5% COL. BAG 50OML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM413",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*36MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM434",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SBUR001",
                "materialDescription": "SURGICAL BURS FOR STRAIGHT HAND PIECE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CR0202E",
                "materialDescription": "AMOXICILLIN 500MG + CLAVULANIC ACID 125M",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N05AA0202E",
                "materialDescription": "LEVOMEPROMAZINE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM292",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X54 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB020",
                "materialDescription": "NORMMED LAMINAR HOOK S.W/NRW.BLD 07X09",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB023",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 22X08 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM263",
                "materialDescription": "RECONSTRUCTION COMP.LOCK PLATE 9HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GUED006",
                "materialDescription": "AIRWAY GUEDEL ORALPHARYNGEAL CANNULA 3",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "R06AB0401E",
                "materialDescription": "CHLORPHENIRAMINE 4MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01EE0104E",
                "materialDescription": "SULFAMETHOX/TRIMETH(COTRIM)800/160MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM327",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM196",
                "materialDescription": "CLAVICAL CLAW LOCKING PLATES 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE036",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.0X30 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM415",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM146",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-22MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM473",
                "materialDescription": "4.7 MM FULL THREAD LOCKING SCREW 80MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI020",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 7 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM268",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 4 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LUMB009",
                "materialDescription": "OXIS TRANSVERSE LINK 50 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV108",
                "materialDescription": "PLEXUS ROD 6.0X260",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE031",
                "materialDescription": "RPDFX DUAL L.P.SCR 6.5X45 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05XA0101P",
                "materialDescription": "POTASSIUM CHLORIDE 11.2% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM148",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-26MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC046",
                "materialDescription": "CLAMP DOYEN FORCEPS 18 CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D08AX0101T",
                "materialDescription": "HYDROGEN PEROXIDE 3% SOLUTION  100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AG0106E",
                "materialDescription": "VALPROIC ACID 200MG/5ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM293",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X52 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A10BB0101E",
                "materialDescription": "GLIBENCLAMIDE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00031",
                "materialDescription": "ZITHROMAX 250MG HFC 1X6 BLST GH",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE025",
                "materialDescription": "FIX TIBIAL INSERT PS 15MM SIZE 2",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT026",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 32 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR018",
                "materialDescription": "COCR FEMORAL HEAD D:36MM NECK L:+0MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PLAT004",
                "materialDescription": "PLATE INSTRUMENT 36 X 24 X 1.5CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC152",
                "materialDescription": "2.7 MM LOCKING SCREWS X 28 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B03AD0107E",
                "materialDescription": "FERROUS SULFATE/FOLIC ACID SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500KNEE024",
                "materialDescription": "FIX TIBIAL INSERT PS 13MM SIZE 2",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM279",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 32 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00017",
                "materialDescription": "FUROSEMIDE INJ 100MG/10ML SSOL 1X25 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE025",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 5.5X40 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE017",
                "materialDescription": "FIX CEMENTED TIBIAL COMPONENT SIZE 05",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AE0104E",
                "materialDescription": "IBUPROFEN 100MG/5ML SYRUP 60ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05XA0203P",
                "materialDescription": "SODIUM BICARBONATE POWDER 70G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE023",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 5.5X30 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B01AA0302E",
                "materialDescription": "WARFARIN 2MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500TIBI012",
                "materialDescription": "TIBIAL PLATEAU LAT.LOCK PLATES 10HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR033",
                "materialDescription": "ACETABULAR CUP D:52MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM274",
                "materialDescription": "3.5 MM C.SCR FUL THRD 3.5 M CS X 42 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C03CA0101E",
                "materialDescription": "FUROSEMIDE 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM075",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 40 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "R03BA0101H",
                "materialDescription": "BECLOMETASONE 50MCG/DOSES SPRAY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SCIS006",
                "materialDescription": "CURVED SCISSORS WITH BLUNT TIP 16CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D06AX0101T",
                "materialDescription": "FUSIDIC ACID (FUSIDIN) 2% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BAND021",
                "materialDescription": "BANDANGE CREPE 10 CM X 4.5 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400GLUC001",
                "materialDescription": "SD CODE FREE GLUCOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT016",
                "materialDescription": "OXIS POLYAX.SCR 4.0 X 12 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM345",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01FA1003E",
                "materialDescription": "AZITHROMYCIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR032",
                "materialDescription": "ACETABULAR CUP D:50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00067",
                "materialDescription": "KETOROLAC 30MG/1ML SSOL 1X25 SDFTV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00025",
                "materialDescription": "RETACRIT 40000U/ML SSOL 1X4 VIAL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM111",
                "materialDescription": "3.5 MM LOCKING SCREW X 10 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM377",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*36MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR002",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 02",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL009",
                "materialDescription": "PFNA INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A02BA0101P",
                "materialDescription": "CIMETIDINE INJ 100MG/ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR004",
                "materialDescription": "STANDART CEMENTLESS  STEM SIZE: 04",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM302",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X34 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D07AB0901P",
                "materialDescription": "TRIAMCINOLONE ACETAMIDE 40MG/ML INJ.",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB006",
                "materialDescription": "OXIS MULTIAXIAL CONNECTOR 35-43MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AR2702E",
                "materialDescription": "LAMIV/TENOF/DOLUTEGRA300/300/50 TAB B/90",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N06AA0201E",
                "materialDescription": "IMIPRAMINE HYDROCHLORIDE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02AX0201E",
                "materialDescription": "TRAMADOL HYDROCHLORIDE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE037",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.0X35 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT017",
                "materialDescription": "EDTA GEL 3G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N03AA0203P",
                "materialDescription": "PHENOBARBITAL 100MG/ML 1ML INJ",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM321",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-28MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT006",
                "materialDescription": "ROUND BURS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE049",
                "materialDescription": "RPDFX DUAL L.R.P.SCR 7.5X55 MM+SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B02AA0201P",
                "materialDescription": "TRANEXAMIC ACID 500MG/5ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM426",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*400MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01BC0501P",
                "materialDescription": "GEMCITABINE 1G/26.3ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S03AA0601T",
                "materialDescription": "GENTAMICIN 0.3% 10 ML EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM154",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-36MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM273",
                "materialDescription": "3.5 MM C.SCR FULL THRD 3.5 MM CS X44 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM451",
                "materialDescription": "FEMUR SUPRAC.RVS INTERLOCK NAIL 10*360MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM389",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*340MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV097",
                "materialDescription": "PLEXUS ROD 6.0X40",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000324",
                "materialDescription": "SCALPEL HANDLE #4 S/S",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM343",
                "materialDescription": "5.0 MM  LOCKING  SCREW X 14  MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR055",
                "materialDescription": "ACETABULAR LINER 20? ID:36MM OD:60MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC018",
                "materialDescription": "KELLY FORCEPS CURVED 16CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM411",
                "materialDescription": "FEMORAL&RECO.INTERLOCKING NAILS 9*340MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ENDO004",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 4.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "SPECP00061",
                "materialDescription": "BORTEZOMIB 1MG SFDPO 1X1 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AB0101E",
                "materialDescription": "ACICLOVIR 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM216",
                "materialDescription": "MEDIAL HUMERAL PLATES 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200APRO003",
                "materialDescription": "DISPOSABLE APRON LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500TIBI003",
                "materialDescription": "TIBIAL LOCKING PLATE 10 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR042",
                "materialDescription": "ACETABULAR LINER 0? ID:32MM OD:52MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D02AF0104T",
                "materialDescription": "VASELINE 500GR CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BE0108P",
                "materialDescription": "PARACETAMOL 1G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM250",
                "materialDescription": "OLECRANON HOOK REC. LOCK PLATE 6 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE030",
                "materialDescription": "RPDFX DUAL L.P.SCR 6.5X40 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL011",
                "materialDescription": "RETROGRADE NAIL INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM223",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 5 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03BB0101E",
                "materialDescription": "BUTYLSCOPOLAMINE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV072",
                "materialDescription": "TRIMI CERVICAL ANT.PLAT SCRW-REV L 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN083",
                "materialDescription": "FACS COUNT CAPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM294",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X50 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM398",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AH0302E",
                "materialDescription": "OLANZAPINE 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB028",
                "materialDescription": "ALLIGATOR PLIF PEEK CAGE 24X06 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCIS005",
                "materialDescription": "SCISSORS STRAIGHT WITH BLUNT TIP 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CA0402E",
                "materialDescription": "AMOXICILLIN 250MG/5ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR041",
                "materialDescription": "ACETABULAR LINER 0? ID:32MM OD:50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00059",
                "materialDescription": "DOXORUBICIN 2MG/ML SSOL 1X100ML PVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM097",
                "materialDescription": "3.5 MM LOCKING SCREW X 38 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV102",
                "materialDescription": "PLEXUS ROD 6.0X140",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FORC028",
                "materialDescription": "STRAIGHT CURVED EXTRACTION FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01CE0201P",
                "materialDescription": "IRINOTECAN HCL 40MG/2ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400SCPT002",
                "materialDescription": "HANDLE FOR SCALEL NO 4 STANDARD",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AH0301E",
                "materialDescription": "OLANZAPINE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM403",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*360MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI038",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 13HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00066",
                "materialDescription": "SUTENT 12.5MG HFC 1X28 PBTL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM400",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*340MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI004",
                "materialDescription": "TIBIAL INTERLOCKING NAILS  9*345MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A12AA0301P",
                "materialDescription": "CALCIUM GLUCONATE 10% INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A06AD1101E",
                "materialDescription": "LACTULOSE 3.33G/5ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM470",
                "materialDescription": "BLADE SCREW 80MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCIS002",
                "materialDescription": "STAINLESS STEEL SCISORS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI016",
                "materialDescription": "RECO.L-TYPE LOCK COMP PLATES 5 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400THER001",
                "materialDescription": "HYGROMETER THERMOMETER  WALL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A04AA0103P",
                "materialDescription": "ONDANSETRON 2MG/ML INJECTION 4ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "125NNNN120",
                "materialDescription": "HYDROGEN PEROXYDE 3 % (H2O2)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB013",
                "materialDescription": "NORMMED LAMINAR HOOK FLEXIBLE 5X7",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PIPE004",
                "materialDescription": "REPEATER PIPETTE RITTER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C10AA0501E",
                "materialDescription": "ATORVASTATIN 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P03AX0101T",
                "materialDescription": "BENZYL BENZOATE 2% LOTION 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L04AF0101E",
                "materialDescription": "TOFACITINIB 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR016",
                "materialDescription": "COCR FEMORAL HEAD D:32MM NECK L:+4MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM358",
                "materialDescription": "ELASTIC INTERLOCKING NAILS  1.5*400MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM227",
                "materialDescription": "DISTAL HUM.LATERAL LOCK PLATE 7 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D02BA0101T",
                "materialDescription": "SUN PROTECTION FACTOR 50+  LOTION 150ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CERV103",
                "materialDescription": "PLEXUS ROD 6.0X160",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400MONI008",
                "materialDescription": "BP MONITOR  DIGITAL  WRIST",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01CE0801P",
                "materialDescription": "BENZATHINE BENZYL PENICILLIN 2.4 MUI INJ",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R06AB0402E",
                "materialDescription": "CHLORPHENIRAMINE SYRUP 60 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR013",
                "materialDescription": "COCR FEMORAL HEAD D:28MM NECK L:+4MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D02AF0101T",
                "materialDescription": "SALICYLIC ACID/BENZOIC ACID 3% 20G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CYTO001",
                "materialDescription": "CYTOMETER 3.5ML  55X12MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI033",
                "materialDescription": "DISTAL TIBIAL ANT.LOC PLAT L/R 9 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "D07AC0101T",
                "materialDescription": "BETAMETHASONE DIPROPIONATE 0.1% CREAM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM457",
                "materialDescription": "7.3 MM CANNULATED SCREWS 100MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM304",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X30 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CONT001",
                "materialDescription": "BIOTRANSPORT CONTAINER 60 TUBES 13 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT058",
                "materialDescription": "ROOT ELEVATOR CRYER RIGHT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE034",
                "materialDescription": "MICROPIPETTE 0.5 -5µL",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM195",
                "materialDescription": "S-TYPE CLAVICLE LOCK PLATE-II 8 HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200WATE002",
                "materialDescription": "WATER FOR INJECTION 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM190",
                "materialDescription": "S-TYPE CLAVICLE LOCK PLATE-II 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02BE0102E",
                "materialDescription": "PARACETAMOL 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00055",
                "materialDescription": "IRINOTECAN HCL INJ 100MG SSOL 1X5ML VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AG0103E",
                "materialDescription": "VALPROIC ACID 300MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT046",
                "materialDescription": "DIAMOND BURS TAPERED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01XD0201E",
                "materialDescription": "TINIDAZOLE 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CRUT026",
                "materialDescription": "COLOURS  AXIALLY CRUNCHES  S",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC149",
                "materialDescription": "2.7 MM LOCKING SCREWS X 34 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE039",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.0X45 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM338",
                "materialDescription": "5.0 MM  LOCKING  SCREW X 26  MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR034",
                "materialDescription": "ACETABULAR CUP D:54MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM352",
                "materialDescription": "4.8 MM SMALL LOCKING SCREWS 4.8*75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ABSO002",
                "materialDescription": "ABSORBENT PAPER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500SCRE017",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 6-20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM271",
                "materialDescription": "MULTI-AXIAL D.R P.LOCK PLATE ? 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500KNEE029",
                "materialDescription": "FIX TIBIAL INSERT PS 15MM SIZE 3",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI006",
                "materialDescription": "TIBIAL INTERLOCKING NAILS  9*375MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J06AA0201P",
                "materialDescription": "TETANUS ANTITOXIN 1500UI INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM367",
                "materialDescription": "135?DHS LOCK COMPRES PLATES-II  6 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SURG003",
                "materialDescription": "MINOR SURGERY KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DIAL008",
                "materialDescription": "DIALYSIS KIT DIALYSER 19H",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM313",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-12MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM376",
                "materialDescription": "5.0 MM LOCKING SCREWS 5.0*40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT001",
                "materialDescription": "DENTAL EXPLORER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N07AA0101P",
                "materialDescription": "NEOSTIGMINE 0.5MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM408",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?11*420MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FOET001",
                "materialDescription": "FOETOSCOPE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM439",
                "materialDescription": "CANNULATED ANTI-ROTATION SCREW 100MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM092",
                "materialDescription": "3.5 MM LOCKING SCREW X 48 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR039",
                "materialDescription": "ACETABULAR LINER 0? ID:28MM OD:46MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CLAM001",
                "materialDescription": "CLAMP TRACTION (POZZI) 25 CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B01AB0501P",
                "materialDescription": "ENOXAPARIN 4000 UI 40MG/0.4ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM452",
                "materialDescription": "7.3 MM CANNULATED SCREWS 75MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C08CA0101E",
                "materialDescription": "AMLODIPINE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01CA0104T",
                "materialDescription": "DEXAMETHAZ/NEOMYCIN/POLYMIXIN B EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000536",
                "materialDescription": "PROBE SAMPLE S",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM362",
                "materialDescription": "ELASTIC INTERLOCKING NAILS  3.5*400MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM488",
                "materialDescription": "FEMUR LC-DCP 11 HOLES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM094",
                "materialDescription": "3.5 MM LOCKING SCREW X 44 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HEEL005",
                "materialDescription": "CALCANEAL LOCKING PLATE III 71MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM498",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 13HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM497",
                "materialDescription": "DIST.FEMORAL LAT.LOCK.COMP PLT 11HOLES R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N05AA0103E",
                "materialDescription": "CHLORPROMAZINE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S03AA0801T",
                "materialDescription": "CHLORAMPHENICOL 0.5 % 10 ML EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01XD0101E",
                "materialDescription": "METRONIDAZOLE 125MG/5ML SUSPENSION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400ASPM001",
                "materialDescription": "ASPIRATOR MACHINE WITH ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CLIP003",
                "materialDescription": "MICHEL CLIP 16MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M01AB0101R",
                "materialDescription": "INDOMETHACIN 100MG SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500SCRE043",
                "materialDescription": "RPDFX DUAL L.P.SCR 7.5X45 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM387",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?10*320MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "G03AC0601P",
                "materialDescription": "MEDROX PROGEST ACETAT+SYRING150MG INJ IM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM366",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*50MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM200",
                "materialDescription": "PROX.HUM.LATERAL LOC COMP.PLAT 3 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000974",
                "materialDescription": "CHLORINE 65-5KGS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400MIXE002",
                "materialDescription": "THERMOMIXER COMFORT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500VERT013",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 32 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RACK007",
                "materialDescription": "RACK 90 HOLES TUBES  5ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400HOLD001",
                "materialDescription": "OLSEN-HEGAR NEEDLE HOLDER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SPEC002",
                "materialDescription": "SPECULUM MEDIUM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL005",
                "materialDescription": "2.5/2.7 LOCKING PLATE INSTRUMENT SET //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500TIBI025",
                "materialDescription": "TIBIAL PL.MED.LOCK PLAT L/R 6 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400SCAL002",
                "materialDescription": "PEDIATRIC WEIGHTING SCALE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C07AB0302E",
                "materialDescription": "ATENOLOL 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400LUMB001",
                "materialDescription": "ALLIGATOR/ALLIGATOR-EXP PLIF INSTR.SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE028",
                "materialDescription": "RPDFX DUAL L.P.SCR 6.5X30 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM310",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM409",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*28MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE018",
                "materialDescription": "RPDFX DUAL L.P.SCR 5.5X30 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "C01CA0402P",
                "materialDescription": "DOPAMINE 40 MG/ML 2ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LLIM421",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*340MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM341",
                "materialDescription": "5.0 MM  LOCKING  SCREW X 18  MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "A03BA0102P",
                "materialDescription": "ATROPINE 1MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500VERT008",
                "materialDescription": "OXIS POLYAX.SCR 3.5 X 22 MM + SET SCREW",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR027",
                "materialDescription": "BIPOLAR HEAD D:56MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM318",
                "materialDescription": "CANC.SCRW DIA 3 5MM-PARTIAL THRD L-22MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE011",
                "materialDescription": "OXIS OCCIPITAL PLATE SCREW 4.0 X 10 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM151",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-32MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM446",
                "materialDescription": "FEMUR SUPRAC. RVS INTERLOCK NAIL 9*400MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM099",
                "materialDescription": "3.5 MM LOCKING SCREW X 34 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR054",
                "materialDescription": "ACETABULAR LINER 20? ID:36MM OD:58MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM306",
                "materialDescription": "5.0 CORTICAL SCREW 5.0 MM C.S S X26 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BRAS001",
                "materialDescription": "PMP-PA301.BR300L+MOT-11001838 180V M1400",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STRO001",
                "materialDescription": "STRECHER ON TROLLEY WITH MATRESS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC155",
                "materialDescription": "2.7 MM LOCKING SCREWS X 22 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC154",
                "materialDescription": "2.7 MM LOCKING SCREWS X 24 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM368",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC153",
                "materialDescription": "2.7 MM LOCKING SCREWS X 26 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC188",
                "materialDescription": "K-WIRE 2.2*300MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM436",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*34MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM390",
                "materialDescription": "HUMERUS NECK FRACTURE PLATES 4 HOLES L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SUTU003",
                "materialDescription": "SUTURE WIRE DIAMETER 1.2MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC187",
                "materialDescription": "K-WIRE 2.0*300MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC186",
                "materialDescription": "K-WIRE 1.8*300MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM381",
                "materialDescription": "S.H 4.0 MM C.S 4.0*12/14-26-4.0*28/30-60",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC151",
                "materialDescription": "2.7 MM LOCKING SCREWS X 30 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM369",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*36MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC156",
                "materialDescription": "2.7 MM LOCKING SCREWS X 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM395",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*14MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM397",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*16MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM371",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC185",
                "materialDescription": "K-WIRE 1.5*300MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM367",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*45MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SUTU001",
                "materialDescription": "SUTURE WIRE DIAMETER 0.8MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM393",
                "materialDescription": "4.0 MM CANC.SCREW-FULL THREAD 4.0*12MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM372",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*28MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM370",
                "materialDescription": "5.0 MM CORTICAL SCREWS 5.0*32MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC157",
                "materialDescription": "2.7 MM LOCKING SCREWS X 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SUTU002",
                "materialDescription": "SUTURE WIRE DIAMETER 1.0MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N02AA0104E",
                "materialDescription": "MORPHINE SURYP 250ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AC5101E",
                "materialDescription": "RIFAPENTIN/ISONIAZID 300/300 MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500CANC164",
                "materialDescription": "CLAMPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00018",
                "materialDescription": "MILRINONE 10MG/10ML SSOL 1X10 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DEFI001",
                "materialDescription": "DEFIBRILATOR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00078",
                "materialDescription": "MIDAZOLAM 10MG/2ML SSOL 1X10 FTV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00014",
                "materialDescription": "VERAPAMIL 5MG/2ML 25X2ML VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00022",
                "materialDescription": "SOD BICARB 8.4% 50ML SSOL 1X25 FTV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00079",
                "materialDescription": "NALOXONE 0.4MG/ML SSOL 25X10ML FTV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00019",
                "materialDescription": "LABETALOL 200MG/40ML SSOL 1X1 FTV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00030",
                "materialDescription": "S-MEDROL 500MG SFDPO 1X8ML GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00046",
                "materialDescription": "DEPO-ESTRADIOL 5MG/ML SSOL 1X5ML GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00069",
                "materialDescription": "AMSPARITY 40MG/0.8ML SSOL 1X2 PFP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00090",
                "materialDescription": "MAGNESIUM SULFATE 10G/20ML SSOL 1X25 PVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000748",
                "materialDescription": "CEFTRIAXONE 1 GRAM  VIAL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A04AA0103E",
                "materialDescription": "ONDANSETRON 2MG/5ML 30ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00002",
                "materialDescription": "VEKLURY(REMDESIVIR)LYOPHILIZED PWD 100MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02BC0503P",
                "materialDescription": "ESOMEPRAZOLE SODIUM 40MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SHAR002",
                "materialDescription": "SHARP CONTAINER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00049",
                "materialDescription": "CYTARABINE INJ 1G/50ML SSOL 1X1 FTV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B02BX0102E",
                "materialDescription": "ETAMSYLATE 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M01AB5501E",
                "materialDescription": "DICLOF/PCT/CHLOROXAZONE 50/325/250MG TAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00073",
                "materialDescription": "NIMENRIX SFDPO 1X0.5ML GVL+SYR",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00041",
                "materialDescription": "VFEND IV 200MG SFDPO 1X1 GVIAL DSM",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00042",
                "materialDescription": "VFEND 200MG FCT 8X7 BLST",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BAND017",
                "materialDescription": "BANDAGE CREPE 4 CM X 4.5 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400PLAT002",
                "materialDescription": "12-WELL-PLATE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400AUDI001",
                "materialDescription": "AUDIOMETRY MACHINE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "M03AC1101P",
                "materialDescription": "CISATRACURIUM INJ VIAL 2MG/ML 10ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B01AC0401E",
                "materialDescription": "CLOPIDOGREL 75 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01FA0401T",
                "materialDescription": "CYCLOPENTOLATE 1% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N03AX0901E",
                "materialDescription": "LAMOTRIGINE 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "S01AA1201T",
                "materialDescription": "TOBRAMYCIN/DEXAMETHAS EYE DROP 0.3%/0.1%",
                "materialType": "ZMED"
            },
            {
                "npcCode": "",
                "materialDescription": "SERD",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "TRUMP",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "IGNC",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "Courier",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "SOO GOOD SOO GOOD",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "INYANGE",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "JULIAN",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "ANGE",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "PROMESSE",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "JOHN KATIKU",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "med",
                "materialType": null
            },
            {
                "npcCode": "J01DD0801E",
                "materialDescription": "CEFIXIME 200MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C01DA0801E",
                "materialDescription": "ISOSORBIDE DINITRATETABLET 5 MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R06AX1302E",
                "materialDescription": "LORATADINE 10 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A04AA0101E",
                "materialDescription": "ONDANSETRON 4MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C10AA0101E",
                "materialDescription": "SIMVASTATIN 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00076",
                "materialDescription": "TYGACIL IV 50MGX10 (I)F/T",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02BC0502E",
                "materialDescription": "ESOMEPRAZOLE 40MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R01AA0702T",
                "materialDescription": "XYLOMETAZOLINE NASAL SPRAY:0.05 %",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02AJ0602E",
                "materialDescription": "CODEINE/PARACETAMOL(BETAPYN)TABLET 450MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02CA7202E",
                "materialDescription": "ERGOTAMIN 1 MG /CAFFEINE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V03AB2302P",
                "materialDescription": "ACETYLCYSTEINE 20%/30ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00028",
                "materialDescription": "HEPARIN 50000U/10ML SSOL 1X25 MDV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00035",
                "materialDescription": "CLEOCIN PHOS 300MG SSOL 25X2ML GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00029",
                "materialDescription": "DEPO-MEDROL 40MG/ML SASUS 25X5ML GVL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00085",
                "materialDescription": "LEVOPHED 4MG/4ML SSOL 1X10 FTV",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V03AB1401P",
                "materialDescription": "PROTAMINE SULFATE 10MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N06AB1001E",
                "materialDescription": "ESCITALOPRAM 10MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01DC0202E",
                "materialDescription": "CEFUROXIME 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10BD0801E",
                "materialDescription": "VILDAGLIP/METF 50MG/850MG(GALVUS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B01AF0103E",
                "materialDescription": "RIVAROXABAN 20MG(XARELTO 20MG)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10AB0102P",
                "materialDescription": "ACTRAPID FLEXPEN 100IU/ML 5X3ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AE1002E",
                "materialDescription": "DARUNAVIR 600MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AR1004E",
                "materialDescription": "LOPINAVIR/RITONAVIR 100/25MG TAB B/60",
                "materialType": "ZMED"
            },
            {
                "npcCode": "V06DX0101E",
                "materialDescription": "READY-TO-USE THERAPEUTIC FOODS (RUTF) 92",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0601E",
                "materialDescription": "PYRO/ART 180/60MG FLM-COAT TAB(30X3)BLIS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J06BB0501P",
                "materialDescription": "RABIES IMMUNOGLOBULIN 150UI/ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R03AC0202H",
                "materialDescription": "SALBUTAMOL 5MG/ML SOLUTION FOR NEBULISER",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J05AE0302E",
                "materialDescription": "RITONAVIR 100MG TABLET B/30",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11CA0102E",
                "materialDescription": "RETINOL 100MUI (VIT A) CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11CA0103E",
                "materialDescription": "RETINOL 200MUI (VIT A) CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01AF0301P",
                "materialDescription": "THIOPENTAL 0.5G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C01BD0101P",
                "materialDescription": "AMIODARONE 50MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400CONC004",
                "materialDescription": "OXYGEN CONCENTATOR 5L DRIVE DEVILBISS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J01GB1501E",
                "materialDescription": "AMINOSIDINE 125MG/5ML SYRUP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01GB1502E",
                "materialDescription": "AMINOSIDINE 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A02BC0202E",
                "materialDescription": "PANTOPRAZOLE 20MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00020",
                "materialDescription": "NITROPRUSSIDE SODIUM 50MG/2ML SOL 1X1 VL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400BEDS002",
                "materialDescription": "STANDARD HOSPITAL BED/WATERPROOF MATTRES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FRAG002",
                "materialDescription": "LOCKING SMALL FRAGMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FRAG001",
                "materialDescription": "LARGE FRAGMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT020",
                "materialDescription": "DISTAL END CUTTER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC189",
                "materialDescription": "K-WIRE 2.5*300MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT035",
                "materialDescription": "DIAMOND BURS-ROUND",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM156",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM382",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*400MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM383",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*400MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM374",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*320MM L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM375",
                "materialDescription": "PFNA(GAMMA)INTERLOCKING NAIL ?9*320MM R",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM428",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*420MML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500LLIM429",
                "materialDescription": "FEMORAL&RECO.INTERLOCKIN NAILS 10*420MMR",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "SPECP00027",
                "materialDescription": "HEPARIN 25000IU/250ML SSOL 1X30 PLBG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400HANP001",
                "materialDescription": "SLOW SPEED HAND PIECE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J05AB0104E",
                "materialDescription": "ACYCLOVIR POWDER FOR INJECTION 250 MG",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM425",
                "materialDescription": "4.0 MM CANCELOUS SCRW HALF THRD 4.0*40MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM427",
                "materialDescription": "4.0 MM CANCELOUS SCRW HALF THRD 4.0*46MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM421",
                "materialDescription": "4.0 MM CANCELOUS SCRW HALF THRD 4.0*30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM423",
                "materialDescription": "4.0 MM CANCELOUS SCRW HALF THRD 4.0*36MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM085",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM086",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM087",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM088",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM089",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM079",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 32 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM080",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 30 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM081",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 28 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM082",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 26 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM083",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 24 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM084",
                "materialDescription": "3.5 MM CORTICAL SCREWS X 22 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01ED0101E",
                "materialDescription": "XALKORI 250MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00070",
                "materialDescription": "ENBREL 50MG SSOL 4X1ML PFS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03GA0101P",
                "materialDescription": "HUMAN CHORIONIC GONADOTROPHIN(HCG)5000IU",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D01AE1501T",
                "materialDescription": "TERBINAFINE HYDROCHLORIDE 1% CREAM 15G",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03AD0301E",
                "materialDescription": "FERROUS SULFATE/FOLIC ACID/ASCORBIC ACID",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A11DA0101P",
                "materialDescription": "THIAMINE 100MG/2ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D08AG0214T",
                "materialDescription": "POVIDONE IODINE 1% MOUNT WASH",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400TRAY001",
                "materialDescription": "TRAY",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STET003",
                "materialDescription": "STETHOSCOPE PEDIATRIC",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400OXYM001",
                "materialDescription": "FINGER PULSE OXYMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01DC0102P",
                "materialDescription": "BLEOMYCIN 15 UNITS INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT026",
                "materialDescription": "ENDODONTIC PLUGGER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000376",
                "materialDescription": "BUCALUTAMIDE(CASODEX 50MG) TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L02AE0302P",
                "materialDescription": "GOSERELIN 10.8MG SUBCUTANEOUS INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A06AD6501E",
                "materialDescription": "POLYETHYLENE GLYCOL WITH ELECTROLYTES (P",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00072",
                "materialDescription": "PREVENAR 13 VAC 10X0.5ML PFS",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200EMBO003",
                "materialDescription": "ANTI-EMBOLISM COMPRESSION STOCKING LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200EMBO002",
                "materialDescription": "ANTI-EMBOLISM COMPRESSION STOCKINGS M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400CRES001",
                "materialDescription": "CRESCENT KNIFE 2.5MM  ANGLED  BEVEL UP",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200EMBO004",
                "materialDescription": "ANTI-EMBOLISM COMPRESSION STOCKIN XLARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200EMBO001",
                "materialDescription": "ANTI-EMBOLISM COMPRESSION STOCKING SMALL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "A10BH0201E",
                "materialDescription": "VILDAGLIPTIN 50MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DRUM013",
                "materialDescription": "DRUM FOR STERILISATION 12.5X12.5CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000795",
                "materialDescription": "GALLIPOT MEDIUM SIZE",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRUM014",
                "materialDescription": "DRUM FOR STERILISATION 18X24CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DRUM005",
                "materialDescription": "DRUM FOR STERILISATION 24X24CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "B05BB0201P",
                "materialDescription": "COMP.SO.LAC B.P(RINGER LACTAT INF)500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N06BC0102P",
                "materialDescription": "CAFFEINE CITRATE 10MG/ML ORAL SOLUTI 5ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM150",
                "materialDescription": "CANC.SCREW.DIA 4 0MM-FULL THREAD L-30MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01CD0101P",
                "materialDescription": "PACLITAXEL 300MG/50ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "400DENT049",
                "materialDescription": "DENTAL CHAIR WITH ACCESSORIES",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "S01GA5501T",
                "materialDescription": "TROPICAMIDE/PHENYLEPHIRINE 0.5% EYE DROP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B03AD0108E",
                "materialDescription": "FER +FOLLIC ACID SP (50+0.5)/5ML 150ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L01DC0101P",
                "materialDescription": "BLEOMYCIN 15MG INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L01XA0101P",
                "materialDescription": "CISPLATIN 50MG/VIAL 50ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B01AB0103P",
                "materialDescription": "HEPARIN SODIUM 25000UI/5ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BF0101E",
                "materialDescription": "GABAPENTIN 300MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J02AC0105E",
                "materialDescription": "FLUCONAZOLE 200MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J04AK0202E",
                "materialDescription": "ETHAMBUTOL 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "H03BB0101E",
                "materialDescription": "CARBIMAZOLE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L01BA0101E",
                "materialDescription": "METHOTREXATE 2.5 MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03FA0101P",
                "materialDescription": "NORETHISTERONE 5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G04BE0301E",
                "materialDescription": "SILDENAFIL 100MG TABLET B/4",
                "materialType": "ZMED"
            },
            {
                "npcCode": "SPECP00021",
                "materialDescription": "EPHEDRINE 50MG/1ML 10X1ML AMP",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L01XA0201P",
                "materialDescription": "CARBOPLATIN 450MG/45ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L02BG0401E",
                "materialDescription": "LETROZOLE 2.5MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "H03AA0103E",
                "materialDescription": "LEVOTHYROXINE SODIUM 50µG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "H03AA0101E",
                "materialDescription": "LEVOTHYROXINE 100µG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "G03DA0405V",
                "materialDescription": "PROGESTERONE 100MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "D04AB0101T",
                "materialDescription": "LIDOCAINE 2% GEL",
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM448",
                "materialDescription": "2.7 MM CORTICAL SCREW 2.7*10MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "J06BB0102P",
                "materialDescription": "IMMUNOGLOBULIN IGG 5% 100ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R07AA0201P",
                "materialDescription": "PULMONARY SURFACTANT 25MG/ML INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01MA0102T",
                "materialDescription": "OFLOXACIN EAR / EYE DROPS  0.3%",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200BARI002",
                "materialDescription": "BARIUM ENEMA KIT / PNEUMOCOLON BAG",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "B01AB0101P",
                "materialDescription": "HEPARINE 5000 UI/ML INJECTION 5 ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "L01EF0101E",
                "materialDescription": "PALBOCICLIB 125MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01CR0501P",
                "materialDescription": "PIPERACILLIN / TAZOBACTAM 4.5G INJECTION",
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000290",
                "materialDescription": "CENT.VENOUS CATH 7 5FR 3LUMEN/INTRODUCE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000291",
                "materialDescription": "CENTRAL VENOUS CAT 7FR 3LUMEN/INTRODUCER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000292",
                "materialDescription": "CENTRAL VENOUS CAT 8FR 3LUMEN/INTRODUCER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "D01BA0201E",
                "materialDescription": "TERBINAFINE 250MG SCORED TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "100COB3168",
                "materialDescription": "ROCHE COBAS C311 CONDITIONING MODULE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV058",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 33 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1064",
                "materialDescription": "PHOSPHOR 100T C111 KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN066",
                "materialDescription": "NITROFURANTOIN 300µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE060",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT021",
                "materialDescription": "DENTAL FILM RADIO 30.5X40.5MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN090",
                "materialDescription": "XYLENE (MIXTURE OF ISONERS) ?98.5% 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN004",
                "materialDescription": "ANTISERUM D  IGG 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT031",
                "materialDescription": "UPPER MOLAR FORCEPS (RIGHT)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1060",
                "materialDescription": "NH3/ETH/CO2 CALIBRATOR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE075",
                "materialDescription": "ELECSYS FREE PSA CALSET GEN. 3",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA073",
                "materialDescription": "ELECTRODE CL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "V08AB0401P",
                "materialDescription": "IOPAMIDOL 370 50ML INJECTION",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FFP2004",
                "materialDescription": "SURGICAL FILTERING FACEPIECE RESPIR FFP2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE162",
                "materialDescription": "PROBE REAGENT ASSY C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COTT003",
                "materialDescription": "STERILE COTTON SWAB  SINGLE WRAPPED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130COBB001",
                "materialDescription": "COBAS TUBE HOLDER B221",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU063",
                "materialDescription": "COAT.PL.910BR4/0(1.5) 17MM 1/2C.RB.N75CM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH507",
                "materialDescription": "TRANSFERRIN  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3011",
                "materialDescription": "AMYL2 300 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB6003",
                "materialDescription": "PROCELL M 2X2 L ELECSYS ",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CRUT012",
                "materialDescription": "WOODEN AXILLARY CRUTCH PAIR 100CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT003",
                "materialDescription": "DENTAL COMPOSITE KIT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN026",
                "materialDescription": "CLED AGAR WITH ANDRADE INDICATOR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV021",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 8.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAST005",
                "materialDescription": "GASTRIC TUBE LEVIN UU CH 12",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN124",
                "materialDescription": "PAP SMEAR ONE SLIDES KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV079",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200APRO001",
                "materialDescription": "APRON PROT. POLYE REUSABLE 300G/M2 WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH253",
                "materialDescription": "FOLATE  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3006",
                "materialDescription": "ALP IFCC GEN2 L 400 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV016",
                "materialDescription": "POWDERED SURGICAL GLOVES 7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000708",
                "materialDescription": "LDL-CHOLESTEROL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE093",
                "materialDescription": "ELECSYS TSH  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH549",
                "materialDescription": "ARCHITECT  TBIL2 KIT 900T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SHUN002",
                "materialDescription": "HYDROCEPHALUS SHUNT SYSTEM LOW PRESSURE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ013",
                "materialDescription": "STERILE GAUZE 10CMX10CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE183",
                "materialDescription": "SYS WASH ELECSYS COBAS E 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ALCO009",
                "materialDescription": "ALCOHOL METHYLATED R 1L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH041",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 12",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH476",
                "materialDescription": "TESTOSTERONE CALIBRATOR KIT (ARCHITE IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HEMO002",
                "materialDescription": "HEMOCUE MICROCUVETTE 201",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GUED008",
                "materialDescription": "GUEDEL CANULLA N°5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH071",
                "materialDescription": "SHORT IV CATHETER UU 18G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SWAB006",
                "materialDescription": "SWAB STICK STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN201",
                "materialDescription": "TEST TUBE 16X160MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN095",
                "materialDescription": "TUBE.CENT PP 50ML STER CONICAL BOT.S.CAP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE193",
                "materialDescription": "TESTOSTERONE G2 CS G2 ELECSYS V2.1",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1012",
                "materialDescription": "CFAS 12X3ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE009",
                "materialDescription": "CRYOTUBE 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130COB4011",
                "materialDescription": "PRECICONTROL MULT2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE058",
                "materialDescription": "DILUENT MULTI ASSAY ELECSYS COBA E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV114",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TRAC006",
                "materialDescription": "TRACHEOSTOMY TUBE   CUFFED 6.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200STEN005",
                "materialDescription": "DOUBLE J STENT 5*28 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3138",
                "materialDescription": "PRECICONTROL HBA1C NORM  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE014",
                "materialDescription": "MICROPIPETTE ADJUSTABLE 100 - 1000 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN097",
                "materialDescription": "WIRE LOOP(CALIBRATED)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1013",
                "materialDescription": "CFAS CK.MB 3X1ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN238",
                "materialDescription": "WIRE LOOP STAINLESS STEEL 10 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH046",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 22",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED028",
                "materialDescription": "CORE BIOPSY NEEDLE 14G×10CM BARD MAGNUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CHES008",
                "materialDescription": "CHEST DRAINAGE + TROCAR 16FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH257",
                "materialDescription": "FREE T3 CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200AMBU006",
                "materialDescription": "AMBU BAG RESUSCITATOR FOR NEONATAL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT008",
                "materialDescription": "SUCTION TUBE CH 12",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN063",
                "materialDescription": "HIV AG/AB COMBO  ALINITY I (1200) 2X600",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SBOX001",
                "materialDescription": "SAFETY BOX 5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT014",
                "materialDescription": "SUCTION TUBE CH 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH188",
                "materialDescription": "CUVETTE DRY TIP (2/PKG) *",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA061",
                "materialDescription": "OWREN´S VERONAL BUFFER (10 X 15ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FEED009",
                "materialDescription": "FEEDING TUBE CH 20",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3087",
                "materialDescription": "RO- REPLACEMENT MODULE 10L/H",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE210",
                "materialDescription": "TSH ELECSYS COBAS E 200 V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN092",
                "materialDescription": "ABSOLUTE ETHANOL  ANALYTICAL GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3172",
                "materialDescription": "RO- REPLACEMENT MODULE ULTRA CLEAR T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110HUMA009",
                "materialDescription": "HC CLEANER  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV056",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 30 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH414",
                "materialDescription": "PROLACTIN CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM022",
                "materialDescription": "FLUOROCELL WNR(XN2000) PACK (82MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT006",
                "materialDescription": "LONG SLIM / STRAIGHT FIT DOCTORS COAT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3003",
                "materialDescription": "ACID WASH SOLUTION 2X1.8 L  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE062",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100GANA022",
                "materialDescription": "AST/TGO R1 2X32 R2 2X8 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WAST004",
                "materialDescription": "WASTE BIN  20L",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200NEED024",
                "materialDescription": "NEEDLE VACUTAINER 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH074",
                "materialDescription": "SHORT IV CATHETER UU 24G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400FORC009",
                "materialDescription": "UPPER UNIVERSAL MOLAR FORCEPS (FOR CHILD",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1069",
                "materialDescription": "SAMPLE CUP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOTT013",
                "materialDescription": "BOTTLE FOR ENEMA",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400ETOC001",
                "materialDescription": "ETOCIC DELIVERY SINGLE USE KIT10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT029",
                "materialDescription": "ROOT CANAL SEALER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN029",
                "materialDescription": "ABBOT PANBIO™ COVID-19 RAPID ANTIGEN TES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3070",
                "materialDescription": "MULTICLEAN  (SAMPLE CLEANER 1)12X59 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH093",
                "materialDescription": "ACUTE HEMOD.CATH.TRIPLE LUMEN 11.5FX12CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE085",
                "materialDescription": "ELECSYS PRECICONTR ANTI-MULLERIAN HORMON",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD001",
                "materialDescription": "BIO.PUNCH.3MM.DM.CYL.ST.LESS.STL.BLD.7MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DRAI003",
                "materialDescription": "HEIMLICH VALE (ONE WAY CHEST DRAINAGE)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE099",
                "materialDescription": "ESTRADIOL G3 ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND007",
                "materialDescription": "PLASTER OF PARIS BANDAGE 10CM X 2.7M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN408",
                "materialDescription": "COLUMBIA BLOOD AGAR BASE POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH096",
                "materialDescription": "B12  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE044",
                "materialDescription": "RUBBER PIPETTE BULB",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GOWN001",
                "materialDescription": "GOWN AAMI LEVEL4 NONSTERILE DISPOSABLE M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3012",
                "materialDescription": "AMY-P 200 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV014",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN009",
                "materialDescription": "BD BACTEC™ - PEDS PLUS™ MEDIUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STOO001",
                "materialDescription": "STOOL CONTAINER+CAP AND SPOON 40ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE023",
                "materialDescription": "TUBE CAPILLARY HEPARIN 75µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN123",
                "materialDescription": "PARAFFIN WAX",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH075",
                "materialDescription": "SHORT IV CATHETER UU 26G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA022",
                "materialDescription": "CI-TROL 1 E (10 X 1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN320",
                "materialDescription": "EPPENDORF TUBES 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU012",
                "materialDescription": "MONOFILAMENT POLYA 2/0 75CM PT 40MM3/8 C",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI010",
                "materialDescription": "SYRINGE LUER LOCK 3 PIECES 50ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN076",
                "materialDescription": "ERYTHROMYCIN 15µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU052",
                "materialDescription": "MONOF/STR POLYAMIDE 4-0(NYLON)RS CUTTING",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN061",
                "materialDescription": "CLINDAMYCIN 2µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3020",
                "materialDescription": "CA 300 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3055",
                "materialDescription": "ISE (CLEANINGSOLUTION) SYS CLEA5X100ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM466",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200NEED022",
                "materialDescription": "BONE MARROW BIOPSY NEEDLES 11G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM016",
                "materialDescription": "STROMATOLYSER-4DL 2L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED026",
                "materialDescription": "AV FISTULA NEEDLE W/ BE C WING 16G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE212",
                "materialDescription": "UNIVERSAL DILUENT ELECSYS COBAS E 2X16M",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA016",
                "materialDescription": "ALT / TGP R1 2X32 R2 2X8 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001105",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1001",
                "materialDescription": "A-AMYLASE 200T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN126",
                "materialDescription": "STANDARD CASSETTES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3166",
                "materialDescription": "HDL C GEN.3 200TESTS COBAS C INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE047",
                "materialDescription": "COBAS SAMPLE CUP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT057",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MARK008",
                "materialDescription": "PAP PEN",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN437",
                "materialDescription": "API 20 E KIT  25 STRIPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV066",
                "materialDescription": "TRIMI CERVICAL ANTR.PLATE SCREW L 14 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CHLO001",
                "materialDescription": "CHLORHEXIDINE 1.5 + CETRIMIDE 15 (1L)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CHES022",
                "materialDescription": "CHEST TUBE CH 34 WITH TROCAR  STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "D02AF0105T",
                "materialDescription": "LUBRICANT JELLY STERILE 82 G TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV080",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GLOV006",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDER FREE 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1056",
                "materialDescription": "C111 INTEGRA LIPASE COLORIMETRIC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN121",
                "materialDescription": "SLIDES (SUPER FROSTED) 25.4X76.2MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SWAB005",
                "materialDescription": "STERILE COTTON SWABS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH028",
                "materialDescription": "BIOWAST PLASTIC BAG AUTOCLAVAB L (32*42)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PEAK001",
                "materialDescription": "PEAK FLOW METER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN119",
                "materialDescription": "COVER SLIDE 24X60MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH084",
                "materialDescription": "ARCHITECT IA WASH BUFFER 4X975ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MARK001",
                "materialDescription": "MARKER INDELEBILE WATER PROOF",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN496",
                "materialDescription": "OFLOXACINE 5µG (5X50 DISQUES)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR066",
                "materialDescription": "VERTELIFT-T CORP.CAGE 20 [42 58] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM500",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE187",
                "materialDescription": "T4 CS ELECSYS V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN074",
                "materialDescription": "NORFLOXACINE 10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500MAXI078",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200URIN003",
                "materialDescription": "URINE CONTAINER + LID 60ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3030",
                "materialDescription": "CKL 200 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200IOIL002",
                "materialDescription": "IMMERSION OIL FOR MICROSCOPY 100 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB4025",
                "materialDescription": "COBAS E411 ELECSYS FT4 II CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000520",
                "materialDescription": "ECOTERGENT  COBAS C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV025",
                "materialDescription": "PROT.GLOVE H.DUTY NITR.GREEN CATIIIPAIR8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU003",
                "materialDescription": "VACUTAINER TUBES K2EDTA 13X75MM 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SLID002",
                "materialDescription": "MICROSCOPE SLIDES 76.2*25.4  1MM-1.2MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN207",
                "materialDescription": "COLISTIN DISC 10µG 5X50 FOR ANTIBIOGRAM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400VACU001",
                "materialDescription": "VACUTAINER NEEDLE COLLECTOR  870ML",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN066",
                "materialDescription": "ALINITY I PROBE CONDITIONING SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000433",
                "materialDescription": "HHV8",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3098",
                "materialDescription": "TPUC GEN.3 150 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110METH001",
                "materialDescription": "METHYLENE BLUE STAIN 25G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN028",
                "materialDescription": "HELICOB.PYLORI IGM/IGG TEST (SERUM)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK015",
                "materialDescription": "OXYGEN MASK FOR NEBULISATION ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN060",
                "materialDescription": "HBSAG QUALITATIVE ALINITY I (1200) 2X600",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SPON004",
                "materialDescription": "SURGICAL HEMOSTATIC SPONGE 10X20CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400BRAC001",
                "materialDescription": "IDENTIFICATION BRACELET CHILDREN",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200STEN010",
                "materialDescription": "DOUBLE J STENT 6*28 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH308",
                "materialDescription": "HDL ULTRA  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUPR005",
                "materialDescription": "SUPRAGLOTTIC AIRWAY-IGEL 3.0-SMALL ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TONG000",
                "materialDescription": "TONGUE DEPRESSOR METALIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN065",
                "materialDescription": "IMIPENEM 10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV009",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDERED 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT059",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200OXYG001",
                "materialDescription": "OXYGEN BI-FLOW NASAL CANULA PEDIATRIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU005",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NK SHIRT XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN072",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN063",
                "materialDescription": "DOXYCYCLIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE055",
                "materialDescription": "MICROPIPETTE 1-10 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN202",
                "materialDescription": "DISCS AMOXI+CLAVUNIC ACID(20+10)µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN022",
                "materialDescription": "CRYOTUBE BOX WITH DIVIDERS 9X9POSIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000496",
                "materialDescription": "CARTRIDGE NA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUCT013",
                "materialDescription": "SUCTION TUBE CH 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN092",
                "materialDescription": "ANTI HUMAN GLOBULI ANTI IGG+MONO C3 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO016",
                "materialDescription": "ENDOTRACHEAL TUBE 3MM WITHOUT BALLOON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI041",
                "materialDescription": "DISTRITIP MICRO SERINGUE 125µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV067",
                "materialDescription": "TRIMI CERVICAL ANTR.PLATE SCREW L 16 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH015",
                "materialDescription": "ALBUMIN BCP  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR071",
                "materialDescription": "VERTELIFT-T CORP.CAGE 24 [52 76] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200FEED003",
                "materialDescription": "FEEDING TUBE CH 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BAND019",
                "materialDescription": "ORTHOPEDIC BANDAGE 15CMX2.7M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COND001",
                "materialDescription": "CONDOM ADULT 53 MM MALE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM023",
                "materialDescription": "FLUOROCELL WDF(XN2000) PACK (42MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH054",
                "materialDescription": "ARCHITECT CC ACID WASH SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH182",
                "materialDescription": "CREATININE  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE113",
                "materialDescription": "ELECSYS HBEAG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH416",
                "materialDescription": "PROLACTIN  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH262",
                "materialDescription": "FREE T4  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN020",
                "materialDescription": "RPR (RAPID PLASMA REAGIN) LATEX TEST 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400FORC043",
                "materialDescription": "UPPER PREMOLAR FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN102",
                "materialDescription": "MAC CONKEY AGAR WITH CRYSTAL VIOLET 500",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO017",
                "materialDescription": "ENDOTRACHEAL TUBE2MM UNCUFFED STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN003",
                "materialDescription": "PETRI DISH STERLLE IN POLYSTER 90X14MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND014",
                "materialDescription": "STOCKINET BANDAGE 5CM X 25M (JERSEY)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN198",
                "materialDescription": "INDIAN INK 125ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN314",
                "materialDescription": "DISC GENTAMYCIN 10µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE191",
                "materialDescription": "TACROLIMUS ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN434",
                "materialDescription": "BD PHOENIX PMIC/ID - 111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TAPE011",
                "materialDescription": "ELASTIC ADHESIVE BANDAGE 10CM X 4.5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3091",
                "materialDescription": "SPECIAL CELL CLEANING SOLUTION 50ML C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN007",
                "materialDescription": "DOUBLE J STEN 6*22 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3022",
                "materialDescription": "CARTRIDGE K 1PIECE  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ACID002",
                "materialDescription": "CITRIC ACID 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE166",
                "materialDescription": "PROGESTERONE G3 CS ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB4026",
                "materialDescription": "PRECLEAN M ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1005",
                "materialDescription": "ALP IFCC GEN.2 200T COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000145",
                "materialDescription": "DISC E COLI 25922 25 EACH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1003",
                "materialDescription": "ALB BCG GEN.2  300T COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA049",
                "materialDescription": "INNOVIN (10 X 10ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TRAC001",
                "materialDescription": "TRACHEOSTOMY TUBE   CUFFED 4",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100SELE037",
                "materialDescription": "SAMPLE CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK025",
                "materialDescription": "OXYGEN MASK NEONATE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA033",
                "materialDescription": "FACTOR IX DEFICIENT PLASMA (8 X1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FALC001",
                "materialDescription": "FALCON TUBES 15ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH105",
                "materialDescription": "BHCG  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT005",
                "materialDescription": "LONG SLIM / STRAIGHT FIT DOCTORS COAT S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000719",
                "materialDescription": "UREA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000991",
                "materialDescription": "CONICAL CENTRIFUGE TUBE 15ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR073",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 20 [32 44]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "135NNNN080",
                "materialDescription": "SODIUM HYPOCHRORITE 10%",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU015",
                "materialDescription": "MONOFILAMENT POLYA 3/0 75CM PT 26MM3/8 C",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB4030",
                "materialDescription": "COBAS INTEGRA MICROCUVETTE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1010",
                "materialDescription": "BIL-T GEN.3  400TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH546",
                "materialDescription": "ARCHITECT  TRIGLYCERIDE 2 KIT 800T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV077",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SCRU003",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NECK SHIRT M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM009",
                "materialDescription": "STOMATOLYSER 4DL 2L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001019",
                "materialDescription": "SALMONELLA ANTI SERA H-B POLYVALENT 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110CRES001",
                "materialDescription": "BRILLIANT CRESYL BLUE ALD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN069",
                "materialDescription": "MEROPENEM 10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN073",
                "materialDescription": "VANCOMYCIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH517",
                "materialDescription": "UREA NITROGEN  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN005",
                "materialDescription": "CRP(C-REACTIVE PROTEIN)LATEX 100TEST/KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200INDI002",
                "materialDescription": "STERILE INDICATOR TAPE FOR AUTOCLAVE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATG003",
                "materialDescription": "CATGUT CHROMIC 2-0 PR 1/2 C 38-40MM 76CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MASK018",
                "materialDescription": "OXYGEN MASK WITH BAG FOR ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110CDYN003",
                "materialDescription": "CD32/R HGB NOC /LYSE  3.8L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH027",
                "materialDescription": "FOLLEY CATHETER 2 WAYS CH 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COVE006",
                "materialDescription": "COVERALL CATIII T 4/5/6 HD SU WHITE XXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV063",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 70 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3057",
                "materialDescription": "ISE INT.STAND. GEN.2 5X600ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1048",
                "materialDescription": "ISE REFERENCE SOL.COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA054",
                "materialDescription": "TOTAL BILIRUBINE R1 3X40 R2 1X6 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1047",
                "materialDescription": "ISE REFERENCE ELECTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD009",
                "materialDescription": "SURGICAL BLADE NO 15",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COTT001",
                "materialDescription": "COTTON WOOL 500G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COLL005",
                "materialDescription": "SOFT CERVICAL COLLAR SMALL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DENT030",
                "materialDescription": "UPPER MOLAR FORCEPS (LEFT)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH003",
                "materialDescription": "ACU.HEMODIA.CATHET.DBL.LUM.12FX20CM.CVD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN185",
                "materialDescription": "EOSINE AZURE 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN009",
                "materialDescription": "ASCORBIC ACID HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE029",
                "materialDescription": "CA 125 G2 CS G2 ELECSYS 2X2X1ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400STAN004",
                "materialDescription": "WESTERNGREEN STAND (VS)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100GANA064",
                "materialDescription": "EXATROL N 10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH033",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE 36X48\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED027",
                "materialDescription": "AV FISTULA NEEDLE W/ BE C WING 17G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1081",
                "materialDescription": "COBAS FILL PORT B221",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR079",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 24 [52 76]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN426",
                "materialDescription": "FUCHSINE 25G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV060",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 45 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110SYCA037",
                "materialDescription": "FACTOR VIII DEFICIENT PLASMA (8 X1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU002",
                "materialDescription": "MONOF POLYPROPYLENE BLUE1 100CM 40MM 1/2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000489",
                "materialDescription": "AFP G2 CS ELECSYS V3",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE101",
                "materialDescription": "ELECSYS FERRITIN CALSET GEN.2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT019",
                "materialDescription": "ULTRASONIC SCALER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1015",
                "materialDescription": "CFAS LIPIDS 3X1ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000898",
                "materialDescription": "DIFF QUICK",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU050",
                "materialDescription": "MONOF/POLYPROP ST 4-0 90CM DB ARM17MM1/2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE104",
                "materialDescription": "FOLATE GEN.3 ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV069",
                "materialDescription": "TRIMI CERVICAL ANTR.PLATE SCREW L 20 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN028",
                "materialDescription": "MAC CONKEY SORBITOL AGAR POWDER  500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ECUV001",
                "materialDescription": "FEMALE SWAB TIP  STERILE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FEED004",
                "materialDescription": "FEEDING TUBE CH 10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB6006",
                "materialDescription": "ECO-D COBAS 6000",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO011",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN080",
                "materialDescription": "PIPERACILLIN/TAZOBACTAM 100/10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000868",
                "materialDescription": "MONO.POL 3-0 90CM BL TP DBL ARD 26MM 1/2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000527",
                "materialDescription": "ISE INT.STAND. GEN.2  COBAS C  HITACHI",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR064",
                "materialDescription": "VERTELIFT-T CORP.CAGE 20 [25 34] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200LANC001",
                "materialDescription": "STERILE LANCET",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000896",
                "materialDescription": "MICROSCOPE COVER GLASSES 22 X 2 2 MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200STEN018",
                "materialDescription": "DOUBLE J STENT 8*26 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN062",
                "materialDescription": "ANTI-HCV RF  ALINITY I (1000) 2X500",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3033",
                "materialDescription": "CONDITIONING MODULE (FROM 01/2003)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130MRDT001",
                "materialDescription": "MALARIA RAPID DIAGNOSTIC Ag P.f/Pan TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000987",
                "materialDescription": "HEPATITIS A VIRUS RAPID TEST(HVA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATG001",
                "materialDescription": "CATGUT CHROMIC 3/0 CIRCLE RB 1/2 30MM 75",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1030",
                "materialDescription": "D-DIMER GEN.2 CALIBRATOR SET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3013",
                "materialDescription": "ASLO TQ  150TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR057",
                "materialDescription": "TWISTY TLIF PEEK CAGE 28X10X07",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH266",
                "materialDescription": "FSH CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN206",
                "materialDescription": "DISC CIPROFLOXACIN 5µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130NNNN171",
                "materialDescription": "ALL PREP POWr FEC PRO DNA/RNA KIT/50TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN438",
                "materialDescription": "API 20 E REAGENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV059",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 36 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE078",
                "materialDescription": "ELECSYS FT4  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE052",
                "materialDescription": "C-PEPTIDE ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAST004",
                "materialDescription": "GASTRIC TUBE LEVIN UU CH 10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ENDO013",
                "materialDescription": "ENDOTRACHEAL TUBE2.5MM +PILOT BALLOON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE049",
                "materialDescription": "CORTISOL ELECSYS II COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN250",
                "materialDescription": "PETRI DISH 60X15MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAST006",
                "materialDescription": "GASTRIC TUBE LEVIN UU CH 14",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3083",
                "materialDescription": "PRETREATMENT MODULE AMB  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3141",
                "materialDescription": "SAMPLE CLEANER 1  COBAS C  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN059",
                "materialDescription": "LOW IONIC STRENGTH SALIN (LISS) 5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH011",
                "materialDescription": "AFP CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GUED009",
                "materialDescription": "GUEDEL CANULLA N°6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ007",
                "materialDescription": "PARAFFIN GAUZES 10CM X 10CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH094",
                "materialDescription": "B12 CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUCT009",
                "materialDescription": "SUCTION TUBE CH 14",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT012",
                "materialDescription": "SUCTION TUBE CH 5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU001",
                "materialDescription": "VACUTAINER TUBE EDTA PED 13X75MM 2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1057",
                "materialDescription": "MG 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN072",
                "materialDescription": "TETRACYCLIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125ACID003",
                "materialDescription": "CITRIC ACID 99% 1KG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN057",
                "materialDescription": "ELISA HBS AB",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1020",
                "materialDescription": "CHOLESTERIN 400T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ERLE001",
                "materialDescription": "ERLENMEYER PYREX FLASK 1000ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE156",
                "materialDescription": "COBAS E411 PRECICONTROL MULTIMAKER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3016",
                "materialDescription": "BIL-T DPD GEN.3  250TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE192",
                "materialDescription": "TACROLIMUS ISD SAMPLE PRE-TREATMENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STER001",
                "materialDescription": "MASKING TAPE FOR STERILIZATION PACK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200AMBU003",
                "materialDescription": "AMBU BAG RESUSCITATOR FOR ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE013",
                "materialDescription": "ANTI-HBE ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SIPH001",
                "materialDescription": "DRUM PUMP  SIPHON  PLASTIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUTU003",
                "materialDescription": "POLIGLECARPRONE MONOF 25 4/0 UC17MM 1/2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE108",
                "materialDescription": "FSH CS ELECSYS V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN021",
                "materialDescription": "RUBELLA VIRUS IGG&IGM ANTIBODY RAPD TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI027",
                "materialDescription": "SYRINGE LUER 3 PIECES 2ML + NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SODA001",
                "materialDescription": "SODALIME POT 4.5KG",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT010",
                "materialDescription": "SUCTION TUBE CH 16",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE031",
                "materialDescription": "CA 15-3 G2 ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1042",
                "materialDescription": "ISE CALIBRATION KIT COBAS C111 SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND009",
                "materialDescription": "PLASTER OF PARIS BANDAGE 20CM X 2.7M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM015",
                "materialDescription": "POCH-PACK 65XL  9L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TAPE005",
                "materialDescription": "PERFORATED ADHES TAPE ZINC OXIDE 18CMX5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOTT008",
                "materialDescription": "EYE WASH BOTTLE 500 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN184",
                "materialDescription": "EOSIN 1L  YELLOW",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1029",
                "materialDescription": "CRP LX 200T COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM463",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200STEN014",
                "materialDescription": "DOUBLE J STENT 7*26 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH055",
                "materialDescription": "ARCHITECT CC ALKALINE WASH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK024",
                "materialDescription": "LARYNGEAL MASK AIRWAY 4",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN413",
                "materialDescription": "KLIGLER IRON AGAR 500MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND010",
                "materialDescription": "STOCKINET BANDAGE 10CM X 25M (JERSEY)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUPR003",
                "materialDescription": "SUPRAGLOTTIC AIRWAY-IGEL 2.0-SMALL PAED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FEED002",
                "materialDescription": "FEEDING TUBE CH 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM019",
                "materialDescription": "SYSMEX DCL CELLPACK 20L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE215",
                "materialDescription": "VITAMIN D TOTAL GEN 2 ELECSYS COBAS E100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN034",
                "materialDescription": "SIMMONS CITRATE AGAR 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WCRE001",
                "materialDescription": "WARD SCREEN",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100HEMO001",
                "materialDescription": "FASTEP HB RAPID TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED017",
                "materialDescription": "SPINAL NEEDLE UU 25G QUINCKE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV111",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3005",
                "materialDescription": "ALB-T TQ GEN.2 100TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE175",
                "materialDescription": "RUBELLA IGG PC ELECSYS 2X8X1ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DIAL013",
                "materialDescription": "SURDIAL POST BP BLOOD AND DRAINAGE BAG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV116",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200NEED032",
                "materialDescription": "NOVOFINE 32G 4MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000867",
                "materialDescription": "MONOF.POLYPROP 2-0 75CM BLUE TP 31MM 1/2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM045",
                "materialDescription": "FLUOROCELL PLT (12MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FEED007",
                "materialDescription": "FEEDING TUBE CH 16",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED020",
                "materialDescription": "BONE MARROW BIOPSY NEEDLES 8G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CANL001",
                "materialDescription": "CAN LINER 43\"X 47\"\"\"\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "300MIBA003",
                "materialDescription": "MICRO BRUSH APPLICATOR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN504",
                "materialDescription": "BACITRACIN DISK 0.04 U  5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD014",
                "materialDescription": "SURGICAL BLADE NO 22",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH259",
                "materialDescription": "FREE T3  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200HFIL001",
                "materialDescription": "H- FILES STAINLESS STEEL SIZES 10-40. 28",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE167",
                "materialDescription": "PROGESTERON G3 ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SCRU002",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NECK SHIRT S",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100HUMA003",
                "materialDescription": "HUMAN-CREATININE LIQUICOLOR  200ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE053",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE006",
                "materialDescription": "MICROPIPETTES 20-100UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1004",
                "materialDescription": "ALBUMIN BCG 400T COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3046",
                "materialDescription": "HALOGEN LAMP 12V/50W 1PIECE  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH211",
                "materialDescription": "DIRECT BILIRUBIN  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN212",
                "materialDescription": "POLYMYXIN B  DISC OF 300µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TAPE006",
                "materialDescription": "PERFO ADHESIVE TAPE ZINC OXIDE 5CMX5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000686",
                "materialDescription": "CHOLESTEROL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN015",
                "materialDescription": "DOUBLE J STENT 7*28 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM031",
                "materialDescription": "SULFOLYSER 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN118",
                "materialDescription": "STUART_S TRANSPORT MEDIUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR070",
                "materialDescription": "VERTELIFT-T CORP.CAGE 24 [38 54] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3054",
                "materialDescription": "IRON GEN.2  200TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM037",
                "materialDescription": "SYSMEX THERMAL PRINTER PAPER TP-2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3052",
                "materialDescription": "IGM GEN.2  150TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU029",
                "materialDescription": "MONO POLYD 2-0 70CM VIO TPT PLS 26MM 1/2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000498",
                "materialDescription": "CELL SET COBAS C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200UGEL001",
                "materialDescription": "ULTRASOUND GEL 250 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500SCRE051",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400DENT067",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUTU067",
                "materialDescription": "COAT POL(VICRYL)910 1 1/2C36-38MM75CM RB",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FEED006",
                "materialDescription": "FEEDING TUBE CH 14",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOH034",
                "materialDescription": "BIOHAZARD BAG (WHITE) 400X660 MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BLAD003",
                "materialDescription": "BIO.PUNCH.5MM.DM.CYL.ST.LESS.STL.BLD.7MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000234",
                "materialDescription": "MIU 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH044",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 18",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CRYO005",
                "materialDescription": "CRYOTUBES FOR SERUM 1.2ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM026",
                "materialDescription": "XN CHECK L3  3ML X8",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT014",
                "materialDescription": "SHORT SLEEVE WHITE COAT X LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM464",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CHES018",
                "materialDescription": "CHEST DRAINAGE + TROCAR 28FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH539",
                "materialDescription": "ARCHITECT GGT2 KIT 600T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE041",
                "materialDescription": "CK-MB ELECSYS COBAS E 100 V4",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH018",
                "materialDescription": "CENTRAL VENOUS CATHETER TRIPLE LUMEN 4FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT013",
                "materialDescription": "GUTTA PERCHA 15-40",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE037",
                "materialDescription": "CEA CS ELECSYS V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN072",
                "materialDescription": "SODIUM CHLORIDE  ACS REAGENT GRADE 1KG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK039",
                "materialDescription": "FACIAL MASK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCOC001",
                "materialDescription": "3 WAY STOP COCK",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN071",
                "materialDescription": "CEFTAZIDIM 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB4029",
                "materialDescription": "CK-MB 100 TESTS  COBAS C/INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN019",
                "materialDescription": "RF (RHEUMATOID FACTOR LATEX TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH251",
                "materialDescription": "FOLATE CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH541",
                "materialDescription": "ARCHITECT  IRON 2 KIT 500T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT058",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1077",
                "materialDescription": "ROCHE COBAS C111 ALAT/GPT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000142",
                "materialDescription": "BOTTLE PLASTIC PLUS - AEROBIC/F",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE008",
                "materialDescription": "MICROPIPETTES 200-1000UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU006",
                "materialDescription": "VACUTAINER TUB NACITRATE3 2%13X75MM4 5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1075",
                "materialDescription": "URISYS THERMO-PRINTER PAPER PC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT010",
                "materialDescription": "GLASS IONOMER CEMENT KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE131",
                "materialDescription": "ISE CLEANING SOLUTION SYS CLEAN 5X100ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1054",
                "materialDescription": "LDH 100T COBAS C 111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3038",
                "materialDescription": "CRP LX  300 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT072",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUTU039",
                "materialDescription": "COAT.POLG 910RPD2-0 1/2 CVD RB 30MM 75CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI006",
                "materialDescription": "SYRINGE LUER LOCK 3 PIECES 10ML + NEEDLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3153",
                "materialDescription": "CFAS PAC 3X1ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PISS003",
                "materialDescription": "PISSETTE 30ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH058",
                "materialDescription": "ARCHITECT CC DETERGENT B",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN002",
                "materialDescription": "PETRI DISH 90 X16MM REUSABLE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1014",
                "materialDescription": "CFAS HBA1C  3X2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH090",
                "materialDescription": "AST  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV057",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 32 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "115NNNN120",
                "materialDescription": "COVER SLIP 22X22MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE018",
                "materialDescription": "ANTI-HCV G2 ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH537",
                "materialDescription": "ARCHIT CONSOLIDATED CHEMISTRY CALIBRATOR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND022",
                "materialDescription": "ORTHOPEDIC BANDAGE 15CMX3M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200URIN004",
                "materialDescription": "URINE BAG 2L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE091",
                "materialDescription": "ELECSYS TOXO IGG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV013",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200VACU009",
                "materialDescription": "VACUTAINER TUB13X75MM RED CLOT ACTIV 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE174",
                "materialDescription": "RUBELLA IGG ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK019",
                "materialDescription": "NON REBREATHING OXYGEN MASK NEONATE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN045",
                "materialDescription": "URINE DIPSTCK 3 PARAMETER TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PERF002",
                "materialDescription": "PERFUSION SET UU + NEEDLE G21",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE050",
                "materialDescription": "CORTISOL II CALSET  FOR 4 X 1.0 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SACH001",
                "materialDescription": "MINIGRIP SACHET",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3060",
                "materialDescription": "ISE STANDARD LOW 10X3 ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3058",
                "materialDescription": "ISE REFERENCE ELECTROLYTE 5X300ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT026",
                "materialDescription": "PATIENT BIBS  PCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3062",
                "materialDescription": "LDHI GEN. 2 ACC.IFCC 300 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND018",
                "materialDescription": "ORTHOPEDIC BANDAGE 10CMX2.7M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED031",
                "materialDescription": "SUTURE NEEDLES  STAINLESS STEEL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100GANA070",
                "materialDescription": "ELECTRODE K",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TRAC003",
                "materialDescription": "TRACHEOSTOMY TUBE   CUFFED 5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3023",
                "materialDescription": "CARTRIDGE NA1PIECE  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000490",
                "materialDescription": "AMYL GEN.2  300TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT002",
                "materialDescription": "ANTIBACTERIAL FILTER PEDIATRIC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN507",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT036",
                "materialDescription": "ZINC OXIDE-EUGENOL CEMENT(1KIT)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500SCRE058",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH020",
                "materialDescription": "CENTRAL VENOUS CATHET. TRIPLE LUMEN. 5FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3131",
                "materialDescription": "ISE CLEANING SOLUTION SYS CLEAN  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE054",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3042",
                "materialDescription": "HITERGENT/ECOTERGENT 60ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1065",
                "materialDescription": "PROBE   SET OF 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE051",
                "materialDescription": "C-PEPTIDE CS ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE194",
                "materialDescription": "TESTOSTERON G2 ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE033",
                "materialDescription": "CA 19-9 ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE180",
                "materialDescription": "SAP TEST ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000020",
                "materialDescription": "ARC TOTAL PROTEIN2 KIT 800T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO006",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 5.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001127",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN162",
                "materialDescription": "STANDARD SURE-TEK  GREEN",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE044",
                "materialDescription": "CMV IGG ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1034",
                "materialDescription": "GLUCOSE 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV086",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TUBE022",
                "materialDescription": "MICROTUBE WHITE 1.5ML NS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH085",
                "materialDescription": "CENTRAL VENOUS CATHETER TRIPLE LUMEN.8FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT009",
                "materialDescription": "LONG SLIM/STRAIGHT FIT DOCTORS COAT XXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH024",
                "materialDescription": "ALT  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN065",
                "materialDescription": "ORANGE G 6",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE012",
                "materialDescription": "MICROPIPETTE 2-20 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SLID001",
                "materialDescription": "MICROSCOPE SLIDES 75*25*1MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH107",
                "materialDescription": "BILIRUBIN CALIBRATOR (ARCHITECT CC)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV113",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE186",
                "materialDescription": "T3 ELECSYS COBAS E 200  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM502",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3137",
                "materialDescription": "PRECICONTROL CLINCM MULTI 2  20X5ML C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115DAKO025",
                "materialDescription": "KI-67 ANTIBODY",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE110",
                "materialDescription": "FT3 ELECSYS G3 COBAS E 200  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN149",
                "materialDescription": "ALUMINIUM FOIL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN051",
                "materialDescription": "AMPICILLIN 10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE168",
                "materialDescription": "COBAS E411 ELECSYS PROLACTIN CALSET GEN2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU069",
                "materialDescription": "COAT POL(VICRYL)910 2/0 3/8 31MM/75CM RC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ENDO007",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SWAB003",
                "materialDescription": "SWAB COTTON STICK  NON-STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE161",
                "materialDescription": "PRECICONTROL VARIA ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1055",
                "materialDescription": "LDL CHOLESTERIN 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TUBE007",
                "materialDescription": "EXTENSION TUBE LUER-LOCK 150CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE102",
                "materialDescription": "FERRITIN ELECSYS COBAS E 100 V2  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE061",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN160",
                "materialDescription": "BACITRACIN DISC 30µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000214",
                "materialDescription": "NOVOBIOCIN TEST DISC 5CMG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT030",
                "materialDescription": "GLASS IONOMER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUPR001",
                "materialDescription": "SUPRAGLOTTIC AIRWAY-IGEL 1-NEONATE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ETHA005",
                "materialDescription": "ETHANOL ALCOHOL 96% 2.5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA030",
                "materialDescription": "CONTROL PLASMA N (10 X 1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE045",
                "materialDescription": "CMV IGM ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH026",
                "materialDescription": "BIOHAZARD BAG AUTOCLAVABLE YELLOW 48X42\"\"\"\"",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUTU037",
                "materialDescription": "POLG.910 1 1/2 CVD RB(37-40)MM (75-90)CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000236",
                "materialDescription": "OPTOCHIN  10µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400THOR004",
                "materialDescription": "VERTELIFT - T INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH542",
                "materialDescription": "ARCHITECT  LDH 2 KIT 600T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000522",
                "materialDescription": "GGT GEN.2  400TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1018",
                "materialDescription": "C311 CFAS PROTEINS U 5X1ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CBCS001",
                "materialDescription": "CBCS-S-10S01 10\" SLIM µ CARBON FILTER\"\"\"",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200AUTO001",
                "materialDescription": "AUTOCLAVE TAPE INTEGRATOR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200UMBI001",
                "materialDescription": "UMBILICAL CORD CLAMP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH081",
                "materialDescription": "ARCHITECT IA SAMPLE CUPS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SCRU004",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NECK SHIRT L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1041",
                "materialDescription": "ISE CALIB. IND./URINE SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA024",
                "materialDescription": "CI-TROL 2 E (10 X 1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400FORC007",
                "materialDescription": "WIRE CUTTER FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH043",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 16",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV083",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3051",
                "materialDescription": "IGG GEN.2  150TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200OXYG011",
                "materialDescription": "OXYGEN NASAL CANNULA  PAEDIATRIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH434",
                "materialDescription": "RUBELLA IGG CALIBRATOR KIT(ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM493",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN064",
                "materialDescription": "ALINITY PRE-TRIGGER SOLUT-RF",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT009",
                "materialDescription": "POLISHING PASTE 200MG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1002",
                "materialDescription": "ACTIVATOR FOR COBAS C INTEGRA C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COTT002",
                "materialDescription": "STERILE HYDROPHILE COTON SWAB",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TAPE007",
                "materialDescription": "MEDICAL WOUND ADHESIVE PLASTER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT048",
                "materialDescription": "PAPER POINTS 45-80",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BRUS003",
                "materialDescription": "BRUSH GLASSWARE STAINLESS STEEL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3059",
                "materialDescription": "ISE STANDARD HIGH 10X3 ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED009",
                "materialDescription": "HYPODERMIC NEEDLE UU 23G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT023",
                "materialDescription": "LEAD APRON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ULP2001",
                "materialDescription": "ULP21-2521 VONTRON MEMBRANE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1009",
                "materialDescription": "BIL-D GEN.2  100TESTS ",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT074",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH040",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COAT008",
                "materialDescription": "LONG SLIM/STRAIGHT FIT DOCTORS COAT XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN230",
                "materialDescription": "FOSFOMYCIN 200 UG 50DX5",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH287",
                "materialDescription": "HBA1C  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO019",
                "materialDescription": "ENDOTRACHEAL TUBE3.5MMUNCUFFED.STERIL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1044",
                "materialDescription": "ISE DEPROTEINIZER SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN173",
                "materialDescription": "PETRI DISH STERILE 90MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB4021",
                "materialDescription": "COBAS E411 ELECSYS FT3 II CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3015",
                "materialDescription": "BIL-D GEN.2  350 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000493",
                "materialDescription": "ASTL  500TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1049",
                "materialDescription": "ISE SODIUM ELECTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK016",
                "materialDescription": "OXYGEN MASK FOR NEBULISATION CHILD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN056",
                "materialDescription": "CEFOTAXIME 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE066",
                "materialDescription": "ELECSYS CA 125 II R  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE103",
                "materialDescription": "FOLATE G3 CS ELECSYS V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CHES006",
                "materialDescription": "CHEST TUBE CH 14 WITH TROCAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN025",
                "materialDescription": "CHOCOLATE AGAR BASE 500 G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV027",
                "materialDescription": "LEAD GLOVES MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE019",
                "materialDescription": "CONICAL TUBE 17X120MM  15ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT001",
                "materialDescription": "ANTIBACTERIAL FILTER ADULTE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FLAT004",
                "materialDescription": "FLAT STERILIZATION 30 CM X 200 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM496",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3074",
                "materialDescription": "NAOH-D 66ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE202",
                "materialDescription": "ELECSYS 411 TOXO IGM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE048",
                "materialDescription": "PIPETTE STERILE SEROLOGICAL 10ML COTTON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DENT034",
                "materialDescription": "UPPER UNIVERSAL MOLAR FORCEPS",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3169",
                "materialDescription": "COBAS C311 CHOLESTEROL GEN 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1177",
                "materialDescription": "CA GEN 2 400TESTS COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE185",
                "materialDescription": "T3 CS ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE132",
                "materialDescription": "LH ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOWL001",
                "materialDescription": "BOWL+BALL FOR THERMOLYSIS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT011",
                "materialDescription": "SUCTION TUBE CH 18",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200STEN016",
                "materialDescription": "DOUBLE J STEN 7*30 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200AMBU005",
                "materialDescription": "AMBU BAG RESUSCITATOR FOR INFANT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN035",
                "materialDescription": "HIV STAT PAK ESSAY TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "SPECP00099",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM473",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM479",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM485",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM477",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM489",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM472",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM488",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM471",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM481",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400WASH006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM482",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM478",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN010",
                "materialDescription": "HBE AB RAPID TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM490",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM475",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "135NNNN081",
                "materialDescription": "SPUTUM CONTAINER 30 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200OXYG003",
                "materialDescription": "OXYGEN NASAL CANNULA ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN132",
                "materialDescription": "HAEMOPHILUS INFUENZAE TYPE A",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN143",
                "materialDescription": "SALMONELLA ANTISERUM 0:9",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN052",
                "materialDescription": "ABX MINOCLAIR  0.5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN051",
                "materialDescription": "WHITEDIFF  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN042",
                "materialDescription": "ABX CLEANER  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE013",
                "materialDescription": "MICROPIPETTE 20-200 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH329",
                "materialDescription": "ICT PROBE (1/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001005",
                "materialDescription": "WOODEN STICK STERILE DISPOSABLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000242",
                "materialDescription": "SAFMOUNT 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BIOH044",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000866",
                "materialDescription": "MONOF.POLYPROP 0 100CM BLUE TP 40MM 1/2",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MASK033",
                "materialDescription": "OXYGEN MASK INFANT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BLOU001",
                "materialDescription": "BLOUSE IN LEAD FOR RADIOPRITECTION",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN411",
                "materialDescription": "CARBENICILLIN 100UG 5X50DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000588",
                "materialDescription": "ALKALINE PEPTONE WATER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TIPS008",
                "materialDescription": "DISPOSABLE TIPS (DITIS)  1000 µl",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TURN002",
                "materialDescription": "MEDICAL RUBBER TURNIQUET  CHILD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3180",
                "materialDescription": "ROCHE COBAS C311 SAMPLE PROBE(NEEDLE)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH004",
                "materialDescription": "ACU.HEMODIA.CATH.DB.LUM.12FX20CM.PRE-CVD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN114",
                "materialDescription": "THIOSULFATE CITRATE (TCBS) AGAR 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "B05BA0312P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200MASK040",
                "materialDescription": "INTERSURGICAL ECOLITE™  OXYGEN MASK  ADU",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN221",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT040",
                "materialDescription": "UPPER MOLAR FORCEPS FOR CHILD (RIGHT)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0000258",
                "materialDescription": "PIPETTE TIPS  10UL  STERILE  AEROSOL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU053",
                "materialDescription": "MONOF(NYLON)SUTURE 2-0 R.C 1/2 26MM 75CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN133",
                "materialDescription": "FORMALIN (37-38% FORMALDEHYDE)  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "J05AP0703E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000517",
                "materialDescription": "DEPROTEINIZER (125 ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000532",
                "materialDescription": "PAPER 91XX SERIES PRINTER (5 / PKG.)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000537",
                "materialDescription": "SNAPPAK  9180 9181",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001037",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "M04AC0102E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GOWN019",
                "materialDescription": "DISPOSABLE STERILE SURGICAL GOWN L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000095",
                "materialDescription": "THIOPENTAL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU070",
                "materialDescription": "COAT.POL(VICRL)910 4-0 1/2 17-19MM45CMRB",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500HIPR065",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ANCH001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ANCH004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500STAP001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500STAP002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM527",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM528",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM533",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM535",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FIXS002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400PTRC001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400MENI001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN174",
                "materialDescription": "SORBITOL.MAC.CONKEY.AGAR.CRYSTAL.VIOLETE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "L01BA0103P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200GOWN006",
                "materialDescription": "DISPOSABLE STERILE SURGICAL GOWN XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N01AF0303P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CATH133",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM041",
                "materialDescription": "CELL CLEAN FOR SYSMEX KX-21N 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT014",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT018",
                "materialDescription": "PAPER POINT 15-40",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT032",
                "materialDescription": "BONDING AGENT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN192",
                "materialDescription": "STERILIZATION POUCHES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT060",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DENT077",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT061",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE171",
                "materialDescription": "PTH CS ELECSYS V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000492",
                "materialDescription": "ASSAY TIP/CUP ELECSYS MODULARE170",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN059",
                "materialDescription": "CHLORAMPHENICOL 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM049",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000238",
                "materialDescription": "PHOSPHATE BUFFER TAB PH7.2/BLOOD SMEAR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400IMPL014",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL015",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL016",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL017",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM511",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM512",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM513",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE070",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE071",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE072",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CLAM008",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CLAM009",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV117",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM516",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM519",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM523",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC193",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ORAN001",
                "materialDescription": "ORANGE G6 DYE 25G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN311",
                "materialDescription": "CLARITHROMYCIN 15CMG DISC 10X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE172",
                "materialDescription": "PTH ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "B03AC0201P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "110SNIB181",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB202",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB206",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB208",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB222",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB225",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB233",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB234",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB236",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB259",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB261",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB268",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB275",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001034",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001035",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001036",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001038",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM514",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC027",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC028",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC191",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200NEED041",
                "materialDescription": "SAMPLE NEEDLE PROBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN088",
                "materialDescription": "TUBERCULINE PPD ID 5TU 5 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE046",
                "materialDescription": "COBAS INTEGRA D-DIMER 100 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3041",
                "materialDescription": "D-DIMER GEN. 2 CONTROL I/II",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM561",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110SYCA018",
                "materialDescription": "CA CLEAN II (500ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3122",
                "materialDescription": "CREP GEN.2  250TESTS  COBAS INTEGRA C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA072",
                "materialDescription": "TEST THROMBIN REAGENT (3NIH) (10X5ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000671",
                "materialDescription": "SUL-400A CUVETTE FL COMPLETE  500 PCS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001079",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SHEE001",
                "materialDescription": "HOSPITAL BEDSHEETS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400SUCT003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TUBE033",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "L01CA0203P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM542",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "V06DX0133E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000916",
                "materialDescription": "TISSUE CASET/LIDS 30 DEG ANGLED CASET XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500SPIN028",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01DA0101P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CATH024",
                "materialDescription": "CENTRAL VENOUS CATHETER TRIPLE LUMEN 7FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001061",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001039",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001049",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001048",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001043",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001053",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001052",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001059",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001042",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001051",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001050",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001046",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001044",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM505",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DRAI002",
                "materialDescription": "UNDER WATER SEAL DRAINAGE SYS BOTTLE AD.",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM509",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200COLL007",
                "materialDescription": "COLLAR  CERVICAL  SOFT WITH SUPPORT L (A",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400SIPO001",
                "materialDescription": "DISPOSABLE SIDE-PORT KNIFE 15DEGRES STRA",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "B05BA0202P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "125NNNN508",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400ACCD010",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400EFIX001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CORD001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE074",
                "materialDescription": "ELECSYS FREE HCGBETA GEN 4.  COBAS E V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400POWS001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD009",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD005",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BLAD003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BRUS004",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400ACCD006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE001",
                "materialDescription": "ACTH CS ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE126",
                "materialDescription": "IGE CS ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE116",
                "materialDescription": "HBSAG G2 PC ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000500",
                "materialDescription": "CK 200 TESTS  COBAS C/INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3019",
                "materialDescription": "C4 (NISSUI)  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE059",
                "materialDescription": "ELECSYS ACTH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001275",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200ARTR001",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCAN001",
                "materialDescription": "LOW PRESSURE T CONNECTOR FOR CT SCAN 150",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100NNNN041",
                "materialDescription": "AMH CS ELECSYS V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1032",
                "materialDescription": "D-DIMER GEN.2  200TEST ",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "M04AC0101E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "N01BB5207P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM566",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM568",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM569",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM570",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001211",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001215",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001216",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001213",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001214",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01BB0201E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "L01AX0403P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM572",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM573",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200IRRI005",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001026",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DRAP003",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001204",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001279",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SURG007",
                "materialDescription": "GENERAL SURGERY DISPOSABLE KIT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CORS002",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200LUMB003",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM040",
                "materialDescription": "XN-L CHECK L3  3MLX6",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001199",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FILT010",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT011",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT013",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "4000003598",
                "materialDescription": null,
                "materialType": null
            },
            {
                "npcCode": "200FILT015",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT014",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001197",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N03AX0902E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "100GANA063",
                "materialDescription": "MULTICALIBRATOR 10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA023",
                "materialDescription": "AST/TGO R1 2X40 R2 1X20 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA066",
                "materialDescription": "EXTRA CLEANING - K240 / 2 X 250 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "D01AC0204T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200DIAL023",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200LANO001",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N01AX0303P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500THOR087",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200MASK054",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "B05BA1004P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "300DIAP001",
                "materialDescription": "DIAPEX PLUS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT039",
                "materialDescription": "WOOD WEDGES",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN070",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA014",
                "materialDescription": "BERICHROM PROTEIN C KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA069",
                "materialDescription": "PUSH VIAL PV-10  10PCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MICR009",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU068",
                "materialDescription": "COAT POL(VICRYL)910 2/0 3/8 31MM/75CM RB",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000872",
                "materialDescription": "POLYGL 10 2 SERT RB 40-45MM L 90CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUTU084",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUTU079",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUTU081",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1046",
                "materialDescription": "ISE POTASSIUM ELECTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH551",
                "materialDescription": "ARCHITECT  CREATININE 2 KIT 3600T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN090",
                "materialDescription": "REAGENT ANTI AB MONOCLONAL 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN167",
                "materialDescription": "TOBRAMYCIN 30UG 5X50 DISCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN024",
                "materialDescription": "TOXOPLASMA GONDII IGG AND IGM RAPID50TE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400INTB002",
                "materialDescription": "INTUBATION STYLET SIZE 4",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN129",
                "materialDescription": "AUTOCLAVE TAPE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3068",
                "materialDescription": "MG GEN 2  250 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE067",
                "materialDescription": "ELECSYS CK-MB STAT GEN.4",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3124",
                "materialDescription": "D-DIMER GEN.2  100T  COBAS INTEGRA C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FFP2002",
                "materialDescription": "FILTERING FACE-PIECE RESPI FFP3 (KN95)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR077",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 24 [28 40]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE050",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM497",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH013",
                "materialDescription": "AFP  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400FORC029",
                "materialDescription": "UPPER EXTRACTION FORCEPS/PRIMMARY TEETH",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE146",
                "materialDescription": "PCT BRAHMS ELECSYS COBAS E 100 V2  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN012",
                "materialDescription": "HBS AB RAPID TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR061",
                "materialDescription": "TWISTY TLIF PEEK CAGE 28X10X11",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110SYSM027",
                "materialDescription": "XN BF CHECK (CONTROLS)/KITS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN218",
                "materialDescription": "HEMOLYSE TUBE 40ML 13X75MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE120",
                "materialDescription": "HCG+BETA ELECSYS COBAS E 100 V2  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE133",
                "materialDescription": "COBAS E411 ELECSYS LH CALSET 2.GEN",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD002",
                "materialDescription": "BIO.PUNCH.4MM.DM.CYL.ST.LESS.STL.BLD.7MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DENT068",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110CDYN002",
                "materialDescription": "CDRUBY/32 WBCLYSE  3.8L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3130",
                "materialDescription": "IRON STANDARD  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH363",
                "materialDescription": "MAGNESIUM  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH408",
                "materialDescription": "PROGESTERON CALIBRATO KIT (ARCHITEC IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3063",
                "materialDescription": "LDL-C GEN.3 200 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE176",
                "materialDescription": "RUBELLA IGM ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN049",
                "materialDescription": "AMIKACINE 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3036",
                "materialDescription": "C-REACT PROT GEN.3 (CRP)  250 TEST  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT071",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE190",
                "materialDescription": "TACROLIMUS CONTROL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WHEE025",
                "materialDescription": "WHEELCHAIR 100-150KG",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500THOR069",
                "materialDescription": "VERTELIFT-T CORP.CAGE 24 [28 40] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV081",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200COAT013",
                "materialDescription": "SHORT SLEEVE WHITE COAT LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUTU004",
                "materialDescription": "MONOF.POLYAMIDE.1 1/2CR 40-48MM 75-100CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT025",
                "materialDescription": "POLISHING BURS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "300SAEJ001",
                "materialDescription": "SALIVA EJECTOR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3089",
                "materialDescription": "SAMPLE CUP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE038",
                "materialDescription": "CEA ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT069",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUTU040",
                "materialDescription": "COAT.PL 910 RPD 3-0 1/2 CVD RB 26MM 75CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3164",
                "materialDescription": "BILIRUBINE DIRECT COBAS INTEGRA 350 T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH045",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 20",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500SCRE059",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SUTU005",
                "materialDescription": "POLYAMID MONOFILAMENT 0 SPT 1/2C 40MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FEED001",
                "materialDescription": "FEEDING TUBE CH 5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ003",
                "materialDescription": "BANDAGE GAUZE 15 CM X 4.5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200JERR001",
                "materialDescription": "JERRYCAN IN PLASTIC+CAP+PLUG 5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001002",
                "materialDescription": "LYSERCELL WDF 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV019",
                "materialDescription": "POWDERED SURGICAL GLOVES 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE098",
                "materialDescription": "ESTRADIOL G3 CS ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN016",
                "materialDescription": "HELICO.PYLOR.IGA&IGG.RAPID.SERUM.50TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400THER012",
                "materialDescription": "WALL THERMOMETER",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3100",
                "materialDescription": "UA2 400 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200OXYG002",
                "materialDescription": "OXYGEN BI-FLOW NASAL CANULA ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV062",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 60 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200SYRI009",
                "materialDescription": "SYRINGE LUER 3 PIECES 50ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FEED005",
                "materialDescription": "FEEDING TUBE CH 12",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH023",
                "materialDescription": "CENTRAL VENOUS CATH. TRIPLE LUMEN 7.5FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM462",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110NNNN005",
                "materialDescription": "ANTISERUM D  IGM 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3026",
                "materialDescription": "CFAS LPA 5X1 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000545",
                "materialDescription": "UREAL  500TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV007",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDERED 7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR063",
                "materialDescription": "TWISTY TLIF PEEK CAGE 28X10X13",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001040",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI038",
                "materialDescription": "SYRINGE UU 20ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "G02BA0201P",
                "materialDescription": "INTRA UTERIN DEVICE (IUD)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE035",
                "materialDescription": "CA 72-4 ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CHES004",
                "materialDescription": "CHEST TUBE CH 12 WITH TROCAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI012",
                "materialDescription": "FEEDING SYRINGE LUER 60ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE077",
                "materialDescription": "ELECSYS FT3 G3 CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM503",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TEST001",
                "materialDescription": "BLOOD GLUCOSE TEST STRIPS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM017",
                "materialDescription": "STROMATOLYSER-4DS 1X42ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN101",
                "materialDescription": "MANNITOL SALT AGAR (CHAPMAN AGAR) 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN067",
                "materialDescription": "ALINITY I REACTION VESSELS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200WIRE001",
                "materialDescription": "STAINLESS STEEL WIRES 0.4 1M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN068",
                "materialDescription": "OPTOCHIN DISK 5µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV015",
                "materialDescription": "POWDER FREE SURGICAL GLOVES 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130COB4022",
                "materialDescription": "ASSAY BUF ELECSYS CLEAN CELL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE064",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200MASK020",
                "materialDescription": "OXYGEN MASK WITH BAG FOR PEDIATRIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1039",
                "materialDescription": "HDL-C GEN.4  200TESTS  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR059",
                "materialDescription": "TWISTY TLIF PEEK CAGE 28X10X09",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "115DAKO052",
                "materialDescription": "ANTI-CD33",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1073",
                "materialDescription": "UA PLUS 400T COBAS C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3102",
                "materialDescription": "UREAL  500TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU004",
                "materialDescription": "VACUTAINER TUBE LI HEPARINE 13X75 MM 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV075",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BLAD015",
                "materialDescription": "SURGICAL BLADE NO 23",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM030",
                "materialDescription": "LYSERCELL WNR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT010",
                "materialDescription": "LONG SLIM/STRAIGHT FIT DOCTORS COAT XXXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOTT011",
                "materialDescription": "BOTTLE - TOP DISPENSER ADJUSTABLE 1-10ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE109",
                "materialDescription": "FSH ELECSYS COBAS E 100  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV068",
                "materialDescription": "TRIMI CERVICAL ANTR.PLATE SCREW L 18 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATG002",
                "materialDescription": "CATGUT CHROMIC 1 PR 1/2C 40 MM 152 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN317",
                "materialDescription": "BUNSEN BURNER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN011",
                "materialDescription": "DOUBLE J STENT 6*30 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR062",
                "materialDescription": "TWISTY TLIF PEEK CAGE 28X10X12",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH073",
                "materialDescription": "SHORT IV CATHETER UU 22G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH410",
                "materialDescription": "PROGESTERONE  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN009",
                "materialDescription": "DOUBLE J STENT 6*26 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200STAL001",
                "materialDescription": "FINGER STALL 2 FINGERS NON-STERILE UU",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PAPE003",
                "materialDescription": "THERMAL PRINTER PAPER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA004",
                "materialDescription": "ACTIN FS (10 X 10ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH354",
                "materialDescription": "LH  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUPR004",
                "materialDescription": "SUPRAGLOTTIC AIRWAY-IGEL 2.5-LARGE PAED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH042",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 14",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TONG001",
                "materialDescription": "TONGUE DEPRESSOR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV074",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT002",
                "materialDescription": "ZINC OXIDE EUGENOL 15G/10ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV084",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200STEN006",
                "materialDescription": "DOUBLE J STEN 6*20 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM021",
                "materialDescription": "FLUOROCELL RET(XN2000) PACK (12MLX2)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FEED008",
                "materialDescription": "FEEDING TUBE CH 18",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CHES002",
                "materialDescription": "CHEST TUBE CH 10 WITH TROCAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3175",
                "materialDescription": "COBAS C311 MG GEN II 250TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED014",
                "materialDescription": "SPINAL NEEDLE UU 22G QUINCKE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN060",
                "materialDescription": "PROTHROMBIN INR (PT/INR) TEST 48 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM001",
                "materialDescription": "CELLCLEAN 50ML (SYSMEX)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE206",
                "materialDescription": "TROPONIN T HS CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND012",
                "materialDescription": "STOCKINET BANDAGE 15CM X 25M(JERSEY)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH327",
                "materialDescription": "HTSH  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100MORP012",
                "materialDescription": "TETRAMETHYLAMMONIUM HYDROXIDE 25%5X100GR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA036",
                "materialDescription": "DIRECT BILIRUBINE R1 3X40 R2 1X6 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000022",
                "materialDescription": "ARCH CONCC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH237",
                "materialDescription": "ESTRADIOL  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1076",
                "materialDescription": "COBAS C111 NAOH-D CLEANER BAS 84ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN019",
                "materialDescription": "BD PHOENIX AST S INDICATOR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH059",
                "materialDescription": "ARCHITECT CC ICT CLEANING FLUID",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN011",
                "materialDescription": "HBE AG RAPID TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA031",
                "materialDescription": "CONTROL PLASMA P (10 X 1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA041",
                "materialDescription": "HDL-CHOLESTEROL+STRD R1 1X30 R2 1X10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN012",
                "materialDescription": "DOUBLE J STENT 7*22 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN103",
                "materialDescription": "CLED AGAR WITH BROMOTHYMOL BLUE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV005",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDER FREE 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ006",
                "materialDescription": "GAUZE ROLL 90MX91CM  20THREADS PER SQUAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FILT008",
                "materialDescription": "FILTER PAPERS 110MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN029",
                "materialDescription": "BLOOD AGAR 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN013",
                "materialDescription": "DOUBLE J STENT 7*24 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV002",
                "materialDescription": "GYNECOLOGICAL GLOVES 7.5 POWDER FREE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV085",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3105",
                "materialDescription": "ALTL  500TESTS  COBAS C  INTEGRA  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500LLIM080",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CHES010",
                "materialDescription": "CHEST TUBE CH 18 WITH TROCAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN046",
                "materialDescription": "URINE DIPSTCK 10 PARAMETERS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3073",
                "materialDescription": "NACL 9% DIL 50ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH144",
                "materialDescription": "CEA  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV082",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500SCRE056",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM498",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN436",
                "materialDescription": "BD TUBE PHOENIX ID BROTH SP100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000986",
                "materialDescription": "URINE TEST 12 PARAMETERS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3171",
                "materialDescription": "HBA1C TQ HAEMOLYZING RGT COBAS 6X10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BCAR001",
                "materialDescription": "DRY BICARBONATE CARTRIDGE 760G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN197",
                "materialDescription": "KOVAC_S REAGENT FOR INDOLE 100ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE028",
                "materialDescription": "BLANKCELL ELYCSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000067",
                "materialDescription": "PIPETTE TIPS 0-200µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BURE001",
                "materialDescription": "BURETROL SET",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI014",
                "materialDescription": "SYRINGE UU 5 ML + NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE016",
                "materialDescription": "ANTI-HBS G2 ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BRUS002",
                "materialDescription": "BRUSH FOR TEST TUBE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN012",
                "materialDescription": "BD PHOENIX™STREPTOCOCC PANEL(SMIC/ID-11)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "105NNNN009",
                "materialDescription": "PIPET PASTEUR PLASTIC 3ML STERILE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH149",
                "materialDescription": "CHOLESTEROL  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN013",
                "materialDescription": "SEDIMENTATION RATE WESTERGREN TUBES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3170",
                "materialDescription": "C-REACTIVE PROT. GEN.4(CRP)C311 250TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SHUN001",
                "materialDescription": "HYDROCEPHALUS SHUNT SYSTEM MEDIUM PRESSU",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE115",
                "materialDescription": "HBSAG G2 ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT011",
                "materialDescription": "SHORT SLEEVE WHITE COAT SMAL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI024",
                "materialDescription": "STERILE SYRINGE FILTER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN037",
                "materialDescription": "MUELLER-HINTON AGAR 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH540",
                "materialDescription": "ARCHITECT  GLUCOSE 2 KIT 1600T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100SELE033",
                "materialDescription": "ISE DILUENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1059",
                "materialDescription": "NACL 9% DIL COBAS C311  39.2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH092",
                "materialDescription": "CHRON.DIAL.CATH.DB.LUMEN10FX18CM STR.PED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH022",
                "materialDescription": "CENTRAL VEN. CATH.  TRIPLE LUMEN. 6FR*20",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE032",
                "materialDescription": "ELECSYS CA 19-9 CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR080",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 24 [74 114]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ALCO004",
                "materialDescription": "ETHANOL ABSOLUTE 1L 96-100%",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR067",
                "materialDescription": "VERTELIFT-T CORP.CAGE 20 [56 84] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3034",
                "materialDescription": "CONTROLSET RF II2X1ML PER LEVEL  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN435",
                "materialDescription": "BD TUBE PHOENIX AST BROTH SP100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD008",
                "materialDescription": "BLADE SURGICAL NO. 11",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CCG8001",
                "materialDescription": "CARTRIDGE CG8+ (ISTAT)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3158",
                "materialDescription": "CREATININ JAFFE GEN 2 700T  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU036",
                "materialDescription": "COAT.POLG.910 RPD 0 1/2 CVD RB 40MM 75CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3021",
                "materialDescription": "CARTRIDGE CL 1PIECE  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAST002",
                "materialDescription": "GASTRIC TUBE LEVIN UU CH 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "V08AB0201E",
                "materialDescription": "IOHEXOL 350ML 50ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN010",
                "materialDescription": "GIEMSA STAIN 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILM011",
                "materialDescription": "X-RAY FILM 18CMX24CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TRAC008",
                "materialDescription": "TRACHEOSTOMY TUBE   CUFFED 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN031",
                "materialDescription": "HARRIS HEMATOXYLIN 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "SPECP00093",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200CATH072",
                "materialDescription": "SHORT IV CATHETER UU 20G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNN015",
                "materialDescription": "PROTHROMBIN INR (PT/INR) TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ018",
                "materialDescription": "STERILE ABDOMEN GAUZE 45*70CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1008",
                "materialDescription": "AST/GOT 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR075",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 20 [56 84]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB1045",
                "materialDescription": "ISE ETCHER COBAS C111 SYSTEM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUPR007",
                "materialDescription": "SUPRAGLOTTIC AIRWAY-IGEL 5.0-LARGE ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200LLIN003",
                "materialDescription": "LONG LAST.INS.TR.NET1250X65X250CMCONICAL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE119",
                "materialDescription": "HCG+BETA CS ELECSYS V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN026",
                "materialDescription": "WAALER ROSE SLIDE KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE055",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN126",
                "materialDescription": "MINERAL OIL  125ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3097",
                "materialDescription": "TP GEN.2  300 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH038",
                "materialDescription": "FOLLEY CATHETER 3 WAYS CH 22",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PREG002",
                "materialDescription": "URINE AND BLOOD RAPID PREGNANCY TEST",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115DAKO043",
                "materialDescription": "P16 (7.0ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN239",
                "materialDescription": "INDIAN INK 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115DAKO046",
                "materialDescription": "ANTI-CD 19",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOTT012",
                "materialDescription": "DARK POLYPROPYLENE BOTTLE+CAP+PLUG  500M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN127",
                "materialDescription": "OXIDASE TEST STRIP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM494",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3047",
                "materialDescription": "HBA1C TQ HAEMOLYZING RGT800TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT008",
                "materialDescription": "POLISHING BRUSH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATG004",
                "materialDescription": "CATGUT CHLOMIC3-0 PR1/2C 20-30MM75-100CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN018",
                "materialDescription": "BD PHOENIX AST S BROTH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE001",
                "materialDescription": "HEAD COVER DISPOSABLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DENT073",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GOWN018",
                "materialDescription": "DISPOSABLE SURGICAL GOWN  XL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN085",
                "materialDescription": "SULBACTUM + AMPICILLIN 20µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE068",
                "materialDescription": "ELECSYS CORTISOL CS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110BGAS001",
                "materialDescription": "THERMAL PAPER ROLL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU017",
                "materialDescription": "MON POLYA 5-0 75CM BLA REV-CUT 16MM 3/8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAST008",
                "materialDescription": "GASTRIC TUBE LEVIN UU CH 18",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200STEN019",
                "materialDescription": "DOUBLE J STENT 8 *28CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3044",
                "materialDescription": "GGT GN.2  400 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV004",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDER FREE 7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "105NNNN015",
                "materialDescription": "PIPET PASTEUR PLASTIC 3ML NON-STERILE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB6001",
                "materialDescription": "ASSAY TIP ELECSYS 2010 *IM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000235",
                "materialDescription": "MUELLER HINTON 2 AGAR 500 GR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1178",
                "materialDescription": "COBAS C111 MAGNESIUM 100T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN186",
                "materialDescription": "TISSUE PROCESSING/EMBEDDING CASSET/LIDS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MICR002",
                "materialDescription": "MICROTUBE 2ML STERL SCREW CAP FLAT BOTOM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COVE002",
                "materialDescription": "SHOE COVER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000715",
                "materialDescription": "TOTAL PROTEINS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN423",
                "materialDescription": "NICHROME WIRE LOOP 10UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT010",
                "materialDescription": "UPPER ROOT EXTRACTION",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH516",
                "materialDescription": "UIBC  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BREA001",
                "materialDescription": "BREATHING CIRCUITS PAEDIATRC (REUSABLE)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200EPID001",
                "materialDescription": "EPIDURAL KIT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000499",
                "materialDescription": "CHOL HICO GEN.2  400TESTS  COBAS C  INT.",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN498",
                "materialDescription": "H-BIN BIOTRANSPORT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED006",
                "materialDescription": "DENTAL NEEDLE 27G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3007",
                "materialDescription": "COBAS INTEGRA ALTL 500 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU062",
                "materialDescription": "COATED POLYGLACTIN 910 0 1/2 CIRCLE ROUN",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GOGG001",
                "materialDescription": "SAFETY GOGGLES",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT007",
                "materialDescription": "POLISHING CUP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAST007",
                "materialDescription": "GASTRIC TUBE LEVIN UU CH 16",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200TUBE021",
                "materialDescription": "GLASS TUBE+ROUND BOTT+SCREW CAP 160X16MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MASK008",
                "materialDescription": "OXYGEN MASK ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAST003",
                "materialDescription": "GASTRIC TUBE LEVIN UU CH 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE198",
                "materialDescription": "TOTAL PSA ELECSYS COBAS E 100 V2.1",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO015",
                "materialDescription": "ENDOTRACHEAL TUBE4MMWITHOUT BALLOON",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN500",
                "materialDescription": "CLED AGAR 500 G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT012",
                "materialDescription": "SHORT SLEEVE WHITE COAT MEDIUM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "A02AD0401E",
                "materialDescription": "HYDROTACLINE (TALC) 1KG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000419",
                "materialDescription": "CD 5",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE209",
                "materialDescription": "TSH CS ELECSYS V3",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI037",
                "materialDescription": "SYRINGE 10ML + ADAPTER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN082",
                "materialDescription": "STERILE INOCULATION LOOP PLASTIC 10µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD016",
                "materialDescription": "SURGICAL BLADE NO 24",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BREA002",
                "materialDescription": "BREATHING CIRCUIT ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PARA002",
                "materialDescription": "PARAFILM M ROLL  50MMX75CM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH019",
                "materialDescription": "CENTRAL VENOUS CATHE TRIPLE LUMEN 5.5FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE112",
                "materialDescription": "FT4 G3 CS ELECSYS COBAS E 200",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED013",
                "materialDescription": "NERVE BLOCK NEEDLE 22G*50MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE003",
                "materialDescription": "AFP ELECSYS COBAS E 100 V1.1  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH083",
                "materialDescription": "ARCHITECT IA TRIGGER SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT016",
                "materialDescription": "SHORT SLEEVE WHITE COAT XXX LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN032",
                "materialDescription": "RPR(RAPID PLASMA REAGIN) LATEX 150TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO019",
                "materialDescription": "ICT MODULE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN117",
                "materialDescription": "LABORATORY GLYCEROL 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE200",
                "materialDescription": "TOXO IGG PC ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK028",
                "materialDescription": "FACE MASK WITH LOOP 2PLY",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3139",
                "materialDescription": "PRECICONTROL HBA1C PATH  4X1ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN017",
                "materialDescription": "DOUBLE J STENT 8*24 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN082",
                "materialDescription": "CEFOXITIN 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN433",
                "materialDescription": "BD PHOENIX NMIC/ID - 431",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PISS002",
                "materialDescription": "PISSETTE 250ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH079",
                "materialDescription": "ARCHITECT IA REACTION VESSELS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH330",
                "materialDescription": "ICT REFERENC SOLUTION CHECK VALVE(2/PKG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH095",
                "materialDescription": "B12 CONTROL KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE214",
                "materialDescription": "VITAMIN D TOTAL GEN 2 CALSET ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE169",
                "materialDescription": "PROLACTIN G2 ELECSYS COB E 100V2.1  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TIME001",
                "materialDescription": "COUNTER DOWN TIMER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1006",
                "materialDescription": "ALT 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN166",
                "materialDescription": "AZITHROMYCIN 5X50 DISCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI016",
                "materialDescription": "SYRINGE UU 10 ML + NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3084",
                "materialDescription": "REACTION CELL SETS 3",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH272",
                "materialDescription": "GENERAL CHEMISTRY MULTICONSTITUENT CALIB",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STOC003",
                "materialDescription": "STOCK CARDS WITH MOH LOGO",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN043",
                "materialDescription": "MICROSCOPE SLIDE COVER GLASS  50 X 24MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120NNNN015",
                "materialDescription": "HELICOBACTER PYLORI ANTIGN IN STOOL TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000491",
                "materialDescription": "AMY-P  200TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU041",
                "materialDescription": "BRAIDED POLYG 910 4-0 1/2CVD RB 20MM75CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN003",
                "materialDescription": "ASLO(ANTI-STREPTOLYSIN-O)LATEX 100TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN004",
                "materialDescription": "DOUBLE J STEN 5*26 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE039",
                "materialDescription": "CELL CHECK ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PAPE004",
                "materialDescription": "BARCOD LABEL(PRE-PRINT BLOOD DON.NUMBER)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN040",
                "materialDescription": "SALMONELLA SHIGELLA AGAR 500 G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000691",
                "materialDescription": "CREATININE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH478",
                "materialDescription": "TESTOSTERONE  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ETHA001",
                "materialDescription": "DENATURATED ETHANOL 95-96% 1L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1180",
                "materialDescription": "NACL 9% COBAS 111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH066",
                "materialDescription": "ARCHITECT CC MULTICHEM U",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR065",
                "materialDescription": "VERTELIFT-T CORP.CAGE 20 [32 44] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB4022",
                "materialDescription": "COBAS E411 ELECSY TESTOSTERON CALSET III",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400CERV004",
                "materialDescription": "TWISTY TLIF INSTRUMENT SET",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PIPE053",
                "materialDescription": "PIPETTE TIPS  0.1-10 µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV001",
                "materialDescription": "GYNECOLOGICAL GLOVES 7 POWDER FREE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3075",
                "materialDescription": "NAOH-D/BASIC WASH 2X1.8 L  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000021",
                "materialDescription": "ARC TRIG2 KIT 800T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1021",
                "materialDescription": "CK 200TESTS   INTRGRA C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN125",
                "materialDescription": "CASSETTE BIOPSY TISSUE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM499",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH047",
                "materialDescription": "FOLLEY CATHETER LATEX 2 WAYS CH 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3049",
                "materialDescription": "HEMOGLOBIN A1C GEN.3 (HBA1C)150TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH032",
                "materialDescription": "CONDOM CATHETER MALE 29 MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM011",
                "materialDescription": "STROMATOLYSER -WH  3X500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3085",
                "materialDescription": "REFERENCE ELECTRODE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110CDYN009",
                "materialDescription": "10ENZYMATIC CLEANER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN001",
                "materialDescription": "DOUBLE J STEN 5*20 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM002",
                "materialDescription": "CELLPACK 20L (SYSMEX)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN407",
                "materialDescription": "SKIMMED MILK WITHOUT SOLDIFY. AGENT PWD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE025",
                "materialDescription": "ELECSYS B12 CS GEN 3 KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1011",
                "materialDescription": "CA  GEN.2  400TESTS ",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130BIKI004",
                "materialDescription": "CONICAL TUBES 15ML RNASE &RNASE-FREE RAC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUPR006",
                "materialDescription": "SUPRAGLOTTIC AIRWAY-IGEL4.0-MEDIUM ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ENDO008",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 6.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB4027",
                "materialDescription": "PROBE WASH M ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH328",
                "materialDescription": "ICT CALIBRATOR (ARCHITECT CC)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATG007",
                "materialDescription": "CATGUT CHROMIC DEC 3.5 (2/0) PR 1/2C",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA020",
                "materialDescription": "CALCIUM CHLORIDE SOLUTION (10 X 15ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH082",
                "materialDescription": "ARCHITECT IA SEPTUMS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE160",
                "materialDescription": "PRECICONTROL UNIVERSAL ELECSYS V2 2X2X3M",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3127",
                "materialDescription": "HBA1C TQ GEN.3  150T  COBASC501/INT C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3101",
                "materialDescription": "UIBC100TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI042",
                "materialDescription": "SYRINGE UU 5 ML+NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH421",
                "materialDescription": "SPRAYER PUMP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM047",
                "materialDescription": "FLUOROCELL WDF 2X22ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH357",
                "materialDescription": "LIPID MULTICONSTITUENT CALIBRATOR (ARCH)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE188",
                "materialDescription": "T4 ELECSYS COBAS E 200 V2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200OXYG004",
                "materialDescription": "OXYGEN BIFLO NASAL NEONATE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA021",
                "materialDescription": "CI-TROL 1 (20 X 1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN019",
                "materialDescription": "CARTRIDGE XPERT MTB/RIF ULTRA PIECE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR068",
                "materialDescription": "VERTELIFT-T CORP.CAGE 24 [23 29] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400IMPL002",
                "materialDescription": "UPPER LIMB STERLIZATION SCREW BOX //",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200TAPE014",
                "materialDescription": "TAPE METER 20M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV017",
                "materialDescription": "POWDERED SURGICAL GLOVES 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400DENT070",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BRAC002",
                "materialDescription": "IDENTIFICATION BRACELET ADULTS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "130NNNN170",
                "materialDescription": "RIFT VALEY FEVER VIRUS RT-PCR KIT1.0 RNA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE094",
                "materialDescription": "ELECSYS TSH CALSET GEN.2  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN019",
                "materialDescription": "DIFF QUICK REAGENT KIT  3X500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE158",
                "materialDescription": "ELECSYS PRECICONTROL TUMOR MARKER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1027",
                "materialDescription": "CREATININ JAFFE 400T C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM046",
                "materialDescription": "SULFOLYSER SLS-210 1X 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH035",
                "materialDescription": "CONDOM CATHETER MALE 41 MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE199",
                "materialDescription": "COBAS E411 TOTAL PSA CALSET II",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA070",
                "materialDescription": "REACTION TUBE SU-40 (3000 PCS)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN007",
                "materialDescription": "BD BACTEC™ PLUS - AEROBIC/F MEDIUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE059",
                "materialDescription": "SAHLI’S PIPETTE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SEFE001",
                "materialDescription": "SEFEMOUNT MEDIUM 500 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED021",
                "materialDescription": "BONE MARROW BIOPSY NEEDLES 13G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV115",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB3077",
                "materialDescription": "PHOS2 250 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU066",
                "materialDescription": "COAT.POL(VICRYL)910 1 1/2C36-38MM75CM RC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001133",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ENDO009",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT053",
                "materialDescription": "HAND-PIECES LUBRICATING SPRAY",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BAND004",
                "materialDescription": "ELASTIC ADHESIVE BANDAGE 10CM X 4M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BOTT017",
                "materialDescription": "PLASTIC EMPTY BOTTLE 1L GRADUA W/CAP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PAPE014",
                "materialDescription": "ULTRASOUND PRINTER PAPER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BLAD012",
                "materialDescription": "BLADE SURGICAL NO. 20",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT024",
                "materialDescription": "TEMPORARY FILLING MATERIAL LIGHT CURED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3090",
                "materialDescription": "SMS 50ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001006",
                "materialDescription": "CITRIC ACID POWDER 2.5KG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB4024",
                "materialDescription": "CLEAN CELL ELECSYS COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE063",
                "materialDescription": "ELECSYS ANTI-MULLERIAN HORMONE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000144",
                "materialDescription": "BOTTLE PLASTIC - PEDS PLUS™/F 50/PK",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3014",
                "materialDescription": "ASTL 500 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH547",
                "materialDescription": "ARCHITECT  URIC ACID 2 KIT 640T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK023",
                "materialDescription": "LARYNGEAL MASK AIRWAY 3",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH060",
                "materialDescription": "FOLLEY CATHETER SILICONE 3 WAYS CH 24",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3004",
                "materialDescription": "ALB GEN.2  300 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO020",
                "materialDescription": "ENDOTRACHEAL TUBE 4.5MM UNCUFFED STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE002",
                "materialDescription": "ADAPTER SYS CLEAN FBL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH026",
                "materialDescription": "FOLEY CATHETER 2-WAY STERILE UU CH 24",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH550",
                "materialDescription": "ARCHITECT  ARK PHOS 2 KIT 1600T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA071",
                "materialDescription": "ELECTRODE NA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN003",
                "materialDescription": "DOUBLE J STENT 5*24CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM025",
                "materialDescription": "XN CHECK L2  3ML X8",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU060",
                "materialDescription": "SUTURE KIT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE024",
                "materialDescription": "ASSAY.TIP.ELECSYS2010/COBAS.E411.30X120P",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN027",
                "materialDescription": "SELENITE F BROTH 500 G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN078",
                "materialDescription": "NOVOBIOCIN 5µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3103",
                "materialDescription": "UV REPLACEMENT LAMP FOR 60 L TANK (VERSI",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI015",
                "materialDescription": "SYRINGE UU 2 ML + NEEDLE 23G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1071",
                "materialDescription": "TG GPO-PAP 200T",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1074",
                "materialDescription": "UREA 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1025",
                "materialDescription": "COBAS C111 CLEANER INTEGRA  1000 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO018",
                "materialDescription": "ENDOTRACHEAL TUBE2.5MMUNCUFFED STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FFP2003",
                "materialDescription": "FILTERING FACE-PIECE RESPIRAT FFP3D(N95)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SCRU006",
                "materialDescription": "PAIR NURS SCRUB-SHORT SLV V-NK SHIRT XXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ011",
                "materialDescription": "BANDAGE GAUZE 10 CM X 4.5 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500SCRE052",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200AMBU008",
                "materialDescription": "AMBU BAG RESUSCITATOR PREMATURE+MASK",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI005",
                "materialDescription": "SYRINGE LUER LOCK 3 PIECES 5ML + NEEDLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3174",
                "materialDescription": "CALCIUM COBAS INTEGRA 300 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH060",
                "materialDescription": "ARCHITECT CC ICT REFERENCE SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH325",
                "materialDescription": "HTSH CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3056",
                "materialDescription": "ISE DILUENT GEN.2 5X300ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN044",
                "materialDescription": "GRAM STAIN KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CANC034",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200COAT007",
                "materialDescription": "LONG SLIM / STRAIGHT FIT DOCTORS COAT L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR076",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 24 [23 29]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN067",
                "materialDescription": "BACITRACIN DISK 5µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COLO004",
                "materialDescription": "COLOSTOMY BAG PEDIATRIC",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115DAKO045",
                "materialDescription": "P57 KIP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR058",
                "materialDescription": "TWISTY TLIF PEEK CAGE 28X10X08",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500THOR072",
                "materialDescription": "VERTELIFT-T CORP.CAGE 24 [74 114] ANGLED",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CATH017",
                "materialDescription": "CENTRAL VENOUS CATHE. TRIPLE LUMEN 4.5FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR060",
                "materialDescription": "TWISTY TLIF PEEK CAGE 28X10X10",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BAGG001",
                "materialDescription": "GARBAGE BAG 100L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1072",
                "materialDescription": "TOTAL PROTEIN 400T  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE201",
                "materialDescription": "TOXO IGM ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000999",
                "materialDescription": "PEFLOXACIN 5µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN243",
                "materialDescription": "API 20E REAGENT 7 VIALS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH029",
                "materialDescription": "AMYLASE  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH063",
                "materialDescription": "ARCHITECT CC MULTICHEM S PLUS LV 1",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN180",
                "materialDescription": "VP 2+ VP 1",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200ENDO010",
                "materialDescription": "ENDOTRACHEAL TUBE CUFFED 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA071",
                "materialDescription": "STANDARD HUMAN PLASMA (10 X 1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN070",
                "materialDescription": "PENICILLIN 10µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FLAT003",
                "materialDescription": "FLAT STERILIZATION 25 CM X 200 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "115NNNN032",
                "materialDescription": "HEMATOXYLIN EOSIN STAIN 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CHES014",
                "materialDescription": "CHEST DRAINAGE + TROCAR 22FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB1017",
                "materialDescription": "CFAS PROTEINS 5X1ML  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1043",
                "materialDescription": "ISE CHLORID ELEKTR. SYSTEM  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI017",
                "materialDescription": "SYRINGE 20ML + NEEDLE 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3050",
                "materialDescription": "IGA GEN.2  150TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TRAC009",
                "materialDescription": "TRACHEOSTOMY TUBE   CUFFED 8",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3039",
                "materialDescription": "DAYLIFF 10 \"BLUE BODY\"\"\"",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TAPE002",
                "materialDescription": "PERFORATED ADHESIVE TAPE 18CMX5M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN056",
                "materialDescription": "ELISA HBC AB",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3160",
                "materialDescription": "DAYLIFF BLUE BODY (5µM)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1053",
                "materialDescription": "LAMP HALOGEN 12V/20W ASSY",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI036",
                "materialDescription": "SYRINGE UU 10 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE040",
                "materialDescription": "CK-MB CS ELECSYS V4",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE107",
                "materialDescription": "FREE PSA ELECSYS COBAS E 100 V2  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE034",
                "materialDescription": "ELECSYS CA 72-4 CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN225",
                "materialDescription": "XYLOSE LYSINE DEOXYCHOLATE (XLD)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CHES021",
                "materialDescription": "CHEST TUBE CH 30 WITH TROCAR  STERILE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA017",
                "materialDescription": "CA CLEAN I (50ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE023",
                "materialDescription": "ASSAY.CUP.ELECSYS2010/COBAS.E411.60X60PC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SCRU007",
                "materialDescription": "PAIR NURS SCRUB-SHOT SLV V-NK SHIRT XXXL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "400FORC005",
                "materialDescription": "TWEEZER (DISSECTING FORCEPS) 14CM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH178",
                "materialDescription": "CORTISOL  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB6002",
                "materialDescription": "ASSAY CUP ELECSYS 2010 *IM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH074",
                "materialDescription": "ARCHITECT IA MULTICHEM IA PLUS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110CDYN005",
                "materialDescription": "CD26PLS TRILVL QC (FULL PACK)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3165",
                "materialDescription": "INTEGRA URIC ACID GEN2 400 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM465",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH268",
                "materialDescription": "FSH  ARCHITECT IA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3048",
                "materialDescription": "HDL-C GEN.4  350TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK026",
                "materialDescription": "SURGICAL MASK 3 PLY DISPOSABLE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE221",
                "materialDescription": "COBAS THC/200  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN240",
                "materialDescription": "HEMOLYSIS TUBE 4ML POLYETYLENE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH034",
                "materialDescription": "CONDOM CATHETER MALE 36 MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB6004",
                "materialDescription": "CLEANCELL M 2X2L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CHES012",
                "materialDescription": "CHEST DRAINAGE + TROCAR 20FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH078",
                "materialDescription": "ARCHITECT IA PROBE CONDITIONING SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PIPE004",
                "materialDescription": "MICROPIPETTES 5-50UL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STOC001",
                "materialDescription": "STOCK CARD A4(GLOSSY PAPER 250G)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GLOV008",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDERED 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN009",
                "materialDescription": "GIEMSA STAIN 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ010",
                "materialDescription": "BANDAGE GAUZE 7.5 CM X 4.5 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FLOW002",
                "materialDescription": "FLOWABLE COMPOSITE (A1 A2 A3)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE204",
                "materialDescription": "TROPONIN PC ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE043",
                "materialDescription": "CLEANCELL ELECSYS COBAS E 6X380ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000700",
                "materialDescription": "HBA1C",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3136",
                "materialDescription": "PRECICONTROL CLINCH MULTI 1  20X5ML C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN079",
                "materialDescription": "TRIMETHPRM /SULFAMTHXZL DISC1.25/23.75µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TRAC005",
                "materialDescription": "TRACHEOSTOMY TUBE   CUFFED 6",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200COVE011",
                "materialDescription": "HOSPITAL BEDCOVER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN209",
                "materialDescription": "LINEZOLID DISC OF 30µG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000680",
                "materialDescription": "ASLO",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH065",
                "materialDescription": "ARCHITECT CC MULTICHEM S PLUS LV 3",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND008",
                "materialDescription": "PLASTER OF PARIS BANDAGE 15CM X 2.7M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PIPE017",
                "materialDescription": "PIPETTE TIPS 1000UL BLUE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE213",
                "materialDescription": "VITAMIN B12 G2 ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN008",
                "materialDescription": "DOUBLE J STENT 6*24 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN014",
                "materialDescription": "BLOOD GROUPING SERA ABD 4X10ML KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH552",
                "materialDescription": "ARCHITECT  AST 2 KIT / 3960 TESTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MESH002",
                "materialDescription": "KNITTED NON ABSO PROPYLEN MESH 15CMX15CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ETHA002",
                "materialDescription": "DENATURATED ETHANOL 95-96% 5L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3064",
                "materialDescription": "LIPC LIQUID 200 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH076",
                "materialDescription": "ARCHITECT IA PRE-TRIGGER SOLUTION",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN316",
                "materialDescription": "APIWEB SOFTWARE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH057",
                "materialDescription": "ARCHITECT CC DETERGENT A",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT035",
                "materialDescription": "MIXING SPATULA",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MICR004",
                "materialDescription": "SUP-FROSTD MICROS.SLD(75-76)X(25-26)X1MM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE205",
                "materialDescription": "TROPONIN T HS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM495",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BOTT020",
                "materialDescription": "PLASTIC DROPPER BOTTLE 10 ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100ARCH260",
                "materialDescription": "FREE T4 CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SCRU008",
                "materialDescription": "PAIR NURS SCRUB-SHOT SLV V-NK SHIRT 4X L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE165",
                "materialDescription": "PROCELL ELECSYS COBAS E 6X380ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200GAUZ026",
                "materialDescription": "GAUZE ROLL 87.39MX91CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUTU009",
                "materialDescription": "NON.ABS.MONO.POL. 1 3/8 CIR RC 38MM 75CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SYRI018",
                "materialDescription": "STERILE SYRINGE 20ML",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM010",
                "materialDescription": "STROMATOLYSER-4DS 3X 42 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BLAD004",
                "materialDescription": "BIO.PUNCH.6MM.DM.CYL.ST.LESS.STL.BLD.7MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3086",
                "materialDescription": "RFII 100TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE060",
                "materialDescription": "COBAS E411 ELECSYS AFP CALSET II",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3159",
                "materialDescription": "DAYLIFF FOR 1M",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN008",
                "materialDescription": "POLYCLONAL ANTI HUMAN GLOBULIN 10ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV112",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH061",
                "materialDescription": "ARCHITECT CC ICT SAMPLE DILUENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN026",
                "materialDescription": "FORMALIN (37-40% FORMALDEHYDE) 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3040",
                "materialDescription": "D-DIMER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000146",
                "materialDescription": "DISC S AUREUS 25923 25 EACH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA026",
                "materialDescription": "CI-TROL 3 E (10 X 1ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN096",
                "materialDescription": "PCR TUBE WITH CAP 0.2ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN226",
                "materialDescription": "HEMOGLOBIN BOVIN FREEZE-DRIED 400G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK014",
                "materialDescription": "RESUSCITATION FACE MASK 5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN161",
                "materialDescription": "AMOXICILLIN DISC  25MCG 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CHES016",
                "materialDescription": "CHEST DRAINAGE + TROCAR 24FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN090",
                "materialDescription": "FOSPHOMYCIN 50 µG",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM501",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ALCO002",
                "materialDescription": "HYDRO-ALCOHOLIC SOLUTION 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN439",
                "materialDescription": "API MINERAL OIL 125 ML (PARAFFIN OIL)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN428",
                "materialDescription": "SODIUM HYDROXIDE SOL 2.5 L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM018",
                "materialDescription": "SULFOLYSER SLS-210A 3 X 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STEN002",
                "materialDescription": "DOUBLE J STENT 5*22 CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200RECO001",
                "materialDescription": "RECONDITIONING CUP 100G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120COBE111",
                "materialDescription": "COBAS E411 FT4 II",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3032",
                "materialDescription": "CO2-L GEN.2 250 TEST  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000543",
                "materialDescription": "TRIGL  250TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3109",
                "materialDescription": "CA  GEN.2  300TESTS  COBAS C INTEGRA 311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE064",
                "materialDescription": "ELECSYS ANTI-MULLERIAN HORMONE CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STOC002",
                "materialDescription": "STOCK CARDS WITH RMS LOGO",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN008",
                "materialDescription": "GASTRIC/FECAL OCCULT BLD RAP TEST 50TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE057",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH518",
                "materialDescription": "URIC ACID  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN461",
                "materialDescription": "DISTRIBUTOR OF ANTIBIOTIC DISCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV065",
                "materialDescription": "TRIMI CERVICAL ANTR.PLATE SCREW L 12 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200COLO003",
                "materialDescription": "COLOSTOMY BAG ADULT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000714",
                "materialDescription": "TOTAL BILIRUBINE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED025",
                "materialDescription": "HYPODERMIC NEEDLE UU 19G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN051",
                "materialDescription": "DUOLYS 96 TEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200STER002",
                "materialDescription": "STERANIOS 2% 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM504",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN503",
                "materialDescription": "GXBCR ABL-10 KIT ALB ULTRA CE -IVD",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3099",
                "materialDescription": "TRIGL 250 TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE079",
                "materialDescription": "ELECSYS FT4 CALSET  C411",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500SCRE063",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT004",
                "materialDescription": "DIAMOND BURS KIT HIGH SPEED(INVER.CORNE)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU061",
                "materialDescription": "COATED POLYGLACTIN 910 BRAIDED SIZE 4/0 ",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GOWN017",
                "materialDescription": "DISPOSABLE SURGICAL GOWN  L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT007",
                "materialDescription": "SUCTION TUBE CH 10",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200PISS001",
                "materialDescription": "PISSETTE 500ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH252",
                "materialDescription": "FOLATE CONTROL KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TEST002",
                "materialDescription": "GLUCOSE TEST STRIPS CODEFREE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYSM020",
                "materialDescription": "CELL-PACK DFL (XN2000) PACK (1.5LX)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH482",
                "materialDescription": "THERMOMETER  EXTERNAL (I SYSTEM)",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GLOV031",
                "materialDescription": "NITRILE EXAMINATION GLOVES M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "120NNNN061",
                "materialDescription": "HBSAG QUALIT II CONFIR  ALINITY I 2X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH033",
                "materialDescription": "CONDOM CATHETER MALE 30 MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN501",
                "materialDescription": "TISSUE CLEAR XYLENE SUBSTRATE  1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000480",
                "materialDescription": "SKIMMED MILK POWDER FOR MICROBIOLOGY500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3081",
                "materialDescription": "PRECISET RF 5X1ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MASK005",
                "materialDescription": "LARYNGEAL MASK 5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3017",
                "materialDescription": "BROXO 6-15 VACUUM SALT (1KG)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200CATH070",
                "materialDescription": "SHORT IV CATHETER UU 16G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DENT038",
                "materialDescription": "COTTON ROLLS ABSORBENT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR078",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 24 [38 54]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200ARCH001",
                "materialDescription": "ARCH BAR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BAND020",
                "materialDescription": "ORTHOPEDIC BANDAGE 20CMX2.7M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001132",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200DENT047",
                "materialDescription": "PAPER POINTS 15-40",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN318",
                "materialDescription": "SPATULA WITH 1 5/8\"L FLAT SQUARED END\"\"\"",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA037",
                "materialDescription": "GAMMA GT R1 2X32 R2 2X8 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU002",
                "materialDescription": "VACUTAINER TUBES K3EDTA 13X75MM 4ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3088",
                "materialDescription": "SAMPLE CLEANER R2  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV064",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 80 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110SYSM024",
                "materialDescription": "XN CHECK L1  3ML X8",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DENT001",
                "materialDescription": "PLASTIC FILLING INSTRUMENTS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SYRI002",
                "materialDescription": "SYRINGE LUER 3 PIECES 2ML + NEEDLE 23G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN005",
                "materialDescription": "ACETONE HPLC GRADE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200COAT015",
                "materialDescription": "SHORT SLEEVE WHITE COAT XX LARGE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3037",
                "materialDescription": "CREAJ GEN.2  700TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH056",
                "materialDescription": "ARCHITECT CC C8000 CUSTOMER MAINTENANCE",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE030",
                "materialDescription": "ELECSYS CA 15-3 II CALSET",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN094",
                "materialDescription": "RECTANGULAR CASSETTE SPONGES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN022",
                "materialDescription": "API 20 E SUSPENSION MEDIUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH064",
                "materialDescription": "ARCHITECT CC MULTICHEM S PLUS LV 2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1058",
                "materialDescription": "MICRO CUVETTE SEGMENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN055",
                "materialDescription": "CEFEPIM 30µG 5X50 DISC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU048",
                "materialDescription": "POLYGLA. 910 SIZE 2/0 CRC (31-37)MM/75CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUPR002",
                "materialDescription": "SUPRAGLOTTIC AIRWAY-IGEL 1.5-INFANT",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500CERV076",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "110SYSM029",
                "materialDescription": "LYSERCELL WDF 2L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200NEED007",
                "materialDescription": "HYPODERMIC NEEDLE UU 21G",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110CDYN001",
                "materialDescription": "CDS/R/4K DILUENT/SHEATH  20L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB1033",
                "materialDescription": "GGT HICO 200T C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV078",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN170",
                "materialDescription": "IMIPINEM 5µG DISC 5X50",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500CERV061",
                "materialDescription": "TRIMI CERVICAL ANTERIOR PLATE 50 MM",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400STER001",
                "materialDescription": "FLAT STERILIZATION REEL 20 CM X 200 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CHES020",
                "materialDescription": "CHEST DRAINAGE + TROCAR 32FR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3045",
                "materialDescription": "GLUC HK GEN.3  800TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PREG001",
                "materialDescription": "PREGNANCY TEST",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500THOR074",
                "materialDescription": "VERTELIFT-T CORPECTOMY CAGE 20 [42 58]",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ARCH127",
                "materialDescription": "CALCIUM  ARCHITECT CC",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000420",
                "materialDescription": "CD 7",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000694",
                "materialDescription": "CRP",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TURN001",
                "materialDescription": "MEDICAL RUBBER TURNIQUET 40CM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "135NNNN091",
                "materialDescription": "STERILE INOCULATION LOOPS 1µL",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM486",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM483",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM491",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM476",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM474",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM484",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM469",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM492",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM487",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM470",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM480",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001123",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200MCSK001",
                "materialDescription": "MALE CIRCUMCISION KIT STERILE SINGLE USE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN409",
                "materialDescription": "HAEMOPHILUS INFLUENZAE TYPE B 1ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN141",
                "materialDescription": "SALMONELLA VI ANTISERUM",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001004",
                "materialDescription": "SALMONELLA D ANTISERA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200TIPS018",
                "materialDescription": "TIP MICROPIPETTE 10 - 100 µL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100GANA081",
                "materialDescription": "GLOBAL ANALYZER 720 LAMP ASSEMBLY 6V/20W",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN023",
                "materialDescription": "DENATURETED ETHANOL 100%",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "135NNNN056",
                "materialDescription": "METHANOL 96% 1L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110NNNN041",
                "materialDescription": "ABX DILUENT  20L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400WOUN001",
                "materialDescription": "WOUND SUTURING KIT",
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200INFU001",
                "materialDescription": "INFUSION SETS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "SPECP00096",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "400FORC070",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN418",
                "materialDescription": "STREPTOCOCCUS LANCEFIELD GROUPING KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200BOTT018",
                "materialDescription": "PLASTIC EMPTY BOTTLE 2L GRADUA W/CAP",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001010",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000989",
                "materialDescription": "BANDANGE CREPE 20 CM X 4 M",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "125NNNN038",
                "materialDescription": "BRAIN HEART INFUSION BROTH 500G",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "J01FA1002E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "130NNNN143",
                "materialDescription": "MAXPREP REAGENT RESERVOIR  60ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000334",
                "materialDescription": "VITEK 2 AST-GP75 TEST KIT ANTIBIOT.SCPT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN429",
                "materialDescription": "DISH STAINING GLASS FOR 20 SLIDES+R+C",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000333",
                "materialDescription": "VITEK 2 AST-GN84 TEST KIT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "130ABBO007",
                "materialDescription": "96 DEEP WELL PLATES",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ARCH353",
                "materialDescription": "LH CALIBRATOR KIT (ARCHITECT IA)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "SPECP00095",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200ENDO022",
                "materialDescription": "ENDOTRACHEAL TUBE 4.5MM CUFFED",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200NEED042",
                "materialDescription": "SPINAL NEEDLE UU 22G 90MM",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200ALCO005",
                "materialDescription": "ALCOHOL 50% 1L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001011",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0000875",
                "materialDescription": "BRAID POLYGL 910 ROUND 4-0 (KAREMAX)",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200THOR002",
                "materialDescription": "THORAX DRAINAGE TUBE+TROCAR STERILE 30FG",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200BIOP001",
                "materialDescription": "BIOPSY SPECIMEN CONTAINER",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001156",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "",
                "materialDescription": "CMHS",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "CASS",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "BAG",
                "materialType": null
            },
            {
                "npcCode": "",
                "materialDescription": "CROSS",
                "materialType": null
            },
            {
                "npcCode": "400ACCD004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200PAPE011",
                "materialDescription": "THERMAL PRINTER PAPER  HUMALYZER 3500",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000528",
                "materialDescription": "ISETROL CONTROL 3X10X1ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000538",
                "materialDescription": "SODIUM ELECTRODE CONDITIONER (125 ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100HUMP007",
                "materialDescription": "URINE DILUENT",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "P03AX0106T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500HIPR062",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR063",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR064",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ANCH002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ANCH003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM529",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM530",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM531",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM532",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM534",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM536",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM537",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM538",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM539",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM540",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500PTRC001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500MERS001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400FIXS001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN506",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN533",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "125NNNN532",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FEED011",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "N01BA0502T",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000150",
                "materialDescription": "DROPPER LACTOPHENOL COTTON BLUE STAIN",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001161",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000232",
                "materialDescription": "MANNITOL SALT AGAR 500 GR",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "N02BE5109E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "110SYSM028",
                "materialDescription": "XN CAL 3X3ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200VACU015",
                "materialDescription": "VACUTAINER BD  HOLDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3029",
                "materialDescription": "CHOL2  400 TESTS  C111",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001071",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400DENT075",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM510",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CLAM006",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CLAM007",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400CLAM010",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV118",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CERV119",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM517",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM518",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM520",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM521",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM522",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM524",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM525",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM526",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM541",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM543",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM544",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "125NNNN406",
                "materialDescription": "SABOURAUD DEXTROSE AGAR POWDER",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000483",
                "materialDescription": "WHITE HISTO CASSET/ACETAL RESIN 500 PCS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB3002",
                "materialDescription": "D-DIMER CALIBRATOR 6X0.5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB186",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB196",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB199",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB200",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB204",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB217",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB221",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB223",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SNIB277",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM515",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC026",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC029",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC190",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC192",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500CANC194",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM545",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM546",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100COB4020",
                "materialDescription": "ELECSYS T4 GEN2",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE155",
                "materialDescription": "PRECICONTROL MC ELECSYS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "SPECP00097",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "200FLOW005",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001208",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110SYCA079",
                "materialDescription": "VON WILLEBRAND ANTIGEN (KIT)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001210",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200MASK037",
                "materialDescription": "SURGICAL MASK WITH FACE SHIELD",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200FKIT001",
                "materialDescription": "FIRST AIDS KITS",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DRAP002",
                "materialDescription": "STERILE SURGICAL DRAPE/THEATRE CLOTH",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "115NNNN160",
                "materialDescription": "NEEDLE 23G  1PCE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "L01AA0102P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "R05CB0502H",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0000746",
                "materialDescription": "CIMETIDINE 200 MG TABLET BP(RECIM-200)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "N06AX0502E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500LUMB036",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "N01AX1006P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0001057",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400RECT001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001047",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001058",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001056",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001045",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001054",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001041",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001060",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001055",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500HIPR069",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120NNNN006",
                "materialDescription": "CRYPTOCOCCAL ANTIGEN LATEX FLOWTEST",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM507",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200COLL006",
                "materialDescription": "COLLAR  CERVICAL SOFT WITH SUPPORT M(ADJ",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM508",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CORS003",
                "materialDescription": "LUMBO SACRAL BELT L",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "500ULIM506",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200CORS004",
                "materialDescription": "LUMBO SACRAL BELT XL",
                "materialType": null
            },
            {
                "npcCode": "500SCRE068",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200GLOV024",
                "materialDescription": "PROT.GLOVE H.DUTY NITR.GREEN CATIIIPAIR7",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200LLIN004",
                "materialDescription": "L.L.INS.TR.NET1350X75X250CMCONICAL.WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001182",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001180",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE147",
                "materialDescription": "ELECSYS 411 PCT BRAHMS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001168",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "400POWS002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD011",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD003",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400EFIX002",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACCD008",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400BLAD004",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400ACSF001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001277",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001278",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "120COBE106",
                "materialDescription": "ELECSYS FREE HCGBETA CS  COBAS E",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE096",
                "materialDescription": "ELECSYS(R) VITAMIN D TOTAL CALSET  4X1 M",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "120COBE006",
                "materialDescription": "ANTI-CCP ELECSYS COBAS E 100",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100COB6023",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0001276",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500ULIM562",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM563",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM564",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM565",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM567",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "TBD0001212",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM571",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01CA0101P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "500ULIM574",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM575",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM577",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM578",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM579",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM580",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500ULIM581",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200IRRI006",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200SUCT021",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001203",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "400NEUR001",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "100ASEP001",
                "materialDescription": "ASEPTANIOS AD 5L",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200LUMB001",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001193",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100ANIO002",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM038",
                "materialDescription": "XN-L CHECK L1  3MLX6",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYSM039",
                "materialDescription": "XN-L CHECK L2  3MLX6",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000747",
                "materialDescription": "SULPHAME/TRIM/BIOTRIM 400MG/80MG TABS",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200FILT012",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500HIPR067",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "L01CB0101P",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "TBD0001188",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "L02BB0301E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "110SYCA075",
                "materialDescription": "THROMBIN (100 NIH) (10 X 5ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA031",
                "materialDescription": "CREATININE R1 2X25 R2 2X25 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA059",
                "materialDescription": "UREA R1 2X32 R2 2X8 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA067",
                "materialDescription": "IPO CLEANING - K240 / 2 X 250 ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "100GANA065",
                "materialDescription": "EXATROL P 10X5ML",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200DIAL024",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "TBD0001187",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "TBD0000544",
                "materialDescription": "UIBC  100TESTS  COBAS C  INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "J02AC0201E",
                "materialDescription": null,
                "materialType": "ZMED"
            },
            {
                "npcCode": "100COB3035",
                "materialDescription": "CRP HS (300T) LX COBAS C311 INTEGRA",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "500THOR088",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500THOR085",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "500THOR086",
                "materialDescription": null,
                "materialType": "ZMEQ"
            },
            {
                "npcCode": "200BWAX001",
                "materialDescription": "BONE WAX",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "100COB3181",
                "materialDescription": "ROCHE COBAS C311 REAGENT PROBE(NEEDLE)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200PAD0015",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200CATH135",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "110NNNN071",
                "materialDescription": null,
                "materialType": "ZLAB"
            },
            {
                "npcCode": "110SYCA005",
                "materialDescription": "ACTIN FS (10 X 2ML)",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "200SUTU076",
                "materialDescription": null,
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200MICR010",
                "materialDescription": null,
                "materialType": null
            },
            {
                "npcCode": "100COB3043",
                "materialDescription": "ETOH GEN.2 100TESTS  C311",
                "materialType": "ZLAB"
            },
            {
                "npcCode": "L01BA0105P",
                "materialDescription": null,
                "materialType": "ZMED"
            }
        ]
    },
    {
        "program": "CB",
        "items": [
            {
                "npcCode": "P01BE0301P",
                "materialDescription": "ARTESUNATE 60 MG POWDER INJ WITH SOLVENT",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0101E",
                "materialDescription": "ARTEMET/LUMEFANT 20/120MG TAB(6X1)(DISP)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0102E",
                "materialDescription": "ARTEMET/LUMEFANT 20/120MG TAB(6X2)(DISP)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0103E",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TAB (6X3)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "P01BF0104E",
                "materialDescription": "ARTEMETHER/LUMEFANTHR 20/120MG TABL(6X4)",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01FA0103E",
                "materialDescription": "ERYTHROMYCIN 250MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M01AE0103E",
                "materialDescription": "IBUPROFEN 400MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "C03AA0301E",
                "materialDescription": "HYDROCHLOROTHIAZIDE 25MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10AE0101P",
                "materialDescription": "INSULIN HUM 100UI/ML INJ. LONG-ACTING",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10AB0101P",
                "materialDescription": "INSULIN HUMAN 100UI/ML INJ. FAST-ACTING",
                "materialType": "ZMED"
            },
            {
                "npcCode": "A10BA0201E",
                "materialDescription": "METFORMIN 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "N02BE0102E",
                "materialDescription": "PARACETAMOL 500MG TABLET",
                "materialType": "ZMED"
            },
            {
                "npcCode": "R03AC0201H",
                "materialDescription": "SALBUTAMOL 100MCG/DOSE SPRAY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "B05CB0101P",
                "materialDescription": "SODIUM CHLORIDE 0.9% ISOTONIC SLN 500ML",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200SODI001",
                "materialDescription": "SODIUM CHLORIDE SOLUTION 0.9%",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200DIAL006",
                "materialDescription": "DIALYSIS KIT DIALYSER 15H",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200DIAL007",
                "materialDescription": "DIALYSIS KIT DIALYSER 17H",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "J01CA0405E",
                "materialDescription": "AMOXICILLIN 250MG CAPSULE",
                "materialType": "ZMED"
            },
            {
                "npcCode": "M01AB0501R",
                "materialDescription": "DICLOFENAC 100MG SUPPOSITORY",
                "materialType": "ZMED"
            },
            {
                "npcCode": "J01EE0103E",
                "materialDescription": "SULFAMETHOX/TRIMETH(COTRIMOX)400/80MGTAB",
                "materialType": "ZMED"
            },
            {
                "npcCode": "200LLIN004",
                "materialDescription": "L.L.INS.TR.NET1350X75X250CMCONICAL.WHITE",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GLOV008",
                "materialDescription": "LATEX EXAMINATION GLOVES POWDERED 7.5",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200LLIN003",
                "materialDescription": "LONG LAST.INS.TR.NET1250X65X250CMCONICAL",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ006",
                "materialDescription": "GAUZE ROLL 90MX91CM  20THREADS PER SQUAR",
                "materialType": "ZMCO"
            },
            {
                "npcCode": "200GAUZ026",
                "materialDescription": "GAUZE ROLL 87.39MX91CM",
                "materialType": "ZMCO"
            }
        ]
    }
]';

// Decode JSON
$data = json_decode($json, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    die('JSON decode error: ' . json_last_error_msg());
}

// Get database connection
global $dbh;
$pdo = $dbh;

// Create table if not exists
$sql = "CREATE TABLE IF NOT EXISTS rms_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    npc_code VARCHAR(20) NOT NULL,
    program VARCHAR(10) NOT NULL,
    material_description TEXT NOT NULL,
    material_type VARCHAR(10) NOT NULL,
    UNIQUE KEY unique_npc_code (npc_code)
)";
$pdo->exec($sql);

// Prepare insert statement
$stmt = $pdo->prepare("INSERT INTO rms_products (npc_code, program, material_description, material_type) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE program = VALUES(program), material_description = VALUES(material_description), material_type = VALUES(material_type)");

// Loop through programs and items
foreach ($data as $progData) {
    $program = $progData['program'];
    foreach ($progData['items'] as $item) {
        $stmt->execute([$item['npcCode'], $program, $item['materialDescription'], $item['materialType']]);
    }
}

echo "Data inserted successfully.";
?>