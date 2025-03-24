{
  "status": "ok",
  "data": {
    "documentType": "NID",
    "documentNumber": "1196580000582096",
    "issueNumber": "1",
    "dateOfIssue": "08/04/2008",
    "dateOfExpiry": "08/04/2107",
    "placeOfIssue": "Kimisagara / Nyarugenge",
    "applicationNumber": "02352000",
    "nin": "",
    "nid": "1196580000582096",
    "upi": "240119-0022-9402",
    "surName": "NZEYIMANA",
    "postNames": "Jean",
    "fatherName": "Semana Marc",
    "motherName": "Mukamudenge Bernadette",
    "sex": "MALE",
    "dateOfBirth": "25/09/1965",
    "placeOfBirth": "Huye",
    "countryOfBirth": "RW",
    "birthCountry": "Rwanda",
    "villageId": "0101040316",
    "domicileCountry": "Rwanda",
    "domicileDistrict": "Nyarugenge",
    "domicileProvince": "Umujyi wa Kigali",
    "domicileSector": "Kimisagara",
    "domicileCell": "Kimisagara",
    "domicileVillage": "Nyabugogo",
    "civilStatus": "M",
    "maritalStatus": "MARRIED",
    "spouse": "MUKAMPUNGA Epiphanie",
    "photo": "/users/NID_1196580000582096.jpg",
    "citizenStatus": "0",
    "nationality": "RW",
    "applicantType": "1",
    "fosaid": "SITE"
  }
}



{
  "resourceType": "Bundle",
  "id": "68a3e33d-7182-44a9-848c-68a483c96c98",
  "meta": {
    "lastUpdated": "2025-03-18T09:29:41.386+00:00"
  },
  "type": "searchset",
  "total": 1,
  "link": [
    {
      "relation": "self",
      "url": "http://rhies-client-registry-service/clientregistry/Patient?identifier=240119-0022-9402"
    }
  ],
  "entry": [
    {
      "fullUrl": "http://rhies-client-registry-service/clientregistry/Patient/240119-0022-9402",
      "resource": {
        "resourceType": "Patient",
        "id": "240119-0022-9402",
        "meta": {
          "versionId": "1"
        },
        "extension": [
          {
            "url": "http://hl7.org/fhir/StructureDefinition/patient-nationality",
            "valueCodeableConcept": {
              "coding": [
                {
                  "system": "NATIONALITY",
                  "code": "RW"
                },
                {
                  "system": "EDUCATIONAL_LEVEL"
                },
                {
                  "system": "PROFESSION"
                },
                {
                  "system": "RELIGION"
                },
                {
                  "system": "FACILITY",
                  "code": "kibagabaga DH"
                },
                {
                  "system": "REGISTERED_ON",
                  "code": "2024-01-19"
                }
              ]
            }
          }
        ],
        "identifier": [
          {
            "system": "NID",
            "value": "1196580000582096"
          },
          {
            "system": "UPI",
            "value": "240119-0022-9402"
          },
          {
            "system": "NIN"
          },
          {
            "system": "NID_APPLICATION_NUMBER",
            "value": "02352000"
          },
          {
            "system": "PASSPORT"
          }
        ],
        "name": [
          {
            "family": "NZEYIMANA",
            "given": [
              "Jean"
            ]
          }
        ],
        "telecom": [
          {
            "system": "phone",
            "value": "+250788594159",
            "use": "mobile"
          }
        ],
        "gender": "male",
        "birthDate": "1965-09-25",
        "deceasedBoolean": false,
        "address": [
          {
            "type": "physical",
            "line": [
              "Kimisagara|Kimisagara|postal"
            ],
            "city": "Nyabugogo",
            "district": "Nyarugenge",
            "state": "Umujyi wa Kigali",
            "country": "Rwanda"
          },
          {
            "type": "physical",
            "line": [
              "Jabana|Kabuye|RESIDENTIAL"
            ],
            "city": "Buliza",
            "district": "Gasabo",
            "state": "Kigali Province",
            "country": "Rwanda"
          }
        ],
        "maritalStatus": {
          "coding": [
            {
              "system": "http://terminology.hl7.org/CodeSystem/v3-MaritalStatus",
              "code": "MARRIED",
              "display": "MARRIED"
            }
          ]
        },
        "contact": [
          {
            "name": {
              "family": "FATHER NAME",
              "given": [
                "Semana Marc"
              ]
            },
            "gender": "male"
          },
          {
            "name": {
              "family": "MOTHER NAME",
              "given": [
                "Mukamudenge Bernadette"
              ]
            },
            "gender": "female"
          },
          {
            "name": {
              "family": "SPOUSE NAME"
            },
            "gender": "male"
          }
        ]
      }
    }
  ]
}