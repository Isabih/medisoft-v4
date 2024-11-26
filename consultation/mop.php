<?php
$letters = range('a', 'z'); // array of letters from a to z
$combinations = array(); // array to store all combinations

for ($i = 0; $i < 26; $i++) {
  for ($j = 0; $j < 26; $j++) {
    for ($k = 0; $k < 26; $k++) {
      $combination = $letters[$i] . $letters[$j] . $letters[$k]; // concatenate 3 letters to form a combination
      array_push($combinations, $combination); // add the combination to the array
    }
  }
}

// output all combinations
// foreach ($combinations as $combination) {
//   echo $combination . "<br>";
// }
// print_r($combinations);
echo json_encode($combinations);
?>
