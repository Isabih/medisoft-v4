<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            margin: 20px 0;
        }
        
        th, td {
            border: 1px solid #333;
            padding: 8px;
            text-align: center;
        }
        
        th {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        
        .split-cell {
            position: relative;
            padding: 0;
        }
        
        .split-content {
            display: flex;
            height: 100%;
        }
        
        .split-top, .split-bottom {
            flex: 1;
            padding: 8px;
            border-right: 1px solid #333;
        }
        
        .split-bottom {
            border-right: none;
            border-top: 1px solid #333;
        }
        
        .split-vertical {
            flex-direction: row;
        }
        
        .split-horizontal {
            flex-direction: column;
        }
    </style>
</head>
<body>
    <table>
        <!-- Header row -->
        <tr>
            <th>Col 1</th>
            <th>Col 2</th>
            <th>Col 3</th>
            <th>Col 4</th>
            <th>Col 5</th>
            <th>Col 6</th>
            <th>Col 7</th>
            <th>Col 8</th>
            <th>Col 9</th>
            <th>Col 10</th>
            <th>Col 11</th>
            <th>Col 12</th>
            <th>Col 13</th>
        </tr>
        
        <!-- Second row with split cells -->
        <tr>
            <!-- First column split into two cells -->
            <td class="split-cell">
                <div class="split-content split-horizontal">
                    <div class="split-top">A1</div>
                    <div class="split-bottom">A2</div>
                </div>
            </td>
            <td>Data 2</td>
            <td>Data 3</td>
            <td>Data 4</td>
            <td>Data 5</td>
            <td>Data 6</td>
            <td>Data 7</td>
            <td>Data 8</td>
            <td>Data 9</td>
            <td>Data 10</td>
            <td>Data 11</td>
            <td>Data 12</td>
            <!-- Last column split into two cells -->
            <td class="split-cell">
                <div class="split-content split-horizontal">
                    <div class="split-top">Z1</div>
                    <div class="split-bottom">Z2</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>