<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Question 14: Religion</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            font-size: 0.85rem;
            padding: 20px;
        }

        .question-card {
            max-width: 500px;
            background-color: #f5f5f5; /* neutral background */
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .question-card label {
            font-weight: 500;
            color: #333;
        }

        select {
            width: 100%;
            padding: 6px 8px;
            font-size: 0.85rem;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: #fff;
            color: #333;
        }
    </style>
</head>
<body>

<div class="question-card">
    <h6 for="religion">patient's religion</h6>
    <select id="religion" name="religion">
        <option value="Catholic">Catholic</option>
        <option value="Protestant">Protestant</option>
        <option value="Adventist">Adventist</option>
        <option value="Muslim">Muslim</option>
        <option value="Traditional">Traditional</option>
        <option value="Jehovahs Witness">Jehovah’s Witness</option>
        <option value="Other">Other</option>
        <option value="No Religion">No religion</option>
    </select>
</div>

</body>
</html>
