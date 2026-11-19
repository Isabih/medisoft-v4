<?php
/**
 * IDSR Weekly Report Setup Helper
 * Run this page ONCE to configure your disease mappings
 * URL: idsr_setup.php
 */

ini_set('memory_limit', '500M');
session_start();

if (!$_SESSION['valid_user']) {
    header("Location: ../login.php");
    exit;
}

require "../link.php";
require "../link2.php";
require "php/manage_weekly.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>IDSR Setup Helper</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <style>
        body { padding: 20px; background: #f5f5f5; }
        .section { background: white; padding: 20px; margin-bottom: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .disease-found { background-color: #d4edda; }
        .disease-missing { background-color: #f8d7da; }
        .code-block { background: #f8f9fa; padding: 15px; border-left: 4px solid #007bff; font-family: monospace; white-space: pre-wrap; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h1 class="mb-4">🏥 IDSR Weekly Report Setup Helper</h1>
        
        <div class="alert alert-warning">
            <h4>⚠️ Important Instructions</h4>
            <ol>
                <li><strong>Step 1:</strong> Review all diseases in your database below</li>
                <li><strong>Step 2:</strong> Use the Auto-Discovery tool to find matching disease IDs</li>
                <li><strong>Step 3:</strong> Copy the generated configuration code</li>
                <li><strong>Step 4:</strong> Update your sections/manage_weekly.php file</li>
                <li><strong>Step 5:</strong> Test the weekly report with real data</li>
            </ol>
        </div>

        <!-- AUTO-DISCOVERY SECTION -->
        <div class="section">
            <h2>🔍 Step 1: Auto-Discovery Tool</h2>
            <p>This tool searches your database and suggests disease ID mappings:</p>
            <?php autoDiscoverDiseases($link); ?>
        </div>

        <!-- ALL DISEASES LIST -->
        <div class="section">
            <h2>📋 Step 2: Complete Disease List</h2>
            <p>All diseases currently in your database:</p>
            <button class="btn btn-primary mb-3" onclick="document.getElementById('diseaseList').style.display='block'; this.style.display='none';">
                Show All Diseases
            </button>
            <div id="diseaseList" style="display:none;">
                <?php listAllDiseases($link); ?>
            </div>
        </div>

        <!-- CONFIGURATION GENERATOR -->
        <div class="section">
            <h2>⚙️ Step 3: Generate Configuration Code</h2>
            <p>Based on auto-discovery, here's your recommended configuration:</p>
            
            <?php
            // Auto-generate configuration
            $diseaseMap = [
                'DISEASE_FLU' => ['flu', 'respiratory', 'URTI'],
                'DISEASE_SIMPLE_MALARIA' => ['simple malaria', 'paludisme simple'],
                'DISEASE_SEVERE_MALARIA' => ['severe malaria', 'complicated malaria'],
                'DISEASE_BACTERIAL_MENINGITIS' => ['meningitis', 'méningite'],
                'DISEASE_COVID19' => ['covid', 'coronavirus'],
                'DISEASE_MEASLES' => ['measles', 'rougeole'],
                'DISEASE_CHOLERA' => ['cholera'],
                'DISEASE_TYPHOID' => ['typhoid', 'typhoïde'],
                'DISEASE_BRUCELLOSIS' => ['brucellosis'],
                'DISEASE_RABIES_EXPOSURE' => ['rabies', 'rage'],
            ];
            
            echo '<div class="code-block">';
            echo "<?php\n";
            echo "// IDSR Disease ID Configuration\n";
            echo "// Generated on " . date('Y-m-d H:i:s') . "\n\n";
            
            foreach ($diseaseMap as $constant => $keywords) {
                $id = findDiseaseId($link, $keywords);
                $comment = $id > 0 ? "// Found" : "// Not found - will search by name";
                echo "define('$constant', $id); $comment\n";
            }
            
            echo "\n// Special calculations (no direct ID needed)\n";
            echo "define('DISEASE_DIARRHEA_UNDER5', 0); // Calculated\n";
            echo "define('DISEASE_SEVERE_PNEUMONIA', 0); // Calculated\n";
            echo "?>";
            echo '</div>';
            ?>
            
            <button class="btn btn-success mt-3" onclick="copyConfig()">📋 Copy Configuration</button>
        </div>

        <!-- TEST SECTION -->
        <div class="section">
            <h2>🧪 Step 4: Test Data Retrieval</h2>
            <p>Test if diseases can be found with current dates:</p>
            
            <form method="post" class="mb-3">
                <div class="row">
                    <div class="col-md-4">
                        <input type="date" name="test_from" class="form-control" value="<?= date('Y-m-d', strtotime('-7 days')) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <input type="date" name="test_to" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" name="run_test" class="btn btn-primary">Run Test</button>
                    </div>
                </div>
            </form>

            <?php
            if (isset($_POST['run_test'])) {
                $testFrom = $_POST['test_from'];
                $testTo = $_POST['test_to'];
                
                echo '<div class="alert alert-info">';
                echo '<h4>Test Results for ' . $testFrom . ' to ' . $testTo . '</h4>';
                
                // Test summary
                $summary = getWeeklySummary($link, $testFrom, $testTo);
                echo '<div class="row">';
                echo '<div class="col-md-3"><strong>Consultations:</strong> ' . $summary['total_consultations'] . '</div>';
                echo '<div class="col-md-3"><strong>Patients:</strong> ' . $summary['unique_patients'] . '</div>';
                echo '<div class="col-md-3"><strong>Cases:</strong> ' . $summary['total_cases'] . '</div>';
                echo '<div class="col-md-3"><strong>Deaths:</strong> ' . $summary['total_deaths'] . '</div>';
                echo '</div>';
                echo '</div>';
                
                // Test individual diseases
                echo '<table class="table table-bordered table-sm mt-3">';
                echo '<tr><th>Disease</th><th>ID</th><th>Cases</th><th>Deaths</th><th>Status</th></tr>';
                
                $testDiseases = [
                    'Flu' => findDiseaseId($link, ['flu', 'respiratory']),
                    'Simple Malaria' => findDiseaseId($link, ['simple malaria']),
                    'Severe Malaria' => findDiseaseId($link, ['severe malaria']),
                    'Meningitis' => findDiseaseId($link, ['meningitis']),
                ];
                
                foreach ($testDiseases as $name => $id) {
                    if ($id > 0) {
                        $data = getDiseaseData($link, $testFrom, $testTo, $id);
                        $status = ($data['cases'] > 0 || $data['deaths'] > 0) ? 
                            '<span class="badge badge-success">Data Found</span>' : 
                            '<span class="badge badge-warning">No Data</span>';
                    } else {
                        $data = ['cases' => 0, 'deaths' => 0];
                        $status = '<span class="badge badge-danger">Not in DB</span>';
                    }
                    
                    $rowClass = ($data['cases'] > 0 || $data['deaths'] > 0) ? 'disease-found' : '';
                    echo '<tr class="' . $rowClass . '">';
                    echo '<td>' . htmlspecialchars($name) . '</td>';
                    echo '<td>' . $id . '</td>';
                    echo '<td><strong>' . $data['cases'] . '</strong></td>';
                    echo '<td><strong>' . $data['deaths'] . '</strong></td>';
                    echo '<td>' . $status . '</td>';
                    echo '</tr>';
                }
                
                echo '</table>';
            }
            ?>
        </div>

        <!-- INSTRUCTIONS -->
        <div class="section">
            <h2>📖 Step 5: Update Your Files</h2>
            <ol>
                <li><strong>Open</strong> <code>sections/manage_weekly.php</code></li>
                <li><strong>Replace</strong> the disease ID definitions with the generated code above</li>
                <li><strong>Save</strong> the file</li>
                <li><strong>Go to</strong> your Weekly Report page</li>
                <li><strong>Generate</strong> a report with a date range</li>
                <li><strong>Verify</strong> that real numbers appear instead of zeros</li>
            </ol>
            
            <div class="alert alert-success mt-3">
                <h5>✅ Success Checklist:</h5>
                <ul>
                    <li>Disease IDs are correctly mapped</li>
                    <li>Test shows data for common diseases</li>
                    <li>Weekly summary shows totals</li>
                    <li>Report displays real case numbers</li>
                    <li>Deaths are tracked correctly</li>
                </ul>
            </div>
        </div>

        <!-- DATABASE STRUCTURE CHECK -->
        <div class="section">
            <h2>🔧 Step 6: Database Structure Verification</h2>
            <p>Verify that your database has the required fields:</p>
            
            <?php
            $checks = [
                'patients table has death_date column' => "SHOW COLUMNS FROM patients LIKE 'death_date'",
                'patients table has status column' => "SHOW COLUMNS FROM patients LIKE 'status'",
                'diag_client table has deleted column' => "SHOW COLUMNS FROM diag_client LIKE 'deleted'",
                'diag_client table has date column' => "SHOW COLUMNS FROM diag_client LIKE 'date'",
            ];
            
            echo '<table class="table table-sm">';
            echo '<tr><th>Check</th><th>Status</th></tr>';
            
            foreach ($checks as $check => $query) {
                $result = mysqli_query($link, $query);
                $exists = mysqli_num_rows($result) > 0;
                $status = $exists ? 
                    '<span class="badge badge-success">✓ Pass</span>' : 
                    '<span class="badge badge-danger">✗ Fail</span>';
                
                echo '<tr>';
                echo '<td>' . htmlspecialchars($check) . '</td>';
                echo '<td>' . $status . '</td>';
                echo '</tr>';
            }
            
            echo '</table>';
            ?>
            
            <div class="alert alert-warning mt-3">
                <strong>Note:</strong> If any checks fail, you may need to add those columns to your database or modify the query functions in manage_weekly.php
            </div>
        </div>
    </div>

    <script>
    function copyConfig() {
        const codeBlock = document.querySelector('.code-block');
        const text = codeBlock.textContent;
        
        navigator.clipboard.writeText(text).then(() => {
            alert('✅ Configuration copied to clipboard!\n\nNow paste it into sections/manage_weekly.php');
        }).catch(err => {
            console.error('Failed to copy:', err);
            alert('Please manually select and copy the code above.');
        });
    }
    </script>
</body>
</html>