<?php

class Observation
{
    private $resourceType;
    private $id;
    private $text;
    private $contained;
    private $status;
    private $category;
    private $code;
    private $subject;
    private $encounter;
    private $effectiveDateTime;
    private $issued;
    private $valueCodeableConcept;

    // Getters and Setters

    public function setResourceType($resourceType) { $this->resourceType = $resourceType; }
    public function getResourceType() { return $this->resourceType; }

    public function setId($id) { $this->id = $id; }
    public function getId() { return $this->id; }

    public function setText($text) { $this->text = $text; }
    public function getText() { return $this->text; }

    public function setContained($contained) { $this->contained = $contained; }
    public function getContained() { return $this->contained; }

    public function setStatus($status) { $this->status = $status; }
    public function getStatus() { return $this->status; }

    public function setCategory($category) { $this->category = $category; }
    public function getCategory() { return $this->category; }

    public function setCode($code) { $this->code = $code; }
    public function getCode() { return $this->code; }

    public function setSubject($subject) { $this->subject = $subject; }
    public function getSubject() { return $this->subject; }

    public function setEncounter($encounter) { $this->encounter = $encounter; }
    public function getEncounter() { return $this->encounter; }

    public function setEffectiveDateTime($effectiveDateTime) { $this->effectiveDateTime = $effectiveDateTime; }
    public function getEffectiveDateTime() { return $this->effectiveDateTime; }

    public function setIssued($issued) { $this->issued = $issued; }
    public function getIssued() { return $this->issued; }

    public function setValueCodeableConcept($valueCodeableConcept) { $this->valueCodeableConcept = $valueCodeableConcept; }
    public function getValueCodeableConcept() { return $this->valueCodeableConcept; }

    public function toJson()
    {
        $data = get_object_vars($this);

        // Remove unset (null) fields
        return json_encode(array_filter($data), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
