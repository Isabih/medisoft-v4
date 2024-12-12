<?php

class ServiceRequest
{
    private $resourceType;
    private $id;
    private $text;
    private $status;
    private $intent;
    private $code;
    private $subject;
    private $encounter;
    private $occurrencePeriod;
    private $requester;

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

    public function setCode($code) { $this->code = $code; }
    public function getCode() { return $this->code; }

    public function setSubject($subject) { $this->subject = $subject; }
    public function getSubject() { return $this->subject; }

    public function setEncounter($encounter) { $this->encounter = $encounter; }
    public function getEncounter() { return $this->encounter; }

    public function setOccurrencePeriod($occurrencePeriod) { $this->occurrencePeriod = $occurrencePeriod; }
    public function getOccurrencePeriod() { return $this->occurrencePeriod; }

    public function setRequester($requester) { $this->requester = $requester; }
    public function getRequester() { return $this->requester; }

    public function toJson()
    {
        return json_encode([
            "resourceType" => $this->resourceType,
            "id" => $this->id,
            "text" => $this->text,
            "status" => $this->status,
            "intent" => $this->intent,
            "code" => $this->code,
            "subject" => $this->subject,
            "encounter" => $this->encounter,
            "occurrencePeriod" => $this->occurrencePeriod,
            "requester" => $this->requester
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
