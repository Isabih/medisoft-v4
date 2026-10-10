<?php

class Encounter
{
    private $resourceType;
    private $id;
    private $meta;
    private $text;
    private $contained;
    private $status;
    private $class;
    private $type;
    private $subject;
    private $participant;
    private $period;
    private $location;

    public function setResourceType($resourceType) { $this->resourceType = $resourceType; }
    public function getResourceType() { return $this->resourceType; }

    public function setId($id) { $this->id = $id; }
    public function getId() { return $this->id; }

    public function setMeta($meta) { $this->meta = $meta; }
    public function getMeta() { return $this->meta; }

    public function setText($text) { $this->text = $text; }
    public function getText() { return $this->text; }

    public function setContained($contained) { $this->contained = $contained; }
    public function getContained() { return $this->contained; }

    public function setStatus($status) { $this->status = $status; }
    public function getStatus() { return $this->status; }

    public function setClass($class) { $this->class = $class; }
    public function getClass() { return $this->class; }

    public function setType($type) { $this->type = $type; }
    public function getType() { return $this->type; }

    public function setSubject($subject) { $this->subject = $subject; }
    public function getSubject() { return $this->subject; }

    public function setParticipant($participant) { $this->participant = $participant; }
    public function getParticipant() { return $this->participant; }

    public function setPeriod($period) { $this->period = $period; }
    public function getPeriod() { return $this->period; }

    public function setLocation($location) { $this->location = $location; }
    public function getLocation() { return $this->location; }

    public function toJson()
    {
        return json_encode(get_object_vars($this), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}

?>