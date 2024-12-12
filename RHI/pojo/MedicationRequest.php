<?php

class MedicationRequest
{
    private $resourceType;
    private $id;
    private $text;
    private $status;
    private $intent;
    private $priority;
    private $medicationReference;
    private $subject;
    private $encounter;
    private $authoredOn;
    private $requester;
    private $reasonCode;
    private $dosageInstruction;

    // Getters and Setters
    public function setResourceType($resourceType) { $this->resourceType = $resourceType; }
    public function getResourceType() { return $this->resourceType; }

    public function setId($id) { $this->id = $id; }
    public function getId() { return $this->id; }

    public function setText($text) { $this->text = $text; }
    public function getText() { return $this->text; }

    public function setStatus($status) { $this->status = $status; }
    public function getStatus() { return $this->status; }

    public function setIntent($intent) { $this->intent = $intent; }
    public function getIntent() { return $this->intent; }

    public function setPriority($priority) { $this->priority = $priority; }
    public function getPriority() { return $this->priority; }

    public function setMedicationReference($medicationReference) { $this->medicationReference = $medicationReference; }
    public function getMedicationReference() { return $this->medicationReference; }

    public function setSubject($subject) { $this->subject = $subject; }
    public function getSubject() { return $this->subject; }

    public function setEncounter($encounter) { $this->encounter = $encounter; }
    public function getEncounter() { return $this->encounter; }

    public function setAuthoredOn($authoredOn) { $this->authoredOn = $authoredOn; }
    public function getAuthoredOn() { return $this->authoredOn; }

    public function setRequester($requester) { $this->requester = $requester; }
    public function getRequester() { return $this->requester; }

    public function setReasonCode($reasonCode) { $this->reasonCode = $reasonCode; }
    public function getReasonCode() { return $this->reasonCode; }

    public function setDosageInstruction($dosageInstruction) { $this->dosageInstruction = $dosageInstruction; }
    public function getDosageInstruction() { return $this->dosageInstruction; }

    public function toJson()
    {
        return json_encode(get_object_vars($this), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
