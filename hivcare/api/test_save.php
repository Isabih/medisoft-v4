<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'fullName' => 'Test Patient',
    'id' => ''
];
// Mock file_get_contents('php://input') by redefining a function or just replacing it.
// Actually, it's easier to just run php and include the file with a mocked input stream.
